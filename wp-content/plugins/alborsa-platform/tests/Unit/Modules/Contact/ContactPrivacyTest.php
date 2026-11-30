<?php
/**
 * Contact personal data exporter and eraser tests.
 *
 * @package AlborsaPlatform
 */

declare(strict_types=1);

namespace Alborsa\Platform\Tests\Unit\Modules\Contact;

use Alborsa\Platform\Modules\Contact\ContactMessageRepository;
use Alborsa\Platform\Modules\Contact\ContactPrivacy;
use Alborsa\Platform\Tests\Support\WpdbDouble;
use Alborsa\Platform\Tests\UnitTestCase;
use Brain\Monkey\Functions;

final class ContactPrivacyTest extends UnitTestCase {
	public function test_exporter_exports_contact_messages_for_email(): void {
		Functions\when( 'sanitize_email' )->returnArg();

		$wpdb = new class() extends WpdbDouble {
			public function get_results( string $query, string|int $output = 'OBJECT' ): ?array {
				unset( $output );
				$this->last_query = $query;

				return array(
					array(
						'id'             => 7,
						'reference_code' => 'ALB-261130-ABCD',
						'topic'          => 'general',
						'sender_name'    => 'نورة',
						'sender_email'   => 'noura@example.com',
						'message'        => 'استفسار حول الصفحة.',
						'status'         => 'new',
						'created_at'     => '2026-11-30 09:00:00',
					),
				);
			}
		};

		$privacy = new ContactPrivacy( new ContactMessageRepository( $wpdb ) );
		$export  = $privacy->export( 'noura@example.com' );

		self::assertTrue( $export['done'] );
		self::assertCount( 1, $export['data'] );
		self::assertSame( 'contact-7', $export['data'][0]['item_id'] );
		self::assertSame( 'ALB-261130-ABCD', $export['data'][0]['data'][0]['value'] );
	}

	public function test_eraser_anonymizes_contact_messages_for_email(): void {
		Functions\when( 'sanitize_email' )->returnArg();
		Functions\when( 'current_time' )->justReturn( '2026-11-30 10:00:00' );

		$wpdb    = new WpdbDouble();
		$privacy = new ContactPrivacy( new ContactMessageRepository( $wpdb ) );
		$result  = $privacy->erase( 'noura@example.com' );

		self::assertTrue( $result['items_removed'] );
		self::assertFalse( $result['items_retained'] );
		self::assertTrue( $result['done'] );
		self::assertStringContainsString( 'wp_alb_contact_messages', (string) $wpdb->last_query );
		self::assertStringContainsString( 'deleted@invalid.local', (string) $wpdb->last_query );
	}
}
