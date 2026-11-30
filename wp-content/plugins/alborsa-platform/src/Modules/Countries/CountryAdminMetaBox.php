<?php
/**
 * Organized Arabic meta boxes for managing Country market pages in wp-admin.
 *
 * @package AlborsaPlatform
 */

declare(strict_types=1);

namespace Alborsa\Platform\Modules\Countries;

use Alborsa\Platform\Foundation\AuditLog;
use Alborsa\Platform\Modules\Assets\AssetMeta;
use Alborsa\Platform\Modules\Assets\AssetsModule;
use Alborsa\Platform\Modules\Brokers\BrokersModule;

defined( 'ABSPATH' ) || exit;

final class CountryAdminMetaBox {
	private const NONCE_ACTION = 'alborsa_platform_save_country_meta';
	private const NONCE_NAME   = 'alborsa_platform_country_nonce';
	private const FORM_KEY     = 'alborsa_country';

	public function __construct( private CountryMeta $meta ) {
	}

	public function register(): void {
		add_action( 'add_meta_boxes', array( $this, 'add_meta_boxes' ) );
		add_action( 'save_post_' . CountriesModule::POST_TYPE, array( $this, 'save' ), 10, 2 );
	}

	public function add_meta_boxes(): void {
		add_meta_box(
			'alborsa-country-identity',
			__( '1. هوية الدولة وحالة الإتاحة وحقائق التداول', 'alborsa-platform' ),
			array( $this, 'render_identity_box' ),
			CountriesModule::POST_TYPE,
			'normal',
			'high'
		);

		add_meta_box(
			'alborsa-country-data-source',
			__( '2. محاكاة البيانات وربط المصدر (المؤشر الرئيسي والعملة)', 'alborsa-platform' ),
			array( $this, 'render_data_source_box' ),
			CountriesModule::POST_TYPE,
			'normal',
			'high'
		);

		add_meta_box(
			'alborsa-country-exchanges',
			__( '3. الأسواق والبورصات وأبرز الأسهم', 'alborsa-platform' ),
			array( $this, 'render_exchanges_box' ),
			CountriesModule::POST_TYPE,
			'normal',
			'default'
		);

		add_meta_box(
			'alborsa-country-regulators-brokers',
			__( '4. التنظيم والجهات الرقابية وأفضل الوسطاء', 'alborsa-platform' ),
			array( $this, 'render_regulators_brokers_box' ),
			CountriesModule::POST_TYPE,
			'normal',
			'default'
		);

		add_meta_box(
			'alborsa-country-faq-disclaimer',
			__( '5. الأسئلة الشائعة والإفصاح', 'alborsa-platform' ),
			array( $this, 'render_faq_box' ),
			CountriesModule::POST_TYPE,
			'normal',
			'default'
		);
	}

