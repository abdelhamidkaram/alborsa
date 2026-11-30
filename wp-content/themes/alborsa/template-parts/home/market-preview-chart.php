<?php
/**
 * Intraday SVG chart for the synthetic market preview.
 *
 * Desktop aligns Y-axis prices on the inline-start (right in RTL) edge
 * alongside four crisp gridlines and an endpoint dot matching Figma.
 *
 * @package Alborsa
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$chart_prices = isset( $args['intraday'] ) && is_array( $args['intraday'] ) ? $args['intraday'] : array();
$last_index   = max( 1, count( $chart_prices ) - 1 );
$axis_prices  = array( 12460, 12410, 12360, 12310 );
$points       = array();
$last_x       = 712.0;
$last_y       = 19.6;

// 50 index points per 50 SVG units across four gridlines (y = 10, 60, 110, 160).
$chart_y = static fn ( float $price ): float => 10 + ( $axis_prices[0] - $price ) * 50 / 50;
foreach ( $chart_prices as $index => $chart_price ) {
	$px       = 4 + 708 * $index / $last_index;
	$py       = max( 6.0, min( 164.0, $chart_y( (float) $chart_price ) ) );
	$points[] = sprintf( '%.2F,%.2F', $px, $py );
	$last_x   = $px;
	$last_y   = $py;
}

$prev_close = isset( $args['previous_close'] ) ? (float) $args['previous_close'] : 12302.12;
$baseline_y = max( 10.0, min( 160.0, $chart_y( $prev_close ) ) );
?>
<figure class="home-market-chart home-market-chart--preview" aria-label="<?php esc_attr_e( 'رسم تجريبي لحركة المؤشر', 'alborsa' ); ?>" data-board-chart>
	<div class="home-market-chart__prices" aria-hidden="true" dir="ltr" data-chart-prices>
		<?php foreach ( $axis_prices as $axis_price ) : ?>
			<span><?php echo esc_html( number_format( $axis_price ) ); ?></span>
		<?php endforeach; ?>
	</div>
	<div class="home-market-chart__plot" aria-hidden="true" dir="ltr">
		<svg viewBox="0 0 720 170" preserveAspectRatio="none" focusable="false">
			<path d="M0 10H720M0 60H720M0 110H720M0 160H720" />
			<path class="home-market-chart__baseline" data-chart-baseline d="<?php echo esc_attr( sprintf( 'M0 %.2FH720', $baseline_y ) ); ?>" />
			<polyline class="home-market-chart__line" data-chart-line points="<?php echo esc_attr( implode( ' ', $points ) ); ?>" />
		</svg>
		<span
			class="home-market-chart__dot"
			data-chart-dot
			style="<?php echo esc_attr( sprintf( 'left: %.2F%%; top: %.2F%%;', ( $last_x / 720 ) * 100, ( $last_y / 170 ) * 100 ) ); ?>"
		></span>
	</div>
	<div class="home-market-chart__times" aria-hidden="true" dir="ltr" data-chart-times>
		<span>10:00</span><span>11:00</span><span>12:00</span><span>13:00</span><span>14:00</span><span>15:00</span>
	</div>
</figure>
