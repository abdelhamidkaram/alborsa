<?php
/**
 * Country market profile metadata registration and sanitization.
 *
 * @package AlborsaPlatform
 */

declare(strict_types=1);

namespace Alborsa\Platform\Modules\Countries;

defined( 'ABSPATH' ) || exit;

final class CountryMeta {
	public const CODE                 = 'alb_country_code';
	public const STATUS               = 'alb_country_status';
	public const SHORT_MARKETS        = 'alb_country_short_markets';
	public const SUBTITLE             = 'alb_country_subtitle';
	public const HIGHLIGHTS           = 'alb_country_highlights';
	public const MARKET_GROUP         = 'alb_country_market_group';
	public const CURRENCY_NAME        = 'alb_country_currency_name';
	public const TRADING_DAYS         = 'alb_country_trading_days';
	public const TRADING_HOURS        = 'alb_country_trading_hours';
	public const PRIMARY_REGULATOR    = 'alb_country_primary_regulator';
	public const PRIMARY_ASSET_ID     = 'alb_country_primary_asset_id';
	public const PRIMARY_INDEX_NAME   = 'alb_country_primary_index_name';
	public const PRIMARY_INDEX_SYMBOL = 'alb_country_primary_index_symbol';
	public const PRIMARY_INDEX_PRICE  = 'alb_country_primary_index_price';
	public const PRIMARY_INDEX_CHANGE = 'alb_country_primary_index_change';
	public const PRIMARY_INDEX_PCT    = 'alb_country_primary_index_pct';
	public const PRIMARY_INDEX_HIGH   = 'alb_country_primary_index_high';
	public const PRIMARY_INDEX_LOW    = 'alb_country_primary_index_low';
	public const EXCHANGES            = 'alb_country_exchanges';
	public const FEATURED_SYMBOLS     = 'alb_country_featured_symbols';
	public const REGULATORS_INTRO     = 'alb_country_regulators_intro';
	public const REGULATORS           = 'alb_country_regulators';
	public const BROKER_IDS           = 'alb_country_broker_ids';
	public const CURRENCY_ASSET_ID    = 'alb_country_currency_asset_id';
	public const CURRENCY_PAIR        = 'alb_country_currency_pair';
	public const CURRENCY_TITLE       = 'alb_country_currency_title';
	public const CURRENCY_SUBTITLE    = 'alb_country_currency_subtitle';
	public const CURRENCY_RATE        = 'alb_country_currency_rate';
	public const CURRENCY_CHANGE      = 'alb_country_currency_change';
	public const CURRENCY_NOTE        = 'alb_country_currency_note';
	public const CURRENCY_UNIT        = 'alb_country_currency_unit';
	public const FAQS                 = 'alb_country_faqs';
	public const DISCLAIMER           = 'alb_country_disclaimer';
	public const NEWS_HEADING         = 'alb_country_news_heading';
	public const MARKETS_CTA_LABEL    = 'alb_country_markets_cta_label';
	public const INDEX_DELAY_NOTE     = 'alb_country_index_delay_note';
	public const PROVIDER_CONFIG      = '_alb_country_provider_config';

	public const STATUS_AVAILABLE   = 'available';
	public const STATUS_COMING_SOON = 'coming_soon';

	public const ALLOWED_STATUSES = array(
		self::STATUS_AVAILABLE,
		self::STATUS_COMING_SOON,
	);

