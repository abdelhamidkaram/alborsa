<?php
/**
 * Admin meta box linking editorial content (news, analyses, guides) to financial assets.
 *
 * @package AlborsaPlatform
 */

declare(strict_types=1);

namespace Alborsa\Platform\Modules\Editorial;

use Alborsa\Platform\Foundation\AuditLog;
use Alborsa\Platform\Modules\Assets\AssetMeta;
use Alborsa\Platform\Modules\Assets\AssetsModule;
use Alborsa\Platform\Shared\Relationships\ContentAssetRelationshipService;
use Alborsa\Platform\Shared\Relationships\RelationshipRepository;

defined( 'ABSPATH' ) || exit;

final class ContentAssetsAdminMetaBox {
	private const NONCE_ACTION = 'alborsa_platform_save_content_assets';
	private const NONCE_NAME   = 'alborsa_platform_content_assets_nonce';
	private const IDS_FIELD    = 'alborsa_related_asset_ids';
	private const TYPE_FIELD   = 'alborsa_related_asset_type';
	private const PRESENT_FLAG = 'alborsa_related_assets_present';

	public function register(): void {
		add_action( 'add_meta_boxes', array( $this, 'add_meta_boxes' ) );

		foreach ( ContentAssetRelationshipService::CONTENT_TYPES as $post_type ) {
			add_action( 'save_post_' . $post_type, array( $this, 'save' ), 10, 2 );
		}
	}

	public function add_meta_boxes(): void {
		foreach ( ContentAssetRelationshipService::CONTENT_TYPES as $post_type ) {
			add_meta_box(
				'alborsa-content-related-assets',
				__( 'الأصول والأسواق المرتبطة', 'alborsa-platform' ),
				array( $this, 'render' ),
				$post_type,
				'side',
				'default'
			);
		}
	}

	public function render( \WP_Post $post ): void {
		wp_nonce_field( self::NONCE_ACTION, self::NONCE_NAME );
		echo '<input type="hidden" name="' . esc_attr( self::PRESENT_FLAG ) . '" value="1">';

		$service = $this->relationship_service();
		$linked  = array();
		$rel_key = ContentAssetRelationshipService::MENTIONS;

		if ( null !== $service && $post->ID > 0 ) {
			$rows = $service->for_content( $post );
			if ( is_array( $rows ) ) {
				foreach ( $rows as $row ) {
					$asset_id = (int) ( $row['to_object_id'] ?? 0 );
					if ( $asset_id > 0 ) {
						$linked[ $asset_id ] = true;
						$stored_type         = sanitize_key( (string) ( $row['relation_type'] ?? '' ) );
						if ( ContentAssetRelationshipService::ANALYZES === $stored_type ) {
							$rel_key = ContentAssetRelationshipService::ANALYZES;
						}
					}
				}
			}
		}

		$assets = get_posts(
			array(
				'post_type'              => AssetsModule::POST_TYPE,
				'post_status'            => 'publish',
				'posts_per_page'         => 100,
				'orderby'                => 'menu_order title',
				'order'                  => 'ASC',
				'no_found_rows'          => true,
				'update_post_term_cache' => false,
			)
		);

		echo '<p class="description" style="margin-top:0;">' . esc_html__( 'اختر الأصول المرتبطة بهذا المحتوى ليظهر تلقائياً في قسم «أخبار ذات صلة» بصفحة الأسواق وصفحة الأصل.', 'alborsa-platform' ) . '</p>';

		echo '<p><label for="alb_rel_type"><strong>' . esc_html__( 'نوع العلاقة', 'alborsa-platform' ) . '</strong></label>';
		echo '<select class="widefat" id="alb_rel_type" name="' . esc_attr( self::TYPE_FIELD ) . '">';
		echo '<option value="' . esc_attr( ContentAssetRelationshipService::MENTIONS ) . '"' . selected( $rel_key, ContentAssetRelationshipService::MENTIONS, false ) . '>' . esc_html__( 'يذكر الأصل (خبر / متابعة)', 'alborsa-platform' ) . '</option>';
		echo '<option value="' . esc_attr( ContentAssetRelationshipService::ANALYZES ) . '"' . selected( $rel_key, ContentAssetRelationshipService::ANALYZES, false ) . '>' . esc_html__( 'يحلّل الأصل (تحليل / دراسة)', 'alborsa-platform' ) . '</option>';
		echo '</select></p>';

		if ( array() === $assets ) {
			echo '<p class="description">' . esc_html__( 'لا توجد أصول منشورة بعد. أضف أصولاً من قائمة «الأصول» ثم ارجع لربطها هنا.', 'alborsa-platform' ) . '</p>';
			return;
		}

		echo '<div style="max-height:220px;overflow-y:auto;border:1px solid #dcdcde;border-radius:4px;padding:8px;background:#fff;">';
		foreach ( $assets as $asset ) {
			if ( ! $asset instanceof \WP_Post ) {
				continue;
			}
			$symbol  = (string) get_post_meta( $asset->ID, AssetMeta::CANONICAL_SYMBOL, true );
			$label   = '' !== $symbol ? sprintf( '%s (%s)', $asset->post_title, $symbol ) : $asset->post_title;
			$checked = isset( $linked[ $asset->ID ] );
			printf(
				'<label style="display:flex;align-items:center;gap:6px;margin:0 0 6px;"><input type="checkbox" name="%1$s[]" value="%2$d"%3$s><span>%4$s</span></label>',
				esc_attr( self::IDS_FIELD ),
				(int) $asset->ID,
				checked( $checked, true, false ),
				esc_html( $label )
			);
		}
		echo '</div>';
	}

