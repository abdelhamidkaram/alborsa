<?php
/**
 * Read-only Country Markets presenter composing quotes, brokers, news, and country switcher.
 *
 * @package AlborsaPlatform
 */

declare(strict_types=1);

namespace Alborsa\Platform\Modules\Countries;

use Alborsa\Platform\Modules\Brokers\BrokerMeta;
use Alborsa\Platform\Modules\Brokers\BrokersModule;
use Alborsa\Platform\Modules\MarketData\QuoteReadService;
use Alborsa\Platform\Shared\Relationships\ContentAssetRelationshipService;
use Alborsa\Platform\Shared\Relationships\RelationshipRepository;

defined( 'ABSPATH' ) || exit;

final class CountryPresenter {
	public function __construct(
		private ?QuoteReadService $quotes = null,
		private ?ContentAssetRelationshipService $relationships = null
	) {
	}

	public static function from_wordpress(): self {
		global $wpdb;

		$quotes = QuoteReadService::from_wordpress();
		$rels   = $wpdb instanceof \wpdb
			? new ContentAssetRelationshipService( new RelationshipRepository( $wpdb ) )
			: null;

		return new self(
			is_wp_error( $quotes ) ? null : $quotes,
			$rels
		);
	}

	/**
	 * Hydrates a single alb_country post for template rendering.
	 *
	 * @return array<string, mixed>
	 */
	public function present( \WP_Post $country ): array {
		$status        = $this->meta_string( $country->ID, CountryMeta::STATUS, CountryMeta::STATUS_COMING_SOON );
		$is_available  = CountryMeta::STATUS_AVAILABLE === $status;
		$market_group  = $this->meta_string( $country->ID, CountryMeta::MARKET_GROUP );
		$markets_base  = home_url( user_trailingslashit( 'aswaq' ) );
		$markets_url   = '' !== $market_group ? add_query_arg( 'market', $market_group, $markets_base ) : $markets_base;
		$primary_id    = (int) get_post_meta( $country->ID, CountryMeta::PRIMARY_ASSET_ID, true );
		$currency_id   = (int) get_post_meta( $country->ID, CountryMeta::CURRENCY_ASSET_ID, true );
		$highlights    = $this->lines_list( $this->meta_string( $country->ID, CountryMeta::HIGHLIGHTS ) );
		$primary_index = $this->hydrate_primary_index( $country->ID, $primary_id );
		$exchanges     = $this->hydrate_exchanges( $country->ID, $markets_url );
		$currency      = $this->hydrate_currency( $country->ID, $currency_id );

		return array(
			'id'                => $country->ID,
			'slug'              => $country->post_name,
			'name'              => wp_strip_all_tags( (string) get_the_title( $country ) ),
			'url'               => (string) get_permalink( $country ),
			'code'              => $this->meta_string( $country->ID, CountryMeta::CODE, strtoupper( substr( $country->post_name, 0, 2 ) ) ),
			'status'            => $status,
			'is_available'      => $is_available,
			'short_markets'     => $this->meta_string( $country->ID, CountryMeta::SHORT_MARKETS ),
			'subtitle'          => $this->meta_string( $country->ID, CountryMeta::SUBTITLE ),
			'highlights'        => $highlights,
			'market_group'      => $market_group,
			'markets_url'       => $markets_url,
			'facts'             => array(
				array(
					'label' => __( 'العملة', 'alborsa-platform' ),
					'value' => $this->meta_string( $country->ID, CountryMeta::CURRENCY_NAME, '—' ),
				),
				array(
					'label' => __( 'أيام التداول', 'alborsa-platform' ),
					'value' => $this->meta_string( $country->ID, CountryMeta::TRADING_DAYS, '—' ),
				),
				array(
					'label' => __( 'ساعات التداول', 'alborsa-platform' ),
					'value' => $this->meta_string( $country->ID, CountryMeta::TRADING_HOURS, '—' ),
				),
				array(
					'label' => __( 'جهة الترخيص', 'alborsa-platform' ),
					'value' => $this->meta_string( $country->ID, CountryMeta::PRIMARY_REGULATOR, '—' ),
				),
			),
			'primary_index'     => $primary_index,
			'exchanges'         => $exchanges,
			'featured_symbols'  => $this->parse_featured_symbols( $this->meta_string( $country->ID, CountryMeta::FEATURED_SYMBOLS ), $markets_url ),
			'regulators_intro'  => $this->meta_string( $country->ID, CountryMeta::REGULATORS_INTRO ),
			'regulators'        => $this->meta_array( $country->ID, CountryMeta::REGULATORS ),
			'brokers'           => $this->resolve_brokers( $country->ID ),
			'currency'          => $currency,
			'news'              => $this->resolve_news( $primary_id ),
			'news_heading'      => $this->meta_string( $country->ID, CountryMeta::NEWS_HEADING ),
			'markets_cta_label' => $this->meta_string( $country->ID, CountryMeta::MARKETS_CTA_LABEL ),
			'faqs'              => $this->meta_array( $country->ID, CountryMeta::FAQS ),
			'disclaimer'        => $this->meta_string( $country->ID, CountryMeta::DISCLAIMER ),
			'all_countries'     => $this->all_countries_summary( $country->ID ),
		);
	}

