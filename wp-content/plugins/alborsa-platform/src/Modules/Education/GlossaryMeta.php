<?php
/**
 * Metadata registration and sanitization for glossary terms (alb_glossary).
 *
 * @package AlborsaPlatform
 */

declare(strict_types=1);

namespace Alborsa\Platform\Modules\Education;

defined( 'ABSPATH' ) || exit;

final class GlossaryMeta {
	public const EN_TERM = 'alb_glossary_en_term';
	public const LETTER  = 'alb_glossary_letter';

	private const ALEF_VARIANTS = array( 'إ', 'آ', 'ٱ', 'ا' );

	public function register(): void {
		$this->register_string( self::EN_TERM, array( $this, 'sanitize_en_term' ) );
		$this->register_string( self::LETTER, array( $this, 'sanitize_letter' ) );
	}

	public function can_edit( bool $allowed, string $meta_key, int $post_id ): bool {
		unset( $allowed, $meta_key );

		return current_user_can( 'edit_post', $post_id );
	}

	public function sanitize_en_term( mixed $value ): string {
		$clean = sanitize_text_field( $this->scalar_string( $value ) );

		return function_exists( 'mb_substr' ) ? (string) mb_substr( $clean, 0, 120, 'UTF-8' ) : substr( $clean, 0, 120 );
	}

	public function sanitize_letter( mixed $value ): string {
		$clean = trim( sanitize_text_field( $this->scalar_string( $value ) ) );
		if ( '' === $clean ) {
			return '';
		}

		return self::normalize_letter( $clean );
	}

	/**
	 * Derive the normalized single grouping letter from a title or custom letter.
	 */
	public static function normalize_letter( string $text ): string {
		$trimmed = trim( wp_strip_all_tags( $text ) );
		if ( '' === $trimmed ) {
			return '';
		}

		$first = function_exists( 'mb_substr' )
			? (string) mb_substr( $trimmed, 0, 1, 'UTF-8' )
			: substr( $trimmed, 0, 1 );

		if ( in_array( $first, self::ALEF_VARIANTS, true ) ) {
			return 'أ';
		}

		if ( 'ة' === $first ) {
			return 'ت';
		}

		if ( 'ى' === $first ) {
			return 'ي';
		}

		return function_exists( 'mb_strtoupper' )
			? (string) mb_strtoupper( $first, 'UTF-8' )
			: strtoupper( $first );
	}

	/**
	 * @param callable(mixed): string $sanitizer Meta sanitizer.
	 */
	private function register_string( string $meta_key, callable $sanitizer ): void {
		register_post_meta(
			EducationModule::GLOSSARY_POST_TYPE,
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

	private function scalar_string( mixed $value ): string {
		return is_scalar( $value ) ? (string) $value : '';
	}
}
