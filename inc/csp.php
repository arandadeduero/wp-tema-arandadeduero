<?php
defined( 'ABSPATH' ) || exit;

/**
 * Content-Security-Policy for the public site, two headers. The strict policy goes in report-only mode: it blocks
 * nothing, the browser only reports what it would have blocked to /wp-json/aranda-de-duero/v1/csp, and the reports are
 * listed in Tools → "Avisos CSP" (third-party resources, for the GDPR). The enforced policy is a lax one that allows
 * everything the site loads today and only stops a <base> pointing to another site (see
 * aranda_de_duero_csp_enforced_policy()). The other security headers (nosniff, Referrer-Policy…) are set by the
 * hosting in Apache.
 *
 * @package Aranda_de_Duero
 */

const ARANDA_DE_DUERO_CSP_OPTION = 'aranda_de_duero_csp_reports';

// Reports are grouped by rule, blocked host and page; at most this many groups, each kept this many days.
const ARANDA_DE_DUERO_CSP_MAX_GROUPS = 300;
const ARANDA_DE_DUERO_CSP_DAYS       = 30;

/**
 * The header of the strict policy: report-only, it blocks nothing.
 *
 * @return string
 */
function aranda_de_duero_csp_header_name() {
	return 'Content-Security-Policy-Report-Only';
}

/**
 * The policy. 'unsafe-inline' because WordPress and its plugins print inline scripts and styles without a nonce. The
 * third parties are the ones the site loads: Google Analytics and Jetpack Stats (only after cookie consent, see
 * aranda_de_duero_stats_only_with_consent()), and YouTube and Google Calendar embeds. 'self' in frame-src and
 * object-src for the PDFs that the core File block embeds with <object data="…pdf">.
 *
 * @return string
 */
function aranda_de_duero_csp_policy() {
	$directives = array(
		'default-src'     => "'self'",
		'script-src'      => "'self' 'unsafe-inline' https://www.googletagmanager.com https://stats.wp.com",
		'style-src'       => "'self' 'unsafe-inline'",
		'img-src'         => "'self' data: https://*.google-analytics.com https://*.googletagmanager.com https://pixel.wp.com",
		'font-src'        => "'self' data:",
		'connect-src'     => "'self' https://*.google-analytics.com https://*.analytics.google.com https://www.googletagmanager.com",
		'frame-src'       => "'self' https://calendar.google.com https://www.youtube.com https://www.youtube-nocookie.com",
		'object-src'      => "'self'",
		'base-uri'        => "'self'",
		'form-action'     => "'self'",
		'frame-ancestors' => "'self'",
		'report-uri'      => rest_url( 'aranda-de-duero/v1/csp' ),
	);

	$policy = array();
	foreach ( $directives as $name => $value ) {
		$policy[] = $name . ' ' . $value;
	}

	return implode( '; ', $policy );
}

/**
 * The enforced policy, lax on purpose: it must not block anything the site loads now (any host over http or https,
 * data: and blob: URLs, inline code and eval, which old content and plugins use). It only forbids a <base> element
 * pointing elsewhere, which would redirect every relative link. Tighten it here once the strict policy's reports are
 * clean. No report-uri: the strict policy already reports.
 *
 * @return string
 */
function aranda_de_duero_csp_enforced_policy() {
	return "default-src * data: blob: 'unsafe-inline' 'unsafe-eval'; base-uri 'self'";
}

/**
 * Whether this request gets the policy: public pages for visitors only. Logged-in users get the admin bar and Jetpack,
 * which load from wordpress.com and use eval; with the policy enforced that would break the editors' tools, and their
 * reports would only be noise. WP Super Cache does not cache pages for logged-in users, so a cached page always has it.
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

	header( aranda_de_duero_csp_header_name() . ': ' . aranda_de_duero_csp_policy() );
	header( 'Content-Security-Policy: ' . aranda_de_duero_csp_enforced_policy() );
}
add_action( 'send_headers', 'aranda_de_duero_csp_send_header' );

/**
 * WP Super Cache only stores the headers on its own list in the cached page, and the Report-Only header is not on it:
 * without this, cached pages would go out without the policy.
 *
 * @param array<int, string> $headers Header names WP Super Cache keeps.
 * @return array<int, string>
 */
