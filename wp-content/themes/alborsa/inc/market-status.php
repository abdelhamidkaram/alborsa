<?php
/**
 * Read models for the global market-status ribbon.
 *
 * @package Alborsa
 */

declare(strict_types=1);

namespace Alborsa\Theme\MarketStatus;

if ( ! \defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Use a separate fixture so a design review never seeds the quote store.
 */
function preview_enabled(): bool {
	if ( \defined( 'ALBORSA_MARKET_PREVIEW' ) ) {
		return true === ALBORSA_MARKET_PREVIEW;
	}

	return in_array( wp_get_environment_type(), array( 'local', 'development', 'staging' ), true );
}

/**
 * Return the rows for the shared ticker and homepage market board.
 *
 * @return list<array{id: int, title: string, symbol: string, url: string}|array{title: string, symbol: string, price: string, change: string}>
 */
function display_assets(): array {
	if ( ! preview_enabled() ) {
		return assets();
	}

	return require __DIR__ . '/fixtures/market-preview.php';
}

/**
 * Pair a signed sample percentage with the same directional cues used by REST quotes.
 *
 * @param string $change Signed percentage followed by its percent sign.
 * @return array{class: string, text: string}
 */
function preview_change( string $change ): array {
	$is_down = str_starts_with( $change, '-' );

	return array(
		'class' => $is_down ? 'quote-value--down' : 'quote-value--up',
		'text'  => $change . ( $is_down ? ' ▼' : ' ▲' ),
	);
}

/**
 * Return a bounded list of published assets without claiming quote availability.
 *
 * @return list<array{id: int, title: string, symbol: string, url: string}>
 */
function assets(): array {
	if ( ! post_type_exists( 'alb_asset' ) ) {
		return array();
	}

	$asset_query = new \WP_Query(
		array(
			'post_type'              => 'alb_asset',
			'post_status'            => 'publish',
			'posts_per_page'         => 6,
			'orderby'                => 'menu_order title',
			'order'                  => 'ASC',
			'no_found_rows'          => true,
			'ignore_sticky_posts'    => true,
			'suppress_filters'       => false,
			'update_post_term_cache' => false,
		)
	);

	$market_assets = array();

	foreach ( $asset_query->posts as $asset ) {
		$asset_url = get_permalink( $asset );

		if ( ! is_string( $asset_url ) ) {
			continue;
		}

		$market_assets[] = array(
			'id'     => $asset->ID,
			'title'  => get_the_title( $asset ),
			'symbol' => (string) get_post_meta( $asset->ID, 'alb_canonical_symbol', true ),
			'url'    => $asset_url,
		);
	}

	return $market_assets;
}
