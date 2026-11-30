<?php
/**
 * Tests for AssetAdminMetaBox.
 *
 * @package AlborsaPlatform
 */

declare(strict_types=1);

namespace Alborsa\Platform\Tests\Unit\Modules\Assets;

use Alborsa\Platform\Modules\Assets\AssetAdminMetaBox;
use Alborsa\Platform\Modules\Assets\AssetMeta;
use Alborsa\Platform\Modules\Assets\AssetsModule;
use Alborsa\Platform\Tests\UnitTestCase;
use Brain\Monkey\Functions;

final class AssetAdminMetaBoxTest extends UnitTestCase {
	protected function tearDown(): void {
		$_POST = array();
		parent::tearDown();
	}

	public function test_register_attaches_metabox_and_save_hooks(): void {
		$box = new AssetAdminMetaBox( new AssetMeta() );
		$box->register();

		self::assertSame( 10, has_action( 'add_meta_boxes', AssetAdminMetaBox::class . '->add_meta_boxes()' ) );
		self::assertSame( 10, has_action( 'save_post_' . AssetsModule::POST_TYPE, AssetAdminMetaBox::class . '->save()' ) );
	}

	public function test_save_ignores_request_with_invalid_nonce(): void {
		Functions\when( 'current_user_can' )->justReturn( true );
		Functions\when( 'wp_unslash' )->returnArg();
		Functions\when( 'sanitize_text_field' )->returnArg();
		Functions\when( 'wp_verify_nonce' )->justReturn( false );
		Functions\expect( 'update_post_meta' )->never();

		$_POST = array(
			'alborsa_platform_asset_nonce' => 'bad',
			'alborsa_asset'                => array( AssetMeta::CANONICAL_SYMBOL => '2222' ),
		);

		$post = new \WP_Post(
			(object) array(
				'ID'        => 50,
				'post_type' => AssetsModule::POST_TYPE,
				'post_name' => '2222',
			)
		);

		( new AssetAdminMetaBox( new AssetMeta() ) )->save( 50, $post );
		self::assertTrue( true );
	}

	public function test_save_persists_sanitized_asset_meta_and_clears_empty_fields(): void {
		$updated = array();
		$deleted = array();

		Functions\when( 'current_user_can' )->justReturn( true );
		Functions\when( 'wp_unslash' )->returnArg();
		Functions\when( 'sanitize_text_field' )->alias( static fn( string $v ): string => trim( $v ) );
		Functions\when( 'sanitize_key' )->alias( static fn( string $v ): string => preg_replace( '/[^a-z0-9_-]/', '', strtolower( $v ) ) ?? '' );
		Functions\when( 'esc_url_raw' )->returnArg();
		Functions\when( 'wp_verify_nonce' )->justReturn( true );
		Functions\when( 'get_post_meta' )->justReturn( array() );
		Functions\when( 'get_option' )->justReturn( array() );
		Functions\when( 'update_option' )->justReturn( true );
		Functions\when( 'get_current_user_id' )->justReturn( 1 );
		Functions\when( 'current_time' )->justReturn( '2026-11-30 01:00:00' );
		Functions\when( 'update_post_meta' )->alias(
			static function ( int $id, string $key, mixed $val ) use ( &$updated ): bool {
				$updated[ $key ] = $val;
				return true;
			}
		);
		Functions\when( 'delete_post_meta' )->alias(
			static function ( int $id, string $key ) use ( &$deleted ): bool {
				$deleted[] = $key;
				return true;
			}
		);

		$_POST = array(
			'alborsa_platform_asset_nonce' => 'valid',
			'alborsa_asset'                => array(
				AssetMeta::CANONICAL_SYMBOL => ' 2222 ',
				AssetMeta::MARKET_GROUP     => 'tadawul',
				AssetMeta::UNIT             => 'ريال سعودي',
				AssetMeta::BASE_CURRENCY    => 'sar',
				AssetMeta::QUOTE_CURRENCY   => 'sar',
				AssetMeta::SPARK_SERIES     => '28.1, 28.3, 28.4',
				AssetMeta::ISIN             => '',
			),
		);

		$post = new \WP_Post(
			(object) array(
				'ID'        => 50,
				'post_type' => AssetsModule::POST_TYPE,
				'post_name' => '2222',
			)
		);

		( new AssetAdminMetaBox( new AssetMeta() ) )->save( 50, $post );

		self::assertSame( '2222', $updated[ AssetMeta::CANONICAL_SYMBOL ] );
		self::assertSame( 'tadawul', $updated[ AssetMeta::MARKET_GROUP ] );
		self::assertSame( 'SAR', $updated[ AssetMeta::QUOTE_CURRENCY ] );
		self::assertSame( '28.1,28.3,28.4', $updated[ AssetMeta::SPARK_SERIES ] );
		self::assertContains( AssetMeta::ISIN, $deleted );
	}
}
