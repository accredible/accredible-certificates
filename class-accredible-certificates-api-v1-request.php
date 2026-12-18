<?php
/**
 * Accredible Certificates API v1 HTTP request class
 *
 * @package Accredible_Certificates
 */

defined( 'ABSPATH' ) || die;

if ( ! class_exists( 'Accredible_Certificates_Api_V1_Request' ) ) {
	/**
	 * Sends requests to the Accredible public API through the WordPress HTTP API.
	 */
	class Accredible_Certificates_Api_V1_Request {
		/**
		 * Request timeout in seconds. A batch of 20 credential lookups can outlast WordPress' 5 second default.
		 */
		const TIMEOUT = 30;

		/**
		 * API base URL, without a trailing slash.
		 *
		 * @var string
		 */
		private $base_url;

		/**
		 * Headers sent with every request.
		 *
		 * @var array
		 */
		private $headers;

		/**
		 * Class constructor.
		 *
		 * @param string $base_url API base URL, without a trailing slash.
		 * @param string $api_key  Accredible API key.
		 */
		public function __construct( $base_url, $api_key ) {
			$this->base_url = $base_url;
			$this->headers  = array(
				'Authorization'          => 'Token ' . $api_key,
				'Content-Type'           => 'application/json',
				'Accredible-Integration' => 'Wordpress',
			);
		}

		/**
		 * Make a GET request.
		 *
		 * @param string $path API path, starting with a slash.
		 *
		 * @return mixed|WP_Error The decoded response body, or a WP_Error when the request fails.
		 */
		public function get( $path ) {
			$response = wp_remote_get( $this->base_url . $path, $this->args() );

			return $this->parse_response( $response );
		}

		/**
		 * Make a POST request with a JSON body.
		 *
		 * @param string $path API path, starting with a slash.
		 * @param array  $body Request body, sent as JSON.
		 *
		 * @return mixed|WP_Error The decoded response body, or a WP_Error when the request fails.
		 */
		public function post( $path, $body ) {
			$response = wp_remote_post(
				$this->base_url . $path,
				$this->args( array( 'body' => wp_json_encode( $body ) ) )
			);

			return $this->parse_response( $response );
		}

		/**
		 * Build the request arguments.
		 *
		 * @param array $custom_args Arguments specific to the request.
		 *
		 * @return array
		 */
		private function args( $custom_args = array() ) {
			return $custom_args + array(
				'headers' => $this->headers,
				'timeout' => self::TIMEOUT,
			);
		}

		/**
		 * Decode a response, or turn a failed one into a WP_Error.
		 *
		 * @param array|WP_Error $response Response from `wp_remote_get` or `wp_remote_post`.
		 *
		 * @return mixed|WP_Error The response body decoded into objects, or a WP_Error.
		 */
		private function parse_response( $response ) {
			if ( is_wp_error( $response ) ) {
				return $response;
			}

			$status_code = (int) wp_remote_retrieve_response_code( $response );
			$body        = json_decode( wp_remote_retrieve_body( $response ) );

			if ( 400 > $status_code ) {
				return $body;
			}

			$message = sprintf( 'Accredible API request failed with status %d.', $status_code );
			if ( isset( $body->errors ) && is_string( $body->errors ) ) {
				$message = $body->errors;
			}

			return new WP_Error(
				'accredible_certificates_api_error',
				$message,
				array(
					'status' => $status_code,
					'body'   => $body,
				)
			);
		}
	}
}
