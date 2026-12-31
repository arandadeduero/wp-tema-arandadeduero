<?php
use WP_Mock\Tools\TestCase;

require_once dirname( __DIR__ ) . '/inc/template-functions.php';

class ThemeGuardsTest extends TestCase {

	public function test_a_published_page_is_found_by_its_slug() {
		$page = new WP_Post();
		\WP_Mock::userFunction( 'get_page_by_path' )->with( 'aviso-legal', OBJECT, 'page' )->andReturn( $page );
		\WP_Mock::userFunction( 'get_permalink' )->andReturn( 'https://example.test/aviso-legal/' );

		$this->assertSame( 'https://example.test/aviso-legal/', aranda_de_duero_page_url( 'aviso-legal' ) );
	}

	public function test_a_missing_or_unpublished_page_gives_an_empty_link() {
		$draft              = new WP_Post();
		$draft->post_status = 'draft';
		\WP_Mock::userFunction( 'get_page_by_path' )->andReturnUsing(
			function ( $path ) use ( $draft ) {
				return 'borrador' === $path ? $draft : null;
			}
		);

		$this->assertSame( '', aranda_de_duero_page_url( 'borrador' ) );
		$this->assertSame( '', aranda_de_duero_page_url( 'no-existe' ) );
	}

	/**
	 * Own process: once any test defines get_field(), it exists for the rest of the run.
	 *
	 * @runInSeparateProcess
	 * @preserveGlobalState disabled
	 */
	public function test_without_acf_a_field_is_empty_instead_of_a_fatal_error() {
		$this->assertFalse( function_exists( 'get_field' ) );
		$this->assertSame( '', aranda_de_duero_field( 'cabecera_de_pagina' ) );
	}

	public function test_a_field_is_read_from_acf_when_it_is_active() {
		\WP_Mock::userFunction( 'get_field' )->with( 'cabecera_de_pagina', false )->andReturn( 'https://example.test/cabecera.jpg' );

		$this->assertSame( 'https://example.test/cabecera.jpg', aranda_de_duero_field( 'cabecera_de_pagina' ) );
	}

	/**
	 * What aranda_de_duero_archive_page_size() sets on the main query of an archive.
	 *
	 * @param bool $is_term Whether it is the archive of a concejalía or tema.
	 * @return array<string, mixed>
	 */
	private function archive_settings( $is_term ) {
		\WP_Mock::userFunction( 'is_admin' )->andReturn( false );
		$query = \Mockery::mock();
		$query->shouldReceive( 'is_main_query' )->andReturn( true );
		$query->shouldReceive( 'is_archive' )->andReturn( true );
		$query->shouldReceive( 'is_feed' )->andReturn( false );
		$query->shouldReceive( 'is_tax' )->with( array( 'concejalia', 'tema' ) )->andReturn( $is_term );
		$set = array();
		$query->shouldReceive( 'set' )->andReturnUsing(
			function ( $key, $value ) use ( &$set ) {
				$set[ $key ] = $value;
			}
		);
		aranda_de_duero_archive_page_size( $query );
		return $set;
	}

	public function test_the_main_query_of_a_term_is_the_list_that_is_shown() {
		$this->assertSame(
			array(
				'posts_per_page' => 25,
				'post_type'      => 'post',
			),
			$this->archive_settings( true )
		);
	}

	public function test_the_other_archives_keep_twelve_entries() {
		$this->assertSame( array( 'posts_per_page' => 12 ), $this->archive_settings( false ) );
	}
}
