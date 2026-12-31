<?php
defined( 'ABSPATH' ) || exit;

/**
 * Functions which enhance the theme by hooking into WordPress
 *
 * @package Aranda_de_Duero
 */

/**
 * Adds custom classes to the array of body classes.
 *
 * @param array $classes Classes for the body element.
 * @return array
 */
function aranda_de_duero_body_classes( $classes ) {
	// Adds a class of hfeed to non-singular pages.
	if ( ! is_singular() ) {
		$classes[] = 'hfeed';
	}

	// Adds a class of no-sidebar when no sidebar is active for the current context.
	$sidebar_ids = array(
		'sidebar-1',
		'sidebar-villa',
		'sidebar-noticias',
		'sidebar-tramites',
		'sidebar-actualidad',
		'sidebar-servicios',
	);

	$any_active = false;
	foreach ( $sidebar_ids as $sidebar_id ) {
		if ( is_active_sidebar( $sidebar_id ) ) {
			$any_active = true;
			break;
		}
	}

	if ( ! $any_active ) {
		$classes[] = 'no-sidebar';
	}

	return $classes;
}
add_filter( 'body_class', 'aranda_de_duero_body_classes' );

/**
 * Add a pingback url auto-discovery header for single posts, pages, or attachments.
 */
function aranda_de_duero_pingback_header() {
	if ( is_singular() && pings_open() ) {
		printf( '<link rel="pingback" href="%s">', esc_url( get_bloginfo( 'pingback_url' ) ) );
	}
}
add_action( 'wp_head', 'aranda_de_duero_pingback_header' );

/**
 * Text announced to screen readers for links that open in a new tab.
 *
 * @return string
 */
function aranda_de_duero_new_tab_text() {
	return __( '(se abre en una nueva pestaña)', 'aranda-de-duero' );
}

/**
 * Print a visually hidden notice for links that open in a new tab (WCAG 3.2.5 / G201).
 */
function aranda_de_duero_the_new_tab_notice() {
	echo '<span class="screen-reader-text"> ' . esc_html( aranda_de_duero_new_tab_text() ) . '</span>';
}

/**
 * My Calendar widgets that list events (not the calendar itself).
 *
 * @return string[] Widget id bases.
 */
function aranda_de_duero_events_list_widgets() {
	return array(
		'my_calendar_upcoming_widget',
		'my_calendar_today_widget',
	);
}

/**
 * Don't print event-list widgets in sidebars.
 *
 * Upcoming events are shown only on the home page (its agenda section, see
 * page-home.php) and the calendar lives on the Agenda page content. Editors had
 * the "Upcoming events" widget in the Ayuntamiento sidebar, so it appeared on
 * every page using that template. Hiding it at render time leaves the saved
 * widget settings untouched and doesn't affect the Widgets admin screen.
 *
 * Return true from the `aranda_de_duero_show_events_widgets` filter to show them.
 *
 * @param array<string, mixed>|false $instance Widget settings.
 * @param WP_Widget                  $widget   Widget being displayed.
 * @return array<string, mixed>|false False stops the widget from being printed.
 */
function aranda_de_duero_hide_events_widgets( $instance, $widget ) {
	if ( ! in_array( $widget->id_base, aranda_de_duero_events_list_widgets(), true ) ) {
		return $instance;
	}

	return apply_filters( 'aranda_de_duero_show_events_widgets', false ) ? $instance : false;
}
add_filter( 'widget_display_callback', 'aranda_de_duero_hide_events_widgets', 10, 2 );

/**
 * Give menu links without a URL an href so keyboard users can reach them.
 *
 * A custom-link menu item with an empty URL (such as a section header that only opens
 * a submenu) prints an <a> with no href, which browsers don't make focusable. Other
 * header items already use "#", so this just makes the rest consistent.
 *
 * @param array<string, string> $atts Link attributes.
 * @return array<string, string>
 */
function aranda_de_duero_menu_link_href( $atts ) {
	if ( empty( $atts['href'] ) ) {
		$atts['href'] = '#';
	}

	return $atts;
}
add_filter( 'nav_menu_link_attributes', 'aranda_de_duero_menu_link_href' );

/**
 * Contact data shown in the top bar of the header and in the footer, so both always agree.
 *
 * @return array{phone: string, phone_href: string, hours: string, appointment_url: string, transparency_url: string, sede_url: string}
 */
function aranda_de_duero_contact_info() {
	$info = array(
		'phone'            => '947 500 100',
		'phone_href'       => 'tel:947500100',
		'hours'            => 'Lunes a viernes: 9:00 - 14:00',
		'appointment_url'  => 'https://citaprevia.arandadeduero.es/',
		'transparency_url' => 'https://transparencia.arandadeduero.es/',
		'sede_url'         => 'https://sede.arandadeduero.es/',
	);

	return apply_filters( 'aranda_de_duero_contact_info', $info );
}

/**
 * Where an address of this site that only exists as «transparency» must lead: the transparency portal, which is the only place for it.
 *
 * @param string $path Path of the request, with or without slashes.
 * @return string Portal address, or '' when the path is not one of those.
 */
