<?php
/**
 * One base, two kinds of site: موقع التوحيد (many sheikhs, the magazine, the dark mode) and one sheikh's own site
 * (sheikh_altawhed, whose functions.php says TAWHED_ONE). What the shared files do differently in the two is asked here;
 * what only one of them has is in files of its own (tools/build.py).
 */

defined( 'ABSPATH' ) || exit;

/** Is this one sheikh's own site? */
function tawhed_one() {
	return defined( 'TAWHED_ONE' ) && TAWHED_ONE;
}

/** The section of the series, as it is called here. */
function tawhed_series_word() {
	return tawhed_one() ? 'السلاسل' : 'المنصة العلمية';
}

/** A sheikh's page: «عن الشيخ» on his own site. */
function tawhed_sheikh_page( $term ) {
	return tawhed_one() ? tawhed_url( 'about' ) : get_term_link( $term );
}

/** The dashboard screen where a sheikh is edited: «هوية الموقع» on his own site. */
function tawhed_people_screen() {
	return tawhed_one() ? 'identity' : 'sheikhs';
}

/** The site's name, with the line under it where it is part of the name (موقع التوحيد). */
function tawhed_site_line( $sep = ' – ' ) {
	if ( tawhed_one() ) {
		return get_bloginfo( 'name' );
	}
	$b = tawhed_brand();
	return '' !== $b['sub'] ? $b['name'] . $sep . $b['sub'] : $b['name'];
}

/** Post types read with the site's own by its public queries: a child theme may add an older theme's. */
function tawhed_types_with( $types ) {
	return array_values( (array) apply_filters( 'tawhed_query_types', (array) $types ) );
}

// The same for the stylesheets (ui.css).
add_filter( 'body_class', fn( $c ) => tawhed_one() ? array_merge( $c, array( 'tw-one' ) ) : $c );

// The same for the dashboard's scripts.
add_action(
	'admin_head',
	function () {
		echo '<script>window.TAWHED_W=' . wp_json_encode( array( 'one' => tawhed_one(), 'series' => tawhed_series_word(), 'all' => tawhed_one() ? 'كل السلاسل' : 'المنصة العلمية' ), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG ) . ';</script>' . "\n";
	},
	1
);
