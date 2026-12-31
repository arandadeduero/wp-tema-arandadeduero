<?php
defined( 'ABSPATH' ) || exit;

/**
 * Reading of the data files of the theme (data/).
 *
 * @package Aranda_de_Duero
 */

/**
 * Decoded content of a JSON file of data/, or an empty array when it is missing or is not valid.
 *
 * @param string $file Path inside data/, e.g. «farmacias/2026.json».
 * @return array<string,mixed>
 */
function aranda_de_duero_read_data( $file ) {
	static $decoded = array(); // A page asks for the same file several times.

	$path = get_template_directory() . '/data/' . $file;
	if ( isset( $decoded[ $path ] ) ) {
		return $decoded[ $path ];
	}

	// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- a file of the theme, not a URL.
	$raw  = is_readable( $path ) ? file_get_contents( $path ) : false;
	$data = false === $raw ? null : json_decode( $raw, true );
	if ( ! is_array( $data ) ) {
		return array();
	}

	$decoded[ $path ] = $data;

	return $data;
}
