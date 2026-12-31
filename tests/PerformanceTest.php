<?php
use WP_Mock\Tools\TestCase;

require_once dirname( __DIR__ ) . '/inc/performance.php';

class PerformanceTest extends TestCase {

	public function test_tinymce_emoji_plugin_is_removed() {
		$this->assertSame(
			array( 0 => 'lists', 2 => 'link' ),
			aranda_de_duero_remove_tinymce_emoji( array( 'lists', 'wpemoji', 'link' ) )
		);
	}

	public function test_tinymce_filter_tolerates_non_array_input() {
		$this->assertSame( array(), aranda_de_duero_remove_tinymce_emoji( null ) );
	}

	public function test_font_awesome_styles_are_dequeued() {
		\WP_Mock::onFilter( 'aranda_de_duero_dequeue_font_awesome' )->with( true )->reply( true );

		foreach ( aranda_de_duero_font_awesome_handles() as $handle ) {
			\WP_Mock::userFunction( 'wp_dequeue_style' )->once()->with( $handle );
			\WP_Mock::userFunction( 'wp_deregister_style' )->once()->with( $handle );
		}

		aranda_de_duero_dequeue_font_awesome();
		$this->assertTrue( true );
	}

	public function test_font_awesome_is_kept_when_the_filter_says_so() {
		\WP_Mock::onFilter( 'aranda_de_duero_dequeue_font_awesome' )->with( true )->reply( false );
		\WP_Mock::userFunction( 'wp_dequeue_style' )->never();
		\WP_Mock::userFunction( 'wp_deregister_style' )->never();

		aranda_de_duero_dequeue_font_awesome();
		$this->assertTrue( true );
	}

	public function test_resource_hint_for_font_awesome_is_dropped() {
		\WP_Mock::onFilter( 'aranda_de_duero_dequeue_font_awesome' )->with( true )->reply( true );

		$urls = array( '//use.fontawesome.com', '//fonts.googleapis.com', array( 'href' => '//use.fontawesome.com' ) );

		$this->assertSame(
			array( '//fonts.googleapis.com' ),
			aranda_de_duero_drop_font_awesome_hint( $urls, 'dns-prefetch' )
		);
	}

	public function test_other_resource_hint_relations_are_untouched() {
		$urls = array( '//use.fontawesome.com' );

		$this->assertSame( $urls, aranda_de_duero_drop_font_awesome_hint( $urls, 'preconnect' ) );
	}

	public function test_the_pdf_flag_is_only_printed_on_a_single_page_with_a_file_block() {
		\WP_Mock::userFunction( 'is_singular' )->andReturn( true );
		\WP_Mock::userFunction( 'has_block' )->with( 'core/file' )->andReturn( true );
		\WP_Mock::userFunction( 'wp_print_inline_script_tag' )->once()->with( \Mockery::pattern( '/pdfViewerEnabled/' ) );

		aranda_de_duero_pdf_preview_flag();

		$this->assertTrue( aranda_de_duero_has_pdf_embed() );
	}

	public function test_the_pdf_flag_is_not_printed_without_a_file_block() {
		\WP_Mock::userFunction( 'is_singular' )->andReturn( true );
		\WP_Mock::userFunction( 'has_block' )->andReturn( false );
		\WP_Mock::userFunction( 'wp_print_inline_script_tag' )->never();

		aranda_de_duero_pdf_preview_flag();

		$this->assertFalse( aranda_de_duero_has_pdf_embed() );
	}

	public function test_the_pdf_flag_is_not_printed_outside_single_pages() {
		\WP_Mock::userFunction( 'is_singular' )->andReturn( false );
		\WP_Mock::userFunction( 'wp_print_inline_script_tag' )->never();

		aranda_de_duero_pdf_preview_flag();

		$this->assertFalse( aranda_de_duero_has_pdf_embed() );
	}

	public function test_jetpack_stats_is_dropped_until_third_party_cookies_are_accepted() {
		WP_Mock::userFunction( 'gdpr_cookie_is_accepted' )->with( 'thirdparty' )->andReturn( false );
		WP_Mock::userFunction( 'wp_dequeue_script' )->once()->with( 'jetpack-stats' );

		aranda_de_duero_stats_only_with_consent();

		$this->assertConditionsMet();
	}

	public function test_jetpack_stats_loads_once_they_are_accepted() {
		WP_Mock::userFunction( 'gdpr_cookie_is_accepted' )->with( 'thirdparty' )->andReturn( true );
		WP_Mock::userFunction( 'wp_dequeue_script' )->never();

		aranda_de_duero_stats_only_with_consent();

		$this->assertConditionsMet();
	}