	public function register(): void {
		$this->register_string( self::CODE, array( $this, 'sanitize_country_code' ) );
		$this->register_string( self::STATUS, array( $this, 'sanitize_status' ) );
		$this->register_string( self::SHORT_MARKETS, array( $this, 'sanitize_text' ) );
		$this->register_string( self::SUBTITLE, array( $this, 'sanitize_textarea' ) );
		$this->register_string( self::HIGHLIGHTS, array( $this, 'sanitize_textarea' ) );
		$this->register_string( self::MARKET_GROUP, array( $this, 'sanitize_key_value' ) );
		$this->register_string( self::CURRENCY_NAME, array( $this, 'sanitize_text' ) );
		$this->register_string( self::TRADING_DAYS, array( $this, 'sanitize_text' ) );
		$this->register_string( self::TRADING_HOURS, array( $this, 'sanitize_text' ) );
		$this->register_string( self::PRIMARY_REGULATOR, array( $this, 'sanitize_text' ) );
		$this->register_integer( self::PRIMARY_ASSET_ID );
		$this->register_string( self::PRIMARY_INDEX_NAME, array( $this, 'sanitize_text' ) );
		$this->register_string( self::PRIMARY_INDEX_SYMBOL, array( $this, 'sanitize_symbol' ) );
		$this->register_string( self::PRIMARY_INDEX_PRICE, array( $this, 'sanitize_text' ) );
		$this->register_string( self::PRIMARY_INDEX_CHANGE, array( $this, 'sanitize_text' ) );
		$this->register_string( self::PRIMARY_INDEX_PCT, array( $this, 'sanitize_text' ) );
		$this->register_string( self::PRIMARY_INDEX_HIGH, array( $this, 'sanitize_text' ) );
		$this->register_string( self::PRIMARY_INDEX_LOW, array( $this, 'sanitize_text' ) );
		$this->register_array( self::EXCHANGES, array( $this, 'sanitize_exchanges' ), array( 'type' => 'object' ) );
		$this->register_string( self::FEATURED_SYMBOLS, array( $this, 'sanitize_text' ) );
		$this->register_string( self::REGULATORS_INTRO, array( $this, 'sanitize_textarea' ) );
		$this->register_array( self::REGULATORS, array( $this, 'sanitize_regulators' ), array( 'type' => 'object' ) );
		$this->register_array( self::BROKER_IDS, array( $this, 'sanitize_id_list' ), array( 'type' => 'integer' ) );
		$this->register_integer( self::CURRENCY_ASSET_ID );
		$this->register_string( self::CURRENCY_PAIR, array( $this, 'sanitize_symbol' ) );
		$this->register_string( self::CURRENCY_TITLE, array( $this, 'sanitize_text' ) );
		$this->register_string( self::CURRENCY_SUBTITLE, array( $this, 'sanitize_text' ) );
		$this->register_string( self::CURRENCY_RATE, array( $this, 'sanitize_text' ) );
		$this->register_string( self::CURRENCY_CHANGE, array( $this, 'sanitize_text' ) );
		$this->register_string( self::CURRENCY_NOTE, array( $this, 'sanitize_textarea' ) );
		$this->register_string( self::CURRENCY_UNIT, array( $this, 'sanitize_text' ) );
		$this->register_array( self::FAQS, array( $this, 'sanitize_faqs' ), array( 'type' => 'object' ) );
		$this->register_string( self::DISCLAIMER, array( $this, 'sanitize_textarea' ) );
		$this->register_string( self::NEWS_HEADING, array( $this, 'sanitize_text' ) );
		$this->register_string( self::MARKETS_CTA_LABEL, array( $this, 'sanitize_text' ) );
		$this->register_string( self::INDEX_DELAY_NOTE, array( $this, 'sanitize_text' ) );
		$this->register_array( self::PROVIDER_CONFIG, array( $this, 'sanitize_provider_config' ), false );
	}

	public function can_edit( bool $allowed, string $meta_key, int $post_id ): bool {
		unset( $allowed, $meta_key );

		return current_user_can( 'edit_post', $post_id );
	}

	public function sanitize_country_code( mixed $value ): string {
		$clean = strtoupper( sanitize_text_field( $this->scalar_string( $value ) ) );

		return preg_match( '/\A[A-Z]{2,3}\z/', $clean ) ? $clean : '';
	}

	public function sanitize_status( mixed $value ): string {
		$clean = sanitize_key( $this->scalar_string( $value ) );

		return in_array( $clean, self::ALLOWED_STATUSES, true ) ? $clean : self::STATUS_COMING_SOON;
	}

	public function sanitize_symbol( mixed $value ): string {
		$clean = strtoupper( sanitize_text_field( $this->scalar_string( $value ) ) );

		return preg_match( '~\A[A-Z0-9.^=_:/-]{1,32}\z~', $clean ) ? $clean : '';
	}

	public function sanitize_key_value( mixed $value ): string {
		return sanitize_key( $this->scalar_string( $value ) );
	}

	public function sanitize_text( mixed $value ): string {
		return sanitize_text_field( $this->scalar_string( $value ) );
	}

	public function sanitize_textarea( mixed $value ): string {
		return sanitize_textarea_field( $this->scalar_string( $value ) );
	}

	public function sanitize_positive_int( mixed $value ): int {
		return is_numeric( $value ) ? max( 0, (int) $value ) : 0;
	}

	/**
	 * @return list<int>
	 */
	public function sanitize_id_list( mixed $value ): array {
		if ( ! is_array( $value ) ) {
			return array();
		}

		$ids = array();
		foreach ( $value as $item ) {
			$id = $this->sanitize_positive_int( $item );
			if ( $id > 0 ) {
				$ids[ $id ] = $id;
			}
		}

		return array_values( $ids );
	}

