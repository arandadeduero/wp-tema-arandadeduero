<?php
use WP_Mock\Tools\TestCase;

require_once dirname( __DIR__ ) . '/inc/template-functions.php';

class YoutubeVideoShortcodeTest extends TestCase {

	public function setUp(): void {
		parent::setUp();
		\WP_Mock::userFunction( 'esc_url' )->andReturnArg( 0 );
		\WP_Mock::userFunction( 'esc_attr__' )->andReturnArg( 0 );
	}

	public function test_youtube_links_become_the_nocookie_player() {
		foreach ( array(
			'https://www.youtube.com/watch?v=BXkjg-e6eK8',
			'https://www.youtube.com/watch?feature=share&v=BXkjg-e6eK8',
			'https://youtu.be/BXkjg-e6eK8',
			'https://www.youtube.com/embed/BXkjg-e6eK8',
		) as $url ) {
			$html = aranda_de_duero_youtube_video_shortcode( '', array( 'src' => $url ) );

			$this->assertStringContainsString( 'src="https://www.youtube-nocookie.com/embed/BXkjg-e6eK8"', $html, $url );
			$this->assertStringContainsString( 'title="Vídeo de YouTube"', $html );
			$this->assertStringNotContainsString( '<script', $html );
		}
	}

	public function test_own_videos_and_earlier_answers_are_left_alone() {
		$this->assertSame( '', aranda_de_duero_youtube_video_shortcode( '', array( 'src' => 'https://www.arandadeduero.es/wp-content/uploads/a.mp4' ) ) );
		$this->assertSame( '<p>x</p>', aranda_de_duero_youtube_video_shortcode( '<p>x</p>', array( 'src' => 'https://youtu.be/BXkjg-e6eK8' ) ) );
	}
}
