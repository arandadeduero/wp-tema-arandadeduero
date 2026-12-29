<?php
use WP_Mock\Tools\TestCase;

require_once dirname( __DIR__ ) . '/inc/fiscal.php';

class FiscalTest extends TestCase {

	public function setUp(): void {
		parent::setUp();
		\WP_Mock::userFunction( 'get_template_directory' )->andReturn( dirname( __DIR__ ) );
	}

	private function current( $date ) {
		$current = aranda_de_duero_fiscal_current( $date );

		return array( $current['open'], array_column( $current['periods'], 'detail' ) );
	}

	public function test_every_period_of_the_data_file_is_well_formed() {
		foreach ( aranda_de_duero_fiscal_years() as $year => $calendar ) {
			$this->assertCount( 3, $calendar['instalments'] );
			$this->assertCount( 8, $calendar['periods'] );
			foreach ( $calendar['periods'] as $period ) {
				foreach ( array( 'start', 'charge', 'end' ) as $key ) {
					$this->assertSame( $period[ $key ], gmdate( 'Y-m-d', (int) strtotime( $period[ $key ] . ' UTC' ) ) );
				}
				$this->assertSame( (string) $year, substr( $period['start'], 0, 4 ) );
				$this->assertTrue( $period['start'] <= $period['charge'] && $period['charge'] <= $period['end'] );
			}
		}
	}

	public function test_between_periods_it_gives_the_next_ones() {
		$this->assertSame( array( false, array( 'IVTM 2027', '4.º trimestre de 2026' ) ), $this->current( '2026-12-29' ) );
		$this->assertSame( array( false, array( '1.er trimestre de 2027' ) ), $this->current( '2027-05-07' ) );
	}

	public function test_the_open_periods_include_both_ends_and_the_first_to_end_goes_first() {
		$this->assertSame( array( true, array( '4.º trimestre de 2026', 'IVTM 2027' ) ), $this->current( '2027-03-02' ) );
		$this->assertSame( array( true, array( 'IVTM 2027' ) ), $this->current( '2027-05-06' ) );
		$this->assertSame( array( true, array( '3.er trimestre de 2027' ) ), $this->current( '2028-01-07' ) );
	}

	public function test_after_the_last_period_there_is_nothing_to_give() {
		$this->assertSame( array( false, array() ), $this->current( '2099-01-01' ) );
	}

	public function test_a_year_is_past_the_day_after_its_last_period_ends() {
		$years = aranda_de_duero_fiscal_years();

		$this->assertFalse( aranda_de_duero_fiscal_is_past( $years[2026], '2026-12-28' ) );
		$this->assertTrue( aranda_de_duero_fiscal_is_past( $years[2026], '2026-12-29' ) );
		$this->assertFalse( aranda_de_duero_fiscal_is_past( $years[2027], '2028-01-07' ) );
	}
}