	/**
	 * Returns all published countries split into available vs coming_soon for the archive view.
	 *
	 * @return array{available: list<array<string, mixed>>, coming_soon: list<array<string, mixed>>}
	 */
	public function archive_groups(): array {
		$available   = array();
		$coming_soon = array();

		foreach ( $this->all_countries_summary( 0 ) as $item ) {
			if ( ! empty( $item['is_available'] ) ) {
				$available[] = $item;
			} else {
				$coming_soon[] = $item;
			}
		}

		return array(
			'available'   => $available,
			'coming_soon' => $coming_soon,
		);
	}

	/**
	 * @return list<array<string, mixed>>
	 */
	public function all_countries_summary( int $current_id = 0 ): array {
		$posts = get_posts(
			array(
				'post_type'      => CountriesModule::POST_TYPE,
				'post_status'    => 'publish',
				'posts_per_page' => 50,
				'orderby'        => 'menu_order ID',
				'order'          => 'ASC',
				'no_found_rows'  => true,
			)
		);

		$items = array();
		foreach ( $posts as $post ) {
			if ( ! $post instanceof \WP_Post ) {
				continue;
			}

			$status       = $this->meta_string( $post->ID, CountryMeta::STATUS, CountryMeta::STATUS_COMING_SOON );
			$is_available = CountryMeta::STATUS_AVAILABLE === $status;
			$primary_id   = (int) get_post_meta( $post->ID, CountryMeta::PRIMARY_ASSET_ID, true );
			$index_data   = $is_available ? $this->hydrate_primary_index( $post->ID, $primary_id ) : null;
			$permalink    = get_permalink( $post );

			$items[] = array(
				'id'                => $post->ID,
				'slug'              => $post->post_name,
				'name'              => wp_strip_all_tags( (string) get_the_title( $post ) ),
				'code'              => $this->meta_string( $post->ID, CountryMeta::CODE, strtoupper( substr( $post->post_name, 0, 2 ) ) ),
				'short_markets'     => $this->meta_string( $post->ID, CountryMeta::SHORT_MARKETS ),
				'subtitle'          => $this->meta_string( $post->ID, CountryMeta::SUBTITLE ),
				'primary_regulator' => $this->meta_string( $post->ID, CountryMeta::PRIMARY_REGULATOR ),
				'currency_name'     => $this->meta_string( $post->ID, CountryMeta::CURRENCY_NAME ),
				'status'            => $status,
				'is_available'      => $is_available,
				'is_current'        => $current_id > 0 && $post->ID === $current_id,
				'url'               => is_string( $permalink ) ? $permalink : home_url( '/countries/' . $post->post_name . '/' ),
				'primary_index'     => $index_data,
			);
		}

		return $items;
	}

