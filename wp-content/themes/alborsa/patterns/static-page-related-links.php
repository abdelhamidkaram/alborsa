<?php
/**
 * Title: بطاقات «روابط ذات صلة» (3 أعمدة)
 * Slug: alborsa/static-page-related-links
 * Description: شبكة من 3 بطاقات روابط سريعة لصفحات السياسات والإفصاحات والتواصل.
 * Categories: alborsa-static-pages
 * Post Types: page
 * Keywords: روابط ذات صلة, بطاقات روابط, صفحة ثابتة
 *
 * @package Alborsa
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<!-- wp:heading {"level":2} -->
<h2 class="wp-block-heading"><?php echo esc_html__( 'روابط ذات صلة', 'alborsa' ); ?></h2>
<!-- /wp:heading -->

<!-- wp:group {"className":"alb-sp-grid alb-sp-grid--3","layout":{"type":"default"}} -->
<div class="wp-block-group alb-sp-grid alb-sp-grid--3">
	<!-- wp:group {"className":"alb-sp-link-card","layout":{"type":"default"}} -->
	<div class="wp-block-group alb-sp-link-card">
		<!-- wp:paragraph {"className":"alb-sp-link-card__title"} -->
		<p class="alb-sp-link-card__title"><a href="<?php echo esc_url( home_url( '/editorial-policy/' ) ); ?>"><?php echo esc_html__( 'السياسة التحريرية', 'alborsa' ); ?></a></p>
		<!-- /wp:paragraph -->

		<!-- wp:paragraph {"className":"alb-sp-link-card__desc"} -->
		<p class="alb-sp-link-card__desc"><?php echo esc_html__( 'كيف نكتب ونراجع ونصحح', 'alborsa' ); ?></p>
		<!-- /wp:paragraph -->
	</div>
	<!-- /wp:group -->

	<!-- wp:group {"className":"alb-sp-link-card","layout":{"type":"default"}} -->
	<div class="wp-block-group alb-sp-link-card">
		<!-- wp:paragraph {"className":"alb-sp-link-card__title"} -->
		<p class="alb-sp-link-card__title"><a href="<?php echo esc_url( home_url( '/disclosures/' ) ); ?>"><?php echo esc_html__( 'الإفصاحات', 'alborsa' ); ?></a></p>
		<!-- /wp:paragraph -->

		<!-- wp:paragraph {"className":"alb-sp-link-card__desc"} -->
		<p class="alb-sp-link-card__desc"><?php echo esc_html__( 'كيف نربح وعلاقتنا بوسطاء العمولة', 'alborsa' ); ?></p>
		<!-- /wp:paragraph -->
	</div>
	<!-- /wp:group -->

	<!-- wp:group {"className":"alb-sp-link-card","layout":{"type":"default"}} -->
	<div class="wp-block-group alb-sp-link-card">
		<!-- wp:paragraph {"className":"alb-sp-link-card__title"} -->
		<p class="alb-sp-link-card__title"><a href="<?php echo esc_url( home_url( '/contact/' ) ); ?>"><?php echo esc_html__( 'تواصل معنا', 'alborsa' ); ?></a></p>
		<!-- /wp:paragraph -->

		<!-- wp:paragraph {"className":"alb-sp-link-card__desc"} -->
		<p class="alb-sp-link-card__desc"><?php echo esc_html__( 'استفسار أو تصحيح أو شراكة', 'alborsa' ); ?></p>
		<!-- /wp:paragraph -->
	</div>
	<!-- /wp:group -->
</div>
<!-- /wp:group -->
