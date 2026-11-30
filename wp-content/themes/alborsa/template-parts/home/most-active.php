<?php
/**
 * Homepage most-active stocks table for Tadawul.
 *
 * Preview mode renders five sample stocks with volume bars and a mobile
 * expand toggle. Outside preview mode, it lists published assets wired
 * to the public quote REST contract.
 *
 * @package Alborsa
 */

declare(strict_types=1);

use function Alborsa\Theme\HomeContent\section_header;
use function Alborsa\Theme\MarketStatus\preview_change;
use function Alborsa\Theme\TemplateTags\section_url;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$is_preview   = ! empty( $args['is_preview'] );
$most_active  = isset( $args['most_active'] ) && is_array( $args['most_active'] ) ? $args['most_active'] : array();
$live_assets  = isset( $args['assets'] ) && is_array( $args['assets'] ) ? array_slice( $args['assets'], 0, 5 ) : array();
$section_meta = $is_preview
	? __( 'حسب عدد الأسهم المتداولة، آخر تحديث الخميس 15:00 · بيانات تجريبية', 'alborsa' )
	: __( 'تُرتّب الأصول المنشورة هنا عند تفعيل مزوّد سوق معتمد.', 'alborsa' );
?>
<section class="home-section home-most-active" aria-labelledby="home-most-active-title">
	<div class="site-container">
		<?php
		section_header(
			'home-most-active-title',
			__( 'الأكثر تداولاً في تداول', 'alborsa' ),
			'',
			'',
			$section_meta
		);
		?>

		<?php if ( $is_preview && array() !== $most_active ) : ?>
			<div class="home-active-card" data-home-active-table>
				<table class="home-active-table">
					<caption class="screen-reader-text"><?php esc_html_e( 'الأكثر تداولاً في سوق تداول (بيانات تجريبية)', 'alborsa' ); ?></caption>
					<thead>
						<tr>
							<th scope="col"><?php esc_html_e( 'السهم', 'alborsa' ); ?></th>
							<th scope="col" class=""><?php esc_html_e( 'السعر', 'alborsa' ); ?></th>
							<th scope="col" class="home-active-table__num"><?php esc_html_e( 'التغير', 'alborsa' ); ?></th>
							<th scope="col" class="home-active-table__vol-col"><?php esc_html_e( 'الكمية', 'alborsa' ); ?></th>
						</tr>
					</thead>
					<tbody>
						<?php foreach ( $most_active as $index => $stock ) : ?>
							<?php
							$change_view  = preview_change( (string) ( $stock['change'] ?? '0%' ) );
							$volume_ratio = max( 8, min( 100, (int) ( $stock['volume_ratio'] ?? 20 ) ) );
							$row_class    = $index >= 3 ? 'home-active-table__row home-active-table__row--extra' : 'home-active-table__row';
							?>
							<tr class="<?php echo esc_attr( $row_class ); ?>">
								<td class="home-active-table__stock">
									<a href="<?php echo esc_url( section_url( 'aswaq' ) ); ?>">
										<strong><?php echo esc_html( (string) ( $stock['name'] ?? '' ) ); ?></strong>
										<span dir="ltr"><?php echo esc_html( (string) ( $stock['symbol'] ?? '' ) ); ?></span>
									</a>
									<div class="home-active-mobile-vol" aria-hidden="true">
										<span class="home-volume-bar"><span style="<?php echo esc_attr( sprintf( 'width:%d%%', $volume_ratio ) ); ?>"></span></span>
										<small><?php echo esc_html( (string) ( $stock['volume_label'] ?? '' ) ); ?></small>
									</div>
								</td>
								<td class="home-active-table__num home-active-table__price" dir="ltr">
									<?php echo esc_html( (string) ( $stock['price'] ?? '' ) ); ?>
								</td>
								<td class="home-active-table__num">
									<span class="home-active-table__change <?php echo esc_attr( $change_view['class'] ); ?>" dir="ltr">
										<?php echo esc_html( $change_view['text'] ); ?>
									</span>
								</td>
								<td class="home-active-table__vol-col">
									<div class="home-active-volume">
										<span class="home-volume-bar" aria-hidden="true"><span style="<?php echo esc_attr( sprintf( 'width:%d%%', $volume_ratio ) ); ?>"></span></span>
										<span><?php echo esc_html( (string) ( $stock['volume_label'] ?? '' ) ); ?></span>
									</div>
								</td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			</div>

			<?php if ( count( $most_active ) > 3 ) : ?>
				<button
					type="button"
					class="home-active-toggle"
					aria-expanded="false"
					data-home-active-toggle
					data-label-more="<?php echo esc_attr( sprintf( /* translators: %d: total number of stocks */ __( 'عرض الكل (%d أسهم)', 'alborsa' ), count( $most_active ) ) ); ?>"
					data-label-less="<?php esc_attr_e( 'عرض أقل', 'alborsa' ); ?>"
				>
					<span data-toggle-text>
						<?php
						printf(
							/* translators: %d: total number of stocks */
							esc_html__( 'عرض الكل (%d أسهم)', 'alborsa' ),
							count( $most_active )
						);
						?>
					</span>
					<svg width="16" height="16" viewBox="0 0 16 16" fill="none" aria-hidden="true">
						<path d="M4 6.25 8 10.25 12 6.25" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" />
					</svg>
				</button>
			<?php endif; ?>
		<?php elseif ( array() !== $live_assets ) : ?>
			<div class="home-active-card">
				<table class="home-active-table">
					<caption class="screen-reader-text"><?php esc_html_e( 'الأصول المنشورة في السوق', 'alborsa' ); ?></caption>
					<thead>
						<tr>
							<th scope="col"><?php esc_html_e( 'السهم', 'alborsa' ); ?></th>
							<th scope="col" class="home-active-table__num"><?php esc_html_e( 'السعر', 'alborsa' ); ?></th>
							<th scope="col" class="home-active-table__num"><?php esc_html_e( 'التغير', 'alborsa' ); ?></th>
							<th scope="col" class="home-active-table__vol-col"><?php esc_html_e( 'الكمية', 'alborsa' ); ?></th>
						</tr>
					</thead>
					<tbody>
						<?php foreach ( $live_assets as $live_asset ) : ?>
							<?php if ( isset( $live_asset['id'], $live_asset['url'] ) ) : ?>
								<tr class="home-active-table__row" data-alborsa-quote="<?php echo esc_attr( (string) $live_asset['id'] ); ?>" data-quote-hide-currency>
									<td class="home-active-table__stock">
										<a href="<?php echo esc_url( (string) $live_asset['url'] ); ?>">
											<strong><?php echo esc_html( (string) $live_asset['title'] ); ?></strong>
											<span dir="ltr"><?php echo esc_html( (string) $live_asset['symbol'] ); ?></span>
										</a>
									</td>
									<td class="home-active-table__num home-active-table__price" dir="ltr" data-quote-price><?php esc_html_e( 'غير متاح', 'alborsa' ); ?></td>
									<td class="home-active-table__num"><span class="home-active-table__change" dir="ltr" data-quote-change>—</span></td>
									<td class="home-active-table__vol-col" data-quote-volume>—</td>
								</tr>
							<?php endif; ?>
						<?php endforeach; ?>
					</tbody>
				</table>
			</div>
		<?php else : ?>
			<p class="home-empty-notice"><?php esc_html_e( 'لا توجد أصول سوقية منشورة بعد. ستظهر هنا عند استيراد الأصول وتفعيل مزود البيانات.', 'alborsa' ); ?></p>
		<?php endif; ?>
	</div>
</section>
