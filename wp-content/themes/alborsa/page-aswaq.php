<?php
/**
 * Markets prices page matching Figma frame 87:2631 (05-markets-light).
 *
 * @package Alborsa
 */

declare(strict_types=1);

use Alborsa\Platform\Modules\Assets\MarketsBoardService;
use function Alborsa\Theme\TemplateTags\section_url;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$markets_fixture = require ALBORSA_THEME_PATH . '/inc/fixtures/markets-page-preview.php';
$live_board      = class_exists( MarketsBoardService::class ) ? MarketsBoardService::from_wordpress()?->board() : null;
$board_data      = is_array( $live_board ) ? $live_board : $markets_fixture;
$markets_map     = is_array( $board_data['markets'] ?? null ) ? $board_data['markets'] : array();
$active_key      = 'tadawul';
if ( ! isset( $markets_map[ $active_key ] ) || empty( $markets_map[ $active_key ]['assets'] ) ) {
	foreach ( $markets_map as $candidate_key => $candidate_market ) {
		if ( ! empty( $candidate_market['assets'] ) ) {
			$active_key = (string) $candidate_key;
			break;
		}
	}
}
$active_market = $markets_map[ $active_key ] ?? reset( $markets_map );
$active_assets = is_array( $active_market['assets'] ?? null ) ? $active_market['assets'] : array();
$first_asset   = $active_assets[0] ?? array();
$second_asset  = $active_assets[1] ?? array();
$news_url      = section_url( 'news' );

// Build inline sparkline polyline points for initial server-rendered rows.
$alb_spark_points = static function ( array $series ): string {
	$count = count( $series );
	if ( $count < 2 ) {
		return '2,12 78,12';
	}
	$min   = min( $series );
	$max   = max( $series );
	$range = max( 0.0001, (float) $max - (float) $min );
	$pts   = array();
	foreach ( $series as $idx => $val ) {
		$x     = round( 2 + ( ( 76 / ( $count - 1 ) ) * $idx ), 1 );
		$y     = round( 21 - ( ( ( (float) $val - (float) $min ) / $range ) * 18 ), 1 );
		$pts[] = $x . ',' . $y;
	}

	return implode( ' ', $pts );
};

// Related news: prefer real published posts/analyses, fall back to Figma preview items.
$related_news_query = new WP_Query(
	array(
		'post_type'              => post_type_exists( 'alb_analysis' ) ? array( 'post', 'alb_analysis' ) : array( 'post' ),
		'post_status'            => 'publish',
		'posts_per_page'         => 3,
		'orderby'                => 'date',
		'order'                  => 'DESC',
		'no_found_rows'          => true,
		'ignore_sticky_posts'    => true,
		'update_post_meta_cache' => false,
		'update_post_term_cache' => false,
	)
);
$related_news_items = array();
foreach ( $related_news_query->posts as $news_post ) {
	if ( ! $news_post instanceof WP_Post ) {
		continue;
	}
	$rel_link             = get_permalink( $news_post );
	$related_news_items[] = array(
		'time'  => human_time_diff( (int) get_post_time( 'U', true, $news_post ), time() ),
		'title' => get_the_title( $news_post ),
		'url'   => is_string( $rel_link ) ? $rel_link : $news_url,
	);
}
if ( count( $related_news_items ) < 3 && is_array( $markets_fixture['fallback_news'] ?? null ) ) {
	foreach ( $markets_fixture['fallback_news'] as $fb_item ) {
		if ( count( $related_news_items ) >= 3 ) {
			break;
		}
		$related_news_items[] = array(
			'time'  => (string) ( $fb_item['time'] ?? '' ),
			'title' => (string) ( $fb_item['title'] ?? '' ),
			'url'   => $news_url,
		);
	}
}

