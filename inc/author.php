<?php
defined( 'ABSPATH' ) || exit;

/**
 * The public site never shows who published something: everything is published by the Ayuntamiento. The real author
 * stays in wp-admin. Filtering the author's name, slug and link at the source covers every place that prints them
 * (the RSS dc:creator, oEmbed, the JSON-LD Person that a plugin prints, and any other), and the author archives
 * (/author/…/, ?author=N) redirect to the home page.
 *
 * @package Aranda_de_Duero
 */

/**
 * Whether the author is hidden in this request: everywhere but wp-admin (admin-ajax included, for the editor).
 *
 * @return bool
 */
function aranda_de_duero_hide_author() {
	return ! is_admin();
}

/**
 * The author's name on the public site.
 *
 * @param string $name Author name.
 * @return string
 */
function aranda_de_duero_author_name( $name ) {
	return aranda_de_duero_hide_author() ? get_bloginfo( 'name' ) : $name;
}
add_filter( 'the_author', 'aranda_de_duero_author_name' );
add_filter( 'get_the_author_display_name', 'aranda_de_duero_author_name' );

/**
 * The author's slug on the public site: the real one comes from the person's e-mail address.
 *
 * @param string $slug Author nicename.
 * @return string
 */
function aranda_de_duero_author_nicename( $slug ) {
	return aranda_de_duero_hide_author() ? 'ayuntamiento' : $slug;
}
add_filter( 'get_the_author_user_nicename', 'aranda_de_duero_author_nicename' );

/**
 * Links to the author archive point to the home page.
 *
 * @param string $link Author archive URL.
 * @return string
 */
function aranda_de_duero_author_link( $link ) {
	return aranda_de_duero_hide_author() ? home_url( '/' ) : $link;
}
add_filter( 'author_link', 'aranda_de_duero_author_link' );

/**
 * The author archives (which list everything one person published) redirect to the home page.
 */
function aranda_de_duero_author_archive_redirect() {
	if ( is_author() ) {
		wp_safe_redirect( home_url( '/' ), 301 );
		exit;
	}
}
add_action( 'template_redirect', 'aranda_de_duero_author_archive_redirect' );

/**
 * Jetpack's SEO schema builds the Article's author Person from the user object, past the filters above: credit the
 * Ayuntamiento (the Organization node of inc/structured-data.php) instead.
 *
 * @param array<int|string, mixed> $authors Person nodes Jetpack credits.
 * @return array<int|string, mixed>
 */
function aranda_de_duero_schema_authors( $authors ) {
	return aranda_de_duero_hide_author() ? array( array( '@id' => home_url( '/' ) . '#organization' ) ) : $authors;
}
add_filter( 'jetpack_seo_schema_article_authors', 'aranda_de_duero_schema_authors' );

/**
 * The REST list of users (names and slugs) only for people with a session: the block editor needs it, visitors do not.
 *
 * @param array<string, mixed> $endpoints REST routes.
 * @return array<string, mixed>
 */
function aranda_de_duero_hide_users_endpoint( $endpoints ) {
	if ( ! is_user_logged_in() ) {
		unset( $endpoints['/wp/v2/users'], $endpoints['/wp/v2/users/(?P<id>[\d]+)'] );
	}

	return $endpoints;
}
add_filter( 'rest_endpoints', 'aranda_de_duero_hide_users_endpoint' );
