<?php
/**
 * Tests for ContentAssetsAdminMetaBox.
 *
 * @package AlborsaPlatform
 */

declare(strict_types=1);

namespace Alborsa\Platform\Tests\Unit\Modules\Editorial;

use Alborsa\Platform\Modules\Editorial\ContentAssetsAdminMetaBox;
use Alborsa\Platform\Shared\Relationships\ContentAssetRelationshipService;
use Alborsa\Platform\Tests\UnitTestCase;
use Brain\Monkey\Functions;

final class ContentAssetsAdminMetaBoxTest extends UnitTestCase {
	protected function tearDown(): void {
		$_POST = array();
		parent::tearDown();
	}

	public function test_register_attaches_metabox_and_content_type_save_hooks(): void {
		$box = new ContentAssetsAdminMetaBox();
		$box->register();

		self::assertSame( 10, has_action( 'add_meta_boxes', ContentAssetsAdminMetaBox::class . '->add_meta_boxes()' ) );
		foreach ( ContentAssetRelationshipService::CONTENT_TYPES as $post_type ) {
			self::assertSame( 10, has_action( 'save_post_' . $post_type, ContentAssetsAdminMetaBox::class . '->save()' ) );
		}
	}

	public function test_save_skips_when_user_lacks_permission(): void {
		Functions\when( 'current_user_can' )->justReturn( false );
		Functions\expect( 'get_post' )->never();

		$_POST = array(
			'alborsa_platform_content_assets_nonce' => 'nonce',
			'alborsa_related_assets_present'        => '1',
			'alborsa_related_asset_ids'             => array( '49' ),
		);

		$post = new \WP_Post(
			(object) array(
				'ID'        => 12,
				'post_type' => 'post',
				'post_name' => 'sample-news',
			)
		);

		( new ContentAssetsAdminMetaBox() )->save( 12, $post );
		self::assertTrue( true );
	}
}