function aranda_de_duero_csp_cached_headers( $headers ) {
	$headers[] = aranda_de_duero_csp_header_name();
	$headers[] = 'Content-Security-Policy';

	return array_values( array_unique( $headers ) );
}
add_filter( 'wpsc_known_headers', 'aranda_de_duero_csp_cached_headers' );

/**
 * Turn one browser report (the "csp-report" object of report-uri) into the three things worth keeping. Nothing that
 * identifies the visitor is kept: the page goes without its query string and the blocked resource as its host only.
 *
 * @param mixed $report The decoded report.
 * @return array{directive: string, blocked: string, page: string}|null Null when it is not a usable report.
 */
function aranda_de_duero_csp_summarize( $report ) {
	if ( ! is_array( $report ) || empty( $report['csp-report'] ) || ! is_array( $report['csp-report'] ) ) {
		return null;
	}
	$r = $report['csp-report'];

	$directive = (string) ( $r['effective-directive'] ?? $r['violated-directive'] ?? '' );
	$directive = strtok( $directive, ' ' );
	if ( ! is_string( $directive ) || ! preg_match( '/^[a-z-]{3,40}$/', $directive ) ) {
		return null;
	}

	// blocked-uri is a URL, or a keyword such as "inline", "eval" or "data".
	$blocked_uri = (string) ( $r['blocked-uri'] ?? '' );
	$host        = wp_parse_url( $blocked_uri, PHP_URL_HOST );
	$blocked     = is_string( $host ) ? $host : $blocked_uri;
	$blocked     = substr( preg_replace( '/[^a-z0-9.:*-]/i', '', $blocked ), 0, 100 );

	// Only reports about our own pages: a forged report for another site is dropped.
	$document = (string) ( $r['document-uri'] ?? '' );
	if ( wp_parse_url( $document, PHP_URL_HOST ) !== wp_parse_url( home_url(), PHP_URL_HOST ) ) {
		return null;
	}

	$path = wp_parse_url( $document, PHP_URL_PATH );
	$page = is_string( $path ) ? substr( $path, 0, 200 ) : '';

	return array(
		'directive' => $directive,
		'blocked'   => '' === $blocked ? '(desconocido)' : $blocked,
		'page'      => '' === $page ? '/' : $page,
	);
}

/**
 * Add a report to the stored groups: count it, drop the groups older than ARANDA_DE_DUERO_CSP_DAYS and, when full,
 * the one seen least recently.
 *
 * @param mixed $groups  Stored groups, keyed by an id of directive, blocked and page (from get_option, so anything).
 * @param array $summary From aranda_de_duero_csp_summarize().
 * @param int   $now     Unix time.
 * @return array
 */
function aranda_de_duero_csp_add_report( $groups, $summary, $now ) {
	$groups = is_array( $groups ) ? $groups : array();
	$limit  = $now - ARANDA_DE_DUERO_CSP_DAYS * DAY_IN_SECONDS;
	$groups = array_filter(
		$groups,
		function ( $group ) use ( $limit ) {
			return is_array( $group ) && (int) ( $group['last'] ?? 0 ) >= $limit;
		}
	);

	$key = md5( $summary['directive'] . '|' . $summary['blocked'] . '|' . $summary['page'] );
	if ( isset( $groups[ $key ] ) ) {
		++$groups[ $key ]['count'];
		$groups[ $key ]['last'] = $now;
		return $groups;
	}

	if ( count( $groups ) >= ARANDA_DE_DUERO_CSP_MAX_GROUPS ) {
		uasort(
			$groups,
			function ( $a, $b ) {
				return $a['last'] <=> $b['last'];
			}
		);
		array_shift( $groups );
	}

	$groups[ $key ] = $summary + array(
		'count' => 1,
		'first' => $now,
		'last'  => $now,
	);

	return $groups;
}

/**
 * REST callback: browsers post reports here with Content-Type application/csp-report, which WordPress does not parse.
 *
 * @param WP_REST_Request $request The request.
 * @return WP_REST_Response
 */
