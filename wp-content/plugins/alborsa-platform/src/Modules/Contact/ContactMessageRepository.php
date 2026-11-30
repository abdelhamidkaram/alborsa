<?php
/**
 * Persists and queries incoming Contact Us messages in wp_alb_contact_messages.
 *
 * @package AlborsaPlatform
 */

declare(strict_types=1);

namespace Alborsa\Platform\Modules\Contact;

use Alborsa\Platform\Foundation\MigrationRunner;
use WP_Error;

defined( 'ABSPATH' ) || exit;

final class ContactMessageRepository {
	public const STATUS_NEW         = 'new';
	public const STATUS_IN_PROGRESS = 'in_progress';
	public const STATUS_REPLIED     = 'replied';
	public const STATUS_ARCHIVED    = 'archived';
	public const STATUS_SPAM        = 'spam';

	public const TOPIC_GENERAL     = 'general';
	public const TOPIC_ACCOUNT     = 'account';
	public const TOPIC_PARTNERSHIP = 'partnership';

	private const MAX_PER_PAGE = 50;

	public function __construct( private \wpdb $wpdb ) {
	}

	/**
	 * @return array<string, string>
	 */
	public static function topic_labels(): array {
		return array(
			self::TOPIC_GENERAL     => __( 'سؤال عام', 'alborsa-platform' ),
			self::TOPIC_ACCOUNT     => __( 'مشكلة في حسابي', 'alborsa-platform' ),
			self::TOPIC_PARTNERSHIP => __( 'إعلان أو شراكة', 'alborsa-platform' ),
		);
	}

	/**
	 * @return array<string, string>
	 */
	public static function status_labels(): array {
		return array(
			self::STATUS_NEW         => __( 'جديدة', 'alborsa-platform' ),
			self::STATUS_IN_PROGRESS => __( 'قيد المتابعة', 'alborsa-platform' ),
			self::STATUS_REPLIED     => __( 'تم الرد', 'alborsa-platform' ),
			self::STATUS_ARCHIVED    => __( 'مؤرشفة', 'alborsa-platform' ),
			self::STATUS_SPAM        => __( 'مزعجة', 'alborsa-platform' ),
		);
	}

	/**
	 * @param array{
	 *     reference_code: string,
	 *     topic: string,
	 *     sender_name: string,
	 *     sender_email: string,
	 *     message: string,
	 *     reply_due_at: string,
	 *     language: string,
	 *     source_url: string,
	 *     ip_hash: string
	 * } $record Validated contact submission data.
	 * @return int|WP_Error Inserted row ID or WP_Error.
	 */
	public function insert( array $record ): int|WP_Error {
		$now   = current_time( 'mysql', true );
		$query = $this->wpdb->prepare(
			'INSERT INTO %i (reference_code, topic, sender_name, sender_email, message, status, admin_notes, assigned_to, replied_at, reply_due_at, language, source_url, ip_hash, created_at, updated_at) VALUES (%s, %s, %s, %s, %s, %s, NULL, 0, NULL, %s, %s, %s, %s, %s, %s)',
			$this->table_name(),
			$record['reference_code'],
			$record['topic'],
			$record['sender_name'],
			$record['sender_email'],
			$record['message'],
			self::STATUS_NEW,
			$record['reply_due_at'],
			$record['language'],
			$record['source_url'],
			$record['ip_hash'],
			$now,
			$now
		);

		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- Prepared immediately above with all values bound.
		$result = $this->wpdb->query( $query );

		if ( false === $result ) {
			return $this->database_error( 'save' );
		}

		return (int) $this->wpdb->insert_id;
	}

	/**
	 * @return array<string, mixed>|null
	 */
	public function find( int $id ): ?array {
		if ( $id <= 0 ) {
			return null;
		}

		$query = $this->wpdb->prepare(
			'SELECT id, reference_code, topic, sender_name, sender_email, message, status, admin_notes, assigned_to, replied_at, reply_due_at, language, source_url, created_at, updated_at FROM %i WHERE id = %d LIMIT 1',
			$this->table_name(),
			$id
		);

		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- Prepared immediately above.
		$rows = $this->wpdb->get_results( $query, defined( 'ARRAY_A' ) ? ARRAY_A : 'ARRAY_A' );

		if ( ! is_array( $rows ) || ! isset( $rows[0] ) || ! is_array( $rows[0] ) ) {
			return null;
		}

		return $rows[0];
	}

