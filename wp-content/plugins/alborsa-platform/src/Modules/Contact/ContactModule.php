<?php
/**
 * Contact Us intake, admin inbox, privacy, and configuration module.
 *
 * @package AlborsaPlatform
 */

declare(strict_types=1);

namespace Alborsa\Platform\Modules\Contact;

use Alborsa\Platform\Foundation\AuditLog;
use Alborsa\Platform\Foundation\Module;

defined( 'ABSPATH' ) || exit;

final class ContactModule implements Module {
	public function register(): void {
		add_action( 'init', array( $this, 'initialize' ) );
		add_action( 'rest_api_init', array( $this, 'register_rest_routes' ) );
	}

	public function initialize(): void {
		$repository = $this->create_repository();
		if ( null === $repository ) {
			return;
		}

		$settings = new ContactSettings();

		( new ContactPrivacy( $repository ) )->register();

		if ( is_admin() ) {
			( new ContactAdminPage( $repository, $settings, new AuditLog() ) )->register();
		}
	}

	public function register_rest_routes(): void {
		$repository = $this->create_repository();
		if ( null === $repository ) {
			return;
		}

		$settings = new ContactSettings();
		$calendar = new BusinessDayCalculator();
		$service  = new ContactSubmissionService(
			$repository,
			$settings,
			new TurnstileVerifier( $settings ),
			$calendar
		);

		( new ContactRestController( $service, $settings, $calendar ) )->register_routes();
	}

	/**
	 * Public helper for theme templates to fetch safe Contact channels, topics, and schedule.
	 *
	 * @return array{
	 *     channels: array{
	 *         contact_email: string,
	 *         x_url: string,
	 *         linkedin_url: string,
	 *         corrections_url: string,
	 *         turnstile_enabled: bool,
	 *         turnstile_site_key: string
	 *     },
	 *     schedule: array{
	 *         today: array{label: string, day: string, weekday: string, date: string},
	 *         next: array{label: string, day: string, weekday: string, date: string},
	 *         reply: array{label: string, day: string, weekday: string, date: string},
	 *         reply_due_at_utc: string
	 *     },
	 *     topics: array<string, string>
	 * }
	 */
	public static function page_context(): array {
		$settings = new ContactSettings();
		$calendar = new BusinessDayCalculator();

		return array(
			'channels' => $settings->public_config(),
			'schedule' => $calendar->schedule(),
			'topics'   => ContactMessageRepository::topic_labels(),
		);
	}

	private function create_repository(): ?ContactMessageRepository {
		global $wpdb;

		if ( ! $wpdb instanceof \wpdb ) {
			return null;
		}

		return new ContactMessageRepository( $wpdb );
	}
}
