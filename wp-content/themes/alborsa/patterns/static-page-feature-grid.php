<?php
/**
 * Title: شبكة بطاقات (عمودان) — ما نقدمه
 * Slug: alborsa/static-page-feature-grid
 * Description: عنوان قسم مع شبكة بطاقات من عمودين لعرض المحاور أو الخدمات.
 * Categories: alborsa-static-pages
 * Post Types: page
 * Keywords: بطاقات, ما نقدمه, شبكة, صفحة ثابتة
 *
 * @package Alborsa
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<!-- wp:heading {"level":2} -->
<h2 class="wp-block-heading"><?php echo esc_html__( 'ما نقدمه', 'alborsa' ); ?></h2>
<!-- /wp:heading -->

<!-- wp:group {"className":"alb-sp-grid alb-sp-grid--2","layout":{"type":"default"}} -->
<div class="wp-block-group alb-sp-grid alb-sp-grid--2">
	<!-- wp:group {"className":"alb-sp-card","layout":{"type":"default"}} -->
	<div class="wp-block-group alb-sp-card">
		<!-- wp:heading {"level":3,"className":"alb-sp-card__title"} -->
		<h3 class="wp-block-heading alb-sp-card__title"><?php echo esc_html__( 'عنوان البطاقة الأولى', 'alborsa' ); ?></h3>
		<!-- /wp:heading -->

		<!-- wp:paragraph {"className":"alb-sp-card__text"} -->
		<p class="alb-sp-card__text"><?php echo esc_html__( 'وصف مختصر يوضح القيمة المقدمة في هذا القسم.', 'alborsa' ); ?></p>
		<!-- /wp:paragraph -->
	</div>
	<!-- /wp:group -->

	<!-- wp:group {"className":"alb-sp-card","layout":{"type":"default"}} -->
	<div class="wp-block-group alb-sp-card">
		<!-- wp:heading {"level":3,"className":"alb-sp-card__title"} -->
		<h3 class="wp-block-heading alb-sp-card__title"><?php echo esc_html__( 'عنوان البطاقة الثانية', 'alborsa' ); ?></h3>
		<!-- /wp:heading -->

		<!-- wp:paragraph {"className":"alb-sp-card__text"} -->
		<p class="alb-sp-card__text"><?php echo esc_html__( 'وصف مختصر يوضح القيمة المقدمة في هذا القسم.', 'alborsa' ); ?></p>
		<!-- /wp:paragraph -->
	</div>
	<!-- /wp:group -->
</div>
<!-- /wp:group -->
