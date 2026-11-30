<?php
/**
 * Validates, rate-limits, persists, and notifies on Contact Us submissions.
 *
 * @package AlborsaPlatform
 */

declare(strict_types=1);

namespace Alborsa\Platform\Modules\Contact;

use WP_Error;

defined( 'ABSPATH' ) || exit;

final class ContactSubmissionService {
	private const RATE_LIMIT_MAX    = 5;
	private const RATE_LIMIT_WINDOW = 900;
	private const MIN_NAME_LENGTH   = 2;
	private const MAX_NAME_LENGTH   = 120;
	private const MIN_MSG_LENGTH    = 10;
	private const MAX_MSG_LENGTH    = 5000;

	public function __construct(
		private ContactMessageRepository $repository,
		private ContactSettings $settings,
		private TurnstileVerifier $verifier,
		private BusinessDayCalculator $calendar
	) {
	}

	/**
	 * Process a public Contact Us submission.
	 *
	 * @param array<string, mixed> $payload Submitted form fields.
	 * @param string               $client_ip Optional client IP address (hashed before storage/rate-limiting).
	 * @return array{
	 *     id: int,
	 *     reference_code: string,
	 *     topic: string,
	 *     reply_date_label: string,
	 *     message: string
	 * }|WP_Error
	 */
	public function submit( array $payload, string $client_ip = '' ): array|WP_Error {
		$honeypot = trim( (string) ( $payload['website'] ?? '' ) );
		if ( '' !== $honeypot ) {
			return new WP_Error(
				'alborsa_contact_spam_detected',
				__( 'تعذر إرسال الرسالة. يرجى المحاولة مرة أخرى.', 'alborsa-platform' ),
				array( 'status' => 400 )
			);
		}

		$ip_hash    = $this->hash_ip( $client_ip );
		$rate_error = $this->check_rate_limit( $ip_hash );
		if ( $rate_error instanceof WP_Error ) {
			return $rate_error;
		}

		$topic  = sanitize_key( (string) ( $payload['topic'] ?? '' ) );
		$topics = ContactMessageRepository::topic_labels();
		if ( ! array_key_exists( $topic, $topics ) ) {
			return new WP_Error(
				'alborsa_contact_invalid_topic',
				__( 'يرجى اختيار موضوع الرسالة.', 'alborsa-platform' ),
				array(
					'status' => 422,
					'field'  => 'topic',
				)
			);
		}

		$sender_name = sanitize_text_field( (string) ( $payload['name'] ?? '' ) );
		$name_length = $this->str_length( $sender_name );
		if ( $name_length < self::MIN_NAME_LENGTH || $name_length > self::MAX_NAME_LENGTH ) {
			return new WP_Error(
				'alborsa_contact_invalid_name',
				__( 'يرجى إدخال اسم صحيح (من حرفين إلى 120 حرفاً).', 'alborsa-platform' ),
				array(
					'status' => 422,
					'field'  => 'name',
				)
			);
		}

		$sender_email = sanitize_email( (string) ( $payload['email'] ?? '' ) );
		if ( '' === $sender_email || ! is_email( $sender_email ) || strlen( $sender_email ) > 190 ) {
			return new WP_Error(
				'alborsa_contact_invalid_email',
				__( 'يرجى إدخال بريد إلكتروني صحيح.', 'alborsa-platform' ),
				array(
					'status' => 422,
					'field'  => 'email',
				)
			);
		}

		$message        = sanitize_textarea_field( (string) ( $payload['message'] ?? '' ) );
		$message_length = $this->str_length( $message );
		if ( $message_length < self::MIN_MSG_LENGTH || $message_length > self::MAX_MSG_LENGTH ) {
			return new WP_Error(
				'alborsa_contact_invalid_message',
				__( 'يرجى كتابة تفاصيل رسالتك (10 أحرف على الأقل وبحد أقصى 5000 حرف).', 'alborsa-platform' ),
				array(
					'status' => 422,
					'field'  => 'message',
				)
			);
		}

		$turnstile_token = (string) ( $payload['turnstile_token'] ?? '' );
		$human_check     = ! empty( $payload['human_check'] );
		$verified        = $this->verifier->verify( $turnstile_token, $human_check );
		if ( $verified instanceof WP_Error ) {
			return $verified;
		}

		$schedule       = $this->calendar->schedule();
		$reference_code = $this->generate_reference_code();
		$language       = sanitize_key( (string) ( $payload['language'] ?? 'ar' ) );
		if ( '' === $language ) {
			$language = 'ar';
		}

		$source_url = esc_url_raw( (string) ( $payload['source_url'] ?? '' ) );
		if ( strlen( $source_url ) > 255 ) {
			$source_url = substr( $source_url, 0, 255 );
		}

		$inserted_id = $this->repository->insert(
			array(
				'reference_code' => $reference_code,
				'topic'          => $topic,
				'sender_name'    => $sender_name,
				'sender_email'   => $sender_email,
				'message'        => $message,
				'reply_due_at'   => $schedule['reply_due_at_utc'],
				'language'       => $language,
				'source_url'     => $source_url,
				'ip_hash'        => $ip_hash,
			)
		);

		if ( $inserted_id instanceof WP_Error ) {
			return new WP_Error(
				'alborsa_contact_storage_failed',
				__( 'تعذر حفظ رسالتك حالياً. يرجى المحاولة لاحقاً أو مراسلتنا عبر البريد الإلكتروني.', 'alborsa-platform' ),
				array( 'status' => 500 )
			);
		}

		$this->increment_rate_limit( $ip_hash );
		$this->maybe_send_admin_notification(
			$inserted_id,
			$reference_code,
			$topics[ $topic ],
			$sender_name,
			$sender_email,
			$message
		);

		$reply_label = sprintf(
			'%s %s',
			$schedule['reply']['weekday'],
			$schedule['reply']['day']
		);

		return array(
			'id'               => $inserted_id,
			'reference_code'   => $reference_code,
			'topic'            => $topic,
			'reply_date_label' => $reply_label,
			'message'          => sprintf(
				/* translators: 1: message reference code, 2: target reply day. */
				__( 'تم استلام رسالتك بنجاح برقم مرجعي %1$s. سنرد على بريدك الإلكتروني قبل نهاية %2$s.', 'alborsa-platform' ),
				$reference_code,
				$reply_label
			),
		);
	}

