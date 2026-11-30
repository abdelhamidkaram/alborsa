<?php
/**
 * Title: صندوق تنبيه / «ما لا نقدمه»
 * Slug: alborsa/static-page-callout
 * Description: صندوق تنبيه بإطار وخط جانبي بلون الهوية لإبراز الملاحظات والإفصاحات المهمة.
 * Categories: alborsa-static-pages
 * Post Types: page
 * Keywords: تنبيه, إفصاح, ما لا نقدمه, صفحة ثابتة
 *
 * @package Alborsa
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<!-- wp:heading {"level":2} -->
<h2 class="wp-block-heading"><?php echo esc_html__( 'ما لا نقدمه', 'alborsa' ); ?></h2>
<!-- /wp:heading -->

<!-- wp:group {"className":"alb-sp-callout","layout":{"type":"default"}} -->
<div class="wp-block-group alb-sp-callout">
	<!-- wp:paragraph -->
	<p><?php echo esc_html__( 'لا ندير أموالاً، ولا ننفّذ صفقات نيابة عن أحد، ولا نقدم نصيحة استثمارية شخصية.', 'alborsa' ); ?> <strong><?php echo esc_html__( 'قرار الشراء والبيع قرارك المستقل أنت فقط.', 'alborsa' ); ?></strong></p>
	<!-- /wp:paragraph -->
</div>
<!-- /wp:group -->
