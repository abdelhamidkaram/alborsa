<?php
/**
 * Read-only presenter for single analysis pages (/tahleel/{slug}/).
 *
 * Composes linked financial assets via ContentAssetRelationshipService,
 * latest normalized snapshots via QuoteReadService, structured FAQs,
 * and author profile data without exposing protected provider keys or
 * performing external HTTP calls.
 *
 * @package AlborsaPlatform
 */

declare(strict_types=1);

namespace Alborsa\Platform\Modules\Editorial;

use Alborsa\Platform\Modules\Assets\AssetMeta;
use Alborsa\Platform\Modules\Assets\AssetsModule;
use Alborsa\Platform\Modules\MarketData\QuoteReadResult;
use Alborsa\Platform\Modules\MarketData\QuoteReadService;
use Alborsa\Platform\Shared\Relationships\ContentAssetRelationshipService;
use Alborsa\Platform\Shared\Relationships\RelationshipRepository;

defined( 'ABSPATH' ) || exit;

final class AnalysisPresenter {
	private const MAX_MENTIONED_ASSETS = 6;

	private AnalysisMeta $meta;

	public function __construct(
		private ?QuoteReadService $quotes = null,
		private ?ContentAssetRelationshipService $relationships = null,
		?AnalysisMeta $meta = null
	) {
		$this->meta = $meta ?? new AnalysisMeta();
	}

	public static function from_wordpress(): self {
		global $wpdb;

		$quotes        = null;
		$relationships = null;

		$quote_service = QuoteReadService::from_wordpress();
		if ( $quote_service instanceof QuoteReadService ) {
			$quotes = $quote_service;
		}

		if ( $wpdb instanceof \wpdb ) {
			$relationships = new ContentAssetRelationshipService( new RelationshipRepository( $wpdb ) );
		}

		return new self( $quotes, $relationships, new AnalysisMeta() );
	}

	/**
	 * Build the full public presentation payload for one analysis post.
	 *
	 * @return array{
	 *   mentioned_assets: list<array{
	 *     id: int,
	 *     symbol: string,
	 *     name: string,
	 *     url: string,
	 *     price_fmt: string,
	 *     pct_fmt: string,
	 *     direction: 'up'|'down'|'flat',
	 *     has_quote: bool,
	 *     status: string
	 *   }>,
	 *   assets_note: string,
	 *   faqs: list<array{question: string, answer: string}>,
	 *   author: array{
	 *     name: string,
	 *     initial: string,
	 *     bio: string,
	 *     url: string
	 *   }
	 * }
	 */
	public function present( \WP_Post $post ): array {
		return array(
			'mentioned_assets' => $this->mentioned_assets( $post ),
			'assets_note'      => $this->assets_note( $post ),
			'faqs'             => $this->faqs( $post ),
			'author'           => $this->author_profile( $post ),
		);
	}

	/**
	 * Return linked published assets with latest public quote snapshot (when available).
	 *
	 * @return list<array{
	 *   id: int,
	 *   symbol: string,
	 *   name: string,
	 *   url: string,
	 *   price_fmt: string,
	 *   pct_fmt: string,
	 *   direction: 'up'|'down'|'flat',
	 *   has_quote: bool,
	 *   status: string
	 * }>
	 */
	public function mentioned_assets( \WP_Post $post ): array {
		if ( null === $this->relationships || $post->ID <= 0 ) {
			return array();
		}

		$rows = $this->relationships->for_content( $post );
		if ( ! is_array( $rows ) || array() === $rows ) {
			return array();
		}

		$asset_ids = array();
		foreach ( $rows as $row ) {
			$asset_id = (int) ( $row['to_object_id'] ?? 0 );
			if ( $asset_id > 0 && ! in_array( $asset_id, $asset_ids, true ) ) {
				$asset_ids[] = $asset_id;
			}
		}

		$asset_ids = array_slice( $asset_ids, 0, self::MAX_MENTIONED_ASSETS );
		if ( array() === $asset_ids ) {
			return array();
		}

		$asset_posts = get_posts(
			array(
				'post_type'              => AssetsModule::POST_TYPE,
				'post_status'            => 'publish',
				'post__in'               => $asset_ids,
				'posts_per_page'         => count( $asset_ids ),
				'orderby'                => 'post__in',
				'no_found_rows'          => true,
				'ignore_sticky_posts'    => true,
				'update_post_meta_cache' => true,
				'update_post_term_cache' => false,
			)
		);

		$items = array();
		foreach ( $asset_posts as $asset ) {
			if ( ! $asset instanceof \WP_Post ) {
				continue;
			}

			$items[] = $this->format_asset_card( $asset );
		}

		return $items;
	}

