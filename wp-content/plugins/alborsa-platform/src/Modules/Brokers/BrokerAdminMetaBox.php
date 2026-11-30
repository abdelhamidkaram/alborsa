<?php
/**
 * Organized broker profile, scoring, fees, platforms, support, licenses, and reviewer meta boxes.
 *
 * @package AlborsaPlatform
 */

declare(strict_types=1);

namespace Alborsa\Platform\Modules\Brokers;

use Alborsa\Platform\Foundation\AuditLog;

defined( 'ABSPATH' ) || exit;

final class BrokerAdminMetaBox {
	private const NONCE_ACTION = 'alborsa_platform_save_broker_profile';
	private const NONCE_NAME   = 'alborsa_platform_broker_nonce';
	private const FORM_KEY     = 'alborsa_broker';

	public function __construct( private BrokerMeta $meta ) {
	}

	public function register(): void {
		add_action( 'add_meta_boxes', array( $this, 'add_meta_box' ) );
		add_action( 'save_post_' . BrokersModule::POST_TYPE, array( $this, 'save' ), 10, 2 );
	}

	public function add_meta_box(): void {
		add_meta_box(
			'alborsa-broker-summary',
			__( '1. بطاقة الوسيط وتقييم فريق البورصة', 'alborsa-platform' ),
			array( $this, 'render_summary_box' ),
			BrokersModule::POST_TYPE,
			'normal',
			'high'
		);

		add_meta_box(
			'alborsa-broker-fees-pros',
			__( '2. الرسوم والحد الأدنى والمميزات والعيوب', 'alborsa-platform' ),
			array( $this, 'render_fees_pros_box' ),
			BrokersModule::POST_TYPE,
			'normal',
			'default'
		);

		add_meta_box(
			'alborsa-broker-platforms-support',
			__( '3. المنصات والإيداع والسحب والدعم العربي', 'alborsa-platform' ),
			array( $this, 'render_platforms_support_box' ),
			BrokersModule::POST_TYPE,
			'normal',
			'default'
		);

		add_meta_box(
			'alborsa-broker-licenses',
			__( '4. التنظيم والتراخيص الرقابية', 'alborsa-platform' ),
			array( $this, 'render_licenses_box' ),
			BrokersModule::POST_TYPE,
			'normal',
			'default'
		);

		add_meta_box(
			'alborsa-broker-reviewer-faq',
			__( '5. عن المراجع والأسئلة الشائعة', 'alborsa-platform' ),
			array( $this, 'render_reviewer_faq_box' ),
			BrokersModule::POST_TYPE,
			'normal',
			'default'
		);
	}

	public function render_summary_box( \WP_Post $broker ): void {
		wp_nonce_field( self::NONCE_ACTION, self::NONCE_NAME );

		echo '<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(240px,1fr));gap:12px 16px;">';
		$this->render_text_field( $broker, BrokerMeta::EDITORIAL_SCORE, __( 'التقييم الإجمالي (من 10 — مثل: 9.2)', 'alborsa-platform' ) );
		$this->render_text_field( $broker, BrokerMeta::FEATURED_BADGE, __( 'شارة التمييز (مثل: وسيط الشهر)', 'alborsa-platform' ) );
		$this->render_text_field( $broker, BrokerMeta::CTA_URL, __( 'رابط زر «افتح حساباً»', 'alborsa-platform' ) );
		$this->render_text_field( $broker, BrokerMeta::OFFICIAL_WEBSITE, __( 'الموقع الرسمي للوسيط', 'alborsa-platform' ) );
		$this->render_text_field( $broker, BrokerMeta::LEGAL_NAME, __( 'الاسم القانوني للشركة', 'alborsa-platform' ) );
		$this->render_text_field( $broker, BrokerMeta::REVIEW_NOTE, __( 'سطر التحقق في بطاقة التقييم (مثل: تم فتح حساب فعلي وتجربة المنصة)', 'alborsa-platform' ) );
		echo '</div>';

		$this->render_list_field(
			$broker,
			BrokerMeta::HIGHLIGHT_TAGS,
			__( 'وسوم البطاقة (تظهر تحت اسم الوسيط)', 'alborsa-platform' ),
			__( 'افصل القيم بفاصلة — مثال: مرخّص (CMA), متوافق مع SAMA, دعم عربي, رسوم منخفضة', 'alborsa-platform' )
		);

		echo '<hr><h4 style="margin:8px 0;">' . esc_html__( 'التقييم التفصيلي حسب المعايير الخمسة (من 10)', 'alborsa-platform' ) . '</h4>';
		echo '<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(160px,1fr));gap:12px;">';
		$this->render_text_field( $broker, BrokerMeta::SCORE_REGULATION, __( 'الترخيص (من 10)', 'alborsa-platform' ) );
		$this->render_text_field( $broker, BrokerMeta::SCORE_FEES, __( 'الرسوم (من 10)', 'alborsa-platform' ) );
		$this->render_text_field( $broker, BrokerMeta::SCORE_PLATFORMS, __( 'المنصات (من 10)', 'alborsa-platform' ) );
		$this->render_text_field( $broker, BrokerMeta::SCORE_SUPPORT, __( 'الدعم (من 10)', 'alborsa-platform' ) );
		$this->render_text_field( $broker, BrokerMeta::SCORE_SAFETY, __( 'الأمان المالي (من 10)', 'alborsa-platform' ) );
		echo '</div>';
	}