	/**
	 * @return list<array<string, int|string>>
	 */
	public function sanitize_exchanges( mixed $value ): array {
		if ( ! is_array( $value ) ) {
			return array();
		}

		$items = array();
		foreach ( $value as $row ) {
			if ( ! is_array( $row ) ) {
				continue;
			}
			$name = $this->sanitize_text( $row['name'] ?? '' );
			if ( '' === $name ) {
				continue;
			}

			$items[] = array(
				'name'            => $name,
				'index_label'     => $this->sanitize_text( $row['index_label'] ?? '' ),
				'asset_id'        => $this->sanitize_positive_int( $row['asset_id'] ?? 0 ),
				'price'           => $this->sanitize_text( $row['price'] ?? '' ),
				'change'          => $this->sanitize_text( $row['change'] ?? '' ),
				'pct'             => $this->sanitize_text( $row['pct'] ?? '' ),
				'companies_count' => $this->sanitize_text( $row['companies_count'] ?? '' ),
				'trading_hours'   => $this->sanitize_text( $row['trading_hours'] ?? '' ),
				'url'             => esc_url_raw( $this->scalar_string( $row['url'] ?? '' ), array( 'http', 'https' ) ),
			);
		}

		return array_slice( $items, 0, 6 );
	}

	/**
	 * @return list<array<string, string>>
	 */
	public function sanitize_regulators( mixed $value ): array {
		if ( ! is_array( $value ) ) {
			return array();
		}

		$items = array();
		foreach ( $value as $row ) {
			if ( ! is_array( $row ) ) {
				continue;
			}
			$name = $this->sanitize_text( $row['name'] ?? '' );
			if ( '' === $name ) {
				continue;
			}

			$items[] = array(
				'name'  => $name,
				'role'  => $this->sanitize_textarea( $row['role'] ?? '' ),
				'scope' => $this->sanitize_textarea( $row['scope'] ?? '' ),
				'url'   => esc_url_raw( $this->scalar_string( $row['url'] ?? '' ), array( 'http', 'https' ) ),
			);
		}

		return array_slice( $items, 0, 8 );
	}

	/**
	 * @return list<array<string, string>>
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

		return array_slice( $items, 0, 12 );
	}

	/**
	 * @return array<string, mixed>
	 */
	public function sanitize_provider_config( mixed $value ): array {
		if ( ! is_array( $value ) ) {
			return array();
		}

		return array(
			'provider_key'         => $this->sanitize_key_value( $value['provider_key'] ?? 'mock' ),
			'primary_index_symbol' => $this->sanitize_symbol( $value['primary_index_symbol'] ?? '' ),
			'currency_pair_symbol' => $this->sanitize_symbol( $value['currency_pair_symbol'] ?? '' ),
			'delay_seconds'        => $this->sanitize_positive_int( $value['delay_seconds'] ?? 900 ),
			'enabled'              => ! empty( $value['enabled'] ),
		);
	}

	/**
	 * @param callable(mixed): string $sanitize_callback Field sanitizer.
	 */
	private function register_string( string $meta_key, callable $sanitize_callback ): void {
		register_post_meta(
			CountriesModule::POST_TYPE,
			$meta_key,
			array(
				'type'              => 'string',
				'single'            => true,
				'show_in_rest'      => true,
				'sanitize_callback' => $sanitize_callback,
				'auth_callback'     => array( $this, 'can_edit' ),
			)
		);
	}

	private function register_integer( string $meta_key ): void {
		register_post_meta(
			CountriesModule::POST_TYPE,
			$meta_key,
			array(
				'type'              => 'integer',
				'single'            => true,
				'show_in_rest'      => true,
				'sanitize_callback' => array( $this, 'sanitize_positive_int' ),
				'auth_callback'     => array( $this, 'can_edit' ),
			)
		);
	}

	/**
	 * @param callable(mixed): array<mixed> $sanitize_callback Field sanitizer.
	 * @param array<string, mixed>|false    $rest_items_schema Item schema for REST exposure or false to keep private.
	 */
	private function register_array( string $meta_key, callable $sanitize_callback, array|false $rest_items_schema ): void {
		$show_in_rest = false === $rest_items_schema
			? false
			: array(
				'schema' => array(
					'type'  => 'array',
					'items' => $rest_items_schema,
				),
			);

		register_post_meta(
			CountriesModule::POST_TYPE,
			$meta_key,
			array(
				'type'              => 'array',
				'single'            => true,
				'show_in_rest'      => $show_in_rest,
				'sanitize_callback' => $sanitize_callback,
				'auth_callback'     => array( $this, 'can_edit' ),
			)
		);
	}

	private function scalar_string( mixed $value ): string {
		return is_scalar( $value ) ? (string) $value : '';
	}
}
