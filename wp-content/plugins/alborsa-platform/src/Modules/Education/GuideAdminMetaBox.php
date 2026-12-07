<?php
/**
 * Admin meta boxes for Education lessons (alb_guide).
 *
 * Organizes lesson configuration into three Arabic meta boxes:
 * 1) Lesson settings & learning outcomes
 * 2) Numerical example card
 * 3) Linked glossary terms & explanatory video
 *
 * @package AlborsaPlatform
 */

declare(strict_types=1);

namespace Alborsa\Platform\Modules\Education;

use Alborsa\Platform\Foundation\AuditLog;
use Alborsa\Platform\Modules\Editorial\EditorialModule;

defined( 'ABSPATH' ) || exit;

final class GuideAdminMetaBox {
	private const NONCE_ACTION = 'alborsa_platform_save_guide_details';
	private const NONCE_NAME   = 'alborsa_platform_guide_details_nonce';
	private const FORM_KEY     = 'alborsa_guide_details';

	public function __construct( private GuideMeta $meta ) {
	}

	public function register(): void {
		add_action( 'add_meta_boxes', array( $this, 'add_meta_boxes' ) );
		add_action( 'save_post_' . EditorialModule::GUIDE_POST_TYPE, array( $this, 'save' ), 10, 2 );
	}

	public function add_meta_boxes(): void {
		add_meta_box(
			'alborsa-guide-overview',
			__( 'إعدادات الدرس وأهداف التعلم', 'alborsa-platform' ),
			array( $this, 'render_overview' ),
			EditorialModule::GUIDE_POST_TYPE,
			'normal',
			'high'
		);

		add_meta_box(
			'alborsa-guide-example',
			__( 'بطاقة «مثال بالأرقام»', 'alborsa-platform' ),
			array( $this, 'render_example' ),
			EditorialModule::GUIDE_POST_TYPE,
			'normal',
			'default'
		);

		add_meta_box(
			'alborsa-guide-media-glossary',
			__( 'مصطلحات الدرس وفيديو الشرح', 'alborsa-platform' ),
			array( $this, 'render_media_glossary' ),
			EditorialModule::GUIDE_POST_TYPE,
			'normal',
			'default'
		);
	}

	public function render_overview( \WP_Post $post ): void {
		wp_nonce_field( self::NONCE_ACTION, self::NONCE_NAME );

		$order        = (int) get_post_meta( $post->ID, GuideMeta::ORDER, true );
		$read_minutes = (int) get_post_meta( $post->ID, GuideMeta::READ_MINUTES, true );
		$summary      = $this->read_scalar( $post->ID, GuideMeta::SUMMARY );
		$outcomes_raw = get_post_meta( $post->ID, GuideMeta::OUTCOMES, true );
		$outcomes     = is_array( $outcomes_raw ) ? implode( "\n", array_map( 'strval', $outcomes_raw ) ) : '';

		echo '<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:12px;margin-bottom:12px;">';
		printf(
			'<p style="margin:0;"><label for="%1$s"><strong>%2$s</strong></label><input class="widefat" type="number" min="0" max="9999" id="%1$s" name="%3$s[%1$s]" value="%4$d"></p>',
			esc_attr( GuideMeta::ORDER ),
			esc_html__( 'ترتيب الدرس في المسار', 'alborsa-platform' ),
			esc_attr( self::FORM_KEY ),
			(int) $order
		);
		printf(
			'<p style="margin:0;"><label for="%1$s"><strong>%2$s</strong></label><input class="widefat" type="number" min="0" max="600" id="%1$s" name="%3$s[%1$s]" value="%4$d"></p>',
			esc_attr( GuideMeta::READ_MINUTES ),
			esc_html__( 'مدة القراءة (بالدقائق)', 'alborsa-platform' ),
			esc_attr( self::FORM_KEY ),
			(int) $read_minutes
		);
		echo '</div>';

		printf(
			'<p><label for="%1$s"><strong>%2$s</strong></label><textarea class="widefat" rows="2" id="%1$s" name="%3$s[%1$s]" placeholder="%4$s">%5$s</textarea></p>',
			esc_attr( GuideMeta::SUMMARY ),
			esc_html__( 'وصف مختصر لبطاقة الدرس في المسار (اختياري)', 'alborsa-platform' ),
			esc_attr( self::FORM_KEY ),
			esc_attr__( 'الحصة والتوزيعات، ومثال بالأرقام من السوق السعودي.', 'alborsa-platform' ),
			esc_textarea( $summary )
		);

		printf(
			'<p><label for="%1$s"><strong>%2$s</strong></label><textarea class="widefat" rows="4" id="%1$s" name="%3$s[%1$s]" placeholder="%4$s">%5$s</textarea><span class="description">%6$s</span></p>',
			esc_attr( GuideMeta::OUTCOMES ),
			esc_html__( 'بعد هذا الدرس ستعرف (سطر لكل نقطة)', 'alborsa-platform' ),
			esc_attr( self::FORM_KEY ),
			esc_attr__( "ماذا تملك حين تشتري سهماً\nمن أين يأتي الربح ومن أين تأتي الخسارة\nكيف تحسب ربح صفقة بسيطة", 'alborsa-platform' ),
			esc_textarea( $outcomes ),
			esc_html__( 'يظهر هذا الصندوق أعلى محتوى الدرس حتى 8 نقاط.', 'alborsa-platform' )
		);
	}

