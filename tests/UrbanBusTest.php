<?php
use WP_Mock\Tools\TestCase;

require_once dirname( __DIR__ ) . '/inc/urban-bus.php';

class UrbanBusTest extends TestCase {

	use Aranda_WP_Stubs;

	public function setUp(): void {
		parent::setUp();
		$this->stub_wp_basics();
		\WP_Mock::userFunction( 'get_template_directory' )->andReturn( dirname( __DIR__ ) );
	}

	public function test_weekdays_and_saturdays_have_their_own_timetable() {
		$this->assertTrue( aranda_de_duero_bus_service( '2026-12-31' )['runs'] );
		$this->assertStringContainsString( '7:30 a 21:00', aranda_de_duero_bus_service( '2026-12-31' )['text'] );
		$this->assertTrue( aranda_de_duero_bus_service( '2027-01-02' )['runs'] );
		$this->assertStringContainsString( 'línea 1', aranda_de_duero_bus_service( '2027-01-02' )['text'] );
	}

	public function test_there_is_no_bus_on_sundays_and_holidays() {
		foreach ( array( '2027-01-01', '2027-01-03', '2027-05-01', '2027-09-13', '2027-09-14' ) as $day ) {
			$this->assertFalse( aranda_de_duero_bus_service( $day )['runs'], $day );
		}
	}

	public function test_a_year_without_holidays_says_neither_yes_nor_no() {
		$this->assertNull( aranda_de_duero_bus_service( '2028-01-03' ) );
	}

	public function test_the_next_day_with_service_skips_sundays_and_holidays() {
		$this->assertSame( '2027-01-02', aranda_de_duero_bus_next_day( '2027-01-01' ) );
		$this->assertSame( '2027-09-15', aranda_de_duero_bus_next_day( '2027-09-12' ) );
		$this->assertSame( '', aranda_de_duero_bus_next_day( '2027-12-31' ) );
	}

	public function test_the_file_has_the_fourteen_holidays_of_2027() {
		$this->assertCount( 14, preg_grep( '/^2027-\d{2}-\d{2}$/', aranda_de_duero_bus_holidays() ) );
	}
}