	public function render_fees_pros_box( \WP_Post $broker ): void {
		echo '<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:12px 16px;">';
		$this->render_text_field( $broker, BrokerMeta::MINIMUM_DEPOSIT, __( 'الحد الأدنى للإيداع (0 = «بلا حد أدنى»)', 'alborsa-platform' ) );
		$this->render_text_field( $broker, BrokerMeta::DEPOSIT_CURRENCY, __( 'عملة الإيداع (مثل: SAR أو USD)', 'alborsa-platform' ) );
		$this->render_text_field( $broker, BrokerMeta::FEE_SUMMARY, __( 'عمولة التداول المختصرة (مثل: 0.12% أو فروقات من 0.8)', 'alborsa-platform' ) );
		$this->render_text_field( $broker, BrokerMeta::COMMISSION_NOTE, __( 'ملاحظة عمولة التداول (مثل: على الأسهم السعودية)', 'alborsa-platform' ) );
		$this->render_text_field( $broker, BrokerMeta::INACTIVITY_FEE, __( 'رسوم الحساب / الخمول (مثل: مجاني)', 'alborsa-platform' ) );
		$this->render_text_field( $broker, BrokerMeta::WITHDRAWAL_FEE, __( 'رسوم السحب (مثل: 0 ريال محلياً)', 'alborsa-platform' ) );
		$this->render_text_field( $broker, BrokerMeta::CUSTODY_FEE, __( 'رسوم الحفظ / الإدارة (مثل: لا توجد)', 'alborsa-platform' ) );
		echo '</div>';

		$this->render_textarea(
			$broker,
			BrokerMeta::FEE_EXAMPLE,
			__( 'مثال عملي لحساب الرسوم (يظهر في الصندوق المظلّل بقسم الرسوم)', 'alborsa-platform' ),
			2
		);

		echo '<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(280px,1fr));gap:16px;">';
		$this->render_multiline_list_field(
			$broker,
			BrokerMeta::PROS,
			__( 'المميزات (سطر لكل ميزة)', 'alborsa-platform' ),
			__( 'اكتب كل ميزة في سطر مستقل.', 'alborsa-platform' )
		);
		$this->render_multiline_list_field(
			$broker,
			BrokerMeta::CONS,
			__( 'العيوب (سطر لكل عيب)', 'alborsa-platform' ),
			__( 'اكتب كل عيب في سطر مستقل.', 'alborsa-platform' )
		);
		echo '</div>';
	}

	public function render_platforms_support_box( \WP_Post $broker ): void {
		$this->render_platform_cards_builder( $broker );

		$this->render_list_field(
			$broker,
			BrokerMeta::DEPOSIT_METHODS,
			__( 'طرق الإيداع (لفلاتر الدليل)', 'alborsa-platform' ),
			__( 'مثال: SADAD, مدى, تحويل بنكي', 'alborsa-platform' )
		);

		$this->render_multiline_list_field(
			$broker,
			BrokerMeta::FUNDING_TABLE,
			__( 'جدول الإيداع والسحب التفصيلي', 'alborsa-platform' ),
			__( 'سطر لكل وسيلة بصيغة: الوسيلة | مدة الإيداع | مدة السحب | الرسوم — مثال: مدى | فوري | يوم عمل واحد | مجاني', 'alborsa-platform' )
		);

		echo '<hr><h4 style="margin:8px 0;">' . esc_html__( 'بيانات الدعم العربي', 'alborsa-platform' ) . '</h4>';
		$this->render_checkbox( $broker );
		echo '<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:12px 16px;">';
		$this->render_text_field( $broker, BrokerMeta::SUPPORT_LANGUAGES, __( 'اللغات المتاحة (مثل: العربية والإنجليزية)', 'alborsa-platform' ) );
		$this->render_text_field( $broker, BrokerMeta::SUPPORT_HOURS, __( 'ساعات العمل (مثل: الأحد إلى الخميس، 9 صباحاً إلى 6 مساءً بتوقيت الرياض)', 'alborsa-platform' ) );
		$this->render_text_field( $broker, BrokerMeta::SUPPORT_CHANNELS, __( 'قنوات الدعم (مثل: دردشة حية، هاتف، بريد إلكتروني)', 'alborsa-platform' ) );
		$this->render_text_field( $broker, BrokerMeta::SUPPORT_RESPONSE, __( 'متوسط سرعة الاستجابة (مثل: أقل من 5 دقائق)', 'alborsa-platform' ) );
		echo '</div>';

		echo '<hr><h4 style="margin:8px 0;">' . esc_html__( 'حقول وصفية إضافية', 'alborsa-platform' ) . '</h4>';
		echo '<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:12px 16px;">';
		$this->render_list_field( $broker, BrokerMeta::SERVICES, __( 'الخدمات والأسواق', 'alborsa-platform' ) );
		$this->render_list_field( $broker, BrokerMeta::CURRENCIES, __( 'العملات المدعومة', 'alborsa-platform' ) );
		$this->render_list_field( $broker, BrokerMeta::ACCOUNT_TYPES, __( 'أنواع الحسابات', 'alborsa-platform' ) );
		echo '</div>';
	}

