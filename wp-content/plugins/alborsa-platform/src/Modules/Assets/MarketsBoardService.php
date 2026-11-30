<?php
/**
 * Read-only markets board service composing published assets, quotes, and linked news.
 *
 * @package AlborsaPlatform
 */

declare(strict_types=1);

namespace Alborsa\Platform\Modules\Assets;

use Alborsa\Platform\Modules\MarketData\QuoteReadService;
use Alborsa\Platform\Shared\Relationships\ContentAssetRelationshipService;
use Alborsa\Platform\Shared\Relationships\RelationshipRepository;

defined( 'ABSPATH' ) || exit;

final class MarketsBoardService {
	private const MARKET_DEFINITIONS = array(
		'tadawul'     => array(
			'label'    => 'تداول',
			'exchange' => 'تداول (السوق المالية السعودية)',
		),
		'uae'         => array(
			'label'    => 'دبي وأبوظبي',
			'exchange' => 'سوقا دبي وأبوظبي الماليان',
		),
		'forex'       => array(
			'label'    => 'فوركس',
			'exchange' => 'سوق العملات الأجنبية (OTC)',
		),
		'commodities' => array(
			'label'    => 'سلع',
			'exchange' => 'بورصات السلع العالمية',
		),
		'crypto'      => array(
			'label'    => 'كريبتو',
			'exchange' => 'أسواق الأصول الرقمية (24/7)',
		),
	);

	private const CURRENCY_LABELS = array(
		'SAR' => 'ريال سعودي',
		'AED' => 'درهم إماراتي',
		'USD' => 'دولار أمريكي',
		'EUR' => 'يورو',
		'GBP' => 'جنيه إسترليني',
		'JPY' => 'ين ياباني',
		'KWD' => 'دينار كويتي',
	);

	public function __construct(
		private QuoteReadService $quotes,
		private ContentAssetRelationshipService $relationships
	) {
	}

	public static function from_wordpress(): ?self {
		global $wpdb;

		if ( ! $wpdb instanceof \wpdb ) {
			return null;
		}

		$quotes = QuoteReadService::from_wordpress();
		if ( is_wp_error( $quotes ) ) {
			return null;
		}

		return new self(
			$quotes,
			new ContentAssetRelationshipService( new RelationshipRepository( $wpdb ) )
		);
	}

	/**
	 * Builds the full markets board payload from published WordPress assets.
	 *
	 * Returns null when no published alb_asset posts exist yet.
	 *
	 * @return array{
	 *   status_text: string,
	 *   last_updated: string,
	 *   auto_update: string,
	 *   markets: array<string, array<string, mixed>>
	 * }|null
	 */
	public function board(): ?array {
		$asset_posts = get_posts(
			array(
				'post_type'      => AssetsModule::POST_TYPE,
				'post_status'    => 'publish',
				'posts_per_page' => 100,
				'orderby'        => 'menu_order ID',
				'order'          => 'ASC',
				'no_found_rows'  => true,
			)
		);

		if ( ! is_array( $asset_posts ) || array() === $asset_posts ) {
			return null;
		}

		$markets       = array();
		$latest_update = '';

		foreach ( self::MARKET_DEFINITIONS as $key => $meta ) {
			$markets[ $key ] = array(
				'label'    => $meta['label'],
				'exchange' => $meta['exchange'],
				'sectors'  => array(),
				'assets'   => array(),
			);
		}

		foreach ( $asset_posts as $asset ) {
			if ( ! $asset instanceof \WP_Post ) {
				continue;
			}

			$market_key = $this->resolve_market_group( $asset );
			if ( ! isset( $markets[ $market_key ] ) ) {
				continue;
			}

			$quote_data = $this->read_quote( $asset->ID );
			if ( '' !== $quote_data['received_time'] && $quote_data['received_time'] > $latest_update ) {
				$latest_update = $quote_data['received_time'];
			}

			$entry                              = $this->format_asset_entry( $asset, $market_key, $quote_data );
			$markets[ $market_key ]['assets'][] = $entry;

			if ( '' !== $entry['sector'] && ! in_array( $entry['sector'], $markets[ $market_key ]['sectors'], true ) ) {
				$markets[ $market_key ]['sectors'][] = $entry['sector'];
			}
		}

		$total_assets = 0;
		foreach ( $markets as $group ) {
			$total_assets += count( $group['assets'] );
		}

		if ( 0 === $total_assets ) {
			return null;
		}

		return array(
			'status_text'  => __( 'الأسعار متأخرة 15 دقيقة', 'alborsa-platform' ),
			'last_updated' => '' !== $latest_update ? $latest_update : gmdate( 'H:i:s' ),
			'auto_update'  => __( 'محاكاة مزود البيانات · يتحدث من قاعدة البيانات', 'alborsa-platform' ),
			'markets'      => $markets,
		);
	}

