<?php
use WP_Mock\Tools\TestCase;

require_once dirname( __DIR__ ) . '/inc/pharmacies.php';

class PharmaciesTest extends TestCase {

	use Aranda_WP_Stubs;

	private function mocks() {
		\WP_Mock::userFunction( 'get_template_directory' )->andReturn( dirname( __DIR__ ) );
		$this->stub_wp_basics();
	}

	public function test_every_loaded_calendar_has_every_day_and_every_pharmacy_is_in_the_catalog() {
		$this->mocks();

		$catalog = aranda_de_duero_pharmacy_catalog();
		$this->assertCount( 12, $catalog );

		foreach ( glob( dirname( __DIR__ ) . '/data/farmacias/20*.json' ) as $file ) {
			$number   = (int) basename( $file, '.json' );
			$schedule = aranda_de_duero_pharmacy_guard_year( $number )['schedule'];
			$this->assertCount( 365 + (int) gmdate( 'L', gmmktime( 0, 0, 0, 1, 1, $number ) ), $schedule );
			foreach ( $schedule as $date => $id ) {
				$this->assertStringStartsWith( $number . '-', $date );
				$this->assertArrayHasKey( $id, $catalog, $date );
			}
		}
	}

	public function test_the_guard_changes_at_nine_fifty_in_the_morning() {
		$this->assertSame( '2026-10-23', aranda_de_duero_pharmacy_guard_day( '2026-10-24 00:30:00' ) );
		$this->assertSame( '2026-10-23', aranda_de_duero_pharmacy_guard_day( '2026-10-24 09:49:59' ) );
		$this->assertSame( '2026-10-24', aranda_de_duero_pharmacy_guard_day( '2026-10-24 09:50:00' ) );
		$this->assertSame( '2026-10-24', aranda_de_duero_pharmacy_guard_day( '2026-10-24 23:59:59' ) );
		$this->assertSame( '2025-12-31', aranda_de_duero_pharmacy_guard_day( '2026-01-01 03:00:00' ) );
	}

	public function test_the_map_links_search_by_address_in_both_apps() {
		$links = aranda_de_duero_pharmacy_map_links(
			array(
				'address'    => 'Avenida Castilla, 58',
				'postalCode' => '09400',
				'city'       => 'Aranda de Duero',
			)
		);

		$this->assertSame( array( 'Google Maps', 'Apple Maps' ), array_column( $links, 'label' ) );
		$this->assertSame( 'https://www.google.com/maps/search/?api=1&query=Avenida%20Castilla%2C%2058%2C%2009400%2C%20Aranda%20de%20Duero', $links[0]['url'] );
		$this->assertSame( 'https://maps.apple.com/?q=Avenida%20Castilla%2C%2058%2C%2009400%2C%20Aranda%20de%20Duero', $links[1]['url'] );
		$this->assertSame( array(), aranda_de_duero_pharmacy_map_links( array() ) );
	}

	public function test_a_checked_point_puts_the_pin_on_the_pharmacy() {
		$links = aranda_de_duero_pharmacy_map_links(
			array(
				'name'     => 'CARLOS GÓMEZ',
				'address'  => 'Avenida el Ferial, 18',
				'location' => array(
					'latitude'  => 41.6738114,
					'longitude' => -3.6828554,
				),
				'geocode'  => array( 'precision' => 'poi' ),
			)
		);

		$this->assertSame( 'https://www.google.com/maps/search/?api=1&query=41.6738114%2C-3.6828554', $links[0]['url'] );
		$this->assertSame( 'https://maps.apple.com/?ll=41.6738114,-3.6828554&q=Farmacia%20CARLOS%20G%C3%93MEZ', $links[1]['url'] );
	}