	public function render_licenses_box( \WP_Post $broker ): void {
		$licenses   = $this->meta->sanitize_licenses( get_post_meta( $broker->ID, BrokerMeta::LICENSES, true ) );
		$licenses[] = array();

		echo '<p>' . esc_html__( 'يظهر الترخيص في قسم «التنظيم والترخيص» مع رابط السجل الرسمي عند اكتمال حالة التحقق ورقم الترخيص والمصدر والتاريخ.', 'alborsa-platform' ) . '</p>';

		foreach ( $licenses as $index => $license ) {
			$this->render_license( (int) $index, $license );
		}
	}

	public function render_reviewer_faq_box( \WP_Post $broker ): void {
		echo '<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(240px,1fr));gap:12px 16px;">';
		$this->render_text_field( $broker, BrokerMeta::REVIEWER_NAME, __( 'اسم المراجع (مثل: فهد القحطاني)', 'alborsa-platform' ) );
		$this->render_text_field( $broker, BrokerMeta::LAST_REVIEWED, __( 'تاريخ آخر مراجعة (مثل: 30 سبتمبر 2026)', 'alborsa-platform' ) );
		echo '</div>';

		$this->render_textarea(
			$broker,
			BrokerMeta::REVIEWER_BIO,
			__( 'نبذة المراجع (تظهر في قسم «عن المراجع»)', 'alborsa-platform' ),
			3
		);

		$this->render_multiline_list_field(
			$broker,
			BrokerMeta::FAQS,
			__( 'الأسئلة الشائعة الخاصة بهذا الوسيط (4 أسئلة)', 'alborsa-platform' ),
			__( 'سطر لكل سؤال بصيغة: السؤال | الإجابة', 'alborsa-platform' )
		);
	}

	/**
	 * Backwards-compatible renderer alias.
	 */
	public function render( \WP_Post $broker ): void {
		$this->render_summary_box( $broker );
		$this->render_fees_pros_box( $broker );
		$this->render_platforms_support_box( $broker );
		$this->render_licenses_box( $broker );
		$this->render_reviewer_faq_box( $broker );
	}

