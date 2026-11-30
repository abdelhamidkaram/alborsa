<?php
/**
 * Title: بطاقة وسيط في الدليل
 * Slug: alborsa/brokers-card
 * Description: صف وسيط واحد قابل للتعديل داخل قائمة دليل الوسطاء وفق Figma (72:1704): الرتبة، الهوية والوسوم، التقييم، الحد الأدنى، العمولة، المنصات، والإجراءات.
 * Categories: alborsa-brokers
 * Post Types: page
 * Keywords: وسيط, بطاقة وسيط, تقييم, وسطاء
 * Viewport Width: 1120
 *
 * @package Alborsa
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<!-- wp:group {"className":"alb-bp-row","layout":{"type":"default"}} -->
<div class="wp-block-group alb-bp-row">
	<!-- wp:paragraph {"className":"alb-bp-row__rank"} -->
	<p class="alb-bp-row__rank">1</p>
	<!-- /wp:paragraph -->

	<!-- wp:group {"className":"alb-bp-row__identity","layout":{"type":"default"}} -->
	<div class="wp-block-group alb-bp-row__identity">
		<!-- wp:paragraph {"className":"alb-bp-row__mark"} -->
		<p class="alb-bp-row__mark"><?php echo esc_html__( 'ن', 'alborsa' ); ?></p>
		<!-- /wp:paragraph -->

		<!-- wp:group {"className":"alb-bp-row__info","layout":{"type":"default"}} -->
		<div class="wp-block-group alb-bp-row__info">
			<!-- wp:heading {"level":3,"className":"alb-bp-row__name"} -->
			<h3 class="wp-block-heading alb-bp-row__name"><a href="<?php echo esc_url( home_url( '/brokers/' ) ); ?>"><?php echo esc_html__( 'نخيل كابيتال', 'alborsa' ); ?></a></h3>
			<!-- /wp:heading -->

			<!-- wp:group {"className":"alb-bp-row__badges","layout":{"type":"default"}} -->
			<div class="wp-block-group alb-bp-row__badges">
				<!-- wp:paragraph {"className":"alb-bp-badge alb-bp-badge--featured"} -->
				<p class="alb-bp-badge alb-bp-badge--featured"><?php echo esc_html__( 'وسيط الشهر', 'alborsa' ); ?></p>
				<!-- /wp:paragraph -->

				<!-- wp:paragraph {"className":"alb-bp-row__type"} -->
				<p class="alb-bp-row__type"><?php echo esc_html__( 'أسهم', 'alborsa' ); ?></p>
				<!-- /wp:paragraph -->
			</div>
			<!-- /wp:group -->

			<!-- wp:list {"className":"alb-bp-row__tags"} -->
			<ul class="wp-block-list alb-bp-row__tags">
				<!-- wp:list-item -->
				<li><?php echo esc_html__( 'مرخّص (CMA)', 'alborsa' ); ?></li>
				<!-- /wp:list-item -->
				<!-- wp:list-item -->
				<li><?php echo esc_html__( 'متوافق مع SAMA', 'alborsa' ); ?></li>
				<!-- /wp:list-item -->
				<!-- wp:list-item -->
				<li><?php echo esc_html__( 'دعم عربي', 'alborsa' ); ?></li>
				<!-- /wp:list-item -->
				<!-- wp:list-item -->
				<li><?php echo esc_html__( 'رسوم منخفضة', 'alborsa' ); ?></li>
				<!-- /wp:list-item -->
			</ul>
			<!-- /wp:list -->
		</div>
		<!-- /wp:group -->
	</div>
	<!-- /wp:group -->

	<!-- wp:group {"className":"alb-bp-row__score","layout":{"type":"default"}} -->
	<div class="wp-block-group alb-bp-row__score">
		<!-- wp:paragraph {"className":"alb-bp-score-pill"} -->
		<p class="alb-bp-score-pill"><strong>9.2</strong> <span>/10</span></p>
		<!-- /wp:paragraph -->
	</div>
	<!-- /wp:group -->

	<!-- wp:group {"className":"alb-bp-row__metric","layout":{"type":"default"}} -->
	<div class="wp-block-group alb-bp-row__metric">
		<!-- wp:paragraph {"className":"alb-bp-row__metric-label"} -->
		<p class="alb-bp-row__metric-label"><?php echo esc_html__( 'الحد الأدنى', 'alborsa' ); ?></p>
		<!-- /wp:paragraph -->
		<!-- wp:paragraph {"className":"alb-bp-row__metric-value"} -->
		<p class="alb-bp-row__metric-value"><?php echo esc_html__( '1,000 ريال', 'alborsa' ); ?></p>
		<!-- /wp:paragraph -->
	</div>
	<!-- /wp:group -->

	<!-- wp:group {"className":"alb-bp-row__metric","layout":{"type":"default"}} -->
	<div class="wp-block-group alb-bp-row__metric">
		<!-- wp:paragraph {"className":"alb-bp-row__metric-label"} -->
		<p class="alb-bp-row__metric-label"><?php echo esc_html__( 'العمولة', 'alborsa' ); ?></p>
		<!-- /wp:paragraph -->
		<!-- wp:paragraph {"className":"alb-bp-row__metric-value"} -->
		<p class="alb-bp-row__metric-value">0.12%</p>
		<!-- /wp:paragraph -->
	</div>
	<!-- /wp:group -->

	<!-- wp:group {"className":"alb-bp-row__metric alb-bp-row__metric--platforms","layout":{"type":"default"}} -->
	<div class="wp-block-group alb-bp-row__metric alb-bp-row__metric--platforms">
		<!-- wp:paragraph {"className":"alb-bp-row__metric-label"} -->
		<p class="alb-bp-row__metric-label"><?php echo esc_html__( 'المنصات', 'alborsa' ); ?></p>
		<!-- /wp:paragraph -->
		<!-- wp:paragraph {"className":"alb-bp-row__metric-value"} -->
		<p class="alb-bp-row__metric-value"><?php echo esc_html__( 'ويب وجوال', 'alborsa' ); ?></p>
		<!-- /wp:paragraph -->
	</div>
	<!-- /wp:group -->

	<!-- wp:group {"className":"alb-bp-row__actions","layout":{"type":"default"}} -->
	<div class="wp-block-group alb-bp-row__actions">
		<!-- wp:paragraph {"className":"alb-bp-btn alb-bp-btn--primary"} -->
		<p class="alb-bp-btn alb-bp-btn--primary"><a href="<?php echo esc_url( home_url( '/brokers/' ) ); ?>"><?php echo esc_html__( 'افتح حساباً', 'alborsa' ); ?></a></p>
		<!-- /wp:paragraph -->

		<!-- wp:paragraph {"className":"alb-bp-btn alb-bp-btn--secondary"} -->
		<p class="alb-bp-btn alb-bp-btn--secondary"><a href="#alb-compare-tray"><?php echo esc_html__( '+ قارن', 'alborsa' ); ?></a></p>
		<!-- /wp:paragraph -->
	</div>
	<!-- /wp:group -->
</div>
<!-- /wp:group -->
