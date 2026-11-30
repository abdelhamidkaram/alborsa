<?php
/**
 * Title: بطاقة «باختصار» للصفحات الثابتة
 * Slug: alborsa/static-page-summary
 * Description: بطاقة ملخص مميزة بخط جانبي أزرق وعنوان H2 يظهر تلقائياً في فهرس الصفحة.
 * Categories: alborsa-static-pages
 * Post Types: page
 * Keywords: باختصار, ملخص, صفحة ثابتة
 *
 * @package Alborsa
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<!-- wp:group {"className":"alb-sp-summary","layout":{"type":"default"}} -->
<div class="wp-block-group alb-sp-summary">
	<!-- wp:heading {"level":2} -->
	<h2 class="wp-block-heading"><?php echo esc_html__( 'باختصار', 'alborsa' ); ?></h2>
	<!-- /wp:heading -->

	<!-- wp:paragraph -->
	<p><?php echo esc_html__( 'اكتب هنا ملخصاً واضحاً ومباشراً للصفحة في سطرين.', 'alborsa' ); ?></p>
	<!-- /wp:paragraph -->
</div>
<!-- /wp:group -->