	public function render_identity_box( \WP_Post $post ): void {
		wp_nonce_field( self::NONCE_ACTION, self::NONCE_NAME );

		$status       = $this->meta_string( $post->ID, CountryMeta::STATUS, CountryMeta::STATUS_COMING_SOON );
		$market_group = $this->meta_string( $post->ID, CountryMeta::MARKET_GROUP );

		echo '<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(210px,1fr));gap:12px;">';
		$this->render_input( $post->ID, CountryMeta::CODE, __( 'رمز الدولة (مثال: SA أو AE)', 'alborsa-platform' ), 'text', 'ltr' );

		echo '<p style="margin:0;"><label for="alb_country_status"><strong>' . esc_html__( 'حالة صفحة الدولة', 'alborsa-platform' ) . '</strong></label>';
		echo '<select class="widefat" id="alb_country_status" name="' . esc_attr( self::FORM_KEY . '[' . CountryMeta::STATUS . ']' ) . '">';
		echo '<option value="' . esc_attr( CountryMeta::STATUS_AVAILABLE ) . '"' . selected( $status, CountryMeta::STATUS_AVAILABLE, false ) . '>' . esc_html__( 'متاحة — عرض الصفحة الكاملة', 'alborsa-platform' ) . '</option>';
		echo '<option value="' . esc_attr( CountryMeta::STATUS_COMING_SOON ) . '"' . selected( $status, CountryMeta::STATUS_COMING_SOON, false ) . '>' . esc_html__( 'قريباً — عرض رسالة التجهيز بدلاً من 404', 'alborsa-platform' ) . '</option>';
		echo '</select></p>';

		echo '<p style="margin:0;"><label for="alb_country_market_group"><strong>' . esc_html__( 'تبويب السوق المرتبط في /aswaq/', 'alborsa-platform' ) . '</strong></label>';
		echo '<select class="widefat" id="alb_country_market_group" name="' . esc_attr( self::FORM_KEY . '[' . CountryMeta::MARKET_GROUP . ']' ) . '">';
		$groups = array(
			''            => __( '— بدون ربط مباشر —', 'alborsa-platform' ),
			'tadawul'     => __( 'تداول (السعودية)', 'alborsa-platform' ),
			'uae'         => __( 'دبي وأبوظبي (الإمارات)', 'alborsa-platform' ),
			'forex'       => __( 'فوركس', 'alborsa-platform' ),
			'commodities' => __( 'سلع', 'alborsa-platform' ),
			'crypto'      => __( 'كريبتو', 'alborsa-platform' ),
		);
		foreach ( $groups as $g_key => $g_label ) {
			echo '<option value="' . esc_attr( $g_key ) . '"' . selected( $market_group, $g_key, false ) . '>' . esc_html( $g_label ) . '</option>';
		}
		echo '</select></p>';

		$this->render_input( $post->ID, CountryMeta::SHORT_MARKETS, __( 'وصف قصير لبطاقة الدولة (مثال: تداول ونمو)', 'alborsa-platform' ) );
		$this->render_input( $post->ID, CountryMeta::CURRENCY_NAME, __( 'العملة (مثال: الريال السعودي (SAR))', 'alborsa-platform' ) );
		$this->render_input( $post->ID, CountryMeta::TRADING_DAYS, __( 'أيام التداول (مثال: الأحد إلى الخميس)', 'alborsa-platform' ) );
		$this->render_input( $post->ID, CountryMeta::TRADING_HOURS, __( 'ساعات التداول (مثال: 10:00 – 15:00 بتوقيت الرياض)', 'alborsa-platform' ) );
		$this->render_input( $post->ID, CountryMeta::PRIMARY_REGULATOR, __( 'الجهة الرقابية الرئيسية', 'alborsa-platform' ) );
		$this->render_input( $post->ID, CountryMeta::MARKETS_CTA_LABEL, __( 'نص رابط الأسهم ببطاقة المؤشر (مثال: أسعار الأسهم السعودية)', 'alborsa-platform' ) );
		$this->render_input( $post->ID, CountryMeta::NEWS_HEADING, __( 'عنوان قسم الأخبار (مثال: آخر أخبار السوق السعودي)', 'alborsa-platform' ) );
		echo '</div>';

		echo '<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(280px,1fr));gap:12px;margin-top:12px;">';
		$this->render_textarea( $post->ID, CountryMeta::SUBTITLE, __( 'النبذة التعريفية أسفل العنوان الرئيسي', 'alborsa-platform' ), 3 );
		$this->render_textarea( $post->ID, CountryMeta::HIGHLIGHTS, __( 'وسوم المزايا السريعة (وسم في كل سطر)', 'alborsa-platform' ), 3 );
		echo '</div>';
	}

