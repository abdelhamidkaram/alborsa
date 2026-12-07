<?php
/**
 * Prepared database repository for user education progress (completed & saved lessons).
 *
 * Stores per-user rows in {$wpdb->prefix}alb_education_progress so anonymous local
 * progress merges cleanly into the database upon first login/save without losing
 * existing records.
 *
 * @package AlborsaPlatform
 */

declare(strict_types=1);

namespace Alborsa\Platform\Modules\Education;

use Alborsa\Platform\Foundation\MigrationRunner;

defined( 'ABSPATH' ) || exit;

final class EducationProgressRepository {
	private const MAX_IDS_PER_USER = 500;

	public function __construct( private \wpdb $wpdb ) {
	}

	public static function from_wordpress(): ?self {
		global $wpdb;

		return $wpdb instanceof \wpdb ? new self( $wpdb ) : null;
	}

	public function table_name(): string {
		return $this->wpdb->prefix . MigrationRunner::EDUCATION_PROGRESS_TABLE;
	}

	/**
	 * Fetch all completed and saved lesson IDs for one user.
	 *
	 * @return array{completed_ids: list<int>, saved_ids: list<int>, rows: list<array{lesson_id: int, is_completed: bool, is_saved: bool, completed_at: ?string, updated_at: string}>}
	 */
	public function find_for_user( int $user_id ): array {
		if ( $user_id <= 0 ) {
			return array(
				'completed_ids' => array(),
				'saved_ids'     => array(),
				'rows'          => array(),
			);
		}

		$table = $this->table_name();
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Custom table with prepared user_id parameter.
		$raw_rows = $this->wpdb->get_results(
			$this->wpdb->prepare(
				"SELECT lesson_id, is_completed, is_saved, completed_at, updated_at FROM {$table} WHERE user_id = %d ORDER BY id ASC LIMIT %d",
				$user_id,
				self::MAX_IDS_PER_USER
			),
			ARRAY_A
		);

		$completed_ids = array();
		$saved_ids     = array();
		$rows          = array();

		if ( is_array( $raw_rows ) ) {
			foreach ( $raw_rows as $row ) {
				if ( ! is_array( $row ) ) {
					continue;
				}
				$lesson_id    = (int) ( $row['lesson_id'] ?? 0 );
				$is_completed = ! empty( $row['is_completed'] );
				$is_saved     = ! empty( $row['is_saved'] );
				if ( $lesson_id <= 0 ) {
					continue;
				}
				if ( $is_completed ) {
					$completed_ids[] = $lesson_id;
				}
				if ( $is_saved ) {
					$saved_ids[] = $lesson_id;
				}
				$rows[] = array(
					'lesson_id'    => $lesson_id,
					'is_completed' => $is_completed,
					'is_saved'     => $is_saved,
					'completed_at' => is_string( $row['completed_at'] ?? null ) ? $row['completed_at'] : null,
					'updated_at'   => (string) ( $row['updated_at'] ?? '' ),
				);
			}
		}

		return array(
			'completed_ids' => $completed_ids,
			'saved_ids'     => $saved_ids,
			'rows'          => $rows,
		);
	}

	/**
	 * Merge local browser completed/saved lesson IDs into the user's DB records.
	 *
	 * Uses union semantics: existing DB flags remain enabled while new local IDs are added.
	 *
	 * @param list<int> $completed_ids Validated completed lesson post IDs.
	 * @param list<int> $saved_ids     Validated saved/bookmarked lesson post IDs.
	 * @return array{completed_ids: list<int>, saved_ids: list<int>, added_completed: int, added_saved: int}
	 */
	public function merge_from_local( int $user_id, array $completed_ids, array $saved_ids ): array {
		if ( $user_id <= 0 ) {
			return array(
				'completed_ids'   => array(),
				'saved_ids'       => array(),
				'added_completed' => 0,
				'added_saved'     => 0,
			);
		}

		$before      = $this->find_for_user( $user_id );
		$before_comp = array_fill_keys( $before['completed_ids'], true );
		$before_save = array_fill_keys( $before['saved_ids'], true );

		$completed_map = array_fill_keys( $this->clean_ids( $completed_ids ), true );
		$saved_map     = array_fill_keys( $this->clean_ids( $saved_ids ), true );
		$all_ids       = array_keys( $completed_map + $saved_map );

		$now             = current_time( 'mysql', true );
		$table           = $this->table_name();
		$added_completed = 0;
		$added_saved     = 0;

		foreach ( $all_ids as $lesson_id ) {
			$mark_completed = isset( $completed_map[ $lesson_id ] ) ? 1 : 0;
			$mark_saved     = isset( $saved_map[ $lesson_id ] ) ? 1 : 0;

			if ( 1 === $mark_completed && ! isset( $before_comp[ $lesson_id ] ) ) {
				++$added_completed;
			}
			if ( 1 === $mark_saved && ! isset( $before_save[ $lesson_id ] ) ) {
				++$added_saved;
			}

			$completed_at = 1 === $mark_completed ? $now : null;

			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Union upsert keyed by (user_id, lesson_id).
			$this->wpdb->query(
				$this->wpdb->prepare(
					"INSERT INTO {$table} (user_id, lesson_id, is_completed, is_saved, completed_at, updated_at)
					VALUES (%d, %d, %d, %d, %s, %s)
					ON DUPLICATE KEY UPDATE
						is_completed = GREATEST(is_completed, VALUES(is_completed)),
						is_saved = GREATEST(is_saved, VALUES(is_saved)),
						completed_at = COALESCE(completed_at, VALUES(completed_at)),
						updated_at = VALUES(updated_at)",
					$user_id,
					$lesson_id,
					$mark_completed,
					$mark_saved,
					$completed_at,
					$now
				)
			);
		}

		$after = $this->find_for_user( $user_id );

		return array(
			'completed_ids'   => $after['completed_ids'],
			'saved_ids'       => $after['saved_ids'],
			'added_completed' => $added_completed,
			'added_saved'     => $added_saved,
		);
	}

