<?php
/**
 * Term metadata registration and admin UI for Education tracks and levels.
 *
 * Adds sort order, icon key (for topics), bar level (for levels), and short description
 * to alb_guide_track and alb_guide_level terms.
 *
 * @package AlborsaPlatform
 */

declare(strict_types=1);

namespace Alborsa\Platform\Modules\Education;

use Alborsa\Platform\Modules\Editorial\EditorialModule;

defined( 'ABSPATH' ) || exit;

final class GuideTaxonomyMeta {
	public const ORDER      = 'alb_term_order';
	public const ICON       = 'alb_term_icon';
	public const BARS       = 'alb_term_bars';
	public const SHORT_DESC = 'alb_term_short_desc';

	private const NONCE_ACTION = 'alborsa_platform_save_guide_term_meta';
	private const NONCE_NAME   = 'alborsa_platform_guide_term_meta_nonce';
	private const VALID_ICONS  = array( 'stocks', 'forex', 'analysis', 'crypto', 'islamic', 'book' );

	public function register(): void {
		foreach ( array( EditorialModule::GUIDE_TRACK_TAXONOMY, EditorialModule::GUIDE_LEVEL_TAXONOMY ) as $taxonomy ) {
			register_term_meta(
				$taxonomy,
				self::ORDER,
				array(
					'type'              => 'integer',
					'single'            => true,
					'show_in_rest'      => true,
					'sanitize_callback' => array( $this, 'sanitize_order' ),
				)
			);
			register_term_meta(
				$taxonomy,
				self::SHORT_DESC,
				array(
					'type'              => 'string',
					'single'            => true,
					'show_in_rest'      => true,
					'sanitize_callback' => array( $this, 'sanitize_short_desc' ),
				)
			);
		}

		register_term_meta(
			EditorialModule::GUIDE_TRACK_TAXONOMY,
			self::ICON,
			array(
				'type'              => 'string',
				'single'            => true,
				'show_in_rest'      => true,
				'sanitize_callback' => array( $this, 'sanitize_icon' ),
			)
		);

		register_term_meta(
			EditorialModule::GUIDE_LEVEL_TAXONOMY,
			self::BARS,
			array(
				'type'              => 'integer',
				'single'            => true,
				'show_in_rest'      => true,
				'sanitize_callback' => array( $this, 'sanitize_bars' ),
			)
		);

		add_action( EditorialModule::GUIDE_TRACK_TAXONOMY . '_add_form_fields', array( $this, 'render_track_add_fields' ) );
		add_action( EditorialModule::GUIDE_TRACK_TAXONOMY . '_edit_form_fields', array( $this, 'render_track_edit_fields' ) );
		add_action( 'created_' . EditorialModule::GUIDE_TRACK_TAXONOMY, array( $this, 'save_track_fields' ) );
		add_action( 'edited_' . EditorialModule::GUIDE_TRACK_TAXONOMY, array( $this, 'save_track_fields' ) );

		add_action( EditorialModule::GUIDE_LEVEL_TAXONOMY . '_add_form_fields', array( $this, 'render_level_add_fields' ) );
		add_action( EditorialModule::GUIDE_LEVEL_TAXONOMY . '_edit_form_fields', array( $this, 'render_level_edit_fields' ) );
		add_action( 'created_' . EditorialModule::GUIDE_LEVEL_TAXONOMY, array( $this, 'save_level_fields' ) );
		add_action( 'edited_' . EditorialModule::GUIDE_LEVEL_TAXONOMY, array( $this, 'save_level_fields' ) );
	}

	public function sanitize_order( mixed $value ): int {
		return is_scalar( $value ) ? max( 0, min( 999, (int) $value ) ) : 0;
	}

	public function sanitize_bars( mixed $value ): int {
		$num = is_scalar( $value ) ? (int) $value : 1;

		return max( 1, min( 3, $num ) );
	}

	public function sanitize_icon( mixed $value ): string {
		$raw = is_scalar( $value ) ? strtolower( trim( (string) $value ) ) : '';

		return in_array( $raw, self::VALID_ICONS, true ) ? $raw : 'stocks';
	}

	public function sanitize_short_desc( mixed $value ): string {
		return is_scalar( $value ) ? sanitize_textarea_field( (string) $value ) : '';
	}

	public function render_track_add_fields(): void {
		wp_nonce_field( self::NONCE_ACTION, self::NONCE_NAME );
		echo '<div class="form-field"><label for="alb_term_order">' . esc_html__( 'ترتيب العرض', 'alborsa-platform' ) . '</label>';
		echo '<input type="number" name="alb_term_order" id="alb_term_order" value="0" min="0" max="999"></div>';
		echo '<div class="form-field"><label for="alb_term_icon">' . esc_html__( 'الأيقونة', 'alborsa-platform' ) . '</label>';
		echo '<select name="alb_term_icon" id="alb_term_icon">';
		$this->render_icon_options( 'stocks' );
		echo '</select></div>';
	}

	public function render_track_edit_fields( \WP_Term $term ): void {
		$order = (int) get_term_meta( $term->term_id, self::ORDER, true );
		$icon  = $this->sanitize_icon( get_term_meta( $term->term_id, self::ICON, true ) );
		wp_nonce_field( self::NONCE_ACTION, self::NONCE_NAME );

		echo '<tr class="form-field"><th scope="row"><label for="alb_term_order">' . esc_html__( 'ترتيب العرض', 'alborsa-platform' ) . '</label></th><td>';
		printf( '<input type="number" name="alb_term_order" id="alb_term_order" value="%d" min="0" max="999">', (int) $order );
		echo '</td></tr>';

		echo '<tr class="form-field"><th scope="row"><label for="alb_term_icon">' . esc_html__( 'الأيقونة', 'alborsa-platform' ) . '</label></th><td>';
		echo '<select name="alb_term_icon" id="alb_term_icon">';
		$this->render_icon_options( $icon );
		echo '</select></td></tr>';
	}

