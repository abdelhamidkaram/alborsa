<?php
/**
 * CountryMeta tests.
 *
 * @package AlborsaPlatform
 */

declare(strict_types=1);

namespace Alborsa\Platform\Tests\Unit\Modules\Countries;

use Alborsa\Platform\Modules\Countries\CountryMeta;
use Alborsa\Platform\Tests\UnitTestCase;
use Brain\Monkey\Functions;

final class CountryMetaTest extends UnitTestCase {
	public function test_provider_config_stays_excluded_from_rest_while_public_arrays_declare_items_schema(): void {
		$registrations = array();

		Functions\when( 'register_post_meta' )->alias(
			static function ( string $post_type, string $meta_key, array $args ) use ( &$registrations ): bool {
				$registrations[ $meta_key ] = $args;
				return true;
			}
		);

		( new CountryMeta() )->register();

		self::assertFalse( $registrations[ CountryMeta::PROVIDER_CONFIG ]['show_in_rest'] );
		self::assertIsArray( $registrations[ CountryMeta::EXCHANGES ]['show_in_rest'] );
		self::assertSame( 'object', $registrations[ CountryMeta::EXCHANGES ]['show_in_rest']['schema']['items']['type'] );
		self::assertSame( 'integer', $registrations[ CountryMeta::BROKER_IDS ]['show_in_rest']['schema']['items']['type'] );
	}

	public function test_sanitizers_normalize_codes_statuses_and_nested_records(): void {
		Functions\when( 'sanitize_text_field' )->alias( static fn( string $v ): string => trim( $v ) );
		Functions\when( 'sanitize_textarea_field' )->alias( static fn( string $v ): string => trim( $v ) );
		Functions\when( 'sanitize_key' )->alias( static fn( string $v ): string => preg_replace( '/[^a-z0-9_-]/', '', strtolower( $v ) ) ?? '' );
		Functions\when( 'esc_url_raw' )->returnArg();

		$meta = new CountryMeta();

		self::assertSame( 'SA', $meta->sanitize_country_code( ' sa ' ) );
		self::assertSame( '', $meta->sanitize_country_code( 'SAUDI' ) );
		self::assertSame( CountryMeta::STATUS_AVAILABLE, $meta->sanitize_status( 'available' ) );
		self::assertSame( CountryMeta::STATUS_COMING_SOON, $meta->sanitize_status( 'invalid' ) );

		$faqs = $meta->sanitize_faqs(
			array(
				array(
					'question' => 'سؤال؟',
					'answer'   => 'إجابة.',
				),
				array(
					'question' => 'بدون إجابة',
					'answer'   => '',
				),
			)
		);
		self::assertCount( 1, $faqs );
		self::assertSame( 'سؤال؟', $faqs[0]['question'] );
	}
}
