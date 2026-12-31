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
 * Days before 31 December on which the reminder to load next year's calendar is sent, while the file is still missing.
 *
 * @return int[]
 */
function aranda_de_duero_pharmacy_reminder_days() {
	return array( 15, 10, 5 );
}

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
 * Decoded content of a file of data/farmacias/, or null when it is missing or is not valid JSON.
 *
 * @param string $file File name, e.g. «2026.json».
 * @return array<string,mixed>|null
 */
function aranda_de_duero_pharmacy_read_json( $file ) {
	static $decoded = array(); // The page asks for the same files ~15 times per view.

	$path = get_template_directory() . '/data/farmacias/' . $file;
	if ( isset( $decoded[ $path ] ) ) {
		return $decoded[ $path ];
	}
	if ( ! is_readable( $path ) ) {
		return null;
	}

	// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- a file of the theme, not a URL.
	$raw = file_get_contents( $path );
	if ( false === $raw ) {
		return null;
	}

	$data = json_decode( $raw, true );
	if ( ! is_array( $data ) ) {
		return null;
	}

	$decoded[ $path ] = $data;

	return $data;
}

/**
 * The pharmacies by id.
 *
 * @return array<int,array<string,mixed>>
 */
function aranda_de_duero_pharmacy_catalog() {
	$data = aranda_de_duero_pharmacy_read_json( 'catalogo.json' );
	if ( null === $data || empty( $data['pharmacies'] ) || ! is_array( $data['pharmacies'] ) ) {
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
	$data = aranda_de_duero_pharmacy_read_json( (int) $year . '.json' );
	if ( null === $data || empty( $data['schedule'] ) || ! is_array( $data['schedule'] ) ) {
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

/**
 * Days from a date to the 31 December of its year (0 on 31 December itself).
 *
 * @param string $today Day, «YYYY-MM-DD».
 * @return int
 */
function aranda_de_duero_pharmacy_days_to_year_end( $today ) {
	$day = date_create_immutable( $today );
	if ( false === $day ) {
		return 0;
	}

	$end = date_create_immutable( $day->format( 'Y' ) . '-12-31' );

	return false === $end ? 0 : (int) $day->diff( $end )->days;
}

/**
 * The reminder days that are due: those not sent yet, when the next year's calendar is still missing.
 *
 * Several can be due at once if the site had no visit for a few days (the cron only runs with visits); they are returned together
 * so that one e-mail goes out, not one per day.
 *
 * @param string $today         Today, «YYYY-MM-DD».
 * @param bool   $next_year_has Whether next year's file already exists.
 * @param int[]  $sent          Reminder days already sent this year.
 * @return int[]
 */
function aranda_de_duero_pharmacy_reminders_due( $today, $next_year_has, $sent ) {
	if ( $next_year_has ) {
		return array();
	}

	$days_left = aranda_de_duero_pharmacy_days_to_year_end( $today );

	$due = array();
	foreach ( aranda_de_duero_pharmacy_reminder_days() as $threshold ) {
		if ( $days_left <= $threshold && ! in_array( $threshold, $sent, true ) ) {
			$due[] = $threshold;
		}
	}

	return $due;
}

/**
 * E-mail asking to load next year's calendar, sent from the daily check.
 *
 * @param int $year      Year being closed.
 * @param int $days_left Days until 31 December.
 * @return array{subject: string, message: string}
 */
function aranda_de_duero_pharmacy_reminder_mail( $year, $days_left ) {
	$next = $year + 1;

	return array(
		'subject' => sprintf(
			/* translators: 1: days left, 2: next year. */
			_n(
				'Farmacias de guardia: falta %1$d día para cargar el calendario de %2$d',
				'Farmacias de guardia: faltan %1$d días para cargar el calendario de %2$d',
				$days_left,
				'aranda-de-duero'
			),
			$days_left,
			$next
		),
		'message' => sprintf(
			/* translators: 1: next year, 2: current year. */
			__(
				"La web del Ayuntamiento no tiene todavía el calendario de farmacias de guardia de %1\$d, y el de %2\$d termina el 31 de diciembre.\n\nPara que la página «Farmacias de guardia» siga funcionando:\n\n1. Conseguir el calendario %1\$d del Colegio Oficial de Farmacéuticos de Burgos (https://www.cofburgos.es), zona farmacéutica de Aranda de Duero.\n2. Crear en el repositorio del tema el fichero data/farmacias/%1\$d.json con el mismo formato que data/farmacias/%2\$d.json (una entrada por día, con su fecha y el número de la farmacia).\n3. Subir el tema completo a WordPress (npm run release).\n\nSi la farmacia de un día no está clara en el documento, anotar esa fecha en meta.lowConfidenceDates y la web avisará de que se confirme con el Colegio.\n\nEste aviso se repite a los 15, 10 y 5 días del 31 de diciembre mientras no exista el fichero.",
				'aranda-de-duero'
			),
			$next,
			$year
		),
	);
}

/**
 * Daily check: e-mail the reminder when next year's calendar is missing close to 31 December.
 *
 * Marked as sent only when the e-mail went out, so a failed delivery is tried again on the next run.
 */
function aranda_de_duero_pharmacy_reminder_check() {
	$today = current_time( 'Y-m-d' );
	$year  = (int) substr( $today, 0, 4 );

	$sent_all = get_option( 'aranda_pharmacy_reminders_sent', array() );
	$sent_all = is_array( $sent_all ) ? $sent_all : array();
	$sent     = isset( $sent_all[ $year ] ) && is_array( $sent_all[ $year ] ) ? $sent_all[ $year ] : array();

	$next_year = aranda_de_duero_pharmacy_guard_year( $year + 1 );
	$due       = aranda_de_duero_pharmacy_reminders_due( $today, null !== $next_year, $sent );
	if ( array() === $due ) {
		return;
	}

	$mail = aranda_de_duero_pharmacy_reminder_mail( $year, aranda_de_duero_pharmacy_days_to_year_end( $today ) );

	if ( wp_mail( aranda_de_duero_reminder_recipients(), $mail['subject'], $mail['message'] ) ) {
		$sent_all[ $year ] = array_values( array_unique( array_merge( $sent, $due ) ) );
		update_option( 'aranda_pharmacy_reminders_sent', $sent_all, false );
	} else {
		error_log( 'aranda-de-duero: wp_mail() no pudo enviar el aviso del calendario de farmacias; se reintenta mañana.' ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log -- the only trace of a failed reminder.
	}
}
add_action( 'aranda_de_duero_pharmacy_reminder', 'aranda_de_duero_pharmacy_reminder_check' );

/**
 * Schedule the daily check (WP-Cron runs it with the first visit after it is due).
 */
function aranda_de_duero_pharmacy_schedule_reminder() {
	if ( ! wp_next_scheduled( 'aranda_de_duero_pharmacy_reminder' ) ) {
		wp_schedule_event( time(), 'daily', 'aranda_de_duero_pharmacy_reminder' );
	}
}
add_action( 'init', 'aranda_de_duero_pharmacy_schedule_reminder' );
