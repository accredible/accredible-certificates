<?php
/**
 * Accredible Certificates API v1 client class
 *
 * @package Accredible_Certificates
 */

defined( 'ABSPATH' ) || die;

if ( ! class_exists( 'Accredible_Certificates_Api_V1_Client' ) ) {
	/**
	 * One method per Accredible public API endpoint the plugin uses.
	 */
	class Accredible_Certificates_Api_V1_Client {
		/**
		 * Default API base URL.
		 */
		const BASE_URL = 'https://api.accredible.com/v1';

		/**
		 * Environment variable that overrides the base URL, e.g. to point a local site at staging.
		 */
		const ENDPOINT_ENV_VAR = 'ACCREDIBLE_CERTIFICATES_API_ENDPOINT';

		/**
		 * HTTP request helper.
		 *
		 * @var Accredible_Certificates_Api_V1_Request
		 */
		private $request;

		/**
		 * Class constructor. Reads the API key from the `api_key` option.
		 */
		public function __construct() {
			$this->request = new Accredible_Certificates_Api_V1_Request(
				$this->base_url(),
				get_option( 'api_key' )
			);
		}

		/**
		 * Get every credential issued to an email address.
		 *
		 * @param string $email Recipient email.
		 *
		 * @return stdClass|WP_Error Response with a `credentials` array, or a WP_Error.
		 */
		public function get_credentials( $email ) {
			return $this->request->get(
				add_query_arg( 'email', rawurlencode( strtolower( $email ) ), '/all_credentials' )
			);
		}

		/**
		 * Issue a credential.
		 *
		 * @param string     $recipient_name  Recipient name.
		 * @param string     $recipient_email Recipient email.
		 * @param int|string $group_id        Accredible group ID.
		 *
		 * @return stdClass|WP_Error Response with the created `credential`, or a WP_Error.
		 */
		public function create_credential( $recipient_name, $recipient_email, $group_id ) {
			return $this->request->post(
				'/credentials',
				array(
					'credential' => array(
						'group_id'  => $group_id,
						'recipient' => array(
							'name'  => $recipient_name,
							'email' => $recipient_email,
						),
					),
				)
			);
		}

		/**
		 * Get a page of the issuer's groups.
		 *
		 * @param int $page_size Groups per page.
		 * @param int $page      Page number, starting at 1.
		 *
		 * @return stdClass|WP_Error Response with a `groups` array, or a WP_Error.
		 */
		public function get_groups( $page_size = 1000, $page = 1 ) {
			return $this->request->get(
				add_query_arg(
					array(
						'page_size' => absint( $page_size ),
						'page'      => absint( $page ),
					),
					'/issuer/all_groups'
				)
			);
		}

		/**
		 * Send several API requests in one call. They run in order.
		 *
		 * @param array $ops Requests, each with `method`, `url` (e.g. `v1/all_credentials`) and `params`.
		 *
		 * @return stdClass|WP_Error Response with a `results` array, one entry per op, or a WP_Error.
		 */
		public function send_batch_requests( $ops ) {
			return $this->request->post(
				'/batch',
				array(
					'ops'        => $ops,
					'sequential' => true,
				)
			);
		}

		/**
		 * Resolve the API base URL.
		 *
		 * @return string
		 */
		private function base_url() {
			$endpoint = getenv( self::ENDPOINT_ENV_VAR );
			if ( $endpoint ) {
				return untrailingslashit( $endpoint );
			}

			return self::BASE_URL;
		}
	}
}
