<?php
/**
 * Analysis-specific metadata registration and sanitization for alb_analysis.
 *
 * Supports the Figma single-analysis contract (mentioned-assets delay caption,
 * analyst bio override, and FAQ accordion).
 *
 * @package AlborsaPlatform
 */

declare(strict_types=1);

namespace Alborsa\Platform\Modules\Editorial;

defined( 'ABSPATH' ) || exit;

final class AnalysisMeta {
	public const FAQS        = 'alb_analysis_faqs';
	public const ASSETS_NOTE = 'alb_analysis_assets_note';
	public const AUTHOR_BIO  = 'alb_analysis_author_bio';

	public const MAX_FAQS = 12;

	public function register(): void {
		$this->register_string( self::ASSETS_NOTE, array( $this, 'sanitize_textarea' ) );
		$this->register_string( self::AUTHOR_BIO, array( $this, 'sanitize_textarea' ) );
		$this->register_faqs();
	}

	public function can_edit( bool $allowed, string $meta_key, int $post_id ): bool {
		unset( $allowed, $meta_key );

		return current_user_can( 'edit_post', $post_id );
	}

	public function sanitize_text( mixed $value ): string {
		return sanitize_text_field( $this->scalar_string( $value ) );
	}

	public function sanitize_textarea( mixed $value ): string {
		return sanitize_textarea_field( $this->scalar_string( $value ) );
	}

	/**
	 * @return list<array{question: string, answer: string}>
	 */
	public function sanitize_faqs( mixed $value ): array {
		if ( ! is_array( $value ) ) {
			return array();
		}

		$items = array();
		foreach ( $value as $row ) {
			if ( ! is_array( $row ) ) {
				continue;
			}

			$question = $this->sanitize_text( $row['question'] ?? '' );
			$answer   = $this->sanitize_textarea( $row['answer'] ?? '' );
			if ( '' === $question || '' === $answer ) {
				continue;
			}

			$items[] = array(
				'question' => $question,
				'answer'   => $answer,
			);
		}

		return array_slice( $items, 0, self::MAX_FAQS );
	}

	/**
	 * @param callable(mixed): string $sanitizer Meta sanitizer.
	 */
	private function register_string( string $meta_key, callable $sanitizer ): void {
		register_post_meta(
			EditorialModule::ANALYSIS_POST_TYPE,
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

	private function register_faqs(): void {
		register_post_meta(
			EditorialModule::ANALYSIS_POST_TYPE,
			self::FAQS,
			array(
				'type'              => 'array',
				'single'            => true,
				'show_in_rest'      => array(
					'schema' => array(
						'type'  => 'array',
						'items' => array(
							'type'       => 'object',
							'properties' => array(
								'question' => array( 'type' => 'string' ),
								'answer'   => array( 'type' => 'string' ),
							),
						),
					),
				),
				'sanitize_callback' => array( $this, 'sanitize_faqs' ),
				'auth_callback'     => array( $this, 'can_edit' ),
			)
		);
	}

	private function scalar_string( mixed $value ): string {
		return is_scalar( $value ) ? (string) $value : '';
	}
}
