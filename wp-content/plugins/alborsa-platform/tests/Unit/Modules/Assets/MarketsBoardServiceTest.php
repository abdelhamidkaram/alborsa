<?php
/**
 * Tests for MarketsBoardService.
 *
 * @package AlborsaPlatform
 */

declare(strict_types=1);

namespace Alborsa\Platform\Tests\Unit\Modules\Assets;

use Alborsa\Platform\Modules\Assets\AssetMeta;
use Alborsa\Platform\Modules\Assets\AssetsModule;
use Alborsa\Platform\Modules\Assets\MarketsBoardService;
use Alborsa\Platform\Modules\MarketData\AssetQuoteMappingRepository;
use Alborsa\Platform\Modules\MarketData\ProviderHealthStore;
use Alborsa\Platform\Modules\MarketData\QuoteCache;
use Alborsa\Platform\Modules\MarketData\QuoteReadService;
use Alborsa\Platform\Modules\MarketData\QuoteRepository;
use Alborsa\Platform\Shared\Relationships\ContentAssetRelationshipService;
use Alborsa\Platform\Shared\Relationships\RelationshipRepository;
use Alborsa\Platform\Tests\Support\WpdbDouble;
use Alborsa\Platform\Tests\UnitTestCase;
use Brain\Monkey\Functions;

final class MarketsBoardServiceTest extends UnitTestCase {
	public function test_board_returns_null_when_no_published_assets_exist(): void {
		Functions\when( 'get_posts' )->justReturn( array() );

		$service = $this->make_service( new WpdbDouble() );

		self::assertNull( $service->board() );
	}

	public function test_board_hydrates_published_asset_quote_and_linked_news(): void {
		$results_queue = array(
			// First query returns the synchronized mock quote row.
			array(
				array(
					'asset_id'         => 49,
					'provider_key'     => 'mock',
					'provider_symbol'  => 'TASI',
					'price'            => '12450.32',
					'open_price'       => '12302.12',
					'previous_close'   => '12302.12',
					'high_price'       => '12468.45',
					'low_price'        => '12298.10',
					'volume'           => null,
					'absolute_change'  => '148.20',
					'percent_change'   => '1.20',
					'currency'         => 'SAR',
					'market_timestamp' => '2026-11-30 14:43:10',
					'received_at'      => '2026-11-30 14:43:10',
					'delay_seconds'    => 900,
					'status'           => 'delayed',
					'payload_hash'     => str_repeat( 'a', 64 ),
				),
			),
			// Second query returns the linked editorial post relationship.
			array(
				array(
					'id'               => 1,
					'from_object_id'   => 99,
					'from_object_type' => 'post',
					'to_object_id'     => 49,
					'to_object_type'   => AssetsModule::POST_TYPE,
					'relation_type'    => ContentAssetRelationshipService::MENTIONS,
					'sort_order'       => 1,
					'created_at'       => '2026-11-30 01:00:00',
				),
			),
		);

		$wpdb = new class( $results_queue ) extends WpdbDouble {
			/**
			 * @var list<array<int, array<string, mixed>>>
			 */
			private array $queue;

			/**
			 * @param list<array<int, array<string, mixed>>> $queue Queued query results.
			 */
			public function __construct( array $queue ) {
				$this->queue = $queue;
			}

			public function get_results( string $query, string|int $output = 'OBJECT' ): ?array {
				unset( $output );
				$this->last_query = $query;

				return array_shift( $this->queue ) ?? array();
			}
		};

		$asset = new \WP_Post(
			(object) array(
				'ID'           => 49,
				'post_type'    => AssetsModule::POST_TYPE,
				'post_name'    => 'tasi',
				'post_content' => 'المؤشر الرئيسي للسوق السعودية.',
			)
		);
		$news  = new \WP_Post(
			(object) array(
				'ID'        => 99,
				'post_type' => 'post',
				'post_name' => 'tasi-news',
			)
		);

		$meta = array(
			AssetMeta::CANONICAL_SYMBOL  => 'TASI',
			AssetMeta::MARKET_GROUP      => 'tadawul',
			AssetMeta::UNIT              => 'نقطة',
			AssetMeta::QUOTE_CURRENCY    => 'SAR',
			AssetMeta::STAT4_LABEL       => 'عدد الشركات',
			AssetMeta::STAT4_VALUE       => '269 شركة',
			AssetMeta::SPARK_SERIES      => '12302,12380,12450.32',
			AssetMeta::PROVIDER_MAPPINGS => array(
				array(
					'provider_key'       => 'mock',
					'provider_symbol'    => 'TASI',
					'data_capabilities'  => array( 'quotes' ),
					'data_delay_seconds' => 900,
					'attribution_label'  => 'محاكاة',
					'attribution_url'    => '',
					'enabled'            => true,
				),
			),
		);

		Functions\when( 'get_posts' )->alias(
			static function ( array $args ) use ( $asset, $news ): array {
				return AssetsModule::POST_TYPE === ( $args['post_type'] ?? '' ) ? array( $asset ) : array( $news );
			}
		);
		Functions\when( 'get_post_meta' )->alias(
			static fn( int $id, string $key ): mixed => $meta[ $key ] ?? ''
		);
		Functions\when( 'get_the_terms' )->justReturn( false );
		Functions\when( 'wp_cache_get' )->justReturn( false );
		Functions\when( 'wp_cache_set' )->justReturn( true );
		Functions\when( 'get_option' )->justReturn( array() );
		Functions\when( 'sanitize_key' )->alias( static fn( string $v ): string => strtolower( trim( $v ) ) );
		Functions\when( 'sanitize_text_field' )->alias( static fn( string $v ): string => trim( $v ) );
		Functions\when( 'wp_strip_all_tags' )->returnArg();
		Functions\when( 'get_the_excerpt' )->justReturn( 'المؤشر الرئيسي للسوق السعودية.' );
		Functions\when( 'get_the_title' )->alias(
			static fn( \WP_Post $p ): string => 49 === $p->ID ? 'المؤشر العام (تاسي)' : 'خبر مرتبط بمؤشر تاسي'
		);
		Functions\when( 'get_permalink' )->alias( static fn( \WP_Post $p ): string => 'https://alborsa.test/?p=' . $p->ID );
		Functions\when( 'get_post_time' )->justReturn( time() - 3600 );
		Functions\when( 'human_time_diff' )->justReturn( '1 ساعة' );

		$board = $this->make_service( $wpdb )->board();

		self::assertIsArray( $board );
		self::assertCount( 1, $board['markets']['tadawul']['assets'] );
		$first = $board['markets']['tadawul']['assets'][0];
		self::assertSame( 'TASI', $first['symbol'] );
		self::assertSame( '12,450.32', $first['price_fmt'] );
		self::assertSame( '+148.20', $first['change_fmt'] );
		self::assertSame( '+1.20%', $first['pct_fmt'] );
		self::assertCount( 1, $first['related_news'] );
		self::assertSame( 'خبر مرتبط بمؤشر تاسي', $first['related_news'][0]['title'] );
	}

	private function make_service( WpdbDouble $wpdb ): MarketsBoardService {
		$quotes = new QuoteReadService(
			new QuoteRepository( $wpdb ),
			new AssetQuoteMappingRepository(),
			new QuoteCache(),
			new ProviderHealthStore()
		);

		return new MarketsBoardService(
			$quotes,
			new ContentAssetRelationshipService( new RelationshipRepository( $wpdb ) )
		);
	}
}
