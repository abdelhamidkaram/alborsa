<?php
/**
 * Public REST endpoints for Contact Us submission and safe public configuration.
 *
 * @package AlborsaPlatform
 */

declare(strict_types=1);

namespace Alborsa\Platform\Modules\Contact;

use WP_Error;
use WP_REST_Request;
use WP_REST_Response;

defined( 'ABSPATH' ) || exit;

final class ContactRestController {
	public const NAMESPACE = 'alborsa/v1';

	public function __construct(
		private ContactSubmissionService $submission_service,
		private ContactSettings $settings,
		private BusinessDayCalculator $calendar
	) {
	}

	public function register_routes(): void {
		register_rest_route(
			self::NAMESPACE,
			'/contact/config',
			array(
				'methods'             => 'GET',
				'callback'            => array( $this, 'get_config' ),
				'permission_callback' => '__return_true',
			)
		);

		register_rest_route(
			self::NAMESPACE,
			'/contact',
			array(
				'methods'             => 'POST',
				'callback'            => array( $this, 'submit' ),
				'permission_callback' => array( $this, 'can_submit' ),
				'args'                => array(
					'topic'           => array(
						'required'          => true,
						'sanitize_callback' => 'sanitize_key',
					),
					'name'            => array(
						'required'          => true,
						'sanitize_callback' => 'sanitize_text_field',
					),
					'email'           => array(
						'required'          => true,
						'sanitize_callback' => 'sanitize_email',
					),
					'message'         => array(
						'required'          => true,
						'sanitize_callback' => 'sanitize_textarea_field',
					),
					'turnstile_token' => array(
						'required'          => false,
						'sanitize_callback' => 'sanitize_text_field',
					),
					'human_check'     => array(
						'required' => false,
					),
					'website'         => array(
						'required'          => false,
						'sanitize_callback' => 'sanitize_text_field',
					),
					'language'        => array(
						'required'          => false,
						'sanitize_callback' => 'sanitize_key',
					),
					'source_url'      => array(
						'required'          => false,
						'sanitize_callback' => 'esc_url_raw',
					),
				),
			)
		);
	}

	/**
	 * Public contact form permission gate.
	 * Allows anonymous and authenticated visitors from the same origin while rejecting non-POST or malformed requests.
	 */
	public function can_submit( WP_REST_Request $request ): bool|WP_Error {
		$origin = $request->get_header( 'origin' );

		if ( is_string( $origin ) && '' !== trim( $origin ) ) {
			$site_host   = wp_parse_url( home_url(), PHP_URL_HOST );
			$origin_host = wp_parse_url( $origin, PHP_URL_HOST );

			if ( is_string( $site_host ) && is_string( $origin_host ) && strtolower( $site_host ) !== strtolower( $origin_host ) ) {
				return new WP_Error(
					'alborsa_contact_invalid_origin',
					__( 'طلب غير مصرح به.', 'alborsa-platform' ),
					array( 'status' => 403 )
				);
			}
		}

		return true;
	}

	public function get_config(): WP_REST_Response {
		$response = new WP_REST_Response(
			array(
				'channels' => $this->settings->public_config(),
				'schedule' => $this->calendar->schedule(),
				'topics'   => ContactMessageRepository::topic_labels(),
			),
			200
		);
		$response->header( 'Cache-Control', 'public, max-age=300' );

		return $response;
	}

	public function submit( WP_REST_Request $request ): WP_REST_Response|WP_Error {
		$payload = array(
			'topic'           => $request->get_param( 'topic' ),
			'name'            => $request->get_param( 'name' ),
			'email'           => $request->get_param( 'email' ),
			'message'         => $request->get_param( 'message' ),
			'turnstile_token' => $request->get_param( 'turnstile_token' ),
			'human_check'     => $request->get_param( 'human_check' ),
			'website'         => $request->get_param( 'website' ),
			'language'        => $request->get_param( 'language' ),
			'source_url'      => $request->get_param( 'source_url' ),
		);

		$result = $this->submission_service->submit( $payload, $this->client_ip() );

		if ( $result instanceof WP_Error ) {
			return $result;
		}

		$response = new WP_REST_Response(
			array(
				'ok'               => true,
				'reference_code'   => $result['reference_code'],
				'topic'            => $result['topic'],
				'reply_date_label' => $result['reply_date_label'],
				'message'          => $result['message'],
			),
			201
		);
		$response->header( 'Cache-Control', 'no-store, no-cache, must-revalidate' );

		return $response;
	}

	private function client_ip(): string {
		$raw = isset( $_SERVER['REMOTE_ADDR'] )
			? sanitize_text_field( wp_unslash( (string) $_SERVER['REMOTE_ADDR'] ) )
			: '';

		if ( '' === $raw ) {
			return '';
		}

		return false !== filter_var( $raw, FILTER_VALIDATE_IP ) ? $raw : '';
	}
}