	public function test_a_street_level_point_still_searches_by_address() {
		$links = aranda_de_duero_pharmacy_map_links(
			array(
				'address'  => 'Avenida Castilla, 58',
				'location' => array(
					'latitude'  => 41.6595191,
					'longitude' => -3.6921246,
				),
				'geocode'  => array( 'precision' => 'street' ),
			)
		);

		$this->assertSame( 'https://www.google.com/maps/search/?api=1&query=Avenida%20Castilla%2C%2058', $links[0]['url'] );
	}

	public function test_every_pharmacy_of_the_catalogue_has_a_map_link() {
		$catalog = json_decode( (string) file_get_contents( dirname( __DIR__ ) . '/data/farmacias/catalogo.json' ), true );

		foreach ( $catalog['pharmacies'] as $pharmacy ) {
			$this->assertCount( 2, aranda_de_duero_pharmacy_map_links( $pharmacy ), $pharmacy['name'] );
		}
	}

	public function test_apple_devices_get_apple_maps_and_the_rest_google_maps() {
		$pharmacy = array(
			'address'    => 'Avenida Castilla, 58',
			'postalCode' => '09400',
			'city'       => 'Aranda de Duero',
		);
		$agents   = array(
			'Mozilla/5.0 (iPhone; CPU iPhone OS 17_0 like Mac OS X) AppleWebKit/605.1.15 Safari/604.1' => 'Apple Maps',
			'Mozilla/5.0 (iPad; CPU OS 17_0 like Mac OS X) AppleWebKit/605.1.15 Safari/604.1'          => 'Apple Maps',
			'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/605.1.15 Safari/605.1.15'     => 'Apple Maps',
			'Mozilla/5.0 (Linux; Android 14; Pixel 8) AppleWebKit/537.36 Chrome/120 Mobile Safari/537.36' => 'Google Maps',
			'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 Chrome/120 Safari/537.36'     => 'Google Maps',
			'' => 'Google Maps',
		);

		foreach ( $agents as $agent => $label ) {
			$link = aranda_de_duero_pharmacy_map_link( $pharmacy, $agent );
			$this->assertSame( $label, $link['label'], $agent );
			$this->assertSame( 'Apple Maps' === $label ? 'aranda-de-duero/location-arrow' : 'aranda-de-duero/location-dot', $link['icon'], $agent );
		}
		$this->assertNull( aranda_de_duero_pharmacy_map_link( array(), 'iPhone' ) );
	}

	public function test_a_day_gives_its_pharmacy() {
		$this->mocks();

		$entry = aranda_de_duero_pharmacy_guard_for_date( '2026-01-01' );

		$this->assertSame( 'A. SANZ HERNÁN', $entry['pharmacy']['name'] );
		$this->assertFalse( $entry['low_confidence'] );
	}

	public function test_a_day_the_source_is_not_sure_about_is_flagged() {
		$this->mocks();

		$this->assertTrue( aranda_de_duero_pharmacy_guard_for_date( '2026-12-24' )['low_confidence'] );
	}

	public function test_a_year_without_a_file_or_a_bad_date_gives_nothing() {
		$this->mocks();

		$this->assertNull( aranda_de_duero_pharmacy_guard_for_date( '2099-01-01' ) );
		$this->assertNull( aranda_de_duero_pharmacy_guard_for_date( 'mañana' ) );
		$this->assertNull( aranda_de_duero_pharmacy_guard_year( 2099 ) );
	}

	public function test_the_next_days_start_the_day_after() {
		$this->mocks();

		$dates = array_column( aranda_de_duero_pharmacy_guard_after( '2026-01-01', 3 ), 'date' );

		$this->assertSame( array( '2026-01-02', '2026-01-03', '2026-01-04' ), $dates );
		$this->assertSame( array(), aranda_de_duero_pharmacy_guard_after( '2099-12-30', 3 ) );
	}

	public function test_phone_is_grouped_in_threes() {
		$this->assertSame( '947 500 269', aranda_de_duero_pharmacy_phone( '947500269' ) );
		$this->assertSame( '112', aranda_de_duero_pharmacy_phone( '112' ) );
	}
}