	public function render_example( \WP_Post $post ): void {
		$example = $this->meta->sanitize_example( get_post_meta( $post->ID, GuideMeta::EXAMPLE, true ) );
		$rows    = $example['rows'];
		$slots   = min( GuideMeta::MAX_EXAMPLE_ROWS, max( 3, count( $rows ) + 1 ) );

		echo '<p class="description" style="margin-top:0;">' . esc_html__( 'اترك الحقول فارغة إذا كان الدرس لا يحتوي على بطاقة مثال رقمي.', 'alborsa-platform' ) . '</p>';

		printf(
			'<p><label><strong>%1$s</strong><input class="widefat" type="text" name="%2$s[%3$s][title]" value="%4$s" placeholder="%5$s"></label></p>',
			esc_html__( 'عنوان المثال', 'alborsa-platform' ),
			esc_attr( self::FORM_KEY ),
			esc_attr( GuideMeta::EXAMPLE ),
			esc_attr( $example['title'] ),
			esc_attr__( 'مثال: 100 سهم بسعر 20 ريالاً', 'alborsa-platform' )
		);

		echo '<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(160px,1fr));gap:10px;margin-bottom:12px;">';
		printf(
			'<p style="margin:0;"><label><strong>%1$s</strong><input class="widefat" type="text" name="%2$s[%3$s][headline_label]" value="%4$s" placeholder="%5$s"></label></p>',
			esc_html__( 'تسمية النتيجة الرئيسية', 'alborsa-platform' ),
			esc_attr( self::FORM_KEY ),
			esc_attr( GuideMeta::EXAMPLE ),
			esc_attr( $example['headline_label'] ),
			esc_attr__( 'إجمالي الربح بعد شهر', 'alborsa-platform' )
		);
		printf(
			'<p style="margin:0;"><label><strong>%1$s</strong><input class="widefat" type="text" dir="ltr" name="%2$s[%3$s][headline_value]" value="%4$s" placeholder="+250"></label></p>',
			esc_html__( 'القيمة البارزة', 'alborsa-platform' ),
			esc_attr( self::FORM_KEY ),
			esc_attr( GuideMeta::EXAMPLE ),
			esc_attr( $example['headline_value'] )
		);
		printf(
			'<p style="margin:0;"><label><strong>%1$s</strong><input class="widefat" type="text" name="%2$s[%3$s][headline_unit]" value="%4$s" placeholder="%5$s"></label></p>',
			esc_html__( 'الوحدة / العملة', 'alborsa-platform' ),
			esc_attr( self::FORM_KEY ),
			esc_attr( GuideMeta::EXAMPLE ),
			esc_attr( $example['headline_unit'] ),
			esc_attr__( 'ر.س', 'alborsa-platform' )
		);
		printf(
			'<p style="margin:0;"><label><strong>%1$s</strong><input class="widefat" type="text" dir="ltr" name="%2$s[%3$s][headline_pct]" value="%4$s" placeholder="+12.50%%"></label></p>',
			esc_html__( 'النسبة المئوية', 'alborsa-platform' ),
			esc_attr( self::FORM_KEY ),
			esc_attr( GuideMeta::EXAMPLE ),
			esc_attr( $example['headline_pct'] )
		);
		echo '<p style="margin:0;"><label><strong>' . esc_html__( 'اتجاه النتيجة', 'alborsa-platform' ) . '</strong>';
		printf(
			'<select class="widefat" name="%1$s[%2$s][headline_direction]">',
			esc_attr( self::FORM_KEY ),
			esc_attr( GuideMeta::EXAMPLE )
		);
		$this->render_direction_options( $example['headline_direction'] );
		echo '</select></label></p>';
		echo '</div>';

		echo '<h4 style="margin:12px 0 8px;">' . esc_html__( 'صفوف التفصيل', 'alborsa-platform' ) . '</h4>';
		for ( $i = 0; $i < $slots; $i++ ) {
			$row = $rows[ $i ] ?? array(
				'label'     => '',
				'value'     => '',
				'badge'     => '',
				'direction' => 'flat',
			);
			echo '<div style="display:grid;grid-template-columns:2fr 1.2fr 1fr 110px;gap:8px;margin-bottom:8px;align-items:center;">';
			printf(
				'<input class="widefat" type="text" name="%1$s[%2$s][rows][%3$d][label]" value="%4$s" placeholder="%5$s">',
				esc_attr( self::FORM_KEY ),
				esc_attr( GuideMeta::EXAMPLE ),
				(int) $i,
				esc_attr( $row['label'] ),
				esc_attr__( 'البند (مثل: تكلفة الشراء)', 'alborsa-platform' )
			);
			printf(
				'<input class="widefat" type="text" name="%1$s[%2$s][rows][%3$d][value]" value="%4$s" placeholder="%5$s">',
				esc_attr( self::FORM_KEY ),
				esc_attr( GuideMeta::EXAMPLE ),
				(int) $i,
				esc_attr( $row['value'] ),
				esc_attr__( 'القيمة (مثل: 2,000 ر.س)', 'alborsa-platform' )
			);
			printf(
				'<input class="widefat" type="text" dir="ltr" name="%1$s[%2$s][rows][%3$d][badge]" value="%4$s" placeholder="+10.00%%">',
				esc_attr( self::FORM_KEY ),
				esc_attr( GuideMeta::EXAMPLE ),
				(int) $i,
				esc_attr( $row['badge'] )
			);
			printf(
				'<select class="widefat" name="%1$s[%2$s][rows][%3$d][direction]">',
				esc_attr( self::FORM_KEY ),
				esc_attr( GuideMeta::EXAMPLE ),
				(int) $i
			);
			$this->render_direction_options( $row['direction'] );
			echo '</select>';
			echo '</div>';
		}

		printf(
			'<p><label><strong>%1$s</strong><input class="widefat" type="text" name="%2$s[%3$s][note]" value="%4$s" placeholder="%5$s"></label></p>',
			esc_html__( 'ملاحظة أسفل المثال', 'alborsa-platform' ),
			esc_attr( self::FORM_KEY ),
			esc_attr( GuideMeta::EXAMPLE ),
			esc_attr( $example['note'] ),
			esc_attr__( 'الأرقام للتوضيح فقط ولا تشمل عمولة الوسيط.', 'alborsa-platform' )
		);
	}