function aranda_de_duero_transparency_redirect_target( $path ) {
	$info = aranda_de_duero_contact_info();

	return in_array( trim( (string) $path, '/' ), array( 'transparencia', 'portal-de-transparencia' ), true ) ? $info['transparency_url'] : '';
}

/**
 * Where an old post or page of this site that was replaced must lead: the page that replaced it (by slug, only while it is published) or
 * the full address of another site, or '' when the path is not one of those.
 *
 * @param string $path Path of the request, with or without slashes.
 * @return string
 */
function aranda_de_duero_replaced_post_redirect_target( $path ) {
	$replaced = array(
		// Second copy of the ordinances list (post 1506, unpublished 2026-11-10); the first copy's address is now the page itself.
		'listado-completo-ordenanzas-fiscales-vigentes-3'        => 'listado-completo-ordenanzas-fiscales-vigentes',
		// The PMUS post (24667, unpublished 2026-11-10): the plan has its own site, with the same volumes.
		'plan-de-movilidad-urbana-sostenible-de-aranda-de-duero' => 'https://pmus.arandadeduero.es/',
		// The two ITE index posts (4399 and 28576, unpublished 2026-11-10), replaced by the ITE page.
		'i-t-e-inspeccion-tecnica-edificios'                     => 'inspeccion-tecnica-de-edificios',
		'i-t-e-inspeccion-tecnica-edificios-2'                   => 'inspeccion-tecnica-de-edificios',
		// Out-of-date posts unpublished 2026-11-10: urban buses (2016) and the COVID-time contact phones (2020).
		'autobuses-urbanos-destinos-horarios-y-tarifas'          => 'https://www.arandadeduero.es/servicios/transporte-urbano/',
		'ayuntamiento-telefonos-de-contacto'                     => 'informacion-de-concejalias',
		// The old «perfil del contratante» page (12319, unpublished 2026-11-10: buttons without links, a repealed law), now the
		// Ayuntamiento's contracting site.
		'perfil-del-contratante'                                 => 'https://contratos.arandadeduero.es/',
		// The page with two frequent questions, one of them unusable (unpublished 2026-12-29): those of the electronic office.
		'preguntas-mas-frecuentes'                               => aranda_de_duero_sede_url( '/sta/CarpetaPublic/doEvent?APP_CODE=STA&PAGE_CODE=PTS2_FAQS' ),
		// The «Trámites» page (12359, unpublished 2026-12-31): the catalogue of the electronic office.
		'tramites'                                               => aranda_de_duero_catalog_url(),
		// Procedure sheet with nothing but the name of the fee (12209, unpublished 2026-12-29), merged into the one it belongs to.
		'tramite/tasa-ocupacion-de-terrenos-con-materiales-construccion' => home_url( '/servicios/ocupacion-de-la-via-publica/' ),
	);
	$path     = trim( (string) $path, '/' );
	if ( ! isset( $replaced[ $path ] ) ) {
		return '';
	}

	return str_starts_with( $replaced[ $path ], 'https://' ) ? $replaced[ $path ] : aranda_de_duero_page_url( $replaced[ $path ] );
}

/**
 * Old addresses that no longer exist as pages, sent (301) to where they live now: /transparencia/ to the portal, /omic/ to the
 * «OMIC» service, old posts to the pages that replaced them. Only on a 404, so a page created later with one of those slugs wins.
 */
function aranda_de_duero_redirect_old_paths() {
	if ( ! isset( $_SERVER['REQUEST_URI'] ) ) {
		return;
	}

	$path = (string) wp_parse_url( esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ) ), PHP_URL_PATH );
	// The «Trámites» no longer exist, but WordPress may answer their addresses with an attachment that has the same slug.
	$is_procedure = 1 === preg_match( '#^/(categoria_)?tramite(/|$)#', $path );
	if ( ! is_404() && ! $is_procedure ) {
		return;
	}

	$target = aranda_de_duero_transparency_redirect_target( $path );
	if ( '' === $target ) {
		$target = aranda_de_duero_omic_page_redirect_target( $path );
	}
	if ( '' === $target ) {
		$target = aranda_de_duero_replaced_post_redirect_target( $path );
	}
	if ( '' === $target ) {
		$target = aranda_de_duero_moved_procedure_redirect_target( $path );
	}
	if ( '' !== $target ) {
		wp_redirect( $target, 301 ); // phpcs:ignore WordPress.Security.SafeRedirect.wp_redirect_wp_redirect -- fixed addresses of the theme, not user input.
		exit;
	}
}
// Before redirect_canonical() (10), which guesses a similar address: /tramites/ would lead to /tramites-por-situaciones/.
add_action( 'template_redirect', 'aranda_de_duero_redirect_old_paths', 9 );

/**
 * URL of the internal reporting channel (Ley 2/2023), or '' if none is configured.
 *
 * The link in the footer only appears once an editor sets the URL in the Customizer, so
 * the site never points to a page that doesn't exist yet.
 *
 * @return string
 */
