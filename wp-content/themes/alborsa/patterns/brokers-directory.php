<?php
/**
 * Title: صفحة الوسطاء — القالب الكامل
 * Slug: alborsa/brokers-directory
 * Description: القالب الكامل لصفحة دليل الوسطاء وفق تصميم Figma (72:1640): مسار التصفح، الترويسة، التبويبات، عمود التصفية (الترخيص / الدعم / طرق الإيداع)، جدول الوسطاء الثمانية (الحد الأدنى / العمولة / المنصات)، الترقيم، الأسئلة الشائعة، وبطاقة كيف نقيم الوسطاء.
 * Categories: alborsa-brokers
 * Post Types: page
 * Block Types: core/post-content
 * Keywords: وسطاء, دليل الوسطاء, مقارنة الوسطاء, تقييم الوسطاء
 * Viewport Width: 1440
 *
 * @package Alborsa
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$alb_brokers_url = home_url( '/brokers/' );
$alb_policy_url  = home_url( '/editorial-policy/' );

$alb_sample_brokers = array(
	array(
		'rank'       => 1,
		'monogram'   => __( 'ن', 'alborsa' ),
		'name'       => __( 'نخيل كابيتال', 'alborsa' ),
		'badge'      => __( 'وسيط الشهر', 'alborsa' ),
		'type'       => __( 'أسهم', 'alborsa' ),
		'tags'       => array( __( 'مرخّص (CMA)', 'alborsa' ), __( 'متوافق مع SAMA', 'alborsa' ), __( 'دعم عربي', 'alborsa' ), __( 'رسوم منخفضة', 'alborsa' ) ),
		'score'      => '9.2',
		'deposit'    => __( '1,000 ريال', 'alborsa' ),
		'commission' => '0.12%',
		'platforms'  => __( 'ويب وجوال', 'alborsa' ),
	),
	array(
		'rank'       => 2,
		'monogram'   => __( 'م', 'alborsa' ),
		'name'       => __( 'مرفأ للأسهم', 'alborsa' ),
		'badge'      => '',
		'type'       => __( 'أسهم', 'alborsa' ),
		'tags'       => array( __( 'مرخّص (CMA)', 'alborsa' ), __( 'متوافق مع SAMA', 'alborsa' ), __( 'دعم عربي', 'alborsa' ) ),
		'score'      => '8.9',
		'deposit'    => __( '500 ريال', 'alborsa' ),
		'commission' => '0.15%',
		'platforms'  => __( 'ويب وجوال', 'alborsa' ),
	),
	array(
		'rank'       => 3,
		'monogram'   => __( 'ب', 'alborsa' ),
		'name'       => __( 'برج الرياض المالية', 'alborsa' ),
		'badge'      => '',
		'type'       => __( 'أسهم وفوركس', 'alborsa' ),
		'tags'       => array( __( 'مرخّص (CMA)', 'alborsa' ), __( 'متوافق مع SAMA', 'alborsa' ), __( 'رسوم منخفضة', 'alborsa' ) ),
		'score'      => '8.7',
		'deposit'    => __( '2,000 ريال', 'alborsa' ),
		'commission' => '0.09%',
		'platforms'  => __( 'ويب وسطح مكتب', 'alborsa' ),
	),
	array(
		'rank'       => 4,
		'monogram'   => __( 'أ', 'alborsa' ),
		'name'       => __( 'أفق كابيتال', 'alborsa' ),
		'badge'      => '',
		'type'       => __( 'أسهم وكريبتو', 'alborsa' ),
		'tags'       => array( __( 'مرخّص (CMA)', 'alborsa' ), __( 'دعم عربي', 'alborsa' ) ),
		'score'      => '8.5',
		'deposit'    => __( '1,000 ريال', 'alborsa' ),
		'commission' => '0.14%',
		'platforms'  => __( 'ويب وجوال', 'alborsa' ),
	),
	array(
		'rank'       => 5,
		'monogram'   => __( 'س', 'alborsa' ),
		'name'       => __( 'سدير للتداول', 'alborsa' ),
		'badge'      => '',
		'type'       => __( 'أسهم', 'alborsa' ),
		'tags'       => array( __( 'مرخّص (CMA)', 'alborsa' ), __( 'دعم عربي', 'alborsa' ) ),
		'score'      => '8.3',
		'deposit'    => __( 'بلا حد أدنى', 'alborsa' ),
		'commission' => '0.18%',
		'platforms'  => __( 'جوال', 'alborsa' ),
	),
	array(
		'rank'       => 6,
		'monogram'   => __( 'خ', 'alborsa' ),
		'name'       => __( 'الخليج ماركتس', 'alborsa' ),
		'badge'      => '',
		'type'       => __( 'فوركس', 'alborsa' ),
		'tags'       => array( __( 'مرخّص (DFSA)', 'alborsa' ), __( 'دعم عربي', 'alborsa' ), __( 'رسوم منخفضة', 'alborsa' ) ),
		'score'      => '8.1',
		'deposit'    => __( '1,500 ريال', 'alborsa' ),
		'commission' => __( 'فروقات من 0.8', 'alborsa' ),
		'platforms'  => __( 'ويب وسطح مكتب', 'alborsa' ),
	),
	array(
		'rank'       => 7,
		'monogram'   => __( 'و', 'alborsa' ),
		'name'       => __( 'واحة للوساطة', 'alborsa' ),
		'badge'      => '',
		'type'       => __( 'أسهم', 'alborsa' ),
		'tags'       => array( __( 'مرخّص (CMA)', 'alborsa' ), __( 'دعم عربي', 'alborsa' ) ),
		'score'      => '7.8',
		'deposit'    => __( '5,000 ريال', 'alborsa' ),
		'commission' => '0.20%',
		'platforms'  => __( 'ويب', 'alborsa' ),
	),
	array(
		'rank'       => 8,
		'monogram'   => __( 'ب', 'alborsa' ),
		'name'       => __( 'بوصلة للتداول', 'alborsa' ),
		'badge'      => '',
		'type'       => __( 'فوركس وكريبتو', 'alborsa' ),
		'tags'       => array( __( 'مرخّص (DFSA)', 'alborsa' ), __( 'رسوم منخفضة', 'alborsa' ) ),
		'score'      => '7.6',
		'deposit'    => __( '100 ريال', 'alborsa' ),
		'commission' => '0.07%',
		'platforms'  => __( 'ويب وجوال', 'alborsa' ),
	),
);
?>
<!-- wp:group {"className":"alb-bp-page","layout":{"type":"default"}} -->
<div class="wp-block-group alb-bp-page">
	<!-- wp:group {"className":"alb-bp-hero","layout":{"type":"default"}} -->
	<div class="wp-block-group alb-bp-hero">
		<!-- wp:paragraph {"className":"alb-bp-breadcrumbs"} -->
		<p class="alb-bp-breadcrumbs"><a href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php echo esc_html__( 'الرئيسية', 'alborsa' ); ?></a> <span>‹</span> <span><?php echo esc_html__( 'الوسطاء', 'alborsa' ); ?></span></p>
		<!-- /wp:paragraph -->

		<!-- wp:heading {"level":1,"className":"alb-bp-hero__title"} -->
		<h1 class="wp-block-heading alb-bp-hero__title"><?php echo esc_html__( 'الوسطاء', 'alborsa' ); ?></h1>
		<!-- /wp:heading -->

		<!-- wp:paragraph {"className":"alb-bp-hero__subtitle"} -->
		<p class="alb-bp-hero__subtitle"><strong><?php echo esc_html( (string) count( $alb_sample_brokers ) ); ?></strong> <?php echo esc_html__( 'وسطاء مرخّصين، مرتّبون حسب تقييم فريق البورصة.', 'alborsa' ); ?></p>
		<!-- /wp:paragraph -->

		<!-- wp:paragraph {"className":"alb-bp-disclosure"} -->
		<p class="alb-bp-disclosure"><?php echo esc_html__( 'قد نحصل على عمولة عند فتح حساب عبر روابطنا، ولا يغيّر ذلك الترتيب.', 'alborsa' ); ?> <a href="<?php echo esc_url( $alb_policy_url ); ?>"><?php echo esc_html__( 'كيف نقيّم', 'alborsa' ); ?></a></p>
		<!-- /wp:paragraph -->
	</div>
	<!-- /wp:group -->

	<!-- wp:group {"className":"alb-bp-toolbar","layout":{"type":"default"}} -->
	<div class="wp-block-group alb-bp-toolbar">
		<!-- wp:group {"className":"alb-bp-tabs","layout":{"type":"default"}} -->
		<div class="wp-block-group alb-bp-tabs">
			<!-- wp:paragraph {"className":"alb-bp-tab is-active"} -->
			<p class="alb-bp-tab is-active"><?php echo esc_html__( 'الكل', 'alborsa' ); ?> <small>8</small></p>
			<!-- /wp:paragraph -->
			<!-- wp:paragraph {"className":"alb-bp-tab"} -->
			<p class="alb-bp-tab"><?php echo esc_html__( 'أسهم', 'alborsa' ); ?> <small>6</small></p>
			<!-- /wp:paragraph -->
			<!-- wp:paragraph {"className":"alb-bp-tab"} -->
			<p class="alb-bp-tab"><?php echo esc_html__( 'فوركس', 'alborsa' ); ?> <small>3</small></p>
			<!-- /wp:paragraph -->
			<!-- wp:paragraph {"className":"alb-bp-tab"} -->
			<p class="alb-bp-tab"><?php echo esc_html__( 'كريبتو', 'alborsa' ); ?> <small>2</small></p>
			<!-- /wp:paragraph -->
		</div>
		<!-- /wp:group -->

		<!-- wp:group {"className":"alb-bp-sort","layout":{"type":"default"}} -->
		<div class="wp-block-group alb-bp-sort">
			<!-- wp:paragraph {"className":"alb-bp-sort__label"} -->
			<p class="alb-bp-sort__label"><?php echo esc_html__( 'الترتيب', 'alborsa' ); ?></p>
			<!-- /wp:paragraph -->
			<!-- wp:paragraph {"className":"alb-bp-sort__value"} -->
			<p class="alb-bp-sort__value"><?php echo esc_html__( 'الأعلى تقييماً', 'alborsa' ); ?></p>
			<!-- /wp:paragraph -->
		</div>
		<!-- /wp:group -->
	</div>
	<!-- /wp:group -->

	<!-- wp:group {"className":"alb-bp-layout","layout":{"type":"default"}} -->
	<div class="wp-block-group alb-bp-layout">
		<!-- wp:group {"className":"alb-bp-filters","layout":{"type":"default"}} -->
		<div class="wp-block-group alb-bp-filters">
			<!-- wp:heading {"level":2,"className":"alb-bp-filters__title"} -->
			<h2 class="wp-block-heading alb-bp-filters__title"><?php echo esc_html__( 'تصفية', 'alborsa' ); ?></h2>
			<!-- /wp:heading -->

			<!-- wp:group {"className":"alb-bp-filter-group","layout":{"type":"default"}} -->
			<div class="wp-block-group alb-bp-filter-group">
				<!-- wp:heading {"level":3,"className":"alb-bp-filter-group__title"} -->
				<h3 class="wp-block-heading alb-bp-filter-group__title"><?php echo esc_html__( 'الترخيص', 'alborsa' ); ?></h3>
				<!-- /wp:heading -->
				<!-- wp:list {"className":"alb-bp-filter-list"} -->
				<ul class="wp-block-list alb-bp-filter-list">
					<!-- wp:list-item -->
					<li><?php echo esc_html__( 'هيئة السوق المالية (CMA)', 'alborsa' ); ?></li>
					<!-- /wp:list-item -->
					<!-- wp:list-item -->
					<li><?php echo esc_html__( 'متوافق مع SAMA', 'alborsa' ); ?></li>
					<!-- /wp:list-item -->
					<!-- wp:list-item -->
					<li><?php echo esc_html__( 'سلطة دبي (DFSA)', 'alborsa' ); ?></li>
					<!-- /wp:list-item -->
				</ul>
				<!-- /wp:list -->
			</div>
			<!-- /wp:group -->

			<!-- wp:group {"className":"alb-bp-filter-group","layout":{"type":"default"}} -->
			<div class="wp-block-group alb-bp-filter-group">
				<!-- wp:heading {"level":3,"className":"alb-bp-filter-group__title"} -->
				<h3 class="wp-block-heading alb-bp-filter-group__title"><?php echo esc_html__( 'الدعم', 'alborsa' ); ?></h3>
				<!-- /wp:heading -->
				<!-- wp:list {"className":"alb-bp-filter-list"} -->
				<ul class="wp-block-list alb-bp-filter-list">
					<!-- wp:list-item -->
					<li><?php echo esc_html__( 'دعم عربي', 'alborsa' ); ?></li>
					<!-- /wp:list-item -->
				</ul>
				<!-- /wp:list -->
			</div>
			<!-- /wp:group -->

			<!-- wp:group {"className":"alb-bp-filter-group","layout":{"type":"default"}} -->
			<div class="wp-block-group alb-bp-filter-group">
				<!-- wp:heading {"level":3,"className":"alb-bp-filter-group__title"} -->
				<h3 class="wp-block-heading alb-bp-filter-group__title"><?php echo esc_html__( 'طرق الإيداع', 'alborsa' ); ?></h3>
				<!-- /wp:heading -->
				<!-- wp:list {"className":"alb-bp-filter-list"} -->
				<ul class="wp-block-list alb-bp-filter-list">
					<!-- wp:list-item -->
					<li>SADAD</li>
					<!-- /wp:list-item -->
					<!-- wp:list-item -->
					<li><?php echo esc_html__( 'مدى', 'alborsa' ); ?></li>
					<!-- /wp:list-item -->
					<!-- wp:list-item -->
					<li><?php echo esc_html__( 'تحويل بنكي', 'alborsa' ); ?></li>
					<!-- /wp:list-item -->
				</ul>
				<!-- /wp:list -->
			</div>
			<!-- /wp:group -->
		</div>
		<!-- /wp:group -->

		<!-- wp:group {"className":"alb-bp-main","layout":{"type":"default"}} -->
		<div class="wp-block-group alb-bp-main">
			<!-- wp:group {"className":"alb-bp-list-head","layout":{"type":"default"}} -->
			<div class="wp-block-group alb-bp-list-head">
				<!-- wp:paragraph {"className":"alb-bp-list-head__broker"} -->
				<p class="alb-bp-list-head__broker"><?php echo esc_html__( 'الوسيط', 'alborsa' ); ?></p>
				<!-- /wp:paragraph -->
				<!-- wp:paragraph -->
				<p><?php echo esc_html__( 'التقييم', 'alborsa' ); ?></p>
				<!-- /wp:paragraph -->
				<!-- wp:paragraph -->
				<p><?php echo esc_html__( 'الحد الأدنى', 'alborsa' ); ?></p>
				<!-- /wp:paragraph -->
				<!-- wp:paragraph -->
				<p><?php echo esc_html__( 'العمولة', 'alborsa' ); ?></p>
				<!-- /wp:paragraph -->
				<!-- wp:paragraph -->
				<p><?php echo esc_html__( 'المنصات', 'alborsa' ); ?></p>
				<!-- /wp:paragraph -->
				<!-- wp:paragraph {"className":"alb-bp-list-head__spacer"} -->
				<p class="alb-bp-list-head__spacer" aria-hidden="true"></p>
				<!-- /wp:paragraph -->
			</div>
			<!-- /wp:group -->

			<!-- wp:group {"className":"alb-bp-list","layout":{"type":"default"}} -->
			<div class="wp-block-group alb-bp-list">
				<?php foreach ( $alb_sample_brokers as $alb_broker ) : ?>
					<!-- wp:group {"className":"alb-bp-row","layout":{"type":"default"}} -->
					<div class="wp-block-group alb-bp-row">
						<!-- wp:paragraph {"className":"alb-bp-row__rank"} -->
						<p class="alb-bp-row__rank"><?php echo esc_html( (string) $alb_broker['rank'] ); ?></p>
						<!-- /wp:paragraph -->

						<!-- wp:group {"className":"alb-bp-row__identity","layout":{"type":"default"}} -->
						<div class="wp-block-group alb-bp-row__identity">
							<!-- wp:paragraph {"className":"alb-bp-row__mark"} -->
							<p class="alb-bp-row__mark"><?php echo esc_html( $alb_broker['monogram'] ); ?></p>
							<!-- /wp:paragraph -->

							<!-- wp:group {"className":"alb-bp-row__info","layout":{"type":"default"}} -->
							<div class="wp-block-group alb-bp-row__info">
								<!-- wp:heading {"level":3,"className":"alb-bp-row__name"} -->
								<h3 class="wp-block-heading alb-bp-row__name"><a href="<?php echo esc_url( $alb_brokers_url ); ?>"><?php echo esc_html( $alb_broker['name'] ); ?></a></h3>
								<!-- /wp:heading -->

								<!-- wp:group {"className":"alb-bp-row__badges","layout":{"type":"default"}} -->
								<div class="wp-block-group alb-bp-row__badges">
									<?php if ( '' !== $alb_broker['badge'] ) : ?>
										<!-- wp:paragraph {"className":"alb-bp-badge alb-bp-badge--featured"} -->
										<p class="alb-bp-badge alb-bp-badge--featured"><?php echo esc_html( $alb_broker['badge'] ); ?></p>
										<!-- /wp:paragraph -->
									<?php endif; ?>

									<!-- wp:paragraph {"className":"alb-bp-row__type"} -->
									<p class="alb-bp-row__type"><?php echo esc_html( $alb_broker['type'] ); ?></p>
									<!-- /wp:paragraph -->
								</div>
								<!-- /wp:group -->

								<!-- wp:list {"className":"alb-bp-row__tags"} -->
								<ul class="wp-block-list alb-bp-row__tags">
									<?php foreach ( $alb_broker['tags'] as $alb_tag ) : ?>
										<!-- wp:list-item -->
										<li><?php echo esc_html( $alb_tag ); ?></li>
										<!-- /wp:list-item -->
									<?php endforeach; ?>
								</ul>
								<!-- /wp:list -->
							</div>
							<!-- /wp:group -->
						</div>
						<!-- /wp:group -->

						<!-- wp:group {"className":"alb-bp-row__score","layout":{"type":"default"}} -->
						<div class="wp-block-group alb-bp-row__score">
							<!-- wp:paragraph {"className":"alb-bp-score-pill"} -->
							<p class="alb-bp-score-pill"><strong><?php echo esc_html( $alb_broker['score'] ); ?></strong> <span>/10</span></p>
							<!-- /wp:paragraph -->
						</div>
						<!-- /wp:group -->

						<!-- wp:group {"className":"alb-bp-row__metric","layout":{"type":"default"}} -->
						<div class="wp-block-group alb-bp-row__metric">
							<!-- wp:paragraph {"className":"alb-bp-row__metric-label"} -->
							<p class="alb-bp-row__metric-label"><?php echo esc_html__( 'الحد الأدنى', 'alborsa' ); ?></p>
							<!-- /wp:paragraph -->
							<!-- wp:paragraph {"className":"alb-bp-row__metric-value"} -->
							<p class="alb-bp-row__metric-value"><?php echo esc_html( $alb_broker['deposit'] ); ?></p>
							<!-- /wp:paragraph -->
						</div>
						<!-- /wp:group -->

						<!-- wp:group {"className":"alb-bp-row__metric","layout":{"type":"default"}} -->
						<div class="wp-block-group alb-bp-row__metric">
							<!-- wp:paragraph {"className":"alb-bp-row__metric-label"} -->
							<p class="alb-bp-row__metric-label"><?php echo esc_html__( 'العمولة', 'alborsa' ); ?></p>
							<!-- /wp:paragraph -->
							<!-- wp:paragraph {"className":"alb-bp-row__metric-value"} -->
							<p class="alb-bp-row__metric-value"><?php echo esc_html( $alb_broker['commission'] ); ?></p>
							<!-- /wp:paragraph -->
						</div>
						<!-- /wp:group -->

						<!-- wp:group {"className":"alb-bp-row__metric alb-bp-row__metric--platforms","layout":{"type":"default"}} -->
						<div class="wp-block-group alb-bp-row__metric alb-bp-row__metric--platforms">
							<!-- wp:paragraph {"className":"alb-bp-row__metric-label"} -->
							<p class="alb-bp-row__metric-label"><?php echo esc_html__( 'المنصات', 'alborsa' ); ?></p>
							<!-- /wp:paragraph -->
							<!-- wp:paragraph {"className":"alb-bp-row__metric-value"} -->
							<p class="alb-bp-row__metric-value"><?php echo esc_html( $alb_broker['platforms'] ); ?></p>
							<!-- /wp:paragraph -->
						</div>
						<!-- /wp:group -->

						<!-- wp:group {"className":"alb-bp-row__actions","layout":{"type":"default"}} -->
						<div class="wp-block-group alb-bp-row__actions">
							<!-- wp:paragraph {"className":"alb-bp-btn alb-bp-btn--primary"} -->
							<p class="alb-bp-btn alb-bp-btn--primary"><a href="<?php echo esc_url( $alb_brokers_url ); ?>"><?php echo esc_html__( 'افتح حساباً', 'alborsa' ); ?></a></p>
							<!-- /wp:paragraph -->

							<!-- wp:paragraph {"className":"alb-bp-btn alb-bp-btn--secondary"} -->
							<p class="alb-bp-btn alb-bp-btn--secondary"><a href="#alb-compare-tray"><?php echo esc_html__( '+ قارن', 'alborsa' ); ?></a></p>
							<!-- /wp:paragraph -->
						</div>
						<!-- /wp:group -->
					</div>
					<!-- /wp:group -->
				<?php endforeach; ?>
			</div>
			<!-- /wp:group -->

			<!-- wp:group {"className":"alb-bp-pagination","layout":{"type":"default"}} -->
			<div class="wp-block-group alb-bp-pagination">
				<!-- wp:paragraph {"className":"alb-bp-page-btn is-disabled"} -->
				<p class="alb-bp-page-btn is-disabled" aria-hidden="true">›</p>
				<!-- /wp:paragraph -->
				<!-- wp:paragraph {"className":"alb-bp-page-btn is-current"} -->
				<p class="alb-bp-page-btn is-current">1</p>
				<!-- /wp:paragraph -->
				<!-- wp:paragraph {"className":"alb-bp-page-btn"} -->
				<p class="alb-bp-page-btn"><a href="<?php echo esc_url( $alb_brokers_url ); ?>">2</a></p>
				<!-- /wp:paragraph -->
				<!-- wp:paragraph {"className":"alb-bp-page-btn"} -->
				<p class="alb-bp-page-btn"><a href="<?php echo esc_url( $alb_brokers_url ); ?>">‹</a></p>
				<!-- /wp:paragraph -->
			</div>
			<!-- /wp:group -->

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

			<!-- wp:group {"className":"alb-bp-notice","layout":{"type":"default"}} -->
			<div class="wp-block-group alb-bp-notice">
				<!-- wp:heading {"level":2,"className":"alb-bp-notice__title"} -->
				<h2 class="wp-block-heading alb-bp-notice__title"><?php echo esc_html__( 'كيف نقيم الوسطاء، وكيف نربح', 'alborsa' ); ?></h2>
				<!-- /wp:heading -->
				<!-- wp:paragraph -->
				<p><?php echo esc_html__( '«تقييم فريق البورصة» رقم من 10 يضعه مراجع باسمه بعد فتح حساب فعلي، على 5 معايير: الترخيص، والرسوم، والمنصات، والدعم، والأمان المالي. قد نحصل على عمولة شراكة لا تؤثر أبداً على حيادية التقييم.', 'alborsa' ); ?></p>
				<!-- /wp:paragraph -->
			</div>
			<!-- /wp:group -->
		</div>
		<!-- /wp:group -->
	</div>
	<!-- /wp:group -->
</div>
<!-- /wp:group -->
