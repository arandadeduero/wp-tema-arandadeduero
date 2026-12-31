<?php
use WP_Mock\Tools\TestCase;

require_once dirname( __DIR__ ) . '/inc/template-functions.php';

class PostOldTest extends TestCase {

	private function is_old( $published ) {
		\WP_Mock::userFunction( 'get_the_date' )->andReturn( (string) strtotime( $published ) );
		\WP_Mock::userFunction( 'current_time' )->andReturn( strtotime( '2026-12-31' ) );

		return aranda_de_duero_is_post_old();
	}

	public function test_news_of_more_than_two_years_are_old() {
		$this->assertTrue( $this->is_old( '2024-12-30' ) );
	}

	public function test_recent_news_are_not_old() {
		$this->assertFalse( $this->is_old( '2025-01-01' ) );
	}
}
