<?php
/**
 * Static page layout control in the WordPress editor.
 *
 * @package AlborsaPlatform
 */

declare(strict_types=1);

namespace Alborsa\Platform\Modules\Editorial;

defined( 'ABSPATH' ) || exit;

final class StaticPageAdminMetaBox {
	private const NONCE_ACTION = 'alborsa_platform_save_static_page';
	private const NONCE_NAME   = 'alborsa_platform_static_page_nonce';

	public function __construct( private StaticPageMeta $meta ) {
	}

	public function register(): void {
		add_action( 'add_meta_boxes_page', array( $this, 'add_meta_box' ) );
		add_action( 'save_post_page', array( $this, 'save' ), 10, 2 );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_style' ) );
	}

	public function enqueue_admin_style( string $hook_suffix ): void {
		if ( ! in_array( $hook_suffix, array( 'post.php', 'post-new.php' ), true ) ) {
			return;
		}

		$screen = get_current_screen();
		if ( ! $screen instanceof \WP_Screen || 'page' !== $screen->post_type ) {
			return;
		}

		wp_add_inline_style(
			'common',
			'.alborsa-static-page-control:not(:has(#' . StaticPageMeta::ENABLED . ':checked)) .alborsa-static-page-control__section { display: none; }'
		);
	}

	public function add_meta_box(): void {
		add_meta_box(
			'alborsa-static-page-layout',
			__( 'عرض الصفحات الثابتة', 'alborsa-platform' ),
			array( $this, 'render' ),
			'page',
			'side',
			'default'
		);
	}

	public function render( \WP_Post $post ): void {
		$is_enabled      = $this->meta->is_enabled( $post->ID );
		$current_section = $this->meta->section( $post->ID );

		wp_nonce_field( self::NONCE_ACTION, self::NONCE_NAME );
		?>
		<div class="alborsa-static-page-control">
			<p>
				<label for="<?php echo esc_attr( StaticPageMeta::ENABLED ); ?>">
					<input
						type="checkbox"
						id="<?php echo esc_attr( StaticPageMeta::ENABLED ); ?>"
						name="<?php echo esc_attr( StaticPageMeta::ENABLED ); ?>"
						value="1"
						<?php checked( $is_enabled ); ?>
					>
					<?php esc_html_e( 'اعرض هذه الصفحة ضمن الصفحات الثابتة', 'alborsa-platform' ); ?>
				</label>
			</p>
			<p class="alborsa-static-page-control__section">
				<label for="<?php echo esc_attr( StaticPageMeta::SECTION ); ?>">
					<strong><?php esc_html_e( 'القسم في قائمة الصفحات الثابتة', 'alborsa-platform' ); ?></strong>
				</label>
				<select
					class="widefat"
					id="<?php echo esc_attr( StaticPageMeta::SECTION ); ?>"
					name="<?php echo esc_attr( StaticPageMeta::SECTION ); ?>"
				>
					<?php foreach ( StaticPageMeta::sections() as $section_key => $section_label ) : ?>
						<option
							value="<?php echo esc_attr( $section_key ); ?>"
							<?php selected( $current_section, $section_key ); ?>
						>
							<?php echo esc_html( $section_label ); ?>
						</option>
					<?php endforeach; ?>
				</select>
			</p>
			<p class="description">
				<?php esc_html_e( 'يضيف قائمة الصفحات الثابتة مقسّمة حسب القسم وفهرسًا تلقائيًا من عناوين H2.', 'alborsa-platform' ); ?>
			</p>
		</div>
		<?php
	}

	public function save( int $post_id, \WP_Post $post ): void {
		if ( 'page' !== $post->post_type || wp_is_post_revision( $post_id ) || wp_is_post_autosave( $post_id ) ) {
			return;
		}

		$nonce = $this->submitted_nonce();
		if ( '' === $nonce || ! wp_verify_nonce( $nonce, self::NONCE_ACTION ) || ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}

		if ( $this->submitted_enabled() ) {
			update_post_meta( $post_id, StaticPageMeta::ENABLED, true );
			update_post_meta( $post_id, StaticPageMeta::SECTION, $this->submitted_section() );
			return;
		}

		delete_post_meta( $post_id, StaticPageMeta::ENABLED );
		delete_post_meta( $post_id, StaticPageMeta::SECTION );
	}

	private function submitted_nonce(): string {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Returned for verification by the save callback.
		if ( ! isset( $_POST[ self::NONCE_NAME ] ) || ! is_string( $_POST[ self::NONCE_NAME ] ) ) {
			return '';
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Returned for verification by the save callback.
		return sanitize_text_field( wp_unslash( $_POST[ self::NONCE_NAME ] ) );
	}

	private function submitted_enabled(): bool {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- The save callback verifies the nonce before calling this method.
		if ( ! isset( $_POST[ StaticPageMeta::ENABLED ] ) || ! is_string( $_POST[ StaticPageMeta::ENABLED ] ) ) {
			return false;
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- The save callback verifies the nonce before calling this method.
		$submitted_value = sanitize_text_field( wp_unslash( $_POST[ StaticPageMeta::ENABLED ] ) );

		return $this->meta->sanitize_boolean( $submitted_value );
	}

	private function submitted_section(): string {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- The save callback verifies the nonce before calling this method.
		if ( ! isset( $_POST[ StaticPageMeta::SECTION ] ) || ! is_string( $_POST[ StaticPageMeta::SECTION ] ) ) {
			return StaticPageMeta::DEFAULT_SECTION;
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- The save callback verifies the nonce before calling this method.
		$submitted_value = sanitize_text_field( wp_unslash( $_POST[ StaticPageMeta::SECTION ] ) );

		return $this->meta->sanitize_section( $submitted_value );
	}
}
