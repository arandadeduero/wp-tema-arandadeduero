<?php
use WP_Mock\Tools\TestCase;

require_once dirname( __DIR__ ) . '/inc/template-functions.php';

class PostOldTest extends TestCase {

	private function is_old( $type, $published, $modified ) {
		\WP_Mock::userFunction( 'get_post_type' )->andReturn( $type );
		\WP_Mock::userFunction( 'get_the_date' )->andReturn( (string) strtotime( $published ) );
		\WP_Mock::userFunction( 'get_the_modified_date' )->andReturn( (string) strtotime( $modified ) );
		\WP_Mock::userFunction( 'current_time' )->andReturn( strtotime( '2026-12-31' ) );

		return aranda_de_duero_is_post_old();
	}

	public function test_an_old_procedure_reviewed_recently_is_not_old() {
		$this->assertFalse( $this->is_old( 'tramite', '2005-10-21', '2026-12-29' ) );
	}

	public function test_a_procedure_not_reviewed_for_two_years_is_old() {
		$this->assertTrue( $this->is_old( 'tramite', '2005-10-21', '2024-12-01' ) );
	}

	public function test_old_news_stay_old_even_when_a_bulk_edit_modified_them() {
		$this->assertTrue( $this->is_old( 'post', '2002-01-21', '2026-10-20' ) );
	}
}