	public function render_data_source_box( \WP_Post $post ): void {
		$assets            = $this->published_assets();
		$primary_asset_id  = (int) get_post_meta( $post->ID, CountryMeta::PRIMARY_ASSET_ID, true );
		$currency_asset_id = (int) get_post_meta( $post->ID, CountryMeta::CURRENCY_ASSET_ID, true );
		$provider_cfg      = get_post_meta( $post->ID, CountryMeta::PROVIDER_CONFIG, true );
		$provider_cfg      = is_array( $provider_cfg ) ? $provider_cfg : array();

		echo '<p class="description" style="margin-top:0;">' . esc_html__( 'اربط المؤشر الرئيسي وزوج العملة بأصل منشور (alb_asset) لتسحب الصفحة السعر المحاكى أو الحي تلقائياً من QuoteReadService، أو أدخل القيم اليدوية كبديل احتياطي.', 'alborsa-platform' ) . '</p>';

		echo '<h4 style="margin:12px 0 8px;">' . esc_html__( 'بطاقة المؤشر الرئيسي (أعلى الصفحة)', 'alborsa-platform' ) . '</h4>';
		echo '<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(190px,1fr));gap:10px;">';
		$this->render_asset_select( CountryMeta::PRIMARY_ASSET_ID, __( 'الأصل المرتبط بالمؤشر الرئيسي', 'alborsa-platform' ), $primary_asset_id, $assets );
		$this->render_input( $post->ID, CountryMeta::PRIMARY_INDEX_NAME, __( 'اسم المؤشر (مثال: المؤشر العام تاسي)', 'alborsa-platform' ) );
		$this->render_input( $post->ID, CountryMeta::PRIMARY_INDEX_SYMBOL, __( 'الرمز (مثال: TASI)', 'alborsa-platform' ), 'text', 'ltr' );
		$this->render_input( $post->ID, CountryMeta::PRIMARY_INDEX_PRICE, __( 'السعر اليدوي/البديل', 'alborsa-platform' ), 'text', 'ltr' );
		$this->render_input( $post->ID, CountryMeta::PRIMARY_INDEX_CHANGE, __( 'التغيير (مثال: +148.20)', 'alborsa-platform' ), 'text', 'ltr' );
		$this->render_input( $post->ID, CountryMeta::PRIMARY_INDEX_PCT, __( 'النسبة % (مثال: +1.20%)', 'alborsa-platform' ), 'text', 'ltr' );
		$this->render_input( $post->ID, CountryMeta::PRIMARY_INDEX_HIGH, __( 'الأعلى اليوم', 'alborsa-platform' ), 'text', 'ltr' );
		$this->render_input( $post->ID, CountryMeta::PRIMARY_INDEX_LOW, __( 'الأدنى اليوم', 'alborsa-platform' ), 'text', 'ltr' );
		$this->render_input( $post->ID, CountryMeta::INDEX_DELAY_NOTE, __( 'ملاحظة تأخير الأسعار في بطاقة المؤشر', 'alborsa-platform' ) );
		echo '</div>';

		echo '<hr style="margin:14px 0 10px;">';
		echo '<h4 style="margin:0 0 8px;">' . esc_html__( 'قسم سعر الصرف مقابل الدولار', 'alborsa-platform' ) . '</h4>';
		echo '<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(190px,1fr));gap:10px;">';
		$this->render_asset_select( CountryMeta::CURRENCY_ASSET_ID, __( 'أصل زوج العملة المرتبط (مثل USD/SAR)', 'alborsa-platform' ), $currency_asset_id, $assets );
		$this->render_input( $post->ID, CountryMeta::CURRENCY_TITLE, __( 'عنوان القسم (مثال: الريال السعودي مقابل الدولار)', 'alborsa-platform' ) );
		$this->render_input( $post->ID, CountryMeta::CURRENCY_SUBTITLE, __( 'الوصف الجانبي (مثال: سعر الصرف الرسمي المربوط)', 'alborsa-platform' ) );
		$this->render_input( $post->ID, CountryMeta::CURRENCY_PAIR, __( 'الزوج (مثال: USD/SAR)', 'alborsa-platform' ), 'text', 'ltr' );
		$this->render_input( $post->ID, CountryMeta::CURRENCY_RATE, __( 'سعر الصرف اليدوي/البديل', 'alborsa-platform' ), 'text', 'ltr' );
		$this->render_input( $post->ID, CountryMeta::CURRENCY_CHANGE, __( 'نسبة التغيير (مثال: +0.01%)', 'alborsa-platform' ), 'text', 'ltr' );
		$this->render_input( $post->ID, CountryMeta::CURRENCY_UNIT, __( 'اسم وحدة العملة (مثال: ريال)', 'alborsa-platform' ) );
		echo '</div>';
		echo '<div style="margin-top:10px;">';
		$this->render_textarea( $post->ID, CountryMeta::CURRENCY_NOTE, __( 'ملاحظة ربط العملة داخل البطاقة الداكنة', 'alborsa-platform' ), 2 );
		echo '</div>';

		echo '<hr style="margin:14px 0 10px;">';
		echo '<h4 style="margin:0 0 8px;">' . esc_html__( 'إعداد الربط المستقبلي مع المزود الخارجي (محمي داخلياً — لا يخرج في REST)', 'alborsa-platform' ) . '</h4>';
		echo '<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(190px,1fr));gap:10px;">';
		$prov_key  = is_scalar( $provider_cfg['provider_key'] ?? null ) ? (string) $provider_cfg['provider_key'] : 'mock';
		$prov_idx  = is_scalar( $provider_cfg['primary_index_symbol'] ?? null ) ? (string) $provider_cfg['primary_index_symbol'] : '';
		$prov_fx   = is_scalar( $provider_cfg['currency_pair_symbol'] ?? null ) ? (string) $provider_cfg['currency_pair_symbol'] : '';
		$prov_del  = is_numeric( $provider_cfg['delay_seconds'] ?? null ) ? (string) (int) $provider_cfg['delay_seconds'] : '900';
		$prov_enab = ! empty( $provider_cfg['enabled'] );

		printf( '<p style="margin:0;"><label><strong>%1$s</strong><input class="widefat" dir="ltr" name="%2$s[%3$s][provider_key]" value="%4$s"></label></p>', esc_html__( 'مفتاح المزود (mock حالياً)', 'alborsa-platform' ), esc_attr( self::FORM_KEY ), esc_attr( CountryMeta::PROVIDER_CONFIG ), esc_attr( $prov_key ) );
		printf( '<p style="margin:0;"><label><strong>%1$s</strong><input class="widefat" dir="ltr" name="%2$s[%3$s][primary_index_symbol]" value="%4$s" placeholder="TASI.SR"></label></p>', esc_html__( 'رمز المؤشر عند المزود', 'alborsa-platform' ), esc_attr( self::FORM_KEY ), esc_attr( CountryMeta::PROVIDER_CONFIG ), esc_attr( $prov_idx ) );
		printf( '<p style="margin:0;"><label><strong>%1$s</strong><input class="widefat" dir="ltr" name="%2$s[%3$s][currency_pair_symbol]" value="%4$s" placeholder="USD/SAR"></label></p>', esc_html__( 'رمز العملة عند المزود', 'alborsa-platform' ), esc_attr( self::FORM_KEY ), esc_attr( CountryMeta::PROVIDER_CONFIG ), esc_attr( $prov_fx ) );
		printf( '<p style="margin:0;"><label><strong>%1$s</strong><input class="widefat" dir="ltr" type="number" min="0" name="%2$s[%3$s][delay_seconds]" value="%4$s"></label></p>', esc_html__( 'التأخير بالثواني (900 = 15 د)', 'alborsa-platform' ), esc_attr( self::FORM_KEY ), esc_attr( CountryMeta::PROVIDER_CONFIG ), esc_attr( $prov_del ) );
		echo '</div>';
		printf( '<p style="margin:8px 0 0;"><label><input type="checkbox" name="%1$s[%2$s][enabled]" value="1"%3$s> %4$s</label></p>', esc_attr( self::FORM_KEY ), esc_attr( CountryMeta::PROVIDER_CONFIG ), checked( $prov_enab, true, false ), esc_html__( 'تفعيل الربط التلقائي عند تشغيل المزود الخارجي مستقبلاً', 'alborsa-platform' ) );
	}

