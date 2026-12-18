<?php
/**
 * Test cases for the Accredible API wrappers on Accredible_Certificates
 *
 * @package Accredible_Certificates
 */

/**
 * Test class for the API wrapper methods of Accredible_Certificates.
 */
class Test_Accredible_Certificates_Api extends WP_UnitTestCase {
	/**
	 * Instance under test.
	 *
	 * @var Accredible_Certificates
	 */
	private $accredible_certificates;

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

		update_option( 'api_key', 'test-api-key' );
		$this->sent_requests           = array();
		$this->accredible_certificates = new Accredible_Certificates();
	}

	/**
	 * Test that get_groups returns the groups array from the API response.
	 */
	public function test_get_groups_returns_groups() {
		// GIVEN.
		$this->stub_http_response( 200, $this->get_fixture( 'all-groups-response' ) );

		// WHEN.
		$groups = $this->accredible_certificates->get_groups();

		// THEN.
		$this->assertCount( 2, $groups );
		$this->assertSame( 'Group 1', $groups[0]->name );
	}

	/**
	 * Test that an API error is thrown as an exception carrying the API's message, as callers expect.
	 */
	public function test_get_groups_throws_when_api_returns_an_error() {
		// GIVEN.
		$this->stub_http_response( 401, '{"errors":"Invalid API key"}' );

		// THEN.
		$this->expectException( Exception::class );
		$this->expectExceptionMessage( 'Invalid API key' );

		// WHEN.
		$this->accredible_certificates->get_groups();
	}

	/**
	 * Test that get_credentials_for_email returns the decoded response.
	 */
	public function test_get_credentials_for_email_returns_credentials() {
		// GIVEN.
		$this->stub_http_response( 200, '{"credentials":[{"id":1,"name":"Certificate 1","url":"https://example.com/cert1"}]}' );

		// WHEN.
		$response = $this->accredible_certificates->get_credentials_for_email( 'jane@example.com' );

		// THEN.
		$this->assertSame( 'Certificate 1', $response->credentials[0]->name );
		$this->assertStringEndsWith( '/all_credentials?email=jane%40example.com', $this->sent_requests[0]['url'] );
	}

	/**
	 * Test that create_credential throws when the API rejects the credential.
	 */
	public function test_create_credential_throws_when_api_returns_an_error() {
		// GIVEN.
		$this->stub_http_response( 422, '{"errors":"Group not found"}' );

		// THEN.
		$this->expectException( Exception::class );
		$this->expectExceptionMessage( 'Group not found' );

		// WHEN.
		$this->accredible_certificates->create_credential( 'Jane Doe', 'jane@example.com', 999 );
	}

	/**
	 * Test that batch_requests prefixes each request URL with the API version.
	 */
	public function test_batch_requests_prefixes_urls_with_api_version() {
		// GIVEN.
		$this->stub_http_response( 200, $this->get_fixture( 'all-credentials-response' ) );

		// WHEN.
		$response = $this->accredible_certificates->batch_requests(
			array(
				array(
					'method' => 'get',
					'url'    => 'all_credentials',
					'params' => array( 'email' => 'jane@example.com' ),
				),
			)
		);

		// THEN.
		$body = json_decode( $this->sent_requests[0]['args']['body'], true );
		$this->assertSame( 'v1/all_credentials', $body['ops'][0]['url'] );
		$this->assertNotEmpty( $response->results );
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

	/**
	 * Read a JSON fixture.
	 *
	 * @param string $fixture_name Fixture file name, without `.json`.
	 * @return string
	 */
	private function get_fixture( $fixture_name ) {
		return file_get_contents( ACCREDIBLE_CERTIFICATES_FIXTURES_PATH . $fixture_name . '.json' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
	}
}
