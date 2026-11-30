<?php // phpcs:ignore WordPress.Files.FileName.NotHyphenatedLowercase -- WordPress CPT template hierarchy requires the alb_country slug.
/**
 * Single Country Markets page matching Figma frame 193:2485 (04-country-light).
 *
 * Displays the complete Country Markets profile when status === 'available',
 * or a friendly non-404 "Coming Soon" screen when status === 'coming_soon'.
 *
 * @package Alborsa
 */

declare(strict_types=1);

use Alborsa\Platform\Modules\Countries\CountryPresenter;
use function Alborsa\Theme\TemplateTags\section_url;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();

$country_post  = get_queried_object();
$presenter     = class_exists( CountryPresenter::class ) ? CountryPresenter::from_wordpress() : null;
$country_data  = ( $country_post instanceof WP_Post && null !== $presenter ) ? $presenter->present( $country_post ) : null;
$countries_url = get_post_type_archive_link( 'alb_country' );
$countries_url = is_string( $countries_url ) ? $countries_url : home_url( '/countries/' );
$brokers_url   = section_url( 'brokers' );
$markets_url   = section_url( 'aswaq' );
$tools_url     = section_url( 'adawat' );
$news_url      = section_url( 'news' );

if ( ! is_array( $country_data ) ) :
	get_footer();
	return;
endif;

