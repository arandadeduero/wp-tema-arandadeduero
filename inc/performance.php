<?php
defined( 'ABSPATH' ) || exit;

/**
 * Front-end performance and privacy tweaks: drop third-party requests the
 * site doesn't need.
 *
 * @package Aranda_de_Duero
 */

/**
 * Stop WordPress from loading its emoji script and styles.
 *
 * Besides two extra requests, the script swaps every emoji in the page for an
 * <img> fetched from s.w.org (a third party), even though browsers render
 * emoji natively. The agenda, byline and press-note pages all use emoji.
 */
function aranda_de_duero_disable_emojis() {
	remove_action( 'wp_head', 'print_emoji_detection_script', 7 );
	remove_action( 'admin_print_scripts', 'print_emoji_detection_script' );
	remove_action( 'embed_head', 'print_emoji_detection_script' );

	// Emoji styles: print_emoji_styles() was replaced by wp_enqueue_emoji_styles() in WP 6.4.
	remove_action( 'wp_print_styles', 'print_emoji_styles' );
	remove_action( 'admin_print_styles', 'print_emoji_styles' );
	remove_action( 'wp_enqueue_scripts', 'wp_enqueue_emoji_styles' );
	remove_action( 'admin_enqueue_scripts', 'wp_enqueue_emoji_styles' );

	remove_filter( 'the_content_feed', 'wp_staticize_emoji' );
	remove_filter( 'comment_text_rss', 'wp_staticize_emoji' );
	remove_filter( 'wp_mail', 'wp_staticize_emoji_for_email' );

	add_filter( 'emoji_svg_url', '__return_false' );
	add_filter( 'tiny_mce_plugins', 'aranda_de_duero_remove_tinymce_emoji' );
}
add_action( 'init', 'aranda_de_duero_disable_emojis' );

/**
 * Remove the emoji plugin from the classic editor.
 *
 * @param mixed $plugins TinyMCE plugin list.
 * @return array<int|string, string>
 */
function aranda_de_duero_remove_tinymce_emoji( $plugins ) {
	return is_array( $plugins ) ? array_diff( $plugins, array( 'wpemoji' ) ) : array();
}

/**
 * Handles of the stylesheets the Font Awesome plugin prints on the front end.
 *
 * The theme draws its icons as inline SVG (inc/icons.php) and none of the
 * pages checked use Font Awesome classes, yet the plugin loads its CSS from
 * use.fontawesome.com (a third party) on every page.
 *
 * @return string[]
 */
function aranda_de_duero_font_awesome_handles() {
	return array(
		'font-awesome-official',
		'font-awesome-official-v4shim',
		'font-awesome-svg-styles',
	);
}

/**
 * Dequeue the Font Awesome plugin styles on the front end.
 *
 * Return false from the `aranda_de_duero_dequeue_font_awesome` filter if
 * content starts using Font Awesome classes.
 */
function aranda_de_duero_dequeue_font_awesome() {
	if ( ! apply_filters( 'aranda_de_duero_dequeue_font_awesome', true ) ) {
		return;
	}

	foreach ( aranda_de_duero_font_awesome_handles() as $handle ) {
		wp_dequeue_style( $handle );
		wp_deregister_style( $handle );
	}
}
// After the plugin has enqueued its styles (default priority 10).
add_action( 'wp_enqueue_scripts', 'aranda_de_duero_dequeue_font_awesome', 100 );

/**
 * Drop the dns-prefetch hint for use.fontawesome.com when its CSS is gone.
 *
 * @param array<int, mixed> $urls          URLs to print for resource hints.
 * @param string            $relation_type The relation type the URLs are printed for.
 * @return array<int, mixed>
 */