	/**
	 * @param array{status?: string, topic?: string, search?: string, page?: int, per_page?: int} $filters Query filters.
	 * @return array{items: list<array<string, mixed>>, total: int, page: int, per_page: int}
	 */
	public function list_messages( array $filters = array() ): array {
		$status   = sanitize_key( (string) ( $filters['status'] ?? '' ) );
		$topic    = sanitize_key( (string) ( $filters['topic'] ?? '' ) );
		$search   = sanitize_text_field( (string) ( $filters['search'] ?? '' ) );
		$page     = max( 1, (int) ( $filters['page'] ?? 1 ) );
		$per_page = min( self::MAX_PER_PAGE, max( 1, (int) ( $filters['per_page'] ?? 20 ) ) );
		$offset   = ( $page - 1 ) * $per_page;

		$where_clauses = array();
		$where_args    = array();

		if ( '' !== $status && array_key_exists( $status, self::status_labels() ) ) {
			$where_clauses[] = 'status = %s';
			$where_args[]    = $status;
		} elseif ( 'all_non_spam' === $status || '' === $status ) {
			$where_clauses[] = 'status != %s';
			$where_args[]    = self::STATUS_SPAM;
		}

		if ( '' !== $topic && array_key_exists( $topic, self::topic_labels() ) ) {
			$where_clauses[] = 'topic = %s';
			$where_args[]    = $topic;
		}

		if ( '' !== $search ) {
			$like            = '%' . $this->wpdb->esc_like( $search ) . '%';
			$where_clauses[] = '(reference_code LIKE %s OR sender_name LIKE %s OR sender_email LIKE %s OR message LIKE %s)';
			$where_args[]    = $like;
			$where_args[]    = $like;
			$where_args[]    = $like;
			$where_args[]    = $like;
		}

		$where_sql = empty( $where_clauses ) ? '1 = 1' : implode( ' AND ', $where_clauses );

		$count_template = 'SELECT COUNT(*) FROM %i WHERE ' . $where_sql;
		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- Dynamic clauses use hardcoded column names and %s placeholders.
		$count_query = $this->wpdb->prepare( $count_template, $this->table_name(), ...$where_args );
		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- Prepared immediately above.
		$total = (int) $this->wpdb->get_var( $count_query );

		$list_template = 'SELECT id, reference_code, topic, sender_name, sender_email, message, status, admin_notes, assigned_to, replied_at, reply_due_at, language, source_url, created_at, updated_at FROM %i WHERE ' . $where_sql . ' ORDER BY created_at DESC, id DESC LIMIT %d OFFSET %d';
		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- Dynamic clauses use hardcoded column names and bound placeholders.
		$list_query = $this->wpdb->prepare( $list_template, $this->table_name(), ...array_merge( $where_args, array( $per_page, $offset ) ) );
		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- Prepared immediately above.
		$rows = $this->wpdb->get_results( $list_query, defined( 'ARRAY_A' ) ? ARRAY_A : 'ARRAY_A' );

		$items = array();
		if ( is_array( $rows ) ) {
			foreach ( $rows as $row ) {
				if ( is_array( $row ) ) {
					$items[] = $row;
				}
			}
		}

		return array(
			'items'    => $items,
			'total'    => $total,
			'page'     => $page,
			'per_page' => $per_page,
		);
	}

