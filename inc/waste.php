<?php
defined( 'ABSPATH' ) || exit;

/**
 * Waste collection: the data the «Recogida de residuos» page, its card in «Accesos frecuentes» and the search share.
 *
 * Phones and contact data are here, once. The days on which the «resto» waste must not be taken out are a plain file,
 * data/residuos/dias-sin-deposito.json: the page and the card answer «¿Puedo sacar la basura hoy?» with it.
 *
 * @package Aranda_de_Duero
 */

/**
 * Slug of the page that uses page-residuos.php (the card of the home page and the search look for it).
 */
const ARANDA_DE_DUERO_WASTE_PAGE_SLUG = 'recogida-de-residuos';

/**
 * Contact data of the waste services (source: the leaflet «La separación de residuos empieza desde casa», Concejalía de Medio Ambiente).
 *
 * @return array<string,string>
 */
function aranda_de_duero_waste_info() {
	return array(
		'bulky_phone'    => '947 50 60 50',
		'bulky_href'     => 'tel:947506050',
		'bulky_company'  => 'Valoriza Servicios Medioambientales, S.A.',
		'office_phone'   => '947 54 63 53',
		'office_href'    => 'tel:947546353',
		'office_email'   => 'medioambiente@arandadeduero.es',
		'office_address' => 'Plaza Mayor, 13, 2.ª planta',
		'company_office' => 'C/ Santander, 2',
	);
}

/**
 * Permalink of the waste page when it is published, or '' (so nothing points to a page that does not exist yet).
 *
 * @return string
 */
function aranda_de_duero_waste_page_url() {
	return aranda_de_duero_page_url( ARANDA_DE_DUERO_WASTE_PAGE_SLUG );
}

/**
 * The days without deposit, from data/residuos/dias-sin-deposito.json, by date.
 *
 * @return array<string,string> Date «YYYY-MM-DD» => reason ('' when none is given).
 */
function aranda_de_duero_waste_ban_days() {
	$path = get_template_directory() . '/data/residuos/dias-sin-deposito.json';
	if ( ! is_readable( $path ) ) {
		return array();
	}

	// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- a file of the theme, not a URL.
	$raw  = file_get_contents( $path );
	$data = false === $raw ? null : json_decode( $raw, true );
	if ( ! is_array( $data ) || empty( $data['days'] ) || ! is_array( $data['days'] ) ) {
		return array();
	}

	$days = array();
	foreach ( $data['days'] as $day ) {
		if ( isset( $day['date'] ) && 1 === preg_match( '/^\d{4}-\d{2}-\d{2}$/', (string) $day['date'] ) ) {
			$days[ (string) $day['date'] ] = isset( $day['reason'] ) ? (string) $day['reason'] : '';
		}
	}
	ksort( $days );

	return $days;
}

/**
 * The reason why waste cannot be deposited on a day, or null when it can.
 *
 * @param string $date Day, «YYYY-MM-DD».
 * @return array{date: string, reason: string}|null
 */
function aranda_de_duero_waste_ban( $date ) {
	$days = aranda_de_duero_waste_ban_days();

	return isset( $days[ $date ] ) ? array(
		'date'   => $date,
		'reason' => $days[ $date ],
	) : null;
}

/**
 * The next days without deposit after a date.
 *
 * @param string $date  Day «YYYY-MM-DD»; only later days are returned.
 * @param int    $limit How many.
 * @return array<int,array{date: string, reason: string}>
 */
function aranda_de_duero_waste_next_bans( $date, $limit = 5 ) {
	$next = array();
	foreach ( aranda_de_duero_waste_ban_days() as $day => $reason ) {
		if ( $day > $date ) {
			$next[] = array(
				'date'   => $day,
				'reason' => $reason,
			);
		}
	}

	return array_slice( $next, 0, max( 0, (int) $limit ) );
}

/**
 * Whether there is a calendar for the year of a date. Without it nobody knows the answer, so nothing must say «SÍ».
 *
 * @param string $date Day, «YYYY-MM-DD».
 * @return bool
 */
function aranda_de_duero_waste_has_calendar( $date ) {
	foreach ( array_keys( aranda_de_duero_waste_ban_days() ) as $day ) {
		if ( substr( $day, 0, 4 ) === substr( $date, 0, 4 ) ) {
			return true;
		}
	}

	return false;
}

/**
 * The months of the calendar, from the month of a date to the last one with days, as weeks from Monday to Sunday.
 *
 * @param string $date Day, «YYYY-MM-DD».
 * @return array<string,array<int,array<int,string>>> Month «YYYY-MM» => weeks of seven days «YYYY-MM-DD» ('' outside the month).
 */
function aranda_de_duero_waste_calendar( $date ) {
	$last = substr( (string) array_key_last( aranda_de_duero_waste_ban_days() ), 0, 7 );

	$months = array();
	$first  = new DateTimeImmutable( substr( $date, 0, 7 ) . '-01' );
	while ( $first->format( 'Y-m' ) <= $last ) {
		$month = $first->format( 'Y-m' );
		$cells = array_fill( 0, (int) $first->format( 'N' ) - 1, '' );
		foreach ( range( 1, (int) $first->format( 't' ) ) as $day ) {
			$cells[] = sprintf( '%s-%02d', $month, $day );
		}
		$months[ $month ] = array_map(
			static function ( $week ) {
				return array_pad( $week, 7, '' );
			},
			array_chunk( $cells, 7 )
		);

		$first = $first->modify( '+1 month' );
	}

	return $months;
}

/**
 * A day in words, e.g. «jueves 31 de diciembre».
 *
 * @param string $date Day, «YYYY-MM-DD».
 * @return string
 */
function aranda_de_duero_waste_day_text( $date ) {
	return (string) wp_date( 'l j \d\e F', (int) strtotime( $date . ' 12:00:00' ) );
}
