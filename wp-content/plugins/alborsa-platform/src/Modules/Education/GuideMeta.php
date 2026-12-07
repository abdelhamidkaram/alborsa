<?php
/**
 * Lesson-specific metadata registration and sanitization for alb_guide.
 *
 * Supports the Figma Education lesson contract: ordering, read/video durations,
 * learning outcomes, numerical example card, linked glossary terms, and video embed.
 *
 * @package AlborsaPlatform
 */

declare(strict_types=1);

namespace Alborsa\Platform\Modules\Education;

use Alborsa\Platform\Modules\Editorial\EditorialModule;

defined( 'ABSPATH' ) || exit;

final class GuideMeta {
	public const ORDER          = 'alb_guide_order';
	public const READ_MINUTES   = 'alb_guide_read_minutes';
	public const SUMMARY        = 'alb_guide_summary';
	public const OUTCOMES       = 'alb_guide_outcomes';
	public const EXAMPLE        = 'alb_guide_example';
	public const GLOSSARY_IDS   = 'alb_guide_glossary_ids';
	public const VIDEO_URL      = 'alb_guide_video_url';
	public const VIDEO_TITLE    = 'alb_guide_video_title';
	public const VIDEO_DURATION = 'alb_guide_video_duration';
	public const VIDEO_MINUTES  = 'alb_guide_video_minutes';
	public const VIDEO_CAPTION  = 'alb_guide_video_caption';

	public const MAX_OUTCOMES     = 8;
	public const MAX_EXAMPLE_ROWS = 6;
	public const MAX_GLOSSARY_IDS = 12;

	private const VALID_DIRECTIONS = array( 'up', 'down', 'flat' );

	public function register(): void {
		$this->register_integer( self::ORDER, array( $this, 'sanitize_order' ) );
		$this->register_integer( self::READ_MINUTES, array( $this, 'sanitize_minutes' ) );
		$this->register_integer( self::VIDEO_MINUTES, array( $this, 'sanitize_minutes' ) );
		$this->register_string( self::SUMMARY, array( $this, 'sanitize_textarea' ) );
		$this->register_string( self::VIDEO_URL, array( $this, 'sanitize_video_url' ) );
		$this->register_string( self::VIDEO_TITLE, array( $this, 'sanitize_text' ) );
		$this->register_string( self::VIDEO_DURATION, array( $this, 'sanitize_duration' ) );
		$this->register_string( self::VIDEO_CAPTION, array( $this, 'sanitize_textarea' ) );
		$this->register_outcomes();
		$this->register_example();
		$this->register_glossary_ids();
	}

	public function can_edit( bool $allowed, string $meta_key, int $post_id ): bool {
		unset( $allowed, $meta_key );

		return current_user_can( 'edit_post', $post_id );
	}

	public function sanitize_order( mixed $value ): int {
		if ( ! is_scalar( $value ) ) {
			return 0;
		}

		$num = (int) $value;

		return max( 0, min( 9999, $num ) );
	}

	public function sanitize_minutes( mixed $value ): int {
		if ( ! is_scalar( $value ) ) {
			return 0;
		}

		$num = (int) $value;

		return max( 0, min( 600, $num ) );
	}

	public function sanitize_text( mixed $value ): string {
		return sanitize_text_field( $this->scalar_string( $value ) );
	}

	public function sanitize_textarea( mixed $value ): string {
		return sanitize_textarea_field( $this->scalar_string( $value ) );
	}

	public function sanitize_duration( mixed $value ): string {
		$clean = trim( sanitize_text_field( $this->scalar_string( $value ) ) );
		if ( '' === $clean ) {
			return '';
		}

		if ( 1 === preg_match( '/^\d{1,2}:\d{2}(?::\d{2})?$/', $clean ) ) {
			return $clean;
		}

		return '';
	}

	public function sanitize_video_url( mixed $value ): string {
		$raw = trim( $this->scalar_string( $value ) );
		if ( '' === $raw ) {
			return '';
		}

		$url = esc_url_raw( $raw, array( 'https' ) );
		if ( '' === $url ) {
			return '';
		}

		$parsed = wp_parse_url( $url );
		if ( ! is_array( $parsed ) || empty( $parsed['host'] ) ) {
			return '';
		}

		$host = strtolower( (string) $parsed['host'] );
		if ( str_starts_with( $host, 'www.' ) ) {
			$host = substr( $host, 4 );
		}

		$allowed_hosts = array( 'youtube.com', 'm.youtube.com', 'youtu.be', 'youtube-nocookie.com', 'vimeo.com', 'player.vimeo.com' );
		if ( ! in_array( $host, $allowed_hosts, true ) ) {
			return '';
		}

		return $url;
	}