	/**
	 * Count messages grouped by status plus overdue open messages.
	 *
	 * @return array{all: int, new: int, in_progress: int, replied: int, archived: int, spam: int, overdue: int}
	 */
	public function summary_counts(): array {
		$counts = array(
			'all'         => 0,
			'new'         => 0,
			'in_progress' => 0,
			'replied'     => 0,
			'archived'    => 0,
			'spam'        => 0,
			'overdue'     => 0,
		);

		$query = $this->wpdb->prepare(
			'SELECT status, COUNT(*) AS total FROM %i GROUP BY status',
			$this->table_name()
		);
		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- Prepared immediately above.
		$rows = $this->wpdb->get_results( $query, defined( 'ARRAY_A' ) ? ARRAY_A : 'ARRAY_A' );

		if ( is_array( $rows ) ) {
			foreach ( $rows as $row ) {
				if ( ! is_array( $row ) ) {
					continue;
				}
				$status = sanitize_key( (string) ( $row['status'] ?? '' ) );
				$total  = (int) ( $row['total'] ?? 0 );

				if ( array_key_exists( $status, $counts ) ) {
					$counts[ $status ] = $total;
				}
				if ( self::STATUS_SPAM !== $status ) {
					$counts['all'] += $total;
				}
			}
		}

		$now           = current_time( 'mysql', true );
		$overdue_query = $this->wpdb->prepare(
			'SELECT COUNT(*) FROM %i WHERE status IN (%s, %s) AND reply_due_at < %s',
			$this->table_name(),
			self::STATUS_NEW,
			self::STATUS_IN_PROGRESS,
			$now
		);
		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- Prepared immediately above.
		$counts['overdue'] = (int) $this->wpdb->get_var( $overdue_query );

		return $counts;
	}

	public function update_triage( int $id, string $status, string $admin_notes, int $assigned_to ): bool|WP_Error {
		if ( $id <= 0 ) {
			return new WP_Error( 'alborsa_contact_invalid_id', __( 'معرف الرسالة غير صالح.', 'alborsa-platform' ) );
		}

		if ( ! array_key_exists( $status, self::status_labels() ) ) {
			return new WP_Error( 'alborsa_contact_invalid_status', __( 'حالة الرسالة غير صالحة.', 'alborsa-platform' ) );
		}

		$existing = $this->find( $id );
		if ( null === $existing ) {
			return new WP_Error( 'alborsa_contact_not_found', __( 'الرسالة المطلوبة غير موجودة.', 'alborsa-platform' ) );
		}

		$now        = current_time( 'mysql', true );
		$replied_at = is_string( $existing['replied_at'] ?? null ) && '' !== $existing['replied_at']
			? $existing['replied_at']
			: null;

		if ( self::STATUS_REPLIED === $status && null === $replied_at ) {
			$replied_at = $now;
		}

		$assigned_id = max( 0, $assigned_to );

		if ( null === $replied_at ) {
			$query = $this->wpdb->prepare(
				'UPDATE %i SET status = %s, admin_notes = %s, assigned_to = %d, replied_at = NULL, updated_at = %s WHERE id = %d',
				$this->table_name(),
				$status,
				$admin_notes,
				$assigned_id,
				$now,
				$id
			);
		} else {
			$query = $this->wpdb->prepare(
				'UPDATE %i SET status = %s, admin_notes = %s, assigned_to = %d, replied_at = %s, updated_at = %s WHERE id = %d',
				$this->table_name(),
				$status,
				$admin_notes,
				$assigned_id,
				$replied_at,
				$now,
				$id
			);
		}

		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- Prepared immediately above.
		$result = $this->wpdb->query( $query );

		if ( false === $result ) {
			return $this->database_error( 'update' );
		}

		return true;
	}

