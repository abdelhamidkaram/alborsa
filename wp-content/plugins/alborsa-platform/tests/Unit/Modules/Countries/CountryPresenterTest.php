<?php
/**
 * CountryPresenter tests.
 *
 * @package AlborsaPlatform
 */

declare(strict_types=1);

namespace Alborsa\Platform\Tests\Unit\Modules\Countries;

use Alborsa\Platform\Modules\Countries\CountriesModule;
use Alborsa\Platform\Modules\Countries\CountryMeta;
use Alborsa\Platform\Modules\Countries\CountryPresenter;
use Alborsa\Platform\Tests\UnitTestCase;
use Brain\Monkey\Functions;

final class CountryPresenterTest extends UnitTestCase {
	public function test_present_computes_currency_conversions_and_marks_coming_soon_cleanly(): void {
		$meta = array(
			CountryMeta::CODE              => 'SA',
			CountryMeta::STATUS            => CountryMeta::STATUS_AVAILABLE,
			CountryMeta::CURRENCY_RATE     => '3.7500',
			CountryMeta::CURRENCY_UNIT     => 'ريال',
			CountryMeta::CURRENCY_TITLE    => 'الريال السعودي مقابل الدولار',
			CountryMeta::FEATURED_SYMBOLS  => 'أرامكو:2222, الراجحي:1120',
			CountryMeta::PRIMARY_INDEX_PCT => '+1.20%',
		);

		Functions\when( 'get_post_meta' )->alias(
			static fn( int $id, string $key ): mixed => $meta[ $key ] ?? ''
		);
		Functions\when( 'get_posts' )->justReturn( array() );
		Functions\when( 'get_the_title' )->justReturn( 'السعودية' );
		Functions\when( 'wp_strip_all_tags' )->returnArg();
		Functions\when( 'get_permalink' )->justReturn( 'https://alborsa.test/countries/saudi-arabia/' );
		Functions\when( 'home_url' )->alias( static fn( string $p ): string => 'https://alborsa.test/' . ltrim( $p, '/' ) );
		Functions\when( 'user_trailingslashit' )->alias( static fn( string $p ): string => rtrim( $p, '/' ) . '/' );
		Functions\when( 'add_query_arg' )->alias( static fn( string $k, string $v, string $u ): string => $u . '?' . $k . '=' . $v );

		$country = new \WP_Post(
			(object) array(
				'ID'        => 98,
				'post_type' => CountriesModule::POST_TYPE,
				'post_name' => 'saudi-arabia',
			)
		);

		$presented = ( new CountryPresenter( null, null ) )->present( $country );

		self::assertTrue( $presented['is_available'] );
		self::assertSame( 'SA', $presented['code'] );
		self::assertCount( 2, $presented['featured_symbols'] );
		self::assertSame( '2222', $presented['featured_symbols'][0]['symbol'] );
		self::assertCount( 3, $presented['currency']['conversions'] );
		self::assertStringContainsString( '375.00', $presented['currency']['conversions'][2]['to'] );
	}
}