	/**
	 * Convert a validated YouTube/Vimeo URL into a safe privacy-enhanced iframe embed URL.
	 */
	public static function embed_url_from_video_url( string $url ): string {
		$trimmed = trim( $url );
		if ( '' === $trimmed ) {
			return '';
		}

		$parsed = wp_parse_url( $trimmed );
		if ( ! is_array( $parsed ) || empty( $parsed['host'] ) ) {
			return '';
		}

		$host = strtolower( (string) $parsed['host'] );
		if ( str_starts_with( $host, 'www.' ) ) {
			$host = substr( $host, 4 );
		}

		$path  = (string) ( $parsed['path'] ?? '' );
		$query = (string) ( $parsed['query'] ?? '' );

		// YouTube formats: watch?v=ID, youtu.be/ID, embed/ID, shorts/ID.
		if ( in_array( $host, array( 'youtube.com', 'm.youtube.com', 'youtube-nocookie.com' ), true ) ) {
			$video_id = '';
			if ( '' !== $query ) {
				$params = array();
				parse_str( $query, $params );
				if ( isset( $params['v'] ) && is_string( $params['v'] ) ) {
					$video_id = $params['v'];
				}
			}
			if ( '' === $video_id && 1 === preg_match( '#^/(?:embed|shorts)/([A-Za-z0-9_-]{6,20})#', $path, $matches ) ) {
				$video_id = $matches[1];
			}
			if ( 1 === preg_match( '/^[A-Za-z0-9_-]{6,20}$/', $video_id ) ) {
				return 'https://www.youtube-nocookie.com/embed/' . $video_id . '?rel=0';
			}
		}

		if ( 'youtu.be' === $host && 1 === preg_match( '#^/([A-Za-z0-9_-]{6,20})#', $path, $matches ) ) {
			return 'https://www.youtube-nocookie.com/embed/' . $matches[1] . '?rel=0';
		}

		// Vimeo formats: vimeo.com/12345678, player.vimeo.com/video/12345678.
		if ( in_array( $host, array( 'vimeo.com', 'player.vimeo.com' ), true )
			&& 1 === preg_match( '#/(?:video/)?(\d{5,15})#', $path, $matches )
		) {
			return 'https://player.vimeo.com/video/' . $matches[1] . '?dnt=1';
		}

		return '';
	}

	/**
	 * @return list<string>
	 */
	public function sanitize_outcomes( mixed $value ): array {
		if ( is_string( $value ) ) {
			$value = preg_split( '/\r\n|\r|\n/', $value ) ?: array();
		}

		if ( ! is_array( $value ) ) {
			return array();
		}

		$items = array();
		foreach ( $value as $line ) {
			$clean = $this->sanitize_text( $line );
			if ( '' === $clean ) {
				continue;
			}
			$items[] = $clean;
		}

		return array_slice( $items, 0, self::MAX_OUTCOMES );
	}

	/**
	 * @return array{
	 *   title: string,
	 *   headline_label: string,
	 *   headline_value: string,
	 *   headline_unit: string,
	 *   headline_pct: string,
	 *   headline_direction: 'up'|'down'|'flat',
	 *   rows: list<array{label: string, value: string, badge: string, direction: 'up'|'down'|'flat'}>,
	 *   note: string
	 * }
	 */
	public function sanitize_example( mixed $value ): array {
		if ( ! is_array( $value ) ) {
			return $this->empty_example();
		}

		$title          = $this->sanitize_text( $value['title'] ?? '' );
		$headline_label = $this->sanitize_text( $value['headline_label'] ?? '' );
		$headline_value = $this->sanitize_text( $value['headline_value'] ?? '' );
		$headline_unit  = $this->sanitize_text( $value['headline_unit'] ?? '' );
		$headline_pct   = $this->sanitize_text( $value['headline_pct'] ?? '' );
		$headline_dir   = $this->sanitize_direction( $value['headline_direction'] ?? 'up' );
		$note           = $this->sanitize_textarea( $value['note'] ?? '' );

		$rows = array();
		if ( isset( $value['rows'] ) && is_array( $value['rows'] ) ) {
			foreach ( $value['rows'] as $row ) {
				if ( ! is_array( $row ) ) {
					continue;
				}
				$label = $this->sanitize_text( $row['label'] ?? '' );
				$val   = $this->sanitize_text( $row['value'] ?? '' );
				$badge = $this->sanitize_text( $row['badge'] ?? '' );
				$dir   = $this->sanitize_direction( $row['direction'] ?? 'flat' );
				if ( '' === $label && '' === $val ) {
					continue;
				}
				$rows[] = array(
					'label'     => $label,
					'value'     => $val,
					'badge'     => $badge,
					'direction' => $dir,
				);
			}
		}

		$rows = array_slice( $rows, 0, self::MAX_EXAMPLE_ROWS );

		if ( '' === $title && '' === $headline_value && array() === $rows ) {
			return $this->empty_example();
		}

		return array(
			'title'              => $title,
			'headline_label'     => $headline_label,
			'headline_value'     => $headline_value,
			'headline_unit'      => $headline_unit,
			'headline_pct'       => $headline_pct,
			'headline_direction' => $headline_dir,
			'rows'               => $rows,
			'note'               => $note,
		);
	}

