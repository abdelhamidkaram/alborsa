<?php
/**
 * Admin meta boxes for financial assets and simulated quote synchronization.
 *
 * @package AlborsaPlatform
 */

declare(strict_types=1);

namespace Alborsa\Platform\Modules\Assets;

use Alborsa\Platform\Foundation\AuditLog;
use Alborsa\Platform\Modules\MarketData\MockQuoteProvider;
use Alborsa\Platform\Modules\MarketData\NormalizedQuote;
use Alborsa\Platform\Modules\MarketData\ProviderHealthStore;
use Alborsa\Platform\Modules\MarketData\QuoteCache;
use Alborsa\Platform\Modules\MarketData\QuoteMapping;
use Alborsa\Platform\Modules\MarketData\QuoteReadService;
use Alborsa\Platform\Modules\MarketData\QuoteRepository;
use Alborsa\Platform\Modules\MarketData\QuoteSyncService;

defined( 'ABSPATH' ) || exit;

final class AssetAdminMetaBox {
	private const NONCE_ACTION = 'alborsa_platform_save_asset_meta';
	private const NONCE_NAME   = 'alborsa_platform_asset_nonce';
	private const FORM_KEY     = 'alborsa_asset';
	private const QUOTE_KEY    = 'alborsa_asset_mock_quote';
	private const MOCK_KEY     = 'mock';
	private const MOCK_DELAY   = 900;

	public function __construct( private AssetMeta $meta ) {
	}

	public function register(): void {
		add_action( 'add_meta_boxes', array( $this, 'add_meta_boxes' ) );
		add_action( 'save_post_' . AssetsModule::POST_TYPE, array( $this, 'save' ), 10, 2 );
	}

	public function add_meta_boxes(): void {
		add_meta_box(
			'alborsa-asset-profile',
			__( 'بيانات الأصل وسوق التداول', 'alborsa-platform' ),
			array( $this, 'render_profile_box' ),
			AssetsModule::POST_TYPE,
			'normal',
			'high'
		);

		add_meta_box(
			'alborsa-asset-mock-quote',
			__( 'محاكاة بيانات المزود (سعر الجلسة والاتجاه)', 'alborsa-platform' ),
			array( $this, 'render_mock_quote_box' ),
			AssetsModule::POST_TYPE,
			'normal',
			'default'
		);
	}

	public function render_profile_box( \WP_Post $post ): void {
		wp_nonce_field( self::NONCE_ACTION, self::NONCE_NAME );

		$market_group = $this->meta_string( $post->ID, AssetMeta::MARKET_GROUP );
		$market_opts  = array(
			''            => __( '— اختر السوق في صفحة الأسواق —', 'alborsa-platform' ),
			'tadawul'     => __( 'تداول (السوق المالية السعودية)', 'alborsa-platform' ),
			'uae'         => __( 'دبي وأبوظبي (DFM / ADX)', 'alborsa-platform' ),
			'forex'       => __( 'فوركس (سوق العملات الأجنبية)', 'alborsa-platform' ),
			'commodities' => __( 'سلع (ذهب ونفط ومعادن)', 'alborsa-platform' ),
			'crypto'      => __( 'كريبتو (عملات رقمية)', 'alborsa-platform' ),
		);

		echo '<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:12px;">';
		$this->render_text_input( $post->ID, AssetMeta::CANONICAL_SYMBOL, __( 'الرمز الموحّد (مثال: TASI أو 2222)', 'alborsa-platform' ), 'text', 'ltr' );

		echo '<p style="margin:0;"><label for="alb_asset_market_group"><strong>' . esc_html__( 'السوق (تبويب صفحة الأسواق)', 'alborsa-platform' ) . '</strong></label>';
		echo '<select class="widefat" id="alb_asset_market_group" name="' . esc_attr( self::FORM_KEY . '[' . AssetMeta::MARKET_GROUP . ']' ) . '">';
		foreach ( $market_opts as $opt_key => $opt_label ) {
			echo '<option value="' . esc_attr( $opt_key ) . '"' . selected( $market_group, $opt_key, false ) . '>' . esc_html( $opt_label ) . '</option>';
		}
		echo '</select></p>';

		$this->render_text_input( $post->ID, AssetMeta::UNIT, __( 'وحدة التسعير (مثال: نقطة، ريال سعودي)', 'alborsa-platform' ) );
		$this->render_text_input( $post->ID, AssetMeta::BASE_CURRENCY, __( 'العملة الأساسية (3 أحرف، مثال: SAR)', 'alborsa-platform' ), 'text', 'ltr' );
		$this->render_text_input( $post->ID, AssetMeta::QUOTE_CURRENCY, __( 'عملة التسعير (3 أحرف، مثال: SAR أو USD)', 'alborsa-platform' ), 'text', 'ltr' );
		$this->render_text_input( $post->ID, AssetMeta::LISTING_STATUS, __( 'حالة الإدراج (مثال: listed)', 'alborsa-platform' ), 'text', 'ltr' );
		$this->render_text_input( $post->ID, AssetMeta::ISIN, __( 'رمز ISIN (اختياري)', 'alborsa-platform' ), 'text', 'ltr' );
		$this->render_text_input( $post->ID, AssetMeta::OFFICIAL_WEBSITE, __( 'الموقع الرسمي (اختياري)', 'alborsa-platform' ), 'url', 'ltr' );
		echo '</div>';

		echo '<hr style="margin:16px 0 12px;">';
		echo '<p class="description" style="margin-bottom:10px;">' . esc_html__( 'حقول اختيارية لتخصيص البطاقة الداكنة وقسم النبذة (تُستنتج تلقائياً من القطاع والكمية والعملة عند تركها فارغة):', 'alborsa-platform' ) . '</p>';
		echo '<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:12px;">';
		$this->render_text_input( $post->ID, AssetMeta::STAT4_LABEL, __( 'تسمية الإحصاء الرابع (مثال: عدد الشركات)', 'alborsa-platform' ) );
		$this->render_text_input( $post->ID, AssetMeta::STAT4_VALUE, __( 'قيمة الإحصاء الرابع (مثال: 269 شركة)', 'alborsa-platform' ) );
		$this->render_text_input( $post->ID, AssetMeta::META3_LABEL, __( 'تسمية البند الثالث بالنبذة', 'alborsa-platform' ) );
		$this->render_text_input( $post->ID, AssetMeta::META3_VALUE, __( 'قيمة البند الثالث بالنبذة', 'alborsa-platform' ) );
		$this->render_text_input( $post->ID, AssetMeta::META4_LABEL, __( 'تسمية بند العملة (مثال: عملة المؤشر)', 'alborsa-platform' ) );
		echo '</div>';
	}

