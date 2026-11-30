<?php
/**
 * Static page presentation metadata.
 *
 * @package AlborsaPlatform
 */

declare(strict_types=1);

namespace Alborsa\Platform\Modules\Editorial;

defined( 'ABSPATH' ) || exit;

final class StaticPageMeta {
	public const ENABLED             = 'alb_static_page_layout';
	public const SECTION             = 'alb_static_page_section';
	public const SECTION_ABOUT       = 'about';
	public const SECTION_POLICIES    = 'policies';
	public const SECTION_DISCLOSURES = 'disclosures';
	public const DEFAULT_SECTION     = self::SECTION_ABOUT;

	private const SECTION_KEYS = array(
		self::SECTION_ABOUT,
		self::SECTION_POLICIES,
		self::SECTION_DISCLOSURES,
	);

	public function register(): void {
		register_post_meta(
			'page',
			self::ENABLED,
			array(
				'type'              => 'boolean',
				'single'            => true,
				'default'           => false,
				'show_in_rest'      => true,
				'sanitize_callback' => array( $this, 'sanitize_boolean' ),
				'auth_callback'     => array( $this, 'can_edit' ),
			)
		);

		register_post_meta(
			'page',
			self::SECTION,
			array(
				'type'              => 'string',
				'single'            => true,
				'default'           => self::DEFAULT_SECTION,
				'show_in_rest'      => array(
					'schema' => array(
						'type' => 'string',
						'enum' => self::SECTION_KEYS,
					),
				),
				'sanitize_callback' => array( $this, 'sanitize_section' ),
				'auth_callback'     => array( $this, 'can_edit' ),
			)
		);
	}

	/**
	 * Ordered static-page sidebar sections and their display labels.
	 *
	 * @return array<string, string>
	 */
	public static function sections(): array {
		return array(
			self::SECTION_ABOUT       => __( 'عن البورصة', 'alborsa-platform' ),
			self::SECTION_POLICIES    => __( 'سياساتنا', 'alborsa-platform' ),
			self::SECTION_DISCLOSURES => __( 'الإفصاحات', 'alborsa-platform' ),
		);
	}

	public function sanitize_boolean( mixed $raw_value ): bool {
		return in_array( $raw_value, array( true, 1, '1', 'true', 'on' ), true );
	}

	public function sanitize_section( mixed $raw_value ): string {
		if ( ! is_string( $raw_value ) ) {
			return self::DEFAULT_SECTION;
		}

		$normalized = strtolower( trim( $raw_value ) );

		return in_array( $normalized, self::SECTION_KEYS, true ) ? $normalized : self::DEFAULT_SECTION;
	}

	public function can_edit( bool $allowed, string $meta_key, int $post_id ): bool {
		unset( $allowed, $meta_key );

		return current_user_can( 'edit_post', $post_id );
	}

	public function is_enabled( int $post_id ): bool {
		return $post_id > 0 && $this->sanitize_boolean( get_post_meta( $post_id, self::ENABLED, true ) );
	}

	public function section( int $post_id ): string {
		if ( $post_id <= 0 ) {
			return self::DEFAULT_SECTION;
		}

		return $this->sanitize_section( get_post_meta( $post_id, self::SECTION, true ) );
	}
}
