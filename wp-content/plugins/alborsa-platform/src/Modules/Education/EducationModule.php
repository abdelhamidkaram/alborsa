<?php
/**
 * Education module registration (glossary CPT, lesson & taxonomy meta,
 * and logged-in progress sync REST + privacy tools).
 *
 * @package AlborsaPlatform
 */

declare(strict_types=1);

namespace Alborsa\Platform\Modules\Education;

use Alborsa\Platform\Foundation\Module;

defined( 'ABSPATH' ) || exit;

final class EducationModule implements Module {
	public const GLOSSARY_POST_TYPE = 'alb_glossary';

	public function register(): void {
		add_action( 'init', array( $this, 'initialize' ) );
		add_action( 'rest_api_init', array( $this, 'register_rest_routes' ) );
	}

	public function initialize(): void {
		$this->register_glossary_post_type();
		$this->register_rewrite_rules();

		$glossary_meta = new GlossaryMeta();
		$glossary_meta->register();
		( new GlossaryAdminMetaBox( $glossary_meta ) )->register();

		$guide_meta = new GuideMeta();
		$guide_meta->register();
		( new GuideAdminMetaBox( $guide_meta ) )->register();

		( new GuideTaxonomyMeta() )->register();

		$repository = EducationProgressRepository::from_wordpress();
		if ( $repository instanceof EducationProgressRepository ) {
			( new EducationProgressPrivacy( $repository ) )->register();
		}

		$seeder = new EducationSeedService();
		( new EducationSeedAdminPage( $seeder ) )->register();
		$this->register_cli( $seeder );
	}

	/**
	 * Register top-priority rewrite rules so /taleem/track/{slug}/, /taleem/level/{slug}/,
	 * and /taleem/{lesson-slug}/ are never intercepted by CPT attachment or page rules.
	 */
	public function register_rewrite_rules(): void {
		add_rewrite_rule(
			'^taleem/track/([^/]+)/page/?([0-9]{1,})/?$',
			'index.php?alb_guide_track=$matches[1]&paged=$matches[2]',
			'top'
		);
		add_rewrite_rule(
			'^taleem/track/([^/]+)/?$',
			'index.php?alb_guide_track=$matches[1]',
			'top'
		);
		add_rewrite_rule(
			'^taleem/level/([^/]+)/page/?([0-9]{1,})/?$',
			'index.php?alb_guide_level=$matches[1]&paged=$matches[2]',
			'top'
		);
		add_rewrite_rule(
			'^taleem/level/([^/]+)/?$',
			'index.php?alb_guide_level=$matches[1]',
			'top'
		);
		add_rewrite_rule(
			'^taleem/(?!(?:page|feed|track|level)(?:/|$))([^/]+)/?$',
			'index.php?post_type=alb_guide&name=$matches[1]',
			'top'
		);
	}

	private function register_cli( EducationSeedService $seeder ): void {
		if ( ! defined( 'WP_CLI' ) || ! WP_CLI || ! class_exists( 'WP_CLI' ) ) {
			return;
		}

		\WP_CLI::add_command(
			'alborsa education seed',
			new EducationSeedCommand( $seeder ),
			array( 'shortdesc' => __( 'Seeds realistic Arabic Education tracks, levels, glossary terms, and lessons.', 'alborsa-platform' ) )
		);
	}

	public function register_rest_routes(): void {
		$repository = EducationProgressRepository::from_wordpress();
		if ( ! $repository instanceof EducationProgressRepository ) {
			return;
		}

		( new EducationProgressRestController( $repository ) )->register_routes();
	}

