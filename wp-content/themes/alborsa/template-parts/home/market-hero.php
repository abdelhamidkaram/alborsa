<?php
/**
 * Homepage introduction, country rail and dark market board.
 *
 * The design preview uses synthetic values and interactive switching.
 * Outside preview mode, the public quote path uses published assets
 * and the platform REST contract.
 *
 * @package Alborsa
 */

declare(strict_types=1);

use function Alborsa\Theme\MarketStatus\preview_change;
use function Alborsa\Theme\TemplateTags\section_url;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$market_assets = isset( $args['assets'] ) && is_array( $args['assets'] ) ? $args['assets'] : array();
$primary_asset = null;

foreach ( $market_assets as $market_asset ) {
	$asset_symbol = isset( $market_asset['symbol'] ) ? strtoupper( trim( (string) $market_asset['symbol'] ) ) : '';

	if ( 'TASI' === $asset_symbol ) {
		$primary_asset = $market_asset;
		break;
	}
}

if ( null === $primary_asset && array() !== $market_assets ) {
	$primary_asset = $market_assets[0];
}

$primary_asset_id     = is_array( $primary_asset ) && isset( $primary_asset['id'] ) ? (int) $primary_asset['id'] : 0;
$primary_asset_title  = is_array( $primary_asset ) && isset( $primary_asset['full_title'] )
	? (string) $primary_asset['full_title']
	: ( is_array( $primary_asset ) && isset( $primary_asset['title'] ) ? (string) $primary_asset['title'] : __( 'المؤشر العام للسوق السعودية', 'alborsa' ) );
$primary_asset_symbol = is_array( $primary_asset ) && isset( $primary_asset['symbol'] ) ? (string) $primary_asset['symbol'] : 'TASI';
$market_preview       = is_array( $primary_asset ) && isset( $primary_asset['intraday'] );
$primary_change       = $market_preview ? preview_change( (string) $primary_asset['change'] ) : null;
$watchlist_assets     = $market_preview ? array_slice( $market_assets, 0, 5 ) : $market_assets;

$countries_archive_url = get_post_type_archive_link( 'alb_country' );
$countries_archive_url = is_string( $countries_archive_url ) ? $countries_archive_url : home_url( user_trailingslashit( 'countries' ) );

$countries = array(
	array(
		'code'    => 'SA',
		'slug'    => 'saudi-arabia',
		'name'    => __( 'السعودية', 'alborsa' ),
		'market'  => 'TASI',
		'current' => true,
	),
	array(
		'code'    => 'AE',
		'slug'    => 'uae',
		'name'    => __( 'الإمارات', 'alborsa' ),
		'market'  => 'DFMGI',
		'current' => false,
	),
	array(
		'code'    => 'KW',
		'slug'    => 'kuwait',
		'name'    => __( 'الكويت', 'alborsa' ),
		'market'  => 'TASI',
		'current' => false,
	),
	array(
		'code'    => 'QA',
		'slug'    => 'qatar',
		'name'    => __( 'قطر', 'alborsa' ),
		'market'  => 'TASI',
		'current' => false,
	),
	array(
		'code'    => 'BH',
		'slug'    => 'bahrain',
		'name'    => __( 'البحرين', 'alborsa' ),
		'market'  => 'TASI',
		'current' => false,
	),
	array(
		'code'    => 'OM',
		'slug'    => 'oman',
		'name'    => __( 'عُمان', 'alborsa' ),
		'market'  => 'TASI',
		'current' => false,
	),
);

$periods = array(
	'day'   => __( 'يوم', 'alborsa' ),
	'week'  => __( 'أسبوع', 'alborsa' ),
	'month' => __( 'شهر', 'alborsa' ),
	'year'  => __( 'سنة', 'alborsa' ),
);

