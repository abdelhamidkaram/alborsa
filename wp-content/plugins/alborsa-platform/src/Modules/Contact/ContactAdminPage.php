<?php
/**
 * WordPress admin Inbox, follow-up screen, dashboard widget, and Contact settings.
 *
 * @package AlborsaPlatform
 */

declare(strict_types=1);

namespace Alborsa\Platform\Modules\Contact;

use Alborsa\Platform\Foundation\AuditLog;
use Alborsa\Platform\Foundation\MigrationRunner;
use Alborsa\Platform\Foundation\RoleCapabilities;

defined( 'ABSPATH' ) || exit;

final class ContactAdminPage {
	public const MENU_SLUG     = 'alborsa-contact-inbox';
	public const SETTINGS_SLUG = 'alborsa-contact-settings';

	private const ACTION_UPDATE   = 'alborsa_contact_update';
	private const ACTION_BULK     = 'alborsa_contact_bulk';
	private const ACTION_DELETE   = 'alborsa_contact_delete';
	private const ACTION_SETTINGS = 'alborsa_contact_settings';
	private const STYLE_HANDLE    = 'alborsa-contact-admin';
	private const PER_PAGE        = 20;

	public function __construct(
		private ContactMessageRepository $repository,
		private ContactSettings $settings,
		private AuditLog $audit_log
	) {
	}

