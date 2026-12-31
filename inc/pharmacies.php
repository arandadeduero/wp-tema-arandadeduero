<?php
defined( 'ABSPATH' ) || exit;

/**
 * Duty pharmacies of Aranda de Duero.
 *
 * The data are plain files in data/farmacias/ (source: Colegio Oficial de Farmacéuticos de Burgos): `catalogo.json` has the
 * twelve pharmacies and `<year>.json` has the pharmacy on duty each day of that year. A new year is a new file; no PHP changes.
 * Copied from the city API data (api-ciudad) while that API is not public.
 *
 * @package Aranda_de_Duero
 */

/**
 * Time of day at which the guard passes from one pharmacy to the next, in minutes after midnight: the guard of a calendar day
 * runs from 9:50 to 9:50 of the next day (Ayuntamiento, 2026-10-25).
 *
 * @return int
 */
function aranda_de_duero_pharmacy_guard_change_minutes() {
	return 9 * 60 + 50;
}

/**
 * The calendar day whose guard is in force at a moment: before the change time it is still the guard of the day before.
 *
 * @param string $now Moment in the site time zone, «YYYY-MM-DD HH:MM:SS».
 * @return string Day, «YYYY-MM-DD».
 */
function aranda_de_duero_pharmacy_guard_day( $now ) {
	$moment = date_create_immutable( $now );
	if ( false === $moment ) {
		return substr( (string) $now, 0, 10 );
	}

	return $moment->modify( '-' . aranda_de_duero_pharmacy_guard_change_minutes() . ' minutes' )->format( 'Y-m-d' );
}

/**
 * The pharmacies by id.
 *
 * @return array<int,array<string,mixed>>
 */
function aranda_de_duero_pharmacy_catalog() {
	$data = aranda_de_duero_read_data( 'farmacias/catalogo.json' );
	if ( empty( $data['pharmacies'] ) || ! is_array( $data['pharmacies'] ) ) {
		return array();
	}

	$catalog = array();
	foreach ( $data['pharmacies'] as $pharmacy ) {
		if ( isset( $pharmacy['id'] ) ) {
			$catalog[ (int) $pharmacy['id'] ] = $pharmacy;
		}
	}

	return $catalog;
}

/**
 * The duty calendar of a year, or null when that year's file is missing or empty.
 *
 * @param int $year Year.
 * @return array{schedule: array<string,int>, low_confidence: array<string,int>}|null Pharmacy id by date, and the dates the source
 *                                                                                    is not sure about (as keys).
 */
function aranda_de_duero_pharmacy_guard_year( $year ) {
	$data = aranda_de_duero_read_data( 'farmacias/' . (int) $year . '.json' );
	if ( empty( $data['schedule'] ) || ! is_array( $data['schedule'] ) ) {
		return null;
	}

	$schedule = array();
	foreach ( $data['schedule'] as $entry ) {
		if ( isset( $entry['date'], $entry['pharmacyId'] ) ) {
			$schedule[ (string) $entry['date'] ] = (int) $entry['pharmacyId'];
		}
	}

	$low = array();
	if ( isset( $data['meta']['lowConfidenceDates'] ) && is_array( $data['meta']['lowConfidenceDates'] ) ) {
		$low = array_flip( array_map( 'strval', $data['meta']['lowConfidenceDates'] ) );
	}

	return array(
		'schedule'       => $schedule,
		'low_confidence' => $low,
	);
}

/**
 * The pharmacy on duty on a day.
 *
 * @param string $date Day, «YYYY-MM-DD».
 * @return array{date: string, pharmacy: array<string,mixed>, low_confidence: bool}|null Null when there is no calendar for that
 *                                                                                      year or the day is not in it.
 */
function aranda_de_duero_pharmacy_guard_for_date( $date ) {
	if ( 1 !== preg_match( '/^\d{4}-\d{2}-\d{2}$/', $date ) ) {
		return null;
	}

	$year = aranda_de_duero_pharmacy_guard_year( (int) substr( $date, 0, 4 ) );
	if ( null === $year || ! isset( $year['schedule'][ $date ] ) ) {
		return null;
	}

	$catalog = aranda_de_duero_pharmacy_catalog();
	$id      = $year['schedule'][ $date ];
	if ( ! isset( $catalog[ $id ] ) ) {
		return null;
	}

	return array(
		'date'           => $date,
		'pharmacy'       => $catalog[ $id ],
		'low_confidence' => isset( $year['low_confidence'][ $date ] ),
	);
}

/**
 * The pharmacies on duty on the days after a date (the days without data are left out).
 *
 * @param string $from Day before the first one wanted, «YYYY-MM-DD».
 * @param int    $days How many days to look at.
 * @return array<int,array{date: string, pharmacy: array<string,mixed>, low_confidence: bool}>
 */
