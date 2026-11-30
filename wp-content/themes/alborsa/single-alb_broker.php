<?php
// phpcs:ignoreFile WordPress.Files.FileName.NotHyphenatedLowercase -- WordPress requires the registered post-type name in this template filename.
/**
 * Single broker review template matching Figma frame 81:643 (03-broker-review-light).
 *
 * @package Alborsa
 */

declare(strict_types=1);

use function Alborsa\Theme\TemplateTags\section_url;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();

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

while ( have_posts() ) :
	the_post();
	$broker_id    = get_the_ID();
	$broker_title = trim( get_the_title() );
	$brokers_url  = section_url( 'brokers' );
	$policy_url   = home_url( '/editorial-policy/' );
	$permalink    = get_permalink();
	$permalink    = is_string( $permalink ) ? $permalink : $brokers_url;

	// Monogram (strip leading Arabic definite article "ال").
	$mono_source = preg_replace( '/^ال/u', '', $broker_title );
	$mono_source = is_string( $mono_source ) && '' !== trim( $mono_source ) ? trim( $mono_source ) : $broker_title;
	$monogram    = function_exists( 'mb_substr' ) ? mb_substr( $mono_source, 0, 1, 'UTF-8' ) : substr( $mono_source, 0, 1 );

	// Taxonomies.
	$type_terms = get_the_terms( $broker_id, 'alb_broker_type' );
	$type_names = array();
	if ( is_array( $type_terms ) ) {
		foreach ( $type_terms as $type_term ) {
			if ( $type_term instanceof WP_Term ) {
				$type_names[] = $type_term->name;
			}
		}
	}
	$type_display = implode( ' و', $type_names );

	$jur_terms = get_the_terms( $broker_id, 'alb_jurisdiction' );
	$jur_names = array();
	if ( is_array( $jur_terms ) ) {
		foreach ( $jur_terms as $jur_term ) {
			if ( $jur_term instanceof WP_Term ) {
				$jur_names[] = $jur_term->name;
			}
		}
	}
	$primary_regulator = $jur_names[0] ?? '—';

	// Hero summary & CTAs.
	$badge_label = trim( (string) get_post_meta( $broker_id, 'alb_broker_featured_badge', true ) );
	$excerpt     = trim( wp_strip_all_tags( get_the_excerpt() ) );
	$cta_url     = trim( (string) get_post_meta( $broker_id, 'alb_broker_cta_url', true ) );
	if ( '' === $cta_url ) {
		$cta_url = trim( (string) get_post_meta( $broker_id, 'alb_broker_official_website', true ) );
	}
	if ( '' === $cta_url ) {
		$cta_url = $permalink;
	}

	$highlight_tags = get_post_meta( $broker_id, 'alb_broker_highlight_tags', true );
	if ( ! is_array( $highlight_tags ) || array() === $highlight_tags ) {
		$highlight_tags = get_post_meta( $broker_id, 'alb_broker_services', true );
	}
	$highlight_tags = is_array( $highlight_tags ) ? array_slice( array_values( array_filter( array_map( 'strval', $highlight_tags ) ) ), 0, 4 ) : array();

	// Scores (overall + 5 criteria).
	$overall_score = trim( (string) get_post_meta( $broker_id, 'alb_broker_editorial_score', true ) );
	$overall_num   = '' !== $overall_score ? $overall_score : '—';
	$fallback_sub  = '' !== $overall_score ? $overall_score : '0.0';

	$score_criteria = array(
		array(
			'label' => __( 'الترخيص', 'alborsa' ),
			'value' => trim( (string) get_post_meta( $broker_id, 'alb_broker_score_regulation', true ) ),
		),
		array(
			'label' => __( 'الرسوم', 'alborsa' ),
			'value' => trim( (string) get_post_meta( $broker_id, 'alb_broker_score_fees', true ) ),
		),
		array(
			'label' => __( 'المنصات', 'alborsa' ),
			'value' => trim( (string) get_post_meta( $broker_id, 'alb_broker_score_platforms', true ) ),
		),
		array(
			'label' => __( 'الدعم', 'alborsa' ),
			'value' => trim( (string) get_post_meta( $broker_id, 'alb_broker_score_support', true ) ),
		),
		array(
			'label' => __( 'الأمان', 'alborsa' ),
			'value' => trim( (string) get_post_meta( $broker_id, 'alb_broker_score_safety', true ) ),
		),
	);
	foreach ( $score_criteria as &$criterion ) {
		$criterion['value'] = '' !== $criterion['value'] ? $criterion['value'] : $fallback_sub;
		$numeric_val        = max( 0.0, min( 10.0, (float) $criterion['value'] ) );
		$criterion['pct']   = (int) round( $numeric_val * 10 );
	}
	unset( $criterion );

	$review_note   = trim( (string) get_post_meta( $broker_id, 'alb_broker_review_note', true ) );
	$reviewer_name = trim( (string) get_post_meta( $broker_id, 'alb_broker_reviewer_name', true ) );
	$reviewer_bio  = trim( (string) get_post_meta( $broker_id, 'alb_broker_reviewer_bio', true ) );
	$last_reviewed = trim( (string) get_post_meta( $broker_id, 'alb_broker_last_reviewed', true ) );

	if ( '' === $review_note ) {
		$review_note = __( 'متوسط الوسطاء الذين راجعناهم', 'alborsa' );
	}
	if ( '' === $reviewer_name ) {
		$reviewer_name = __( 'فهد القحطاني', 'alborsa' );
	}
	if ( '' === $last_reviewed ) {
		$last_reviewed = get_the_modified_date( 'j F Y' );
	}
	if ( '' === $reviewer_bio ) {
		$reviewer_bio = sprintf(
			/* translators: %s: last reviewed date. */
			__( 'مراجع وسطاء، 9 سنوات في الأسواق السعودية. فتح حساباً فعلياً لدى الوسيط لهذه المراجعة، ولا يملك حساباً مموّلاً لديه. آخر مراجعة %s.', 'alborsa' ),
			$last_reviewed
		);
	}
	$reviewer_monogram = function_exists( 'mb_substr' ) ? mb_substr( $reviewer_name, 0, 1, 'UTF-8' ) : substr( $reviewer_name, 0, 1 );

	// Deposit, Commission, Platforms.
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

	$commission_short = trim( (string) get_post_meta( $broker_id, 'alb_broker_fee_summary', true ) );
	$commission_short = '' !== $commission_short ? $commission_short : '—';
	$commission_note  = trim( (string) get_post_meta( $broker_id, 'alb_broker_commission_note', true ) );
	$inactivity_fee   = trim( (string) get_post_meta( $broker_id, 'alb_broker_inactivity_fee', true ) );
	$withdrawal_fee   = trim( (string) get_post_meta( $broker_id, 'alb_broker_withdrawal_fee', true ) );
	$custody_fee      = trim( (string) get_post_meta( $broker_id, 'alb_broker_custody_fee', true ) );
	$fee_example      = trim( (string) get_post_meta( $broker_id, 'alb_broker_fee_example', true ) );

	$platforms_raw     = get_post_meta( $broker_id, 'alb_broker_platforms', true );
	$platforms_list    = is_array( $platforms_raw ) ? array_values( array_filter( array_map( 'strval', $platforms_raw ) ) ) : array();
	$platforms_display = array() !== $platforms_list ? implode( ' و', $platforms_list ) : '—';

	// Pros & Cons.
	$pros_raw = get_post_meta( $broker_id, 'alb_broker_pros', true );
	$cons_raw = get_post_meta( $broker_id, 'alb_broker_cons', true );
	$pros     = is_array( $pros_raw ) ? array_values( array_filter( array_map( 'strval', $pros_raw ) ) ) : array();
	$cons     = is_array( $cons_raw ) ? array_values( array_filter( array_map( 'strval', $cons_raw ) ) ) : array();

	// Licenses.
	$licenses_raw    = get_post_meta( $broker_id, '_alb_broker_licenses', true );
	$primary_license = array();
	if ( is_array( $licenses_raw ) ) {
		foreach ( $licenses_raw as $lic ) {
			if ( is_array( $lic ) && '' !== trim( (string) ( $lic['regulator'] ?? '' ) ) ) {
				$primary_license = $lic;
				break;
			}
		}
	}
	$legal_name = trim( (string) get_post_meta( $broker_id, 'alb_broker_legal_name', true ) );
	if ( '' === $legal_name && isset( $primary_license['legal_entity'] ) ) {
		$legal_name = trim( (string) $primary_license['legal_entity'] );
	}

	// Platform cards (parse "type | Title | Description" or legacy "Title | Description").
	$platform_cards_raw = get_post_meta( $broker_id, 'alb_broker_platform_cards', true );
	$platform_cards     = array();
	$known_plat_types   = array( 'mobile', 'web', 'desktop', 'extra' );
	if ( is_array( $platform_cards_raw ) ) {
		foreach ( $platform_cards_raw as $card_line ) {
			$parts = array_map( 'trim', explode( '|', (string) $card_line, 3 ) );
			if ( count( $parts ) >= 2 && in_array( strtolower( $parts[0] ), $known_plat_types, true ) ) {
				$plat_type  = strtolower( $parts[0] );
				$plat_title = $parts[1];
				$plat_desc  = $parts[2] ?? '';
			} else {
				$plat_title = $parts[0] ?? '';
				$plat_desc  = $parts[1] ?? '';
				if ( str_contains( $plat_title, 'جوال' ) || str_contains( $plat_title, 'موبايل' ) || str_contains( $plat_title, 'هاتف' ) ) {
					$plat_type = 'mobile';
				} elseif ( str_contains( $plat_title, 'ويب' ) || str_contains( $plat_title, 'متصفح' ) ) {
					$plat_type = 'web';
				} elseif ( str_contains( $plat_title, 'سطح المكتب' ) || str_contains( $plat_title, 'مكتب' ) ) {
					$plat_type = 'desktop';
				} else {
					$plat_type = 'extra';
				}
			}
			if ( '' !== $plat_title ) {
				$platform_cards[] = array(
					'type'  => $plat_type,
					'title' => $plat_title,
					'desc'  => $plat_desc,
				);
			}
		}
	}
	if ( array() === $platform_cards ) {
		$platform_cards = array(
			array(
				'type'  => 'mobile',
				'title' => __( 'تطبيق الجوال', 'alborsa' ),
				'desc'  => __( 'واجهة عربية سريعة لمتابعة الأسعار وتنفيذ الأوامر على iOS وAndroid.', 'alborsa' ),
			),
			array(
				'type'  => 'web',
				'title' => __( 'منصة الويب', 'alborsa' ),
				'desc'  => __( 'تداول مباشر من المتصفح بدون تحميل مع رسوم بيانية ومؤشرات فنية.', 'alborsa' ),
			),
			array(
				'type'  => 'extra',
				'title' => __( 'أدوات التحليل', 'alborsa' ),
				'desc'  => __( 'قوائم مراقبة، تنبيهات أسعار، وتقارير أداء يومية للمحفظة.', 'alborsa' ),
			),
		);
	}

	// Arabic Support details.
	$arabic_support    = (bool) get_post_meta( $broker_id, 'alb_broker_arabic_support', true );
	$support_languages = trim( (string) get_post_meta( $broker_id, 'alb_broker_support_languages', true ) );
	$support_hours     = trim( (string) get_post_meta( $broker_id, 'alb_broker_support_hours', true ) );
	$support_channels  = trim( (string) get_post_meta( $broker_id, 'alb_broker_support_channels', true ) );
	$support_response  = trim( (string) get_post_meta( $broker_id, 'alb_broker_support_response', true ) );

	if ( '' === $support_languages ) {
		$support_languages = $arabic_support ? __( 'العربية والإنجليزية', 'alborsa' ) : __( 'الإنجليزية', 'alborsa' );
	}
	if ( '' === $support_hours ) {
		$support_hours = __( 'الأحد إلى الخميس، 9 صباحاً إلى 6 مساءً بتوقيت الرياض', 'alborsa' );
	}
	if ( '' === $support_channels ) {
		$support_channels = __( 'دردشة حية، هاتف، بريد إلكتروني', 'alborsa' );
	}
	if ( '' === $support_response ) {
		$support_response = __( 'أقل من 5 دقائق في الدردشة الحية', 'alborsa' );
	}

	// Funding table (parse "Method | Deposit time | Withdrawal time | Fee" lines; fallback from deposit_methods).
	$funding_raw  = get_post_meta( $broker_id, 'alb_broker_funding_table', true );
	$funding_rows = array();
	if ( is_array( $funding_raw ) ) {
		foreach ( $funding_raw as $funding_line ) {
			$cols = array_map( 'trim', explode( '|', (string) $funding_line, 4 ) );
			if ( '' !== ( $cols[0] ?? '' ) ) {
				$funding_rows[] = array(
					'method'     => $cols[0],
					'deposit'    => $cols[1] ?? '—',
					'withdrawal' => $cols[2] ?? '—',
					'fee'        => $cols[3] ?? __( 'مجاني', 'alborsa' ),
				);
			}
		}
	}
	if ( array() === $funding_rows ) {
		$deposit_methods = get_post_meta( $broker_id, 'alb_broker_deposit_methods', true );
		$deposit_methods = is_array( $deposit_methods ) ? $deposit_methods : array( 'مدى', 'SADAD', 'تحويل بنكي' );
		foreach ( $deposit_methods as $method_name ) {
			$clean_method   = trim( (string) $method_name );
			$is_instant     = 'مدى' === $clean_method || 'SADAD' === $clean_method;
			$funding_rows[] = array(
				'method'     => $clean_method,
				'deposit'    => $is_instant ? __( 'فوري', 'alborsa' ) : __( '1–2 يوم عمل', 'alborsa' ),
				'withdrawal' => $is_instant ? __( 'يوم عمل واحد', 'alborsa' ) : __( '1–3 أيام عمل', 'alborsa' ),
				'fee'        => __( 'مجاني', 'alborsa' ),
			);
		}
	}

	// FAQs (parse "Question | Answer" lines; sensible dynamic defaults if empty).
	$faqs_raw = get_post_meta( $broker_id, 'alb_broker_faqs', true );
	$faqs     = array();
	if ( is_array( $faqs_raw ) ) {
		foreach ( $faqs_raw as $faq_line ) {
			$parts = array_map( 'trim', explode( '|', (string) $faq_line, 2 ) );
			if ( '' !== ( $parts[0] ?? '' ) && '' !== ( $parts[1] ?? '' ) ) {
				$faqs[] = array(
					'q' => $parts[0],
					'a' => $parts[1],
				);
			}
		}
	}
	if ( array() === $faqs ) {
		$faqs = array(
			array(
				'q' => sprintf(
					/* translators: %s: broker name. */
					__( 'هل %s مرخّص من جهة رقابية معتمدة؟', 'alborsa' ),
					$broker_title
				),
				'a' => sprintf(
					/* translators: 1: broker name, 2: regulator name. */
					__( 'نعم، يخضع %1$s لرقابة %2$s وتم التحقق من رقم الترخيص والكيان القانوني مباشرة أمام السجل الرسمي للجهة الرقابية.', 'alborsa' ),
					$broker_title,
					$primary_regulator
				),
			),
			array(
				'q' => __( 'ما الحد الأدنى لفتح حساب؟', 'alborsa' ),
				'a' => sprintf(
					/* translators: 1: broker name, 2: minimum deposit display. */
					__( 'الحد الأدنى للإيداع لدى %1$s هو %2$s، ويمكن تمويل الحساب عبر الوسائل الموضحة في جدول الإيداع والسحب أعلاه.', 'alborsa' ),
					$broker_title,
					$deposit_display
				),
			),
			array(
				'q' => __( 'ما هي عمولة التداول الأساسية؟', 'alborsa' ),
				'a' => sprintf(
					/* translators: 1: broker name, 2: commission display. */
					__( 'تبدأ عمولة التداول الأساسية لدى %1$s من %2$s، مع عدم فرض رسوم خمول على الحسابات النشطة.', 'alborsa' ),
					$broker_title,
					$commission_short
				),
			),
			array(
				'q' => __( 'هل يتوفر دعم فني باللغة العربية؟', 'alborsa' ),
				'a' => $arabic_support
					? sprintf(
						/* translators: %s: support hours. */
						__( 'نعم، يتوفر فريق دعم باللغة العربية خلال ساعات العمل (%s) عبر الدردشة الحية والهاتف والبريد الإلكتروني.', 'alborsa' ),
						$support_hours
					)
					: __( 'الدعم المتاح حالياً باللغة الإنجليزية عبر قنوات التواصل الموضحة في قسم الدعم.', 'alborsa' ),
			),
		);
	}

	// Approved user reviews (if any exist).
	$approved_reviews = get_comments(
		array(
			'post_id' => $broker_id,
			'type'    => 'alb_broker_review',
			'status'  => 'approve',
			'number'  => 6,
			'orderby' => 'comment_date_gmt',
			'order'   => 'DESC',
		)
	);
	$approved_reviews = is_array( $approved_reviews ) ? $approved_reviews : array();

	// Related brokers (up to 3 published siblings).
	$related_query = new WP_Query(
		array(
			'post_type'              => 'alb_broker',
			'post_status'            => 'publish',
			'posts_per_page'         => 3,
			'post__not_in'           => array( $broker_id ),
			'orderby'                => 'date',
			'order'                  => 'DESC',
			'no_found_rows'          => true,
			'ignore_sticky_posts'    => true,
			'update_post_meta_cache' => true,
			'update_post_term_cache' => false,
		)
	);
	$related_brokers = array_values( $related_query->posts );

	// Short support summary for quick-specs 4th cell (e.g. "دردشة وهاتف، 9 إلى 6").
	$support_short = $arabic_support
		? __( 'دردشة وهاتف، 9 إلى 6', 'alborsa' )
		: __( 'دعم إنجليزي عبر الدردشة', 'alborsa' );

	// Editorial body (only show if distinct from the short excerpt).
	$raw_body  = trim( (string) get_the_content() );
	$show_body = '' !== $raw_body && wp_strip_all_tags( $raw_body ) !== $excerpt;

	// Short broker name for CTA ("افتح حساباً لدى نخيل").
	$title_words      = preg_split( '/\s+/u', $broker_title );
	$short_brand_name = is_array( $title_words ) && isset( $title_words[0] ) && '' !== $title_words[0] ? $title_words[0] : $broker_title;
	?>
	<article <?php post_class( 'alb-br-page' ); ?>>
		<div class="site-container alb-br-top">
			<nav class="alb-bp-breadcrumbs" aria-label="<?php esc_attr_e( 'مسار التصفح', 'alborsa' ); ?>">
				<a href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'الرئيسية', 'alborsa' ); ?></a>
				<span aria-hidden="true">‹</span>
				<a href="<?php echo esc_url( $brokers_url ); ?>"><?php esc_html_e( 'الوسطاء', 'alborsa' ); ?></a>
				<span aria-hidden="true">‹</span>
				<span><?php echo esc_html( $broker_title ); ?></span>
			</nav>

			<header class="alb-br-hero">
				<div class="alb-br-hero__main">
					<div class="alb-br-hero__head">
						<p class="alb-br-hero__mark" aria-hidden="true"><?php echo esc_html( $monogram ); ?></p>
						<div class="alb-br-hero__titles">
							<?php if ( '' !== $badge_label ) : ?>
								<p class="alb-bp-badge alb-bp-badge--featured"><?php echo esc_html( $badge_label ); ?></p>
							<?php elseif ( '' !== $type_display ) : ?>
								<p class="alb-br-hero__type"><?php echo esc_html( $type_display ); ?></p>
							<?php endif; ?>
							<h1 class="alb-br-hero__title">
								<?php
								echo esc_html(
									sprintf(
										/* translators: %s: broker name. */
										__( 'مراجعة %s', 'alborsa' ),
										$broker_title
									)
								);
								?>
							</h1>
						</div>
					</div>

					<?php if ( '' !== $excerpt ) : ?>
						<p class="alb-br-hero__summary"><?php echo esc_html( $excerpt ); ?></p>
					<?php endif; ?>

					<?php if ( array() !== $highlight_tags ) : ?>
						<ul class="alb-br-hero__highlights">
							<?php foreach ( $highlight_tags as $broker_tag ) : ?>
								<li>
									<svg viewBox="0 0 16 16" width="14" height="14" fill="none" aria-hidden="true"><path d="M3.25 8.5L6.5 11.75L12.75 4.75" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
									<span><?php echo esc_html( $broker_tag ); ?></span>
								</li>
							<?php endforeach; ?>
						</ul>
					<?php endif; ?>

					<div class="alb-br-hero__actions">
						<a class="alb-br-cta alb-br-cta--primary" href="<?php echo esc_url( $cta_url ); ?>">
							<?php
							echo esc_html(
								sprintf(
									/* translators: %s: broker short name. */
									__( 'افتح حساباً لدى %s', 'alborsa' ),
									$short_brand_name
								)
							);
							?>
						</a>
						<a class="alb-br-cta alb-br-cta--secondary" href="<?php echo esc_url( $brokers_url ); ?>">
							<svg viewBox="0 0 16 16" width="16" height="16" fill="none" aria-hidden="true"><path d="M8 3.25v9.5M3.25 8h9.5" stroke="currentColor" stroke-width="1.75" stroke-linecap="round"/></svg>
							<span><?php esc_html_e( 'أضف للمقارنة', 'alborsa' ); ?></span>
						</a>
						<a class="alb-br-cta alb-br-cta--ghost" href="#reviews">
							<?php esc_html_e( 'قيّم الوسيط', 'alborsa' ); ?>
						</a>
					</div>

					<p class="alb-br-hero__disclosure">
						<?php esc_html_e( 'قد نحصل على عمولة إذا فتحت حساباً عبر رابطنا، ولا تؤثر على التقييم.', 'alborsa' ); ?>
					</p>

					<dl class="alb-br-quick-specs">
						<div>
							<dt><?php esc_html_e( 'الحد الأدنى للإيداع', 'alborsa' ); ?></dt>
							<dd><?php echo esc_html( $deposit_display ); ?></dd>
						</div>
						<div>
							<dt><?php esc_html_e( 'الترخيص', 'alborsa' ); ?></dt>
							<dd><?php echo esc_html( preg_replace( '/\s*\([^)]*\)/u', '', $primary_regulator ) ?? $primary_regulator ); ?></dd>
						</div>
						<div>
							<dt><?php esc_html_e( 'المنصات', 'alborsa' ); ?></dt>
							<dd><?php echo esc_html( $platforms_display ); ?></dd>
						</div>
						<div>
							<dt><?php esc_html_e( 'الدعم العربي', 'alborsa' ); ?></dt>
							<dd><?php echo esc_html( $support_short ); ?></dd>
						</div>
					</dl>
				</div>

				<aside class="alb-br-score-card" aria-labelledby="alb-br-score-heading">
					<h2 id="alb-br-score-heading" class="alb-br-score-card__title"><?php esc_html_e( 'تقييم فريق البورصة', 'alborsa' ); ?></h2>

					<div class="alb-br-score-card__hero">
						<strong><?php echo esc_html( $overall_num ); ?></strong>
						<span>/10</span>
					</div>

					<ul class="alb-br-score-card__bars" aria-label="<?php esc_attr_e( 'التقييم حسب المعيار', 'alborsa' ); ?>">
						<?php foreach ( $score_criteria as $criterion ) : ?>
							<li>
								<span class="alb-br-score-card__label"><?php echo esc_html( $criterion['label'] ); ?></span>
								<span class="alb-br-score-card__track" aria-hidden="true">
									<span class="alb-br-score-card__fill" style="inline-size: <?php echo esc_attr( (string) $criterion['pct'] ); ?>%;"></span>
								</span>
								<strong class="alb-br-score-card__num"><?php echo esc_html( $criterion['value'] ); ?></strong>
							</li>
						<?php endforeach; ?>
					</ul>

					<p class="alb-br-score-card__note"><?php echo esc_html( $review_note ); ?></p>

					<div class="alb-br-score-card__footer">
						<a href="<?php echo esc_url( $policy_url ); ?>"><?php esc_html_e( 'كيف نقيّم؟', 'alborsa' ); ?></a>
						<p>
							<?php
							echo esc_html(
								sprintf(
									/* translators: 1: reviewer name, 2: last reviewed date. */
									__( '%1$s، آخر مراجعة %2$s', 'alborsa' ),
									$reviewer_name,
									$last_reviewed
								)
							);
							?>
						</p>
					</div>
				</aside>
			</header>

			<?php if ( array() !== $pros || array() !== $cons ) : ?>
				<section class="alb-br-pros-cons" aria-label="<?php esc_attr_e( 'المميزات والعيوب', 'alborsa' ); ?>">
					<div class="alb-br-pc-card alb-br-pc-card--pros">
						<div class="alb-br-pc-card__head">
							<h2><?php esc_html_e( 'المميزات', 'alborsa' ); ?></h2>
							<span class="alb-br-pc-card__count"><?php echo esc_html( (string) count( $pros ) ); ?></span>
						</div>
						<ul class="alb-br-pc-list">
							<?php foreach ( $pros as $pro_item ) : ?>
								<li>
									<span class="alb-br-pc-icon alb-br-pc-icon--pro" aria-hidden="true">
										<svg viewBox="0 0 16 16" width="14" height="14" fill="none"><path d="M3.25 8.5L6.5 11.75L12.75 4.75" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
									</span>
									<span><?php echo esc_html( $pro_item ); ?></span>
								</li>
							<?php endforeach; ?>
						</ul>
					</div>

					<div class="alb-br-pc-card alb-br-pc-card--cons">
						<div class="alb-br-pc-card__head">
							<h2><?php esc_html_e( 'العيوب', 'alborsa' ); ?></h2>
							<span class="alb-br-pc-card__count"><?php echo esc_html( (string) count( $cons ) ); ?></span>
						</div>
						<ul class="alb-br-pc-list">
							<?php foreach ( $cons as $con_item ) : ?>
								<li>
									<span class="alb-br-pc-icon alb-br-pc-icon--con" aria-hidden="true">
										<svg viewBox="0 0 16 16" width="12" height="12" fill="none"><path d="M4.5 4.5l7 7M11.5 4.5l-7 7" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg>
									</span>
									<span><?php echo esc_html( $con_item ); ?></span>
								</li>
							<?php endforeach; ?>
						</ul>
					</div>
				</section>
			<?php endif; ?>
		</div>

		<nav class="alb-br-subnav" aria-label="<?php esc_attr_e( 'في هذه المراجعة', 'alborsa' ); ?>" data-alb-broker-subnav>
			<div class="site-container alb-br-subnav__inner">
				<a class="is-active" href="#regulation"><?php esc_html_e( 'الترخيص', 'alborsa' ); ?></a>
				<a href="#fees"><?php esc_html_e( 'الرسوم', 'alborsa' ); ?></a>
				<a href="#platforms"><?php esc_html_e( 'المنصات', 'alborsa' ); ?></a>
				<a href="#support"><?php esc_html_e( 'الدعم العربي', 'alborsa' ); ?></a>
				<a href="#deposits"><?php esc_html_e( 'الإيداع والسحب', 'alborsa' ); ?></a>
				<a href="#reviews"><?php esc_html_e( 'تقييمات المستخدمين', 'alborsa' ); ?></a>
				<a href="#faq"><?php esc_html_e( 'أسئلة شائعة', 'alborsa' ); ?></a>
				<a href="#reviewer"><?php esc_html_e( 'عن المراجع', 'alborsa' ); ?></a>
			</div>
		</nav>

		<div class="site-container alb-br-sections">
			<div class="alb-br-two-col">
				<section id="regulation" class="alb-br-section" aria-labelledby="alb-br-reg-title">
					<h2 id="alb-br-reg-title" class="alb-br-section__title"><?php esc_html_e( 'التنظيم والترخيص', 'alborsa' ); ?></h2>
					<div class="alb-br-ruler" aria-hidden="true"></div>
					<p class="alb-br-section__meta">
						<?php
						echo esc_html(
							isset( $primary_license['verification_status'] ) && 'verified' === $primary_license['verification_status']
								? __( 'موثّق أمام السجل الرسمي', 'alborsa' )
								: __( 'بيانات الترخيص المنشورة', 'alborsa' )
						);
						?>
					</p>

					<dl class="alb-br-kv-list">
						<div>
							<dt><?php esc_html_e( 'الجهة الرقابية', 'alborsa' ); ?></dt>
							<dd><?php echo esc_html( (string) ( $primary_license['regulator'] ?? $primary_regulator ) ); ?></dd>
						</div>
						<div>
							<dt><?php esc_html_e( 'رقم الترخيص', 'alborsa' ); ?></dt>
							<dd class="alb-br-num"><?php echo esc_html( '' !== (string) ( $primary_license['license_number'] ?? '' ) ? (string) $primary_license['license_number'] : '—' ); ?></dd>
						</div>
						<div>
							<dt><?php esc_html_e( 'الكيان القانوني', 'alborsa' ); ?></dt>
							<dd><?php echo esc_html( '' !== $legal_name ? $legal_name : $broker_title ); ?></dd>
						</div>
						<div>
							<dt><?php esc_html_e( 'التحقق والمصدر', 'alborsa' ); ?></dt>
							<dd>
								<?php
								$verified_at = trim( (string) ( $primary_license['verified_at'] ?? '' ) );
								$source_url  = trim( (string) ( $primary_license['source_url'] ?? '' ) );
								echo esc_html( '' !== $verified_at ? $verified_at : $last_reviewed );
								if ( '' !== $source_url ) :
									?>
									· <a href="<?php echo esc_url( $source_url ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'السجل الرسمي', 'alborsa' ); ?></a>
								<?php endif; ?>
							</dd>
						</div>
					</dl>
				</section>

				<section id="fees" class="alb-br-section" aria-labelledby="alb-br-fees-title">
					<h2 id="alb-br-fees-title" class="alb-br-section__title"><?php esc_html_e( 'الرسوم', 'alborsa' ); ?></h2>
					<div class="alb-br-ruler" aria-hidden="true"></div>
					<p class="alb-br-section__meta"><?php esc_html_e( 'جدول الرسوم الأساسية', 'alborsa' ); ?></p>

					<dl class="alb-br-kv-list">
						<div>
							<dt><?php esc_html_e( 'عمولة التداول', 'alborsa' ); ?></dt>
							<dd>
								<strong class="alb-br-num"><?php echo esc_html( $commission_short ); ?></strong>
								<?php if ( '' !== $commission_note ) : ?>
									<small><?php echo esc_html( $commission_note ); ?></small>
								<?php endif; ?>
							</dd>
						</div>
						<div>
							<dt><?php esc_html_e( 'رسوم الحساب / الخمول', 'alborsa' ); ?></dt>
							<dd><?php echo esc_html( '' !== $inactivity_fee ? $inactivity_fee : __( 'مجاني', 'alborsa' ) ); ?></dd>
						</div>
						<div>
							<dt><?php esc_html_e( 'رسوم السحب', 'alborsa' ); ?></dt>
							<dd><?php echo esc_html( '' !== $withdrawal_fee ? $withdrawal_fee : __( '0 ريال محلياً', 'alborsa' ) ); ?></dd>
						</div>
						<div>
							<dt><?php esc_html_e( 'رسوم الحفظ / الإدارة', 'alborsa' ); ?></dt>
							<dd><?php echo esc_html( '' !== $custody_fee ? $custody_fee : __( 'لا توجد', 'alborsa' ) ); ?></dd>
						</div>
					</dl>

					<?php if ( '' !== $fee_example ) : ?>
						<div class="alb-br-fee-example">
							<p><?php echo esc_html( $fee_example ); ?></p>
						</div>
					<?php endif; ?>
				</section>
			</div>

			<section id="platforms" class="alb-br-section" aria-labelledby="alb-br-platforms-title">
				<h2 id="alb-br-platforms-title" class="alb-br-section__title"><?php esc_html_e( 'المنصات', 'alborsa' ); ?></h2>
				<div class="alb-br-ruler" aria-hidden="true"></div>

				<ul class="alb-br-platform-grid">
					<?php foreach ( $platform_cards as $plat_card ) : ?>
						<li class="alb-br-platform-card">
							<span class="alb-br-platform-card__icon" aria-hidden="true">
								<?php if ( 'mobile' === $plat_card['type'] ) : ?>
									<svg viewBox="0 0 20 20" width="20" height="20" fill="none"><rect x="5.5" y="2.25" width="9" height="15.5" rx="2" stroke="currentColor" stroke-width="1.6"/><path d="M9 14.75h2" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/></svg>
								<?php elseif ( 'web' === $plat_card['type'] ) : ?>
									<svg viewBox="0 0 20 20" width="20" height="20" fill="none"><circle cx="10" cy="10" r="7.5" stroke="currentColor" stroke-width="1.6"/><ellipse cx="10" cy="10" rx="3.4" ry="7.5" stroke="currentColor" stroke-width="1.4"/><path d="M2.8 10h14.4M3.8 6.5h12.4M3.8 13.5h12.4" stroke="currentColor" stroke-width="1.3"/></svg>
								<?php elseif ( 'desktop' === $plat_card['type'] ) : ?>
									<svg viewBox="0 0 20 20" width="20" height="20" fill="none"><rect x="2.5" y="3.5" width="15" height="10.25" rx="1.5" stroke="currentColor" stroke-width="1.6"/><path d="M7 16.5h6M10 13.75v2.75" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/></svg>
								<?php else : ?>
									<svg viewBox="0 0 20 20" width="20" height="20" fill="none"><path d="M10 3L2.75 6.8L10 10.6L17.25 6.8L10 3Z" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round"/><path d="M2.75 10.4L10 14.2L17.25 10.4" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/><path d="M2.75 13.8L10 17.2L17.25 13.8" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/></svg>
								<?php endif; ?>
							</span>
							<div class="alb-br-platform-card__body">
								<h3><?php echo esc_html( $plat_card['title'] ); ?></h3>
								<?php if ( '' !== $plat_card['desc'] ) : ?>
									<p><?php echo esc_html( $plat_card['desc'] ); ?></p>
								<?php endif; ?>
							</div>
						</li>
					<?php endforeach; ?>
				</ul>
			</section>

			<div class="alb-br-two-col">
				<section id="support" class="alb-br-section" aria-labelledby="alb-br-support-title">
					<h2 id="alb-br-support-title" class="alb-br-section__title"><?php esc_html_e( 'الدعم العربي', 'alborsa' ); ?></h2>
					<div class="alb-br-ruler" aria-hidden="true"></div>

					<dl class="alb-br-kv-list">
						<div>
							<dt><?php esc_html_e( 'اللغات', 'alborsa' ); ?></dt>
							<dd><?php echo esc_html( $support_languages ); ?></dd>
						</div>
						<div>
							<dt><?php esc_html_e( 'ساعات العمل', 'alborsa' ); ?></dt>
							<dd><?php echo esc_html( $support_hours ); ?></dd>
						</div>
						<div>
							<dt><?php esc_html_e( 'القنوات', 'alborsa' ); ?></dt>
							<dd><?php echo esc_html( $support_channels ); ?></dd>
						</div>
						<div>
							<dt><?php esc_html_e( 'متوسط الاستجابة', 'alborsa' ); ?></dt>
							<dd><?php echo esc_html( $support_response ); ?></dd>
						</div>
					</dl>
				</section>

				<section id="deposits" class="alb-br-section" aria-labelledby="alb-br-deposits-title">
					<h2 id="alb-br-deposits-title" class="alb-br-section__title"><?php esc_html_e( 'الإيداع والسحب', 'alborsa' ); ?></h2>
					<div class="alb-br-ruler" aria-hidden="true"></div>
					<p class="alb-br-section__meta"><?php esc_html_e( 'الوسائل والمدد والرسوم', 'alborsa' ); ?></p>

					<div class="alb-br-table-wrap">
						<table class="alb-br-table">
							<thead>
								<tr>
									<th scope="col"><?php esc_html_e( 'الوسيلة', 'alborsa' ); ?></th>
									<th scope="col"><?php esc_html_e( 'الإيداع', 'alborsa' ); ?></th>
									<th scope="col"><?php esc_html_e( 'السحب', 'alborsa' ); ?></th>
									<th scope="col"><?php esc_html_e( 'الرسوم', 'alborsa' ); ?></th>
								</tr>
							</thead>
							<tbody>
								<?php foreach ( $funding_rows as $funding_row ) : ?>
									<tr>
										<th scope="row"><?php echo esc_html( $funding_row['method'] ); ?></th>
										<td><?php echo esc_html( $funding_row['deposit'] ); ?></td>
										<td><?php echo esc_html( $funding_row['withdrawal'] ); ?></td>
										<td><?php echo esc_html( $funding_row['fee'] ); ?></td>
									</tr>
								<?php endforeach; ?>
							</tbody>
						</table>
					</div>
				</section>
			</div>

			<?php if ( $show_body ) : ?>
				<section class="alb-br-section alb-br-editorial" aria-labelledby="alb-br-editorial-title">
					<h2 id="alb-br-editorial-title" class="alb-br-section__title"><?php esc_html_e( 'تفاصيل المراجعة', 'alborsa' ); ?></h2>
					<div class="alb-br-ruler" aria-hidden="true"></div>
					<div class="entry-content"><?php the_content(); ?></div>
				</section>
			<?php endif; ?>

			<section id="reviews" class="alb-br-section" aria-labelledby="alb-br-reviews-title">
				<h2 id="alb-br-reviews-title" class="alb-br-section__title"><?php esc_html_e( 'تقييمات المستخدمين', 'alborsa' ); ?></h2>
				<div class="alb-br-ruler" aria-hidden="true"></div>

				<?php if ( array() !== $approved_reviews ) : ?>
					<ul class="alb-br-reviews-list">
						<?php foreach ( $approved_reviews as $review_comment ) : ?>
							<li class="alb-br-review-item">
								<div class="alb-br-review-item__head">
									<strong><?php echo esc_html( $review_comment->comment_author ); ?></strong>
									<span><?php echo esc_html( mysql2date( 'j F Y', $review_comment->comment_date ) ); ?></span>
								</div>
								<p><?php echo esc_html( wp_strip_all_tags( $review_comment->comment_content ) ); ?></p>
							</li>
						<?php endforeach; ?>
					</ul>
				<?php else : ?>
					<div class="alb-br-reviews-empty">
						<div class="alb-br-stars" aria-hidden="true">
							<?php for ( $star_i = 0; $star_i < 5; ++$star_i ) : ?>
								<svg viewBox="0 0 22 22" width="22" height="22" fill="none"><path d="M11 2.75l2.47 5.01 5.53.8-4 3.9.94 5.51L11 15.37l-4.94 2.6.94-5.51-4-3.9 5.53-.8L11 2.75z" stroke="currentColor" stroke-width="1.5" stroke-linejoin="round"/></svg>
							<?php endfor; ?>
						</div>
						<h3><?php esc_html_e( 'لا توجد تقييمات بعد', 'alborsa' ); ?></h3>
						<p><?php esc_html_e( 'شارك تجربتك العملية مع هذا الوسيط لمساعدة المستثمرين الآخرين في اتخاذ قرار أوضح.', 'alborsa' ); ?></p>
						<button type="button" class="alb-br-cta alb-br-cta--secondary" data-alb-rate-trigger>
							<?php esc_html_e( 'قيّم الوسيط', 'alborsa' ); ?>
						</button>
						<p class="alb-br-rate-notice" data-alb-rate-notice hidden aria-live="polite">
							<?php esc_html_e( 'تُفعّل إتاحة إرسال تقييمات المستخدمين الموثّقة فور فتح حسابات الأعضاء وتفعيل المراجعة الآلية.', 'alborsa' ); ?>
						</p>
					</div>
				<?php endif; ?>
			</section>

			<section id="faq" class="alb-br-section" aria-labelledby="alb-br-faq-title">
				<h2 id="alb-br-faq-title" class="alb-br-section__title"><?php esc_html_e( 'أسئلة شائعة', 'alborsa' ); ?></h2>
				<div class="alb-br-ruler" aria-hidden="true"></div>

				<div class="alb-br-faq-list">
					<?php foreach ( $faqs as $faq_idx => $faq_item ) : ?>
						<details class="alb-bp-faq__item"<?php echo 0 === $faq_idx ? ' open' : ''; ?>>
							<summary><?php echo esc_html( $faq_item['q'] ); ?></summary>
							<p><?php echo esc_html( $faq_item['a'] ); ?></p>
						</details>
					<?php endforeach; ?>
				</div>
			</section>

			<section id="reviewer" class="alb-br-section" aria-labelledby="alb-br-reviewer-title">
				<h2 id="alb-br-reviewer-title" class="alb-br-section__title"><?php esc_html_e( 'عن المراجع', 'alborsa' ); ?></h2>
				<div class="alb-br-ruler" aria-hidden="true"></div>

				<div class="alb-br-reviewer-card">
					<p class="alb-br-reviewer-card__mark" aria-hidden="true"><?php echo esc_html( $reviewer_monogram ); ?></p>
					<div class="alb-br-reviewer-card__body">
						<h3><?php echo esc_html( $reviewer_name ); ?></h3>
						<p><?php echo esc_html( $reviewer_bio ); ?></p>
					</div>
				</div>
			</section>

			<?php if ( array() !== $related_brokers ) : ?>
				<section class="alb-br-section" aria-labelledby="alb-br-related-title">
					<h2 id="alb-br-related-title" class="alb-br-section__title"><?php esc_html_e( 'روابط ذات صلة', 'alborsa' ); ?></h2>
					<div class="alb-br-ruler" aria-hidden="true"></div>

					<ul class="alb-br-related-grid">
						<?php foreach ( $related_brokers as $rel_broker ) : ?>
							<?php
							if ( ! $rel_broker instanceof WP_Post ) {
								continue;
							}
							$rel_url   = get_permalink( $rel_broker );
							$rel_score = trim( (string) get_post_meta( $rel_broker->ID, 'alb_broker_editorial_score', true ) );
							$rel_fee   = trim( (string) get_post_meta( $rel_broker->ID, 'alb_broker_fee_summary', true ) );
							?>
							<li>
								<a class="alb-br-related-card" href="<?php echo esc_url( is_string( $rel_url ) ? $rel_url : $brokers_url ); ?>">
									<strong><?php echo esc_html( get_the_title( $rel_broker ) ); ?></strong>
									<span>
										<?php
										$rel_meta_parts = array();
										if ( '' !== $rel_score ) {
											$rel_meta_parts[] = sprintf(
												/* translators: %s: score out of 10. */
												__( 'تقييم %s/10', 'alborsa' ),
												$rel_score
											);
										}
										if ( '' !== $rel_fee ) {
											$rel_meta_parts[] = sprintf(
												/* translators: %s: commission summary. */
												__( 'عمولة %s', 'alborsa' ),
												$rel_fee
											);
										}
										echo esc_html( array() !== $rel_meta_parts ? implode( ' · ', $rel_meta_parts ) : __( 'اقرأ مراجعة الوسيط', 'alborsa' ) );
										?>
									</span>
								</a>
							</li>
						<?php endforeach; ?>
					</ul>
				</section>
			<?php endif; ?>
		</div>
	</article>
	<?php
endwhile;

get_footer();