function aranda_de_duero_drop_font_awesome_hint( $urls, $relation_type ) {
	if ( 'dns-prefetch' !== $relation_type || ! apply_filters( 'aranda_de_duero_dequeue_font_awesome', true ) ) {
		return $urls;
	}

	return array_values(
		array_filter(
			(array) $urls,
			function ( $url ) {
				$host = is_array( $url ) ? ( $url['href'] ?? '' ) : (string) $url;
				return ! str_contains( $host, 'use.fontawesome.com' );
			}
		)
	);
}
add_filter( 'wp_resource_hints', 'aranda_de_duero_drop_font_awesome_hint', 10, 2 );

/**
 * Jetpack Stats sends each visitor's IP to stats.wp.com (Automattic, USA). Like Google Analytics, it only loads once the
 * visitor accepts third-party cookies in GDPR Cookie Compliance; without that plugin, never. The page where they accept
 * is not counted: the check runs on the server, so it applies from the next page on.
 */
function aranda_de_duero_stats_only_with_consent() {
	if ( function_exists( 'gdpr_cookie_is_accepted' ) && gdpr_cookie_is_accepted( 'thirdparty' ) ) {
		return;
	}

	wp_dequeue_script( 'jetpack-stats' );
}
add_action( 'wp_print_scripts', 'aranda_de_duero_stats_only_with_consent', 1 );
add_action( 'wp_print_footer_scripts', 'aranda_de_duero_stats_only_with_consent', 1 );

/**
 * Transparent 1x1 GIF used as a stand-in until a deferred slide image loads.
 */
const ARANDA_DE_DUERO_PLACEHOLDER_GIF = 'data:image/gif;base64,R0lGODlhAQABAAAAACH5BAEKAAEALAAAAAABAAEAAAICTAEAOw==';

/**
 * Defer the download of every home-slider image except the first.
 *
 * Smart Slider prints one <img> per slide and fetches all of them up front,
 * though only the first is visible. On the home page that is six full-size
 * animated GIFs (~3.5 MB) fighting the first one, which is the LCP element.
 *
 * The first image is made eager (the plugin prints it as lazy); the rest are
 * swapped for a 1x1 placeholder and restored once the page has loaded (or after
 * 5 s). It deliberately does NOT use fetchpriority="high": measured on a 4G
 * profile it delayed the first paint by ~650 ms because the 254 KB image then
 * competed with the render-blocking stylesheets. If the
 * plugin's markup doesn't match the expected pattern, the HTML is returned
 * untouched, so a plugin update can't break the slider through this filter.
 *
 * @param string $html Output of the [smartslider3] shortcode.
 * @return string
 */
function aranda_de_duero_defer_slider_images( $html ) {
	// A <picture> that holds only an <img> (no <source> to rewrite) inside a slide background.
	$pattern = '#(<div class="n2-ss-slide-background-image"[^>]*>\s*<picture[^>]*>\s*)<img\s([^>]*?)src="([^"]+)"([^>]*)>#';
	$index   = 0;

	$result = preg_replace_callback(
		$pattern,
		function ( $match ) use ( &$index ) {
			$before = $match[1];
			$attrs  = $match[2] . $match[4];

			if ( 0 === $index++ ) {
				$attrs = preg_replace( '#\sloading="[^"]*"#', '', ' ' . $attrs );
				return $before . '<img loading="eager" ' . trim( $attrs ) . ' src="' . $match[3] . '">';
			}

			return $before . '<img ' . $match[2] . 'src="' . ARANDA_DE_DUERO_PLACEHOLDER_GIF . '" data-aranda-src="' . $match[3] . '"' . $match[4] . '>';
		},
		$html
	);

	// Nothing matched, or only one slide: keep the original markup exactly as it was.
	if ( null === $result || $index < 2 ) {
		return $html;
	}

	$script = '<script>(function(){var d=!1;function r(){if(d)return;d=!0;document.querySelectorAll("img[data-aranda-src]").forEach(function(i){i.src=i.getAttribute("data-aranda-src");i.removeAttribute("data-aranda-src")})}if("complete"===document.readyState){r()}else{window.addEventListener("load",r);setTimeout(r,5000)}})();</script>';

	return $result . $script;
}

