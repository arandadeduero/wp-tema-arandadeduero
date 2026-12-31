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
}