	public function render_exchanges_box( \WP_Post $post ): void {
		$assets    = $this->published_assets();
		$exchanges = get_post_meta( $post->ID, CountryMeta::EXCHANGES, true );
		$exchanges = is_array( $exchanges ) ? array_values( $exchanges ) : array();
		$slots     = max( 2, count( $exchanges ) );

		for ( $i = 0; $i < $slots; $i++ ) {
			$row = is_array( $exchanges[ $i ] ?? null ) ? $exchanges[ $i ] : array();
			echo '<div style="border:1px solid #dcdcde;border-radius:6px;padding:10px;margin-bottom:10px;background:#fcfcfc;">';
			/* translators: %d: exchange slot number. */
			echo '<strong style="display:block;margin-bottom:8px;">' . esc_html( sprintf( __( 'البورصة / السوق #%d', 'alborsa-platform' ), $i + 1 ) ) . '</strong>';
			echo '<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(175px,1fr));gap:8px;">';
			$this->render_nested_input( CountryMeta::EXCHANGES, $i, 'name', __( 'اسم السوق (مثال: السوق المالية السعودية تداول)', 'alborsa-platform' ), (string) ( $row['name'] ?? '' ) );
			$this->render_nested_input( CountryMeta::EXCHANGES, $i, 'index_label', __( 'شارة المؤشر (مثال: المؤشر العام تاسي)', 'alborsa-platform' ), (string) ( $row['index_label'] ?? '' ) );
			$this->render_nested_asset_select( CountryMeta::EXCHANGES, $i, 'asset_id', __( 'أصل المؤشر المرتبط (اختياري)', 'alborsa-platform' ), (int) ( $row['asset_id'] ?? 0 ), $assets );
			$this->render_nested_input( CountryMeta::EXCHANGES, $i, 'price', __( 'السعر البديل', 'alborsa-platform' ), (string) ( $row['price'] ?? '' ), 'ltr' );
			$this->render_nested_input( CountryMeta::EXCHANGES, $i, 'change', __( 'التغيير البديل', 'alborsa-platform' ), (string) ( $row['change'] ?? '' ), 'ltr' );
			$this->render_nested_input( CountryMeta::EXCHANGES, $i, 'pct', __( 'النسبة %', 'alborsa-platform' ), (string) ( $row['pct'] ?? '' ), 'ltr' );
			$this->render_nested_input( CountryMeta::EXCHANGES, $i, 'companies_count', __( 'الشركات المدرجة (مثال: 269 شركة)', 'alborsa-platform' ), (string) ( $row['companies_count'] ?? '' ) );
			$this->render_nested_input( CountryMeta::EXCHANGES, $i, 'trading_hours', __( 'ساعات التداول (مثال: 10:00 – 15:00)', 'alborsa-platform' ), (string) ( $row['trading_hours'] ?? '' ) );
			echo '</div></div>';
		}

		$this->render_input( $post->ID, CountryMeta::FEATURED_SYMBOLS, __( 'أبرز الأسهم (صيغة: الاسم:الرمز مفصولة بفاصلة — مثال: أرامكو:2222, الراجحي:1120, stc:7010, سابك:2010)', 'alborsa-platform' ) );
	}