	private function hash_ip( string $client_ip ): string {
		$ip = trim( $client_ip );

		if ( '' === $ip ) {
			return '';
		}

		$salt = function_exists( 'wp_salt' ) ? wp_salt( 'nonce' ) : 'alborsa-contact-salt';

		return hash( 'sha256', $ip . '|' . $salt );
	}

	private function check_rate_limit( string $ip_hash ): ?WP_Error {
		if ( '' === $ip_hash ) {
			return null;
		}

		$key   = $this->rate_limit_key( $ip_hash );
		$count = (int) get_transient( $key );

		if ( $count >= self::RATE_LIMIT_MAX ) {
			return new WP_Error(
				'alborsa_contact_rate_limited',
				__( 'لقد أرسلت عدة رسائل خلال وقت قصير. يرجى الانتظار قليلاً ثم المحاولة مرة أخرى.', 'alborsa-platform' ),
				array( 'status' => 429 )
			);
		}

		return null;
	}

	private function increment_rate_limit( string $ip_hash ): void {
		if ( '' === $ip_hash ) {
			return;
		}

		$key   = $this->rate_limit_key( $ip_hash );
		$count = (int) get_transient( $key );
		set_transient( $key, $count + 1, self::RATE_LIMIT_WINDOW );
	}

	private function rate_limit_key( string $ip_hash ): string {
		return 'alb_contact_rl_' . substr( $ip_hash, 0, 24 );
	}

	private function generate_reference_code(): string {
		$date_part = gmdate( 'ymd' );

		try {
			$random_part = strtoupper( bin2hex( random_bytes( 2 ) ) );
		} catch ( \Exception $exception ) {
			$random_part = strtoupper( substr( md5( uniqid( '', true ) ), 0, 4 ) );
		}

		return 'ALB-' . $date_part . '-' . $random_part;
	}

	private function maybe_send_admin_notification(
		int $message_id,
		string $reference_code,
		string $topic_label,
		string $sender_name,
		string $sender_email,
		string $message
	): void {
		$config = $this->settings->all();
		if ( ! $config['notify_on_submission'] ) {
			return;
		}

		$recipient = $this->settings->notification_recipient();
		if ( '' === $recipient || ! function_exists( 'wp_mail' ) ) {
			return;
		}

		$safe_name  = str_replace( array( "\r", "\n" ), '', $sender_name );
		$safe_email = str_replace( array( "\r", "\n" ), '', $sender_email );

		$subject = sprintf(
			/* translators: 1: reference code, 2: message topic. */
			__( '[البورصة — الوارد] رسالة جديدة (%1$s): %2$s', 'alborsa-platform' ),
			$reference_code,
			$topic_label
		);

		$admin_url = function_exists( 'admin_url' )
			? admin_url( 'admin.php?page=' . ContactAdminPage::MENU_SLUG . '&view=message&id=' . $message_id )
			: '';

		$lines = array(
			sprintf(
				/* translators: %s: reference code. */
				__( 'رقم المرجع: %s', 'alborsa-platform' ),
				$reference_code
			),
			sprintf(
				/* translators: %s: topic label. */
				__( 'الموضوع: %s', 'alborsa-platform' ),
				$topic_label
			),
			sprintf(
				/* translators: %s: sender name. */
				__( 'المرسل: %s', 'alborsa-platform' ),
				$safe_name
			),
			sprintf(
				/* translators: %s: sender email. */
				__( 'البريد الإلكتروني: %s', 'alborsa-platform' ),
				$safe_email
			),
			'',
			__( 'نص الرسالة:', 'alborsa-platform' ),
			$message,
		);

		if ( '' !== $admin_url ) {
			$lines[] = '';
			$lines[] = sprintf(
				/* translators: %s: admin inbox URL. */
				__( 'لمتابعة الرسالة في لوحة التحكم: %s', 'alborsa-platform' ),
				$admin_url
			);
		}

		$headers = array(
			'Content-Type: text/plain; charset=UTF-8',
			sprintf( 'Reply-To: %s <%s>', $safe_name, $safe_email ),
		);

		wp_mail( $recipient, $subject, implode( "\n", $lines ), $headers );
	}

	private function str_length( string $value ): int {
		return function_exists( 'mb_strlen' ) ? mb_strlen( $value, 'UTF-8' ) : strlen( $value );
	}
}