function aranda_de_duero_csp_rest_report( $request ) {
	// Browsers send report-uri reports as application/csp-report; anything else is not a browser report.
	$type = (string) $request->get_header( 'content_type' );
	if ( ! str_starts_with( $type, 'application/csp-report' ) && ! str_starts_with( $type, 'application/json' ) ) {
		return new WP_REST_Response( null, 415 );
	}

	$body = $request->get_body();
	if ( strlen( $body ) > 8192 ) {
		return new WP_REST_Response( null, 413 );
	}

	$summary = aranda_de_duero_csp_summarize( json_decode( $body, true ) );
	if ( null === $summary ) {
		return new WP_REST_Response( null, 400 );
	}

	$groups = aranda_de_duero_csp_add_report( get_option( ARANDA_DE_DUERO_CSP_OPTION, array() ), $summary, time() );
	update_option( ARANDA_DE_DUERO_CSP_OPTION, $groups, false );

	return new WP_REST_Response( null, 204 );
}

/**
 * Register the route. Public on purpose: any visitor's browser sends the reports, so anyone can forge one. What that
 * can do is bounded: only reports about our own pages are kept, as three short sanitized strings, in at most
 * ARANDA_DE_DUERO_CSP_MAX_GROUPS rows that expire. shortcut: someone flooding it could push real reports out of the
 * list; if that happens, add a per-IP limit or a table of its own.
 */
function aranda_de_duero_csp_register_route() {
	register_rest_route(
		'aranda-de-duero/v1',
		'/csp',
		array(
			'methods'             => 'POST',
			'callback'            => 'aranda_de_duero_csp_rest_report',
			'permission_callback' => '__return_true',
		)
	);
}
add_action( 'rest_api_init', 'aranda_de_duero_csp_register_route' );

/**
 * Tools → "Avisos CSP".
 */
function aranda_de_duero_csp_admin_menu() {
	add_management_page(
		__( 'Avisos de la política de seguridad (CSP)', 'aranda-de-duero' ),
		__( 'Avisos CSP', 'aranda-de-duero' ),
		'manage_options',
		'aranda-csp',
		'aranda_de_duero_csp_admin_page'
	);
}
add_action( 'admin_menu', 'aranda_de_duero_csp_admin_menu' );

/**
 * The list of reports, most recent first.
 */
function aranda_de_duero_csp_admin_page() {
	$groups = get_option( ARANDA_DE_DUERO_CSP_OPTION, array() );
	$groups = is_array( $groups ) ? $groups : array();
	uasort(
		$groups,
		function ( $a, $b ) {
			return $b['last'] <=> $a['last'];
		}
	);
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'Avisos de la política de seguridad (CSP)', 'aranda-de-duero' ); ?></h1>
		<p>
			<?php
			printf(
				/* translators: %d: days the reports are kept. */
				esc_html__( 'Lo que los navegadores de los visitantes habrían bloqueado. La política está en modo prueba: todavía no bloquea nada. Se guardan los últimos %d días.', 'aranda-de-duero' ),
				(int) ARANDA_DE_DUERO_CSP_DAYS
			);
			?>
		</p>
		<?php if ( ! $groups ) : ?>
			<p><strong><?php esc_html_e( 'Sin avisos.', 'aranda-de-duero' ); ?></strong></p>
		<?php else : ?>
			<table class="widefat striped">
				<thead>
					<tr>
						<th scope="col"><?php esc_html_e( 'Regla', 'aranda-de-duero' ); ?></th>
						<th scope="col"><?php esc_html_e( 'Bloquearía', 'aranda-de-duero' ); ?></th>
						<th scope="col"><?php esc_html_e( 'Página', 'aranda-de-duero' ); ?></th>
						<th scope="col"><?php esc_html_e( 'Veces', 'aranda-de-duero' ); ?></th>
						<th scope="col"><?php esc_html_e( 'Última vez', 'aranda-de-duero' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<?php foreach ( $groups as $group ) : ?>
						<tr>
							<td><code><?php echo esc_html( $group['directive'] ); ?></code></td>
							<td><?php echo esc_html( $group['blocked'] ); ?></td>
							<td><a href="<?php echo esc_url( home_url( $group['page'] ) ); ?>"><?php echo esc_html( $group['page'] ); ?></a></td>
							<td><?php echo esc_html( number_format_i18n( (int) $group['count'] ) ); ?></td>
							<td><?php echo esc_html( wp_date( 'j M Y, H:i', (int) $group['last'] ) ); ?></td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		<?php endif; ?>
	</div>
	<?php
}