	public function render_regulators_brokers_box( \WP_Post $post ): void {
		$this->render_textarea( $post->ID, CountryMeta::REGULATORS_INTRO, __( 'مقدمة قسم التنظيم والجهات الرقابية', 'alborsa-platform' ), 2 );

		$regulators = get_post_meta( $post->ID, CountryMeta::REGULATORS, true );
		$regulators = is_array( $regulators ) ? array_values( $regulators ) : array();
		$slots      = max( 3, count( $regulators ) );

		echo '<div style="margin-top:10px;">';
		for ( $i = 0; $i < $slots; $i++ ) {
			$row = is_array( $regulators[ $i ] ?? null ) ? $regulators[ $i ] : array();
			echo '<div style="border:1px solid #dcdcde;border-radius:6px;padding:10px;margin-bottom:8px;background:#fcfcfc;">';
			/* translators: %d: regulator slot number. */
			echo '<strong style="display:block;margin-bottom:6px;">' . esc_html( sprintf( __( 'الجهة الرقابية #%d', 'alborsa-platform' ), $i + 1 ) ) . '</strong>';
			echo '<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:8px;">';
			$this->render_nested_input( CountryMeta::REGULATORS, $i, 'name', __( 'اسم الجهة (مثال: هيئة السوق المالية CMA)', 'alborsa-platform' ), (string) ( $row['name'] ?? '' ) );
			$this->render_nested_input( CountryMeta::REGULATORS, $i, 'role', __( 'الدور', 'alborsa-platform' ), (string) ( $row['role'] ?? '' ) );
			$this->render_nested_input( CountryMeta::REGULATORS, $i, 'scope', __( 'ما الذي تشرف عليه؟', 'alborsa-platform' ), (string) ( $row['scope'] ?? '' ) );
			$this->render_nested_input( CountryMeta::REGULATORS, $i, 'url', __( 'الموقع الرسمي (https://...)', 'alborsa-platform' ), (string) ( $row['url'] ?? '' ), 'ltr' );
			echo '</div></div>';
		}
		echo '</div>';

		echo '<hr style="margin:14px 0 10px;">';
		echo '<h4 style="margin:0 0 6px;">' . esc_html__( 'أفضل الوسطاء المتاحين في هذه الدولة (اتركه فارغاً لعرض أعلى 3 وسطاء منشورين تلقائياً)', 'alborsa-platform' ) . '</h4>';
		$selected_brokers = get_post_meta( $post->ID, CountryMeta::BROKER_IDS, true );
		$selected_map     = array_flip( is_array( $selected_brokers ) ? array_map( 'intval', $selected_brokers ) : array() );
		$brokers          = get_posts(
			array(
				'post_type'      => BrokersModule::POST_TYPE,
				'post_status'    => 'publish',
				'posts_per_page' => 50,
				'orderby'        => 'menu_order title',
				'order'          => 'ASC',
				'no_found_rows'  => true,
			)
		);

		echo '<div style="display:flex;flex-wrap:wrap;gap:10px;padding:8px;border:1px solid #dcdcde;border-radius:6px;background:#fff;">';
		foreach ( $brokers as $broker ) {
			if ( ! $broker instanceof \WP_Post ) {
				continue;
			}
			printf(
				'<label style="display:inline-flex;align-items:center;gap:5px;"><input type="checkbox" name="%1$s[%2$s][]" value="%3$d"%4$s><span>%5$s</span></label>',
				esc_attr( self::FORM_KEY ),
				esc_attr( CountryMeta::BROKER_IDS ),
				(int) $broker->ID,
				checked( isset( $selected_map[ $broker->ID ] ), true, false ),
				esc_html( $broker->post_title )
			);
		}
		echo '</div>';
	}

