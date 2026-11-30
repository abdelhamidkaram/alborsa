<?php
/**
 * Contact channel and Turnstile configuration store.
 *
 * @package AlborsaPlatform
 */

declare(strict_types=1);

namespace Alborsa\Platform\Modules\Contact;

defined( 'ABSPATH' ) || exit;

final class ContactSettings {
	public const OPTION = 'alborsa_platform_contact_settings';

	public const DEFAULT_CONTACT_EMAIL = 'contact@alborsa.net';

	/**
	 * @return array{
	 *     contact_email: string,
	 *     notification_email: string,
	 *     notify_on_submission: bool,
	 *     x_url: string,
	 *     linkedin_url: string,
	 *     corrections_url: string,
	 *     turnstile_site_key: string,
	 *     turnstile_secret_key: string
	 * }
	 */
	public function all(): array {
		$stored = get_option( self::OPTION, array() );
		$stored = is_array( $stored ) ? $stored : array();

		$site_key_constant   = defined( 'ALBORSA_TURNSTILE_SITE_KEY' ) && is_string( ALBORSA_TURNSTILE_SITE_KEY )
			? trim( ALBORSA_TURNSTILE_SITE_KEY )
			: '';
		$secret_key_constant = defined( 'ALBORSA_TURNSTILE_SECRET_KEY' ) && is_string( ALBORSA_TURNSTILE_SECRET_KEY )
			? trim( ALBORSA_TURNSTILE_SECRET_KEY )
			: '';

		$contact_email = is_string( $stored['contact_email'] ?? null ) ? sanitize_email( $stored['contact_email'] ) : '';
		if ( '' === $contact_email ) {
			$contact_email = self::DEFAULT_CONTACT_EMAIL;
		}

		$notification_email = is_string( $stored['notification_email'] ?? null )
			? sanitize_email( $stored['notification_email'] )
			: '';

		$x_url = is_string( $stored['x_url'] ?? null ) ? esc_url_raw( $stored['x_url'] ) : '';
		if ( '' === $x_url ) {
			$x_url = 'https://x.com/alborsanet';
		}

		$linkedin_url = is_string( $stored['linkedin_url'] ?? null ) ? esc_url_raw( $stored['linkedin_url'] ) : '';
		if ( '' === $linkedin_url ) {
			$linkedin_url = 'https://www.linkedin.com/company/alborsanet';
		}

		$corrections_url = is_string( $stored['corrections_url'] ?? null ) ? esc_url_raw( $stored['corrections_url'] ) : '';

		$stored_site_key   = is_string( $stored['turnstile_site_key'] ?? null )
			? sanitize_text_field( $stored['turnstile_site_key'] )
			: '';
		$stored_secret_key = is_string( $stored['turnstile_secret_key'] ?? null )
			? sanitize_text_field( $stored['turnstile_secret_key'] )
			: '';

		return array(
			'contact_email'        => $contact_email,
			'notification_email'   => $notification_email,
			'notify_on_submission' => isset( $stored['notify_on_submission'] ) ? (bool) $stored['notify_on_submission'] : true,
			'x_url'                => $x_url,
			'linkedin_url'         => $linkedin_url,
			'corrections_url'      => $corrections_url,
			'turnstile_site_key'   => '' !== $site_key_constant ? $site_key_constant : $stored_site_key,
			'turnstile_secret_key' => '' !== $secret_key_constant ? $secret_key_constant : $stored_secret_key,
		);
	}

	/**
	 * Public-safe configuration for the frontend Contact page.
	 * Never returns the Turnstile secret key or internal notification email.
	 *
	 * @return array{
	 *     contact_email: string,
	 *     x_url: string,
	 *     linkedin_url: string,
	 *     corrections_url: string,
	 *     turnstile_enabled: bool,
	 *     turnstile_site_key: string
	 * }
	 */
	public function public_config(): array {
		$settings          = $this->all();
		$turnstile_enabled = '' !== $settings['turnstile_site_key'] && '' !== $settings['turnstile_secret_key'];

		return array(
			'contact_email'      => $settings['contact_email'],
			'x_url'              => $settings['x_url'],
			'linkedin_url'       => $settings['linkedin_url'],
			'corrections_url'    => $settings['corrections_url'],
			'turnstile_enabled'  => $turnstile_enabled,
			'turnstile_site_key' => $turnstile_enabled ? $settings['turnstile_site_key'] : '',
		);
	}

	public function is_turnstile_configured(): bool {
		$settings = $this->all();

		return '' !== $settings['turnstile_site_key'] && '' !== $settings['turnstile_secret_key'];
	}

	public function turnstile_keys_from_constants(): bool {
		return defined( 'ALBORSA_TURNSTILE_SITE_KEY' )
			&& is_string( ALBORSA_TURNSTILE_SITE_KEY )
			&& '' !== trim( ALBORSA_TURNSTILE_SITE_KEY )
			&& defined( 'ALBORSA_TURNSTILE_SECRET_KEY' )
			&& is_string( ALBORSA_TURNSTILE_SECRET_KEY )
			&& '' !== trim( ALBORSA_TURNSTILE_SECRET_KEY );
	}

	public function notification_recipient(): string {
		$settings = $this->all();

		if ( '' !== $settings['notification_email'] ) {
			return $settings['notification_email'];
		}

		$admin_email = get_option( 'admin_email', '' );

		return is_string( $admin_email ) ? sanitize_email( $admin_email ) : '';
	}

	/**
	 * Persist sanitized settings without autoloading.
	 *
	 * @param array<string, mixed> $input Raw sanitized admin form values.
	 */
	public function save( array $input ): bool {
		$current = get_option( self::OPTION, array() );
		$current = is_array( $current ) ? $current : array();

		$contact_email = sanitize_email( is_string( $input['contact_email'] ?? null ) ? $input['contact_email'] : '' );
		if ( '' === $contact_email ) {
			$contact_email = self::DEFAULT_CONTACT_EMAIL;
		}

		$notification_email = sanitize_email( is_string( $input['notification_email'] ?? null ) ? $input['notification_email'] : '' );
		$x_url              = esc_url_raw( is_string( $input['x_url'] ?? null ) ? trim( $input['x_url'] ) : '' );
		$linkedin_url       = esc_url_raw( is_string( $input['linkedin_url'] ?? null ) ? trim( $input['linkedin_url'] ) : '' );
		$corrections_url    = esc_url_raw( is_string( $input['corrections_url'] ?? null ) ? trim( $input['corrections_url'] ) : '' );

		$site_key   = sanitize_text_field( is_string( $input['turnstile_site_key'] ?? null ) ? trim( $input['turnstile_site_key'] ) : '' );
		$new_secret = sanitize_text_field( is_string( $input['turnstile_secret_key'] ?? null ) ? trim( $input['turnstile_secret_key'] ) : '' );
		$clear_key  = ! empty( $input['clear_turnstile_secret'] );

		$existing_secret = is_string( $current['turnstile_secret_key'] ?? null ) ? $current['turnstile_secret_key'] : '';
		$secret_key      = $clear_key ? '' : ( '' !== $new_secret ? $new_secret : $existing_secret );

		$payload = array(
			'contact_email'        => $contact_email,
			'notification_email'   => $notification_email,
			'notify_on_submission' => ! empty( $input['notify_on_submission'] ),
			'x_url'                => $x_url,
			'linkedin_url'         => $linkedin_url,
			'corrections_url'      => $corrections_url,
			'turnstile_site_key'   => $site_key,
			'turnstile_secret_key' => $secret_key,
		);

		return update_option( self::OPTION, $payload, false ) || $payload === $current;
	}
}
