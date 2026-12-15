<?php
/**
 * A section's titles for the dashboard (owner, 13 Dec 2026): the library searches them in the browser as you type,
 * the nearest first, even before a word is finished; the editor warns of a title like one already in the section.
 * One light request per screen: ids, titles, statuses, dates and term ids, no content.
 *
 * @package Albaraem_Bilbese
 */

defined( 'ABSPATH' ) || exit;

add_action(
	'rest_api_init',
	function () {
		register_rest_route(
			'baraem/v1',
			'/titles/(?P<section>[a-z0-9_-]+)',
			array(
				'methods'             => 'GET',
				'permission_callback' => function ( $r ) {
					$s = baraem_sections()[ $r['section'] ] ?? null;
					$o = $s ? get_post_type_object( $s['type'] ) : null;
					return $o && current_user_can( $o->cap->edit_posts );
				},
				'callback'            => 'baraem_rest_titles',
			)
		);
	}
);

/**
 * The titles of one section, newest first, as the user may see them in the library: everything for an editor; for an
 * author, what is published and their own.
 *
 * @param WP_REST_Request $r The request.
 */
function baraem_rest_titles( WP_REST_Request $r ) {
	global $wpdb;
	$s    = baraem_sections()[ $r['section'] ];
	$type = $s['type'];
	$o    = get_post_type_object( $type );
	$st   = array( 'publish', 'future', 'draft', 'pending' );
	if ( current_user_can( $o->cap->read_private_posts ) ) {
		$st[] = 'private';
	}
	$in   = implode( ',', array_fill( 0, count( $st ), '%s' ) );
	$mine = current_user_can( $o->cap->edit_others_posts ) ? '' : $wpdb->prepare( " AND ( post_status = 'publish' OR post_author = %d )", get_current_user_id() );
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- placeholders built above
	$rows  = $wpdb->get_results( $wpdb->prepare( "SELECT ID, post_title, post_status, post_date FROM {$wpdb->posts} WHERE post_type = %s AND post_status IN ($in)$mine ORDER BY post_date DESC, ID DESC", array_merge( array( $type ), $st ) ), ARRAY_N );
	$taxes = array_values( array_filter( array( $s['people'] ? 'baraem_sheikh' : '', $s['series'] ? 'baraem_series' : '', $s['cat'][0] ?? '' ) ) );
	$terms = array();
	$names = array();
	if ( $rows && $taxes ) {
		$tin = implode( ',', array_fill( 0, count( $taxes ), '%s' ) );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- placeholders built above
		$tr = $wpdb->get_results( $wpdb->prepare( "SELECT r.object_id, tt.taxonomy, t.term_id, t.name FROM {$wpdb->term_relationships} r JOIN {$wpdb->term_taxonomy} tt ON tt.term_taxonomy_id = r.term_taxonomy_id JOIN {$wpdb->terms} t ON t.term_id = tt.term_id JOIN {$wpdb->posts} p ON p.ID = r.object_id WHERE p.post_type = %s AND tt.taxonomy IN ($tin)", array_merge( array( $type ), $taxes ) ), ARRAY_N );
		foreach ( $tr as $x ) {
			$terms[ $x[0] ][ $x[1] ][] = (int) $x[2];
			$names[ $x[2] ]            = html_entity_decode( $x[3], ENT_QUOTES, 'UTF-8' );
		}
	}
	$cat = $s['cat'][0] ?? '';
	$out = array();
	foreach ( $rows as $x ) {
		$t     = $terms[ $x[0] ] ?? array();
		$out[] = array( (int) $x[0], html_entity_decode( $x[1], ENT_QUOTES, 'UTF-8' ), $x[2], substr( $x[3], 0, 10 ), $t['baraem_sheikh'] ?? array(), $t['baraem_series'] ?? array(), $cat ? ( $t[ $cat ] ?? array() ) : array() );
	}
	$res = new WP_REST_Response( array( 'items' => $out, 'names' => (object) $names ) );
	$res->header( 'Cache-Control', 'no-store' );
	return $res;
}