	public function save( int $broker_id, \WP_Post $broker ): void {
		if ( ! $this->can_save( $broker_id, $broker ) ) {
			return;
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Missing,WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- can_save() verifies the nonce and capability; each field is sanitized below.
		$payload = wp_unslash( $_POST[ self::FORM_KEY ] );

		if ( ! is_array( $payload ) ) {
			return;
		}

		$this->save_scalar_fields( $broker_id, $payload );
		$this->save_comma_list_fields( $broker_id, $payload );
		$this->save_multiline_list_fields( $broker_id, $payload );
		$this->save_platform_cards( $broker_id, $payload );
		$this->save_boolean( $broker_id, $payload );
		$this->save_licenses( $broker_id, $payload );
		( new AuditLog() )->record( 'broker_profile_updated', $broker->post_type, $broker_id );
	}

	/** @return list<string> */
	private function scalar_field_keys(): array {
		return array(
			BrokerMeta::EDITORIAL_SCORE,
			BrokerMeta::FEATURED_BADGE,
			BrokerMeta::CTA_URL,
			BrokerMeta::OFFICIAL_WEBSITE,
			BrokerMeta::LEGAL_NAME,
			BrokerMeta::REVIEW_NOTE,
			BrokerMeta::SCORE_REGULATION,
			BrokerMeta::SCORE_FEES,
			BrokerMeta::SCORE_PLATFORMS,
			BrokerMeta::SCORE_SUPPORT,
			BrokerMeta::SCORE_SAFETY,
			BrokerMeta::MINIMUM_DEPOSIT,
			BrokerMeta::DEPOSIT_CURRENCY,
			BrokerMeta::FEE_SUMMARY,
			BrokerMeta::COMMISSION_NOTE,
			BrokerMeta::INACTIVITY_FEE,
			BrokerMeta::WITHDRAWAL_FEE,
			BrokerMeta::CUSTODY_FEE,
			BrokerMeta::FEE_EXAMPLE,
			BrokerMeta::SUPPORT_LANGUAGES,
			BrokerMeta::SUPPORT_HOURS,
			BrokerMeta::SUPPORT_CHANNELS,
			BrokerMeta::SUPPORT_RESPONSE,
			BrokerMeta::REVIEWER_NAME,
			BrokerMeta::REVIEWER_BIO,
			BrokerMeta::LAST_REVIEWED,
		);
	}

	/** @return list<string> */
	private function comma_list_field_keys(): array {
		return array(
			BrokerMeta::HIGHLIGHT_TAGS,
			BrokerMeta::PLATFORMS,
			BrokerMeta::DEPOSIT_METHODS,
			BrokerMeta::SERVICES,
			BrokerMeta::CURRENCIES,
			BrokerMeta::ACCOUNT_TYPES,
		);
	}

	/** @return list<string> */
	private function multiline_list_field_keys(): array {
		return array(
			BrokerMeta::PROS,
			BrokerMeta::CONS,
			BrokerMeta::FUNDING_TABLE,
			BrokerMeta::FAQS,
		);
	}

	/**
	 * Render interactive toggles for Mobile, Web, Desktop platforms plus custom extra platforms.
	 */
	private function render_platform_cards_builder( \WP_Post $broker ): void {
		$stored_cards = $this->meta->sanitize_list( get_post_meta( $broker->ID, BrokerMeta::PLATFORM_CARDS, true ) );
		$presets      = array(
			'mobile'  => array(
				'label'        => __( 'تطبيق الجوال', 'alborsa-platform' ),
				'default_desc' => __( 'واجهة عربية سريعة لمتابعة الأسعار وتنفيذ الأوامر على iOS وAndroid.', 'alborsa-platform' ),
			),
			'web'     => array(
				'label'        => __( 'منصة الويب', 'alborsa-platform' ),
				'default_desc' => __( 'تداول مباشر من المتصفح بدون تثبيت مع رسوم بيانية تفاعلية.', 'alborsa-platform' ),
			),
			'desktop' => array(
				'label'        => __( 'منصة سطح المكتب', 'alborsa-platform' ),
				'default_desc' => __( 'برنامج متقدم للتحليل الفني والأوامر الاحترافية على الحاسوب.', 'alborsa-platform' ),
			),
		);

		$selected = array();
		$extras   = array();

		foreach ( $stored_cards as $card_line ) {
			$parsed = $this->parse_platform_card_line( $card_line );
			if ( isset( $presets[ $parsed['type'] ] ) && ! isset( $selected[ $parsed['type'] ] ) ) {
				$selected[ $parsed['type'] ] = $parsed;
			} elseif ( '' !== $parsed['title'] ) {
				$extras[] = '' !== $parsed['desc'] ? $parsed['title'] . ' | ' . $parsed['desc'] : $parsed['title'];
			}
		}

		echo '<fieldset style="border:1px solid #dcdcde;padding:12px 14px;margin:0 0 12px;border-radius:4px;">';
		echo '<legend><strong>' . esc_html__( 'بطاقات تفاصيل المنصات (مع أيقونة مناسبة لكل نوع)', 'alborsa-platform' ) . '</strong></legend>';
		echo '<p style="margin:0 0 10px;color:#50575e;">' . esc_html__( 'فعّل المنصات المتاحة لدى الوسيط لتظهر خانة الوصف الخاصة بها وتُعرض بأيقونتها الصحيحة تلقائياً.', 'alborsa-platform' ) . '</p>';
		echo '<input type="hidden" name="' . esc_attr( self::FORM_KEY ) . '[platform_builder_present]" value="1">';

		foreach ( $presets as $type_key => $preset ) {
			$is_enabled = isset( $selected[ $type_key ] );
			$card_title = $is_enabled && '' !== $selected[ $type_key ]['title'] ? $selected[ $type_key ]['title'] : $preset['label'];
			$card_desc  = $is_enabled ? $selected[ $type_key ]['desc'] : '';
			$box_id     = 'alb-platform-fields-' . $type_key;

			echo '<div style="border-top:1px solid #f0f0f1;padding:10px 0;">';
			printf(
				'<label style="display:inline-flex;align-items:center;gap:6px;font-weight:600;"><input type="checkbox" name="%1$s[platform_items][%2$s][enabled]" value="1" %3$s data-alb-platform-toggle="%4$s"> %5$s</label>',
				esc_attr( self::FORM_KEY ),
				esc_attr( $type_key ),
				checked( $is_enabled, true, false ),
				esc_attr( $box_id ),
				esc_html( $preset['label'] )
			);

			printf(
				'<div id="%1$s" style="margin-top:8px;display:%2$s;grid-template-columns:minmax(180px,1fr) minmax(260px,2fr);gap:10px;">',
				esc_attr( $box_id ),
				$is_enabled ? 'grid' : 'none'
			);
			printf(
				'<p style="margin:0;"><label><small>%1$s</small><br><input class="widefat" type="text" name="%2$s[platform_items][%3$s][title]" value="%4$s"></label></p>',
				esc_html__( 'عنوان البطاقة', 'alborsa-platform' ),
				esc_attr( self::FORM_KEY ),
				esc_attr( $type_key ),
				esc_attr( $card_title )
			);
			printf(
				'<p style="margin:0;"><label><small>%1$s</small><br><input class="widefat" type="text" name="%2$s[platform_items][%3$s][desc]" value="%4$s" placeholder="%5$s"></label></p>',
				esc_html__( 'وصف المنصة', 'alborsa-platform' ),
				esc_attr( self::FORM_KEY ),
				esc_attr( $type_key ),
				esc_attr( $card_desc ),
				esc_attr( $preset['default_desc'] )
			);
			echo '</div></div>';
		}

		printf(
			'<p style="margin:12px 0 0;border-top:1px solid #f0f0f1;padding-top:10px;"><label for="alb_platform_extras"><strong>%1$s</strong></label><br><textarea class="widefat" id="alb_platform_extras" name="%2$s[platform_extras]" rows="3" placeholder="%3$s">%4$s</textarea><small>%5$s</small></p>',
			esc_html__( 'منصات أو أدوات إضافية (اختياري — أيقونة موحّدة لكل العناصر الإضافية)', 'alborsa-platform' ),
			esc_attr( self::FORM_KEY ),
			esc_attr__( 'مثال: MT5 | دعم التداول الآلي والمؤشرات المخصصة', 'alborsa-platform' ),
			esc_textarea( implode( "\n", $extras ) ),
			esc_html__( 'اكتب كل منصة إضافية في سطر مستقل بصيغة: الاسم | الوصف', 'alborsa-platform' )
		);

		echo '</fieldset>';
		echo '<script>(function(){document.querySelectorAll("[data-alb-platform-toggle]").forEach(function(cb){cb.addEventListener("change",function(){var el=document.getElementById(cb.getAttribute("data-alb-platform-toggle"));if(el){el.style.display=cb.checked?"grid":"none";}});});})();</script>';
	}

	/**
	 * Parse a stored platform card line into typed icon, title, and description.
	 *
	 * @return array{type: string, title: string, desc: string}
	 */
	private function parse_platform_card_line( string $line ): array {
		$parts = array_map( 'trim', explode( '|', $line, 3 ) );
		$known = array( 'mobile', 'web', 'desktop', 'extra' );

		if ( count( $parts ) >= 2 && in_array( strtolower( $parts[0] ), $known, true ) ) {
			return array(
				'type'  => strtolower( $parts[0] ),
				'title' => $parts[1],
				'desc'  => $parts[2] ?? '',
			);
		}

		$title = $parts[0] ?? '';
		$desc  = $parts[1] ?? '';

		return array(
			'type'  => $this->infer_platform_type( $title ),
			'title' => $title,
			'desc'  => $desc,
		);
	}

	private function infer_platform_type( string $title ): string {
		if ( str_contains( $title, 'جوال' ) || str_contains( $title, 'موبايل' ) || str_contains( $title, 'هاتف' ) ) {
			return 'mobile';
		}
		if ( str_contains( $title, 'ويب' ) || str_contains( $title, 'متصفح' ) ) {
			return 'web';
		}
		if ( str_contains( $title, 'سطح المكتب' ) || str_contains( $title, 'مكتب' ) ) {
			return 'desktop';
		}

		return 'extra';
	}

	/** @param array<string, mixed> $payload Form values. */
	private function save_platform_cards( int $broker_id, array $payload ): void {
		if ( isset( $payload['platform_builder_present'] ) ) {
			$cards        = array();
			$short_order  = array(
				'web'     => __( 'ويب', 'alborsa-platform' ),
				'mobile'  => __( 'جوال', 'alborsa-platform' ),
				'desktop' => __( 'سطح مكتب', 'alborsa-platform' ),
			);
			$short_labels = array();
			$extra_titles = array();
			$items        = isset( $payload['platform_items'] ) && is_array( $payload['platform_items'] ) ? $payload['platform_items'] : array();
			$labels       = array(
				'mobile'  => __( 'تطبيق الجوال', 'alborsa-platform' ),
				'web'     => __( 'منصة الويب', 'alborsa-platform' ),
				'desktop' => __( 'منصة سطح المكتب', 'alborsa-platform' ),
			);

			foreach ( $labels as $type_key => $default_label ) {
				$entry = isset( $items[ $type_key ] ) && is_array( $items[ $type_key ] ) ? $items[ $type_key ] : array();
				if ( empty( $entry['enabled'] ) ) {
					continue;
				}
				$title = $this->meta->sanitize_text( $entry['title'] ?? '' );
				$title = '' !== $title ? $title : $default_label;
				$desc  = $this->meta->sanitize_text( $entry['desc'] ?? '' );

				$cards[] = '' !== $desc ? "{$type_key} | {$title} | {$desc}" : "{$type_key} | {$title}";
			}

			foreach ( $short_order as $type_key => $short_name ) {
				$entry = isset( $items[ $type_key ] ) && is_array( $items[ $type_key ] ) ? $items[ $type_key ] : array();
				if ( ! empty( $entry['enabled'] ) ) {
					$short_labels[] = $short_name;
				}
			}

			$raw_extras = $payload['platform_extras'] ?? '';
			if ( is_scalar( $raw_extras ) && '' !== trim( (string) $raw_extras ) ) {
				$lines = preg_split( '/\r\n|\r|\n/u', (string) $raw_extras );
				if ( is_array( $lines ) ) {
					foreach ( $lines as $extra_line ) {
						$parts = array_map( 'trim', explode( '|', $extra_line, 2 ) );
						$title = $this->meta->sanitize_text( $parts[0] ?? '' );
						if ( '' === $title ) {
							continue;
						}
						$desc           = $this->meta->sanitize_text( $parts[1] ?? '' );
						$cards[]        = '' !== $desc ? "extra | {$title} | {$desc}" : "extra | {$title}";
						$extra_titles[] = $title;
					}
				}
			}

			$derived_platforms = array() !== $short_labels ? $short_labels : $extra_titles;

			$this->store_meta( $broker_id, BrokerMeta::PLATFORM_CARDS, $this->meta->sanitize_list( $cards ) );
			$this->store_meta( $broker_id, BrokerMeta::PLATFORMS, $this->meta->sanitize_list( $derived_platforms ) );
			return;
		}

		if ( array_key_exists( BrokerMeta::PLATFORM_CARDS, $payload ) ) {
			$raw_value = $payload[ BrokerMeta::PLATFORM_CARDS ];
			$values    = is_scalar( $raw_value ) ? preg_split( '/\r\n|\r|\n/u', (string) $raw_value ) : array();
			$values    = false === $values ? array() : $values;
			$this->store_meta( $broker_id, BrokerMeta::PLATFORM_CARDS, $this->meta->sanitize_list( $values ) );
		}
	}

	private function render_text_field( \WP_Post $broker, string $meta_key, string $label ): void {
		$value = get_post_meta( $broker->ID, $meta_key, true );
		$value = is_scalar( $value ) ? (string) $value : '';

		printf(
			'<p style="margin:0 0 8px;"><label for="%1$s"><strong>%2$s</strong></label><br><input class="widefat" id="%1$s" name="%3$s[%1$s]" type="text" value="%4$s"></p>',
			esc_attr( $meta_key ),
			esc_html( $label ),
			esc_attr( self::FORM_KEY ),
			esc_attr( $value )
		);
	}

	private function render_list_field( \WP_Post $broker, string $meta_key, string $label, string $help = '' ): void {
		$values = $this->meta->sanitize_list( get_post_meta( $broker->ID, $meta_key, true ) );
		$hint   = '' !== $help ? $help : __( 'افصل القيم بفاصلة (,).', 'alborsa-platform' );

		printf(
			'<p style="margin:0 0 10px;"><label for="%1$s"><strong>%2$s</strong></label><br><input class="widefat" id="%1$s" name="%3$s[%1$s]" type="text" value="%4$s"><small>%5$s</small></p>',
			esc_attr( $meta_key ),
			esc_html( $label ),
			esc_attr( self::FORM_KEY ),
			esc_attr( implode( ', ', $values ) ),
			esc_html( $hint )
		);
	}

	private function render_multiline_list_field( \WP_Post $broker, string $meta_key, string $label, string $help = '' ): void {
		$values = $this->meta->sanitize_list( get_post_meta( $broker->ID, $meta_key, true ) );

		printf(
			'<p style="margin:0 0 10px;"><label for="%1$s"><strong>%2$s</strong></label><br><textarea class="widefat" id="%1$s" name="%3$s[%1$s]" rows="4">%4$s</textarea><small>%5$s</small></p>',
			esc_attr( $meta_key ),
			esc_html( $label ),
			esc_attr( self::FORM_KEY ),
			esc_textarea( implode( "\n", $values ) ),
			esc_html( $help )
		);
	}

	private function render_textarea( \WP_Post $broker, string $meta_key, string $label, int $rows = 3 ): void {
		$value = get_post_meta( $broker->ID, $meta_key, true );
		$value = is_scalar( $value ) ? (string) $value : '';

		printf(
			'<p style="margin:0 0 10px;"><label for="%1$s"><strong>%2$s</strong></label><br><textarea class="widefat" id="%1$s" name="%3$s[%1$s]" rows="%5$d">%4$s</textarea></p>',
			esc_attr( $meta_key ),
			esc_html( $label ),
			esc_attr( self::FORM_KEY ),
			esc_textarea( $value ),
			absint( $rows )
		);
	}

	private function render_checkbox( \WP_Post $broker ): void {
		$checked = (bool) get_post_meta( $broker->ID, BrokerMeta::ARABIC_SUPPORT, true );

		printf(
			'<p><label><input name="%1$s[%2$s]" type="checkbox" value="1" %3$s> <strong>%4$s</strong></label></p>',
			esc_attr( self::FORM_KEY ),
			esc_attr( BrokerMeta::ARABIC_SUPPORT ),
			checked( $checked, true, false ),
			esc_html__( 'يتوفر دعم باللغة العربية', 'alborsa-platform' )
		);
	}

	/** @param array<string, string> $license License values. */
	private function render_license( int $index, array $license ): void {
		echo '<fieldset style="border:1px solid #dcdcde;padding:12px 14px;margin:0 0 14px;border-radius:4px;">';
		printf(
			'<legend><strong>%s</strong></legend>',
			esc_html(
				sprintf(
					/* translators: %d: license row number. */
					__( 'ترخيص رقم %d', 'alborsa-platform' ),
					$index + 1
				)
			)
		);

		echo '<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:10px 14px;">';
		foreach ( $this->license_text_fields() as $field => $label ) {
			$this->render_license_input( $index, $field, $label, $license[ $field ] ?? '' );
		}
		$this->render_license_status( $index, $license['verification_status'] ?? BrokerMeta::LICENSE_UNVERIFIED );
		$this->render_license_input( $index, 'internal_notes', __( 'ملاحظات داخلية (لا تظهر للزائر)', 'alborsa-platform' ), $license['internal_notes'] ?? '' );
		echo '</div>';
		echo '</fieldset>';
	}

	/** @return array<string, string> */
	private function license_text_fields(): array {
		return array(
			'regulator'      => __( 'الجهة الرقابية', 'alborsa-platform' ),
			'country'        => __( 'الدولة', 'alborsa-platform' ),
			'legal_entity'   => __( 'الكيان القانوني', 'alborsa-platform' ),
			'license_number' => __( 'رقم الترخيص', 'alborsa-platform' ),
			'source_url'     => __( 'رابط السجل الرسمي', 'alborsa-platform' ),
			'verified_at'    => __( 'تاريخ التحقق (YYYY-MM-DD)', 'alborsa-platform' ),
		);
	}

	private function render_license_input( int $index, string $field, string $label, string $value ): void {
		printf(
			'<p style="margin:0;"><label><strong>%1$s</strong><br><input class="widefat" name="%2$s[licenses][%3$d][%4$s]" type="text" value="%5$s"></label></p>',
			esc_html( $label ),
			esc_attr( self::FORM_KEY ),
			absint( $index ),
			esc_attr( $field ),
			esc_attr( $value )
		);
	}

	private function render_license_status( int $index, string $status ): void {
		echo '<p style="margin:0;"><label><strong>' . esc_html__( 'حالة التحقق', 'alborsa-platform' ) . '</strong><br>';
		printf( '<select class="widefat" name="%1$s[licenses][%2$d][verification_status]">', esc_attr( self::FORM_KEY ), absint( $index ) );

		foreach ( $this->license_statuses() as $value => $label ) {
			printf( '<option value="%1$s" %2$s>%3$s</option>', esc_attr( $value ), selected( $status, $value, false ), esc_html( $label ) );
		}

		echo '</select></label></p>';
	}

	/** @return array<string, string> */
	private function license_statuses(): array {
		return array(
			BrokerMeta::LICENSE_UNVERIFIED => __( 'غير موثّق', 'alborsa-platform' ),
			BrokerMeta::LICENSE_VERIFIED   => __( 'موثّق أمام السجل الرسمي', 'alborsa-platform' ),
			BrokerMeta::LICENSE_EXPIRED    => __( 'منتهي الصلاحية', 'alborsa-platform' ),
			BrokerMeta::LICENSE_REVOKED    => __( 'ملغي', 'alborsa-platform' ),
		);
	}

	private function can_save( int $broker_id, \WP_Post $broker ): bool {
		if ( BrokersModule::POST_TYPE !== $broker->post_type
			|| ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE )
			|| ! current_user_can( 'edit_post', $broker_id )
			|| ! isset( $_POST[ self::NONCE_NAME ], $_POST[ self::FORM_KEY ] )
		) {
			return false;
		}

		$nonce = sanitize_text_field( wp_unslash( (string) $_POST[ self::NONCE_NAME ] ) );

		return (bool) wp_verify_nonce( $nonce, self::NONCE_ACTION );
	}