	private function resolve_market_group( \WP_Post $asset ): string {
		$stored = sanitize_key( (string) get_post_meta( $asset->ID, AssetMeta::MARKET_GROUP, true ) );
		if ( in_array( $stored, AssetMeta::MARKET_GROUPS, true ) ) {
			return $stored;
		}

		$exchanges = $this->term_slugs( $asset->ID, AssetsModule::EXCHANGE_TAXONOMY );
		if ( in_array( 'tadawul', $exchanges, true ) ) {
			return 'tadawul';
		}
		if ( in_array( 'dfm', $exchanges, true ) || in_array( 'adx', $exchanges, true ) || in_array( 'uae', $exchanges, true ) ) {
			return 'uae';
		}

		$types = $this->term_slugs( $asset->ID, AssetsModule::TYPE_TAXONOMY );
		if ( in_array( 'forex', $types, true ) ) {
			return 'forex';
		}
		if ( in_array( 'commodity', $types, true ) || in_array( 'commodities', $types, true ) ) {
			return 'commodities';
		}
		if ( in_array( 'crypto', $types, true ) ) {
			return 'crypto';
		}

		return 'tadawul';
	}

	/**
	 * @return array<string, mixed>
	 */
	private function read_quote( int $asset_id ): array {
		$result = $this->quotes->find_for_asset( $asset_id );
		if ( is_wp_error( $result ) ) {
			return array(
				'price'           => null,
				'previous_close'  => null,
				'high'            => null,
				'low'             => null,
				'volume'          => null,
				'absolute_change' => null,
				'percent_change'  => null,
				'currency'        => null,
				'received_time'   => '',
			);
		}

		$data        = $result->data();
		$received_at = is_string( $data['received_at'] ?? null ) ? $data['received_at'] : '';
		$time_label  = '';
		if ( '' !== $received_at ) {
			try {
				$dt         = new \DateTimeImmutable( $received_at );
				$time_label = $dt->format( 'H:i:s' );
			} catch ( \Exception ) {
				$time_label = '';
			}
		}

		return array(
			'price'           => is_numeric( $data['price'] ?? null ) ? (float) $data['price'] : null,
			'previous_close'  => is_numeric( $data['previous_close'] ?? null ) ? (float) $data['previous_close'] : null,
			'high'            => is_numeric( $data['high'] ?? null ) ? (float) $data['high'] : null,
			'low'             => is_numeric( $data['low'] ?? null ) ? (float) $data['low'] : null,
			'volume'          => is_numeric( $data['volume'] ?? null ) ? (float) $data['volume'] : null,
			'absolute_change' => is_numeric( $data['absolute_change'] ?? null ) ? (float) $data['absolute_change'] : null,
			'percent_change'  => is_numeric( $data['percent_change'] ?? null ) ? (float) $data['percent_change'] : null,
			'currency'        => is_string( $data['currency'] ?? null ) ? $data['currency'] : null,
			'received_time'   => $time_label,
		);
	}

