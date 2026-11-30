<?php
/**
 * Verifies Cloudflare Turnstile tokens when configured, or explicit human check otherwise.
 *
 * @package AlborsaPlatform
 */

declare(strict_types=1);

namespace Alborsa\Platform\Modules\Contact;

use WP_Error;

defined( 'ABSPATH' ) || exit;

final class TurnstileVerifier {
	private const VERIFY_URL = 'https://challenges.cloudflare.com/turnstile/v0/siteverify';

	public function __construct( private ContactSettings $settings ) {
	}

	/**
	 * Validate anti-bot verification from a contact submission.
	 *
	 * @param string $turnstile_token Token returned by Cloudflare Turnstile widget.
	 * @param bool   $human_check     Fallback checkbox confirmation when Turnstile keys are unset.
	 */
	public function verify( string $turnstile_token, bool $human_check ): bool|WP_Error {
		$config = $this->settings->all();

		if ( '' === $config['turnstile_site_key'] || '' === $config['turnstile_secret_key'] ) {
			if ( ! $human_check ) {
				return new WP_Error(
					'alborsa_contact_verification_required',
					__( 'يرجى تأكيد أنك لست برنامجاً آلياً قبل إرسال الرسالة.', 'alborsa-platform' ),
					array( 'status' => 422 )
				);
			}

			return true;
		}

		$token = trim( $turnstile_token );
		if ( '' === $token ) {
			return new WP_Error(
				'alborsa_contact_turnstile_missing',
				__( 'يرجى إكمال التحقق الأمني (Cloudflare Turnstile) قبل الإرسال.', 'alborsa-platform' ),
				array( 'status' => 422 )
			);
		}

		$response = wp_remote_post(
			self::VERIFY_URL,
			array(
				'timeout' => 5,
				'body'    => array(
					'secret'   => $config['turnstile_secret_key'],
					'response' => $token,
				),
			)
		);

		if ( is_wp_error( $response ) ) {
			return new WP_Error(
				'alborsa_contact_turnstile_unreachable',
				__( 'تعذر التحقق الأمني حالياً. يرجى المحاولة مرة أخرى بعد لحظات.', 'alborsa-platform' ),
				array( 'status' => 503 )
			);
		}

		$body    = wp_remote_retrieve_body( $response );
		$decoded = json_decode( $body, true );

		if ( ! is_array( $decoded ) || empty( $decoded['success'] ) ) {
			return new WP_Error(
				'alborsa_contact_turnstile_failed',
				__( 'فشل التحقق الأمني. يرجى إعادة المحاولة.', 'alborsa-platform' ),
				array( 'status' => 422 )
			);
		}

		return true;
	}
}
