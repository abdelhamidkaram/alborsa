<?php
/**
 * Contact submission validation, rate limiting, Turnstile, and storage tests.
 *
 * @package AlborsaPlatform
 */

declare(strict_types=1);

namespace Alborsa\Platform\Tests\Unit\Modules\Contact;

use Alborsa\Platform\Modules\Contact\BusinessDayCalculator;
use Alborsa\Platform\Modules\Contact\ContactMessageRepository;
use Alborsa\Platform\Modules\Contact\ContactSettings;
use Alborsa\Platform\Modules\Contact\ContactSubmissionService;
use Alborsa\Platform\Modules\Contact\TurnstileVerifier;
use Alborsa\Platform\Tests\Support\WpdbDouble;
use Alborsa\Platform\Tests\UnitTestCase;
use Brain\Monkey\Functions;

final class ContactSubmissionServiceTest extends UnitTestCase {
	public function test_valid_submission_persists_message_and_notifies_admin(): void {
		$wpdb            = new WpdbDouble();
		$wpdb->insert_id = 42;
		$sent_mails      = array();
		$transients      = array();

		$this->mock_wp_helpers( $transients, array(), $sent_mails );

		$settings = new ContactSettings();
		$service  = new ContactSubmissionService(
			new ContactMessageRepository( $wpdb ),
			$settings,
			new TurnstileVerifier( $settings ),
			new BusinessDayCalculator()
		);

		$result = $service->submit(
			array(
				'topic'       => 'general',
				'name'        => 'أحمد السالم',
				'email'       => 'ahmed@example.com',
				'message'     => 'أرغب بالاستفسار عن مواعيد تحديث بيانات السوق السعودي.',
				'human_check' => true,
				'language'    => 'ar',
				'source_url'  => 'https://alborsa.net/contact/',
			),
			'203.0.113.10'
		);

		self::assertIsArray( $result );
		self::assertSame( 42, $result['id'] );
		self::assertStringStartsWith( 'ALB-', $result['reference_code'] );
		self::assertStringContainsString( 'wp_alb_contact_messages', (string) $wpdb->last_query );
		self::assertStringNotContainsString( '203.0.113.10', (string) $wpdb->last_query );
		self::assertCount( 1, $sent_mails );
		self::assertSame( 'admin@alborsa.net', $sent_mails[0]['to'] );
	}

	public function test_honeypot_filled_rejects_submission(): void {
		$wpdb       = new WpdbDouble();
		$transients = array();
		$sent_mails = array();
		$this->mock_wp_helpers( $transients, array(), $sent_mails );

		$settings = new ContactSettings();
		$service  = new ContactSubmissionService(
			new ContactMessageRepository( $wpdb ),
			$settings,
			new TurnstileVerifier( $settings ),
			new BusinessDayCalculator()
		);

		$result = $service->submit(
			array(
				'topic'       => 'general',
				'name'        => 'Bot',
				'email'       => 'bot@example.com',
				'message'     => 'Spam message content here.',
				'human_check' => true,
				'website'     => 'https://spam.invalid',
			)
		);

		self::assertTrue( is_wp_error( $result ) );
		self::assertSame( 'alborsa_contact_spam_detected', $result->get_error_code() );
		self::assertNull( $wpdb->last_query );
	}

	public function test_rate_limit_blocks_excessive_submissions(): void {
		$wpdb       = new WpdbDouble();
		$ip_hash    = hash( 'sha256', '203.0.113.20|test-salt' );
		$transients = array(
			'alb_contact_rl_' . substr( $ip_hash, 0, 24 ) => 5,
		);
		$sent_mails = array();
		$this->mock_wp_helpers( $transients, array(), $sent_mails );

		$settings = new ContactSettings();
		$service  = new ContactSubmissionService(
			new ContactMessageRepository( $wpdb ),
			$settings,
			new TurnstileVerifier( $settings ),
			new BusinessDayCalculator()
		);

		$result = $service->submit(
			array(
				'topic'       => 'account',
				'name'        => 'سارة',
				'email'       => 'sara@example.com',
				'message'     => 'رسالة تجربة متكررة لاختبار الحد الأقصى.',
				'human_check' => true,
			),
			'203.0.113.20'
		);

		self::assertTrue( is_wp_error( $result ) );
		self::assertSame( 'alborsa_contact_rate_limited', $result->get_error_code() );
	}