	/**
	 * Explicitly update completion and/or bookmark state for one lesson.
	 *
	 * @return array{completed_ids: list<int>, saved_ids: list<int>}
	 */
	public function set_lesson_state( int $user_id, int $lesson_id, ?bool $is_completed, ?bool $is_saved ): array {
		if ( $user_id <= 0 || $lesson_id <= 0 ) {
			return array(
				'completed_ids' => array(),
				'saved_ids'     => array(),
			);
		}

		$current      = $this->find_for_user( $user_id );
		$current_comp = in_array( $lesson_id, $current['completed_ids'], true );
		$current_save = in_array( $lesson_id, $current['saved_ids'], true );

		$next_comp = null !== $is_completed ? $is_completed : $current_comp;
		$next_save = null !== $is_saved ? $is_saved : $current_save;

		$table = $this->table_name();

		if ( ! $next_comp && ! $next_save ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Delete empty state row.
			$this->wpdb->query(
				$this->wpdb->prepare(
					"DELETE FROM {$table} WHERE user_id = %d AND lesson_id = %d",
					$user_id,
					$lesson_id
				)
			);
		} else {
			$now          = current_time( 'mysql', true );
			$completed_at = $next_comp ? $now : null;

			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Explicit upsert keyed by (user_id, lesson_id).
			$this->wpdb->query(
				$this->wpdb->prepare(
					"INSERT INTO {$table} (user_id, lesson_id, is_completed, is_saved, completed_at, updated_at)
					VALUES (%d, %d, %d, %d, %s, %s)
					ON DUPLICATE KEY UPDATE
						is_completed = VALUES(is_completed),
						is_saved = VALUES(is_saved),
						completed_at = CASE WHEN VALUES(is_completed) = 1 THEN COALESCE(completed_at, VALUES(completed_at)) ELSE NULL END,
						updated_at = VALUES(updated_at)",
					$user_id,
					$lesson_id,
					$next_comp ? 1 : 0,
					$next_save ? 1 : 0,
					$completed_at,
					$now
				)
			);
		}

		$updated = $this->find_for_user( $user_id );

		return array(
			'completed_ids' => $updated['completed_ids'],
			'saved_ids'     => $updated['saved_ids'],
		);
	}

	/**
	 * Delete all stored education progress rows for a user (used by Privacy Eraser).
	 */
	public function delete_for_user( int $user_id ): int {
		if ( $user_id <= 0 ) {
			return 0;
		}

		$table = $this->table_name();
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Prepared delete by user_id.
		$affected = $this->wpdb->query(
			$this->wpdb->prepare(
				"DELETE FROM {$table} WHERE user_id = %d",
				$user_id
			)
		);

		return is_int( $affected ) ? $affected : 0;
	}

	/**
	 * @param list<int> $ids Raw lesson IDs.
	 * @return list<int>
	 */
	private function clean_ids( array $ids ): array {
		$clean = array();
		foreach ( $ids as $id ) {
			$num = (int) $id;
			if ( $num > 0 && ! in_array( $num, $clean, true ) ) {
				$clean[] = $num;
			}
		}

		return array_slice( $clean, 0, self::MAX_IDS_PER_USER );
	}
}