	/**
	 * @return array<string, mixed>
	 */
	private function hydrate_primary_index( int $country_id, int $asset_id ): array {
		$name   = $this->meta_string( $country_id, CountryMeta::PRIMARY_INDEX_NAME );
		$symbol = $this->meta_string( $country_id, CountryMeta::PRIMARY_INDEX_SYMBOL );
		$price  = $this->meta_string( $country_id, CountryMeta::PRIMARY_INDEX_PRICE, '—' );
		$change = $this->meta_string( $country_id, CountryMeta::PRIMARY_INDEX_CHANGE, '' );
		$pct    = $this->meta_string( $country_id, CountryMeta::PRIMARY_INDEX_PCT, '' );
		$high   = $this->meta_string( $country_id, CountryMeta::PRIMARY_INDEX_HIGH, '—' );
		$low    = $this->meta_string( $country_id, CountryMeta::PRIMARY_INDEX_LOW, '—' );
		$quote  = $this->quote_data( $asset_id );

		if ( null !== $quote && is_numeric( $quote['price'] ?? null ) ) {
			$price = number_format( (float) $quote['price'], 2, '.', ',' );
			if ( is_numeric( $quote['absolute_change'] ?? null ) ) {
				$chg_val = (float) $quote['absolute_change'];
				$change  = ( $chg_val > 0 ? '+' : '' ) . number_format( $chg_val, 2, '.', ',' );
			}
			if ( is_numeric( $quote['percent_change'] ?? null ) ) {
				$pct_val = (float) $quote['percent_change'];
				$pct     = ( $pct_val > 0 ? '+' : '' ) . number_format( $pct_val, 2, '.', ',' ) . '%';
			}
			if ( is_numeric( $quote['high'] ?? null ) ) {
				$high = number_format( (float) $quote['high'], 2, '.', ',' );
			}
			if ( is_numeric( $quote['low'] ?? null ) ) {
				$low = number_format( (float) $quote['low'], 2, '.', ',' );
			}
		}

		$is_down = str_starts_with( trim( $pct ), '-' ) || str_starts_with( trim( $change ), '-' );

		return array(
			'name'       => $name,
			'symbol'     => $symbol,
			'price'      => $price,
			'change'     => $change,
			'pct'        => $pct,
			'high'       => $high,
			'low'        => $low,
			'delay_note' => $this->meta_string( $country_id, CountryMeta::INDEX_DELAY_NOTE, __( 'الأسعار متأخرة 15 دقيقة.', 'alborsa-platform' ) ),
			'is_down'    => $is_down,
		);
	}

	/**
	 * @return list<array<string, mixed>>
	 */
	private function hydrate_exchanges( int $country_id, string $default_url ): array {
		$raw   = $this->meta_array( $country_id, CountryMeta::EXCHANGES );
		$items = array();

		foreach ( $raw as $row ) {
			$asset_id = (int) ( $row['asset_id'] ?? 0 );
			$price    = (string) ( $row['price'] ?? '—' );
			$change   = (string) ( $row['change'] ?? '' );
			$pct      = (string) ( $row['pct'] ?? '' );
			$quote    = $this->quote_data( $asset_id );

			if ( null !== $quote && is_numeric( $quote['price'] ?? null ) ) {
				$price = number_format( (float) $quote['price'], 2, '.', ',' );
				if ( is_numeric( $quote['absolute_change'] ?? null ) ) {
					$chg_val = (float) $quote['absolute_change'];
					$change  = ( $chg_val > 0 ? '+' : '' ) . number_format( $chg_val, 2, '.', ',' );
				}
				if ( is_numeric( $quote['percent_change'] ?? null ) ) {
					$pct_val = (float) $quote['percent_change'];
					$pct     = ( $pct_val > 0 ? '+' : '' ) . number_format( $pct_val, 2, '.', ',' ) . '%';
				}
			}

			$is_down = str_starts_with( trim( $pct ), '-' ) || str_starts_with( trim( $change ), '-' );
			$url     = (string) ( $row['url'] ?? '' );

			$items[] = array(
				'name'            => (string) ( $row['name'] ?? '' ),
				'index_label'     => (string) ( $row['index_label'] ?? '' ),
				'price'           => $price,
				'change'          => $change,
				'pct'             => $pct,
				'is_down'         => $is_down,
				'companies_count' => (string) ( $row['companies_count'] ?? '—' ),
				'trading_hours'   => (string) ( $row['trading_hours'] ?? '—' ),
				'url'             => '' !== $url ? $url : $default_url,
			);
		}

		return $items;
	}