	public function register_glossary_post_type(): void {
		register_post_type(
			self::GLOSSARY_POST_TYPE,
			array(
				'labels'              => $this->glossary_labels(),
				'public'              => false,
				'publicly_queryable'  => false,
				'exclude_from_search' => true,
				'has_archive'         => false,
				'rewrite'             => false,
				'show_ui'             => true,
				'show_in_menu'        => 'edit.php?post_type=alb_guide',
				'show_in_rest'        => true,
				'supports'            => array( 'title', 'editor', 'excerpt', 'revisions', 'custom-fields' ),
				'hierarchical'        => false,
				'capability_type'     => array( 'alb_content', 'alb_contents' ),
				'map_meta_cap'        => true,
			)
		);
	}

	/**
	 * @return array<string, string>
	 */
	private function glossary_labels(): array {
		return array(
			'name'                     => __( 'مسرد المصطلحات', 'alborsa-platform' ),
			'singular_name'            => __( 'مصطلح', 'alborsa-platform' ),
			'add_new'                  => __( 'أضف مصطلحاً جديداً', 'alborsa-platform' ),
			'add_new_item'             => __( 'إضافة مصطلح جديد', 'alborsa-platform' ),
			'edit_item'                => __( 'تعديل المصطلح', 'alborsa-platform' ),
			'new_item'                 => __( 'مصطلح جديد', 'alborsa-platform' ),
			'view_item'                => __( 'عرض المصطلح', 'alborsa-platform' ),
			'view_items'               => __( 'عرض المصطلحات', 'alborsa-platform' ),
			'search_items'             => __( 'بحث في المصطلحات', 'alborsa-platform' ),
			'not_found'                => __( 'لا توجد مصطلحات.', 'alborsa-platform' ),
			'not_found_in_trash'       => __( 'لا توجد مصطلحات في سلة المهملات.', 'alborsa-platform' ),
			'parent_item_colon'        => __( 'المصطلح الأب:', 'alborsa-platform' ),
			'all_items'                => __( 'مسرد المصطلحات', 'alborsa-platform' ),
			'archives'                 => __( 'أرشيف المصطلحات', 'alborsa-platform' ),
			'attributes'               => __( 'خصائص المصطلح', 'alborsa-platform' ),
			'insert_into_item'         => __( 'إدراج في المصطلح', 'alborsa-platform' ),
			'uploaded_to_this_item'    => __( 'مرفوع لهذا المصطلح', 'alborsa-platform' ),
			'featured_image'           => __( 'الصورة البارزة', 'alborsa-platform' ),
			'set_featured_image'       => __( 'تعيين الصورة البارزة', 'alborsa-platform' ),
			'remove_featured_image'    => __( 'إزالة الصورة البارزة', 'alborsa-platform' ),
			'use_featured_image'       => __( 'استخدام كصورة بارزة', 'alborsa-platform' ),
			'menu_name'                => __( 'مسرد المصطلحات', 'alborsa-platform' ),
			'filter_items_list'        => __( 'تصفية قائمة المصطلحات', 'alborsa-platform' ),
			'filter_by_date'           => __( 'تصفية حسب التاريخ', 'alborsa-platform' ),
			'items_list_navigation'    => __( 'التنقل في قائمة المصطلحات', 'alborsa-platform' ),
			'items_list'               => __( 'قائمة المصطلحات', 'alborsa-platform' ),
			'item_published'           => __( 'تم نشر المصطلح.', 'alborsa-platform' ),
			'item_published_privately' => __( 'تم نشر المصطلح بشكل خاص.', 'alborsa-platform' ),
			'item_reverted_to_draft'   => __( 'تمت إعادة المصطلح إلى مسودة.', 'alborsa-platform' ),
			'item_trashed'             => __( 'تم نقل المصطلح إلى سلة المهملات.', 'alborsa-platform' ),
			'item_scheduled'           => __( 'تمت جدولة المصطلح.', 'alborsa-platform' ),
			'item_updated'             => __( 'تم تحديث المصطلح.', 'alborsa-platform' ),
			'item_link'                => __( 'رابط المصطلح', 'alborsa-platform' ),
			'item_link_description'    => __( 'رابط لمصطلح في المسرد.', 'alborsa-platform' ),
		);
	}
}