	public function render_level_add_fields(): void {
		wp_nonce_field( self::NONCE_ACTION, self::NONCE_NAME );
		echo '<div class="form-field"><label for="alb_term_order">' . esc_html__( 'ترتيب المستوى', 'alborsa-platform' ) . '</label>';
		echo '<input type="number" name="alb_term_order" id="alb_term_order" value="1" min="0" max="999"></div>';
		echo '<div class="form-field"><label for="alb_term_bars">' . esc_html__( 'عدد أعمدة شارة المستوى (1–3)', 'alborsa-platform' ) . '</label>';
		echo '<input type="number" name="alb_term_bars" id="alb_term_bars" value="1" min="1" max="3"></div>';
	}

	public function render_level_edit_fields( \WP_Term $term ): void {
		$order = (int) get_term_meta( $term->term_id, self::ORDER, true );
		$bars  = $this->sanitize_bars( get_term_meta( $term->term_id, self::BARS, true ) );
		wp_nonce_field( self::NONCE_ACTION, self::NONCE_NAME );

		echo '<tr class="form-field"><th scope="row"><label for="alb_term_order">' . esc_html__( 'ترتيب المستوى', 'alborsa-platform' ) . '</label></th><td>';
		printf( '<input type="number" name="alb_term_order" id="alb_term_order" value="%d" min="0" max="999">', (int) $order );
		echo '</td></tr>';

		echo '<tr class="form-field"><th scope="row"><label for="alb_term_bars">' . esc_html__( 'عدد أعمدة شارة المستوى (1–3)', 'alborsa-platform' ) . '</label></th><td>';
		printf( '<input type="number" name="alb_term_bars" id="alb_term_bars" value="%d" min="1" max="3">', (int) $bars );
		echo '</td></tr>';
	}

	public function save_track_fields( int $term_id ): void {
		if ( ! $this->can_save_term( EditorialModule::GUIDE_TRACK_TAXONOMY ) ) {
			return;
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- can_save_term() verifies the nonce.
		if ( isset( $_POST['alb_term_order'] ) ) {
			// phpcs:ignore WordPress.Security.NonceVerification.Missing,WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Sanitized immediately.
			update_term_meta( $term_id, self::ORDER, $this->sanitize_order( wp_unslash( $_POST['alb_term_order'] ) ) );
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- can_save_term() verifies the nonce.
		if ( isset( $_POST['alb_term_icon'] ) ) {
			// phpcs:ignore WordPress.Security.NonceVerification.Missing,WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Sanitized immediately.
			update_term_meta( $term_id, self::ICON, $this->sanitize_icon( wp_unslash( $_POST['alb_term_icon'] ) ) );
		}
	}

	public function save_level_fields( int $term_id ): void {
		if ( ! $this->can_save_term( EditorialModule::GUIDE_LEVEL_TAXONOMY ) ) {
			return;
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- can_save_term() verifies the nonce.
		if ( isset( $_POST['alb_term_order'] ) ) {
			// phpcs:ignore WordPress.Security.NonceVerification.Missing,WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Sanitized immediately.
			update_term_meta( $term_id, self::ORDER, $this->sanitize_order( wp_unslash( $_POST['alb_term_order'] ) ) );
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- can_save_term() verifies the nonce.
		if ( isset( $_POST['alb_term_bars'] ) ) {
			// phpcs:ignore WordPress.Security.NonceVerification.Missing,WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Sanitized immediately.
			update_term_meta( $term_id, self::BARS, $this->sanitize_bars( wp_unslash( $_POST['alb_term_bars'] ) ) );
		}
	}

	private function render_icon_options( string $selected ): void {
		$icons = array(
			'stocks'   => __( 'أسهم (رسم خطي)', 'alborsa-platform' ),
			'forex'    => __( 'فوركس (أسهم تبادل)', 'alborsa-platform' ),
			'analysis' => __( 'تحليل فني وأساسي (أعمدة)', 'alborsa-platform' ),
			'crypto'   => __( 'كريبتو (اتجاه صاعد)', 'alborsa-platform' ),
			'islamic'  => __( 'تمويل إسلامي (عملة)', 'alborsa-platform' ),
			'book'     => __( 'كتاب تعليمي', 'alborsa-platform' ),
		);

		foreach ( $icons as $key => $label ) {
			printf(
				'<option value="%1$s"%2$s>%3$s</option>',
				esc_attr( $key ),
				selected( $selected, $key, false ),
				esc_html( $label )
			);
		}
	}

	private function can_save_term( string $taxonomy ): bool {
		$tax_object = get_taxonomy( $taxonomy );
		$capability = ( $tax_object instanceof \WP_Taxonomy && isset( $tax_object->cap->edit_terms ) )
			? (string) $tax_object->cap->edit_terms
			: 'manage_categories';

		if ( ! current_user_can( $capability ) || ! isset( $_POST[ self::NONCE_NAME ] ) ) {
			return false;
		}

		$nonce = sanitize_text_field( wp_unslash( (string) $_POST[ self::NONCE_NAME ] ) );

		return (bool) wp_verify_nonce( $nonce, self::NONCE_ACTION );
	}
}