	public function save( int $post_id, \WP_Post $post ): void {
		if ( ! $this->can_save( $post_id, $post ) ) {
			return;
		}

		$service = $this->relationship_service();
		if ( null === $service ) {
			return;
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- can_save() verifies the nonce.
		$raw_type      = isset( $_POST[ self::TYPE_FIELD ] ) && is_string( $_POST[ self::TYPE_FIELD ] ) ? sanitize_key( wp_unslash( $_POST[ self::TYPE_FIELD ] ) ) : ContentAssetRelationshipService::MENTIONS;
		$relation_type = ContentAssetRelationshipService::ANALYZES === $raw_type
			? ContentAssetRelationshipService::ANALYZES
			: ContentAssetRelationshipService::MENTIONS;

		// phpcs:ignore WordPress.Security.NonceVerification.Missing,WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- can_save() verifies the nonce; IDs are cast to positive ints below.
		$raw_ids     = isset( $_POST[ self::IDS_FIELD ] ) && is_array( $_POST[ self::IDS_FIELD ] ) ? wp_unslash( $_POST[ self::IDS_FIELD ] ) : array();
		$desired_ids = array();
		foreach ( $raw_ids as $raw_id ) {
			$id = absint( $raw_id );
			if ( $id > 0 ) {
				$desired_ids[ $id ] = $id;
			}
		}

		$existing_rows = $service->for_content( $post );
		$existing_map  = array();
		if ( is_array( $existing_rows ) ) {
			foreach ( $existing_rows as $row ) {
				$to_id   = (int) ( $row['to_object_id'] ?? 0 );
				$to_type = sanitize_key( (string) ( $row['relation_type'] ?? '' ) );
				if ( $to_id > 0 && '' !== $to_type ) {
					$existing_map[ $to_id . ':' . $to_type ] = array(
						'asset_id'      => $to_id,
						'relation_type' => $to_type,
					);
				}
			}
		}

		// Remove unselected or relation-type-changed links.
		foreach ( $existing_map as $entry ) {
			$asset_id = $entry['asset_id'];
			$old_type = $entry['relation_type'];
			if ( ! isset( $desired_ids[ $asset_id ] ) || $old_type !== $relation_type ) {
				$asset_post = get_post( $asset_id );
				if ( $asset_post instanceof \WP_Post ) {
					$service->unlink( $post, $asset_post, $old_type );
				}
			}
		}

		// Add newly selected links.
		$sort_order = 0;
		foreach ( $desired_ids as $asset_id ) {
			++$sort_order;
			if ( isset( $existing_map[ $asset_id . ':' . $relation_type ] ) ) {
				continue;
			}
			$asset_post = get_post( $asset_id );
			if ( $asset_post instanceof \WP_Post && AssetsModule::POST_TYPE === $asset_post->post_type ) {
				$service->link( $post, $asset_post, $relation_type, $sort_order );
			}
		}

		( new AuditLog() )->record( 'content_assets_linked', $post->post_type, $post_id );
	}

	private function relationship_service(): ?ContentAssetRelationshipService {
		global $wpdb;

		if ( ! $wpdb instanceof \wpdb ) {
			return null;
		}

		return new ContentAssetRelationshipService( new RelationshipRepository( $wpdb ) );
	}

	private function can_save( int $post_id, \WP_Post $post ): bool {
		if ( ! in_array( $post->post_type, ContentAssetRelationshipService::CONTENT_TYPES, true )
			|| ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE )
			|| ! current_user_can( 'edit_post', $post_id )
			|| ! isset( $_POST[ self::NONCE_NAME ], $_POST[ self::PRESENT_FLAG ] )
		) {
			return false;
		}

		$nonce = sanitize_text_field( wp_unslash( (string) $_POST[ self::NONCE_NAME ] ) );

		return (bool) wp_verify_nonce( $nonce, self::NONCE_ACTION );
	}
}