	public function test_turnstile_verification_rejects_failed_token_when_configured(): void {
		$wpdb       = new WpdbDouble();
		$transients = array();
		$sent_mails = array();
		$options    = array(
			ContactSettings::OPTION => array(
				'turnstile_site_key'   => 'site-key-123',
				'turnstile_secret_key' => 'secret-key-456',
			),
		);
		$this->mock_wp_helpers( $transients, $options, $sent_mails );

		Functions\when( 'wp_remote_post' )->justReturn( array( 'body' => '{"success":false}' ) );
		Functions\when( 'wp_remote_retrieve_body' )->justReturn( '{"success":false}' );

		$settings = new ContactSettings();
		$service  = new ContactSubmissionService(
			new ContactMessageRepository( $wpdb ),
			$settings,
			new TurnstileVerifier( $settings ),
			new BusinessDayCalculator()
		);

		$result = $service->submit(
			array(
				'topic'           => 'partnership',
				'name'            => 'خالد العتيبي',
				'email'           => 'khaled@example.com',
				'message'         => 'نرغب في مناقشة فرصة شراكة إعلانية مع منصة البورصة.',
				'turnstile_token' => 'bad-token',
			)
		);

		self::assertTrue( is_wp_error( $result ) );
		self::assertSame( 'alborsa_contact_turnstile_failed', $result->get_error_code() );
	}

	/**
	 * @param array<string, int>             $transients Transient store by reference.
	 * @param array<string, mixed>           $options    Option store.
	 * @param list<array<string, mixed>>     $sent_mails Captured mails by reference.
	 */
	private function mock_wp_helpers( array &$transients, array $options, array &$sent_mails ): void {
		Functions\when( 'sanitize_key' )->alias(
			static fn( string $value ): string => preg_replace( '/[^a-z0-9_-]/', '', strtolower( $value ) ) ?? ''
		);
		Functions\when( 'sanitize_text_field' )->alias( static fn( string $value ): string => trim( $value ) );
		Functions\when( 'sanitize_textarea_field' )->alias( static fn( string $value ): string => trim( $value ) );
		Functions\when( 'sanitize_email' )->alias( static fn( string $value ): string => trim( $value ) );
		Functions\when( 'is_email' )->alias( static fn( string $value ): bool => false !== filter_var( $value, FILTER_VALIDATE_EMAIL ) );
		Functions\when( 'esc_url_raw' )->alias( static fn( string $value ): string => trim( $value ) );
		Functions\when( 'wp_salt' )->justReturn( 'test-salt' );
		Functions\when( 'current_time' )->justReturn( '2026-11-30 09:00:00' );
		Functions\when( 'admin_url' )->alias( static fn( string $path ): string => 'https://alborsa.net/wp-admin/' . $path );
		Functions\when( 'get_option' )->alias(
			static function ( string $key, mixed $fallback = false ) use ( $options ): mixed {
				if ( 'admin_email' === $key ) {
					return 'admin@alborsa.net';
				}
				return $options[ $key ] ?? $fallback;
			}
		);
		Functions\when( 'get_transient' )->alias(
			static fn( string $key ): mixed => $transients[ $key ] ?? false
		);
		Functions\when( 'set_transient' )->alias(
			static function ( string $key, mixed $value ) use ( &$transients ): bool {
				$transients[ $key ] = (int) $value;
				return true;
			}
		);
		Functions\when( 'wp_mail' )->alias(
			static function ( string $to, string $subject, string $body ) use ( &$sent_mails ): bool {
				$sent_mails[] = array(
					'to'      => $to,
					'subject' => $subject,
					'body'    => $body,
				);
				return true;
			}
		);
	}
}
