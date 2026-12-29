<?php
defined( 'ABSPATH' ) || exit;

/**
 * Tax calendar: the payment periods of the «Calendario fiscal» page (data/fiscal/plazos.json) and which ones are open on a day.
 *
 * @package Aranda_de_Duero
 */

/**
 * The calendar of each year, from data/fiscal/plazos.json.
 *
 * @return array<int,array{instalments: array<int,string>, periods: array<int,array<string,string>>}> By year, the first one first.
 */
function aranda_de_duero_fiscal_years() {
	$path = get_template_directory() . '/data/fiscal/plazos.json';
	if ( ! is_readable( $path ) ) {
		return array();
	}

	// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- a file of the theme, not a URL.
	$raw  = file_get_contents( $path );
	$data = false === $raw ? null : json_decode( $raw, true );
	if ( ! is_array( $data ) || empty( $data['years'] ) || ! is_array( $data['years'] ) ) {
		return array();
	}
	ksort( $data['years'] );

	return $data['years'];
}

/**
 * Whether every period of a year has ended.
 *
 * @param array{periods: array<int,array<string,string>>} $year Year of aranda_de_duero_fiscal_years().
 * @param string                                          $date Day, «YYYY-MM-DD».
 * @return bool
 */
function aranda_de_duero_fiscal_is_past( $year, $date ) {
	return max( array_column( $year['periods'], 'end' ) ) < $date;
}

/**
 * The periods open on a day (the one that ends first, first) or, when there are none, the next ones to open.
 *
 * @param string $date Day, «YYYY-MM-DD».
 * @return array{open: bool, periods: array<int,array<string,string>>}
 */
function aranda_de_duero_fiscal_current( $date ) {
	$all  = array_merge( ...array_column( aranda_de_duero_fiscal_years(), 'periods' ) );
	$open = array_filter(
		$all,
		static function ( $period ) use ( $date ) {
			return $period['start'] <= $date && $date <= $period['end'];
		}
	);
	if ( array() !== $open ) {
		usort(
			$open,
			static function ( $a, $b ) {
				return strcmp( $a['end'], $b['end'] );
			}
		);

		return array(
			'open'    => true,
			'periods' => $open,
		);
	}

	$starts = array_filter(
		array_column( $all, 'start' ),
		static function ( $start ) use ( $date ) {
			return $start > $date;
		}
	);
	$next   = array() === $starts ? '' : min( $starts );

	return array(
		'open'    => false,
		'periods' => array_values(
			array_filter(
				$all,
				static function ( $period ) use ( $next ) {
					return $period['start'] === $next;
				}
			)
		),
	);
}

/**
 * A day in words, e.g. «2 de marzo», with the year when it is not the expected one.
 *
 * @param string $date Day, «YYYY-MM-DD».
 * @param int    $year Year the reader already knows.
 * @return string
 */
function aranda_de_duero_fiscal_day_text( $date, $year ) {
	return (string) wp_date( (int) substr( $date, 0, 4 ) === (int) $year ? 'j \d\e F' : 'j \d\e F \d\e Y', (int) strtotime( $date . ' 12:00:00' ) );
}