	/**
	 * @return array<string, mixed>
	 */
	private function hydrate_currency( int $country_id, int $asset_id ): array {
		$pair     = $this->meta_string( $country_id, CountryMeta::CURRENCY_PAIR, 'USD/SAR' );
		$title    = $this->meta_string( $country_id, CountryMeta::CURRENCY_TITLE );
		$subtitle = $this->meta_string( $country_id, CountryMeta::CURRENCY_SUBTITLE );
		$rate_str = $this->meta_string( $country_id, CountryMeta::CURRENCY_RATE, '3.7502' );
		$change   = $this->meta_string( $country_id, CountryMeta::CURRENCY_CHANGE, '+0.01%' );
		$note     = $this->meta_string( $country_id, CountryMeta::CURRENCY_NOTE );
		$unit     = $this->meta_string( $country_id, CountryMeta::CURRENCY_UNIT, __( 'ريال', 'alborsa-platform' ) );
		$quote    = $this->quote_data( $asset_id );

		if ( null !== $quote && is_numeric( $quote['price'] ?? null ) ) {
			$rate_str = number_format( (float) $quote['price'], 4, '.', '' );
			if ( is_numeric( $quote['percent_change'] ?? null ) ) {
				$pct_val = (float) $quote['percent_change'];
				$change  = ( $pct_val > 0 ? '+' : '' ) . number_format( $pct_val, 2, '.', '' ) . '%';
			}
		}

		$rate_num    = is_numeric( str_replace( ',', '', $rate_str ) ) ? (float) str_replace( ',', '', $rate_str ) : 0.0;
		$conversions = array();
		if ( $rate_num > 0.0 ) {
			$conversions = array(
				array(
					'from' => sprintf( '1,000 %s', $unit ),
					'to'   => number_format( 1000.0 / $rate_num, 2, '.', ',' ) . ' ' . __( 'دولار', 'alborsa-platform' ),
				),
				array(
					'from' => sprintf( '10,000 %s', $unit ),
					'to'   => number_format( 10000.0 / $rate_num, 2, '.', ',' ) . ' ' . __( 'دولار', 'alborsa-platform' ),
				),
				array(
					'from' => '100 ' . __( 'دولار', 'alborsa-platform' ),
					'to'   => number_format( 100.0 * $rate_num, 2, '.', ',' ) . ' ' . $unit,
				),
			);
		}

		return array(
			'pair'        => $pair,
			'title'       => $title,
			'subtitle'    => $subtitle,
			'rate'        => $rate_str,
			'change'      => $change,
			'is_down'     => str_starts_with( trim( $change ), '-' ),
			'note'        => $note,
			'unit'        => $unit,
			'conversions' => $conversions,
		);
	}

