<?php
use WP_Mock\Tools\TestCase;

require_once dirname( __DIR__ ) . '/inc/customizer-css.php';

class CustomizerCssTest extends TestCase {

	public function test_exposes_every_customizer_colour_as_a_custom_property_with_its_default() {
		\WP_Mock::userFunction( 'get_theme_mod' )->andReturnUsing(
			function ( $name, $default = false ) {
				return $default;
			}
		);

		$this->assertSame(
			array(
				'--aranda-text-color'              => '#000000',
				'--aranda-background-color'        => '#ffffff',
				'--aranda-header-text-color'       => '#000000',
				'--aranda-link-color'              => '#000000',
				'--aranda-main-section-text-color' => '#000000',
			),
			aranda_de_duero_customizer_css_variables()
		);
	}

	public function test_uses_the_colour_saved_in_the_customizer() {
		\WP_Mock::userFunction( 'get_theme_mod' )->andReturnUsing(
			function ( $name, $default = false ) {
				return 'aranda_de_duero_link_color' === $name ? '#005b99' : $default;
			}
		);

		$variables = aranda_de_duero_customizer_css_variables();

		$this->assertSame( '#005b99', $variables['--aranda-link-color'] );
		$this->assertSame( '#000000', $variables['--aranda-text-color'] );
	}

	private function saved_script( $allowed ) {
		\WP_Mock::userFunction( 'current_user_can' )->with( 'unfiltered_html' )->andReturn( $allowed );
		\WP_Mock::userFunction( 'get_theme_mod' )->andReturn( 'stored' );

		return aranda_de_duero_sanitize_custom_script( 'submitted' );
	}

	public function test_only_who_may_post_unfiltered_html_changes_the_custom_script() {
		$this->assertSame( 'submitted', $this->saved_script( true ) );
	}

	public function test_the_custom_script_stays_as_it_was_for_the_rest() {
		$this->assertSame( 'stored', $this->saved_script( false ) );
	}
}