	/**
	 * @param array<string, mixed> $quote Normalized quote values from QuoteReadService.
	 * @return array<string, mixed>
	 */
	private function format_asset_entry( \WP_Post $asset, string $market_key, array $quote ): array {
		$symbol       = (string) get_post_meta( $asset->ID, AssetMeta::CANONICAL_SYMBOL, true );
		$quote_cur    = (string) get_post_meta( $asset->ID, AssetMeta::QUOTE_CURRENCY, true );
		$base_cur     = (string) get_post_meta( $asset->ID, AssetMeta::BASE_CURRENCY, true );
		$currency_iso = '' !== $quote_cur ? $quote_cur : ( is_string( $quote['currency'] ) ? $quote['currency'] : $base_cur );
		$currency_ar  = self::CURRENCY_LABELS[ $currency_iso ] ?? ( '' !== $currency_iso ? $currency_iso : 'ريال سعودي' );

		$sector_name = $this->first_term_name( $asset->ID, AssetsModule::SECTOR_TAXONOMY );
		$unit        = (string) get_post_meta( $asset->ID, AssetMeta::UNIT, true );
		if ( '' === $unit ) {
			$unit = $currency_ar;
		}

		$price      = is_float( $quote['price'] ) ? $quote['price'] : 0.0;
		$prev_close = is_float( $quote['previous_close'] ) ? $quote['previous_close'] : $price;
		$high       = is_float( $quote['high'] ) ? $quote['high'] : $price;
		$low        = is_float( $quote['low'] ) ? $quote['low'] : $price;
		$change     = is_float( $quote['absolute_change'] ) ? $quote['absolute_change'] : ( $price - $prev_close );
		$pct        = is_float( $quote['percent_change'] ) ? $quote['percent_change'] : ( 0.0 !== $prev_close ? ( $change / $prev_close ) * 100.0 : 0.0 );
		$vol_num    = is_float( $quote['volume'] ) ? $quote['volume'] : 0.0;

		$decimals    = $this->price_decimals( $market_key, $price );
		$volume_text = (string) get_post_meta( $asset->ID, AssetMeta::VOLUME_LABEL, true );
		if ( '' === $volume_text ) {
			$volume_text = $this->format_volume( $vol_num );
		}

		$stat4_label = (string) get_post_meta( $asset->ID, AssetMeta::STAT4_LABEL, true );
		$stat4_value = (string) get_post_meta( $asset->ID, AssetMeta::STAT4_VALUE, true );
		if ( '' === $stat4_label ) {
			$stat4_label = __( 'الكمية', 'alborsa-platform' );
		}
		if ( '' === $stat4_value ) {
			$stat4_value = $volume_text;
		}

		$meta3_label = (string) get_post_meta( $asset->ID, AssetMeta::META3_LABEL, true );
		$meta3_value = (string) get_post_meta( $asset->ID, AssetMeta::META3_VALUE, true );
		if ( '' === $meta3_label ) {
			$meta3_label = __( 'القطاع', 'alborsa-platform' );
		}
		if ( '' === $meta3_value ) {
			$meta3_value = '' !== $sector_name ? $sector_name : '—';
		}

		$meta4_label = (string) get_post_meta( $asset->ID, AssetMeta::META4_LABEL, true );
		if ( '' === $meta4_label ) {
			$meta4_label = __( 'العملة', 'alborsa-platform' );
		}

		$raw_excerpt = (string) get_the_excerpt( $asset );
		$description = trim( (string) wp_strip_all_tags( '' !== $raw_excerpt ? $raw_excerpt : $asset->post_content ) );
		$spark       = $this->parse_spark_series( (string) get_post_meta( $asset->ID, AssetMeta::SPARK_SERIES, true ), $prev_close, $price );
		$permalink   = get_permalink( $asset );

		return array(
			'id'             => $asset->ID,
			'url'            => is_string( $permalink ) ? $permalink : '',
			'name'           => wp_strip_all_tags( (string) get_the_title( $asset ) ),
			'symbol'         => '' !== $symbol ? $symbol : strtoupper( $asset->post_name ),
			'sector'         => $sector_name,
			'unit'           => $unit,
			'price'          => $price,
			'price_fmt'      => null !== $quote['price'] ? number_format( $price, $decimals, '.', ',' ) : '—',
			'change'         => $change,
			'change_fmt'     => null !== $quote['price'] ? $this->signed_number( $change, $decimals ) : '—',
			'pct'            => $pct,
			'pct_fmt'        => null !== $quote['price'] ? $this->signed_number( $pct, 2 ) . '%' : '—',
			'volume_fmt'     => $volume_text,
			'volume_num'     => $vol_num,
			'prev_close'     => null !== $quote['previous_close'] ? number_format( $prev_close, $decimals, '.', ',' ) : '—',
			'prev_close_num' => $prev_close,
			'high'           => null !== $quote['high'] ? number_format( $high, $decimals, '.', ',' ) : '—',
			'low'            => null !== $quote['low'] ? number_format( $low, $decimals, '.', ',' ) : '—',
			'stat4_label'    => $stat4_label,
			'stat4_value'    => $stat4_value,
			'meta3_label'    => $meta3_label,
			'meta3_value'    => $meta3_value,
			'meta4_label'    => $meta4_label,
			'currency'       => $currency_ar,
			'description'    => $description,
			'spark'          => $spark,
			'related_news'   => $this->related_news_for_asset( $asset ),
		);
	}

