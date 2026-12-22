<?php
defined( 'ABSPATH' ) || exit;

/**
 * Content-Security-Policy for the public site. The other security headers (nosniff, Referrer-Policy…) are set by the
 * hosting in Apache.
 *
 * @package Aranda_de_Duero
 */

/**
 * The policy, lax on purpose: it must not block anything the site loads now (any host over http or https, data: and
 * blob: URLs, inline code and eval, which old content and plugins use). It only forbids a <base> element pointing
 * elsewhere, which would redirect every relative link.
 *
 * @return string
 */
function aranda_de_duero_csp_policy() {
	return "default-src * data: blob: 'unsafe-inline' 'unsafe-eval'; base-uri 'self'";
}

/**
 * Whether this request gets the policy: public pages for visitors only, so it can never break the editors' tools (admin
 * bar, Jetpack). WP Super Cache does not cache pages for logged-in users, so a cached page always has it.
 *
 * @return bool
 */
function aranda_de_duero_csp_applies() {
	return ! is_admin() && ! is_user_logged_in();
}

/**
 * Send the header on the public pages. send_headers does not run for wp-admin, wp-login.php or the REST API.
 */
function aranda_de_duero_csp_send_header() {
	if ( ! aranda_de_duero_csp_applies() || headers_sent() ) {
		return;
	}

	header( 'Content-Security-Policy: ' . aranda_de_duero_csp_policy() );
}
add_action( 'send_headers', 'aranda_de_duero_csp_send_header' );
