<?php
/**
 * Title: صفحة من نحن — القالب الكامل
 * Slug: alborsa/static-page-about
 * Description: القالب الكامل لصفحة «من نحن»: بطاقة باختصار، المقدمة، ما نقدمه، ما لا نقدمه، فريق التحرير، وروابط ذات صلة.
 * Categories: alborsa-static-pages
 * Post Types: page
 * Block Types: core/post-content
 * Keywords: من نحن, عن البورصة, صفحة ثابتة, فريق التحرير
 * Viewport Width: 1120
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
	<p><?php echo esc_html__( 'موقع عربي للمستثمر الفرد في الخليج: أسعار وأدوات ومراجعات وسطاء. لا ندير أموالاً ولا نقدم نصيحة شخصية.', 'alborsa' ); ?></p>
	<!-- /wp:paragraph -->
</div>
<!-- /wp:group -->

<!-- wp:paragraph {"className":"alb-sp-lead"} -->
<p class="alb-sp-lead"><?php echo esc_html__( 'البورصة موقع عربي للمستثمر الفرد في الخليج. نعرض الأسعار، ونبني أدوات تداول مجانية، ونراجع الوسطاء بعد فتح حسابات فعلية لديهم.', 'alborsa' ); ?></p>
<!-- /wp:paragraph -->

<!-- wp:heading {"level":2} -->
<h2 class="wp-block-heading"><?php echo esc_html__( 'ما نقدمه', 'alborsa' ); ?></h2>
<!-- /wp:heading -->

<!-- wp:group {"className":"alb-sp-grid alb-sp-grid--2","layout":{"type":"default"}} -->
<div class="wp-block-group alb-sp-grid alb-sp-grid--2">
	<!-- wp:group {"className":"alb-sp-card","layout":{"type":"default"}} -->
	<div class="wp-block-group alb-sp-card">
		<!-- wp:heading {"level":3,"className":"alb-sp-card__title"} -->
		<h3 class="wp-block-heading alb-sp-card__title"><?php echo esc_html__( 'الأسواق', 'alborsa' ); ?></h3>
		<!-- /wp:heading -->

		<!-- wp:paragraph {"className":"alb-sp-card__text"} -->
		<p class="alb-sp-card__text"><?php echo esc_html__( 'أسعار تداول ودبي وأبوظبي والفوركس والسلع والكريبتو مع بيان حالة التحديث.', 'alborsa' ); ?></p>
		<!-- /wp:paragraph -->
	</div>
	<!-- /wp:group -->

	<!-- wp:group {"className":"alb-sp-card","layout":{"type":"default"}} -->
	<div class="wp-block-group alb-sp-card">
		<!-- wp:heading {"level":3,"className":"alb-sp-card__title"} -->
		<h3 class="wp-block-heading alb-sp-card__title"><?php echo esc_html__( 'الأدوات', 'alborsa' ); ?></h3>
		<!-- /wp:heading -->

		<!-- wp:paragraph {"className":"alb-sp-card__text"} -->
		<p class="alb-sp-card__text"><?php echo esc_html__( 'حاسبات مجانية تعمل دون تسجيل وبنتائج وشروح واضحة.', 'alborsa' ); ?></p>
		<!-- /wp:paragraph -->
	</div>
	<!-- /wp:group -->

	<!-- wp:group {"className":"alb-sp-card","layout":{"type":"default"}} -->
	<div class="wp-block-group alb-sp-card">
		<!-- wp:heading {"level":3,"className":"alb-sp-card__title"} -->
		<h3 class="wp-block-heading alb-sp-card__title"><?php echo esc_html__( 'الوسطاء', 'alborsa' ); ?></h3>
		<!-- /wp:heading -->

		<!-- wp:paragraph {"className":"alb-sp-card__text"} -->
		<p class="alb-sp-card__text"><?php echo esc_html__( 'تقييم عن تجربة بمرجع مستقل، استناداً إلى معايير موضوعية موثقة.', 'alborsa' ); ?></p>
		<!-- /wp:paragraph -->
	</div>
	<!-- /wp:group -->

	<!-- wp:group {"className":"alb-sp-card","layout":{"type":"default"}} -->
	<div class="wp-block-group alb-sp-card">
		<!-- wp:heading {"level":3,"className":"alb-sp-card__title"} -->
		<h3 class="wp-block-heading alb-sp-card__title"><?php echo esc_html__( 'التعليم', 'alborsa' ); ?></h3>
		<!-- /wp:heading -->

		<!-- wp:paragraph {"className":"alb-sp-card__text"} -->
		<p class="alb-sp-card__text"><?php echo esc_html__( 'مسارات تعليمية متدرجة تبدأ من المفاهيم الأساسية حتى التطبيق العملي.', 'alborsa' ); ?></p>
		<!-- /wp:paragraph -->
	</div>
	<!-- /wp:group -->
</div>
<!-- /wp:group -->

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
			<h3 class="wp-block-heading alb-sp-team-card__name"><?php echo esc_html__( 'نورة العتيبي', 'alborsa' ); ?></h3>
			<!-- /wp:heading -->

			<!-- wp:paragraph {"className":"alb-sp-team-card__role"} -->
			<p class="alb-sp-team-card__role"><?php echo esc_html__( 'محللة أسواق', 'alborsa' ); ?></p>
			<!-- /wp:paragraph -->

			<!-- wp:paragraph {"className":"alb-sp-team-card__bio"} -->
			<p class="alb-sp-team-card__bio"><?php echo esc_html__( 'تتابع الأسهم السعودية والخليجية منذ 8 سنوات، ومتخصصة في قطاعي البنوك والطاقة.', 'alborsa' ); ?></p>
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
			<h3 class="wp-block-heading alb-sp-team-card__name"><?php echo esc_html__( 'فهد القحطاني', 'alborsa' ); ?></h3>
			<!-- /wp:heading -->

			<!-- wp:paragraph {"className":"alb-sp-team-card__role"} -->
			<p class="alb-sp-team-card__role"><?php echo esc_html__( 'مراجع وسطاء', 'alborsa' ); ?></p>
			<!-- /wp:paragraph -->

			<!-- wp:paragraph {"className":"alb-sp-team-card__bio"} -->
			<p class="alb-sp-team-card__bio"><?php echo esc_html__( 'خبرة 6 سنوات في الأسواق الخليجية، يختبر المنصات بفتح حسابات حقيقية وتنفيذ عمليات فعلية.', 'alborsa' ); ?></p>
			<!-- /wp:paragraph -->
		</div>
		<!-- /wp:group -->
	</div>
	<!-- /wp:group -->
</div>
<!-- /wp:group -->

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