	public function render_faq_box( \WP_Post $post ): void {
		$faqs  = get_post_meta( $post->ID, CountryMeta::FAQS, true );
		$faqs  = is_array( $faqs ) ? array_values( $faqs ) : array();
		$slots = max( 4, count( $faqs ) );

		for ( $i = 0; $i < $slots; $i++ ) {
			$row = is_array( $faqs[ $i ] ?? null ) ? $faqs[ $i ] : array();
			echo '<div style="border:1px solid #dcdcde;border-radius:6px;padding:10px;margin-bottom:8px;background:#fcfcfc;">';
			/* translators: %d: FAQ question number. */
			$this->render_nested_input( CountryMeta::FAQS, $i, 'question', sprintf( __( 'السؤال #%d', 'alborsa-platform' ), $i + 1 ), (string) ( $row['question'] ?? '' ) );
			printf(
				'<p style="margin:6px 0 0;"><label><strong>%1$s</strong><textarea class="widefat" rows="2" name="%2$s[%3$s][%4$d][answer]">%5$s</textarea></label></p>',
				esc_html__( 'الإجابة', 'alborsa-platform' ),
				esc_attr( self::FORM_KEY ),
				esc_attr( CountryMeta::FAQS ),
				(int) $i,
				esc_textarea( (string) ( $row['answer'] ?? '' ) )
			);
			echo '</div>';
		}

		$this->render_textarea( $post->ID, CountryMeta::DISCLAIMER, __( 'إفصاح وملاحظة المراجعة أسفل الصفحة', 'alborsa-platform' ), 2 );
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
			CountryMeta::CODE                 => array( $this->meta, 'sanitize_country_code' ),
			CountryMeta::STATUS               => array( $this->meta, 'sanitize_status' ),
			CountryMeta::SHORT_MARKETS        => array( $this->meta, 'sanitize_text' ),
			CountryMeta::SUBTITLE             => array( $this->meta, 'sanitize_textarea' ),
			CountryMeta::HIGHLIGHTS           => array( $this->meta, 'sanitize_textarea' ),
			CountryMeta::MARKET_GROUP         => array( $this->meta, 'sanitize_key_value' ),
			CountryMeta::CURRENCY_NAME        => array( $this->meta, 'sanitize_text' ),
			CountryMeta::TRADING_DAYS         => array( $this->meta, 'sanitize_text' ),
			CountryMeta::TRADING_HOURS        => array( $this->meta, 'sanitize_text' ),
			CountryMeta::PRIMARY_REGULATOR    => array( $this->meta, 'sanitize_text' ),
			CountryMeta::PRIMARY_INDEX_NAME   => array( $this->meta, 'sanitize_text' ),
			CountryMeta::PRIMARY_INDEX_SYMBOL => array( $this->meta, 'sanitize_symbol' ),
			CountryMeta::PRIMARY_INDEX_PRICE  => array( $this->meta, 'sanitize_text' ),
			CountryMeta::PRIMARY_INDEX_CHANGE => array( $this->meta, 'sanitize_text' ),
			CountryMeta::PRIMARY_INDEX_PCT    => array( $this->meta, 'sanitize_text' ),
			CountryMeta::PRIMARY_INDEX_HIGH   => array( $this->meta, 'sanitize_text' ),
			CountryMeta::PRIMARY_INDEX_LOW    => array( $this->meta, 'sanitize_text' ),
			CountryMeta::FEATURED_SYMBOLS     => array( $this->meta, 'sanitize_text' ),
			CountryMeta::REGULATORS_INTRO     => array( $this->meta, 'sanitize_textarea' ),
			CountryMeta::CURRENCY_PAIR        => array( $this->meta, 'sanitize_symbol' ),
			CountryMeta::CURRENCY_TITLE       => array( $this->meta, 'sanitize_text' ),
			CountryMeta::CURRENCY_SUBTITLE    => array( $this->meta, 'sanitize_text' ),
			CountryMeta::CURRENCY_RATE        => array( $this->meta, 'sanitize_text' ),
			CountryMeta::CURRENCY_CHANGE      => array( $this->meta, 'sanitize_text' ),
			CountryMeta::CURRENCY_NOTE        => array( $this->meta, 'sanitize_textarea' ),
			CountryMeta::CURRENCY_UNIT        => array( $this->meta, 'sanitize_text' ),
			CountryMeta::DISCLAIMER           => array( $this->meta, 'sanitize_textarea' ),
			CountryMeta::NEWS_HEADING         => array( $this->meta, 'sanitize_text' ),
			CountryMeta::MARKETS_CTA_LABEL    => array( $this->meta, 'sanitize_text' ),
			CountryMeta::INDEX_DELAY_NOTE     => array( $this->meta, 'sanitize_text' ),
		);

