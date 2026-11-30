<?php
/**
 * Title: بطاقات فريق التحرير
 * Slug: alborsa/static-page-team-grid
 * Description: شبكة من عمودين لبطاقات أعضاء فريق التحرير بالحرف الأول والاسم والمسمى والنبذة.
 * Categories: alborsa-static-pages
 * Post Types: page
 * Keywords: فريق التحرير, كتاب, مراجعون, صفحة ثابتة
 *
 * @package Alborsa
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<!-- wp:heading {"level":2} -->
<h2 class="wp-block-heading"><?php echo esc_html__( 'فريق التحرير', 'alborsa' ); ?></h2>
<!-- /wp:heading -->

<!-- wp:group {"className":"alb-sp-grid alb-sp-grid--2","layout":{"type":"default"}} -->
<div class="wp-block-group alb-sp-grid alb-sp-grid--2">
	<!-- wp:group {"className":"alb-sp-team-card","layout":{"type":"default"}} -->
	<div class="wp-block-group alb-sp-team-card">
		<!-- wp:paragraph {"className":"alb-sp-team-card__avatar"} -->
		<p class="alb-sp-team-card__avatar"><?php echo esc_html__( 'ن', 'alborsa' ); ?></p>
		<!-- /wp:paragraph -->

		<!-- wp:group {"className":"alb-sp-team-card__body","layout":{"type":"default"}} -->
		<div class="wp-block-group alb-sp-team-card__body">
			<!-- wp:heading {"level":3,"className":"alb-sp-team-card__name"} -->
			<h3 class="wp-block-heading alb-sp-team-card__name"><?php echo esc_html__( 'اسم الكاتب أو المحلل', 'alborsa' ); ?></h3>
			<!-- /wp:heading -->

			<!-- wp:paragraph {"className":"alb-sp-team-card__role"} -->
			<p class="alb-sp-team-card__role"><?php echo esc_html__( 'المسمى التحريري', 'alborsa' ); ?></p>
			<!-- /wp:paragraph -->

			<!-- wp:paragraph {"className":"alb-sp-team-card__bio"} -->
			<p class="alb-sp-team-card__bio"><?php echo esc_html__( 'نبذة مهنية مختصرة عن الخبرة ومجال التخصص.', 'alborsa' ); ?></p>
			<!-- /wp:paragraph -->
		</div>
		<!-- /wp:group -->
	</div>
	<!-- /wp:group -->

	<!-- wp:group {"className":"alb-sp-team-card","layout":{"type":"default"}} -->
	<div class="wp-block-group alb-sp-team-card">
		<!-- wp:paragraph {"className":"alb-sp-team-card__avatar"} -->
		<p class="alb-sp-team-card__avatar"><?php echo esc_html__( 'ف', 'alborsa' ); ?></p>
		<!-- /wp:paragraph -->

		<!-- wp:group {"className":"alb-sp-team-card__body","layout":{"type":"default"}} -->
		<div class="wp-block-group alb-sp-team-card__body">
			<!-- wp:heading {"level":3,"className":"alb-sp-team-card__name"} -->
			<h3 class="wp-block-heading alb-sp-team-card__name"><?php echo esc_html__( 'اسم المراجع', 'alborsa' ); ?></h3>
			<!-- /wp:heading -->

			<!-- wp:paragraph {"className":"alb-sp-team-card__role"} -->
			<p class="alb-sp-team-card__role"><?php echo esc_html__( 'مراجع وسطاء', 'alborsa' ); ?></p>
			<!-- /wp:paragraph -->

			<!-- wp:paragraph {"className":"alb-sp-team-card__bio"} -->
			<p class="alb-sp-team-card__bio"><?php echo esc_html__( 'نبذة مهنية مختصرة عن الخبرة ومنهجية المراجعة.', 'alborsa' ); ?></p>
			<!-- /wp:paragraph -->
		</div>
		<!-- /wp:group -->
	</div>
	<!-- /wp:group -->
</div>
<!-- /wp:group -->