	public function render_media_glossary( \WP_Post $post ): void {
		$selected_ids   = $this->meta->sanitize_glossary_ids( get_post_meta( $post->ID, GuideMeta::GLOSSARY_IDS, true ) );
		$video_url      = $this->read_scalar( $post->ID, GuideMeta::VIDEO_URL );
		$video_title    = $this->read_scalar( $post->ID, GuideMeta::VIDEO_TITLE );
		$video_duration = $this->read_scalar( $post->ID, GuideMeta::VIDEO_DURATION );
		$video_minutes  = (int) get_post_meta( $post->ID, GuideMeta::VIDEO_MINUTES, true );
		$video_caption  = $this->read_scalar( $post->ID, GuideMeta::VIDEO_CAPTION );

		$glossary_posts = get_posts(
			array(
				'post_type'              => EducationModule::GLOSSARY_POST_TYPE,
				'post_status'            => array( 'publish', 'draft' ),
				'posts_per_page'         => 150,
				'orderby'                => 'title',
				'order'                  => 'ASC',
				'no_found_rows'          => true,
				'update_post_meta_cache' => true,
				'update_post_term_cache' => false,
			)
		);

		echo '<h4 style="margin-top:0;">' . esc_html__( 'مصطلحات الدرس المرتبطة (من المسرد)', 'alborsa-platform' ) . '</h4>';
		if ( array() === $glossary_posts ) {
			echo '<p class="description">' . esc_html__( 'لا توجد مصطلحات بعد. أضف مصطلحات من قائمة «مسرد المصطلحات» لربطها بالدروس.', 'alborsa-platform' ) . '</p>';
		} else {
			echo '<div style="max-height:180px;overflow-y:auto;border:1px solid #dcdcde;border-radius:6px;padding:10px;background:#fcfcfc;display:grid;grid-template-columns:repeat(auto-fill,minmax(220px,1fr));gap:6px;margin-bottom:16px;">';
			foreach ( $glossary_posts as $term_post ) {
				if ( ! $term_post instanceof \WP_Post ) {
					continue;
				}
				$en_term = $this->read_scalar( $term_post->ID, GlossaryMeta::EN_TERM );
				$checked = in_array( $term_post->ID, $selected_ids, true ) ? ' checked' : '';
				printf(
					'<label style="display:flex;align-items:center;gap:6px;"><input type="checkbox" name="%1$s[%2$s][]" value="%3$d"%4$s><span>%5$s%6$s</span></label>',
					esc_attr( self::FORM_KEY ),
					esc_attr( GuideMeta::GLOSSARY_IDS ),
					(int) $term_post->ID,
					$checked, // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed literal ' checked' or ''.
					esc_html( $term_post->post_title ),
					'' !== $en_term ? ' <small style="color:#646970;">(' . esc_html( $en_term ) . ')</small>' : ''
				);
			}
			echo '</div>';
		}

		echo '<h4 style="margin:12px 0 8px;">' . esc_html__( 'فيديو الشرح (يظهر في الدرس وفي قسم الفيديوهات بصفحة التعليم)', 'alborsa-platform' ) . '</h4>';
		printf(
			'<p><label for="%1$s"><strong>%2$s</strong></label><input class="widefat" type="url" dir="ltr" id="%1$s" name="%3$s[%1$s]" value="%4$s" placeholder="https://www.youtube.com/watch?v=..."></p>',
			esc_attr( GuideMeta::VIDEO_URL ),
			esc_html__( 'رابط فيديو YouTube أو Vimeo (HTTPS)', 'alborsa-platform' ),
			esc_attr( self::FORM_KEY ),
			esc_attr( $video_url )
		);

		echo '<div style="display:grid;grid-template-columns:2fr 1fr 1fr;gap:10px;margin-bottom:12px;">';
		printf(
			'<p style="margin:0;"><label for="%1$s"><strong>%2$s</strong></label><input class="widefat" type="text" id="%1$s" name="%3$s[%1$s]" value="%4$s" placeholder="%5$s"></p>',
			esc_attr( GuideMeta::VIDEO_TITLE ),
			esc_html__( 'عنوان بطاقة الفيديو (اختياري)', 'alborsa-platform' ),
			esc_attr( self::FORM_KEY ),
			esc_attr( $video_title ),
			esc_attr__( 'ما هو السهم في 4 دقائق', 'alborsa-platform' )
		);
		printf(
			'<p style="margin:0;"><label for="%1$s"><strong>%2$s</strong></label><input class="widefat" type="text" dir="ltr" id="%1$s" name="%3$s[%1$s]" value="%4$s" placeholder="4:12"></p>',
			esc_attr( GuideMeta::VIDEO_DURATION ),
			esc_html__( 'المدة المعروضة (مثل 4:12)', 'alborsa-platform' ),
			esc_attr( self::FORM_KEY ),
			esc_attr( $video_duration )
		);
		printf(
			'<p style="margin:0;"><label for="%1$s"><strong>%2$s</strong></label><input class="widefat" type="number" min="0" max="600" id="%1$s" name="%3$s[%1$s]" value="%4$d"></p>',
			esc_attr( GuideMeta::VIDEO_MINUTES ),
			esc_html__( 'مدة الفيديو (دقائق)', 'alborsa-platform' ),
			esc_attr( self::FORM_KEY ),
			(int) $video_minutes
		);
		echo '</div>';

		printf(
			'<p style="margin-bottom:0;"><label for="%1$s"><strong>%2$s</strong></label><textarea class="widefat" rows="2" id="%1$s" name="%3$s[%1$s]" placeholder="%4$s">%5$s</textarea></p>',
			esc_attr( GuideMeta::VIDEO_CAPTION ),
			esc_html__( 'تعليق أسفل مشغل الفيديو (اختياري)', 'alborsa-platform' ),
			esc_attr( self::FORM_KEY ),
			esc_attr__( 'فيديو عربي من قناة البورصة على يوتيوب. يشرح الفكرة نفسها بالرسم والأمثلة.', 'alborsa-platform' ),
			esc_textarea( $video_caption )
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

		$int_fields = array(
			GuideMeta::ORDER         => $this->meta->sanitize_order( $payload[ GuideMeta::ORDER ] ?? 0 ),
			GuideMeta::READ_MINUTES  => $this->meta->sanitize_minutes( $payload[ GuideMeta::READ_MINUTES ] ?? 0 ),
			GuideMeta::VIDEO_MINUTES => $this->meta->sanitize_minutes( $payload[ GuideMeta::VIDEO_MINUTES ] ?? 0 ),
		);

		foreach ( $int_fields as $meta_key => $clean_int ) {
			if ( 0 === $clean_int ) {
				delete_post_meta( $post_id, $meta_key );
			} else {
				update_post_meta( $post_id, $meta_key, $clean_int );
			}
		}

		$string_fields = array(
			GuideMeta::SUMMARY        => $this->meta->sanitize_textarea( $payload[ GuideMeta::SUMMARY ] ?? '' ),
			GuideMeta::VIDEO_URL      => $this->meta->sanitize_video_url( $payload[ GuideMeta::VIDEO_URL ] ?? '' ),
			GuideMeta::VIDEO_TITLE    => $this->meta->sanitize_text( $payload[ GuideMeta::VIDEO_TITLE ] ?? '' ),
			GuideMeta::VIDEO_DURATION => $this->meta->sanitize_duration( $payload[ GuideMeta::VIDEO_DURATION ] ?? '' ),
			GuideMeta::VIDEO_CAPTION  => $this->meta->sanitize_textarea( $payload[ GuideMeta::VIDEO_CAPTION ] ?? '' ),
		);

		foreach ( $string_fields as $meta_key => $clean_value ) {
			if ( '' === $clean_value ) {
				delete_post_meta( $post_id, $meta_key );
			} else {
				update_post_meta( $post_id, $meta_key, wp_slash( $clean_value ) );
			}
		}

		$outcomes = $this->meta->sanitize_outcomes( $payload[ GuideMeta::OUTCOMES ] ?? array() );
		if ( array() === $outcomes ) {
			delete_post_meta( $post_id, GuideMeta::OUTCOMES );
		} else {
			update_post_meta( $post_id, GuideMeta::OUTCOMES, wp_slash( $outcomes ) );
		}

		$example = $this->meta->sanitize_example( $payload[ GuideMeta::EXAMPLE ] ?? array() );
		if ( '' === $example['title'] && '' === $example['headline_value'] && array() === $example['rows'] ) {
			delete_post_meta( $post_id, GuideMeta::EXAMPLE );
		} else {
			update_post_meta( $post_id, GuideMeta::EXAMPLE, wp_slash( $example ) );
		}

		$glossary_ids = $this->meta->sanitize_glossary_ids( $payload[ GuideMeta::GLOSSARY_IDS ] ?? array() );
		if ( array() === $glossary_ids ) {
			delete_post_meta( $post_id, GuideMeta::GLOSSARY_IDS );
		} else {
			update_post_meta( $post_id, GuideMeta::GLOSSARY_IDS, $glossary_ids );
		}

		( new AuditLog() )->record( 'guide_details_updated', $post->post_type, $post_id );
	}

	private function render_direction_options( string $selected ): void {
		$options = array(
			'up'   => __( 'إيجابي (أخضر)', 'alborsa-platform' ),
			'down' => __( 'سلبي (أحمر)', 'alborsa-platform' ),
			'flat' => __( 'محايد', 'alborsa-platform' ),
		);

		foreach ( $options as $value => $label ) {
			printf(
				'<option value="%1$s"%2$s>%3$s</option>',
				esc_attr( $value ),
				selected( $selected, $value, false ),
				esc_html( $label )
			);
		}
	}

	private function read_scalar( int $post_id, string $meta_key ): string {
		$value = get_post_meta( $post_id, $meta_key, true );

		return is_scalar( $value ) ? (string) $value : '';
	}

	private function can_save( int $post_id, \WP_Post $post ): bool {
		if ( EditorialModule::GUIDE_POST_TYPE !== $post->post_type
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
