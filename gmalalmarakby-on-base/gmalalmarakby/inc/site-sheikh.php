<?php
/**
 * One sheikh's site (sheikh_altawhed).
 *
 * The engine (from Altawhed_Bilbese) ties every item to its sheikh through the tawhed_sheikh taxonomy: the player, the
 * search, the suggestions, the site's data and the importer all read it. Here the taxonomy stays, with one term: the
 * site's sheikh. The editors no longer ask for him; every item gets him on saving.
 */

defined( 'ABSPATH' ) || exit;

/**
 * The site's sheikh (a tawhed_sheikh term id), or 0 while there is none.
 * The one chosen in «هوية الموقع» (option tawhed_site_sheikh); else the first sheikh in the site's own order.
 */
function tawhed_site_sheikh_id() {
	static $id = null;
	if ( null !== $id ) {
		return $id;
	}
	$id    = 0;
	$saved = (int) get_option( 'tawhed_site_sheikh', 0 );
	if ( $saved && term_exists( $saved, 'tawhed_sheikh' ) ) {
		$id = $saved;
		return $id;
	}
	$first = get_terms(
		array(
			'taxonomy'   => 'tawhed_sheikh',
			'hide_empty' => false,
			'number'     => 1,
			'orderby'    => 'term_order',
			'fields'     => 'ids',
		)
	);
	$id = ( ! is_wp_error( $first ) && $first ) ? (int) $first[0] : 0;
	return $id;
}

/** The post types whose items carry a sheikh (from the sections' description). */
function tawhed_site_sheikh_types() {
	return array_values( array_map( fn( $s ) => $s['type'], array_filter( tawhed_sections(), fn( $s ) => ! empty( $s['people'] ) ) ) );
}

// Every item saved without a sheikh (the editors no longer ask) gets the site's sheikh.
add_action(
	'wp_after_insert_post',
	function ( $post_id, $post ) {
		if ( wp_is_post_revision( $post_id ) || ! in_array( $post->post_type, tawhed_site_sheikh_types(), true ) ) {
			return;
		}
		$sheikh = tawhed_site_sheikh_id();
		if ( ! $sheikh ) {
			return;
		}
		$has = wp_get_object_terms( $post_id, 'tawhed_sheikh', array( 'fields' => 'ids' ) );
		if ( ! is_wp_error( $has ) && empty( $has ) ) {
			wp_set_object_terms( $post_id, array( $sheikh ), 'tawhed_sheikh' );
		}
	},
	10,
	2
);