$is_available  = ! empty( $country_data['is_available'] );
$country_name  = (string) ( $country_data['name'] ?? '' );
$country_code  = (string) ( $country_data['code'] ?? '' );
$all_countries = is_array( $country_data['all_countries'] ?? null ) ? $country_data['all_countries'] : array();
?>
<div class="alb-ct-page">
	<div class="site-container alb-ct-top">
		<nav class="alb-ct-breadcrumbs" aria-label="<?php esc_attr_e( 'مسار التصفح', 'alborsa' ); ?>">
			<a href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'الرئيسية', 'alborsa' ); ?></a>
			<span aria-hidden="true">‹</span>
			<a href="<?php echo esc_url( $countries_url ); ?>"><?php esc_html_e( 'الدول', 'alborsa' ); ?></a>
			<span aria-hidden="true">‹</span>
			<strong><?php echo esc_html( $country_name ); ?></strong>
		</nav>

		<?php if ( ! $is_available ) : ?>
			<section class="alb-ct-coming-soon" aria-labelledby="alb-ct-soon-title">
				<div class="alb-ct-coming-soon__head">
					<span class="alb-ct-code-mark" dir="ltr" aria-hidden="true"><?php echo esc_html( $country_code ); ?></span>
					<div>
						<span class="alb-ct-soon-pill"><?php esc_html_e( 'قريباً', 'alborsa' ); ?></span>
						<h1 id="alb-ct-soon-title">
							<?php
							echo esc_html(
								sprintf(
									/* translators: %s: country name. */
									__( 'الأسواق المالية في %s', 'alborsa' ),
									$country_name
								)
							);
							?>
						</h1>
					</div>
				</div>
				<p class="alb-ct-coming-soon__copy">
					<?php
					echo esc_html(
						sprintf(
							/* translators: %s: country name. */
							__( 'سنقدّم بيانات الأسواق والبورصات والجهات الرقابية والوسطاء المرخّصين في %s قريباً. يمكنك الآن تصفح أسواق السعودية الكاملة أو متابعة أسعار الأسواق الخمسة.', 'alborsa' ),
							$country_name
						)
					);
					?>
				</p>
				<div class="alb-ct-coming-soon__actions">
					<a class="alb-ct-btn alb-ct-btn--primary" href="<?php echo esc_url( home_url( '/countries/saudi-arabia/' ) ); ?>"><?php esc_html_e( 'تصفّح أسواق السعودية الآن', 'alborsa' ); ?></a>
					<a class="alb-ct-btn alb-ct-btn--outline" href="<?php echo esc_url( $countries_url ); ?>"><?php esc_html_e( 'كل الدول المتاحة', 'alborsa' ); ?></a>
					<a class="alb-ct-btn alb-ct-btn--outline" href="<?php echo esc_url( $markets_url ); ?>"><?php esc_html_e( 'أسعار الأسواق', 'alborsa' ); ?></a>
				</div>
			</section>
		<?php else : ?>
			<?php
			$primary_index    = is_array( $country_data['primary_index'] ?? null ) ? $country_data['primary_index'] : array();
			$exchanges        = is_array( $country_data['exchanges'] ?? null ) ? $country_data['exchanges'] : array();
			$featured_symbols = is_array( $country_data['featured_symbols'] ?? null ) ? $country_data['featured_symbols'] : array();
			$regulators       = is_array( $country_data['regulators'] ?? null ) ? $country_data['regulators'] : array();
			$brokers          = is_array( $country_data['brokers'] ?? null ) ? $country_data['brokers'] : array();
			$currency         = is_array( $country_data['currency'] ?? null ) ? $country_data['currency'] : array();
			$news_items       = is_array( $country_data['news'] ?? null ) ? $country_data['news'] : array();
			$faqs             = is_array( $country_data['faqs'] ?? null ) ? $country_data['faqs'] : array();
			$country_mkt_url  = (string) ( $country_data['markets_url'] ?? $markets_url );
			$idx_down         = ! empty( $primary_index['is_down'] );
			$idx_arrow        = $idx_down ? '▼' : '▲';
			?>
			<header class="alb-ct-hero">
				<div class="alb-ct-hero__main">
					<div class="alb-ct-hero__head">
						<span class="alb-ct-code-mark" dir="ltr" aria-hidden="true"><?php echo esc_html( $country_code ); ?></span>
						<h1 class="alb-ct-hero__title">
							<?php
							echo esc_html(
								sprintf(
									/* translators: %s: country name. */
									__( 'الأسواق المالية في %s', 'alborsa' ),
									$country_name
								)
							);
							?>
						</h1>
					</div>

					<?php if ( ! empty( $country_data['subtitle'] ) ) : ?>
						<p class="alb-ct-hero__summary"><?php echo esc_html( (string) $country_data['subtitle'] ); ?></p>
					<?php endif; ?>

					<?php if ( ! empty( $country_data['highlights'] ) ) : ?>
						<ul class="alb-ct-hero__tags">
							<?php foreach ( (array) $country_data['highlights'] as $tag_label ) : ?>
								<li><?php echo esc_html( (string) $tag_label ); ?></li>
							<?php endforeach; ?>
						</ul>
					<?php endif; ?>

					<div class="alb-ct-hero__actions">
						<a class="alb-ct-btn alb-ct-btn--primary" href="#brokers"><?php esc_html_e( 'افتح حساباً', 'alborsa' ); ?></a>
						<a class="alb-ct-btn alb-ct-btn--outline" href="#news">
							<?php
							echo esc_html(
								sprintf(
									/* translators: %s: country name. */
									__( 'كل أخبار %s', 'alborsa' ),
									$country_name
								)
							);
							?>
						</a>
					</div>

					<dl class="alb-ct-hero__facts">
						<?php foreach ( (array) ( $country_data['facts'] ?? array() ) as $fact ) : ?>
							<div>
								<dt><?php echo esc_html( (string) ( $fact['label'] ?? '' ) ); ?></dt>
								<dd><?php echo esc_html( (string) ( $fact['value'] ?? '—' ) ); ?></dd>
							</div>
						<?php endforeach; ?>
					</dl>
				</div>

				<aside class="alb-ct-index-card" aria-label="<?php esc_attr_e( 'بطاقة المؤشر الرئيسي', 'alborsa' ); ?>">
					<p class="alb-ct-index-card__name">
						<?php echo esc_html( (string) ( $primary_index['name'] ?? '' ) ); ?>
					</p>

					<p class="alb-ct-index-card__price" dir="ltr"><?php echo esc_html( (string) ( $primary_index['price'] ?? '—' ) ); ?></p>

					<p class="alb-ct-index-card__delta <?php echo $idx_down ? 'is-down' : 'is-up'; ?>">
						<strong dir="ltr"><?php echo esc_html( trim( (string) ( $primary_index['pct'] ?? '' ) . ' ' . $idx_arrow ) ); ?></strong>
						<span><?php esc_html_e( 'عن إغلاق أمس', 'alborsa' ); ?></span>
					</p>

					<p class="alb-ct-index-card__delay">
						<svg viewBox="0 0 16 16" width="14" height="14" fill="none" aria-hidden="true"><circle cx="8" cy="8" r="6.25" stroke="currentColor" stroke-width="1.3"/><path d="M8 4.75V8l2.25 1.5" stroke="currentColor" stroke-width="1.3" stroke-linecap="round" stroke-linejoin="round"/></svg>
						<span><?php echo esc_html( (string) ( $primary_index['delay_note'] ?? '' ) ); ?></span>
					</p>

					<a class="alb-ct-index-card__link" href="<?php echo esc_url( $country_mkt_url ); ?>">
						<?php
						$markets_cta_label = (string) ( $country_data['markets_cta_label'] ?? '' );
						echo esc_html(
							'' !== $markets_cta_label
								? $markets_cta_label
								: sprintf(
									/* translators: %s: country name. */
									__( 'أسعار الأسهم في %s', 'alborsa' ),
									$country_name
								)
						);
						?>
					</a>
				</aside>
			</header>
		<?php endif; ?>
	</div>

	<?php if ( $is_available ) : ?>
		<nav class="alb-ct-subnav" aria-label="<?php esc_attr_e( 'أقسام صفحة الدولة', 'alborsa' ); ?>">
			<div class="site-container alb-ct-subnav__inner">
				<a href="#markets" class="is-active"><?php esc_html_e( 'الأسواق', 'alborsa' ); ?></a>
				<a href="#regulation"><?php esc_html_e( 'التنظيم والجهات الرقابية', 'alborsa' ); ?></a>
				<a href="#brokers"><?php esc_html_e( 'الوسطاء', 'alborsa' ); ?></a>
				<a href="#currency"><?php esc_html_e( 'العملة', 'alborsa' ); ?></a>
				<a href="#news"><?php esc_html_e( 'الأخبار', 'alborsa' ); ?></a>
				<a href="#faq"><?php esc_html_e( 'أسئلة شائعة', 'alborsa' ); ?></a>
				<a href="#countries"><?php esc_html_e( 'دول أخرى', 'alborsa' ); ?></a>
			</div>
		</nav>

		<div class="site-container alb-ct-sections">
			<!-- 1. Exchanges -->
			<?php if ( array() !== $exchanges ) : ?>
				<section id="markets" class="alb-ct-section" aria-labelledby="alb-ct-markets-title">
					<div class="alb-ct-section__head">
						<h2 id="alb-ct-markets-title"><?php esc_html_e( 'الأسواق والبورصات', 'alborsa' ); ?></h2>
						<span class="alb-ct-section__meta">
							<?php
							echo esc_html(
								2 === count( $exchanges )
									? __( 'سوقان', 'alborsa' )
									: sprintf(
										/* translators: %d: number of exchanges. */
										__( '%d أسواق', 'alborsa' ),
										count( $exchanges )
									)
							);
							?>
						</span>
					</div>
					<div class="alb-ct-ruler" aria-hidden="true"></div>

					<div class="alb-ct-exchanges-grid">
						<?php foreach ( $exchanges as $exchange ) : ?>
							<?php
							$ex_down  = ! empty( $exchange['is_down'] );
							$ex_arrow = $ex_down ? '▼' : '▲';
							?>
							<article class="alb-ct-exchange-card">
								<div class="alb-ct-exchange-card__top">
									<h3><?php echo esc_html( (string) ( $exchange['name'] ?? '' ) ); ?></h3>
									<?php if ( ! empty( $exchange['index_label'] ) ) : ?>
										<span class="alb-ct-exchange-badge"><?php echo esc_html( (string) $exchange['index_label'] ); ?></span>
									<?php endif; ?>
								</div>

								<p class="alb-ct-exchange-card__price" dir="ltr"><?php echo esc_html( (string) ( $exchange['price'] ?? '—' ) ); ?></p>

								<p class="alb-ct-exchange-card__delta <?php echo $ex_down ? 'is-down' : 'is-up'; ?>" dir="ltr">
									<strong><?php echo esc_html( trim( (string) ( $exchange['pct'] ?? '' ) . ' ' . $ex_arrow ) ); ?></strong>
									<?php if ( ! empty( $exchange['change'] ) ) : ?>
										<span><?php echo esc_html( (string) $exchange['change'] ); ?></span>
									<?php endif; ?>
								</p>

								<dl class="alb-ct-exchange-card__meta">
									<div>
										<dt><?php esc_html_e( 'الشركات المدرجة', 'alborsa' ); ?></dt>
										<dd><?php echo esc_html( (string) ( $exchange['companies_count'] ?? '—' ) ); ?></dd>
									</div>
									<div>
										<dt><?php esc_html_e( 'ساعات التداول', 'alborsa' ); ?></dt>
										<dd><?php echo esc_html( (string) ( $exchange['trading_hours'] ?? '—' ) ); ?></dd>
									</div>
								</dl>

								<a class="alb-ct-exchange-card__link" href="<?php echo esc_url( (string) ( $exchange['url'] ?? $country_mkt_url ) ); ?>">
									<?php esc_html_e( 'أسعار السوق', 'alborsa' ); ?>
									<span aria-hidden="true">←</span>
								</a>
							</article>
						<?php endforeach; ?>
					</div>

					<?php if ( array() !== $featured_symbols ) : ?>
						<div class="alb-ct-featured-symbols">
							<span class="alb-ct-featured-symbols__label"><?php esc_html_e( 'أبرز الأسهم:', 'alborsa' ); ?></span>
							<?php foreach ( $featured_symbols as $sym_item ) : ?>
								<a class="alb-ct-symbol-pill" href="<?php echo esc_url( $sym_item['url'] ); ?>">
									<span><?php echo esc_html( $sym_item['name'] ); ?></span>
									<?php if ( '' !== $sym_item['symbol'] ) : ?>
										<small dir="ltr"><?php echo esc_html( $sym_item['symbol'] ); ?></small>
									<?php endif; ?>
								</a>
							<?php endforeach; ?>
						</div>
					<?php endif; ?>
				</section>
			<?php endif; ?>

			<!-- 2. Regulation & Official Bodies -->
			<?php if ( array() !== $regulators ) : ?>
				<section id="regulation" class="alb-ct-section" aria-labelledby="alb-ct-reg-title">
					<div class="alb-ct-section__head">
						<h2 id="alb-ct-reg-title"><?php esc_html_e( 'التنظيم والجهات الرقابية', 'alborsa' ); ?></h2>
						<span class="alb-ct-section__meta">
							<?php
							echo esc_html(
								sprintf(
									/* translators: %d: number of regulators. */
									__( '%d جهات رسمية', 'alborsa' ),
									count( $regulators )
								)
							);
							?>
						</span>
					</div>
					<div class="alb-ct-ruler" aria-hidden="true"></div>

					<?php if ( ! empty( $country_data['regulators_intro'] ) ) : ?>
						<p class="alb-ct-section__intro"><?php echo esc_html( (string) $country_data['regulators_intro'] ); ?></p>
					<?php endif; ?>

					<div class="alb-ct-reg-card">
						<?php foreach ( $regulators as $reg ) : ?>
							<div class="alb-ct-reg-row">
								<strong class="alb-ct-reg-row__name"><?php echo esc_html( (string) ( $reg['name'] ?? '' ) ); ?></strong>
								<div class="alb-ct-reg-row__col">
									<small><?php esc_html_e( 'الدور', 'alborsa' ); ?></small>
									<p><?php echo esc_html( (string) ( $reg['role'] ?? '' ) ); ?></p>
								</div>
								<div class="alb-ct-reg-row__col">
									<small><?php esc_html_e( 'ما الذي تشرف عليه؟', 'alborsa' ); ?></small>
									<p><?php echo esc_html( (string) ( $reg['scope'] ?? '' ) ); ?></p>
								</div>
								<div class="alb-ct-reg-row__link">
									<?php if ( ! empty( $reg['url'] ) ) : ?>
										<a href="<?php echo esc_url( (string) $reg['url'] ); ?>" target="_blank" rel="noopener noreferrer">
											<?php esc_html_e( 'الموقع الرسمي', 'alborsa' ); ?>
											<span aria-hidden="true">↗</span>
										</a>
									<?php endif; ?>
								</div>
							</div>
						<?php endforeach; ?>
					</div>

					<p class="alb-ct-reg-callout">
						<span><?php esc_html_e( 'راجع تفاصيل ترخيص كل وسيط ورابطه الرسمي في', 'alborsa' ); ?></span>
						<a href="<?php echo esc_url( $brokers_url ); ?>"><?php esc_html_e( 'قسم التنظيم في مراجعة كل وسيط', 'alborsa' ); ?></a>
					</p>
				</section>
			<?php endif; ?>

			<!-- 3. Top Brokers -->
			<?php if ( array() !== $brokers ) : ?>
				<section id="brokers" class="alb-ct-section" aria-labelledby="alb-ct-brokers-title">
					<div class="alb-ct-section__head">
						<h2 id="alb-ct-brokers-title">
							<?php
							echo esc_html(
								sprintf(
									/* translators: %s: country name. */
									__( 'أفضل الوسطاء المتاحين في %s', 'alborsa' ),
									$country_name
								)
							);
							?>
						</h2>
						<span class="alb-ct-section__meta"><?php esc_html_e( 'مرتّبون بتقييم فريق البورصة', 'alborsa' ); ?></span>
					</div>
					<div class="alb-ct-ruler" aria-hidden="true"></div>

					<div class="alb-ct-brokers-table">
						<div class="alb-ct-brokers-head" aria-hidden="true">
							<span><?php esc_html_e( 'الوسيط', 'alborsa' ); ?></span>
							<span><?php esc_html_e( 'التقييم', 'alborsa' ); ?></span>
							<span><?php esc_html_e( 'الحد الأدنى', 'alborsa' ); ?></span>
							<span><?php esc_html_e( 'العمولة', 'alborsa' ); ?></span>
							<span><?php esc_html_e( 'المنصات', 'alborsa' ); ?></span>
							<span></span>
						</div>

						<?php foreach ( $brokers as $broker ) : ?>
							<article class="alb-ct-broker-row">
								<div class="alb-ct-broker-ident">
									<span class="alb-ct-broker-rank"><?php echo esc_html( (string) $broker['rank'] ); ?></span>
									<span class="alb-ct-broker-mark" aria-hidden="true"><?php echo esc_html( (string) $broker['mark'] ); ?></span>
									<div class="alb-ct-broker-info">
										<div class="alb-ct-broker-title-line">
											<a href="<?php echo esc_url( (string) $broker['url'] ); ?>"><strong><?php echo esc_html( (string) $broker['name'] ); ?></strong></a>
											<?php if ( ! empty( $broker['badge'] ) ) : ?>
												<span class="alb-ct-broker-flag"><?php echo esc_html( (string) $broker['badge'] ); ?></span>
											<?php endif; ?>
										</div>
										<?php if ( ! empty( $broker['type'] ) ) : ?>
											<small class="alb-ct-broker-type"><?php echo esc_html( (string) $broker['type'] ); ?></small>
										<?php endif; ?>
										<?php if ( ! empty( $broker['highlights'] ) ) : ?>
											<ul class="alb-ct-broker-tags">
												<?php foreach ( (array) $broker['highlights'] as $hl ) : ?>
													<li><?php echo esc_html( (string) $hl ); ?></li>
												<?php endforeach; ?>
											</ul>
										<?php endif; ?>
									</div>
								</div>

								<div class="alb-ct-broker-score">
									<span dir="ltr"><?php echo esc_html( (string) $broker['score'] ); ?> <small>/ 10</small></span>
								</div>

								<div class="alb-ct-broker-metric">
									<small class="alb-ct-mobile-label"><?php esc_html_e( 'الحد الأدنى', 'alborsa' ); ?></small>
									<strong><?php echo esc_html( (string) $broker['min_deposit'] ); ?></strong>
								</div>

								<div class="alb-ct-broker-metric">
									<small class="alb-ct-mobile-label"><?php esc_html_e( 'العمولة', 'alborsa' ); ?></small>
									<strong><?php echo esc_html( (string) $broker['commission'] ); ?></strong>
								</div>

								<div class="alb-ct-broker-metric">
									<small class="alb-ct-mobile-label"><?php esc_html_e( 'المنصات', 'alborsa' ); ?></small>
									<strong><?php echo esc_html( (string) $broker['platforms'] ); ?></strong>
								</div>

								<div class="alb-ct-broker-actions">
									<?php
									$cta_url     = (string) $broker['cta_url'];
									$is_external = $cta_url !== (string) $broker['url'] && str_starts_with( $cta_url, 'http' );
									?>
									<a
										class="alb-ct-btn alb-ct-btn--primary alb-ct-btn--sm"
										href="<?php echo esc_url( $cta_url ); ?>"
										<?php echo $is_external ? 'target="_blank" rel="noopener noreferrer sponsored"' : ''; ?>
									><?php esc_html_e( 'افتح حساباً', 'alborsa' ); ?></a>
									<a class="alb-ct-broker-review-link" href="<?php echo esc_url( (string) $broker['url'] ); ?>"><?php esc_html_e( 'المراجعة', 'alborsa' ); ?></a>
								</div>
							</article>
						<?php endforeach; ?>
					</div>

					<div class="alb-ct-brokers-foot">
						<p>
							<?php esc_html_e( 'قد نحصل على عمولة إذا فتحت حساباً عبر روابطنا، ولا تؤثّر على الترتيب أو التقييم.', 'alborsa' ); ?>
							<a href="<?php echo esc_url( $brokers_url . '#alb-bp-faq' ); ?>"><?php esc_html_e( 'كيف نقيّم', 'alborsa' ); ?></a>
						</p>
						<div class="alb-ct-brokers-links">
							<?php if ( count( $brokers ) >= 2 ) : ?>
								<a href="<?php echo esc_url( $brokers_url ); ?>">
									<?php
									echo esc_html(
										sprintf(
											/* translators: 1: first broker name, 2: second broker name. */
											__( 'قارن %1$s بـ %2$s', 'alborsa' ),
											(string) $brokers[0]['name'],
											(string) $brokers[1]['name']
										)
									);
									?>
								</a>
							<?php endif; ?>
							<a href="<?php echo esc_url( $brokers_url ); ?>"><?php esc_html_e( 'كل الوسطاء المرخّصين', 'alborsa' ); ?></a>
						</div>
					</div>
				</section>
			<?php endif; ?>

			<!-- 4. Currency vs USD -->
			<?php if ( ! empty( $currency['title'] ) ) : ?>
				<section id="currency" class="alb-ct-section" aria-labelledby="alb-ct-currency-title">
					<div class="alb-ct-section__head">
						<h2 id="alb-ct-currency-title"><?php echo esc_html( (string) $currency['title'] ); ?></h2>
						<?php if ( ! empty( $currency['subtitle'] ) ) : ?>
							<span class="alb-ct-section__meta"><?php echo esc_html( (string) $currency['subtitle'] ); ?></span>
						<?php endif; ?>
					</div>
					<div class="alb-ct-ruler" aria-hidden="true"></div>

					<div class="alb-ct-currency-card">
						<div class="alb-ct-currency-card__rate">
							<span class="alb-ct-currency-card__pair" dir="ltr"><?php echo esc_html( (string) ( $currency['pair'] ?? 'USD/SAR' ) ); ?></span>
							<p class="alb-ct-currency-card__value" dir="ltr"><?php echo esc_html( (string) ( $currency['rate'] ?? '—' ) ); ?></p>
							<p class="alb-ct-currency-card__delta <?php echo ! empty( $currency['is_down'] ) ? 'is-down' : 'is-up'; ?>" dir="ltr">
								<?php echo esc_html( (string) ( $currency['change'] ?? '' ) . ( ! empty( $currency['is_down'] ) ? ' ▼' : ' ▲' ) ); ?>
							</p>
							<?php if ( ! empty( $currency['note'] ) ) : ?>
								<p class="alb-ct-currency-card__note"><?php echo esc_html( (string) $currency['note'] ); ?></p>
							<?php endif; ?>
						</div>

						<?php if ( ! empty( $currency['conversions'] ) ) : ?>
							<dl class="alb-ct-currency-card__table">
								<?php foreach ( (array) $currency['conversions'] as $conv ) : ?>
									<div>
										<dt><?php echo esc_html( (string) ( $conv['from'] ?? '' ) ); ?></dt>
										<dd><?php echo esc_html( (string) ( $conv['to'] ?? '' ) ); ?></dd>
									</div>
								<?php endforeach; ?>
							</dl>
						<?php endif; ?>

						<div class="alb-ct-currency-card__actions">
							<a class="alb-ct-btn alb-ct-btn--white" href="<?php echo esc_url( $tools_url ); ?>"><?php esc_html_e( 'حاسبة العملات', 'alborsa' ); ?></a>
							<a class="alb-ct-currency-card__sublink" href="
							<?php
							echo esc_url(
								add_query_arg(
									array(
										'market' => 'forex',
										'symbol' => (string) ( $currency['pair'] ?? 'USD/SAR' ),
									),
									$markets_url
								)
							);
							?>
																			"><?php esc_html_e( 'الرسم البياني وتاريخ الصرف', 'alborsa' ); ?></a>
						</div>
					</div>
				</section>
			<?php endif; ?>

			<!-- 5. Latest Country Market News -->
			<?php if ( array() !== $news_items ) : ?>
				<section id="news" class="alb-ct-section" aria-labelledby="alb-ct-news-title">
					<div class="alb-ct-section__head">
						<h2 id="alb-ct-news-title">
							<?php
							$news_heading = (string) ( $country_data['news_heading'] ?? '' );
							echo esc_html(
								'' !== $news_heading
									? $news_heading
									: sprintf(
										/* translators: %s: country name. */
										__( 'آخر أخبار سوق %s', 'alborsa' ),
										$country_name
									)
							);
							?>
						</h2>
						<a class="alb-ct-section__link" href="<?php echo esc_url( $news_url ); ?>"><?php esc_html_e( 'كل الأخبار والتحليلات', 'alborsa' ); ?></a>
					</div>
					<div class="alb-ct-ruler" aria-hidden="true"></div>

					<ul class="alb-ct-news-list">
						<?php foreach ( $news_items as $news_item ) : ?>
							<li>
								<a href="<?php echo esc_url( (string) $news_item['url'] ); ?>">
									<span class="alb-ct-news-time"><?php echo esc_html( (string) $news_item['time'] ); ?></span>
									<span class="alb-ct-news-body">
										<strong><?php echo esc_html( (string) $news_item['title'] ); ?></strong>
										<small><?php echo esc_html( (string) $news_item['category'] ); ?></small>
									</span>
								</a>
							</li>
						<?php endforeach; ?>
					</ul>
				</section>
			<?php endif; ?>

			<!-- 6. Country FAQs -->
			<?php if ( array() !== $faqs ) : ?>
				<section id="faq" class="alb-ct-section" aria-labelledby="alb-ct-faq-title">
					<div class="alb-ct-section__head">
						<h2 id="alb-ct-faq-title">
							<?php
							echo esc_html(
								sprintf(
									/* translators: %s: country name. */
									__( 'أسئلة شائعة عن الاستثمار والتداول في %s', 'alborsa' ),
									$country_name
								)
							);
							?>
						</h2>
						<span class="alb-ct-section__meta">
							<?php
							echo esc_html(
								sprintf(
									/* translators: %d: number of FAQs. */
									__( '%d أسئلة', 'alborsa' ),
									count( $faqs )
								)
							);
							?>
						</span>
					</div>
					<div class="alb-ct-ruler" aria-hidden="true"></div>

					<div class="alb-ct-faq-list">
						<?php foreach ( $faqs as $faq_idx => $faq ) : ?>
							<details class="alb-ct-faq-item"<?php echo 0 === $faq_idx ? ' open' : ''; ?>>
								<summary><?php echo esc_html( (string) ( $faq['question'] ?? '' ) ); ?></summary>
								<p><?php echo esc_html( (string) ( $faq['answer'] ?? '' ) ); ?></p>
							</details>
						<?php endforeach; ?>
					</div>
				</section>
			<?php endif; ?>
		</div>
	<?php endif; ?>

	<!-- 7. Countries Switcher (shown on both available and coming-soon views) -->
	<?php if ( array() !== $all_countries ) : ?>
		<section id="countries" class="site-container alb-ct-section alb-ct-countries-section" aria-labelledby="alb-ct-countries-title">
			<div class="alb-ct-section__head">
				<h2 id="alb-ct-countries-title"><?php esc_html_e( 'الأسواق حسب الدولة', 'alborsa' ); ?></h2>
				<span class="alb-ct-section__meta">
					<?php
					echo esc_html(
						sprintf(
							/* translators: %d: total GCC countries count. */
							__( '%d دول متاحة في الخليج', 'alborsa' ),
							count( $all_countries )
						)
					);
					?>
				</span>
			</div>
			<div class="alb-ct-ruler" aria-hidden="true"></div>

			<div class="alb-ct-countries-grid">
				<?php foreach ( $all_countries as $ct ) : ?>
					<a class="alb-ct-country-tile<?php echo ! empty( $ct['is_current'] ) ? ' is-current' : ''; ?>" href="<?php echo esc_url( (string) $ct['url'] ); ?>">
						<span class="alb-ct-country-tile__code" dir="ltr" aria-hidden="true"><?php echo esc_html( (string) $ct['code'] ); ?></span>
						<span class="alb-ct-country-tile__text">
							<strong><?php echo esc_html( (string) $ct['name'] ); ?></strong>
							<?php if ( ! empty( $ct['short_markets'] ) ) : ?>
								<small><?php echo esc_html( (string) $ct['short_markets'] ); ?></small>
							<?php endif; ?>
						</span>
						<?php if ( ! empty( $ct['is_current'] ) ) : ?>
							<span class="alb-ct-country-tile__pill is-current"><?php esc_html_e( 'الحالية', 'alborsa' ); ?></span>
						<?php elseif ( empty( $ct['is_available'] ) ) : ?>
							<span class="alb-ct-country-tile__pill"><?php esc_html_e( 'قريباً', 'alborsa' ); ?></span>
						<?php else : ?>
							<span class="alb-ct-country-tile__arrow" aria-hidden="true">‹</span>
						<?php endif; ?>
					</a>
				<?php endforeach; ?>
			</div>

			<div class="alb-ct-bottom-notes">
				<details class="alb-ct-upcoming-arab">
					<summary><?php esc_html_e( 'قريباً: 16 دولة عربية إضافية', 'alborsa' ); ?></summary>
					<p><?php esc_html_e( 'نعمل تدريجياً على إضافة بيانات البورصات والجهات الرقابية والوسطاء لكل من: مصر، الأردن، المغرب، تونس، الجزائر، لبنان، العراق، فلسطين، السودان، ليبيا، سوريا، اليمن، موريتانيا، الصومال، جيبوتي، وجزر القمر.', 'alborsa' ); ?></p>
				</details>

				<?php
				$disclaimer_text = ! empty( $country_data['disclaimer'] )
					? (string) $country_data['disclaimer']
					: __( 'إخلاء مسؤولية المخاطر: ينطوي تداول الأوراق المالية والأصول الاستثمارية على مخاطر تقلب الأسعار وقد يعرض رأس مالك للخسارة الكلية أو الجزئية. المواد المنشورة على منصة «البورصة» هي لغايات المعرفة والتحليل الإحصائي ولا تشكل بأي حال من الأحوال توصية مالية مباشرة أو دعوة لشراء أو بيع.', 'alborsa' );
				?>
				<p class="alb-ct-disclaimer"><?php echo esc_html( $disclaimer_text ); ?></p>
			</div>
		</section>
	<?php endif; ?>
</div>
<?php
get_footer();