	/**
	 * @param list<int> $ids Positive message IDs.
	 */
	public function bulk_update_status( array $ids, string $status ): int|WP_Error {
		$clean_ids = array_values( array_unique( array_filter( $ids, static fn( int $id ): bool => $id > 0 ) ) );

		if ( empty( $clean_ids ) ) {
			return 0;
		}

		if ( ! array_key_exists( $status, self::status_labels() ) ) {
			return new WP_Error( 'alborsa_contact_invalid_status', __( 'حالة الرسالة غير صالحة.', 'alborsa-platform' ) );
		}

		$now          = current_time( 'mysql', true );
		$placeholders = implode( ', ', array_fill( 0, count( $clean_ids ), '%d' ) );

		if ( self::STATUS_REPLIED === $status ) {
			$template = 'UPDATE %i SET status = %s, replied_at = COALESCE(replied_at, %s), updated_at = %s WHERE id IN (' . $placeholders . ')';
			$args     = array_merge( array( $this->table_name(), $status, $now, $now ), $clean_ids );
		} else {
			$template = 'UPDATE %i SET status = %s, updated_at = %s WHERE id IN (' . $placeholders . ')';
			$args     = array_merge( array( $this->table_name(), $status, $now ), $clean_ids );
		}

		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- Placeholders match the exact count of validated integer IDs.
		$query = $this->wpdb->prepare( $template, ...$args );
		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- Prepared immediately above.
		$result = $this->wpdb->query( $query );

		if ( false === $result ) {
			return $this->database_error( 'bulk_update' );
		}

		return (int) $result;
	}

	public function delete( int $id ): bool|WP_Error {
		if ( $id <= 0 ) {
			return new WP_Error( 'alborsa_contact_invalid_id', __( 'معرف الرسالة غير صالح.', 'alborsa-platform' ) );
		}

		$query = $this->wpdb->prepare(
			'DELETE FROM %i WHERE id = %d',
			$this->table_name(),
			$id
		);
		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- Prepared immediately above.
		$result = $this->wpdb->query( $query );

		if ( false === $result ) {
			return $this->database_error( 'delete' );
		}

		return (int) $result > 0;
	}

	/**
	 * @return list<array<string, mixed>>
	 */
	public function find_by_email( string $email, int $page = 1, int $per_page = 50 ): array {
		$email = sanitize_email( $email );

		if ( '' === $email ) {
			return array();
		}

		$per_page = min( self::MAX_PER_PAGE, max( 1, $per_page ) );
		$offset   = max( 0, $page - 1 ) * $per_page;

		$query = $this->wpdb->prepare(
			'SELECT id, reference_code, topic, sender_name, sender_email, message, status, created_at FROM %i WHERE sender_email = %s ORDER BY id ASC LIMIT %d OFFSET %d',
			$this->table_name(),
			$email,
			$per_page,
			$offset
		);
		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- Prepared immediately above.
		$rows = $this->wpdb->get_results( $query, defined( 'ARRAY_A' ) ? ARRAY_A : 'ARRAY_A' );

		if ( ! is_array( $rows ) ) {
			return array();
		}

		return array_values( array_filter( $rows, 'is_array' ) );
	}

	public function anonymize_by_email( string $email, int $limit = 50 ): int|WP_Error {
		$email = sanitize_email( $email );

		if ( '' === $email ) {
			return 0;
		}

		$limit = min( self::MAX_PER_PAGE, max( 1, $limit ) );
		$now   = current_time( 'mysql', true );
		$query = $this->wpdb->prepare(
			'UPDATE %i SET sender_name = %s, sender_email = %s, message = %s, ip_hash = %s, updated_at = %s WHERE sender_email = %s LIMIT %d',
			$this->table_name(),
			'[deleted]',
			'deleted@invalid.local',
			'[deleted]',
			'',
			$now,
			$email,
			$limit
		);
		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- Prepared immediately above.
		$result = $this->wpdb->query( $query );

		if ( false === $result ) {
			return $this->database_error( 'anonymize' );
		}

		return (int) $result;
	}

	public function table_name(): string {
		return $this->wpdb->prefix . MigrationRunner::CONTACT_MESSAGES_TABLE;
	}

	private function database_error( string $operation ): WP_Error {
		$detail = '' !== $this->wpdb->last_error ? ' ' . $this->wpdb->last_error : '';

		return new WP_Error(
			'alborsa_platform_contact_repository_' . $operation . '_failed',
			sprintf(
				/* translators: 1: database operation, 2: database error detail. */
				__( 'Alborsa Platform could not %1$s the contact message.%2$s', 'alborsa-platform' ),
				$operation,
				$detail
			)
		);
	}
}
