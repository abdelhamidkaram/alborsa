<?php
/**
 * Unit tests for EducationSeedService curriculum integrity and idempotency.
 *
 * @package AlborsaPlatform
 */

declare(strict_types=1);

namespace Alborsa\Platform\Tests\Unit\Modules\Education;

use Alborsa\Platform\Modules\Education\EducationSeedService;
use Alborsa\Platform\Modules\Education\GuideMeta;
use Alborsa\Platform\Tests\UnitTestCase;
use Brain\Monkey\Functions;
use WP_Post;
use WP_Term;

final class EducationSeedServiceTest extends UnitTestCase {
	public function test_seed_populates_full_curriculum_and_is_idempotent(): void {
		$terms     = array();
		$posts     = array();
		$post_meta = array();
		$term_meta = array();
		$next_id   = 100;

		Functions\when( 'get_term_by' )->alias(
			static function ( string $field, string $slug, string $taxonomy ) use ( &$terms ): WP_Term|false {
				unset( $field );
				$key = $taxonomy . ':' . $slug;
				return $terms[ $key ] ?? false;
			}
		);
		Functions\when( 'wp_insert_term' )->alias(
			static function ( string $name, string $taxonomy, array $args ) use ( &$terms, &$next_id ): array {
				$id             = ++$next_id;
				$slug           = (string) ( $args['slug'] ?? $name );
				$term           = new WP_Term( $id, $name, $slug, $taxonomy );
				$terms[ $taxonomy . ':' . $slug ] = $term;
				return array( 'term_id' => $id );
			}
		);
		Functions\when( 'wp_update_term' )->justReturn( array( 'term_id' => 1 ) );
		Functions\when( 'update_term_meta' )->alias(
			static function ( int $term_id, string $key, mixed $value ) use ( &$term_meta ): bool {
				$term_meta[ $term_id ][ $key ] = $value;
				return true;
			}
		);
		Functions\when( 'get_page_by_path' )->alias(
			static function ( string $slug, string $output, string $post_type ) use ( &$posts ): ?WP_Post {
				unset( $output );
				return $posts[ $post_type . ':' . $slug ] ?? null;
			}
		);
		Functions\when( 'wp_insert_post' )->alias(
			static function ( array $args ) use ( &$posts, &$next_id ): int {
				$id   = ++$next_id;
				$slug = (string) ( $args['post_name'] ?? '' );
				$type = (string) ( $args['post_type'] ?? 'post' );
				$posts[ $type . ':' . $slug ] = new WP_Post(
					array(
						'ID'           => $id,
						'post_name'    => $slug,
						'post_type'    => $type,
						'post_title'   => (string) ( $args['post_title'] ?? '' ),
						'post_content' => (string) ( $args['post_content'] ?? '' ),
						'post_status'  => 'publish',
					)
				);
				return $id;
			}
		);
		Functions\when( 'wp_update_post' )->alias(
			static function ( array $args ): int {
				return (int) ( $args['ID'] ?? 0 );
			}
		);
		Functions\when( 'wp_set_object_terms' )->justReturn( array() );
		Functions\when( 'update_post_meta' )->alias(
			static function ( int $post_id, string $key, mixed $value ) use ( &$post_meta ): bool {
				$post_meta[ $post_id ][ $key ] = $value;
				return true;
			}
		);
		Functions\when( 'delete_post_meta' )->justReturn( true );

		$seeder = new EducationSeedService();
		$first  = $seeder->seed( true );
		$second = $seeder->seed( true );

		self::assertSame( 3, $first['levels'] );
		self::assertSame( 5, $first['tracks'] );
		self::assertSame( 14, $first['glossary'] );
		self::assertSame( 26, $first['lessons'] );
		self::assertSame( $first, $second );
		self::assertCount( 8, $terms );
		self::assertCount( 40, $posts );

		$stock_lesson = $posts['alb_guide:what-is-a-stock'];
		self::assertNotEmpty( $post_meta[ $stock_lesson->ID ][ GuideMeta::EXAMPLE ]['rows'] );
		self::assertCount( 4, $post_meta[ $stock_lesson->ID ][ GuideMeta::GLOSSARY_IDS ] );
		self::assertNotEmpty( $post_meta[ $stock_lesson->ID ][ GuideMeta::VIDEO_URL ] );
	}
}
