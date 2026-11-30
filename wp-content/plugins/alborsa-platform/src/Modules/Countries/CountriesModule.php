<?php
/**
 * Country market profiles custom post type registration.
 *
 * @package AlborsaPlatform
 */

declare(strict_types=1);

namespace Alborsa\Platform\Modules\Countries;

use Alborsa\Platform\Foundation\Module;

defined( 'ABSPATH' ) || exit;

final class CountriesModule implements Module {
	public const POST_TYPE = 'alb_country';

	public function register(): void {
		add_action( 'init', array( $this, 'initialize' ) );
	}

	public function initialize(): void {
		$this->register_post_type();
		$meta = new CountryMeta();
		$meta->register();
		( new CountryAdminMetaBox( $meta ) )->register();
	}

	public function register_post_type(): void {
		register_post_type(
			self::POST_TYPE,
			array(
				'labels'          => $this->post_type_labels(),
				'public'          => true,
				'has_archive'     => 'countries',
				'rewrite'         => array(
					'slug'       => 'countries',
					'with_front' => false,
				),
				'show_ui'         => true,
				'show_in_rest'    => true,
				'menu_icon'       => 'dashicons-admin-site-alt3',
				'supports'        => array( 'title', 'editor', 'excerpt', 'thumbnail', 'page-attributes', 'revisions', 'custom-fields' ),
				'hierarchical'    => false,
				'capability_type' => array( 'alb_content', 'alb_contents' ),
				'map_meta_cap'    => true,
			)
		);
	}

	/**
	 * @return array<string, string>
	 */
	private function post_type_labels(): array {
		return array(
			'name'               => __( 'الدول والأسواق', 'alborsa-platform' ),
			'singular_name'      => __( 'دولة', 'alborsa-platform' ),
			'add_new'            => __( 'إضافة دولة جديدة', 'alborsa-platform' ),
			'add_new_item'       => __( 'إضافة دولة جديدة', 'alborsa-platform' ),
			'edit_item'          => __( 'تحرير صفحة الدولة', 'alborsa-platform' ),
			'new_item'           => __( 'دولة جديدة', 'alborsa-platform' ),
			'view_item'          => __( 'عرض صفحة الدولة', 'alborsa-platform' ),
			'view_items'         => __( 'عرض الدول', 'alborsa-platform' ),
			'search_items'       => __( 'بحث في الدول', 'alborsa-platform' ),
			'not_found'          => __( 'لا توجد دول مضافة بعد.', 'alborsa-platform' ),
			'not_found_in_trash' => __( 'لا توجد دول في سلة المهملات.', 'alborsa-platform' ),
			'all_items'          => __( 'كل الدول', 'alborsa-platform' ),
			'archives'           => __( 'أرشيف الدول', 'alborsa-platform' ),
			'menu_name'          => __( 'الدول', 'alborsa-platform' ),
			'item_published'     => __( 'تم نشر صفحة الدولة.', 'alborsa-platform' ),
			'item_updated'       => __( 'تم تحديث صفحة الدولة.', 'alborsa-platform' ),
		);
	}
}
