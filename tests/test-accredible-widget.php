<?php
/**
 * Test cases for the [accredible_credential] shortcode
 *
 * @package Accredible_Certificates
 */

/**
 * Test class for Accredible_Widget's shortcode.
 */
class Test_Accredible_Widget extends WP_UnitTestCase {
	/**
	 * Set up test environment: a logged-in user and an API key.
	 */
	public function setUp(): void {
		parent::setUp();

		update_option( 'api_key', 'test-api-key' );
		wp_set_current_user( self::factory()->user->create( array( 'user_email' => 'jane@example.com' ) ) );
	}

	/**
	 * Test that the shortcode renders the current user's credentials as links.
	 */
	public function test_shortcode_renders_credentials() {
		// GIVEN.
		$this->stub_http_response( 200, '{"credentials":[{"id":1,"name":"Certificate 1","url":"https://example.com/cert1","seo_image":"https://example.com/cert1.png"}]}' );

		// WHEN.
		$output = Accredible_Widget::credential_shortcode();

		// THEN.
		$this->assertStringContainsString( 'href="https://example.com/cert1"', $output );
		$this->assertStringContainsString( 'src="https://example.com/cert1.png"', $output );
	}

	/**
	 * Test that the shortcode renders nothing, without a fatal error, when the API request fails.
	 */
	public function test_shortcode_renders_nothing_when_api_fails() {
		// GIVEN.
		$this->stub_http_response( 401, '{"errors":"Invalid API key"}' );

		// WHEN.
		$output = Accredible_Widget::credential_shortcode();

		// THEN.
		$this->assertSame( '', $output );
	}

	/**
	 * Stub every HTTP request with one response.
	 *
	 * @param int    $status_code HTTP status code to return.
	 * @param string $body        Raw response body to return.
	 */
	private function stub_http_response( $status_code, $body ) {
		add_filter(
			'pre_http_request',
			function () use ( $status_code, $body ) {
				return array(
					'headers'  => array(),
					'response' => array( 'code' => $status_code ),
					'body'     => $body,
				);
			}
		);
	}
}
