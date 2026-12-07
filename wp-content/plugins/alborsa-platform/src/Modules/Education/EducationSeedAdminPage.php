<?php
/**
 * Administrator-only WordPress Admin screen under Guides (alb_guide) to seed
 * the complete realistic Arabic Education curriculum with one click.
 *
 * @package AlborsaPlatform
 */

declare(strict_types=1);

namespace Alborsa\Platform\Modules\Education;

use Alborsa\Platform\Foundation\MigrationRunner;
use Alborsa\Platform\Foundation\RewriteRules;
use Alborsa\Platform\Foundation\RoleCapabilities;
use Alborsa\Platform\Modules\Editorial\EditorialModule;

defined( 'ABSPATH' ) || exit;

final class EducationSeedAdminPage {
	private const MENU_SLUG    = 'alborsa-education-seed';
	private const ACTION_SEED  = 'alborsa_seed_education_curriculum';
	private const NONCE_ACTION = 'alborsa_platform_seed_education';
	private const NONCE_NAME   = 'alborsa_platform_seed_education_nonce';

	public function __construct( private EducationSeedService $seeder ) {
	}

	public function register(): void {
		add_action( 'admin_menu', array( $this, 'register_menu' ) );
		add_action( 'admin_post_' . self::ACTION_SEED, array( $this, 'handle_seed' ) );
	}

	public function register_menu(): void {
		add_submenu_page(
			'edit.php?post_type=' . EditorialModule::GUIDE_POST_TYPE,
			__( 'زرع بيانات التعليم الكاملة', 'alborsa-platform' ),
			__( 'بيانات التعليم الكاملة', 'alborsa-platform' ),
			RoleCapabilities::MANAGE_PLATFORM,
			self::MENU_SLUG,
			array( $this, 'render_page' )
		);
	}

	public function handle_seed(): void {
		if ( ! current_user_can( RoleCapabilities::MANAGE_PLATFORM ) ) {
			wp_die( esc_html__( 'ليس لديك صلاحية تنفيذ هذا الإجراء.', 'alborsa-platform' ), 403 );
		}

		check_admin_referer( self::NONCE_ACTION, self::NONCE_NAME );

		MigrationRunner::from_configuration()->run();
		$result = $this->seeder->seed( true );
		RewriteRules::schedule_flush();
		flush_rewrite_rules( false );

		$redirect_url = add_query_arg(
			array(
				'post_type' => EditorialModule::GUIDE_POST_TYPE,
				'page'      => self::MENU_SLUG,
				'seeded'    => '1',
				'levels'    => $result['levels'],
				'tracks'    => $result['tracks'],
				'glossary'  => $result['glossary'],
				'lessons'   => $result['lessons'],
			),
			admin_url( 'edit.php' )
		);

		wp_safe_redirect( $redirect_url );
		exit;
	}

