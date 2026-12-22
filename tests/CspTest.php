<?php
use WP_Mock\Tools\TestCase;

require_once dirname( __DIR__ ) . '/inc/csp.php';

class CspTest extends TestCase {

	public function test_policy_allows_everything_the_site_loads_and_only_stops_a_foreign_base() {
		// Exact on purpose: anything else here (frame-ancestors, form-action, object-src…) could break something that works.
		$this->assertSame( "default-src * data: blob: 'unsafe-inline' 'unsafe-eval'; base-uri 'self'", aranda_de_duero_csp_policy() );
	}

	public function test_policy_is_only_for_visitors() {
		\WP_Mock::userFunction( 'is_admin' )->andReturn( false );
		\WP_Mock::userFunction( 'is_user_logged_in' )->andReturn( false, true );

		$this->assertTrue( aranda_de_duero_csp_applies() );
		$this->assertFalse( aranda_de_duero_csp_applies() );
	}
}
