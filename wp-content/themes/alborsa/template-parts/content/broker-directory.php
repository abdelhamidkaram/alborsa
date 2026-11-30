<?php
/**
 * Reusable published-broker directory and comparison interface.
 *
 * Matches Figma Brokers Directory frame (72:1640 / 72:1704) directly from
 * published `alb_broker` posts, taxonomies, and `BrokerMeta` fields.
 *
 * @package Alborsa
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$raw_brokers = isset( $args['brokers'] ) && is_array( $args['brokers'] ) ? $args['brokers'] : array();
$brokers     = array_values(
	array_filter(
		$raw_brokers,
		static fn( mixed $item ): bool => $item instanceof WP_Post
	)
);

$currency_labels = array(
	'SAR' => __( 'ريال', 'alborsa' ),
	'USD' => __( 'دولار', 'alborsa' ),
	'AED' => __( 'درهم', 'alborsa' ),
	'KWD' => __( 'دينار', 'alborsa' ),
	'QAR' => __( 'ريال قطري', 'alborsa' ),
	'BHD' => __( 'دينار بحريني', 'alborsa' ),
	'OMR' => __( 'ريال عماني', 'alborsa' ),
	'EUR' => __( 'يورو', 'alborsa' ),
	'GBP' => __( 'جنيه', 'alborsa' ),
);

$prepared_brokers = array();
$type_counts      = array();
$jurisdictions    = array();
$deposit_methods  = array();

foreach ( $brokers as $index => $broker ) {
	$broker_id    = $broker->ID;
	$broker_title = trim( get_the_title( $broker ) );
	$permalink    = get_permalink( $broker );
	$permalink    = is_string( $permalink ) ? $permalink : '';

	// Derive compact monogram (strip Arabic definite article "ال" when present).
	$mono_source = preg_replace( '/^ال/u', '', $broker_title );
	$mono_source = is_string( $mono_source ) && '' !== trim( $mono_source ) ? trim( $mono_source ) : $broker_title;
	$monogram    = function_exists( 'mb_substr' ) ? mb_substr( $mono_source, 0, 1, 'UTF-8' ) : substr( $mono_source, 0, 1 );

	// Broker types (supports multi-type brokers like "أسهم وفوركس").
	$type_terms = get_the_terms( $broker_id, 'alb_broker_type' );
	$type_names = array();
	if ( is_array( $type_terms ) ) {
		foreach ( $type_terms as $type_term ) {
			if ( ! $type_term instanceof WP_Term ) {
				continue;
			}
			$type_names[] = $type_term->name;
			if ( ! isset( $type_counts[ $type_term->name ] ) ) {
				$type_counts[ $type_term->name ] = 0;
			}
			++$type_counts[ $type_term->name ];
		}
	}
	$type_label = implode( ' و', $type_names );

	// Jurisdictions (used in sidebar "الترخيص" filter).
	$jur_terms = get_the_terms( $broker_id, 'alb_jurisdiction' );
	$jur_names = array();
	if ( is_array( $jur_terms ) ) {
		foreach ( $jur_terms as $jur_term ) {
			if ( ! $jur_term instanceof WP_Term ) {
				continue;
			}
			$jur_names[]                      = $jur_term->name;
			$jurisdictions[ $jur_term->name ] = $jur_term->name;
		}
	}

	// Editorial score & featured badge.
	$score_raw = trim( (string) get_post_meta( $broker_id, 'alb_broker_editorial_score', true ) );
	$score     = '' !== $score_raw ? $score_raw : '—';
	$badge     = trim( (string) get_post_meta( $broker_id, 'alb_broker_featured_badge', true ) );

	// Minimum deposit ("0" displays as "بلا حد أدنى").
	$min_deposit_raw = get_post_meta( $broker_id, 'alb_broker_minimum_deposit', true );
	$currency_code   = strtoupper( trim( (string) get_post_meta( $broker_id, 'alb_broker_deposit_currency', true ) ) );
	$deposit_display = '—';
	if ( is_scalar( $min_deposit_raw ) && '' !== trim( (string) $min_deposit_raw ) ) {
		$numeric_deposit = (float) $min_deposit_raw;
		if ( 0.0 === $numeric_deposit ) {
			$deposit_display = __( 'بلا حد أدنى', 'alborsa' );
		} else {
			$formatted_num   = floor( $numeric_deposit ) === $numeric_deposit
				? number_format( $numeric_deposit, 0, '.', ',' )
				: number_format( $numeric_deposit, 2, '.', ',' );
			$currency_unit   = $currency_labels[ $currency_code ] ?? $currency_code;
			$deposit_display = trim( $formatted_num . ' ' . $currency_unit );
		}
	}

	// Commission / fee summary.
	$fee_raw    = trim( (string) get_post_meta( $broker_id, 'alb_broker_fee_summary', true ) );
	$commission = '' !== $fee_raw ? $fee_raw : '—';

	// Platforms column (column 6 in Figma: المنصات).
	$platforms_raw = get_post_meta( $broker_id, 'alb_broker_platforms', true );
	$platforms     = array();
	if ( is_array( $platforms_raw ) ) {
		foreach ( $platforms_raw as $platform_item ) {
			$clean_platform = trim( (string) $platform_item );
			if ( '' !== $clean_platform ) {
				$platforms[] = $clean_platform;
			}
		}
	}
	$platforms_display = array() !== $platforms ? implode( ' و', $platforms ) : '—';

	// Deposit methods (used in sidebar "طرق الإيداع" filter).
	$methods_raw = get_post_meta( $broker_id, 'alb_broker_deposit_methods', true );
	$row_methods = array();
	if ( is_array( $methods_raw ) ) {
		foreach ( $methods_raw as $method_item ) {
			$clean_method = trim( (string) $method_item );
			if ( '' !== $clean_method ) {
				$row_methods[]                    = $clean_method;
				$deposit_methods[ $clean_method ] = $clean_method;
			}
		}
	}

	// Highlight tags (card pills under broker name).
	$tags_raw = get_post_meta( $broker_id, 'alb_broker_highlight_tags', true );
	if ( ! is_array( $tags_raw ) || array() === $tags_raw ) {
		$tags_raw = get_post_meta( $broker_id, 'alb_broker_services', true );
	}
	$tags = array();
	if ( is_array( $tags_raw ) ) {
		foreach ( $tags_raw as $tag_item ) {
			$clean_tag = trim( (string) $tag_item );
			if ( '' !== $clean_tag && ! in_array( $clean_tag, $tags, true ) ) {
				$tags[] = $clean_tag;
			}
		}
	}

	$arabic_support = (bool) get_post_meta( $broker_id, 'alb_broker_arabic_support', true );

	// CTA URL ("افتح حساباً"): explicit CTA URL -> official website -> broker profile.
	$cta_url = trim( (string) get_post_meta( $broker_id, 'alb_broker_cta_url', true ) );
	if ( '' === $cta_url ) {
		$cta_url = trim( (string) get_post_meta( $broker_id, 'alb_broker_official_website', true ) );
	}
	if ( '' === $cta_url ) {
		$cta_url = $permalink;
	}

	// Filterable tokens for sidebar matching (licenses, Arabic support, deposit methods).
	$filter_terms = array_merge(
		$jur_names,
		$row_methods,
		$arabic_support ? array( __( 'دعم عربي', 'alborsa' ) ) : array()
	);

	$prepared_brokers[] = array(
		'id'           => $broker_id,
		'rank'         => $index + 1,
		'monogram'     => $monogram,
		'name'         => $broker_title,
		'url'          => $permalink,
		'cta_url'      => $cta_url,
		'badge'        => $badge,
		'type'         => $type_label,
		'tags'         => array_slice( $tags, 0, 4 ),
		'score'        => $score,
		'deposit'      => $deposit_display,
		'commission'   => $commission,
		'platforms'    => $platforms_display,
		'filter_terms' => implode( ' | ', array_unique( $filter_terms ) ),
	);
}

$policy_url = home_url( '/editorial-policy/' );
global $wp_query;
$total_brokers = ( $wp_query instanceof WP_Query && is_post_type_archive( 'alb_broker' ) && $wp_query->found_posts > 0 )
	? (int) $wp_query->found_posts
	: count( $prepared_brokers );

// Keep sidebar filter items in Figma's preferred order when present.
$ordered_jurisdictions = array();
foreach ( array( 'هيئة السوق المالية (CMA)', 'متوافق مع SAMA', 'سلطة دبي (DFSA)' ) as $preferred_jur ) {
	if ( isset( $jurisdictions[ $preferred_jur ] ) ) {
		$ordered_jurisdictions[ $preferred_jur ] = $preferred_jur;
	}
}
foreach ( $jurisdictions as $extra_jur ) {
	$ordered_jurisdictions[ $extra_jur ] = $extra_jur;
}

$ordered_methods = array();
foreach ( array( 'SADAD', 'مدى', 'تحويل بنكي' ) as $preferred_method ) {
	if ( isset( $deposit_methods[ $preferred_method ] ) ) {
		$ordered_methods[ $preferred_method ] = $preferred_method;
	}
}
foreach ( $deposit_methods as $extra_method ) {
	$ordered_methods[ $extra_method ] = $extra_method;
}

// Keep category tabs in Figma's preferred order when present.
$ordered_types = array();
foreach ( array( 'أسهم', 'فوركس', 'كريبتو' ) as $preferred_type ) {
	if ( isset( $type_counts[ $preferred_type ] ) ) {
		$ordered_types[ $preferred_type ] = $type_counts[ $preferred_type ];
	}
}
foreach ( $type_counts as $extra_type => $extra_count ) {
	if ( ! isset( $ordered_types[ $extra_type ] ) ) {
		$ordered_types[ $extra_type ] = $extra_count;
	}
}
?>
<div class="site-container">
	<div class="alb-bp-page">
		<header class="alb-bp-hero">
			<nav class="alb-bp-breadcrumbs" aria-label="<?php esc_attr_e( 'مسار التصفح', 'alborsa' ); ?>">
				<a href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'الرئيسية', 'alborsa' ); ?></a>
				<span aria-hidden="true">‹</span>
				<span><?php esc_html_e( 'الوسطاء', 'alborsa' ); ?></span>
			</nav>

			<h1 class="alb-bp-hero__title"><?php esc_html_e( 'الوسطاء', 'alborsa' ); ?></h1>

			<p class="alb-bp-hero__subtitle">
				<strong data-alb-broker-count><?php echo esc_html( (string) $total_brokers ); ?></strong>
				<?php esc_html_e( 'وسطاء مرخّصين، مرتّبون حسب تقييم فريق البورصة.', 'alborsa' ); ?>
			</p>

			<p class="alb-bp-disclosure">
				<?php esc_html_e( 'قد نحصل على عمولة عند فتح حساب عبر روابطنا، ولا يغيّر ذلك الترتيب.', 'alborsa' ); ?>
				<a href="<?php echo esc_url( $policy_url ); ?>"><?php esc_html_e( 'كيف نقيّم', 'alborsa' ); ?></a>
			</p>
		</header>

		<?php if ( array() !== $prepared_brokers ) : ?>
			<div class="alb-bp-toolbar">
				<div class="alb-bp-tabs">
					<p class="alb-bp-tab is-active">
						<?php esc_html_e( 'الكل', 'alborsa' ); ?>
						<small><?php echo esc_html( (string) count( $prepared_brokers ) ); ?></small>
					</p>
					<?php foreach ( $ordered_types as $type_name => $type_total ) : ?>
						<p class="alb-bp-tab">
							<?php echo esc_html( $type_name ); ?>
							<small><?php echo esc_html( (string) $type_total ); ?></small>
						</p>
					<?php endforeach; ?>
				</div>

				<div class="alb-bp-sort">
					<p class="alb-bp-sort__label"><?php esc_html_e( 'الترتيب', 'alborsa' ); ?></p>
					<p class="alb-bp-sort__value"><?php esc_html_e( 'الأعلى تقييماً', 'alborsa' ); ?></p>
				</div>
			</div>

			<div class="alb-bp-layout">
				<aside class="alb-bp-filters" aria-label="<?php esc_attr_e( 'تصفية الوسطاء', 'alborsa' ); ?>">
					<h2 class="alb-bp-filters__title"><?php esc_html_e( 'تصفية', 'alborsa' ); ?></h2>

					<?php if ( array() !== $ordered_jurisdictions ) : ?>
						<div class="alb-bp-filter-group">
							<h3 class="alb-bp-filter-group__title"><?php esc_html_e( 'الترخيص', 'alborsa' ); ?></h3>
							<ul class="alb-bp-filter-list">
								<?php foreach ( $ordered_jurisdictions as $jur_label ) : ?>
									<li><?php echo esc_html( $jur_label ); ?></li>
								<?php endforeach; ?>
							</ul>
						</div>
					<?php endif; ?>

					<div class="alb-bp-filter-group">
						<h3 class="alb-bp-filter-group__title"><?php esc_html_e( 'الدعم', 'alborsa' ); ?></h3>
						<ul class="alb-bp-filter-list">
							<li><?php esc_html_e( 'دعم عربي', 'alborsa' ); ?></li>
						</ul>
					</div>

					<?php if ( array() !== $ordered_methods ) : ?>
						<div class="alb-bp-filter-group">
							<h3 class="alb-bp-filter-group__title"><?php esc_html_e( 'طرق الإيداع', 'alborsa' ); ?></h3>
							<ul class="alb-bp-filter-list">
								<?php foreach ( $ordered_methods as $method_label ) : ?>
									<li><?php echo esc_html( $method_label ); ?></li>
								<?php endforeach; ?>
							</ul>
						</div>
					<?php endif; ?>
				</aside>

				<div class="alb-bp-main">
					<div class="alb-bp-list-head" aria-hidden="true">
						<p class="alb-bp-list-head__broker"><?php esc_html_e( 'الوسيط', 'alborsa' ); ?></p>
						<p><?php esc_html_e( 'التقييم', 'alborsa' ); ?></p>
						<p><?php esc_html_e( 'الحد الأدنى', 'alborsa' ); ?></p>
						<p><?php esc_html_e( 'العمولة', 'alborsa' ); ?></p>
						<p><?php esc_html_e( 'المنصات', 'alborsa' ); ?></p>
						<p class="alb-bp-list-head__spacer"></p>
					</div>

					<div class="alb-bp-list">
						<?php foreach ( $prepared_brokers as $item ) : ?>
							<article class="alb-bp-row" data-filter-terms="<?php echo esc_attr( $item['filter_terms'] ); ?>">
								<p class="alb-bp-row__rank"><?php echo esc_html( (string) $item['rank'] ); ?></p>

								<div class="alb-bp-row__identity">
									<p class="alb-bp-row__mark" aria-hidden="true"><?php echo esc_html( $item['monogram'] ); ?></p>
									<div class="alb-bp-row__info">
										<h2 class="alb-bp-row__name">
											<a href="<?php echo esc_url( $item['url'] ); ?>"><?php echo esc_html( $item['name'] ); ?></a>
										</h2>

										<?php if ( '' !== $item['badge'] || '' !== $item['type'] ) : ?>
											<div class="alb-bp-row__badges">
												<?php if ( '' !== $item['badge'] ) : ?>
													<p class="alb-bp-badge alb-bp-badge--featured"><?php echo esc_html( $item['badge'] ); ?></p>
												<?php endif; ?>
												<?php if ( '' !== $item['type'] ) : ?>
													<p class="alb-bp-row__type"><?php echo esc_html( $item['type'] ); ?></p>
												<?php endif; ?>
											</div>
										<?php endif; ?>

										<?php if ( array() !== $item['tags'] ) : ?>
											<ul class="alb-bp-row__tags">
												<?php foreach ( $item['tags'] as $broker_tag ) : ?>
													<li><?php echo esc_html( $broker_tag ); ?></li>
												<?php endforeach; ?>
											</ul>
										<?php endif; ?>
									</div>
								</div>

								<div class="alb-bp-row__score">
									<p class="alb-bp-score-pill">
										<strong><?php echo esc_html( $item['score'] ); ?></strong>
										<span>/10</span>
									</p>
								</div>

								<div class="alb-bp-row__metric">
									<p class="alb-bp-row__metric-label"><?php esc_html_e( 'الحد الأدنى', 'alborsa' ); ?></p>
									<p class="alb-bp-row__metric-value"><?php echo esc_html( $item['deposit'] ); ?></p>
								</div>

								<div class="alb-bp-row__metric">
									<p class="alb-bp-row__metric-label"><?php esc_html_e( 'العمولة', 'alborsa' ); ?></p>
									<p class="alb-bp-row__metric-value"><?php echo esc_html( $item['commission'] ); ?></p>
								</div>

								<div class="alb-bp-row__metric alb-bp-row__metric--platforms">
									<p class="alb-bp-row__metric-label"><?php esc_html_e( 'المنصات', 'alborsa' ); ?></p>
									<p class="alb-bp-row__metric-value"><?php echo esc_html( $item['platforms'] ); ?></p>
								</div>

								<div class="alb-bp-row__actions">
									<p class="alb-bp-btn alb-bp-btn--primary">
										<a href="<?php echo esc_url( $item['cta_url'] ); ?>"><?php esc_html_e( 'افتح حساباً', 'alborsa' ); ?></a>
									</p>
									<p class="alb-bp-btn alb-bp-btn--secondary">
										<a href="#alb-compare-tray"><?php esc_html_e( '+ قارن', 'alborsa' ); ?></a>
									</p>
								</div>
							</article>
						<?php endforeach; ?>
					</div>

					<section class="alb-bp-faq" aria-labelledby="alb-brokers-faq-title">
						<h2 id="alb-brokers-faq-title" class="alb-bp-faq__title"><?php esc_html_e( 'أسئلة شائعة', 'alborsa' ); ?></h2>

						<details class="alb-bp-faq__item" open>
							<summary><?php esc_html_e( 'كيف أختار الوسيط المناسب لي؟', 'alborsa' ); ?></summary>
							<p><?php esc_html_e( 'ابدأ بنوع ما تريد تداوله: أسهم أو فوركس أو كريبتو. ثم قارن الحد الأدنى للإيداع والعمولة وتأكد من الدعم العربي إن كنت تحتاجه. ضع حتى 3 وسطاء في المقارنة لترى الفروق في جدول واحد.', 'alborsa' ); ?></p>
						</details>

						<details class="alb-bp-faq__item">
							<summary><?php esc_html_e( 'ما الفرق بين ترخيص هيئة السوق المالية وسلطة دبي؟', 'alborsa' ); ?></summary>
							<p><?php esc_html_e( 'هيئة السوق المالية (CMA) تُنظّم الوساطة في السوق السعودية والأسهم المحلية، بينما تُنظّم سلطة دبي للخدمات المالية (DFSA) الوسطاء المرخّصين في مركز دبي المالي العالمي للتداول الدولي والفوركس والأسواق العالمية.', 'alborsa' ); ?></p>
						</details>

						<details class="alb-bp-faq__item">
							<summary><?php esc_html_e( 'ما طرق الإيداع المتاحة؟', 'alborsa' ); ?></summary>
							<p><?php esc_html_e( 'تختلف طرق الإيداع حسب الوسيط والجهة الرقابية، وتشمل عادةً سداد (SADAD)، ومدى، والتحويل البنكي المحلي والدولي، ويمكنك تصفية القائمة من العمود الجانبي حسب الطريقة المناسبة لك.', 'alborsa' ); ?></p>
						</details>
					</section>

					<aside class="alb-bp-notice" aria-labelledby="alb-brokers-notice-title">
						<h2 id="alb-brokers-notice-title" class="alb-bp-notice__title"><?php esc_html_e( 'كيف نقيم الوسطاء، وكيف نربح', 'alborsa' ); ?></h2>
						<p><?php esc_html_e( '«تقييم فريق البورصة» رقم من 10 يضعه مراجع باسمه بعد فتح حساب فعلي، على 5 معايير: الترخيص، والرسوم، والمنصات، والدعم، والأمان المالي. قد نحصل على عمولة شراكة لا تؤثر أبداً على حيادية التقييم.', 'alborsa' ); ?></p>
					</aside>
				</div>
			</div>
		<?php else : ?>
			<div class="alb-bp-notice">
				<h2 class="alb-bp-notice__title"><?php esc_html_e( 'لم تُنشر ملفات وسطاء بعد', 'alborsa' ); ?></h2>
				<p><?php esc_html_e( 'يظهر الدليل تلقائياً بعد إضافة ملفات الوسطاء من لوحة التحكم (الوسطاء ← أضف جديد) ونشرها.', 'alborsa' ); ?></p>
			</div>
		<?php endif; ?>
	</div>
</div>