get_header();
?>
<div class="alb-mkt-page" data-alb-markets-root>
	<div class="site-container alb-mkt-top">
		<nav class="alb-mkt-breadcrumbs" aria-label="<?php esc_attr_e( 'مسار التصفح', 'alborsa' ); ?>">
			<a href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'الرئيسية', 'alborsa' ); ?></a>
			<span aria-hidden="true">‹</span>
			<span><?php esc_html_e( 'أسعار الأسواق', 'alborsa' ); ?></span>
		</nav>

		<header class="alb-mkt-header">
			<h1 class="alb-mkt-header__title"><?php esc_html_e( 'أسعار الأسواق', 'alborsa' ); ?></h1>
			<p class="alb-mkt-header__subtitle"><?php esc_html_e( 'تداول ودبي وأبوظبي والفوركس والسلع والكريبتو. اختر أصلاً لترى سعره ورسمه والنبذة عنه.', 'alborsa' ); ?></p>
		</header>

		<div class="alb-mkt-status-bar" role="status">
			<div class="alb-mkt-status-bar__lead">
				<span class="alb-mkt-status-dot" aria-hidden="true"></span>
				<strong><?php echo esc_html( (string) ( $board_data['status_text'] ?? '' ) ); ?></strong>
			</div>
			<div class="alb-mkt-status-bar__meta">
				<span>
					<?php esc_html_e( 'آخر تحديث', 'alborsa' ); ?>
					<time dir="ltr" data-alb-mkt-time><?php echo esc_html( (string) ( $board_data['last_updated'] ?? '' ) ); ?></time>
				</span>
				<span class="alb-mkt-status-bar__sep" aria-hidden="true">·</span>
				<span><?php echo esc_html( (string) ( $board_data['auto_update'] ?? '' ) ); ?></span>
			</div>
		</div>

		<div class="alb-mkt-tabs" role="tablist" aria-label="<?php esc_attr_e( 'الأسواق', 'alborsa' ); ?>">
			<?php foreach ( $markets_map as $mkt_key => $mkt_data ) : ?>
				<?php
				$is_active = $mkt_key === $active_key;
				$mkt_count = is_array( $mkt_data['assets'] ?? null ) ? count( $mkt_data['assets'] ) : 0;
				?>
				<button
					type="button"
					role="tab"
					class="alb-mkt-tab<?php echo $is_active ? ' is-active' : ''; ?>"
					aria-selected="<?php echo $is_active ? 'true' : 'false'; ?>"
					data-alb-mkt-tab="<?php echo esc_attr( (string) $mkt_key ); ?>"
				>
					<span><?php echo esc_html( (string) ( $mkt_data['label'] ?? '' ) ); ?></span>
					<small><?php echo esc_html( (string) $mkt_count ); ?></small>
				</button>
			<?php endforeach; ?>
		</div>

		<div class="alb-mkt-controls">
			<label class="alb-mkt-search">
				<span class="screen-reader-text"><?php esc_html_e( 'ابحث برمز أو اسم', 'alborsa' ); ?></span>
				<svg viewBox="0 0 20 20" width="18" height="18" fill="none" aria-hidden="true"><circle cx="9" cy="9" r="5.75" stroke="currentColor" stroke-width="1.6"/><path d="M13.5 13.5L17 17" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/></svg>
				<input
					type="search"
					class="alb-mkt-search__input"
					placeholder="<?php esc_attr_e( 'ابحث برمز أو اسم', 'alborsa' ); ?>"
					data-alb-mkt-search
				>
			</label>

			<label class="alb-mkt-sort">
				<span class="alb-mkt-sort__label"><?php esc_html_e( 'الترتيب', 'alborsa' ); ?></span>
				<select class="alb-mkt-sort__select" data-alb-mkt-sort aria-label="<?php esc_attr_e( 'ترتيب الأصول', 'alborsa' ); ?>">
					<option value="volume"><?php esc_html_e( 'الأكثر تداولاً', 'alborsa' ); ?></option>
					<option value="gainers"><?php esc_html_e( 'الأكثر ارتفاعاً', 'alborsa' ); ?></option>
					<option value="losers"><?php esc_html_e( 'الأكثر انخفاضاً', 'alborsa' ); ?></option>
					<option value="price"><?php esc_html_e( 'الأعلى سعراً', 'alborsa' ); ?></option>
				</select>
			</label>
		</div>

		<div class="alb-mkt-sectors" data-alb-mkt-sectors aria-label="<?php esc_attr_e( 'تصفية حسب القطاع', 'alborsa' ); ?>">
			<button type="button" class="alb-mkt-sector is-active" data-alb-sector=""><?php esc_html_e( 'الكل', 'alborsa' ); ?></button>
			<?php foreach ( (array) ( $active_market['sectors'] ?? array() ) as $sector_name ) : ?>
				<button type="button" class="alb-mkt-sector" data-alb-sector="<?php echo esc_attr( (string) $sector_name ); ?>"><?php echo esc_html( (string) $sector_name ); ?></button>
			<?php endforeach; ?>
		</div>

		<p class="alb-mkt-count" data-alb-mkt-count aria-live="polite">
			<?php
			echo esc_html(
				sprintf(
					/* translators: %d: number of matching market assets. */
					__( '%d أصلاً', 'alborsa' ),
					count( $active_assets )
				)
			);
			?>
		</p>

		<div class="alb-mkt-workspace">
			<div class="alb-mkt-table-col">
				<div class="alb-mkt-table-card">
					<table class="alb-mkt-table" aria-label="<?php esc_attr_e( 'جدول أسعار الأصول', 'alborsa' ); ?>">
						<thead>
							<tr>
								<th scope="col"><?php esc_html_e( 'الأصل', 'alborsa' ); ?></th>
								<th scope="col"><?php esc_html_e( 'اتجاه اليوم', 'alborsa' ); ?></th>
								<th scope="col"><?php esc_html_e( 'السعر', 'alborsa' ); ?></th>
								<th scope="col"><?php esc_html_e( 'التغيير', 'alborsa' ); ?></th>
								<th scope="col"><?php esc_html_e( 'النسبة', 'alborsa' ); ?></th>
								<th scope="col"><?php esc_html_e( 'الكمية', 'alborsa' ); ?></th>
							</tr>
						</thead>
						<tbody data-alb-mkt-tbody>
							<?php foreach ( $active_assets as $row_idx => $asset ) : ?>
								<?php
								$is_down     = (float) ( $asset['change'] ?? 0 ) < 0;
								$trend_class = $is_down ? 'is-down' : 'is-up';
								$arrow_glyph = $is_down ? '▼' : '▲';
								?>
								<tr
									class="alb-mkt-row<?php echo 0 === $row_idx ? ' is-selected' : ''; ?>"
									tabindex="0"
									aria-selected="<?php echo 0 === $row_idx ? 'true' : 'false'; ?>"
									data-alb-asset-symbol="<?php echo esc_attr( (string) ( $asset['symbol'] ?? '' ) ); ?>"
								>
									<th scope="row" class="alb-mkt-cell-asset">
										<strong><?php echo esc_html( (string) ( $asset['name'] ?? '' ) ); ?></strong>
										<small dir="ltr"><?php echo esc_html( (string) ( $asset['symbol'] ?? '' ) ); ?></small>
									</th>
									<td class="alb-mkt-cell-spark">
										<svg viewBox="0 0 80 24" width="80" height="24" fill="none" class="alb-mkt-spark <?php echo esc_attr( $trend_class ); ?>" aria-hidden="true">
											<polyline points="<?php echo esc_attr( $alb_spark_points( (array) ( $asset['spark'] ?? array() ) ) ); ?>" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" />
										</svg>
									</td>
									<td class="alb-mkt-cell-price" dir="ltr"><?php echo esc_html( (string) ( $asset['price_fmt'] ?? '' ) ); ?></td>
									<td class="alb-mkt-cell-change <?php echo esc_attr( $trend_class ); ?>" dir="ltr">
										<span><?php echo esc_html( (string) ( $asset['change_fmt'] ?? '' ) ); ?></span>
										<span aria-hidden="true"><?php echo esc_html( $arrow_glyph ); ?></span>
									</td>
									<td class="alb-mkt-cell-pct <?php echo esc_attr( $trend_class ); ?>" dir="ltr">
										<span><?php echo esc_html( (string) ( $asset['pct_fmt'] ?? '' ) ); ?></span>
										<span aria-hidden="true"><?php echo esc_html( $arrow_glyph ); ?></span>
									</td>
									<td class="alb-mkt-cell-vol"><?php echo esc_html( (string) ( $asset['volume_fmt'] ?? '—' ) ); ?></td>
								</tr>
							<?php endforeach; ?>
						</tbody>
					</table>
				</div>
				<p class="alb-mkt-table-note"><?php esc_html_e( 'الأسعار للعرض وقد تتأخر عن السوق وليست توصية بالشراء أو البيع.', 'alborsa' ); ?></p>
			</div>

			<aside class="alb-mkt-detail-card" aria-label="<?php esc_attr_e( 'بطاقة تفاصيل الأصل المختار', 'alborsa' ); ?>" data-alb-mkt-card>
				<nav class="alb-mkt-card-nav" aria-label="<?php esc_attr_e( 'التنقل بين الأصول', 'alborsa' ); ?>">
					<button type="button" class="alb-mkt-card-nav__btn" data-alb-mkt-prev disabled>
						<span class="alb-mkt-card-nav__arrow" aria-hidden="true">›</span>
						<span class="alb-mkt-card-nav__text">
							<small><?php esc_html_e( 'السابق', 'alborsa' ); ?></small>
							<strong data-alb-mkt-prev-label>—</strong>
						</span>
					</button>

					<span class="alb-mkt-card-nav__pos" dir="ltr" data-alb-mkt-pos>
						<?php echo esc_html( '1 / ' . count( $active_assets ) ); ?>
					</span>

					<button type="button" class="alb-mkt-card-nav__btn alb-mkt-card-nav__btn--next" data-alb-mkt-next>
						<span class="alb-mkt-card-nav__text">
							<small><?php esc_html_e( 'التالي', 'alborsa' ); ?></small>
							<strong data-alb-mkt-next-label><?php echo esc_html( (string) ( $second_asset['name'] ?? '—' ) ); ?></strong>
						</span>
						<span class="alb-mkt-card-nav__arrow" aria-hidden="true">‹</span>
					</button>
				</nav>

				<div class="alb-mkt-card-head">
					<h2 data-alb-card-name><?php echo esc_html( (string) ( $first_asset['name'] ?? '' ) ); ?></h2>
					<div class="alb-mkt-card-badges">
						<span class="alb-mkt-badge" dir="ltr" data-alb-card-symbol><?php echo esc_html( (string) ( $first_asset['symbol'] ?? '' ) ); ?></span>
						<span class="alb-mkt-badge" data-alb-card-market><?php echo esc_html( (string) ( $active_market['label'] ?? '' ) ); ?></span>
					</div>
				</div>

				<p class="alb-mkt-card-unit" data-alb-card-unit><?php echo esc_html( (string) ( $first_asset['unit'] ?? '' ) ); ?></p>

				<p class="alb-mkt-card-price" dir="ltr" data-alb-card-price><?php echo esc_html( (string) ( $first_asset['price_fmt'] ?? '' ) ); ?></p>

				<p class="alb-mkt-card-delta is-up" data-alb-card-delta>
					<strong dir="ltr" data-alb-card-change><?php echo esc_html( (string) ( $first_asset['change_fmt'] ?? '' ) . ' ▲' ); ?></strong>
					<strong dir="ltr" data-alb-card-pct><?php echo esc_html( (string) ( $first_asset['pct_fmt'] ?? '' ) . ' ▲' ); ?></strong>
					<span data-alb-card-baseline-copy><?php esc_html_e( 'عن إغلاق أمس', 'alborsa' ); ?></span>
				</p>

				<div class="alb-mkt-card-period-bar">
					<div class="alb-mkt-periods" role="tablist" aria-label="<?php esc_attr_e( 'الفترة الزمنية', 'alborsa' ); ?>">
						<button type="button" role="tab" class="alb-mkt-period is-active" aria-selected="true" data-alb-period="day"><?php esc_html_e( 'يوم', 'alborsa' ); ?></button>
						<button type="button" role="tab" class="alb-mkt-period" aria-selected="false" data-alb-period="week"><?php esc_html_e( 'أسبوع', 'alborsa' ); ?></button>
						<button type="button" role="tab" class="alb-mkt-period" aria-selected="false" data-alb-period="month"><?php esc_html_e( 'شهر', 'alborsa' ); ?></button>
						<button type="button" role="tab" class="alb-mkt-period" aria-selected="false" data-alb-period="year"><?php esc_html_e( 'سنة', 'alborsa' ); ?></button>
					</div>
					<span class="alb-mkt-baseline-legend">
						<span class="alb-mkt-baseline-dash" aria-hidden="true"></span>
						<span data-alb-card-baseline-legend><?php esc_html_e( 'إغلاق أمس', 'alborsa' ); ?></span>
					</span>
				</div>

				<div class="alb-mkt-chart" data-alb-mkt-chart aria-label="<?php esc_attr_e( 'رسم بياني لحركة السعر', 'alborsa' ); ?>"></div>

				<dl class="alb-mkt-card-stats">
					<div>
						<dt><?php esc_html_e( 'الإغلاق السابق', 'alborsa' ); ?></dt>
						<dd dir="ltr" data-alb-stat-prev><?php echo esc_html( (string) ( $first_asset['prev_close'] ?? '—' ) ); ?></dd>
					</div>
					<div>
						<dt><?php esc_html_e( 'الأعلى اليوم', 'alborsa' ); ?></dt>
						<dd dir="ltr" data-alb-stat-high><?php echo esc_html( (string) ( $first_asset['high'] ?? '—' ) ); ?></dd>
					</div>
					<div>
						<dt><?php esc_html_e( 'الأدنى اليوم', 'alborsa' ); ?></dt>
						<dd dir="ltr" data-alb-stat-low><?php echo esc_html( (string) ( $first_asset['low'] ?? '—' ) ); ?></dd>
					</div>
					<div>
						<dt data-alb-stat4-label><?php echo esc_html( (string) ( $first_asset['stat4_label'] ?? __( 'الكمية', 'alborsa' ) ) ); ?></dt>
						<dd data-alb-stat4-value><?php echo esc_html( (string) ( $first_asset['stat4_value'] ?? '—' ) ); ?></dd>
					</div>
				</dl>

				<div class="alb-mkt-card-actions">
					<button type="button" class="alb-mkt-watch-btn" data-alb-watch-btn aria-pressed="false">
						<?php esc_html_e( '+ أضف للمراقبة', 'alborsa' ); ?>
					</button>
					<a class="alb-mkt-more-link" href="#asset-about">
						<?php esc_html_e( 'أخبار ومعلومات', 'alborsa' ); ?>
					</a>
				</div>
			</aside>
		</div>
	</div>

	<section id="asset-about" class="alb-mkt-about" aria-labelledby="alb-mkt-about-title">
		<div class="site-container alb-mkt-about__inner">
			<h2 id="alb-mkt-about-title" class="alb-mkt-about__title" data-alb-about-title>
				<?php
				echo esc_html(
					sprintf(
						/* translators: %s: asset name. */
						__( 'نبذة عن %s', 'alborsa' ),
						(string) ( $first_asset['name'] ?? '' )
					)
				);
				?>
			</h2>
			<div class="alb-mkt-ruler" aria-hidden="true"></div>

			<div class="alb-mkt-about__grid">
				<div class="alb-mkt-about__info">
					<p class="alb-mkt-about__desc" data-alb-about-desc><?php echo esc_html( (string) ( $first_asset['description'] ?? '' ) ); ?></p>

					<dl class="alb-mkt-about__meta">
						<div>
							<dt><?php esc_html_e( 'الرمز', 'alborsa' ); ?></dt>
							<dd dir="ltr" data-alb-meta-symbol><?php echo esc_html( (string) ( $first_asset['symbol'] ?? '' ) ); ?></dd>
						</div>
						<div>
							<dt><?php esc_html_e( 'البورصة', 'alborsa' ); ?></dt>
							<dd data-alb-meta-exchange><?php echo esc_html( (string) ( $active_market['exchange'] ?? '' ) ); ?></dd>
						</div>
						<div>
							<dt data-alb-meta3-label><?php echo esc_html( (string) ( $first_asset['meta3_label'] ?? __( 'القطاع', 'alborsa' ) ) ); ?></dt>
							<dd data-alb-meta3-value><?php echo esc_html( (string) ( $first_asset['meta3_value'] ?? '—' ) ); ?></dd>
						</div>
						<div>
							<dt data-alb-meta4-label><?php echo esc_html( (string) ( $first_asset['meta4_label'] ?? __( 'العملة', 'alborsa' ) ) ); ?></dt>
							<dd data-alb-meta4-value><?php echo esc_html( (string) ( $first_asset['currency'] ?? '—' ) ); ?></dd>
						</div>
					</dl>
				</div>

				<aside class="alb-mkt-about__news" aria-labelledby="alb-mkt-news-heading">
					<h3 id="alb-mkt-news-heading" class="alb-mkt-about__news-title"><?php esc_html_e( 'أخبار ذات صلة', 'alborsa' ); ?></h3>
					<?php
					$initial_news = is_array( $first_asset['related_news'] ?? null ) && array() !== $first_asset['related_news']
						? $first_asset['related_news']
						: $related_news_items;
					?>
					<ul class="alb-mkt-news-list" data-alb-mkt-news-list>
						<?php foreach ( $initial_news as $news_item ) : ?>
							<li>
								<a href="<?php echo esc_url( (string) ( $news_item['url'] ?? $news_url ) ); ?>">
									<small><?php echo esc_html( (string) ( $news_item['time'] ?? '' ) ); ?></small>
									<strong><?php echo esc_html( (string) ( $news_item['title'] ?? '' ) ); ?></strong>
								</a>
							</li>
						<?php endforeach; ?>
					</ul>
					<a class="alb-mkt-news-all" href="<?php echo esc_url( $news_url ); ?>" data-alb-about-news-link>
						<?php
						echo esc_html(
							sprintf(
								/* translators: %s: asset name. */
								__( 'كل أخبار %s', 'alborsa' ),
								(string) ( $first_asset['name'] ?? '' )
							)
						);
						?>
					</a>
				</aside>
			</div>
		</div>
	</section>

	<script type="application/json" id="alb-markets-data">
		<?php
		echo wp_json_encode(
			array(
				'markets'       => $markets_map,
				'fallback_news' => $related_news_items,
				'news_url'      => $news_url,
			)
		);
		?>
	</script>
</div>
<?php
get_footer();