	/** @param array<string, mixed> $payload Form values. */
	private function save_scalar_fields( int $broker_id, array $payload ): void {
		foreach ( $this->scalar_field_keys() as $meta_key ) {
			if ( ! array_key_exists( $meta_key, $payload ) ) {
				continue;
			}
			$value = $this->sanitize_scalar_field( $meta_key, $payload[ $meta_key ] );
			$this->store_meta( $broker_id, $meta_key, $value );
		}
	}

	private function sanitize_scalar_field( string $meta_key, mixed $value ): string {
		return match ( $meta_key ) {
			BrokerMeta::OFFICIAL_WEBSITE,
			BrokerMeta::CTA_URL          => $this->meta->sanitize_http_url( $value ),
			BrokerMeta::EDITORIAL_SCORE,
			BrokerMeta::SCORE_REGULATION,
			BrokerMeta::SCORE_FEES,
			BrokerMeta::SCORE_PLATFORMS,
			BrokerMeta::SCORE_SUPPORT,
			BrokerMeta::SCORE_SAFETY     => $this->meta->sanitize_score( $value ),
			BrokerMeta::MINIMUM_DEPOSIT  => $this->meta->sanitize_decimal( $value ),
			BrokerMeta::DEPOSIT_CURRENCY => $this->meta->sanitize_currency( $value ),
			BrokerMeta::FEE_SUMMARY,
			BrokerMeta::FEE_EXAMPLE,
			BrokerMeta::REVIEWER_BIO     => $this->meta->sanitize_textarea( $value ),
			default                      => $this->meta->sanitize_text( $value ),
		};
	}