$preview_json = '';
if ( $market_preview ) {
	$encoded_preview = wp_json_encode( $watchlist_assets );
	if ( is_string( $encoded_preview ) ) {
		$preview_json = $encoded_preview;
	}
}
?>
<section class="home-market-hero" aria-labelledby="home-market-hero-title">
	<div class="site-container home-market-hero__intro">
		<h1 id="home-market-hero-title"><?php esc_html_e( 'أسواق الخليج وأدوات التداول ومقارنة الوسطاء، بالعربي', 'alborsa' ); ?></h1>
		<p><?php esc_html_e( 'أسعار خمسة أسواق، وحاسبات تعمل من هنا، ومراجعات وسطاء مرخّصين يوقّعها مراجعون بأسمائهم.', 'alborsa' ); ?></p>
		<div class="home-market-hero__actions">
			<a class="button button--primary" href="<?php echo esc_url( section_url( 'brokers' ) ); ?>"><?php esc_html_e( 'قارن الوسطاء المرخّصين', 'alborsa' ); ?></a>
			<a class="home-market-hero__markets-link" href="<?php echo esc_url( section_url( 'aswaq' ) ); ?>"><?php esc_html_e( 'عرض كل الأسواق', 'alborsa' ); ?></a>
		</div>
	</div>

	<div class="site-container home-country-band">
		<div class="home-country-rail" aria-labelledby="home-country-title" data-country-rail>
			<div class="home-country-rail__heading">
				<h2 id="home-country-title"><?php esc_html_e( 'اختر دولتك', 'alborsa' ); ?></h2>
				<p><?php esc_html_e( 'البورصات والجهات الرقابية والوسطاء المتاحون في كل دولة.', 'alborsa' ); ?></p>
			</div>
			<div class="home-country-rail__viewport" tabindex="0" aria-label="<?php esc_attr_e( 'دول الخليج', 'alborsa' ); ?>">
				<ul class="home-country-rail__list">
					<?php foreach ( $countries as $country ) : ?>
						<?php
						$country_post = get_page_by_path( $country['slug'], OBJECT, 'alb_country' );
						$country_url  = $country_post instanceof WP_Post
							? (string) get_permalink( $country_post )
							: home_url( user_trailingslashit( 'countries/' . $country['slug'] ) );
						?>
						<li>
							<a
								class="<?php echo esc_attr( true === $country['current'] ? 'home-country-chip is-current' : 'home-country-chip' ); ?>"
								href="<?php echo esc_url( $country_url ); ?>"
							>
								<span class="home-country-chip__code" aria-hidden="true"><?php echo esc_html( $country['code'] ); ?></span>
								<span><?php echo esc_html( $country['name'] ); ?></span>
							</a>
						</li>
					<?php endforeach; ?>
					<li>
						<a class="home-country-chip home-country-chip--all" href="<?php echo esc_url( $countries_archive_url ); ?>"><?php esc_html_e( 'كل الدول', 'alborsa' ); ?></a>
					</li>
				</ul>
			</div>
		</div>
	</div>

	<div class="site-container home-market-board" <?php echo $market_preview ? 'data-market-board-preview' : ''; ?>>
		<?php if ( $market_preview && '' !== $preview_json ) : ?>
			<script type="application/json" data-market-preview-json><?php echo wp_kses( $preview_json, array() ); ?></script>
		<?php endif; ?>

		<div class="home-market-board__inner">
			<div class="home-market-board__status">
				<span class="home-market-board__status-group">
					<span class="home-market-board__status-dot" aria-hidden="true"></span>
					<?php if ( $market_preview ) : ?>
						<strong><?php esc_html_e( 'السوق السعودي مغلق، يفتتح الأحد 10:00', 'alborsa' ); ?></strong>
					<?php else : ?>
						<strong><?php esc_html_e( 'حالة جلسة السوق بانتظار المصدر', 'alborsa' ); ?></strong>
					<?php endif; ?>
				</span>
				<span class="home-market-board__status-meta">
					<?php if ( $market_preview ) : ?>
						<span><?php esc_html_e( 'أسعار الإغلاق، آخر تحديث الخميس 22 أكتوبر 15:00 · بيانات تجريبية', 'alborsa' ); ?></span>
					<?php else : ?>
						<span><?php esc_html_e( 'تظهر الأسعار ووقت التحديث هنا عند توافر لقطة معتمدة.', 'alborsa' ); ?></span>
					<?php endif; ?>
				</span>
			</div>

			<section
				class="home-market-board__primary"
				aria-labelledby="home-primary-market-title"
				<?php if ( ! $market_preview && $primary_asset_id > 0 ) : ?>
					data-alborsa-quote="<?php echo esc_attr( (string) $primary_asset_id ); ?>"
					data-quote-hide-currency
				<?php endif; ?>
			>
				<header class="home-market-board__quote-heading">
					<h2 id="home-primary-market-title">
						<span data-board-title><?php echo esc_html( $primary_asset_title ); ?></span>
						<span class="home-market-board__symbol" dir="auto" data-board-symbol><?php echo esc_html( $primary_asset_symbol ); ?></span>
					</h2>
					<div class="home-market-board__headline-quote">
						<?php if ( $market_preview && is_array( $primary_change ) ) : ?>
							<?php
							$primary_arrow = str_starts_with( (string) $primary_asset['change'], '-' ) ? ' ▼' : ' ▲';
							?>
							<strong dir="ltr" data-board-price><?php echo esc_html( (string) $primary_asset['price'] ); ?></strong>
							<div class="home-market-board__delta-row">
								<span class="<?php echo esc_attr( $primary_change['class'] ); ?>" dir="ltr" data-board-abs><?php echo esc_html( (string) $primary_asset['absolute_change'] . $primary_arrow ); ?></span>
								<span class="<?php echo esc_attr( $primary_change['class'] ); ?>" dir="ltr" data-board-pct><?php echo esc_html( $primary_change['text'] ); ?></span>
								<small data-board-baseline-caption><?php esc_html_e( 'عن إغلاق أمس', 'alborsa' ); ?></small>
							</div>
						<?php else : ?>
							<strong dir="ltr" data-quote-price><?php esc_html_e( 'غير متاح', 'alborsa' ); ?></strong>
							<div class="home-market-board__delta-row">
								<span dir="ltr" data-quote-absolute-change>—</span>
								<span dir="ltr" data-quote-change>—</span>
								<small data-quote-status><?php esc_html_e( 'بانتظار المصدر', 'alborsa' ); ?></small>
							</div>
						<?php endif; ?>
					</div>
				</header>

				<div class="home-market-chart-bar">
					<div class="home-market-periods" role="group" aria-label="<?php esc_attr_e( 'الفترة الزمنية', 'alborsa' ); ?>">
						<?php foreach ( $periods as $period_key => $period_label ) : ?>
							<?php if ( $market_preview ) : ?>
								<button
									type="button"
									class="home-market-periods__item"
									aria-pressed="<?php echo 'day' === $period_key ? 'true' : 'false'; ?>"
									data-board-period="<?php echo esc_attr( $period_key ); ?>"
								><?php echo esc_html( $period_label ); ?></button>
							<?php else : ?>
								<span class="home-market-periods__item" <?php echo 'day' === $period_key ? 'aria-current="true"' : ''; ?>><?php echo esc_html( $period_label ); ?></span>
							<?php endif; ?>
						<?php endforeach; ?>
					</div>
					<?php if ( $market_preview ) : ?>
						<span class="home-market-chart-legend" aria-hidden="true">
							<span class="home-market-chart-legend__dash"></span>
							<span data-board-legend-label><?php esc_html_e( 'إغلاق أمس', 'alborsa' ); ?></span>
						</span>
					<?php endif; ?>
				</div>

				<?php if ( $market_preview ) : ?>
					<?php get_template_part( 'template-parts/home/market-preview-chart', null, $primary_asset ); ?>
				<?php else : ?>
					<div class="home-market-chart" role="img" aria-label="<?php esc_attr_e( 'الرسم التاريخي غير متاح حالياً', 'alborsa' ); ?>">
						<svg viewBox="0 0 720 180" preserveAspectRatio="none" aria-hidden="true" focusable="false">
							<path d="M0 20H720M0 70H720M0 120H720M0 170H720" />
							<path class="home-market-chart__baseline" d="M0 145H720" />
						</svg>
						<p><?php esc_html_e( 'يتطلب الرسم التاريخي عقد بيانات معتمداً.', 'alborsa' ); ?></p>
					</div>
				<?php endif; ?>

				<dl class="home-market-metrics">
					<div>
						<dt><?php esc_html_e( 'الإغلاق السابق', 'alborsa' ); ?></dt>
						<dd  data-quote-previous-close data-board-prev-close><?php echo esc_html( $market_preview ? number_format( (float) $primary_asset['previous_close'], (int) ( $primary_asset['decimals'] ?? 2 ) ) : '—' ); ?></dd>
					</div>
					<div>
						<dt><?php esc_html_e( 'الأعلى اليوم', 'alborsa' ); ?></dt>
						<dd data-quote-high data-board-high><?php echo esc_html( $market_preview ? number_format( (float) $primary_asset['high'], (int) ( $primary_asset['decimals'] ?? 2 ) ) : '—' ); ?></dd>
					</div>
					<div>
						<dt><?php esc_html_e( 'الأدنى اليوم', 'alborsa' ); ?></dt>
						<dd  data-quote-low data-board-low><?php echo esc_html( $market_preview ? number_format( (float) $primary_asset['low'], (int) ( $primary_asset['decimals'] ?? 2 ) ) : '—' ); ?></dd>
					</div>
					<div>
						<dt><?php esc_html_e( 'قيمة التداول', 'alborsa' ); ?></dt>
						<dd dir="auto" data-quote-volume data-board-volume><?php echo esc_html( $market_preview ? (string) $primary_asset['volume'] : '—' ); ?></dd>
					</div>
				</dl>
			</section>

			<aside class="home-market-board__watchlist" aria-labelledby="home-watchlist-title">
				<h2 id="home-watchlist-title"><?php esc_html_e( 'اختر السوق', 'alborsa' ); ?></h2>
				<?php if ( array() !== $watchlist_assets ) : ?>
					<ul class="home-market-watchlist">
						<?php foreach ( $watchlist_assets as $index => $market_asset ) : ?>
							<li
								<?php if ( ! $market_preview ) : ?>
									data-alborsa-quote="<?php echo esc_attr( (string) $market_asset['id'] ); ?>" data-quote-hide-currency
								<?php endif; ?>
							>
								<?php if ( $market_preview ) : ?>
									<?php $sample_change = preview_change( (string) $market_asset['change'] ); ?>
									<button
										type="button"
										class="<?php echo esc_attr( 0 === $index ? 'home-market-watchlist__sample is-active' : 'home-market-watchlist__sample' ); ?>"
										aria-pressed="<?php echo 0 === $index ? 'true' : 'false'; ?>"
										data-board-market-index="<?php echo esc_attr( (string) $index ); ?>"
										data-board-market-symbol="<?php echo esc_attr( (string) $market_asset['symbol'] ); ?>"
									>
								<?php else : ?>
									<a href="<?php echo esc_url( (string) $market_asset['url'] ); ?>">
								<?php endif; ?>
									<span class="home-market-watchlist__quote">
										<?php if ( $market_preview ) : ?>
											<strong dir="ltr"><?php echo esc_html( (string) $market_asset['price'] ); ?></strong>
											<small class="<?php echo esc_attr( $sample_change['class'] ); ?>" dir="ltr"><?php echo esc_html( $sample_change['text'] ); ?></small>
										<?php else : ?>
											<strong dir="ltr" data-quote-price><?php esc_html_e( 'غير متاح', 'alborsa' ); ?></strong>
											<small dir="ltr" data-quote-change>—</small>
											<span class="screen-reader-text" data-quote-status><?php esc_html_e( 'بانتظار المصدر', 'alborsa' ); ?></span>
										<?php endif; ?>
									</span>
									<span class="home-market-watchlist__identity">
										<small><?php echo esc_html( (string) $market_asset['title'] ); ?></small>
										<strong dir="auto"><?php echo esc_html( '' !== $market_asset['symbol'] ? (string) $market_asset['symbol'] : (string) $market_asset['title'] ); ?></strong>
									</span>
								<?php if ( $market_preview ) : ?>
									</button>
								<?php else : ?>
									</a>
								<?php endif; ?>
							</li>
						<?php endforeach; ?>
					</ul>
				<?php else : ?>
					<p class="home-market-watchlist__empty"><?php esc_html_e( 'لم تُنشر أصول سوقية بعد.', 'alborsa' ); ?></p>
				<?php endif; ?>
				<a class="home-market-board__all-markets" href="<?php echo esc_url( section_url( 'aswaq' ) ); ?>"><?php esc_html_e( 'كل أسعار الأسواق', 'alborsa' ); ?></a>
			</aside>
		</div>
	</div>
</section>
