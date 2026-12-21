<?php
use WP_Mock\Tools\TestCase;

require_once dirname( __DIR__ ) . '/inc/csp.php';

class CspTest extends TestCase {

	public function setUp(): void {
		parent::setUp();
		\WP_Mock::userFunction( 'wp_parse_url' )->andReturnUsing( 'parse_url' );
		\WP_Mock::userFunction( 'home_url' )->andReturn( 'https://www.arandadeduero.es' );
		\WP_Mock::userFunction( 'rest_url' )->andReturnUsing(
			function ( $path ) {
				return 'https://www.arandadeduero.es/wp-json/' . $path;
			}
		);
	}

	private function report( $fields ) {
		return array( 'csp-report' => $fields );
	}

	public function test_policy_is_report_only_and_lists_the_third_parties_the_site_uses() {
		$policy = aranda_de_duero_csp_policy();

		$this->assertSame( 'Content-Security-Policy-Report-Only', aranda_de_duero_csp_header_name() );
		$this->assertStringContainsString( "default-src 'self'", $policy );
		$this->assertStringContainsString( 'https://stats.wp.com', $policy );
		$this->assertStringContainsString( 'https://pixel.wp.com', $policy );
		$this->assertStringContainsString( 'report-uri https://www.arandadeduero.es/wp-json/aranda-de-duero/v1/csp', $policy );
		// Every source is separated by a space: no "…comhttps://…" glued together.
		$this->assertDoesNotMatchRegularExpression( '/\.comhttps/', $policy );
	}

	public function test_own_pdfs_can_be_embedded() {
		$policy = aranda_de_duero_csp_policy();

		$this->assertStringContainsString( "object-src 'self'", $policy );
		$this->assertStringContainsString( "frame-src 'self' ", $policy );
	}

	public function test_enforced_policy_allows_everything_the_site_loads_and_only_stops_a_foreign_base() {
		$policy = aranda_de_duero_csp_enforced_policy();

		// Any host (YouTube scripts in old news, maps, Jetpack…), data:/blob:, inline code and eval keep working.
		$this->assertStringContainsString( "default-src * data: blob: 'unsafe-inline' 'unsafe-eval'", $policy );
		$this->assertStringContainsString( "base-uri 'self'", $policy );
		// Nothing else: a frame-ancestors, form-action or object-src here could break something that works today.
		$this->assertSame( 2, substr_count( $policy, ';' ) + 1 );
		$this->assertStringNotContainsString( 'report-uri', $policy );
	}

	public function test_policy_is_only_for_visitors() {
		\WP_Mock::userFunction( 'is_admin' )->andReturn( false );
		\WP_Mock::userFunction( 'is_user_logged_in' )->andReturn( false, true );

		$this->assertTrue( aranda_de_duero_csp_applies() );
		$this->assertFalse( aranda_de_duero_csp_applies() );
	}

	public function test_wp_super_cache_keeps_the_policy_header_in_cached_pages() {
		$headers = aranda_de_duero_csp_cached_headers( array( 'Content-Type', 'Content-Security-Policy' ) );

		$this->assertContains( aranda_de_duero_csp_header_name(), $headers );
		$this->assertContains( 'Content-Security-Policy', $headers );
		$this->assertContains( 'Content-Type', $headers );
		$this->assertSame( $headers, array_values( array_unique( $headers ) ) );
	}

	public function test_a_report_keeps_only_the_rule_the_host_and_the_path() {
		$summary = aranda_de_duero_csp_summarize(
			$this->report(
				array(
					'document-uri'       => 'https://www.arandadeduero.es/agenda/?email=a@b.es',
					'effective-directive' => 'script-src-elem',
					'blocked-uri'        => 'https://evil.example.com/x.js?token=1',
				)
			)
		);

		$this->assertSame(
			array(
				'directive' => 'script-src-elem',
				'blocked'   => 'evil.example.com',
				'page'      => '/agenda/',
			),
			$summary
		);
	}

	public function test_keywords_and_old_violated_directive_are_understood() {
		$summary = aranda_de_duero_csp_summarize(
			$this->report(
				array(
					'document-uri'       => 'https://www.arandadeduero.es/',
					'violated-directive' => "script-src 'self'",
					'blocked-uri'        => 'inline',
				)
			)
		);

		$this->assertSame( 'script-src', $summary['directive'] );
		$this->assertSame( 'inline', $summary['blocked'] );
	}

	public function test_junk_is_rejected() {
		$this->assertNull( aranda_de_duero_csp_summarize( null ) );
		$this->assertNull( aranda_de_duero_csp_summarize( array( 'x' => 1 ) ) );
		$this->assertNull( aranda_de_duero_csp_summarize( $this->report( array( 'effective-directive' => '<script>' ) ) ) );
		$this->assertNull(
			aranda_de_duero_csp_summarize(
				$this->report(
					array(
						'document-uri'        => 'https://otra-web.example/',
						'effective-directive' => 'img-src',
						'blocked-uri'         => 'https://x.com/a.png',
					)
				)
			)
		);
	}

	public function test_reports_are_grouped_counted_and_expired() {
		$a   = array( 'directive' => 'img-src', 'blocked' => 'x.com', 'page' => '/' );
		$now = 1800000000;

		$groups = aranda_de_duero_csp_add_report( array(), $a, $now );
		$groups = aranda_de_duero_csp_add_report( $groups, $a, $now + 60 );
		$this->assertCount( 1, $groups );
		$this->assertSame( 2, reset( $groups )['count'] );

		$later = aranda_de_duero_csp_add_report( $groups, array( 'directive' => 'img-src', 'blocked' => 'y.com', 'page' => '/' ), $now + 31 * DAY_IN_SECONDS );
		$this->assertCount( 1, $later );
		$this->assertSame( 'y.com', reset( $later )['blocked'] );
	}

	public function test_when_full_the_oldest_group_makes_room() {
		$groups = array();
		for ( $i = 0; $i < ARANDA_DE_DUERO_CSP_MAX_GROUPS; $i++ ) {
			$groups = aranda_de_duero_csp_add_report( $groups, array( 'directive' => 'img-src', 'blocked' => "h$i.com", 'page' => '/' ), 1800000000 + $i );
		}
		$groups = aranda_de_duero_csp_add_report( $groups, array( 'directive' => 'img-src', 'blocked' => 'nuevo.com', 'page' => '/' ), 1800001000 );

		$blocked = array_column( $groups, 'blocked' );
		$this->assertCount( ARANDA_DE_DUERO_CSP_MAX_GROUPS, $groups );
		$this->assertNotContains( 'h0.com', $blocked );
		$this->assertContains( 'nuevo.com', $blocked );
	}
}