	public function test_jpeg_png_and_heic_sizes_are_saved_as_webp_and_gif_is_left_alone() {
		$this->assertSame(
			array(
				'image/gif'  => 'image/gif',
				'image/jpeg' => 'image/webp',
				'image/png'  => 'image/webp',
				'image/heic' => 'image/webp',
			),
			aranda_de_duero_webp_subsizes( array( 'image/gif' => 'image/gif' ) )
		);
	}

	public function test_webp_filter_tolerates_non_array_input() {
		$this->assertSame(
			array(
				'image/jpeg' => 'image/webp',
				'image/png'  => 'image/webp',
				'image/heic' => 'image/webp',
			),
			aranda_de_duero_webp_subsizes( null )
		);
	}

	private function webp_meta() {
		return array(
			'file'           => '2026/12/foto.webp',
			'original_image' => 'foto.jpg',
			'sizes'          => array(
				'medium'       => array( 'file' => 'foto-300x200.webp', 'width' => 300, 'height' => 200 ),
				'medium_large' => array( 'file' => 'foto-768x512.webp', 'width' => 768, 'height' => 512 ),
			),
		);
	}

	private function expect_srcset_on( $expected_src ) {
		\WP_Mock::userFunction( 'wp_get_attachment_metadata' )->with( 7 )->andReturn( $this->webp_meta() );
		\WP_Mock::userFunction( 'wp_basename' )->andReturnUsing( 'basename' );
		\WP_Mock::userFunction( 'wp_image_add_srcset_and_sizes' )->once()->andReturnUsing(
			function ( $image ) use ( $expected_src ) {
				$this->assertStringContainsString( ' src="' . $expected_src . '"', $image );
				return 'OK';
			}
		);
	}

	public function test_an_old_jpeg_size_in_content_is_swapped_for_the_webp_of_the_same_size() {
		$this->expect_srcset_on( 'https://x.es/wp-content/uploads/2026/12/foto-768x512.webp' );
		$img = '<img src="https://x.es/wp-content/uploads/2026/12/foto-768x512.jpg" class="wp-image-7">';

		$this->assertSame( 'OK', aranda_de_duero_content_image_to_webp( $img, 'the_content', 7 ) );
	}

	public function test_an_old_full_size_file_is_swapped_for_the_main_webp() {
		$this->expect_srcset_on( 'https://x.es/wp-content/uploads/2026/12/foto.webp' );
		$img = '<img src="https://x.es/wp-content/uploads/2026/12/foto.jpg" class="wp-image-7">';

		$this->assertSame( 'OK', aranda_de_duero_content_image_to_webp( $img, 'the_content', 7 ) );
	}

	public function test_images_with_srcset_or_without_attachment_or_with_unknown_size_are_left_alone() {
		\WP_Mock::userFunction( 'wp_get_attachment_metadata' )->andReturn( $this->webp_meta() );
		\WP_Mock::userFunction( 'wp_basename' )->andReturnUsing( 'basename' );
		\WP_Mock::userFunction( 'wp_image_add_srcset_and_sizes' )->never();

		$srcset  = '<img src="https://x.es/u/foto-768x512.jpg" srcset="a 1w" class="wp-image-7">';
		$unknown = '<img src="https://x.es/u/foto-1024x683.jpg" class="wp-image-7">';
		$this->assertSame( $srcset, aranda_de_duero_content_image_to_webp( $srcset, 'the_content', 7 ) );
		$this->assertSame( $unknown, aranda_de_duero_content_image_to_webp( $unknown, 'the_content', 0 ) );
		$this->assertSame( $unknown, aranda_de_duero_content_image_to_webp( $unknown, 'the_content', 7 ) );
	}

	public function test_content_images_without_attachment_use_the_webp_next_to_them_when_it_exists() {
		$dir = sys_get_temp_dir() . '/aranda-uploads-' . uniqid();
		mkdir( $dir . '/2021/05', 0777, true );
		touch( $dir . '/2021/05/pp.webp' );
		\WP_Mock::userFunction( 'wp_get_upload_dir' )->andReturn(
			array(
				'baseurl' => 'https://www.arandadeduero.es/wp-content/uploads',
				'basedir' => $dir,
			)
		);
		\WP_Mock::userFunction( 'untrailingslashit' )->andReturnUsing(
			function ( $s ) {
				return rtrim( $s, '/' );
			}
		);

		$img = '<img class="alignnone" src="https://www.arandadeduero.es/wp-content/uploads/2021/05/pp.jpg" srcset="http://www.arandadeduero.es/wp-content/uploads/2021/05/pp.jpg 36w, https://www.arandadeduero.es/wp-content/uploads/2021/05/vox.jpg 36w" alt="">';
		$out = aranda_de_duero_content_image_sibling_webp( $img );

		$this->assertStringContainsString( 'src="https://www.arandadeduero.es/wp-content/uploads/2021/05/pp.webp"', $out );
		$this->assertStringContainsString( 'srcset="http://www.arandadeduero.es/wp-content/uploads/2021/05/pp.webp 36w', $out );
		// No vox.webp on disk: left as it was.
		$this->assertStringContainsString( '2021/05/vox.jpg 36w', $out );

		$other = '<img src="https://otra.web/wp-content/uploads/2021/05/pp.jpg">';
		$this->assertSame( $other, aranda_de_duero_content_image_sibling_webp( $other ) );

		unlink( $dir . '/2021/05/pp.webp' );
		rmdir( $dir . '/2021/05' );
		rmdir( $dir . '/2021' );
		rmdir( $dir );
	}

