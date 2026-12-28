<?php
/**
 * Shared by every dashboard screen of the theme: fonts, icons, styles, the searchable dropdown,
 * the lists of sheikhs / series handed to the page, and no WordPress leftovers on screen.
 */

defined( 'ABSPATH' ) || exit;

function tawhed_enqueue_admin_base() {
	wp_enqueue_style( 'tawhed-fonts', 'https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700&display=swap', array(), null );
	wp_enqueue_style( 'tawhed-icons', tawhed_icons_css(), array(), TAWHED_VERSION );
	wp_enqueue_style( 'tawhed-admin', TAWHED_URI . '/assets/admin/editor.css', array(), TAWHED_VERSION );
	wp_enqueue_script( 'tawhed-combo', TAWHED_URI . '/assets/js/combo.js', array(), TAWHED_VERSION, true );
	wp_enqueue_script( 'tawhed-admin-common', TAWHED_URI . '/assets/admin/common.js', array( 'wp-api-fetch', 'tawhed-combo' ), TAWHED_VERSION, true );
	add_filter( 'admin_body_class', fn( $c ) => $c . ' tawhed-screen' );
	add_filter( 'admin_footer_text', '__return_empty_string' );
	add_filter( 'update_footer', '__return_empty_string', 99 );
	remove_all_actions( 'admin_notices' );
	remove_all_actions( 'all_admin_notices' );
}

/** Every sheikh, with what the screens need to show the name and photo the agreed way. */
function tawhed_admin_sheikhs() {
	$out = array();
	foreach ( get_terms( array( 'taxonomy' => 'tawhed_sheikh', 'hide_empty' => false ) ) as $t ) {
		$p     = tawhed_sheikh_parts( $t );
		$out[] = array(
			'id'    => $t->term_id,
			'title' => $p['title'],
			'name'  => $p['name'],
			'late'  => $p['late'],
			'photo' => $p['photo'],
			'dr'    => 'dr' === get_term_meta( $t->term_id, 'tawhed_title', true ),
			'kind'  => tawhed_sheikh_kind( $t ),
			'count' => $t->count,
		);
	}
	return $out;
}

function tawhed_admin_terms( $taxonomy ) {
	if ( ! taxonomy_exists( $taxonomy ) ) {
		return array();
	}
	return array_map(
		fn( $t ) => array( 'id' => $t->term_id, 'name' => $t->name, 'count' => $t->count, 'parent' => $t->parent ),
		get_terms( array( 'taxonomy' => $taxonomy, 'hide_empty' => false ) )
	);
}

function tawhed_admin_series() {
	$sheikh = tawhed_admin_series_sheikhs();
	return array_map(
		fn( $t ) => array(
			'id'       => $t->term_id,
			'name'     => $t->name,
			'count'    => $t->count,
			'image'    => (string) get_term_meta( $t->term_id, 'tawhed_image', true ),
			'topic'    => (string) get_term_meta( $t->term_id, 'tawhed_topic', true ),
			// Its sheikh (owner, 13 Dec 2026): several sheikhs may explain the same book under one series name, so the lists
			// show the sheikh beside each series and filter by the chosen one. '' while it has no lesson with a sheikh.
			'sheikh'   => $sheikh[ $t->term_id ][1] ?? '',
			'sheikhId' => $sheikh[ $t->term_id ][0] ?? 0,
		),
		get_terms( array( 'taxonomy' => 'tawhed_series', 'hide_empty' => false ) )
	);
}

/** Each series' sheikh: the one with most of its lessons. [ series term id => [ sheikh term id, name ] ], one query. */
function tawhed_admin_series_sheikhs() {
	global $wpdb;
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery
	$rows = $wpdb->get_results(
		"SELECT ss.term_id AS series, sk.term_id AS sheikh, t.name, COUNT(*) AS n
		FROM {$wpdb->term_relationships} r1
		JOIN {$wpdb->term_taxonomy} ss ON ss.term_taxonomy_id = r1.term_taxonomy_id AND ss.taxonomy = 'tawhed_series'
		JOIN {$wpdb->term_relationships} r2 ON r2.object_id = r1.object_id
		JOIN {$wpdb->term_taxonomy} sk ON sk.term_taxonomy_id = r2.term_taxonomy_id AND sk.taxonomy = 'tawhed_sheikh'
		JOIN {$wpdb->terms} t ON t.term_id = sk.term_id
		GROUP BY ss.term_id, sk.term_id, t.name ORDER BY n DESC"
	);
	$out = array();
	foreach ( (array) $rows as $r ) {
		if ( ! isset( $out[ (int) $r->series ] ) ) {
			$out[ (int) $r->series ] = array( (int) $r->sheikh, (string) $r->name );
		}
	}
	return $out;
}
