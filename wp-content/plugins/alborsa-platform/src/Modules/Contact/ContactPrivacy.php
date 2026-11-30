<?php
/**
 * WordPress personal data exporter and eraser for Contact Us submissions.
 *
 * @package AlborsaPlatform
 */

declare(strict_types=1);

namespace Alborsa\Platform\Modules\Contact;

defined( 'ABSPATH' ) || exit;

final class ContactPrivacy {
	private const PAGE_SIZE = 50;
	private const KEY       = 'alborsa-platform-contact-messages';

	public function __construct( private ContactMessageRepository $repository ) {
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
				'exporter_friendly_name' => __( 'Alborsa contact messages', 'alborsa-platform' ),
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
				'eraser_friendly_name' => __( 'Alborsa contact messages', 'alborsa-platform' ),
				'callback'             => array( $this, 'erase' ),
			),
		) + $erasers;
	}

	/**
	 * @return array{data: list<array<string, mixed>>, done: bool}
	 */
	public function export( string $email_address, int $page = 1 ): array {
		$rows = $this->repository->find_by_email( $email_address, $page, self::PAGE_SIZE );
		$data = array();

		foreach ( $rows as $row ) {
			$data[] = array(
				'group_id'    => self::KEY,
				'group_label' => __( 'Contact messages', 'alborsa-platform' ),
				'item_id'     => 'contact-' . (int) ( $row['id'] ?? 0 ),
				'data'        => array(
					array(
						'name'  => __( 'Reference code', 'alborsa-platform' ),
						'value' => (string) ( $row['reference_code'] ?? '' ),
					),
					array(
						'name'  => __( 'Topic', 'alborsa-platform' ),
						'value' => (string) ( $row['topic'] ?? '' ),
					),
					array(
						'name'  => __( 'Name', 'alborsa-platform' ),
						'value' => (string) ( $row['sender_name'] ?? '' ),
					),
					array(
						'name'  => __( 'Email', 'alborsa-platform' ),
						'value' => (string) ( $row['sender_email'] ?? '' ),
					),
					array(
						'name'  => __( 'Message', 'alborsa-platform' ),
						'value' => (string) ( $row['message'] ?? '' ),
					),
					array(
						'name'  => __( 'Created at (UTC)', 'alborsa-platform' ),
						'value' => (string) ( $row['created_at'] ?? '' ),
					),
				),
			);
		}

		return array(
			'data' => $data,
			'done' => count( $rows ) < self::PAGE_SIZE,
		);
	}

	/**
	 * @return array{items_removed: bool, items_retained: bool, messages: list<string>, done: bool}
	 */
	public function erase( string $email_address, int $page = 1 ): array {
		unset( $page );
		$affected = $this->repository->anonymize_by_email( $email_address, self::PAGE_SIZE );

		if ( is_wp_error( $affected ) ) {
			return array(
				'items_removed'  => false,
				'items_retained' => true,
				'messages'       => array( $affected->get_error_message() ),
				'done'           => true,
			);
		}

		return array(
			'items_removed'  => $affected > 0,
			'items_retained' => false,
			'messages'       => array(),
			'done'           => $affected < self::PAGE_SIZE,
		);
	}
}
