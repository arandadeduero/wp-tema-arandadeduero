<?php
defined( 'ABSPATH' ) || exit;

/**
 * Urban bus: whether it runs today and its basic timetable, for its card in «Servicios cotidianos».
 *
 * The timetable summarises the three lines (source: the posters of busurbanoaranda.com, 2026-12-31). There is no service on
 * Sundays and holidays; the holidays are a plain file, data/autobus/festivos.json, to renew every year.
 *
 * @package Aranda_de_Duero
 */

/**
 * The holidays without service, from data/autobus/festivos.json.
 *
 * @return array<int,string> Days «YYYY-MM-DD».
 */
function aranda_de_duero_bus_holidays() {
	$path = get_template_directory() . '/data/autobus/festivos.json';
	if ( ! is_readable( $path ) ) {
		return array();
	}

	// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- a file of the theme, not a URL.
	$data = json_decode( (string) file_get_contents( $path ), true );
	if ( ! is_array( $data ) || empty( $data['days'] ) || ! is_array( $data['days'] ) ) {
		return array();
	}

	return array_map( 'strval', array_column( $data['days'], 'date' ) );
}

/**
 * The service of a day, or null when there are no holidays for its year: without them nobody knows, so nothing must say «SÍ».
 *
 * @param string $date Day, «YYYY-MM-DD».
 * @return array{runs: bool, text: string}|null
 */
function aranda_de_duero_bus_service( $date ) {
	$holidays = aranda_de_duero_bus_holidays();
	if ( array() === preg_grep( '/^' . substr( $date, 0, 4 ) . '-/', $holidays ) ) {
		return null;
	}

	$weekday = (int) ( new DateTimeImmutable( $date ) )->format( 'N' );
	if ( 7 === $weekday || in_array( $date, $holidays, true ) ) {
		return array(
			'runs' => false,
			'text' => __( 'Domingos y festivos no hay servicio.', 'aranda-de-duero' ),
		);
	}

	return array(
		'runs' => true,
		'text' => 6 === $weekday
			? __( 'Solo línea 1: de 11:00 a 13:00 y de 17:30 a 20:30 h.', 'aranda-de-duero' )
			: __( 'Salidas de 7:30 a 21:00 h.', 'aranda-de-duero' ),
	);
}

/**
 * The next day with service after a date, or '' when it falls in a year without holidays.
 *
 * @param string $date Day, «YYYY-MM-DD».
 * @return string Day, «YYYY-MM-DD».
 */
function aranda_de_duero_bus_next_day( $date ) {
	$day = new DateTimeImmutable( $date );
	do {
		$day     = $day->modify( '+1 day' );
		$service = aranda_de_duero_bus_service( $day->format( 'Y-m-d' ) );
	} while ( null !== $service && ! $service['runs'] );

	return null === $service ? '' : $day->format( 'Y-m-d' );
}
