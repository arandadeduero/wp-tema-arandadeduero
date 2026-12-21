<?php
use WP_Mock\Tools\TestCase;

require_once dirname( __DIR__ ) . '/inc/author.php';

class AuthorTest extends TestCase {

	public function setUp(): void {
		parent::setUp();
		\WP_Mock::userFunction( 'get_bloginfo' )->andReturn( 'Ayuntamiento de Aranda de Duero' );
		\WP_Mock::userFunction( 'home_url' )->andReturn( 'https://www.arandadeduero.es/' );
	}

	public function test_public_site_shows_the_ayuntamiento_and_never_the_person() {
		\WP_Mock::userFunction( 'is_admin' )->andReturn( false );

		$this->assertSame( 'Ayuntamiento de Aranda de Duero', aranda_de_duero_author_name( 'Ángela Gil Miguel' ) );
		$this->assertSame( 'ayuntamiento', aranda_de_duero_author_nicename( 'agilarandadeduero-es' ) );
		$this->assertSame( 'https://www.arandadeduero.es/', aranda_de_duero_author_link( 'https://www.arandadeduero.es/author/agilarandadeduero-es/' ) );
	}

	public function test_jetpack_schema_credits_the_organization() {
		\WP_Mock::userFunction( 'is_admin' )->andReturn( false );

		$this->assertSame( array( array( '@id' => 'https://www.arandadeduero.es/#organization' ) ), aranda_de_duero_schema_authors( array( array( '@type' => 'Person' ) ) ) );
	}

	public function test_users_endpoint_only_with_a_session() {
		$routes = array(
			'/wp/v2/users'                => 1,
			'/wp/v2/users/(?P<id>[\d]+)' => 1,
			'/wp/v2/posts'                => 1,
		);
		\WP_Mock::userFunction( 'is_user_logged_in' )->andReturn( false, true );

		$this->assertSame( array( '/wp/v2/posts' ), array_keys( aranda_de_duero_hide_users_endpoint( $routes ) ) );
		$this->assertSame( array_keys( $routes ), array_keys( aranda_de_duero_hide_users_endpoint( $routes ) ) );
	}

	public function test_wp_admin_keeps_the_real_author() {
		\WP_Mock::userFunction( 'is_admin' )->andReturn( true );

		$this->assertSame( 'Ángela Gil Miguel', aranda_de_duero_author_name( 'Ángela Gil Miguel' ) );
		$this->assertSame( 'agilarandadeduero-es', aranda_de_duero_author_nicename( 'agilarandadeduero-es' ) );
		$this->assertSame( 'https://www.arandadeduero.es/author/agilarandadeduero-es/', aranda_de_duero_author_link( 'https://www.arandadeduero.es/author/agilarandadeduero-es/' ) );
	}

	public function test_the_filters_cover_every_place_that_prints_the_author() {
		$source = (string) file_get_contents( dirname( __DIR__ ) . '/inc/author.php' );

		foreach ( array( "'jetpack_seo_schema_article_authors'", "'rest_endpoints'", "'the_author'", "'get_the_author_display_name'", "'get_the_author_user_nicename'", "'author_link'", "'template_redirect'" ) as $hook ) {
			$this->assertStringContainsString( 'add_' . ( "'template_redirect'" === $hook ? 'action' : 'filter' ) . '( ' . $hook, $source );
		}
	}
}