	/**
	 * @return list<array<string, mixed>>
	 */
	private function resolve_brokers( int $country_id ): array {
		$selected_ids = get_post_meta( $country_id, CountryMeta::BROKER_IDS, true );
		$query_args   = array(
			'post_type'      => BrokersModule::POST_TYPE,
			'post_status'    => 'publish',
			'posts_per_page' => 3,
			'no_found_rows'  => true,
		);

		if ( is_array( $selected_ids ) && array() !== $selected_ids ) {
			$ids                          = array_slice( array_values( array_filter( array_map( 'intval', $selected_ids ) ) ), 0, 5 );
			$query_args['post__in']       = $ids;
			$query_args['orderby']        = 'post__in';
			$query_args['posts_per_page'] = count( $ids );
		} else {
			$query_args['orderby'] = 'menu_order ID';
			$query_args['order']   = 'ASC';
		}

		$posts = get_posts( $query_args );
		$items = array();
		$rank  = 0;

		foreach ( $posts as $broker ) {
			if ( ! $broker instanceof \WP_Post ) {
				continue;
			}
			++$rank;
			$title        = wp_strip_all_tags( (string) get_the_title( $broker ) );
			$first_letter = '' !== $title ? mb_substr( $title, 0, 1 ) : 'B';
			$score        = $this->meta_string( $broker->ID, BrokerMeta::EDITORIAL_SCORE, '9.0' );
			$badge        = $this->meta_string( $broker->ID, BrokerMeta::FEATURED_BADGE );
			$min_deposit  = $this->meta_string( $broker->ID, BrokerMeta::MINIMUM_DEPOSIT, '—' );
			$raw_cur      = strtoupper( $this->meta_string( $broker->ID, BrokerMeta::DEPOSIT_CURRENCY, 'SAR' ) );
			$cur_labels   = array(
				'SAR' => 'ريال',
				'AED' => 'درهم',
				'USD' => 'دولار',
				'KWD' => 'دينار',
				'QAR' => 'ريال قطري',
				'BHD' => 'دينار بحريني',
				'OMR' => 'ريال عماني',
			);
			$deposit_cur  = $cur_labels[ $raw_cur ] ?? $raw_cur;
			$commission   = $this->meta_string( $broker->ID, BrokerMeta::FEE_SUMMARY, '—' );
			$platforms    = get_post_meta( $broker->ID, BrokerMeta::PLATFORMS, true );
			$plat_text    = is_array( $platforms ) ? implode( '، ', array_slice( array_map( 'strval', $platforms ), 0, 3 ) ) : '—';
			$highlights   = get_post_meta( $broker->ID, BrokerMeta::HIGHLIGHT_TAGS, true );
			$hl_list      = is_array( $highlights ) ? array_slice( array_values( array_filter( array_map( 'strval', $highlights ) ) ), 0, 4 ) : array();
			$cta_url      = $this->meta_string( $broker->ID, BrokerMeta::CTA_URL );
			$permalink    = (string) get_permalink( $broker );
			$type_terms   = get_the_terms( $broker->ID, BrokersModule::TYPE_TAXONOMY );
			$type_name    = is_array( $type_terms ) && isset( $type_terms[0] ) && $type_terms[0] instanceof \WP_Term ? $type_terms[0]->name : '';

			$items[] = array(
				'id'          => $broker->ID,
				'rank'        => $rank,
				'name'        => $title,
				'mark'        => $first_letter,
				'badge'       => $badge,
				'type'        => $type_name,
				'score'       => $score,
				'highlights'  => $hl_list,
				'min_deposit' => is_numeric( $min_deposit ) ? number_format( (float) $min_deposit, 0, '.', ',' ) . ' ' . $deposit_cur : $min_deposit,
				'commission'  => $commission,
				'platforms'   => '' !== $plat_text ? $plat_text : '—',
				'url'         => $permalink,
				'cta_url'     => '' !== $cta_url ? $cta_url : $permalink,
			);
		}

		return $items;
	}

	/**
	 * @return list<array{time: string, title: string, category: string, url: string}>
	 */
	private function resolve_news( int $primary_asset_id ): array {
		$items    = array();
		$seen_ids = array();

		if ( $primary_asset_id > 0 && null !== $this->relationships ) {
			$asset_post = get_post( $primary_asset_id );
			if ( $asset_post instanceof \WP_Post ) {
				$rows = $this->relationships->for_asset( $asset_post );
				if ( is_array( $rows ) && array() !== $rows ) {
					$ids = array_values(
						array_unique(
							array_filter(
								array_map(
									static fn( array $r ): int => (int) ( $r['from_object_id'] ?? 0 ),
									$rows
								)
							)
						)
					);
					if ( array() !== $ids ) {
						$linked_posts = get_posts(
							array(
								'post_type'      => ContentAssetRelationshipService::CONTENT_TYPES,
								'post_status'    => 'publish',
								'post__in'       => $ids,
								'posts_per_page' => 3,
								'orderby'        => 'date',
								'order'          => 'DESC',
								'no_found_rows'  => true,
							)
						);
						foreach ( $linked_posts as $post ) {
							if ( $post instanceof \WP_Post ) {
								$seen_ids[] = $post->ID;
								$items[]    = $this->format_news_item( $post );
							}
						}
					}
				}
			}
		}

		if ( count( $items ) < 3 ) {
			$recent = get_posts(
				array(
					'post_type'      => 'post',
					'post_status'    => 'publish',
					'posts_per_page' => 3 - count( $items ),
					'post__not_in'   => $seen_ids,
					'orderby'        => 'date',
					'order'          => 'DESC',
					'no_found_rows'  => true,
				)
			);
			foreach ( $recent as $post ) {
				if ( $post instanceof \WP_Post ) {
					$items[] = $this->format_news_item( $post );
				}
			}
		}

		return $items;
	}