	public function render_mock_quote_box( \WP_Post $post ): void {
		$quote        = $this->current_quote_values( $post->ID );
		$mock_enabled = $this->has_enabled_mock_mapping( $post->ID ) || '' !== $quote['price'];

		echo '<p class="description" style="margin-top:0;">';
		echo esc_html__( 'عند حفظ الأصل مع تفعيل المحاكاة، تُزامَن هذه القيم عبر MockQuoteProvider وتُحفظ كلقطة حقيقية داخل جدول الأسعار (wp_alb_market_quotes) والكاش، حتى يتم ربط مزود الأسعار الخارجي لاحقاً.', 'alborsa-platform' );
		echo '</p>';

		echo '<p><label><input type="checkbox" name="' . esc_attr( self::QUOTE_KEY . '[enabled]' ) . '" value="1"' . checked( $mock_enabled, true, false ) . '> ';
		echo '<strong>' . esc_html__( 'تفعيل محاكاة المزود (mock) ومزامنة لقطة السعر عند الحفظ', 'alborsa-platform' ) . '</strong></label></p>';

		echo '<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(175px,1fr));gap:12px;">';
		$this->render_quote_input( 'price', __( 'السعر الحالي', 'alborsa-platform' ), $quote['price'] );
		$this->render_quote_input( 'previous_close', __( 'الإغلاق السابق', 'alborsa-platform' ), $quote['previous_close'] );
		$this->render_quote_input( 'high_price', __( 'الأعلى اليوم', 'alborsa-platform' ), $quote['high_price'] );
		$this->render_quote_input( 'low_price', __( 'الأدنى اليوم', 'alborsa-platform' ), $quote['low_price'] );
		$this->render_quote_input( 'absolute_change', __( 'التغيير (يُحسب تلقائياً إن تُرك فارغاً)', 'alborsa-platform' ), $quote['absolute_change'] );
		$this->render_quote_input( 'percent_change', __( 'النسبة % (تُحسب تلقائياً إن تُركت فارغة)', 'alborsa-platform' ), $quote['percent_change'] );
		$this->render_quote_input( 'volume', __( 'الكمية الرقمية (للترتيب)', 'alborsa-platform' ), $quote['volume'] );
		$this->render_text_input( $post->ID, AssetMeta::VOLUME_LABEL, __( 'نص الكمية للعرض (مثال: 18.4 مليون)', 'alborsa-platform' ) );
		echo '</div>';

		$spark = $this->meta_string( $post->ID, AssetMeta::SPARK_SERIES );
		echo '<p style="margin-top:12px;"><label for="alb_asset_spark_series"><strong>' . esc_html__( 'نقاط اتجاه اليوم للرسم المصغّر (أرقام مفصولة بفواصل)', 'alborsa-platform' ) . '</strong></label>';
		echo '<input class="widefat" dir="ltr" id="alb_asset_spark_series" name="' . esc_attr( self::FORM_KEY . '[' . AssetMeta::SPARK_SERIES . ']' ) . '" type="text" value="' . esc_attr( $spark ) . '" placeholder="12302, 12325, 12360, 12410, 12450.32"></p>';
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

		$values = array(
			AssetMeta::CANONICAL_SYMBOL => $this->meta->sanitize_symbol( $payload[ AssetMeta::CANONICAL_SYMBOL ] ?? '' ),
			AssetMeta::MARKET_GROUP     => $this->meta->sanitize_market_group( $payload[ AssetMeta::MARKET_GROUP ] ?? '' ),
			AssetMeta::UNIT             => $this->meta->sanitize_label( $payload[ AssetMeta::UNIT ] ?? '' ),
			AssetMeta::BASE_CURRENCY    => $this->meta->sanitize_currency( $payload[ AssetMeta::BASE_CURRENCY ] ?? '' ),
			AssetMeta::QUOTE_CURRENCY   => $this->meta->sanitize_currency( $payload[ AssetMeta::QUOTE_CURRENCY ] ?? '' ),
			AssetMeta::LISTING_STATUS   => $this->meta->sanitize_listing_status( $payload[ AssetMeta::LISTING_STATUS ] ?? '' ),
			AssetMeta::ISIN             => $this->meta->sanitize_isin( $payload[ AssetMeta::ISIN ] ?? '' ),
			AssetMeta::OFFICIAL_WEBSITE => $this->meta->sanitize_http_url( $payload[ AssetMeta::OFFICIAL_WEBSITE ] ?? '' ),
			AssetMeta::VOLUME_LABEL     => $this->meta->sanitize_label( $payload[ AssetMeta::VOLUME_LABEL ] ?? '' ),
			AssetMeta::STAT4_LABEL      => $this->meta->sanitize_label( $payload[ AssetMeta::STAT4_LABEL ] ?? '' ),
			AssetMeta::STAT4_VALUE      => $this->meta->sanitize_label( $payload[ AssetMeta::STAT4_VALUE ] ?? '' ),
			AssetMeta::META3_LABEL      => $this->meta->sanitize_label( $payload[ AssetMeta::META3_LABEL ] ?? '' ),
			AssetMeta::META3_VALUE      => $this->meta->sanitize_label( $payload[ AssetMeta::META3_VALUE ] ?? '' ),
			AssetMeta::META4_LABEL      => $this->meta->sanitize_label( $payload[ AssetMeta::META4_LABEL ] ?? '' ),
			AssetMeta::SPARK_SERIES     => $this->meta->sanitize_spark_series( $payload[ AssetMeta::SPARK_SERIES ] ?? '' ),
		);

		foreach ( $values as $meta_key => $value ) {
			if ( '' === $value ) {
				delete_post_meta( $post_id, $meta_key );
				continue;
			}

			update_post_meta( $post_id, $meta_key, $value );
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Missing,WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- can_save() verifies the nonce; quote payload is normalized below.
		$quote_payload = isset( $_POST[ self::QUOTE_KEY ] ) && is_array( $_POST[ self::QUOTE_KEY ] ) ? wp_unslash( $_POST[ self::QUOTE_KEY ] ) : array();
		$this->sync_mock_quote(
			$post_id,
			$values[ AssetMeta::CANONICAL_SYMBOL ],
			'' !== $values[ AssetMeta::QUOTE_CURRENCY ] ? $values[ AssetMeta::QUOTE_CURRENCY ] : $values[ AssetMeta::BASE_CURRENCY ],
			$quote_payload
		);

		( new AuditLog() )->record( 'asset_metadata_updated', AssetsModule::POST_TYPE, $post_id );
	}

	/**
	 * Synchronizes a simulated quote snapshot via MockQuoteProvider + QuoteSyncService.
	 *
	 * @param array<string, mixed> $quote_payload Submitted mock quote form values.
	 */
	private function sync_mock_quote( int $post_id, string $symbol, string $currency, array $quote_payload ): void {
		$enabled = ! empty( $quote_payload['enabled'] );
		$price   = $this->clean_decimal( $quote_payload['price'] ?? '' );

		if ( ! $enabled || '' === $symbol || '' === $price ) {
			if ( ! $enabled ) {
				$this->disable_mock_mapping( $post_id );
			}
			return;
		}

		$previous_close  = $this->clean_decimal( $quote_payload['previous_close'] ?? '' );
		$high_price      = $this->clean_decimal( $quote_payload['high_price'] ?? '' );
		$low_price       = $this->clean_decimal( $quote_payload['low_price'] ?? '' );
		$volume          = $this->clean_decimal( $quote_payload['volume'] ?? '' );
		$absolute_change = $this->clean_decimal( $quote_payload['absolute_change'] ?? '', true );
		$percent_change  = $this->clean_decimal( $quote_payload['percent_change'] ?? '', true );

		if ( '' === $absolute_change && '' !== $previous_close ) {
			$absolute_change = $this->format_decimal( (float) $price - (float) $previous_close, 4 );
		}
		if ( '' === $percent_change && '' !== $previous_close && 0.0 !== (float) $previous_close ) {
			$percent_change = $this->format_decimal( ( ( (float) $price - (float) $previous_close ) / (float) $previous_close ) * 100.0, 2 );
		}

		$now_iso   = gmdate( 'Y-m-d\TH:i:s\Z' );
		$quote_cur = preg_match( '/\A[A-Z]{3}\z/', $currency ) ? $currency : 'SAR';

		$normalized = NormalizedQuote::from_array(
			array(
				'provider_key'     => self::MOCK_KEY,
				'provider_symbol'  => $symbol,
				'price'            => $price,
				'open_price'       => '' !== $previous_close ? $previous_close : $price,
				'previous_close'   => '' !== $previous_close ? $previous_close : null,
				'high_price'       => '' !== $high_price ? $high_price : null,
				'low_price'        => '' !== $low_price ? $low_price : null,
				'volume'           => '' !== $volume ? $volume : null,
				'absolute_change'  => '' !== $absolute_change ? $absolute_change : null,
				'percent_change'   => '' !== $percent_change ? $percent_change : null,
				'currency'         => $quote_cur,
				'market_timestamp' => $now_iso,
				'received_at'      => $now_iso,
				'delay_seconds'    => self::MOCK_DELAY,
				'status'           => NormalizedQuote::DELAYED,
			)
		);

		if ( is_wp_error( $normalized ) ) {
			return;
		}

		$mapping_array = array(
			'provider_key'       => self::MOCK_KEY,
			'provider_symbol'    => $symbol,
			'data_capabilities'  => array( 'quotes' ),
			'data_delay_seconds' => self::MOCK_DELAY,
			'attribution_label'  => __( 'محاكاة بيانات السوق (تأخير 15 دقيقة)', 'alborsa-platform' ),
			'attribution_url'    => '',
			'enabled'            => true,
		);

		$this->upsert_mock_mapping( $post_id, $mapping_array );

		global $wpdb;
		if ( ! $wpdb instanceof \wpdb ) {
			return;
		}

		$mapping = QuoteMapping::from_array( $mapping_array );
		if ( null === $mapping ) {
			return;
		}

		$provider = new MockQuoteProvider( array( $symbol => $normalized ) );
		$sync     = new QuoteSyncService( new QuoteRepository( $wpdb ), new QuoteCache(), new ProviderHealthStore() );
		$sync->sync(
			$provider,
			array(
				array(
					'asset_id' => $post_id,
					'mapping'  => $mapping,
				),
			)
		);
	}

	/**
	 * @param array<string, mixed> $mock_record Mock provider mapping entry.
	 */
	private function upsert_mock_mapping( int $post_id, array $mock_record ): void {
		$existing = get_post_meta( $post_id, AssetMeta::PROVIDER_MAPPINGS, true );
		$updated  = array();

		if ( is_array( $existing ) ) {
			foreach ( $existing as $record ) {
				if ( is_array( $record ) && self::MOCK_KEY !== ( $record['provider_key'] ?? '' ) ) {
					$updated[] = $record;
				}
			}
		}

		$updated[] = $mock_record;
		update_post_meta( $post_id, AssetMeta::PROVIDER_MAPPINGS, $this->meta->sanitize_provider_mappings( $updated ) );
	}

	private function disable_mock_mapping( int $post_id ): void {
		$existing = get_post_meta( $post_id, AssetMeta::PROVIDER_MAPPINGS, true );
		if ( ! is_array( $existing ) ) {
			return;
		}

		$updated = array();
		foreach ( $existing as $record ) {
			if ( ! is_array( $record ) ) {
				continue;
			}
			if ( self::MOCK_KEY === ( $record['provider_key'] ?? '' ) ) {
				$record['enabled'] = false;
			}
			$updated[] = $record;
		}

		update_post_meta( $post_id, AssetMeta::PROVIDER_MAPPINGS, $this->meta->sanitize_provider_mappings( $updated ) );
	}

	private function has_enabled_mock_mapping( int $post_id ): bool {
		$existing = get_post_meta( $post_id, AssetMeta::PROVIDER_MAPPINGS, true );
		if ( ! is_array( $existing ) ) {
			return false;
		}

		foreach ( $existing as $record ) {
			if ( is_array( $record ) && self::MOCK_KEY === ( $record['provider_key'] ?? '' ) && ! empty( $record['enabled'] ) ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * @return array<string, string>
	 */
	private function current_quote_values( int $post_id ): array {
		$defaults = array(
			'price'           => '',
			'previous_close'  => '',
			'high_price'      => '',
			'low_price'       => '',
			'absolute_change' => '',
			'percent_change'  => '',
			'volume'          => '',
		);

		$service = QuoteReadService::from_wordpress();
		if ( is_wp_error( $service ) ) {
			return $defaults;
		}

		$result = $service->find_for_asset( $post_id );
		if ( is_wp_error( $result ) ) {
			return $defaults;
		}

		$data = $result->data();

		return array(
			'price'           => is_scalar( $data['price'] ?? null ) ? (string) $data['price'] : '',
			'previous_close'  => is_scalar( $data['previous_close'] ?? null ) ? (string) $data['previous_close'] : '',
			'high_price'      => is_scalar( $data['high'] ?? null ) ? (string) $data['high'] : '',
			'low_price'       => is_scalar( $data['low'] ?? null ) ? (string) $data['low'] : '',
			'absolute_change' => is_scalar( $data['absolute_change'] ?? null ) ? (string) $data['absolute_change'] : '',
			'percent_change'  => is_scalar( $data['percent_change'] ?? null ) ? (string) $data['percent_change'] : '',
			'volume'          => is_scalar( $data['volume'] ?? null ) ? (string) $data['volume'] : '',
		);
	}

	private function render_text_input(
		int $post_id,
		string $meta_key,
		string $label,
		string $type = 'text',
		string $dir = ''
	): void {
		$value    = $this->meta_string( $post_id, $meta_key );
		$dir_attr = '' !== $dir ? ' dir="' . esc_attr( $dir ) . '"' : '';
		printf(
			'<p style="margin:0;"><label for="%1$s"><strong>%2$s</strong></label><input class="widefat" id="%1$s" name="%3$s[%1$s]" type="%4$s" value="%5$s"%6$s></p>',
			esc_attr( $meta_key ),
			esc_html( $label ),
			esc_attr( self::FORM_KEY ),
			esc_attr( $type ),
			esc_attr( $value ),
			$dir_attr // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped immediately above.
		);
	}

	private function render_quote_input( string $field_key, string $label, string $value ): void {
		printf(
			'<p style="margin:0;"><label for="alb_mq_%1$s"><strong>%2$s</strong></label><input class="widefat" dir="ltr" id="alb_mq_%1$s" name="%3$s[%1$s]" type="text" value="%4$s"></p>',
			esc_attr( $field_key ),
			esc_html( $label ),
			esc_attr( self::QUOTE_KEY ),
			esc_attr( $value )
		);
	}

	private function meta_string( int $post_id, string $meta_key ): string {
		$value = get_post_meta( $post_id, $meta_key, true );

		return is_scalar( $value ) ? (string) $value : '';
	}

	private function clean_decimal( mixed $value, bool $signed = false ): string {
		if ( ! is_scalar( $value ) ) {
			return '';
		}
		$clean = str_replace( array( ',', ' ' ), '', trim( (string) $value ) );
		if ( '' === $clean ) {
			return '';
		}
		$pattern = $signed ? '/\A[+-]?\d{1,20}(?:\.\d{1,10})?\z/' : '/\A\d{1,20}(?:\.\d{1,10})?\z/';

		if ( ! preg_match( $pattern, $clean ) ) {
			return '';
		}

		return ltrim( $clean, '+' );
	}

	private function format_decimal( float $value, int $decimals ): string {
		$formatted = number_format( $value, $decimals, '.', '' );

		return rtrim( rtrim( $formatted, '0' ), '.' );
	}

	private function can_save( int $post_id, \WP_Post $post ): bool {
		if ( AssetsModule::POST_TYPE !== $post->post_type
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
