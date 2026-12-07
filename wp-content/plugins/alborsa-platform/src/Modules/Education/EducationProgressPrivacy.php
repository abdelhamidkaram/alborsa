<?php
/**
 * WordPress personal data exporter and eraser for user Education progress.
 *
 * @package AlborsaPlatform
 */

declare(strict_types=1);

namespace Alborsa\Platform\Modules\Education;

defined( 'ABSPATH' ) || exit;

final class EducationProgressPrivacy {
	private const KEY = 'alborsa-platform-education-progress';

	public function __construct( private EducationProgressRepository $repository ) {
	}

	public function register(): void {
		add_filter( 'wp_privacy_personal_data_exporters', array( $this, 'register_exporter' ) );
		add_filter( 'wp_privacy_personal_data_erasers', array( $this, 'register_eraser' ) );
	}

	/**
	 * @param array<string, array<string, mixed>> $exporters Registered exporters.
	 * @return array<string, array<string, mixed>>
	 */
	public function register_exporter( array $exporters ): array {
		return array(
			self::KEY => array(
				'exporter_friendly_name' => __( 'Alborsa education progress', 'alborsa-platform' ),
				'callback'               => array( $this, 'export' ),
			),
		) + $exporters;
	}

	/**
	 * @param array<string, array<string, mixed>> $erasers Registered erasers.
	 * @return array<string, array<string, mixed>>
	 */
	public function register_eraser( array $erasers ): array {
		return array(
			self::KEY => array(
				'eraser_friendly_name' => __( 'Alborsa education progress', 'alborsa-platform' ),
				'callback'             => array( $this, 'erase' ),
			),
		) + $erasers;
	}

	/**
	 * @return array{data: list<array<string, mixed>>, done: bool}
	 */
	public function export( string $email_address, int $page = 1 ): array {
		unset( $page );
		$user = get_user_by( 'email', $email_address );
		if ( ! $user instanceof \WP_User || $user->ID <= 0 ) {
			return array(
				'data' => array(),
				'done' => true,
			);
		}

		$state = $this->repository->find_for_user( (int) $user->ID );
		$data  = array();

		foreach ( $state['rows'] as $row ) {
			$data[] = array(
				'group_id'    => self::KEY,
				'group_label' => __( 'Education progress', 'alborsa-platform' ),
				'item_id'     => 'education-lesson-' . $row['lesson_id'],
				'data'        => array(
					array(
						'name'  => __( 'Lesson ID', 'alborsa-platform' ),
						'value' => (string) $row['lesson_id'],
					),
					array(
						'name'  => __( 'Completed', 'alborsa-platform' ),
						'value' => $row['is_completed'] ? __( 'Yes', 'alborsa-platform' ) : __( 'No', 'alborsa-platform' ),
					),
					array(
						'name'  => __( 'Saved', 'alborsa-platform' ),
						'value' => $row['is_saved'] ? __( 'Yes', 'alborsa-platform' ) : __( 'No', 'alborsa-platform' ),
					),
					array(
						'name'  => __( 'Updated at (UTC)', 'alborsa-platform' ),
						'value' => $row['updated_at'],
					),
				),
			);
		}

		return array(
			'data' => $data,
			'done' => true,
		);
	}

	/**
	 * @return array{items_removed: bool, items_retained: bool, messages: list<string>, done: bool}
	 */
	public function erase( string $email_address, int $page = 1 ): array {
		unset( $page );
		$user = get_user_by( 'email', $email_address );
		if ( ! $user instanceof \WP_User || $user->ID <= 0 ) {
			return array(
				'items_removed'  => false,
				'items_retained' => false,
				'messages'       => array(),
				'done'           => true,
			);
		}

		$removed = $this->repository->delete_for_user( (int) $user->ID );

		return array(
			'items_removed'  => $removed > 0,
			'items_retained' => false,
			'messages'       => array(),
			'done'           => true,
		);
	}
}
