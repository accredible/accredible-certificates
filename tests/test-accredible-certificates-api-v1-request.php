<?php
/**
 * Test cases for Accredible_Certificates_Api_V1_Request class
 *
 * @package Accredible_Certificates
 */

/**
 * Test class for Accredible_Certificates_Api_V1_Request.
 */
class Test_Accredible_Certificates_Api_V1_Request extends WP_UnitTestCase {
	/**
	 * Request under test.
	 *
	 * @var Accredible_Certificates_Api_V1_Request
	 */
	private $request;

	/**
	 * HTTP requests captured by the `pre_http_request` stub, each with `url` and `args`.
	 *
	 * @var array
	 */
	private $sent_requests;

	/**
	 * Set up test environment.
	 */
	public function setUp(): void {
		parent::setUp();

		$this->sent_requests = array();
		$this->request       = new Accredible_Certificates_Api_V1_Request( 'https://api.example.com/v1', 'test-api-key' );
	}

	/**
	 * Test that GET sends the auth, JSON and integration headers with a timeout.
	 */
	public function test_get_sends_headers_and_timeout() {
		// GIVEN.
		$this->stub_http_response( 200, '{}' );

		// WHEN.
		$this->request->get( '/issuer/all_groups' );

		// THEN.
		$this->assertCount( 1, $this->sent_requests );
		$this->assertSame( 'https://api.example.com/v1/issuer/all_groups', $this->sent_requests[0]['url'] );
		$this->assertSame( 'GET', $this->sent_requests[0]['args']['method'] );
		$this->assertSame(
			array(
				'Authorization'          => 'Token test-api-key',
				'Content-Type'           => 'application/json',
				'Accredible-Integration' => 'Wordpress',
			),
			$this->sent_requests[0]['args']['headers']
		);
		$this->assertSame( 30, $this->sent_requests[0]['args']['timeout'] );
	}

	/**
	 * Test that a successful response body is decoded into objects.
	 */
	public function test_get_returns_body_decoded_as_objects() {
		// GIVEN.
		$this->stub_http_response( 200, file_get_contents( ACCREDIBLE_CERTIFICATES_FIXTURES_PATH . 'all-groups-response.json' ) );

		// WHEN.
		$response = $this->request->get( '/issuer/all_groups' );

		// THEN.
		$this->assertInstanceOf( stdClass::class, $response );
		$this->assertSame( 'Group 1', $response->groups[0]->name );
	}

	/**
	 * Test that POST sends the body as JSON.
	 */
	public function test_post_sends_json_body() {
		// GIVEN.
		$this->stub_http_response( 200, '{}' );

		// WHEN.
		$this->request->post( '/credentials', array( 'credential' => array( 'group_id' => 1 ) ) );

		// THEN.
		$this->assertSame( 'https://api.example.com/v1/credentials', $this->sent_requests[0]['url'] );
		$this->assertSame( 'POST', $this->sent_requests[0]['args']['method'] );
		$this->assertSame( '{"credential":{"group_id":1}}', $this->sent_requests[0]['args']['body'] );
	}

	/**
	 * Test that a transport failure comes back as the WP_Error WordPress raised.
	 */
	public function test_returns_wp_error_when_request_fails() {
		// GIVEN.
		add_filter(
			'pre_http_request',
			function () {
				return new WP_Error( 'http_request_failed', 'cURL error 28: Operation timed out' );
			}
		);

		// WHEN.
		$response = $this->request->get( '/issuer/all_groups' );

		// THEN.
		$this->assertWPError( $response );
		$this->assertSame( 'http_request_failed', $response->get_error_code() );
	}

	/**
	 * Test that an error status returns a WP_Error carrying the API's error message and the status.
	 */
	public function test_returns_wp_error_with_api_message_when_status_is_an_error() {
		// GIVEN.
		$this->stub_http_response( 401, '{"errors":"Invalid API key"}' );

		// WHEN.
		$response = $this->request->get( '/issuer/all_groups' );

		// THEN.
		$this->assertWPError( $response );
		$this->assertSame( 'accredible_certificates_api_error', $response->get_error_code() );
		$this->assertSame( 'Invalid API key', $response->get_error_message() );
		$this->assertSame( 401, $response->get_error_data()['status'] );
	}

	/**
	 * Test that an error status without a readable message still returns a WP_Error naming the status.
	 */
	public function test_returns_wp_error_with_status_when_error_body_has_no_message() {
		// GIVEN.
		$this->stub_http_response( 500, 'Internal Server Error' );

		// WHEN.
		$response = $this->request->post( '/credentials', array() );

		// THEN.
		$this->assertWPError( $response );
		$this->assertSame( 'Accredible API request failed with status 500.', $response->get_error_message() );
	}

	/**
	 * Stub every HTTP request with one response, recording the URL and arguments sent.
	 *
	 * @param int    $status_code HTTP status code to return.
	 * @param string $body        Raw response body to return.
	 */
	private function stub_http_response( $status_code, $body ) {
		add_filter(
			'pre_http_request',
			function ( $preempt, $args, $url ) use ( $status_code, $body ) {
				$this->sent_requests[] = array(
					'url'  => $url,
					'args' => $args,
				);

				return array(
					'headers'  => array(),
					'response' => array( 'code' => $status_code ),
					'body'     => $body,
				);
			},
			10,
			3
		);
	}
}
