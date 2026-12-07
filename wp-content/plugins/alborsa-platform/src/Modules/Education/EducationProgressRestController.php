<?php
/**
 * REST endpoints for syncing and toggling logged-in user Education progress.
 *
 * Anonymous users track progress locally in browser localStorage; once logged in,
 * the client calls /sync on first save/visit to merge local completed & saved lessons
 * into {$wpdb->prefix}alb_education_progress.
 *
 * @package AlborsaPlatform
 */

declare(strict_types=1);

namespace Alborsa\Platform\Modules\Education;

use Alborsa\Platform\Modules\Editorial\EditorialModule;
use WP_Error;
use WP_REST_Request;
use WP_REST_Response;

defined( 'ABSPATH' ) || exit;

final class EducationProgressRestController {
	public const ROUTE_NAMESPACE = 'alborsa/v1';
	private const MAX_SYNC_IDS   = 500;

	public function __construct( private EducationProgressRepository $repository ) {
	}

	public function register_routes(): void {
		register_rest_route(
			self::ROUTE_NAMESPACE,
			'/education/progress',
			array(
				'methods'             => 'GET',
				'callback'            => array( $this, 'get_progress' ),
				'permission_callback' => array( $this, 'require_logged_in' ),
			)
		);

		register_rest_route(
			self::ROUTE_NAMESPACE,
			'/education/progress/sync',
			array(
				'methods'             => 'POST',
				'callback'            => array( $this, 'sync_progress' ),
				'permission_callback' => array( $this, 'require_logged_in' ),
				'args'                => array(
					'completed_ids' => array(
						'type'     => 'array',
						'required' => false,
						'default'  => array(),
					),
					'saved_ids'     => array(
						'type'     => 'array',
						'required' => false,
						'default'  => array(),
					),
				),
			)
		);

		register_rest_route(
			self::ROUTE_NAMESPACE,
			'/education/progress/toggle',
			array(
				'methods'             => 'POST',
				'callback'            => array( $this, 'toggle_lesson' ),
				'permission_callback' => array( $this, 'require_logged_in' ),
				'args'                => array(
					'lesson_id'    => array(
						'type'     => 'integer',
						'required' => true,
					),
					'is_completed' => array(
						'type'     => 'boolean',
						'required' => false,
					),
					'is_saved'     => array(
						'type'     => 'boolean',
						'required' => false,
					),
				),
			)
		);
	}

	public function require_logged_in(): bool|WP_Error {
		if ( get_current_user_id() > 0 ) {
			return true;
		}

		return new WP_Error(
			'alborsa_education_auth_required',
			__( 'يجب تسجيل الدخول لمزامنة تقدمك في التعليم.', 'alborsa-platform' ),
			array( 'status' => 401 )
		);
	}

	public function get_progress(): WP_REST_Response {
		$user_id = get_current_user_id();
		$state   = $this->repository->find_for_user( $user_id );

		return $this->private_response(
			array(
				'logged_in'     => true,
				'completed_ids' => $state['completed_ids'],
				'saved_ids'     => $state['saved_ids'],
			)
		);
	}

	/**
	 * @param WP_REST_Request<array<string, mixed>> $request Incoming sync request.
	 */
	public function sync_progress( WP_REST_Request $request ): WP_REST_Response {
		$user_id       = get_current_user_id();
		$completed_raw = $request->get_param( 'completed_ids' );
		$saved_raw     = $request->get_param( 'saved_ids' );

		$completed_ids = $this->filter_published_lesson_ids( is_array( $completed_raw ) ? $completed_raw : array() );
		$saved_ids     = $this->filter_published_lesson_ids( is_array( $saved_raw ) ? $saved_raw : array() );

		$merged = $this->repository->merge_from_local( $user_id, $completed_ids, $saved_ids );

		return $this->private_response(
			array(
				'synced'          => true,
				'added_completed' => $merged['added_completed'],
				'added_saved'     => $merged['added_saved'],
				'completed_ids'   => $merged['completed_ids'],
				'saved_ids'       => $merged['saved_ids'],
			)
		);
	}

	/**
	 * @param WP_REST_Request<array<string, mixed>> $request Incoming toggle request.
	 */
	public function toggle_lesson( WP_REST_Request $request ): WP_REST_Response|WP_Error {
		$user_id   = get_current_user_id();
		$lesson_id = (int) $request->get_param( 'lesson_id' );

		if ( $lesson_id <= 0 || ! $this->is_published_lesson( $lesson_id ) ) {
			return new WP_Error(
				'alborsa_education_invalid_lesson',
				__( 'الدرس المطلوب غير متاح.', 'alborsa-platform' ),
				array( 'status' => 404 )
			);
		}

		$completed_param = $request->get_param( 'is_completed' );
		$saved_param     = $request->get_param( 'is_saved' );

		$is_completed = is_bool( $completed_param ) ? $completed_param : null;
		$is_saved     = is_bool( $saved_param ) ? $saved_param : null;

		if ( null === $is_completed && null === $is_saved ) {
			return new WP_Error(
				'alborsa_education_no_changes',
				__( 'لم يتم تحديد حالة للتحديث.', 'alborsa-platform' ),
				array( 'status' => 400 )
			);
		}

		$updated = $this->repository->set_lesson_state( $user_id, $lesson_id, $is_completed, $is_saved );

		return $this->private_response(
			array(
				'updated'       => true,
				'lesson_id'     => $lesson_id,
				'completed_ids' => $updated['completed_ids'],
				'saved_ids'     => $updated['saved_ids'],
			)
		);
	}

	/**
	 * @param array<int|string, mixed> $raw_ids Candidate lesson IDs from localStorage.
	 * @return list<int>
	 */
	private function filter_published_lesson_ids( array $raw_ids ): array {
		$candidates = array();
		foreach ( $raw_ids as $item ) {
			if ( ! is_scalar( $item ) ) {
				continue;
			}
			$id = (int) $item;
			if ( $id > 0 && ! in_array( $id, $candidates, true ) ) {
				$candidates[] = $id;
			}
		}

		$candidates = array_slice( $candidates, 0, self::MAX_SYNC_IDS );
		if ( array() === $candidates ) {
			return array();
		}

		$valid = array();
		foreach ( $candidates as $lesson_id ) {
			if ( $this->is_published_lesson( $lesson_id ) ) {
				$valid[] = $lesson_id;
			}
		}

		return $valid;
	}

	private function is_published_lesson( int $lesson_id ): bool {
		$post = get_post( $lesson_id );

		return $post instanceof \WP_Post
			&& EditorialModule::GUIDE_POST_TYPE === $post->post_type
			&& 'publish' === $post->post_status;
	}

	/**
	 * @param array<string, mixed> $data Payload.
	 */
	private function private_response( array $data ): WP_REST_Response {
		$response = new WP_REST_Response( $data, 200 );
		$response->header( 'Cache-Control', 'no-store, private' );

		return $response;
	}
}
