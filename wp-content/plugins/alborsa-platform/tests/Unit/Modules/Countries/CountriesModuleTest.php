<?php
/**
 * Countries module tests.
 *
 * @package AlborsaPlatform
 */

declare(strict_types=1);

namespace Alborsa\Platform\Tests\Unit\Modules\Countries;

use Alborsa\Platform\Modules\Countries\CountriesModule;
use Alborsa\Platform\Tests\UnitTestCase;
use Brain\Monkey\Functions;

final class CountriesModuleTest extends UnitTestCase {
	public function test_register_defers_post_type_until_init(): void {
		Functions\expect( 'register_post_type' )->never();

		( new CountriesModule() )->register();

		self::assertSame( 10, has_action( 'init', CountriesModule::class . '->initialize()' ) );
	}

	public function test_initialize_registers_country_cpt_with_archive_and_capabilities(): void {
		$registered = array();

		Functions\when( 'register_post_type' )->alias(
			static function ( string $post_type, array $args ) use ( &$registered ): void {
				$registered[ $post_type ] = $args;
			}
		);
		Functions\when( 'register_post_meta' )->justReturn( true );

		( new CountriesModule() )->initialize();

		self::assertArrayHasKey( CountriesModule::POST_TYPE, $registered );
		self::assertSame( 'countries', $registered[ CountriesModule::POST_TYPE ]['has_archive'] );
		self::assertSame( array( 'alb_content', 'alb_contents' ), $registered[ CountriesModule::POST_TYPE ]['capability_type'] );
		self::assertTrue( $registered[ CountriesModule::POST_TYPE ]['map_meta_cap'] );
	}
}