function aranda_de_duero_pharmacy_guard_after( $from, $days ) {
	$start = date_create_immutable( $from );
	if ( false === $start ) {
		return array();
	}

	$list = array();
	for ( $i = 1; $i <= $days; $i++ ) {
		$entry = aranda_de_duero_pharmacy_guard_for_date( $start->modify( '+' . $i . ' day' )->format( 'Y-m-d' ) );
		if ( null !== $entry ) {
			$list[] = $entry;
		}
	}

	return $list;
}

/**
 * A Spanish phone number in groups of three digits («947 500 269»); anything else is returned as it is.
 *
 * @param string $phone Phone number.
 * @return string
 */
function aranda_de_duero_pharmacy_phone( $phone ) {
	$phone = (string) $phone;

	return 1 === preg_match( '/^\d{9}$/', $phone ) ? trim( chunk_split( $phone, 3, ' ' ) ) : $phone;
}

/**
 * Links that open a pharmacy in Google Maps and in Apple Maps.
 *
 * With coordinates checked against the pharmacy's own point in OpenStreetMap (precision «poi» or «house») they drop a pin on
 * it; otherwise they search by address, because a street-level coordinate could land on another house.
 *
 * @param array<string,mixed> $pharmacy Pharmacy of the catalogue.
 * @return array<int,array{label: string, url: string}>
 */
function aranda_de_duero_pharmacy_map_links( $pharmacy ) {
	$precision = isset( $pharmacy['geocode']['precision'] ) ? $pharmacy['geocode']['precision'] : '';
	if ( in_array( $precision, array( 'poi', 'house' ), true ) && isset( $pharmacy['location']['latitude'], $pharmacy['location']['longitude'] ) ) {
		$point = (float) $pharmacy['location']['latitude'] . ',' . (float) $pharmacy['location']['longitude'];
		$name  = rawurlencode( 'Farmacia ' . ( isset( $pharmacy['name'] ) ? $pharmacy['name'] : '' ) );

		return array(
			array(
				'label' => 'Google Maps',
				'url'   => 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode( $point ),
			),
			array(
				'label' => 'Apple Maps',
				'url'   => 'https://maps.apple.com/?ll=' . $point . '&q=' . $name,
			),
		);
	}

	$parts = array();
	foreach ( array( 'address', 'postalCode', 'city' ) as $key ) {
		if ( ! empty( $pharmacy[ $key ] ) ) {
			$parts[] = (string) $pharmacy[ $key ];
		}
	}
	if ( array() === $parts ) {
		return array();
	}

	$place = rawurlencode( implode( ', ', $parts ) );

	return array(
		array(
			'label' => 'Google Maps',
			'url'   => 'https://www.google.com/maps/search/?api=1&query=' . $place,
		),
		array(
			'label' => 'Apple Maps',
			'url'   => 'https://maps.apple.com/?q=' . $place,
		),
	);
}

/**
 * Whether a browser runs on an Apple device (Mac, iPhone, iPad, iPod), where Apple Maps is the natural map.
 *
 * @param string $user_agent User-Agent header.
 * @return bool
 */
function aranda_de_duero_is_apple_device( $user_agent ) {
	return 1 === preg_match( '/iPhone|iPad|iPod|Macintosh|Mac OS X/i', (string) $user_agent );
}

/**
 * The one map link for a pharmacy: Google Maps, or Apple Maps on an Apple device.
 *
 * It is chosen on the server from the User-Agent, so it only works on /farmacia-de-guardia/, which the page
 * cache leaves out; a cached page passes an empty User-Agent and always gets Google Maps.
 *
 * @param array<string,mixed> $pharmacy   Pharmacy of the catalogue.
 * @param string|null         $user_agent User-Agent; the one of the request when omitted.
 * @return array{label: string, url: string, icon: string}|null Null when the pharmacy has no address.
 */
function aranda_de_duero_pharmacy_map_link( $pharmacy, $user_agent = null ) {
	$links = aranda_de_duero_pharmacy_map_links( $pharmacy );
	if ( array() === $links ) {
		return null;
	}

	if ( null === $user_agent ) {
		$user_agent = isset( $_SERVER['HTTP_USER_AGENT'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) ) : '';
	}

	$apple = aranda_de_duero_is_apple_device( $user_agent );

	return array(
		'label' => $links[ $apple ? 1 : 0 ]['label'],
		'url'   => $links[ $apple ? 1 : 0 ]['url'],
		'icon'  => $apple ? 'aranda-de-duero/location-arrow' : 'aranda-de-duero/location-dot',
	);
}
