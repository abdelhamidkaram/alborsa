<?php // phpcs:ignore WordPress.Files.FileName.NotHyphenatedLowercase -- WordPress CPT single hierarchy requires the alb_analysis slug.
/**
 * Single analysis page (/tahleel/{slug}/) — Coming Soon state.
 *
 * @package Alborsa
 */

declare(strict_types=1);

use function Alborsa\Theme\TemplateTags\section_url;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$analysis_post  = get_queried_object();
$analysis_title = $analysis_post instanceof WP_Post && '' !== trim( (string) get_the_title( $analysis_post ) )
	? wp_strip_all_tags( (string) get_the_title( $analysis_post ) )
	: __( 'التحليل المالي', 'alborsa' );
$tahleel_url    = get_post_type_archive_link( 'alb_analysis' );
$tahleel_url    = is_string( $tahleel_url ) ? $tahleel_url : home_url( user_trailingslashit( 'tahleel' ) );
$news_url       = section_url( 'news' );
$markets_url    = section_url( 'aswaq' );
$brokers_url    = section_url( 'brokers' );

get_header();
?>
<div class="alb-ct-page">
	<div class="site-container alb-ct-top">
		<nav class="alb-ct-breadcrumbs" aria-label="<?php esc_attr_e( 'مسار التصفح', 'alborsa' ); ?>">
			<a href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'الرئيسية', 'alborsa' ); ?></a>
			<span aria-hidden="true">‹</span>
			<a href="<?php echo esc_url( $tahleel_url ); ?>"><?php esc_html_e( 'التحليل', 'alborsa' ); ?></a>
			<span aria-hidden="true">‹</span>
			<strong><?php echo esc_html( $analysis_title ); ?></strong>
		</nav>

		<section class="alb-ct-coming-soon" aria-labelledby="alb-analysis-soon-title">
			<div class="alb-ct-coming-soon__head">
				<span class="alb-ct-code-mark" aria-hidden="true">
					<svg viewBox="0 0 24 24" width="28" height="28" fill="none"><path d="M4 18h16M6 14l4-4 3 3 5-6" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"/></svg>
				</span>
				<div>
					<span class="alb-ct-soon-pill"><?php esc_html_e( 'قريباً', 'alborsa' ); ?></span>
					<h1 id="alb-analysis-soon-title"><?php echo esc_html( $analysis_title ); ?></h1>
				</div>
			</div>

			<p class="alb-ct-coming-soon__copy">
				<?php esc_html_e( 'نعمل حالياً على تجهيز صفحة التحليل المفردة بتصميمها الكامل (الرسوم الفنية، ملخص الفكرة، الأصول المرتبطة، وتوقيع المحلل) وستتوفر قريباً.', 'alborsa' ); ?>
			</p>

			<div class="alb-ct-coming-soon__actions">
				<a class="alb-ct-btn alb-ct-btn--primary" href="<?php echo esc_url( $news_url ); ?>"><?php esc_html_e( 'أخبار وتحليلات السوق', 'alborsa' ); ?></a>
				<a class="alb-ct-btn alb-ct-btn--outline" href="<?php echo esc_url( $markets_url ); ?>"><?php esc_html_e( 'أسعار الأسواق', 'alborsa' ); ?></a>
				<a class="alb-ct-btn alb-ct-btn--outline" href="<?php echo esc_url( $brokers_url ); ?>"><?php esc_html_e( 'مقارنة الوسطاء', 'alborsa' ); ?></a>
			</div>
		</section>
	</div>
</div>
<?php
get_footer();