/**
 * Whether the current page has a PDF embed that WordPress shows after the page loads.
 *
 * The File block prints its PDF viewer (`<object hidden style="height:600px">`) hidden, and its Interactivity API script
 * removes `hidden` once the browser is known to preview PDFs. Everything below the block then jumps down by the height of
 * the viewer, about 600 px, a fraction of a second after the first paint (the layout shift measured in E9).
 *
 * @return bool
 */
function aranda_de_duero_has_pdf_embed() {
	return is_singular() && has_block( 'core/file' );
}

/**
 * Tell the stylesheet, before the first paint, that the browser previews PDFs (the same test the File block makes), so it can
 * keep the room of the embed while it is still hidden and nothing moves when WordPress shows it.
 */
function aranda_de_duero_pdf_preview_flag() {
	if ( ! aranda_de_duero_has_pdf_embed() ) {
		return;
	}

	wp_print_inline_script_tag( "document.documentElement.classList.toggle('has-pdf-preview',!!navigator.pdfViewerEnabled);" );
}
add_action( 'wp_head', 'aranda_de_duero_pdf_preview_flag', 3 );

/**
 * Save the sizes WordPress cuts from every JPEG, PNG or HEIC upload as WebP, whatever the editor uploads.
 *
 * The original file stays as it was uploaded; only the generated sizes, the ones the pages show through srcset, change
 * format. A photo uploaded as PNG (the Christmas banner of December 2026: 515 KB at 768 px) is the usual offender. GIF is
 * left alone so animations keep moving. When the server's GD or Imagick cannot write WebP, core keeps the source format.
 *
 * @param mixed $formats Map of source MIME type to output MIME type; another filter could hand anything.
 * @return array
 */
function aranda_de_duero_webp_subsizes( $formats ) {
	$formats               = is_array( $formats ) ? $formats : array();
	$formats['image/jpeg'] = 'image/webp';
	$formats['image/png']  = 'image/webp';
	// iPhone photos: core turns HEIC into JPEG by default (since WordPress 6.7).
	$formats['image/heic'] = 'image/webp';

	return $formats;
}
add_filter( 'image_editor_output_format', 'aranda_de_duero_webp_subsizes' );

/**
 * Point an image in a post's content at its WebP copy when the post still names the old JPEG or PNG file.
 *
 * Regenerating an upload (Regenerate Thumbnails, after the switch to WebP above) leaves the old files on disk, so old
 * posts keep working, but their <img src> no longer matches any file in the attachment metadata. WordPress then
 * gives up on srcset and the phone downloads the large old file. Here the old file is swapped for the size with the
 * same width and height (or the main file when the old name has no size suffix) and WordPress adds srcset again.
 * Post content is not edited.
 *
 * @param mixed  $filtered_image The <img> tag.
 * @param string $context        Where the content comes from.
 * @param int    $attachment_id  The image's attachment ID, 0 when the tag has no wp-image-N class.
 * @return mixed
 */