	/**
	 * @return list<array{question: string, answer: string}>
	 */
	public function faqs( \WP_Post $post ): array {
		$raw = get_post_meta( $post->ID, AnalysisMeta::FAQS, true );

		return $this->meta->sanitize_faqs( $raw );
	}

	public function assets_note( \WP_Post $post ): string {
		$custom = $this->meta->sanitize_textarea( get_post_meta( $post->ID, AnalysisMeta::ASSETS_NOTE, true ) );

		return '' !== $custom
			? $custom
			: __( 'الأسعار متأخرة 15 دقيقة، وموجودة هنا لتكملة التحليل وليس كنصيحة استثمار.', 'alborsa-platform' );
	}

	/**
	 * @return array{name: string, initial: string, bio: string, url: string}
	 */
	public function author_profile( \WP_Post $post ): array {
		$author_id = (int) $post->post_author;
		$name      = $author_id > 0 ? trim( (string) get_the_author_meta( 'display_name', $author_id ) ) : '';
		if ( '' === $name ) {
			$name = __( 'فريق تحرير البورصة', 'alborsa-platform' );
		}

		$custom_bio = $this->meta->sanitize_textarea( get_post_meta( $post->ID, AnalysisMeta::AUTHOR_BIO, true ) );
		$user_bio   = $author_id > 0 ? trim( (string) get_the_author_meta( 'description', $author_id ) ) : '';
		$bio        = '' !== $custom_bio ? $custom_bio : $user_bio;

		$url = $author_id > 0 ? (string) get_author_posts_url( $author_id ) : '';

		return array(
			'name'    => $name,
			'initial' => $this->first_letter( $name ),
			'bio'     => $bio,
			'url'     => $url,
		);
	}

	/**
	 * @return array{
	 *   id: int,
	 *   symbol: string,
	 *   name: string,
	 *   url: string,
	 *   price_fmt: string,
	 *   pct_fmt: string,
	 *   direction: 'up'|'down'|'flat',
	 *   has_quote: bool,
	 *   status: string
	 * }
	 */
	private function format_asset_card( \WP_Post $asset ): array {
		$symbol_meta = trim( (string) get_post_meta( $asset->ID, AssetMeta::CANONICAL_SYMBOL, true ) );
		$symbol      = '' !== $symbol_meta ? $symbol_meta : strtoupper( $asset->post_name );
		$permalink   = get_permalink( $asset );

		$price_fmt = '—';
		$pct_fmt   = '—';
		$direction = 'flat';
		$has_quote = false;
		$status    = 'unavailable';

		if ( null !== $this->quotes ) {
			$result = $this->quotes->find_for_asset( $asset->ID );
			$quote  = $result instanceof QuoteReadResult ? $result->data() : null;
			if ( is_array( $quote ) && isset( $quote['price'] ) && is_numeric( $quote['price'] ) ) {
				$price_num = (float) $quote['price'];
				$decimals  = $this->price_decimals( $price_num );
				$price_fmt = number_format( $price_num, $decimals, '.', ',' );
				$has_quote = true;
				$status    = is_string( $quote['status'] ?? null ) ? $quote['status'] : 'delayed';

				$pct_raw = $quote['percent_change'] ?? null;
				if ( is_numeric( $pct_raw ) ) {
					$pct_num   = (float) $pct_raw;
					$prefix    = $pct_num > 0 ? '+' : ( $pct_num < 0 ? '-' : '' );
					$pct_fmt   = $prefix . number_format( abs( $pct_num ), 2, '.', '' ) . '%';
					$direction = $pct_num > 0 ? 'up' : ( $pct_num < 0 ? 'down' : 'flat' );
				}
			}
		}

		return array(
			'id'        => $asset->ID,
			'symbol'    => $symbol,
			'name'      => wp_strip_all_tags( (string) get_the_title( $asset ) ),
			'url'       => is_string( $permalink ) ? $permalink : '',
			'price_fmt' => $price_fmt,
			'pct_fmt'   => $pct_fmt,
			'direction' => $direction,
			'has_quote' => $has_quote,
			'status'    => $status,
		);
	}

	private function price_decimals( float $price ): int {
		if ( $price > 0.0 && $price < 5.0 ) {
			return 4;
		}

		return 2;
	}

	private function first_letter( string $name ): string {
		$trimmed = trim( $name );
		if ( '' === $trimmed ) {
			return 'ب';
		}

		return function_exists( 'mb_substr' ) ? (string) mb_substr( $trimmed, 0, 1, 'UTF-8' ) : substr( $trimmed, 0, 1 );
	}
}