	public function test_jquery_goes_to_the_footer_without_migrate_on_the_public_site() {
		$jquery       = new \stdClass();
		$jquery->deps = array( 'jquery-core', 'jquery-migrate' );
		$scripts      = \Mockery::mock();
		$scripts->registered = array( 'jquery' => $jquery );
		$scripts->shouldReceive( 'add_data' )->once()->with( 'jquery', 'group', 1 );
		$scripts->shouldReceive( 'add_data' )->once()->with( 'jquery-core', 'group', 1 );

		\WP_Mock::userFunction( 'is_admin' )->andReturn( false );
		\WP_Mock::userFunction( 'is_customize_preview' )->andReturn( false );
		\WP_Mock::userFunction( 'wp_scripts' )->andReturn( $scripts );

		aranda_de_duero_jquery_to_footer();
		$this->assertSame( array( 'jquery-core' ), $jquery->deps );
	}

	public function test_jquery_is_left_alone_in_the_admin() {
		\WP_Mock::userFunction( 'is_admin' )->andReturn( true );
		\WP_Mock::userFunction( 'wp_scripts' )->never();

		aranda_de_duero_jquery_to_footer();
		$this->assertTrue( true );
	}

	public function test_dashicons_is_dropped_except_on_event_pages() {
		$reset = (object) array( 'deps' => array( 'dashicons', 'my-calendar-lists' ) );
		\WP_Mock::userFunction( 'wp_styles' )->andReturn( (object) array( 'registered' => array( 'my-calendar-reset' => $reset ) ) );
		\WP_Mock::userFunction( 'is_singular' )->with( 'mc-events' )->andReturn( true, false );

		aranda_de_duero_drop_dashicons();
		$this->assertSame( array( 'dashicons', 'my-calendar-lists' ), $reset->deps );

		aranda_de_duero_drop_dashicons();
		$this->assertSame( array( 'my-calendar-lists' ), $reset->deps );
	}

	public function test_dropping_dashicons_does_nothing_without_my_calendar() {
		\WP_Mock::userFunction( 'wp_styles' )->andReturn( (object) array( 'registered' => array() ) );

		aranda_de_duero_drop_dashicons();
		$this->assertTrue( true );
	}

	public function test_a_calendar_loads_dashicons() {
		\WP_Mock::userFunction( 'wp_enqueue_style' )->once()->with( 'dashicons' );

		$this->assertSame( '<p>x</p>', aranda_de_duero_dashicons_for_calendar( '<p>x</p>' ) );
	}

	private function visit( $type, $content = '', $front = false ) {
		\WP_Mock::userFunction( 'is_singular' )->andReturnUsing(
			function ( $types = '' ) use ( $type ) {
				return '' === $types ? '' !== $type : in_array( $type, (array) $types, true );
			}
		);
		\WP_Mock::userFunction( 'is_front_page' )->andReturn( $front );
		\WP_Mock::userFunction( 'get_queried_object_id' )->andReturn( 5 );
		\WP_Mock::userFunction( 'get_post_field' )->andReturn( $content );
	}

	public function test_an_event_keeps_the_calendar_assets() {
		$this->visit( 'mc-events' );
		\WP_Mock::userFunction( 'wp_dequeue_style' )->never();

		aranda_de_duero_drop_my_calendar_assets();
		$this->assertTrue( aranda_de_duero_page_has_calendar() );
	}

	public function test_a_page_with_the_shortcode_keeps_the_calendar_assets() {
		$this->visit( 'page', 'Agenda [my_calendar months="1"]' );
		$this->assertTrue( aranda_de_duero_page_has_calendar() );
	}

	public function test_the_front_page_does_not_print_its_old_shortcode() {
		$this->visit( 'page', '[my_calendar months="1"]', true );
		$this->assertFalse( aranda_de_duero_page_has_calendar() );
	}

	public function test_other_pages_drop_the_calendar_assets() {
		$this->visit( 'page', 'Texto' );
		\WP_Mock::userFunction( 'wp_dequeue_style' )->times( 3 );
		\WP_Mock::userFunction( 'remove_action' )->once()->with( 'wp_footer', 'mc_footer_js' );

		aranda_de_duero_drop_my_calendar_assets();
		$this->assertFalse( aranda_de_duero_page_has_calendar() );
	}
}