function aranda_de_duero_content_image_to_webp( $filtered_image, $context, $attachment_id ) {
	if ( ! is_string( $filtered_image ) || ! $attachment_id || str_contains( $filtered_image, ' srcset=' )
		|| ! preg_match( '/ src="([^"]+)"/', $filtered_image, $src ) ) {
		return $filtered_image;
	}

	$meta = wp_get_attachment_metadata( $attachment_id );
	if ( ! is_array( $meta ) || empty( $meta['file'] ) || ! str_ends_with( $meta['file'], '.webp' ) ) {
		return $filtered_image;
	}

	$old_url  = $src[1];
	$old_name = wp_basename( $old_url );
	if ( ! preg_match( '/\.(jpe?g|png)$/i', $old_name ) ) {
		return $filtered_image;
	}

	$new_name = '';
	if ( preg_match( '/-(\d+)x(\d+)\.\w+$/', $old_name, $dims ) ) {
		foreach ( (array) ( $meta['sizes'] ?? array() ) as $size ) {
			if ( (int) $dims[1] === $size['width'] && (int) $dims[2] === $size['height'] ) {
				$new_name = $size['file'];
				break;
			}
		}
	}

	// The main file: same name as the old one (`foto.jpg`, `foto-scaled.jpg`) or as the original upload.
	$main = wp_basename( $meta['file'] );
	if ( '' === $new_name && (
		pathinfo( $old_name, PATHINFO_FILENAME ) === pathinfo( $main, PATHINFO_FILENAME )
		|| ( isset( $meta['original_image'] ) && $old_name === $meta['original_image'] ) ) ) {
		$new_name = $main;
	}

	if ( '' === $new_name ) {
		return $filtered_image;
	}

	$new_url = substr( $old_url, 0, -strlen( $old_name ) ) . $new_name;
	$image   = str_replace( ' src="' . $old_url . '"', ' src="' . $new_url . '"', $filtered_image );

	return wp_image_add_srcset_and_sizes( $image, $meta, $attachment_id );
}
add_filter( 'wp_content_img_tag', 'aranda_de_duero_content_image_to_webp', 10, 3 );

/**
 * Point what is left in a content <img> (src and srcset) at the WebP file next to it, when there is one on disk.
 *
 * The filter above needs the wp-image-N class to find the attachment. Old posts and widgets also have images without
 * it, or pasted with a size that no longer is in the metadata, while regeneration left `foto.webp` beside `foto.jpg`.
 * Only files in our uploads folder whose .webp twin exists are swapped, so nothing can point at a missing file.
 * Post content is not edited.
 *
 * @param mixed $filtered_image The <img> tag.
 * @return mixed
 */
function aranda_de_duero_content_image_sibling_webp( $filtered_image ) {
	if ( ! is_string( $filtered_image ) || ! preg_match( '/\.(?:jpe?g|png)\b/i', $filtered_image ) ) {
		return $filtered_image;
	}

	$uploads = wp_get_upload_dir();
	if ( empty( $uploads['baseurl'] ) || empty( $uploads['basedir'] ) ) {
		return $filtered_image;
	}

	// The same address may come as https or http, or without the scheme; the path after the uploads folder is what counts.
	$base    = preg_replace( '#^https?:#', '', untrailingslashit( $uploads['baseurl'] ) );
	$pattern = '#(?:https?:)?' . preg_quote( $base, '#' ) . '/([^"\s,]+?)\.(?:jpe?g|png)(?=["\s,])#i';

	return preg_replace_callback(
		$pattern,
		function ( $m ) use ( $uploads ) {
			$relative = $m[1];
			if ( str_contains( $relative, '..' ) || ! file_exists( $uploads['basedir'] . '/' . $relative . '.webp' ) ) {
				return $m[0];
			}

			return substr( $m[0], 0, strrpos( $m[0], '.' ) ) . '.webp';
		},
		$filtered_image
	);
}
add_filter( 'wp_content_img_tag', 'aranda_de_duero_content_image_sibling_webp', 11 );

/**
 * On the public site, print jQuery in the footer and without jQuery Migrate.
 *
 * WordPress prints jQuery in the <head>, where it blocks the first paint, but on the public pages only footer scripts
 * use it (the cookie banner of GDPR Cookie Compliance and My Calendar's event disclosure). If a script in the head ever
 * needs it, WordPress moves it back up by itself: a dependency is printed in the earliest group of its dependents.
 * Migrate only logged "Migrate is installed", with no deprecation warning, on the home page and the agenda (2026-12-21).
 */