	/** @param array<string, mixed> $payload Form values. */
	private function save_comma_list_fields( int $broker_id, array $payload ): void {
		foreach ( $this->comma_list_field_keys() as $meta_key ) {
			if ( ! array_key_exists( $meta_key, $payload ) ) {
				continue;
			}
			$raw_value = $payload[ $meta_key ];
			$values    = is_scalar( $raw_value ) ? preg_split( '/\s*,\s*/u', (string) $raw_value ) : array();
			$values    = false === $values ? array() : $values;

			$this->store_meta( $broker_id, $meta_key, $this->meta->sanitize_list( $values ) );
		}
	}

	/** @param array<string, mixed> $payload Form values. */
	private function save_multiline_list_fields( int $broker_id, array $payload ): void {
		foreach ( $this->multiline_list_field_keys() as $meta_key ) {
			if ( ! array_key_exists( $meta_key, $payload ) ) {
				continue;
			}
			$raw_value = $payload[ $meta_key ];
			$values    = is_scalar( $raw_value ) ? preg_split( '/\r\n|\r|\n/u', (string) $raw_value ) : array();
			$values    = false === $values ? array() : $values;

			$this->store_meta( $broker_id, $meta_key, $this->meta->sanitize_list( $values ) );
		}
	}

	/** @param array<string, mixed> $payload Form values. */
	private function save_boolean( int $broker_id, array $payload ): void {
		update_post_meta(
			$broker_id,
			BrokerMeta::ARABIC_SUPPORT,
			isset( $payload[ BrokerMeta::ARABIC_SUPPORT ] ) ? 1 : 0
		);
	}

	/** @param array<string, mixed> $payload Form values. */
	private function save_licenses( int $broker_id, array $payload ): void {
		if ( ! array_key_exists( 'licenses', $payload ) ) {
			return;
		}
		$licenses = $this->meta->sanitize_licenses( $payload['licenses'] );

		$this->store_meta( $broker_id, BrokerMeta::LICENSES, $licenses );
	}

	private function store_meta( int $broker_id, string $meta_key, mixed $value ): void {
		if ( '' === $value || array() === $value ) {
			delete_post_meta( $broker_id, $meta_key );
			return;
		}

		update_post_meta( $broker_id, $meta_key, $value );
	}
}