		foreach ( $string_fields as $key => $sanitizer ) {
			$clean = $sanitizer( $payload[ $key ] ?? '' );
			if ( '' === $clean ) {
				delete_post_meta( $post_id, $key );
			} else {
				update_post_meta( $post_id, $key, $clean );
			}
		}

		foreach ( array( CountryMeta::PRIMARY_ASSET_ID, CountryMeta::CURRENCY_ASSET_ID ) as $int_key ) {
			$val = $this->meta->sanitize_positive_int( $payload[ $int_key ] ?? 0 );
			if ( $val > 0 ) {
				update_post_meta( $post_id, $int_key, $val );
			} else {
				delete_post_meta( $post_id, $int_key );
			}
		}

		update_post_meta( $post_id, CountryMeta::EXCHANGES, $this->meta->sanitize_exchanges( $payload[ CountryMeta::EXCHANGES ] ?? array() ) );
		update_post_meta( $post_id, CountryMeta::REGULATORS, $this->meta->sanitize_regulators( $payload[ CountryMeta::REGULATORS ] ?? array() ) );
		update_post_meta( $post_id, CountryMeta::BROKER_IDS, $this->meta->sanitize_id_list( $payload[ CountryMeta::BROKER_IDS ] ?? array() ) );
		update_post_meta( $post_id, CountryMeta::FAQS, $this->meta->sanitize_faqs( $payload[ CountryMeta::FAQS ] ?? array() ) );
		update_post_meta( $post_id, CountryMeta::PROVIDER_CONFIG, $this->meta->sanitize_provider_config( $payload[ CountryMeta::PROVIDER_CONFIG ] ?? array() ) );

