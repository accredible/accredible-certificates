<?php
/**
 * Test cases for Accredible_Certificates_Api_V1_Client class
 *
 * @package Accredible_Certificates
 */

/**
 * Test class for Accredible_Certificates_Api_V1_Client.
 */
class Test_Accredible_Certificates_Api_V1_Client extends WP_UnitTestCase {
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

		putenv( 'ACCREDIBLE_CERTIFICATES_API_ENDPOINT' );
		update_option( 'api_key', 'test-api-key' );
		$this->sent_requests = array();
		$this->stub_http_response( '{}' );
	}

	/**
	 * Clean up the environment variable some tests set.
	 */
	public function tearDown(): void {
		putenv( 'ACCREDIBLE_CERTIFICATES_API_ENDPOINT' );

		parent::tearDown();
	}

	/**
	 * Test that requests go to the US API with the key from the `api_key` option.
	 */
	public function test_uses_us_api_and_api_key_option_by_default() {
		// GIVEN.
		$client = new Accredible_Certificates_Api_V1_Client();

		// WHEN.
		$client->get_groups();

		// THEN.
		$this->assertStringStartsWith( 'https://api.accredible.com/v1/', $this->sent_requests[0]['url'] );
		$this->assertSame( 'Token test-api-key', $this->sent_requests[0]['args']['headers']['Authorization'] );
	}

	/**
	 * Test that the endpoint environment variable overrides the base URL.
	 */
	public function test_uses_endpoint_from_environment_variable() {
		// GIVEN.
		putenv( 'ACCREDIBLE_CERTIFICATES_API_ENDPOINT=https://staging.example.com/v1/' );
		$client = new Accredible_Certificates_Api_V1_Client();

		// WHEN.
		$client->get_groups();

		// THEN.
		$this->assertStringStartsWith( 'https://staging.example.com/v1/issuer/', $this->sent_requests[0]['url'] );
	}

	/**
	 * Test that get_credentials looks up the lowercased, URL-encoded email.
	 */
	public function test_get_credentials_requests_credentials_for_email() {
		// GIVEN.
		$client = new Accredible_Certificates_Api_V1_Client();

		// WHEN.
		$client->get_credentials( 'Jane+Test@Example.com' );

		// THEN.
		$this->assertSame( 'GET', $this->sent_requests[0]['args']['method'] );
		$this->assertSame(
			'https://api.accredible.com/v1/all_credentials?email=jane%2Btest%40example.com',
			$this->sent_requests[0]['url']
		);
	}

	/**
	 * Test that create_credential posts the recipient and group.
	 */
	public function test_create_credential_posts_recipient_and_group() {
		// GIVEN.
		$client = new Accredible_Certificates_Api_V1_Client();

		// WHEN.
		$client->create_credential( 'Jane Doe', 'jane@example.com', '123' );

		// THEN.
		$this->assertSame( 'POST', $this->sent_requests[0]['args']['method'] );
		$this->assertSame( 'https://api.accredible.com/v1/credentials', $this->sent_requests[0]['url'] );
		$this->assertSame(
			array(
				'credential' => array(
					'group_id'  => '123',
					'recipient' => array(
						'name'  => 'Jane Doe',
						'email' => 'jane@example.com',
					),
				),
			),
			json_decode( $this->sent_requests[0]['args']['body'], true )
		);
	}

	/**
	 * Test that get_groups requests a page of all groups.
	 */
	public function test_get_groups_requests_a_page_of_all_groups() {
		// GIVEN.
		$client = new Accredible_Certificates_Api_V1_Client();

		// WHEN.
		$client->get_groups( 1000, 1 );

		// THEN.
		$this->assertSame( 'GET', $this->sent_requests[0]['args']['method'] );
		$this->assertSame(
			'https://api.accredible.com/v1/issuer/all_groups?page_size=1000&page=1',
			$this->sent_requests[0]['url']
		);
	}

	/**
	 * Test that send_batch_requests posts the ops to run in order.
	 */
	public function test_send_batch_requests_posts_sequential_ops() {
		// GIVEN.
		$client = new Accredible_Certificates_Api_V1_Client();
		$ops    = array(
			array(
				'method' => 'get',
				'url'    => 'v1/all_credentials',
				'params' => array( 'email' => 'jane@example.com' ),
			),
		);

		// WHEN.
		$client->send_batch_requests( $ops );

		// THEN.
		$this->assertSame( 'POST', $this->sent_requests[0]['args']['method'] );
		$this->assertSame( 'https://api.accredible.com/v1/batch', $this->sent_requests[0]['url'] );
		$this->assertSame(
			array(
				'ops'        => $ops,
				'sequential' => true,
			),
			json_decode( $this->sent_requests[0]['args']['body'], true )
		);
	}

	/**
	 * Stub every HTTP request with a 200 response, recording the URL and arguments sent.
	 *
	 * @param string $body Raw response body to return.
	 */
	private function stub_http_response( $body ) {
		add_filter(
			'pre_http_request',
			function ( $preempt, $args, $url ) use ( $body ) {
				$this->sent_requests[] = array(
					'url'  => $url,
					'args' => $args,
				);

				return array(
					'headers'  => array(),
					'response' => array( 'code' => 200 ),
					'body'     => $body,
				);
			},
			10,
			3
		);
	}
}
