<?php
/**
 * The live search of the site (owner, 13 Dec 2026): as a child types, the episodes and series nearest to the letters
 * show under the box, each with its picture and name. The browser asks once for this small list (what is published:
 * name, link, picture, kind, series) and searches it itself; it is kept until something is published or changed.
 *
 * @package Baraem
 */

defined( 'ABSPATH' ) || exit; // not opened directly (it would show the server's folder in an error)

add_action(
	'rest_api_init',
	function () {
		register_rest_route(
			'baraem/v1',
			'/search-index',
			array(
				'methods'             => 'GET',
				'permission_callback' => '__return_true', // what is published only
				'callback'            => function () {
					$res = new WP_REST_Response( baraem_search_index() );
					$res->header( 'Cache-Control', 'public, max-age=300' );
					return $res;
				},
			)
		);
	}
);

/**
 * The list: sections { key: name }, series [ name, link, picture, episodes, colour ], items [ section, name, link, picture,
 * series, colour, audio (1/0), duration ]. The pictures are the cards' own (the search page shows cards).
 */
function baraem_search_index() {
	$idx = get_transient( 'baraem_search_idx' );
	if ( is_array( $idx ) ) {
		return $idx;
	}
	$secs  = array();
	$keyOf = array();
	foreach ( baraem_sections() as $k => $s ) {
		$secs[ $k ]           = $s['plural'];
		$keyOf[ $s['type'] ] = $k;
	}
	$series = array();
	$terms  = get_terms( array( 'taxonomy' => 'baraem_series', 'hide_empty' => true ) );
	$tints = baraem_palette();
	foreach ( is_array( $terms ) ? $terms : array() as $i => $t ) {
		$link = get_term_link( $t );
		if ( is_wp_error( $link ) ) {
			continue;
		}
		$color    = sanitize_hex_color( (string) get_term_meta( $t->term_id, 'baraem_color', true ) );
		$series[] = array( html_entity_decode( $t->name, ENT_QUOTES, 'UTF-8' ), $link, baraem_term_cover( $t, 'baraem-card' ), (int) $t->count, $color ? $color : $tints[ $i % count( $tints ) ] );
	}
	$q     = new WP_Query(
		array(
			'post_type'              => array_keys( $keyOf ),
			'post_status'            => 'publish',
			'posts_per_page'         => 5000,
			'orderby'                => 'date',
			'order'                  => 'DESC',
			'no_found_rows'          => true,
			'ignore_sticky_posts'    => true,
		)
	);
	update_post_thumbnail_cache( $q );
	$items = array();
	foreach ( $q->posts as $p ) {
		$ser     = baraem_post_series( $p->ID );
		$sec     = baraem_post_section( $p->ID );
		$color   = $ser ? baraem_term_color( $ser ) : ( $sec ? baraem_term_color( $sec ) : '#169FD9' ); // as baraem_card()
		$items[] = array( $keyOf[ $p->post_type ], html_entity_decode( get_the_title( $p ), ENT_QUOTES, 'UTF-8' ), get_permalink( $p ), baraem_post_thumb( $p->ID ), $ser ? html_entity_decode( $ser->name, ENT_QUOTES, 'UTF-8' ) : '', $color, 'baraem_video' === $p->post_type ? 0 : 1, baraem_duration_label( $p->ID ) );
	}
	$idx = array( 'sections' => $secs, 'series' => $series, 'items' => $items );
	set_transient( 'baraem_search_idx', $idx, DAY_IN_SECONDS );
	return $idx;
}