	/**
	 * @return list<array{time: string, title: string, url: string}>
	 */
	private function related_news_for_asset( \WP_Post $asset ): array {
		$rows = $this->relationships->for_asset( $asset );
		if ( ! is_array( $rows ) || array() === $rows ) {
			return array();
		}

		$content_ids = array();
		foreach ( $rows as $row ) {
			$from_id = (int) ( $row['from_object_id'] ?? 0 );
			if ( $from_id > 0 ) {
				$content_ids[] = $from_id;
			}
		}
		$content_ids = array_values( array_unique( $content_ids ) );
		if ( array() === $content_ids ) {
			return array();
		}

		$posts = get_posts(
			array(
				'post_type'              => ContentAssetRelationshipService::CONTENT_TYPES,
				'post_status'            => 'publish',
				'post__in'               => $content_ids,
				'posts_per_page'         => 5,
				'orderby'                => 'date',
				'order'                  => 'DESC',
				'no_found_rows'          => true,
				'ignore_sticky_posts'    => true,
				'update_post_meta_cache' => false,
				'update_post_term_cache' => false,
			)
		);

		$items = array();
		foreach ( $posts as $content_post ) {
			if ( ! $content_post instanceof \WP_Post ) {
				continue;
			}
			$link    = get_permalink( $content_post );
			$items[] = array(
				'time'  => human_time_diff( (int) get_post_time( 'U', true, $content_post ), time() ),
				'title' => wp_strip_all_tags( (string) get_the_title( $content_post ) ),
				'url'   => is_string( $link ) ? $link : '',
			);
		}

		return $items;
	}

	/**
	 * @return list<float>
	 */
	private function parse_spark_series( string $raw, float $prev_close, float $price ): array {
		if ( '' !== trim( $raw ) ) {
			$parts  = preg_split( '/[\s,،]+/u', trim( $raw ) );
			$series = array();
			if ( is_array( $parts ) ) {
				foreach ( $parts as $part ) {
					if ( is_numeric( $part ) ) {
						$series[] = (float) $part;
					}
				}
			}
			if ( count( $series ) >= 2 ) {
				return $series;
			}
		}

		return array( $prev_close, ( $prev_close + $price ) / 2.0, $price );
	}

	private function price_decimals( string $market_key, float $price ): int {
		if ( 'forex' === $market_key ) {
			return $price >= 50.0 ? 2 : 4;
		}
		if ( 'crypto' === $market_key && $price >= 1000.0 ) {
			return 0;
		}

		return 2;
	}

	private function signed_number( float $value, int $decimals ): string {
		$prefix = $value > 0.0 ? '+' : '';

		return $prefix . number_format( $value, $decimals, '.', ',' );
	}

	private function format_volume( float $volume ): string {
		if ( $volume <= 0.0 ) {
			return '—';
		}
		if ( $volume >= 1000000000.0 ) {
			return number_format( $volume / 1000000000.0, 1, '.', '' ) . ' مليار';
		}
		if ( $volume >= 1000000.0 ) {
			return number_format( $volume / 1000000.0, 1, '.', '' ) . ' مليون';
		}
		if ( $volume >= 1000.0 ) {
			return number_format( $volume / 1000.0, 0, '.', '' ) . ' ألف';
		}

		return number_format( $volume, 0, '.', ',' );
	}

	/**
	 * @return list<string>
	 */
	private function term_slugs( int $post_id, string $taxonomy ): array {
		$terms = get_the_terms( $post_id, $taxonomy );
		if ( ! is_array( $terms ) ) {
			return array();
		}

		return array_values(
			array_map(
				static fn( \WP_Term $term ): string => $term->slug,
				$terms
			)
		);
	}

	private function first_term_name( int $post_id, string $taxonomy ): string {
		$terms = get_the_terms( $post_id, $taxonomy );
		if ( ! is_array( $terms ) || array() === $terms ) {
			return '';
		}

		return $terms[0] instanceof \WP_Term ? $terms[0]->name : '';
	}
}