	/**
	 * @return array{time: string, title: string, category: string, url: string}
	 */
	private function format_news_item( \WP_Post $post ): array {
		$cats     = get_the_category( $post->ID );
		$cat_name = __( 'السوق السعودي', 'alborsa-platform' );
		if ( is_array( $cats ) && isset( $cats[0] ) && $cats[0] instanceof \WP_Term ) {
			$slug = strtolower( $cats[0]->slug );
			if ( 'uncategorized' !== $slug && 'uncategorized' !== strtolower( $cats[0]->name ) ) {
				$cat_name = $cats[0]->name;
			}
		}

		return array(
			'time'     => human_time_diff( (int) get_post_time( 'U', true, $post ), time() ),
			'title'    => wp_strip_all_tags( (string) get_the_title( $post ) ),
			'category' => $cat_name,
			'url'      => (string) get_permalink( $post ),
		);
	}

	/**
	 * @return array<string, mixed>|null
	 */
	private function quote_data( int $asset_id ): ?array {
		if ( $asset_id <= 0 || null === $this->quotes ) {
			return null;
		}

		$result = $this->quotes->find_for_asset( $asset_id );
		if ( is_wp_error( $result ) ) {
			return null;
		}

		return $result->data();
	}

	/**
	 * @return list<array{name: string, symbol: string, url: string}>
	 */
	private function parse_featured_symbols( string $raw, string $markets_url ): array {
		if ( '' === trim( $raw ) ) {
			return array();
		}

		$parts = preg_split( '/[,،]+/u', $raw );
		if ( ! is_array( $parts ) ) {
			return array();
		}

		$items = array();
		foreach ( $parts as $part ) {
			$clean = trim( $part );
			if ( '' === $clean ) {
				continue;
			}
			$pair    = explode( ':', $clean, 2 );
			$symbol  = isset( $pair[1] ) ? trim( $pair[1] ) : '';
			$items[] = array(
				'name'   => trim( $pair[0] ),
				'symbol' => $symbol,
				'url'    => '' !== $symbol ? add_query_arg( 'symbol', $symbol, $markets_url ) : $markets_url,
			);
		}

		return $items;
	}

	/**
	 * @return list<string>
	 */
	private function lines_list( string $raw ): array {
		if ( '' === trim( $raw ) ) {
			return array();
		}

		$lines = preg_split( '/\r\n|\r|\n/', $raw );
		if ( ! is_array( $lines ) ) {
			return array();
		}

		return array_values( array_filter( array_map( 'trim', $lines ) ) );
	}

	private function meta_string( int $post_id, string $meta_key, string $fallback = '' ): string {
		$value = get_post_meta( $post_id, $meta_key, true );

		return is_scalar( $value ) && '' !== trim( (string) $value ) ? trim( (string) $value ) : $fallback;
	}

	/**
	 * @return list<array<string, mixed>>
	 */
	private function meta_array( int $post_id, string $meta_key ): array {
		$value = get_post_meta( $post_id, $meta_key, true );
		if ( ! is_array( $value ) ) {
			return array();
		}

		return array_values( array_filter( $value, 'is_array' ) );
	}
}