function aranda_de_duero_jquery_to_footer() {
	if ( is_admin() || is_customize_preview() ) {
		return;
	}

	$scripts = wp_scripts();
	if ( ! isset( $scripts->registered['jquery'] ) ) {
		return;
	}

	$scripts->registered['jquery']->deps = array_values( array_diff( $scripts->registered['jquery']->deps, array( 'jquery-migrate' ) ) );
	foreach ( array( 'jquery', 'jquery-core' ) as $handle ) {
		$scripts->add_data( $handle, 'group', 1 );
	}
}
add_action( 'wp_enqueue_scripts', 'aranda_de_duero_jquery_to_footer', 1 );

/**
 * Stop My Calendar from loading WordPress's icon font (dashicons.min.css, 36 KB gzipped) on pages without a calendar.
 *
 * My Calendar prints its stylesheets on every page and `my-calendar-reset` depends on `dashicons`. Only that dependency
 * is removed: the admin bar, the Customizer preview and My Calendar's print and location pages ask for the font
 * themselves, so they still get it. Event pages keep it too, because their map and link icons sit outside the calendar.
 *
 * shortcut: other My Calendar shortcodes ([my_calendar_upcoming], [my_calendar_search]) would show no icons, enqueue
 * `dashicons` for them too if one is ever published.
 */
function aranda_de_duero_drop_dashicons() {
	$reset = wp_styles()->registered['my-calendar-reset'] ?? null;
	if ( ! $reset || is_singular( 'mc-events' ) ) {
		return;
	}

	$reset->deps = array_values( array_diff( $reset->deps, array( 'dashicons' ) ) );
}
// After My Calendar has registered its styles (priorities 10 and 20).
add_action( 'wp_enqueue_scripts', 'aranda_de_duero_drop_dashicons', 100 );

/**
 * Load the icon font wherever a calendar is printed: its arrows, its filter button and the event window use it.
 *
 * @param mixed $before HTML before the calendar, returned untouched.
 * @return mixed
 */
function aranda_de_duero_dashicons_for_calendar( $before ) {
	wp_enqueue_style( 'dashicons' );

	return $before;
}
add_filter( 'mc_before_calendar', 'aranda_de_duero_dashicons_for_calendar' );

/**
 * Whether the current page prints a My Calendar calendar: an event, or a page with its shortcode in the content.
 *
 * The front page is left out: its content has an old shortcode that page-home.php does not print.
 *
 * @return bool
 */
function aranda_de_duero_page_has_calendar() {
	if ( is_singular( array( 'mc-events', 'mc-locations' ) ) ) {
		return true;
	}

	return is_singular() && ! is_front_page() && str_contains( (string) get_post_field( 'post_content', get_queried_object_id() ), '[my_calendar' );
}

/**
 * Do not load the styles and scripts of My Calendar on pages without a calendar (it prints them on every page).
 */
function aranda_de_duero_drop_my_calendar_assets() {
	// shortcut: a calendar in a widget is not detected, extend aranda_de_duero_page_has_calendar() if one is ever used.
	if ( aranda_de_duero_page_has_calendar() ) {
		return;
	}

	foreach ( array( 'my-calendar-style', 'my-calendar-reset', 'my-calendar-lists' ) as $handle ) {
		wp_dequeue_style( $handle );
	}
	remove_action( 'wp_footer', 'mc_footer_js' );
}
// After My Calendar has enqueued its styles (priority 20).
add_action( 'wp_enqueue_scripts', 'aranda_de_duero_drop_my_calendar_assets', 100 );

/**
 * Size of the logo in the header, so the browser does not download it at the full width of the screen, and no high priority: that one is
 * for the main image of the page.
 *
 * @param array<string, string> $attr Attributes of the logo image.
 * @return array<string, string>
 */
function aranda_de_duero_logo_attributes( $attr ) {
	$attr['sizes']         = '(max-width: 767px) 200px, 340px'; // It measures 282 px; the 300 px file looked soft on ordinary screens.
	$attr['fetchpriority'] = 'auto';

	return $attr;
}
add_filter( 'get_custom_logo_image_attributes', 'aranda_de_duero_logo_attributes' );