		( new AuditLog() )->record( 'country_metadata_updated', CountriesModule::POST_TYPE, $post_id );
	}

	/**
	 * @return list<\WP_Post>
	 */
	private function published_assets(): array {
		$posts = get_posts(
			array(
				'post_type'      => AssetsModule::POST_TYPE,
				'post_status'    => 'publish',
				'posts_per_page' => 100,
				'orderby'        => 'menu_order title',
				'order'          => 'ASC',
				'no_found_rows'  => true,
			)
		);

		return is_array( $posts ) ? $posts : array();
	}

	/**
	 * @param list<\WP_Post> $assets Published asset posts.
	 */
	private function render_asset_select( string $meta_key, string $label, int $selected_id, array $assets ): void {
		echo '<p style="margin:0;"><label><strong>' . esc_html( $label ) . '</strong>';
		echo '<select class="widefat" name="' . esc_attr( self::FORM_KEY . '[' . $meta_key . ']' ) . '">';
		echo '<option value="0">' . esc_html__( '— بدون ربط (استخدام القيمة اليدوية) —', 'alborsa-platform' ) . '</option>';
		foreach ( $assets as $asset ) {
			$sym = (string) get_post_meta( $asset->ID, AssetMeta::CANONICAL_SYMBOL, true );
			$txt = '' !== $sym ? $asset->post_title . ' (' . $sym . ')' : $asset->post_title;
			echo '<option value="' . esc_attr( (string) $asset->ID ) . '"' . selected( $selected_id, $asset->ID, false ) . '>' . esc_html( $txt ) . '</option>';
		}
		echo '</select></label></p>';
	}

	/**
	 * @param list<\WP_Post> $assets Published asset posts.
	 */
	private function render_nested_asset_select( string $meta_key, int $index, string $field, string $label, int $selected_id, array $assets ): void {
		echo '<p style="margin:0;"><label><strong>' . esc_html( $label ) . '</strong>';
		echo '<select class="widefat" name="' . esc_attr( self::FORM_KEY . '[' . $meta_key . '][' . $index . '][' . $field . ']' ) . '">';
		echo '<option value="0">' . esc_html__( '— قيمة يدوية —', 'alborsa-platform' ) . '</option>';
		foreach ( $assets as $asset ) {
			$sym = (string) get_post_meta( $asset->ID, AssetMeta::CANONICAL_SYMBOL, true );
			$txt = '' !== $sym ? $asset->post_title . ' (' . $sym . ')' : $asset->post_title;
			echo '<option value="' . esc_attr( (string) $asset->ID ) . '"' . selected( $selected_id, $asset->ID, false ) . '>' . esc_html( $txt ) . '</option>';
		}
		echo '</select></label></p>';
	}

	private function render_input( int $post_id, string $meta_key, string $label, string $type = 'text', string $dir = '' ): void {
		$value    = $this->meta_string( $post_id, $meta_key );
		$dir_attr = '' !== $dir ? ' dir="' . esc_attr( $dir ) . '"' : '';
		printf(
			'<p style="margin:0;"><label for="%1$s"><strong>%2$s</strong><input class="widefat" id="%1$s" name="%3$s[%1$s]" type="%4$s" value="%5$s"%6$s></label></p>',
			esc_attr( $meta_key ),
			esc_html( $label ),
			esc_attr( self::FORM_KEY ),
			esc_attr( $type ),
			esc_attr( $value ),
			$dir_attr // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped above.
		);
	}

	private function render_nested_input( string $meta_key, int $index, string $field, string $label, string $value, string $dir = '' ): void {
		$dir_attr = '' !== $dir ? ' dir="' . esc_attr( $dir ) . '"' : '';
		printf(
			'<p style="margin:0;"><label><strong>%1$s</strong><input class="widefat" name="%2$s[%3$s][%4$d][%5$s]" type="text" value="%6$s"%7$s></label></p>',
			esc_html( $label ),
			esc_attr( self::FORM_KEY ),
			esc_attr( $meta_key ),
			(int) $index,
			esc_attr( $field ),
			esc_attr( $value ),
			$dir_attr // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped above.
		);
	}

	private function render_textarea( int $post_id, string $meta_key, string $label, int $rows = 3 ): void {
		$value = $this->meta_string( $post_id, $meta_key );
		printf(
			'<p style="margin:0;"><label for="%1$s"><strong>%2$s</strong><textarea class="widefat" id="%1$s" name="%3$s[%1$s]" rows="%4$d">%5$s</textarea></label></p>',
			esc_attr( $meta_key ),
			esc_html( $label ),
			esc_attr( self::FORM_KEY ),
			(int) $rows,
			esc_textarea( $value )
		);
	}

	private function meta_string( int $post_id, string $meta_key, string $fallback = '' ): string {
		$value = get_post_meta( $post_id, $meta_key, true );

		return is_scalar( $value ) && '' !== (string) $value ? (string) $value : $fallback;
	}

	private function can_save( int $post_id, \WP_Post $post ): bool {
		if ( CountriesModule::POST_TYPE !== $post->post_type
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
