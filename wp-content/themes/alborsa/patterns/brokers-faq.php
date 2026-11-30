<?php
/**
 * Title: أسئلة شائعة — الوسطاء
 * Slug: alborsa/brokers-faq
 * Description: قسم الأسئلة الشائعة القابل للطي (3 أسئلة) وفق تصميم صفحة الوسطاء في Figma.
 * Categories: alborsa-brokers
 * Post Types: page
 * Keywords: أسئلة شائعة, وسطاء, تقييم
 * Viewport Width: 1120
 *
 * @package Alborsa
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<!-- wp:group {"className":"alb-bp-faq","layout":{"type":"default"}} -->
<div class="wp-block-group alb-bp-faq">
	<!-- wp:heading {"level":2,"className":"alb-bp-faq__title"} -->
	<h2 class="wp-block-heading alb-bp-faq__title"><?php echo esc_html__( 'أسئلة شائعة', 'alborsa' ); ?></h2>
	<!-- /wp:heading -->

	<!-- wp:details {"showContent":true,"className":"alb-bp-faq__item"} -->
	<details class="wp-block-details alb-bp-faq__item" open><summary><?php echo esc_html__( 'كيف أختار الوسيط المناسب لي؟', 'alborsa' ); ?></summary><!-- wp:paragraph -->
	<p><?php echo esc_html__( 'ابدأ بنوع ما تريد تداوله: أسهم أو فوركس أو كريبتو. ثم قارن الحد الأدنى للإيداع والعمولة وتأكد من الدعم العربي إن كنت تحتاجه. ضع حتى 3 وسطاء في المقارنة لترى الفروق في جدول واحد.', 'alborsa' ); ?></p>
	<!-- /wp:paragraph --></details>
	<!-- /wp:details -->

	<!-- wp:details {"className":"alb-bp-faq__item"} -->
	<details class="wp-block-details alb-bp-faq__item"><summary><?php echo esc_html__( 'ما الفرق بين ترخيص هيئة السوق المالية وسلطة دبي؟', 'alborsa' ); ?></summary><!-- wp:paragraph -->
	<p><?php echo esc_html__( 'هيئة السوق المالية (CMA) تُنظّم الوساطة في السوق السعودية والأسهم المحلية، بينما تُنظّم سلطة دبي للخدمات المالية (DFSA) الوسطاء المرخّصين في مركز دبي المالي العالمي للتداول الدولي والفوركس والأسواق العالمية.', 'alborsa' ); ?></p>
	<!-- /wp:paragraph --></details>
	<!-- /wp:details -->

	<!-- wp:details {"className":"alb-bp-faq__item"} -->
	<details class="wp-block-details alb-bp-faq__item"><summary><?php echo esc_html__( 'ما طرق الإيداع المتاحة؟', 'alborsa' ); ?></summary><!-- wp:paragraph -->
	<p><?php echo esc_html__( 'تختلف طرق الإيداع حسب الوسيط والجهة الرقابية، وتشمل عادةً سداد (SADAD)، ومدى، والتحويل البنكي المحلي والدولي، ويمكنك تصفية القائمة من العمود الجانبي حسب الطريقة المناسبة لك.', 'alborsa' ); ?></p>
	<!-- /wp:paragraph --></details>
	<!-- /wp:details -->
</div>
<!-- /wp:group -->