	/**
	 * @return list<int>
	 */
	public function sanitize_glossary_ids( mixed $value ): array {
		if ( ! is_array( $value ) ) {
			return array();
		}

		$ids = array();
		foreach ( $value as $item ) {
			if ( ! is_scalar( $item ) ) {
				continue;
			}
			$id = (int) $item;
			if ( $id > 0 && ! in_array( $id, $ids, true ) ) {
				$ids[] = $id;
			}
		}

		return array_slice( $ids, 0, self::MAX_GLOSSARY_IDS );
	}

	/**
	 * @return array{
	 *   title: string,
	 *   headline_label: string,
	 *   headline_value: string,
	 *   headline_unit: string,
	 *   headline_pct: string,
	 *   headline_direction: 'up'|'down'|'flat',
	 *   rows: list<array{label: string, value: string, badge: string, direction: 'up'|'down'|'flat'}>,
	 *   note: string
	 * }
	 */
	public function empty_example(): array {
		return array(
			'title'              => '',
			'headline_label'     => '',
			'headline_value'     => '',
			'headline_unit'      => '',
			'headline_pct'       => '',
			'headline_direction' => 'flat',
			'rows'               => array(),
			'note'               => '',
		);
	}

	/**
	 * @return 'up'|'down'|'flat'
	 */
	private function sanitize_direction( mixed $value ): string {
		$raw = strtolower( trim( $this->scalar_string( $value ) ) );

		return in_array( $raw, self::VALID_DIRECTIONS, true ) ? $raw : 'flat';
	}

	/**
	 * @param callable(mixed): int $sanitizer Meta sanitizer.
	 */
	private function register_integer( string $meta_key, callable $sanitizer ): void {
		register_post_meta(
			EditorialModule::GUIDE_POST_TYPE,
			$meta_key,
			array(
				'type'              => 'integer',
				'single'            => true,
				'show_in_rest'      => true,
				'sanitize_callback' => $sanitizer,
				'auth_callback'     => array( $this, 'can_edit' ),
			)
		);
	}

	/**
	 * @param callable(mixed): string $sanitizer Meta sanitizer.
	 */
	private function register_string( string $meta_key, callable $sanitizer ): void {
		register_post_meta(
			EditorialModule::GUIDE_POST_TYPE,
			$meta_key,
			array(
				'type'              => 'string',
				'single'            => true,
				'show_in_rest'      => true,
				'sanitize_callback' => $sanitizer,
				'auth_callback'     => array( $this, 'can_edit' ),
			)
		);
	}

	private function register_outcomes(): void {
		register_post_meta(
			EditorialModule::GUIDE_POST_TYPE,
			self::OUTCOMES,
			array(
				'type'              => 'array',
				'single'            => true,
				'show_in_rest'      => array(
					'schema' => array(
						'type'  => 'array',
						'items' => array( 'type' => 'string' ),
					),
				),
				'sanitize_callback' => array( $this, 'sanitize_outcomes' ),
				'auth_callback'     => array( $this, 'can_edit' ),
			)
		);
	}

	private function register_example(): void {
		register_post_meta(
			EditorialModule::GUIDE_POST_TYPE,
			self::EXAMPLE,
			array(
				'type'              => 'object',
				'single'            => true,
				'show_in_rest'      => array(
					'schema' => array(
						'type'       => 'object',
						'properties' => array(
							'title'              => array( 'type' => 'string' ),
							'headline_label'     => array( 'type' => 'string' ),
							'headline_value'     => array( 'type' => 'string' ),
							'headline_unit'      => array( 'type' => 'string' ),
							'headline_pct'       => array( 'type' => 'string' ),
							'headline_direction' => array( 'type' => 'string' ),
							'note'               => array( 'type' => 'string' ),
							'rows'               => array(
								'type'  => 'array',
								'items' => array(
									'type'       => 'object',
									'properties' => array(
										'label'     => array( 'type' => 'string' ),
										'value'     => array( 'type' => 'string' ),
										'badge'     => array( 'type' => 'string' ),
										'direction' => array( 'type' => 'string' ),
									),
								),
							),
						),
					),
				),
				'sanitize_callback' => array( $this, 'sanitize_example' ),
				'auth_callback'     => array( $this, 'can_edit' ),
			)
		);
	}

	private function register_glossary_ids(): void {
		register_post_meta(
			EditorialModule::GUIDE_POST_TYPE,
			self::GLOSSARY_IDS,
			array(
				'type'              => 'array',
				'single'            => true,
				'show_in_rest'      => array(
					'schema' => array(
						'type'  => 'array',
						'items' => array( 'type' => 'integer' ),
					),
				),
				'sanitize_callback' => array( $this, 'sanitize_glossary_ids' ),
				'auth_callback'     => array( $this, 'can_edit' ),
			)
		);
	}

	private function scalar_string( mixed $value ): string {
		return is_scalar( $value ) ? (string) $value : '';
	}
}
