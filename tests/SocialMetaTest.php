<?php
use WP_Mock\Tools\TestCase;

require_once dirname( __DIR__ ) . '/inc/social-meta.php';

class SocialMetaTest extends TestCase {

	public function test_no_external_og_tags_by_default() {
		$this->assertFalse( aranda_de_duero_has_external_og_tags() );
	}

	public function test_social_image_uses_featured_image_with_alt() {
		\WP_Mock::userFunction( 'is_singular' )->andReturn( true );
		\WP_Mock::userFunction( 'has_post_thumbnail' )->andReturn( true );
		\WP_Mock::userFunction( 'get_post_thumbnail_id' )->andReturn( 7 );
		\WP_Mock::userFunction( 'wp_get_attachment_image_src' )
			->with( 7, 'large' )
			->andReturn( array( 'https://example.test/a.jpg', 1200, 630 ) );
		\WP_Mock::userFunction( 'get_post_meta' )
			->with( 7, '_wp_attachment_image_alt', true )
			->andReturn( ' Plaza Mayor ' );

		$this->assertSame(
			array(
				'url'    => 'https://example.test/a.jpg',
				'width'  => 1200,
				'height' => 630,
				'alt'    => 'Plaza Mayor',
			),
			aranda_de_duero_social_image()
		);
	}

	public function test_social_image_falls_back_to_customizer_image() {
		\WP_Mock::userFunction( 'is_singular' )->andReturn( false );
		\WP_Mock::userFunction( 'get_theme_mod' )
			->with( 'aranda_de_duero_social_share_image' )
			->andReturn( 9 );
		\WP_Mock::userFunction( 'wp_get_attachment_image_src' )
			->with( 9, 'full' )
			->andReturn( array( 'https://example.test/share.jpg', 1200, 630 ) );

		$image = aranda_de_duero_social_image();

		$this->assertSame( 'https://example.test/share.jpg', $image['url'] );
	}

	public function test_social_image_is_null_without_any_source() {
		\WP_Mock::userFunction( 'is_singular' )->andReturn( false );
		\WP_Mock::userFunction( 'get_theme_mod' )->andReturn( '' );

		$this->assertNull( aranda_de_duero_social_image() );
	}

	public function test_a_protected_entry_does_not_leak_its_text() {
		\WP_Mock::userFunction( 'is_front_page' )->andReturn( false );
		\WP_Mock::userFunction( 'is_singular' )->andReturnUsing(
			function ( $type = '' ) {
				return '' === $type;
			}
		);
		\WP_Mock::userFunction( 'post_password_required' )->andReturn( true );
		\WP_Mock::userFunction( 'get_post_field' )->never();
		\WP_Mock::userFunction( 'get_the_excerpt' )->never();
		\WP_Mock::userFunction( 'get_the_title' )->andReturn( 'Protegido' );
		\WP_Mock::userFunction( 'get_permalink' )->andReturn( 'https://example.test/protegido/' );
		\WP_Mock::userFunction( 'get_bloginfo' )->andReturn( 'Descripción general' );
		\WP_Mock::userFunction( 'has_post_thumbnail' )->andReturn( false );
		\WP_Mock::userFunction( 'get_theme_mod' )->andReturn( '' );
		\WP_Mock::userFunction( 'wp_strip_all_tags' )->andReturnArg( 0 );
		\WP_Mock::userFunction( 'esc_attr' )->andReturnArg( 0 );
		\WP_Mock::userFunction( 'esc_url' )->andReturnArg( 0 );

		ob_start();
		aranda_de_duero_social_meta_tags();

		$this->assertStringContainsString( 'og:description" content="Descripción general"', ob_get_clean() );
	}

	public function test_the_sitemap_lists_the_services_and_the_projects() {
		$this->assertSame( array( 'post', 'page', 'servicio-municipal', 'proyecto-europeo' ), aranda_de_duero_sitemap_post_types( array( 'post', 'page' ) ) );
	}

	public function test_detects_seo_plugin(): void {
		// Constants can't be undefined, so this must stay the last test in the file.
		define( 'WPSEO_VERSION', '1.0' );
		$this->assertTrue( aranda_de_duero_has_external_og_tags() );
	}

	private function archive_canonical( $paged ) {
		foreach ( array( 'is_category' => false, 'is_tag' => false, 'is_tax' => true, 'is_wp_error' => false ) as $function => $value ) {
			\WP_Mock::userFunction( $function )->andReturn( $value );
		}
		\WP_Mock::userFunction( 'get_queried_object' )->andReturn( (object) array( 'term_id' => 7 ) );
		\WP_Mock::userFunction( 'get_term_link' )->andReturn( 'https://www.arandadeduero.es/tema/salud/' );
		\WP_Mock::userFunction( 'get_query_var' )->with( 'paged' )->andReturn( $paged );
		\WP_Mock::userFunction( 'get_pagenum_link' )->andReturnUsing(
			function ( $page ) {
				return 'https://www.arandadeduero.es/tema/salud/page/' . $page . '/';
			}
		);
		\WP_Mock::userFunction( 'esc_url' )->andReturnArg( 0 );
		ob_start();
		aranda_de_duero_archive_canonical();
		return trim( ob_get_clean() );
	}

	public function test_the_first_page_of_an_archive_is_canonical_without_a_number() {
		$this->assertSame( '<link rel="canonical" href="https://www.arandadeduero.es/tema/salud/" />', $this->archive_canonical( 0 ) );
	}

	public function test_every_other_page_of_an_archive_is_its_own_canonical() {
		$this->assertSame( '<link rel="canonical" href="https://www.arandadeduero.es/tema/salud/page/3/" />', $this->archive_canonical( 3 ) );
	}
}
