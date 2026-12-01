<?php
/**
 * Admin meta box for single-analysis details (analyst bio, assets note, and FAQs).
 *
 * @package AlborsaPlatform
 */

declare(strict_types=1);

namespace Alborsa\Platform\Modules\Editorial;

use Alborsa\Platform\Foundation\AuditLog;

defined( 'ABSPATH' ) || exit;

final class AnalysisAdminMetaBox {
	private const NONCE_ACTION = 'alborsa_platform_save_analysis_details';
	private const NONCE_NAME   = 'alborsa_platform_analysis_details_nonce';
	private const FORM_KEY     = 'alborsa_analysis_details';

	public function __construct( private AnalysisMeta $meta ) {
	}

	public function register(): void {
		add_action( 'add_meta_boxes', array( $this, 'add_meta_boxes' ) );
		add_action( 'save_post_' . EditorialModule::ANALYSIS_POST_TYPE, array( $this, 'save' ), 10, 2 );
	}

	public function add_meta_boxes(): void {
		add_meta_box(
			'alborsa-analysis-details',
			__( 'إعدادات صفحة التحليل (الأسئلة الشائعة ونبذة المحلل)', 'alborsa-platform' ),
			array( $this, 'render' ),
			EditorialModule::ANALYSIS_POST_TYPE,
			'normal',
			'default'
		);
	}

	public function render( \WP_Post $post ): void {
		wp_nonce_field( self::NONCE_ACTION, self::NONCE_NAME );

		$assets_note = $this->read_scalar( $post->ID, AnalysisMeta::ASSETS_NOTE );
		$author_bio  = $this->read_scalar( $post->ID, AnalysisMeta::AUTHOR_BIO );
		$raw_faqs    = get_post_meta( $post->ID, AnalysisMeta::FAQS, true );
		$faqs        = is_array( $raw_faqs ) ? array_values( $raw_faqs ) : array();
		$faq_slots   = min( AnalysisMeta::MAX_FAQS, max( 4, count( $faqs ) + 1 ) );

		echo '<p class="description" style="margin-top:0;">' . esc_html__( 'تظهر الأصول المذكورة تلقائياً من صندوق «الأصول والأسواق المرتبطة» الجانبي، وتُعرض الصورة البارزة في أعلى التحليل.', 'alborsa-platform' ) . '</p>';

		printf(
			'<p><label for="%1$s"><strong>%2$s</strong></label><textarea class="widefat" id="%1$s" name="%3$s[%1$s]" rows="2" placeholder="%4$s">%5$s</textarea></p>',
			esc_attr( AnalysisMeta::ASSETS_NOTE ),
			esc_html__( 'ملاحظة تأخر الأسعار في قسم «الأصول المذكورة» (اختياري)', 'alborsa-platform' ),
			esc_attr( self::FORM_KEY ),
			esc_attr__( 'الأسعار متأخرة 15 دقيقة، وموجودة هنا لتكملة التحليل وليس كنصيحة استثمار.', 'alborsa-platform' ),
			esc_textarea( $assets_note )
		);

		printf(
			'<p><label for="%1$s"><strong>%2$s</strong></label><textarea class="widefat" id="%1$s" name="%3$s[%1$s]" rows="2" placeholder="%4$s">%5$s</textarea></p>',
			esc_attr( AnalysisMeta::AUTHOR_BIO ),
			esc_html__( 'نبذة المحلل أسفل التحليل (اختياري — تُستخدم السيرة الذاتية للكاتب افتراضياً)', 'alborsa-platform' ),
			esc_attr( self::FORM_KEY ),
			esc_attr__( 'محللة أسواق تتابع السوق السعودية والنفط منذ عشر سنوات، تكتب في الأرباح والسيولة والبنوك.', 'alborsa-platform' ),
			esc_textarea( $author_bio )
		);

		echo '<h4 style="margin:16px 0 8px;">' . esc_html__( 'أسئلة شائعة (تظهر كأكورديون تفاعلي في صفحة التحليل)', 'alborsa-platform' ) . '</h4>';

		for ( $i = 0; $i < $faq_slots; $i++ ) {
			$row      = is_array( $faqs[ $i ] ?? null ) ? $faqs[ $i ] : array();
			$question = is_scalar( $row['question'] ?? null ) ? (string) $row['question'] : '';
			$answer   = is_scalar( $row['answer'] ?? null ) ? (string) $row['answer'] : '';

			echo '<div style="border:1px solid #dcdcde;border-radius:6px;padding:10px;margin-bottom:8px;background:#fcfcfc;">';
			printf(
				'<p style="margin:0 0 6px;"><label><strong>%1$s</strong><input class="widefat" type="text" name="%2$s[%3$s][%4$d][question]" value="%5$s"></label></p>',
				/* translators: %d: FAQ question number. */
				esc_html( sprintf( __( 'السؤال #%d', 'alborsa-platform' ), $i + 1 ) ),
				esc_attr( self::FORM_KEY ),
				esc_attr( AnalysisMeta::FAQS ),
				(int) $i,
				esc_attr( $question )
			);
			printf(
				'<p style="margin:0;"><label><strong>%1$s</strong><textarea class="widefat" rows="2" name="%2$s[%3$s][%4$d][answer]">%5$s</textarea></label></p>',
				esc_html__( 'الإجابة', 'alborsa-platform' ),
				esc_attr( self::FORM_KEY ),
				esc_attr( AnalysisMeta::FAQS ),
				(int) $i,
				esc_textarea( $answer )
			);
			echo '</div>';
		}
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

		$string_fields = array(
			AnalysisMeta::ASSETS_NOTE => $this->meta->sanitize_textarea( $payload[ AnalysisMeta::ASSETS_NOTE ] ?? '' ),
			AnalysisMeta::AUTHOR_BIO  => $this->meta->sanitize_textarea( $payload[ AnalysisMeta::AUTHOR_BIO ] ?? '' ),
		);

		foreach ( $string_fields as $meta_key => $clean_value ) {
			if ( '' === $clean_value ) {
				delete_post_meta( $post_id, $meta_key );
				continue;
			}

			update_post_meta( $post_id, $meta_key, wp_slash( $clean_value ) );
		}

		$faqs = $this->meta->sanitize_faqs( $payload[ AnalysisMeta::FAQS ] ?? array() );
		if ( array() === $faqs ) {
			delete_post_meta( $post_id, AnalysisMeta::FAQS );
		} else {
			update_post_meta( $post_id, AnalysisMeta::FAQS, wp_slash( $faqs ) );
		}

		( new AuditLog() )->record( 'analysis_details_updated', $post->post_type, $post_id );
	}

	private function read_scalar( int $post_id, string $meta_key ): string {
		$value = get_post_meta( $post_id, $meta_key, true );

		return is_scalar( $value ) ? (string) $value : '';
	}

	private function can_save( int $post_id, \WP_Post $post ): bool {
		if ( EditorialModule::ANALYSIS_POST_TYPE !== $post->post_type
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
