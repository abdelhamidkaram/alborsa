<?php
/**
 * Admin meta box for glossary terms (alb_glossary).
 *
 * @package AlborsaPlatform
 */

declare(strict_types=1);

namespace Alborsa\Platform\Modules\Education;

use Alborsa\Platform\Foundation\AuditLog;

defined( 'ABSPATH' ) || exit;

final class GlossaryAdminMetaBox {
	private const NONCE_ACTION = 'alborsa_platform_save_glossary_details';
	private const NONCE_NAME   = 'alborsa_platform_glossary_details_nonce';
	private const FORM_KEY     = 'alborsa_glossary_details';

	public function __construct( private GlossaryMeta $meta ) {
	}

	public function register(): void {
		add_action( 'add_meta_boxes', array( $this, 'add_meta_boxes' ) );
		add_action( 'save_post_' . EducationModule::GLOSSARY_POST_TYPE, array( $this, 'save' ), 10, 2 );
	}

	public function add_meta_boxes(): void {
		add_meta_box(
			'alborsa-glossary-details',
			__( 'بيانات المصطلح المالي', 'alborsa-platform' ),
			array( $this, 'render' ),
			EducationModule::GLOSSARY_POST_TYPE,
			'normal',
			'high'
		);
	}

	public function render( \WP_Post $post ): void {
		wp_nonce_field( self::NONCE_ACTION, self::NONCE_NAME );

		$en_term = $this->read_scalar( $post->ID, GlossaryMeta::EN_TERM );
		$letter  = $this->read_scalar( $post->ID, GlossaryMeta::LETTER );

		echo '<p class="description" style="margin-top:0;">' . esc_html__( 'أدخل اسم المصطلح بالعربية في العنوان الرئيسي، والتعريف المختصر في المقتطف أو محتوى المقال.', 'alborsa-platform' ) . '</p>';

		printf(
			'<p><label for="%1$s"><strong>%2$s</strong></label><input class="widefat" type="text" dir="ltr" id="%1$s" name="%3$s[%1$s]" value="%4$s" placeholder="Buy Order / Stock / IPO"></p>',
			esc_attr( GlossaryMeta::EN_TERM ),
			esc_html__( 'المقابل الإنجليزي', 'alborsa-platform' ),
			esc_attr( self::FORM_KEY ),
			esc_attr( $en_term )
		);

		printf(
			'<p><label for="%1$s"><strong>%2$s</strong></label><input class="small-text" type="text" maxlength="2" id="%1$s" name="%3$s[%1$s]" value="%4$s" placeholder="%5$s"><span class="description" style="margin-inline-start:8px;">%6$s</span></p>',
			esc_attr( GlossaryMeta::LETTER ),
			esc_html__( 'حرف التصنيف (اختياري)', 'alborsa-platform' ),
			esc_attr( self::FORM_KEY ),
			esc_attr( $letter ),
			esc_attr( GlossaryMeta::normalize_letter( $post->post_title ) ),
			esc_html__( 'يُشتق تلقائياً من أول حرف في العنوان العربي عند تركه فارغاً.', 'alborsa-platform' )
		);
	}

	public function save( int $post_id, \WP_Post $post ): void {
		if ( ! $this->can_save( $post_id, $post ) ) {
			return;
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Missing,WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- can_save() verifies the nonce; every field is sanitized below.
		$payload = wp_unslash( $_POST[ self::FORM_KEY ] );
		if ( ! is_array( $payload ) ) {
			return;
		}

		$fields = array(
			GlossaryMeta::EN_TERM => $this->meta->sanitize_en_term( $payload[ GlossaryMeta::EN_TERM ] ?? '' ),
			GlossaryMeta::LETTER  => $this->meta->sanitize_letter( $payload[ GlossaryMeta::LETTER ] ?? '' ),
		);

		foreach ( $fields as $meta_key => $clean_value ) {
			if ( '' === $clean_value ) {
				delete_post_meta( $post_id, $meta_key );
				continue;
			}

			update_post_meta( $post_id, $meta_key, wp_slash( $clean_value ) );
		}

		( new AuditLog() )->record( 'glossary_details_updated', $post->post_type, $post_id );
	}

	private function read_scalar( int $post_id, string $meta_key ): string {
		$value = get_post_meta( $post_id, $meta_key, true );

		return is_scalar( $value ) ? (string) $value : '';
	}

	private function can_save( int $post_id, \WP_Post $post ): bool {
		if ( EducationModule::GLOSSARY_POST_TYPE !== $post->post_type
			|| ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE )
			|| ! current_user_can( 'edit_post', $post_id )
			|| ! isset( $_POST[ self::NONCE_NAME ], $_POST[ self::FORM_KEY ] )
		) {
			return false;
		}

		$nonce = sanitize_text_field( wp_unslash( (string) $_POST[ self::NONCE_NAME ] ) );

		return (bool) wp_verify_nonce( $nonce, self::NONCE_ACTION );
	}
}