function aranda_de_duero_whistleblower_url() {
	return esc_url_raw( (string) get_theme_mod( 'aranda_de_duero_whistleblower_url', '' ) );
}

/**
 * Spanish for the My Calendar strings the plugin still ships in English.
 *
 * Only strings with no translation yet are touched, so a future translation from the plugin wins.
 *
 * @param string $translation Translated text.
 * @param string $text        Original text.
 * @return string
 */
function aranda_de_duero_my_calendar_strings( $translation, $text ) {
	$overrides = array(
		'Clear Filters' => 'Quitar filtros',
		'Filter %s'     => 'Filtrar %s',
	);

	if ( $translation === $text && isset( $overrides[ $text ] ) ) {
		return $overrides[ $text ];
	}

	return $translation;
}
add_filter( 'gettext_my-calendar', 'aranda_de_duero_my_calendar_strings', 10, 2 );

/**
 * Twelve entries per page in archives (three cards per row), instead of the global reading setting.
 *
 * The archives of a concejalía or tema list only posts, 25 per page. It is set on the main query so that WordPress answers 404
 * to a page number past the last one.
 *
 * @param WP_Query $query The query being built.
 */
function aranda_de_duero_archive_page_size( $query ) {
	if ( ! is_admin() && $query->is_main_query() && $query->is_archive() ) {
		$query->set( 'posts_per_page', 12 );

		if ( $query->is_tax( array( 'concejalia', 'tema' ) ) && ! $query->is_feed() ) {
			$query->set( 'post_type', 'post' );
			$query->set( 'posts_per_page', 25 );
		}
	}
}
add_action( 'pre_get_posts', 'aranda_de_duero_archive_page_size' );

/**
 * Permalink of a published page by its slug (path), or '' when there is no such page.
 *
 * Pages are found by slug, not by title: an editor can retitle a page without breaking the links that point to it.
 *
 * @param string $path      Slug or path of the page, as in get_page_by_path().
 * @param string $post_type Post type to look in («servicio-municipal» for a service).
 * @return string
 */
function aranda_de_duero_page_url( $path, $post_type = 'page' ) {
	$page = get_page_by_path( $path, OBJECT, $post_type );

	return ( $page instanceof WP_Post && 'publish' === $page->post_status ) ? (string) get_permalink( $page ) : '';
}

/**
 * Value of an Advanced Custom Fields field, or '' when the plugin is not active.
 *
 * ACF is a plugin: calling get_field() while it is deactivated is a fatal error on every page that reads a field.
 *
 * @param string $name   Field name.
 * @param mixed  $source Post, term or ACF object id; the current post when omitted.
 * @return mixed
 */
function aranda_de_duero_field( $name, $source = false ) {
	if ( ! function_exists( 'get_field' ) ) {
		return '';
	}

	return get_field( $name, $source );
}

/**
 * Old widgets and posts use [video src="https://www.youtube.com/watch?v=…"]: WordPress then plays it with MediaElement,
 * which loads YouTube's script into our page. Show the privacy-enhanced YouTube player in an iframe instead, as the
 * block editor does: no YouTube script on our page, and the policy already allows that frame.
 *
 * @param string $html Output so far (empty unless another filter answered).
 * @param array  $attr Shortcode attributes.
 * @return string
 */
function aranda_de_duero_youtube_video_shortcode( $html, $attr ) {
	if ( '' !== $html ) {
		return $html;
	}

	$id = '';
	foreach ( array( 'src', 'mp4', 'm4v', 'webm', 'ogv', 'flv' ) as $key ) {
		if ( ! empty( $attr[ $key ] ) && preg_match( '#(?:youtube\.com/(?:watch\?(?:.*&)?v=|embed/|shorts/)|youtu\.be/)([A-Za-z0-9_-]{11})#', (string) $attr[ $key ], $m ) ) {
			$id = $m[1];
			break;
		}
	}
	if ( '' === $id ) {
		return $html;
	}

	return sprintf(
		'<div class="video-embed"><iframe src="%s" title="%s" loading="lazy" allow="accelerometer; encrypted-media; gyroscope; picture-in-picture; web-share" referrerpolicy="strict-origin-when-cross-origin" allowfullscreen></iframe></div>',
		esc_url( 'https://www.youtube-nocookie.com/embed/' . $id ),
		esc_attr__( 'Vídeo de YouTube', 'aranda-de-duero' )
	);
}
add_filter( 'wp_video_shortcode_override', 'aranda_de_duero_youtube_video_shortcode', 10, 2 );

/**
 * Whether the current post is more than 2 years old.
 *
 * It counts from the publication: bulk edits (the reclassification of 2026) changed the modification date of all the news.
 *
 * @return bool
 */
function aranda_de_duero_is_post_old() {
	$date = get_the_date( 'U' );
	// phpcs:ignore WordPress.DateTime.CurrentTimeTimestamp.Requested -- intentional: get_the_date('U') is likewise a site-local-time value read as a timestamp, so the two stay consistent with each other.
	$now = current_time( 'U' );

	return ( $now - $date ) > 2 * 365.25 * DAY_IN_SECONDS;
}