	public function render_page(): void {
		if ( ! current_user_can( RoleCapabilities::MANAGE_PLATFORM ) ) {
			return;
		}

		$counts = $this->current_counts();
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only success banner query args after redirect.
		$seeded = isset( $_GET['seeded'] ) && '1' === sanitize_text_field( wp_unslash( (string) $_GET['seeded'] ) );

		$archive_url = get_post_type_archive_link( EditorialModule::GUIDE_POST_TYPE );
		$hub_url     = is_string( $archive_url ) ? $archive_url : home_url( '/taleem/' );
		$track_term  = get_term_by( 'slug', 'stocks-basics', EditorialModule::GUIDE_TRACK_TAXONOMY );
		$track_url   = $track_term instanceof \WP_Term ? get_term_link( $track_term ) : '';
		$level_term  = get_term_by( 'slug', 'beginner', EditorialModule::GUIDE_LEVEL_TAXONOMY );
		$level_url   = $level_term instanceof \WP_Term ? get_term_link( $level_term ) : '';
		$lesson_post = get_page_by_path( 'what-is-a-stock', OBJECT, EditorialModule::GUIDE_POST_TYPE );
		$lesson_url  = $lesson_post instanceof \WP_Post ? get_permalink( $lesson_post ) : '';

		echo '<div class="wrap">';
		echo '<h1>' . esc_html__( 'زرع بيانات قسم التعليم الكاملة', 'alborsa-platform' ) . '</h1>';
		echo '<p>' . esc_html__( 'تقوم هذه الأداة بإنشاء وحفظ منهج تعليمي عربي كامل في قاعدة البيانات بشكل آمن وقابل للتكرار بدون إنشاء نسخ مكررة: 3 مستويات، 5 مسارات، 14 مصطلحاً في المسرد، و26 درساً كاملاً بالأهداف والأمثلة الرقمية والفيديوهات.', 'alborsa-platform' ) . '</p>';

		if ( $seeded ) {
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Display-only integers from redirect.
			$s_levels   = isset( $_GET['levels'] ) ? absint( wp_unslash( (string) $_GET['levels'] ) ) : 0;
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Display-only integers from redirect.
			$s_tracks   = isset( $_GET['tracks'] ) ? absint( wp_unslash( (string) $_GET['tracks'] ) ) : 0;
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Display-only integers from redirect.
			$s_glossary = isset( $_GET['glossary'] ) ? absint( wp_unslash( (string) $_GET['glossary'] ) ) : 0;
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Display-only integers from redirect.
			$s_lessons  = isset( $_GET['lessons'] ) ? absint( wp_unslash( (string) $_GET['lessons'] ) ) : 0;

			echo '<div class="notice notice-success is-dismissible"><p>';
			echo esc_html(
				sprintf(
					/* translators: 1: levels, 2: tracks, 3: glossary terms, 4: lessons. */
					__( 'تم حفظ بيانات التعليم بنجاح وتحديث جدول التقدم وقواعد الروابط: %1$d مستويات، %2$d مسارات، %3$d مصطلحاً، %4$d درساً.', 'alborsa-platform' ),
					$s_levels,
					$s_tracks,
					$s_glossary,
					$s_lessons
				)
			);
			echo '</p></div>';
		}

		echo '<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(170px,1fr));gap:12px;max-width:780px;margin:16px 0 20px;">';
		$cards = array(
			__( 'المستويات', 'alborsa-platform' )  => $counts['levels'],
			__( 'المسارات', 'alborsa-platform' )   => $counts['tracks'],
			__( 'المصطلحات', 'alborsa-platform' )  => $counts['glossary'],
			__( 'الدروس المنشورة', 'alborsa-platform' ) => $counts['lessons'],
		);
		foreach ( $cards as $label => $num ) {
			printf(
				'<div style="background:#fff;border:1px solid #dcdcde;border-radius:6px;padding:14px 16px;"><div style="color:#646970;font-size:12px;">%1$s</div><div style="font-size:26px;font-weight:700;margin-top:4px;">%2$d</div></div>',
				esc_html( $label ),
				(int) $num
			);
		}
		echo '</div>';

		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" style="margin-bottom:24px;">';
		echo '<input type="hidden" name="action" value="' . esc_attr( self::ACTION_SEED ) . '">';
		wp_nonce_field( self::NONCE_ACTION, self::NONCE_NAME );
		submit_button( __( 'إنشاء وحفظ بيانات التعليم الكاملة (26 درساً + 5 مسارات + 14 مصطلحاً)', 'alborsa-platform' ), 'primary large', 'submit', false );
		echo '</form>';

		echo '<div style="background:#fff;border:1px solid #dcdcde;border-radius:6px;padding:16px;max-width:780px;">';
		echo '<h2 style="margin-top:0;">' . esc_html__( 'روابط المراجعة السريعة بعد الحفظ', 'alborsa-platform' ) . '</h2>';
		echo '<ul style="margin:0;padding-inline-start:18px;line-height:2;">';
		printf( '<li><a href="%1$s" target="_blank" rel="noopener noreferrer">%2$s</a> — <code>/taleem/</code></li>', esc_url( $hub_url ), esc_html__( 'الصفحة الرئيسية للتعليم (المسارات + المواضيع + المسرد + الفيديوهات)', 'alborsa-platform' ) );
		if ( is_string( $track_url ) && '' !== $track_url ) {
			printf( '<li><a href="%1$s" target="_blank" rel="noopener noreferrer">%2$s</a></li>', esc_url( $track_url ), esc_html__( 'صفحة مسار «أساسيات الأسهم» (12 درساً على مرحلتين)', 'alborsa-platform' ) );
		}
		if ( is_string( $level_url ) && '' !== $level_url ) {
			printf( '<li><a href="%1$s" target="_blank" rel="noopener noreferrer">%2$s</a></li>', esc_url( $level_url ), esc_html__( 'صفحة مستوى «مبتدئ»', 'alborsa-platform' ) );
		}
		if ( is_string( $lesson_url ) && '' !== $lesson_url ) {
			printf( '<li><a href="%1$s" target="_blank" rel="noopener noreferrer">%2$s</a></li>', esc_url( $lesson_url ), esc_html__( 'صفحة الدرس المفرد «ما هو السهم وكيف تربح منه؟»', 'alborsa-platform' ) );
		}
		echo '</ul>';
		echo '<p class="description" style="margin-top:12px;">' . esc_html__( 'يمكنك أيضاً تشغيل نفس الأمر عبر WP-CLI: wp alborsa education seed', 'alborsa-platform' ) . '</p>';
		echo '</div>';
		echo '</div>';
	}

	/**
	 * @return array{levels: int, tracks: int, glossary: int, lessons: int}
	 */
	private function current_counts(): array {
		$levels = wp_count_terms( array( 'taxonomy' => EditorialModule::GUIDE_LEVEL_TAXONOMY, 'hide_empty' => false ) );
		$tracks = wp_count_terms( array( 'taxonomy' => EditorialModule::GUIDE_TRACK_TAXONOMY, 'hide_empty' => false ) );

		$glossary_counts = wp_count_posts( EducationModule::GLOSSARY_POST_TYPE );
		$lesson_counts   = wp_count_posts( EditorialModule::GUIDE_POST_TYPE );

		return array(
			'levels'   => is_numeric( $levels ) ? (int) $levels : 0,
			'tracks'   => is_numeric( $tracks ) ? (int) $tracks : 0,
			'glossary' => isset( $glossary_counts->publish ) ? (int) $glossary_counts->publish : 0,
			'lessons'  => isset( $lesson_counts->publish ) ? (int) $lesson_counts->publish : 0,
		);
	}
}