	public function register(): void {
		add_action( 'admin_menu', array( $this, 'register_menus' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_styles' ) );
		add_action( 'wp_dashboard_setup', array( $this, 'register_dashboard_widget' ) );
		add_action( 'admin_post_' . self::ACTION_UPDATE, array( $this, 'handle_update' ) );
		add_action( 'admin_post_' . self::ACTION_BULK, array( $this, 'handle_bulk' ) );
		add_action( 'admin_post_' . self::ACTION_DELETE, array( $this, 'handle_delete' ) );
		add_action( 'admin_post_' . self::ACTION_SETTINGS, array( $this, 'handle_settings' ) );
	}

	public function register_menus(): void {
		$counts     = $this->safe_summary_counts();
		$new_count  = $counts['new'];
		$menu_title = __( 'الوارد', 'alborsa-platform' );

		if ( $new_count > 0 ) {
			$menu_title .= sprintf(
				' <span class="awaiting-mod count-%1$d"><span class="pending-count">%2$s</span></span>',
				$new_count,
				number_format_i18n( $new_count )
			);
		}

		add_menu_page(
			__( 'وارد رسائل تواصل معنا', 'alborsa-platform' ),
			$menu_title,
			RoleCapabilities::EDIT_CONTENT,
			self::MENU_SLUG,
			array( $this, 'render_inbox_page' ),
			'dashicons-email-alt',
			26
		);

		add_submenu_page(
			self::MENU_SLUG,
			__( 'صندوق الوارد', 'alborsa-platform' ),
			__( 'صندوق الوارد', 'alborsa-platform' ),
			RoleCapabilities::EDIT_CONTENT,
			self::MENU_SLUG,
			array( $this, 'render_inbox_page' )
		);

		add_submenu_page(
			self::MENU_SLUG,
			__( 'إعدادات التواصل', 'alborsa-platform' ),
			__( 'إعدادات التواصل', 'alborsa-platform' ),
			RoleCapabilities::MANAGE_PLATFORM,
			self::SETTINGS_SLUG,
			array( $this, 'render_settings_page' )
		);
	}

	public function enqueue_admin_styles( string $hook_suffix ): void {
		$allowed_hooks = array(
			'toplevel_page_' . self::MENU_SLUG,
			'الوارد_page_' . self::SETTINGS_SLUG,
			'index.php',
		);

		$is_contact_screen = in_array( $hook_suffix, $allowed_hooks, true )
			|| str_contains( $hook_suffix, self::MENU_SLUG )
			|| str_contains( $hook_suffix, self::SETTINGS_SLUG );

		if ( ! $is_contact_screen ) {
			return;
		}

		wp_register_style( self::STYLE_HANDLE, false, array(), '1.0.0' );
		wp_enqueue_style( self::STYLE_HANDLE );
		wp_add_inline_style( self::STYLE_HANDLE, $this->admin_css() );
	}

	public function register_dashboard_widget(): void {
		if ( ! current_user_can( RoleCapabilities::EDIT_CONTENT ) ) {
			return;
		}

		wp_add_dashboard_widget(
			'alborsa_contact_inbox_widget',
			__( 'وارد رسائل «تواصل معنا»', 'alborsa-platform' ),
			array( $this, 'render_dashboard_widget' )
		);
	}

	public function render_dashboard_widget(): void {
		$counts = $this->safe_summary_counts();
		$list   = $this->repository->list_messages(
			array(
				'status'   => 'all_non_spam',
				'page'     => 1,
				'per_page' => 5,
			)
		);
		$topics = ContactMessageRepository::topic_labels();
		$states = ContactMessageRepository::status_labels();

		echo '<div class="alb-inbox-widget">';
		echo '<div class="alb-inbox-widget__stats">';
		printf(
			'<span><strong>%1$s</strong> %2$s</span>',
			esc_html( number_format_i18n( $counts['new'] ) ),
			esc_html__( 'جديدة', 'alborsa-platform' )
		);
		printf(
			'<span><strong>%1$s</strong> %2$s</span>',
			esc_html( number_format_i18n( $counts['in_progress'] ) ),
			esc_html__( 'قيد المتابعة', 'alborsa-platform' )
		);
		printf(
			'<span class="%3$s"><strong>%1$s</strong> %2$s</span>',
			esc_html( number_format_i18n( $counts['overdue'] ) ),
			esc_html__( 'متأخرة', 'alborsa-platform' ),
			$counts['overdue'] > 0 ? 'is-overdue' : ''
		);
		echo '</div>';

		if ( empty( $list['items'] ) ) {
			echo '<p class="description">' . esc_html__( 'لا توجد رسائل واردة بعد.', 'alborsa-platform' ) . '</p>';
		} else {
			echo '<ul class="alb-inbox-widget__list">';
			foreach ( $list['items'] as $item ) {
				$id          = (int) ( $item['id'] ?? 0 );
				$topic_key   = (string) ( $item['topic'] ?? '' );
				$status_key  = (string) ( $item['status'] ?? 'new' );
				$detail_link = admin_url( 'admin.php?page=' . self::MENU_SLUG . '&view=message&id=' . $id );

				echo '<li>';
				echo '<a href="' . esc_url( $detail_link ) . '">';
				echo '<strong>' . esc_html( (string) ( $item['sender_name'] ?? '' ) ) . '</strong>';
				echo ' <span class="alb-badge alb-badge--' . esc_attr( $status_key ) . '">' . esc_html( $states[ $status_key ] ?? $status_key ) . '</span>';
				echo '<span class="alb-inbox-widget__meta">' . esc_html( (string) ( $item['reference_code'] ?? '' ) ) . ' · ' . esc_html( $topics[ $topic_key ] ?? $topic_key ) . '</span>';
				echo '</a>';
				echo '</li>';
			}
			echo '</ul>';
		}

		echo '<p class="alb-inbox-widget__footer"><a class="button button-secondary" href="' . esc_url( admin_url( 'admin.php?page=' . self::MENU_SLUG ) ) . '">' . esc_html__( 'فتح صندوق الوارد الكامل', 'alborsa-platform' ) . '</a></p>';
		echo '</div>';
	}

	public function render_inbox_page(): void {
		if ( ! current_user_can( RoleCapabilities::EDIT_CONTENT ) ) {
			wp_die( esc_html__( 'ليس لديك صلاحية الوصول إلى صندوق الوارد.', 'alborsa-platform' ) );
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only view routing.
		$view = isset( $_GET['view'] ) ? sanitize_key( wp_unslash( (string) $_GET['view'] ) ) : 'list';
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only message ID lookup.
		$message_id = isset( $_GET['id'] ) ? absint( wp_unslash( (string) $_GET['id'] ) ) : 0;

		if ( 'message' === $view && $message_id > 0 ) {
			$this->render_message_detail( $message_id );
			return;
		}

		$this->render_message_list();
	}

	private function render_message_list(): void {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only admin filters.
		$status = isset( $_GET['status'] ) ? sanitize_key( wp_unslash( (string) $_GET['status'] ) ) : '';
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only admin filters.
		$topic = isset( $_GET['topic'] ) ? sanitize_key( wp_unslash( (string) $_GET['topic'] ) ) : '';
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only admin filters.
		$search = isset( $_GET['s'] ) ? sanitize_text_field( wp_unslash( (string) $_GET['s'] ) ) : '';
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only pagination.
		$paged = isset( $_GET['paged'] ) ? max( 1, absint( wp_unslash( (string) $_GET['paged'] ) ) ) : 1;

		$counts  = $this->safe_summary_counts();
		$results = $this->repository->list_messages(
			array(
				'status'   => '' === $status ? 'all_non_spam' : $status,
				'topic'    => $topic,
				'search'   => $search,
				'page'     => $paged,
				'per_page' => self::PER_PAGE,
			)
		);

		$topics      = ContactMessageRepository::topic_labels();
		$statuses    = ContactMessageRepository::status_labels();
		$base_url    = admin_url( 'admin.php?page=' . self::MENU_SLUG );
		$total_pages = max( 1, (int) ceil( $results['total'] / self::PER_PAGE ) );
		$now_utc     = current_time( 'mysql', true );

		echo '<div class="wrap alb-inbox-wrap">';
		echo '<h1 class="wp-heading-inline">' . esc_html__( 'الوارد — رسائل تواصل معنا', 'alborsa-platform' ) . '</h1>';

		if ( current_user_can( RoleCapabilities::MANAGE_PLATFORM ) ) {
			echo ' <a href="' . esc_url( admin_url( 'admin.php?page=' . self::SETTINGS_SLUG ) ) . '" class="page-title-action">' . esc_html__( 'إعدادات التواصل', 'alborsa-platform' ) . '</a>';
		}

		echo '<hr class="wp-header-end">';
		$this->render_admin_notice();

		// KPI Summary Strip.
		echo '<div class="alb-inbox-kpis">';
		$this->render_kpi_card( __( 'إجمالي الرسائل', 'alborsa-platform' ), $counts['all'], 'total' );
		$this->render_kpi_card( __( 'جديدة (بانتظار الرد)', 'alborsa-platform' ), $counts['new'], 'new' );
		$this->render_kpi_card( __( 'قيد المتابعة', 'alborsa-platform' ), $counts['in_progress'], 'progress' );
		$this->render_kpi_card( __( 'تم الرد', 'alborsa-platform' ), $counts['replied'], 'replied' );
		$this->render_kpi_card( __( 'متأخرة عن الموعد', 'alborsa-platform' ), $counts['overdue'], $counts['overdue'] > 0 ? 'overdue' : 'neutral' );
		echo '</div>';

		// Status Tabs.
		$tabs = array(
			''                                           => array(
				'label' => __( 'الكل', 'alborsa-platform' ),
				'count' => $counts['all'],
			),
			ContactMessageRepository::STATUS_NEW         => array(
				'label' => __( 'جديدة', 'alborsa-platform' ),
				'count' => $counts['new'],
			),
			ContactMessageRepository::STATUS_IN_PROGRESS => array(
				'label' => __( 'قيد المتابعة', 'alborsa-platform' ),
				'count' => $counts['in_progress'],
			),
			ContactMessageRepository::STATUS_REPLIED     => array(
				'label' => __( 'تم الرد', 'alborsa-platform' ),
				'count' => $counts['replied'],
			),
			ContactMessageRepository::STATUS_ARCHIVED    => array(
				'label' => __( 'مؤرشفة', 'alborsa-platform' ),
				'count' => $counts['archived'],
			),
			ContactMessageRepository::STATUS_SPAM        => array(
				'label' => __( 'مزعجة', 'alborsa-platform' ),
				'count' => $counts['spam'],
			),
		);

		echo '<ul class="subsubsub">';
		$tab_keys  = array_keys( $tabs );
		$last_tkey = end( $tab_keys );
		foreach ( $tabs as $tab_key => $tab_meta ) {
			$tab_url    = '' === $tab_key ? $base_url : add_query_arg( 'status', $tab_key, $base_url );
			$is_current = $status === $tab_key;
			echo '<li><a href="' . esc_url( $tab_url ) . '" class="' . ( $is_current ? 'current' : '' ) . '">';
			echo esc_html( $tab_meta['label'] ) . ' <span class="count">(' . esc_html( number_format_i18n( $tab_meta['count'] ) ) . ')</span>';
			echo '</a>' . ( $tab_key !== $last_tkey ? ' | ' : '' ) . '</li>';
		}
		echo '</ul>';

		// Filter & Search form.
		echo '<form method="get" class="alb-inbox-filters">';
		echo '<input type="hidden" name="page" value="' . esc_attr( self::MENU_SLUG ) . '">';
		if ( '' !== $status ) {
			echo '<input type="hidden" name="status" value="' . esc_attr( $status ) . '">';
		}
		echo '<select name="topic" aria-label="' . esc_attr__( 'تصفية حسب الموضوع', 'alborsa-platform' ) . '">';
		echo '<option value="">' . esc_html__( 'كل المواضيع', 'alborsa-platform' ) . '</option>';
		foreach ( $topics as $topic_key => $topic_label ) {
			echo '<option value="' . esc_attr( $topic_key ) . '"' . selected( $topic, $topic_key, false ) . '>' . esc_html( $topic_label ) . '</option>';
		}
		echo '</select>';
		echo '<input type="search" name="s" value="' . esc_attr( $search ) . '" placeholder="' . esc_attr__( 'ابحث بالاسم، البريد، رقم المرجع، أو نص الرسالة…', 'alborsa-platform' ) . '">';
		echo '<button type="submit" class="button">' . esc_html__( 'تصفية', 'alborsa-platform' ) . '</button>';
		if ( '' !== $topic || '' !== $search || '' !== $status ) {
			echo ' <a href="' . esc_url( $base_url ) . '" class="button button-link">' . esc_html__( 'إعادة ضبط', 'alborsa-platform' ) . '</a>';
		}
		echo '</form>';

		// Bulk Actions + Table.
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
		echo '<input type="hidden" name="action" value="' . esc_attr( self::ACTION_BULK ) . '">';
		wp_nonce_field( self::ACTION_BULK );

		echo '<div class="tablenav top">';
		echo '<div class="alignleft actions bulkactions">';
		echo '<select name="bulk_action" aria-label="' . esc_attr__( 'إجراء جماعي', 'alborsa-platform' ) . '">';
		echo '<option value="">' . esc_html__( 'إجراءات جماعية', 'alborsa-platform' ) . '</option>';
		echo '<option value="' . esc_attr( ContactMessageRepository::STATUS_IN_PROGRESS ) . '">' . esc_html__( 'تعيين كـ قيد المتابعة', 'alborsa-platform' ) . '</option>';
		echo '<option value="' . esc_attr( ContactMessageRepository::STATUS_REPLIED ) . '">' . esc_html__( 'تعيين كـ تم الرد', 'alborsa-platform' ) . '</option>';
		echo '<option value="' . esc_attr( ContactMessageRepository::STATUS_ARCHIVED ) . '">' . esc_html__( 'أرشفة', 'alborsa-platform' ) . '</option>';
		echo '<option value="' . esc_attr( ContactMessageRepository::STATUS_SPAM ) . '">' . esc_html__( 'نقل إلى المزعجة', 'alborsa-platform' ) . '</option>';
		echo '</select>';
		echo ' <button type="submit" class="button action">' . esc_html__( 'تطبيق', 'alborsa-platform' ) . '</button>';
		echo '</div>';
		echo '<div class="tablenav-pages"><span class="displaying-num">' . esc_html(
			sprintf(
				/* translators: %s: total messages count. */
				__( '%s رسالة', 'alborsa-platform' ),
				number_format_i18n( $results['total'] )
			)
		) . '</span></div>';
		echo '<br class="clear">';
		echo '</div>';

		echo '<table class="wp-list-table widefat fixed striped alb-inbox-table">';
		echo '<thead><tr>';
		echo '<td class="manage-column column-cb check-column"><input type="checkbox" aria-label="' . esc_attr__( 'تحديد الكل', 'alborsa-platform' ) . '" onclick="document.querySelectorAll(\'.alb-msg-cb\').forEach(function(cb){cb.checked=this.checked;}.bind(this));"></td>';
		echo '<th scope="col" class="alb-col-ref">' . esc_html__( 'المرجع والموضوع', 'alborsa-platform' ) . '</th>';
		echo '<th scope="col">' . esc_html__( 'المرسل', 'alborsa-platform' ) . '</th>';
		echo '<th scope="col" class="alb-col-excerpt">' . esc_html__( 'مقتطف الرسالة', 'alborsa-platform' ) . '</th>';
		echo '<th scope="col" class="alb-col-status">' . esc_html__( 'الحالة', 'alborsa-platform' ) . '</th>';
		echo '<th scope="col" class="alb-col-due">' . esc_html__( 'موعد الرد', 'alborsa-platform' ) . '</th>';
		echo '<th scope="col" class="alb-col-date">' . esc_html__( 'تاريخ الاستلام', 'alborsa-platform' ) . '</th>';
		echo '<th scope="col" class="alb-col-actions">' . esc_html__( 'المتابعة', 'alborsa-platform' ) . '</th>';
		echo '</tr></thead><tbody>';

		if ( empty( $results['items'] ) ) {
			echo '<tr><td colspan="8" class="alb-inbox-empty">' . esc_html__( 'لا توجد رسائل مطابقة حالياً.', 'alborsa-platform' ) . '</td></tr>';
		} else {
			foreach ( $results['items'] as $row ) {
				$id          = (int) ( $row['id'] ?? 0 );
				$ref         = (string) ( $row['reference_code'] ?? '' );
				$topic_key   = (string) ( $row['topic'] ?? '' );
				$status_key  = (string) ( $row['status'] ?? 'new' );
				$sender_name = (string) ( $row['sender_name'] ?? '' );
				$sender_mail = (string) ( $row['sender_email'] ?? '' );
				$excerpt     = wp_html_excerpt( (string) ( $row['message'] ?? '' ), 95, '…' );
				$reply_due   = (string) ( $row['reply_due_at'] ?? '' );
				$created_at  = (string) ( $row['created_at'] ?? '' );
				$is_open     = in_array( $status_key, array( ContactMessageRepository::STATUS_NEW, ContactMessageRepository::STATUS_IN_PROGRESS ), true );
				$is_overdue  = $is_open && '' !== $reply_due && $reply_due < $now_utc;
				$detail_url  = admin_url( 'admin.php?page=' . self::MENU_SLUG . '&view=message&id=' . $id );

				echo '<tr class="' . ( ContactMessageRepository::STATUS_NEW === $status_key ? 'alb-row-unread' : '' ) . '">';
				echo '<th scope="row" class="check-column"><input type="checkbox" class="alb-msg-cb" name="message_ids[]" value="' . esc_attr( (string) $id ) . '"></th>';
				echo '<td><a class="row-title" href="' . esc_url( $detail_url ) . '">' . esc_html( $ref ) . '</a><br><span class="alb-topic-pill">' . esc_html( $topics[ $topic_key ] ?? $topic_key ) . '</span></td>';
				echo '<td><strong>' . esc_html( $sender_name ) . '</strong><br><a href="mailto:' . esc_attr( $sender_mail ) . '" dir="ltr">' . esc_html( $sender_mail ) . '</a></td>';
				echo '<td>' . esc_html( $excerpt ) . '</td>';
				echo '<td><span class="alb-badge alb-badge--' . esc_attr( $status_key ) . '">' . esc_html( $statuses[ $status_key ] ?? $status_key ) . '</span></td>';
				echo '<td>';
				if ( ContactMessageRepository::STATUS_REPLIED === $status_key ) {
					echo '<span class="alb-sla alb-sla--done">' . esc_html__( 'تم الرد', 'alborsa-platform' ) . '</span>';
				} elseif ( $is_overdue ) {
					echo '<span class="alb-sla alb-sla--overdue">' . esc_html__( 'متأخرة', 'alborsa-platform' ) . '</span><br><small dir="ltr">' . esc_html( $this->format_local_date( $reply_due ) ) . '</small>';
				} else {
					echo '<span class="alb-sla">' . esc_html( $this->format_local_date( $reply_due ) ) . '</span>';
				}
				echo '</td>';
				echo '<td dir="ltr">' . esc_html( $this->format_local_date( $created_at ) ) . '</td>';
				echo '<td><a class="button button-small button-primary" href="' . esc_url( $detail_url ) . '">' . esc_html__( 'عرض ومتابعة', 'alborsa-platform' ) . '</a></td>';
				echo '</tr>';
			}
		}

		echo '</tbody></table>';
		echo '</form>';

		if ( $total_pages > 1 ) {
			echo '<div class="tablenav bottom"><div class="tablenav-pages">';
			for ( $p = 1; $p <= $total_pages; ++$p ) {
				$page_url = add_query_arg(
					array(
						'page'   => self::MENU_SLUG,
						'status' => $status,
						'topic'  => $topic,
						's'      => $search,
						'paged'  => $p,
					),
					admin_url( 'admin.php' )
				);
				$class    = $p === $paged ? 'button button-primary' : 'button';
				echo ' <a class="' . esc_attr( $class ) . '" href="' . esc_url( $page_url ) . '">' . esc_html( number_format_i18n( $p ) ) . '</a>';
			}
			echo '</div></div>';
		}

		echo '</div>';
	}

	private function render_message_detail( int $message_id ): void {
		$item = $this->repository->find( $message_id );
		if ( null === $item ) {
			echo '<div class="wrap"><h1>' . esc_html__( 'الرسالة غير موجودة', 'alborsa-platform' ) . '</h1>';
			echo '<p><a class="button" href="' . esc_url( admin_url( 'admin.php?page=' . self::MENU_SLUG ) ) . '">' . esc_html__( 'العودة إلى صندوق الوارد', 'alborsa-platform' ) . '</a></p></div>';
			return;
		}

		$topics      = ContactMessageRepository::topic_labels();
		$statuses    = ContactMessageRepository::status_labels();
		$ref         = (string) ( $item['reference_code'] ?? '' );
		$topic_key   = (string) ( $item['topic'] ?? '' );
		$status_key  = (string) ( $item['status'] ?? 'new' );
		$sender_name = (string) ( $item['sender_name'] ?? '' );
		$sender_mail = (string) ( $item['sender_email'] ?? '' );
		$body        = (string) ( $item['message'] ?? '' );
		$notes       = (string) ( $item['admin_notes'] ?? '' );
		$assigned_to = (int) ( $item['assigned_to'] ?? 0 );
		$created_at  = (string) ( $item['created_at'] ?? '' );
		$reply_due   = (string) ( $item['reply_due_at'] ?? '' );
		$replied_at  = (string) ( $item['replied_at'] ?? '' );
		$source_url  = (string) ( $item['source_url'] ?? '' );
		$language    = (string) ( $item['language'] ?? 'ar' );

		$mailto_subject = rawurlencode(
			sprintf(
				/* translators: 1: reference code, 2: topic label. */
				__( 'رد على رسالتك في البورصة (%1$s) — %2$s', 'alborsa-platform' ),
				$ref,
				$topics[ $topic_key ] ?? $topic_key
			)
		);
		$mailto_href = 'mailto:' . rawurlencode( $sender_mail ) . '?subject=' . $mailto_subject;

		$team_users = get_users(
			array(
				'role__in' => array( 'administrator', 'editor' ),
				'fields'   => array( 'ID', 'display_name' ),
				'number'   => 100,
			)
		);

		echo '<div class="wrap alb-inbox-wrap">';
		echo '<p><a href="' . esc_url( admin_url( 'admin.php?page=' . self::MENU_SLUG ) ) . '">&rarr; ' . esc_html__( 'العودة إلى صندوق الوارد', 'alborsa-platform' ) . '</a></p>';
		echo '<h1>' . esc_html(
			sprintf(
				/* translators: %s: message reference code. */
				__( 'متابعة الرسالة %s', 'alborsa-platform' ),
				$ref
			)
		) . '</h1>';

		$this->render_admin_notice();

		echo '<div class="alb-detail-grid">';

		// Main Message Card.
		echo '<div class="alb-detail-card">';
		echo '<div class="alb-detail-card__head">';
		echo '<span class="alb-topic-pill">' . esc_html( $topics[ $topic_key ] ?? $topic_key ) . '</span> ';
		echo '<span class="alb-badge alb-badge--' . esc_attr( $status_key ) . '">' . esc_html( $statuses[ $status_key ] ?? $status_key ) . '</span>';
		echo '</div>';

		echo '<dl class="alb-detail-meta">';
		echo '<dt>' . esc_html__( 'الاسم', 'alborsa-platform' ) . '</dt><dd><strong>' . esc_html( $sender_name ) . '</strong></dd>';
		echo '<dt>' . esc_html__( 'البريد الإلكتروني', 'alborsa-platform' ) . '</dt><dd><a href="' . esc_url( $mailto_href ) . '" dir="ltr">' . esc_html( $sender_mail ) . '</a></dd>';
		echo '<dt>' . esc_html__( 'تاريخ الاستلام', 'alborsa-platform' ) . '</dt><dd dir="ltr">' . esc_html( $this->format_local_date( $created_at ) ) . '</dd>';
		echo '<dt>' . esc_html__( 'موعد الرد المستهدف', 'alborsa-platform' ) . '</dt><dd dir="ltr">' . esc_html( $this->format_local_date( $reply_due ) ) . '</dd>';
		if ( '' !== $replied_at ) {
			echo '<dt>' . esc_html__( 'تاريخ الرد المسجل', 'alborsa-platform' ) . '</dt><dd dir="ltr">' . esc_html( $this->format_local_date( $replied_at ) ) . '</dd>';
		}
		echo '<dt>' . esc_html__( 'اللغة', 'alborsa-platform' ) . '</dt><dd>' . esc_html( strtoupper( $language ) ) . '</dd>';
		if ( '' !== $source_url ) {
			echo '<dt>' . esc_html__( 'صفحة الإرسال', 'alborsa-platform' ) . '</dt><dd><a href="' . esc_url( $source_url ) . '" target="_blank" rel="noopener noreferrer" dir="ltr">' . esc_html( $source_url ) . '</a></dd>';
		}
		echo '</dl>';

		echo '<h2>' . esc_html__( 'نص الرسالة', 'alborsa-platform' ) . '</h2>';
		echo '<div class="alb-detail-body">' . nl2br( esc_html( $body ) ) . '</div>';

		echo '<div class="alb-detail-quick-actions">';
		echo '<a class="button button-primary" href="' . esc_url( $mailto_href ) . '">' . esc_html__( 'الرد عبر البريد الإلكتروني', 'alborsa-platform' ) . '</a>';
		echo '</div>';
		echo '</div>';

		// Triage & Follow-up Sidebar.
		echo '<div class="alb-detail-card">';
		echo '<h2>' . esc_html__( 'المتابعة وحالة التذكرة', 'alborsa-platform' ) . '</h2>';
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
		echo '<input type="hidden" name="action" value="' . esc_attr( self::ACTION_UPDATE ) . '">';
		echo '<input type="hidden" name="message_id" value="' . esc_attr( (string) $message_id ) . '">';
		wp_nonce_field( self::ACTION_UPDATE . '_' . $message_id );

		echo '<p><label for="alb-contact-status"><strong>' . esc_html__( 'حالة المتابعة', 'alborsa-platform' ) . '</strong></label><br>';
		echo '<select id="alb-contact-status" name="status" class="widefat">';
		foreach ( $statuses as $key => $label ) {
			echo '<option value="' . esc_attr( $key ) . '"' . selected( $status_key, $key, false ) . '>' . esc_html( $label ) . '</option>';
		}
		echo '</select></p>';

		echo '<p><label for="alb-contact-assigned"><strong>' . esc_html__( 'المسؤول عن المتابعة', 'alborsa-platform' ) . '</strong></label><br>';
		echo '<select id="alb-contact-assigned" name="assigned_to" class="widefat">';
		echo '<option value="0">' . esc_html__( '— غير مسند —', 'alborsa-platform' ) . '</option>';
		foreach ( $team_users as $team_user ) {
			if ( ! is_object( $team_user ) ) {
				continue;
			}
			$uid = (int) ( $team_user->ID ?? 0 );
			echo '<option value="' . esc_attr( (string) $uid ) . '"' . selected( $assigned_to, $uid, false ) . '>' . esc_html( (string) ( $team_user->display_name ?? '' ) ) . '</option>';
		}
		echo '</select></p>';

		echo '<p><label for="alb-contact-notes"><strong>' . esc_html__( 'ملاحظات الفريق الداخلية', 'alborsa-platform' ) . '</strong></label><br>';
		echo '<textarea id="alb-contact-notes" name="admin_notes" rows="6" class="widefat" placeholder="' . esc_attr__( 'سجل هنا ملخص الرد أو الخطوات التالية… (لا تظهر للمرسل)', 'alborsa-platform' ) . '">' . esc_textarea( $notes ) . '</textarea></p>';

		echo '<p><button type="submit" class="button button-primary button-large">' . esc_html__( 'حفظ تحديث المتابعة', 'alborsa-platform' ) . '</button></p>';
		echo '</form>';

		if ( current_user_can( RoleCapabilities::MANAGE_PLATFORM ) ) {
			echo '<hr>';
			echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" onsubmit="return confirm(\'' . esc_js( __( 'هل أنت متأكد من حذف هذه الرسالة نهائياً؟', 'alborsa-platform' ) ) . '\');">';
			echo '<input type="hidden" name="action" value="' . esc_attr( self::ACTION_DELETE ) . '">';
			echo '<input type="hidden" name="message_id" value="' . esc_attr( (string) $message_id ) . '">';
			wp_nonce_field( self::ACTION_DELETE . '_' . $message_id );
			echo '<button type="submit" class="button button-link-delete">' . esc_html__( 'حذف الرسالة نهائياً', 'alborsa-platform' ) . '</button>';
			echo '</form>';
		}

		echo '</div>';
		echo '</div>';
		echo '</div>';
	}

	public function render_settings_page(): void {
		if ( ! current_user_can( RoleCapabilities::MANAGE_PLATFORM ) ) {
			wp_die( esc_html__( 'ليس لديك صلاحية تعديل إعدادات التواصل.', 'alborsa-platform' ) );
		}

		$config            = $this->settings->all();
		$using_constants   = $this->settings->turnstile_keys_from_constants();
		$has_stored_secret = '' !== $config['turnstile_secret_key'];

		echo '<div class="wrap alb-inbox-wrap">';
		echo '<h1>' . esc_html__( 'إعدادات صفحة تواصل معنا والوارد', 'alborsa-platform' ) . '</h1>';
		$this->render_admin_notice();

		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" class="alb-detail-card alb-settings-card">';
		echo '<input type="hidden" name="action" value="' . esc_attr( self::ACTION_SETTINGS ) . '">';
		wp_nonce_field( self::ACTION_SETTINGS );

		echo '<h2>' . esc_html__( 'قنوات التواصل الظاهرة للزائر (طرق أخرى)', 'alborsa-platform' ) . '</h2>';
		echo '<table class="form-table" role="presentation">';

		echo '<tr><th scope="row"><label for="alb_contact_email">' . esc_html__( 'بريد التواصل العام', 'alborsa-platform' ) . '</label></th>';
		echo '<td><input id="alb_contact_email" name="contact_email" type="email" dir="ltr" class="regular-text" value="' . esc_attr( $config['contact_email'] ) . '"></td></tr>';

		echo '<tr><th scope="row"><label for="alb_x_url">' . esc_html__( 'رابط حساب إكس (X)', 'alborsa-platform' ) . '</label></th>';
		echo '<td><input id="alb_x_url" name="x_url" type="url" dir="ltr" class="regular-text" value="' . esc_attr( $config['x_url'] ) . '"></td></tr>';

		echo '<tr><th scope="row"><label for="alb_linkedin_url">' . esc_html__( 'رابط حساب لينكدإن', 'alborsa-platform' ) . '</label></th>';
		echo '<td><input id="alb_linkedin_url" name="linkedin_url" type="url" dir="ltr" class="regular-text" value="' . esc_attr( $config['linkedin_url'] ) . '"></td></tr>';

		echo '<tr><th scope="row"><label for="alb_corrections_url">' . esc_html__( 'رابط صفحة «كيف نصحح الأخطاء؟»', 'alborsa-platform' ) . '</label></th>';
		echo '<td><input id="alb_corrections_url" name="corrections_url" type="url" dir="ltr" class="regular-text" value="' . esc_attr( $config['corrections_url'] ) . '" placeholder="' . esc_attr( home_url( '/editorial-policy/' ) ) . '">';
		echo '<p class="description">' . esc_html__( 'اتركه فارغاً لاستخدام رابط صفحة السياسة التحريرية تلقائياً.', 'alborsa-platform' ) . '</p></td></tr>';

		echo '</table>';

		echo '<h2>' . esc_html__( 'إشعارات البريد الإلكتروني للفريق', 'alborsa-platform' ) . '</h2>';
		echo '<table class="form-table" role="presentation">';

		echo '<tr><th scope="row">' . esc_html__( 'إشعار فوري عند رسالة جديدة', 'alborsa-platform' ) . '</th>';
		echo '<td><label><input type="checkbox" name="notify_on_submission" value="1"' . checked( $config['notify_on_submission'], true, false ) . '> ' . esc_html__( 'إرسال إشعار بريد إلكتروني عند استلام كل رسالة جديدة', 'alborsa-platform' ) . '</label></td></tr>';

		echo '<tr><th scope="row"><label for="alb_notification_email">' . esc_html__( 'بريد استلام الإشعارات', 'alborsa-platform' ) . '</label></th>';
		echo '<td><input id="alb_notification_email" name="notification_email" type="email" dir="ltr" class="regular-text" value="' . esc_attr( $config['notification_email'] ) . '" placeholder="' . esc_attr( (string) get_option( 'admin_email', '' ) ) . '">';
		echo '<p class="description">' . esc_html__( 'اتركه فارغاً لاستخدام بريد مدير الموقع الافتراضي.', 'alborsa-platform' ) . '</p></td></tr>';

		echo '</table>';

		echo '<h2>' . esc_html__( 'حماية Cloudflare Turnstile', 'alborsa-platform' ) . '</h2>';
		if ( $using_constants ) {
			echo '<p class="description"><strong>' . esc_html__( 'مفاتيح Turnstile مضبوطة حالياً من خلال ثوابت wp-config.php (ALBORSA_TURNSTILE_SITE_KEY و ALBORSA_TURNSTILE_SECRET_KEY).', 'alborsa-platform' ) . '</strong></p>';
		} else {
			echo '<p class="description">' . esc_html__( 'أضف مفتاحي Site Key و Secret Key لتفعيل ويدجت Cloudflare Turnstile الحي. يفضل وضع Secret Key في wp-config.php في بيئة الإنتاج.', 'alborsa-platform' ) . '</p>';
		}

		echo '<table class="form-table" role="presentation">';
		echo '<tr><th scope="row"><label for="alb_turnstile_site_key">' . esc_html__( 'Site Key', 'alborsa-platform' ) . '</label></th>';
		echo '<td><input id="alb_turnstile_site_key" name="turnstile_site_key" type="text" dir="ltr" class="regular-text" value="' . esc_attr( $using_constants ? '' : $config['turnstile_site_key'] ) . '"' . ( $using_constants ? ' disabled' : '' ) . '></td></tr>';

		echo '<tr><th scope="row"><label for="alb_turnstile_secret_key">' . esc_html__( 'Secret Key', 'alborsa-platform' ) . '</label></th>';
		echo '<td><input id="alb_turnstile_secret_key" name="turnstile_secret_key" type="password" dir="ltr" class="regular-text" autocomplete="new-password" placeholder="' . esc_attr( $has_stored_secret ? '••••••••••••••••' : '' ) . '"' . ( $using_constants ? ' disabled' : '' ) . '>';
		if ( $has_stored_secret && ! $using_constants ) {
			echo '<br><label><input type="checkbox" name="clear_turnstile_secret" value="1"> ' . esc_html__( 'مسح المفتاح السري المحفوظ', 'alborsa-platform' ) . '</label>';
		}
		echo '</td></tr>';
		echo '</table>';

		submit_button( __( 'حفظ الإعدادات', 'alborsa-platform' ) );
		echo '</form>';
		echo '</div>';
	}

	public function handle_update(): void {
		if ( ! current_user_can( RoleCapabilities::EDIT_CONTENT ) ) {
			wp_die( esc_html__( 'غير مصرح لك بتحديث رسائل الوارد.', 'alborsa-platform' ) );
		}

		$message_id = isset( $_POST['message_id'] ) ? absint( wp_unslash( (string) $_POST['message_id'] ) ) : 0;
		check_admin_referer( self::ACTION_UPDATE . '_' . $message_id );

		$status      = isset( $_POST['status'] ) ? sanitize_key( wp_unslash( (string) $_POST['status'] ) ) : '';
		$assigned_to = isset( $_POST['assigned_to'] ) ? absint( wp_unslash( (string) $_POST['assigned_to'] ) ) : 0;
		$admin_notes = isset( $_POST['admin_notes'] ) ? sanitize_textarea_field( wp_unslash( (string) $_POST['admin_notes'] ) ) : '';

		$result = $this->repository->update_triage( $message_id, $status, $admin_notes, $assigned_to );
		$notice = is_wp_error( $result ) ? 'error' : 'updated';

		if ( ! is_wp_error( $result ) ) {
			$this->audit_log->record( 'contact_message_updated', 'alb_contact_message', $message_id );
		}

		wp_safe_redirect(
			admin_url( 'admin.php?page=' . self::MENU_SLUG . '&view=message&id=' . $message_id . '&alb_notice=' . $notice )
		);
		exit;
	}

	public function handle_bulk(): void {
		if ( ! current_user_can( RoleCapabilities::EDIT_CONTENT ) ) {
			wp_die( esc_html__( 'غير مصرح لك بتحديث رسائل الوارد.', 'alborsa-platform' ) );
		}

		check_admin_referer( self::ACTION_BULK );

		$bulk_action = isset( $_POST['bulk_action'] ) ? sanitize_key( wp_unslash( (string) $_POST['bulk_action'] ) ) : '';
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Sanitized element-by-element with absint below.
		$raw_ids = isset( $_POST['message_ids'] ) && is_array( $_POST['message_ids'] ) ? wp_unslash( $_POST['message_ids'] ) : array();
		$ids     = array();

		foreach ( $raw_ids as $raw_id ) {
			$parsed = absint( $raw_id );
			if ( $parsed > 0 ) {
				$ids[] = $parsed;
			}
		}

		$notice = 'bulk_none';
		if ( '' !== $bulk_action && ! empty( $ids ) ) {
			$updated = $this->repository->bulk_update_status( $ids, $bulk_action );
			$notice  = is_wp_error( $updated ) ? 'error' : 'bulk_updated';
			if ( ! is_wp_error( $updated ) && $updated > 0 ) {
				$this->audit_log->record( 'contact_messages_bulk_updated', 'alb_contact_message', $ids[0] );
			}
		}

		wp_safe_redirect( admin_url( 'admin.php?page=' . self::MENU_SLUG . '&alb_notice=' . $notice ) );
		exit;
	}

	public function handle_delete(): void {
		if ( ! current_user_can( RoleCapabilities::MANAGE_PLATFORM ) ) {
			wp_die( esc_html__( 'غير مصرح لك بحذف رسائل الوارد.', 'alborsa-platform' ) );
		}

		$message_id = isset( $_POST['message_id'] ) ? absint( wp_unslash( (string) $_POST['message_id'] ) ) : 0;
		check_admin_referer( self::ACTION_DELETE . '_' . $message_id );

		$result = $this->repository->delete( $message_id );
		$notice = is_wp_error( $result ) ? 'error' : 'deleted';

		if ( ! is_wp_error( $result ) && true === $result ) {
			$this->audit_log->record( 'contact_message_deleted', 'alb_contact_message', $message_id );
		}

		wp_safe_redirect( admin_url( 'admin.php?page=' . self::MENU_SLUG . '&alb_notice=' . $notice ) );
		exit;
	}

	public function handle_settings(): void {
		if ( ! current_user_can( RoleCapabilities::MANAGE_PLATFORM ) ) {
			wp_die( esc_html__( 'غير مصرح لك بتعديل إعدادات التواصل.', 'alborsa-platform' ) );
		}

		check_admin_referer( self::ACTION_SETTINGS );

		$input = array(
			'contact_email'          => isset( $_POST['contact_email'] ) ? sanitize_email( wp_unslash( (string) $_POST['contact_email'] ) ) : '',
			'notification_email'     => isset( $_POST['notification_email'] ) ? sanitize_email( wp_unslash( (string) $_POST['notification_email'] ) ) : '',
			'notify_on_submission'   => ! empty( $_POST['notify_on_submission'] ),
			'x_url'                  => isset( $_POST['x_url'] ) ? esc_url_raw( wp_unslash( (string) $_POST['x_url'] ) ) : '',
			'linkedin_url'           => isset( $_POST['linkedin_url'] ) ? esc_url_raw( wp_unslash( (string) $_POST['linkedin_url'] ) ) : '',
			'corrections_url'        => isset( $_POST['corrections_url'] ) ? esc_url_raw( wp_unslash( (string) $_POST['corrections_url'] ) ) : '',
			'turnstile_site_key'     => isset( $_POST['turnstile_site_key'] ) ? sanitize_text_field( wp_unslash( (string) $_POST['turnstile_site_key'] ) ) : '',
			'turnstile_secret_key'   => isset( $_POST['turnstile_secret_key'] ) ? sanitize_text_field( wp_unslash( (string) $_POST['turnstile_secret_key'] ) ) : '',
			'clear_turnstile_secret' => ! empty( $_POST['clear_turnstile_secret'] ),
		);

		$saved = $this->settings->save( $input );
		if ( $saved ) {
			$this->audit_log->record( 'contact_settings_updated', 'alborsa_settings', 1 );
		}

		wp_safe_redirect( admin_url( 'admin.php?page=' . self::SETTINGS_SLUG . '&alb_notice=' . ( $saved ? 'settings_saved' : 'error' ) ) );
		exit;
	}

	private function render_admin_notice(): void {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Display-only status feedback flag.
		$code = isset( $_GET['alb_notice'] ) ? sanitize_key( wp_unslash( (string) $_GET['alb_notice'] ) ) : '';

		$messages = array(
			'updated'        => array( 'success', __( 'تم حفظ حالة المتابعة والملاحظات بنجاح.', 'alborsa-platform' ) ),
			'bulk_updated'   => array( 'success', __( 'تم تحديث الرسائل المحددة بنجاح.', 'alborsa-platform' ) ),
			'deleted'        => array( 'success', __( 'تم حذف الرسالة نهائياً.', 'alborsa-platform' ) ),
			'settings_saved' => array( 'success', __( 'تم حفظ إعدادات التواصل بنجاح.', 'alborsa-platform' ) ),
			'error'          => array( 'error', __( 'تعذر تنفيذ العملية. يرجى المحاولة مرة أخرى.', 'alborsa-platform' ) ),
		);

		if ( ! isset( $messages[ $code ] ) ) {
			return;
		}

		echo '<div class="notice notice-' . esc_attr( $messages[ $code ][0] ) . ' is-dismissible"><p>' . esc_html( $messages[ $code ][1] ) . '</p></div>';
	}

	private function render_kpi_card( string $label, int $count, string $modifier ): void {
		echo '<div class="alb-inbox-kpi alb-inbox-kpi--' . esc_attr( $modifier ) . '">';
		echo '<span class="alb-inbox-kpi__label">' . esc_html( $label ) . '</span>';
		echo '<strong class="alb-inbox-kpi__value">' . esc_html( number_format_i18n( $count ) ) . '</strong>';
		echo '</div>';
	}

	/**
	 * @return array{all: int, new: int, in_progress: int, replied: int, archived: int, spam: int, overdue: int}
	 */
	private function safe_summary_counts(): array {
		if ( (int) get_option( MigrationRunner::VERSION_OPTION, 0 ) < 6 ) {
			return array(
				'all'         => 0,
				'new'         => 0,
				'in_progress' => 0,
				'replied'     => 0,
				'archived'    => 0,
				'spam'        => 0,
				'overdue'     => 0,
			);
		}

		return $this->repository->summary_counts();
	}

	private function format_local_date( string $utc_mysql ): string {
		if ( '' === $utc_mysql ) {
			return '—';
		}

		$timestamp = strtotime( $utc_mysql . ' UTC' );
		if ( false === $timestamp ) {
			return $utc_mysql;
		}

		$formatted = wp_date( 'Y-m-d H:i', $timestamp );

		return is_string( $formatted ) ? $formatted : $utc_mysql;
	}

	private function admin_css(): string {
		return '
		.alb-inbox-kpis{display:grid;grid-template-columns:repeat(auto-fit,minmax(160px,1fr));gap:12px;margin:16px 0;}
		.alb-inbox-kpi{background:#fff;border:1px solid #dcdcde;border-radius:6px;padding:14px 16px;display:flex;flex-direction:column;gap:4px;}
		.alb-inbox-kpi__label{color:#646970;font-size:12px;}
		.alb-inbox-kpi__value{font-size:24px;line-height:1.2;color:#1d2327;}
		.alb-inbox-kpi--new{border-inline-start:4px solid #1f45c9;}
		.alb-inbox-kpi--progress{border-inline-start:4px solid #d97706;}
		.alb-inbox-kpi--replied{border-inline-start:4px solid #12784f;}
		.alb-inbox-kpi--overdue{border-inline-start:4px solid #c2352b;}
		.alb-inbox-kpi--overdue .alb-inbox-kpi__value{color:#c2352b;}
		.alb-inbox-filters{display:flex;flex-wrap:wrap;gap:8px;align-items:center;margin:12px 0;clear:both;}
		.alb-inbox-filters input[type="search"]{min-width:260px;}
		.alb-inbox-table .alb-row-unread td,.alb-inbox-table .alb-row-unread th{background-color:#f5f8ff;}
		.alb-inbox-empty{text-align:center;padding:28px !important;color:#646970;}
		.alb-topic-pill{display:inline-block;padding:2px 8px;border-radius:999px;background:#f0f0f1;color:#1d2327;font-size:12px;font-weight:600;margin-top:4px;}
		.alb-badge{display:inline-block;padding:3px 9px;border-radius:4px;font-size:12px;font-weight:600;}
		.alb-badge--new{background:#e7eeff;color:#1f45c9;}
		.alb-badge--in_progress{background:#fef3c7;color:#92400e;}
		.alb-badge--replied{background:#dcfce7;color:#166534;}
		.alb-badge--archived{background:#f0f0f1;color:#50575e;}
		.alb-badge--spam{background:#fee2e2;color:#991b1b;}
		.alb-sla--done{color:#12784f;font-weight:600;}
		.alb-sla--overdue{color:#c2352b;font-weight:700;}
		.alb-detail-grid{display:grid;grid-template-columns:minmax(0,2fr) minmax(280px,1fr);gap:20px;margin-top:16px;}
		@media(max-width:960px){.alb-detail-grid{grid-template-columns:1fr;}}
		.alb-detail-card{background:#fff;border:1px solid #dcdcde;border-radius:8px;padding:20px 24px;}
		.alb-settings-card{max-width:820px;margin-top:16px;}
		.alb-detail-card__head{margin-bottom:14px;}
		.alb-detail-meta{display:grid;grid-template-columns:150px 1fr;gap:8px 16px;margin:0 0 20px;padding:14px;background:#f9f9f9;border-radius:6px;}
		.alb-detail-meta dt{font-weight:600;color:#50575e;}
		.alb-detail-meta dd{margin:0;}
		.alb-detail-body{padding:16px;background:#fdfcfa;border:1px solid #e3ddd1;border-radius:6px;line-height:1.8;font-size:14px;white-space:pre-wrap;word-break:break-word;}
		.alb-detail-quick-actions{margin-top:18px;display:flex;gap:10px;}
		.alb-inbox-widget__stats{display:flex;gap:16px;padding-bottom:10px;border-bottom:1px solid #eee;margin-bottom:10px;}
		.alb-inbox-widget__stats .is-overdue strong{color:#c2352b;}
		.alb-inbox-widget__list{margin:0;padding:0;list-style:none;}
		.alb-inbox-widget__list li{padding:8px 0;border-bottom:1px solid #f0f0f1;}
		.alb-inbox-widget__list li:last-child{border-bottom:0;}
		.alb-inbox-widget__list a{text-decoration:none;display:block;}
		.alb-inbox-widget__meta{display:block;color:#646970;font-size:12px;margin-top:2px;}
		.alb-inbox-widget__footer{margin:12px 0 0;}
		';
	}
}
