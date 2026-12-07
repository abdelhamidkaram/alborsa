<?php
/**
 * Unit tests for EducationProgressRestController and EducationProgressPrivacy.
 *
 * @package AlborsaPlatform
 */

declare(strict_types=1);

namespace Alborsa\Platform\Tests\Unit\Modules\Education;

use Alborsa\Platform\Modules\Editorial\EditorialModule;
use Alborsa\Platform\Modules\Education\EducationProgressPrivacy;
use Alborsa\Platform\Modules\Education\EducationProgressRepository;
use Alborsa\Platform\Modules\Education\EducationProgressRestController;
use Alborsa\Platform\Tests\Support\WpdbDouble;
use Alborsa\Platform\Tests\UnitTestCase;
use Brain\Monkey\Functions;
use WP_Post;
use WP_REST_Request;
use WP_REST_Response;
use WP_User;

final class EducationProgressRestControllerTest extends UnitTestCase {
	public function test_unauthenticated_user_cannot_access_progress_routes(): void {
		Functions\when( 'get_current_user_id' )->justReturn( 0 );

		$controller = new EducationProgressRestController( new EducationProgressRepository( new WpdbDouble() ) );
		$allowed    = $controller->require_logged_in();

		self::assertTrue( is_wp_error( $allowed ) );
		self::assertSame( 'alborsa_education_auth_required', $allowed->get_error_code() );
	}

	public function test_sync_merges_valid_published_local_lessons_into_database(): void {
		Functions\when( 'get_current_user_id' )->justReturn( 7 );
		Functions\when( 'current_time' )->justReturn( '2026-12-01 10:00:00' );
		Functions\when( 'get_post' )->alias(
			static function ( int $post_id ): ?WP_Post {
				if ( in_array( $post_id, array( 101, 102 ), true ) ) {
					return new WP_Post(
						array(
							'ID'          => $post_id,
							'post_type'   => EditorialModule::GUIDE_POST_TYPE,
							'post_status' => 'publish',
						)
					);
				}

				return new WP_Post(
					array(
						'ID'          => $post_id,
						'post_type'   => 'post',
						'post_status' => 'draft',
					)
				);
			}
		);

		$wpdb = $this->create_in_memory_wpdb(
			array(
				array(
					'lesson_id'    => 100,
					'is_completed' => 1,
					'is_saved'     => 0,
					'completed_at' => '2026-11-30 09:00:00',
					'updated_at'   => '2026-11-30 09:00:00',
				),
			)
		);

		$controller = new EducationProgressRestController( new EducationProgressRepository( $wpdb ) );
		$request    = new WP_REST_Request(
			'POST',
			'/alborsa/v1/education/progress/sync',
			array(
				'completed_ids' => array( 101, 999 ),
				'saved_ids'     => array( 102 ),
			)
		);

		$response = $controller->sync_progress( $request );

		self::assertInstanceOf( WP_REST_Response::class, $response );
		$data = $response->get_data();
		self::assertTrue( $data['synced'] );
		self::assertSame( 1, $data['added_completed'] );
		self::assertSame( 1, $data['added_saved'] );
		self::assertSame( array( 100, 101 ), $data['completed_ids'] );
		self::assertSame( array( 102 ), $data['saved_ids'] );
		self::assertSame( 'no-store, private', $response->get_headers()['Cache-Control'] );
	}

	public function test_toggle_rejects_unpublished_or_non_guide_lesson(): void {
		Functions\when( 'get_current_user_id' )->justReturn( 7 );
		Functions\when( 'get_post' )->justReturn( null );

		$controller = new EducationProgressRestController( new EducationProgressRepository( new WpdbDouble() ) );
		$request    = new WP_REST_Request(
			'POST',
			'/alborsa/v1/education/progress/toggle',
			array(
				'lesson_id'    => 555,
				'is_completed' => true,
			)
		);

		$result = $controller->toggle_lesson( $request );

		self::assertTrue( is_wp_error( $result ) );
		self::assertSame( 'alborsa_education_invalid_lesson', $result->get_error_code() );
	}

	public function test_privacy_exporter_and_eraser_handle_user_progress(): void {
		$user     = new WP_User( 7, 'learner@example.com' );
		$user->ID = 7;

		Functions\when( 'get_user_by' )->justReturn( $user );

		$wpdb = $this->create_in_memory_wpdb(
			array(
				array(
					'lesson_id'    => 101,
					'is_completed' => 1,
					'is_saved'     => 1,
					'completed_at' => '2026-12-01 10:00:00',
					'updated_at'   => '2026-12-01 10:00:00',
				),
			)
		);

		$privacy  = new EducationProgressPrivacy( new EducationProgressRepository( $wpdb ) );
		$exported = $privacy->export( 'learner@example.com' );

		self::assertTrue( $exported['done'] );
		self::assertCount( 1, $exported['data'] );
		self::assertSame( 'education-lesson-101', $exported['data'][0]['item_id'] );

		$erased = $privacy->erase( 'learner@example.com' );
		self::assertTrue( $erased['items_removed'] );
		self::assertTrue( $erased['done'] );
	}

	/**
	 * @param list<array<string, mixed>> $seed Initial rows for user 7.
	 */
	private function create_in_memory_wpdb( array $seed ): WpdbDouble {
		return new class( $seed ) extends WpdbDouble {
			/** @var array<int, array<string, mixed>> */
			private array $rows = array();

			/** @param list<array<string, mixed>> $seed Initial rows. */
			public function __construct( array $seed ) {
				$this->prefix = 'wp_';
				foreach ( $seed as $row ) {
					$this->rows[ (int) $row['lesson_id'] ] = $row;
				}
			}

			public function get_results( mixed $query = null, mixed $output = OBJECT ): array {
				unset( $query, $output );
				ksort( $this->rows );

				return array_values( $this->rows );
			}

			public function query( mixed $query ): int {
				$sql = (string) $query;
				if ( str_starts_with( $sql, 'DELETE' ) ) {
					$count      = count( $this->rows );
					$this->rows = array();

					return $count;
				}

				if ( 1 === preg_match( '/VALUES \((\d+), (\d+), (\d+), (\d+),/', $sql, $matches ) ) {
					$lesson_id    = (int) $matches[2];
					$is_completed = (int) $matches[3];
					$is_saved     = (int) $matches[4];

					$existing = $this->rows[ $lesson_id ] ?? array(
						'lesson_id'    => $lesson_id,
						'is_completed' => 0,
						'is_saved'     => 0,
						'completed_at' => null,
						'updated_at'   => '2026-12-01 10:00:00',
					);

					$this->rows[ $lesson_id ] = array(
						'lesson_id'    => $lesson_id,
						'is_completed' => max( (int) $existing['is_completed'], $is_completed ),
						'is_saved'     => max( (int) $existing['is_saved'], $is_saved ),
						'completed_at' => $existing['completed_at'] ?? ( 1 === $is_completed ? '2026-12-01 10:00:00' : null ),
						'updated_at'   => '2026-12-01 10:00:00',
					);
				}

				return 1;
			}
		};
	}
}
