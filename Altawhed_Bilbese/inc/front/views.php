<?php
/**
 * The items' view counts shown on the site (owner, 22 Dec 2026): how many times a video, a lesson, an article or a
 * consultation was opened, an audio item or a recitation was played, and a book was read. They are this site's own
 * counts (inc/front/picks.php and inc/front/counts.php add them: one per visitor and item every 12 hours).
 *
 * - The cards print an empty, hidden tag with the item's id; assets/site/views.js asks for the numbers of the items on
 *   the page in one request, after the page is shown, and shows those that reach the least number («أرقام العرض»:
 *   view_on, view_min). So the site's data files never depend on them and are not rebuilt by a view.
 * - GET tawhed/v1/views?ids=1,2,3 (at most 100) or ?type=video|audio|recitation|article|consult|book|magazine|msh
 *   (all of a section's, for the order «الأكثر مشاهدة») → { id: count }, only the items that have one.
 */

defined( 'ABSPATH' ) || exit;

/** The meta keys whose sum is an item's count. */
function tawhed_views_keys() {
	return (array) apply_filters( 'tawhed_views_keys', array( '_tawhed_views', '_tawhed_plays', '_tawhed_reads' ) );
}

/** A section's post types; the audio section lists the series' video lessons too. */
function tawhed_views_types( $type ) {
	$map = array(
		'video'      => array( 'tawhed_video' ),
		'audio'      => array( 'tawhed_audio', 'tawhed_video' ),
		'recitation' => array( 'tawhed_recitation' ),
		'article'    => array( 'tawhed_article' ),
		'consult'    => array( 'tawhed_consult' ),
		'book'       => array( 'tawhed_book' ),
		'magazine'   => array( 'tawhed_magazine' ),
		'msh'        => array( 'tawhed_msh' ),
	);
	return isset( $map[ $type ] ) ? tawhed_types_with( $map[ $type ] ) : array();
}

/** id => count (views, plays and reads together: each kind of item has its own one, a lesson has two). */
function tawhed_views_query( $where, $args, $limit ) {
	global $wpdb;
	$types = tawhed_types_with( array( 'tawhed_video', 'tawhed_audio', 'tawhed_recitation', 'tawhed_article', 'tawhed_consult', 'tawhed_book', 'tawhed_magazine', 'tawhed_msh' ) );
	$keys  = tawhed_views_keys();
	$kin   = implode( ',', array_fill( 0, count( $keys ), '%s' ) );
	$in    = implode( ',', array_fill( 0, count( $types ), '%s' ) );
	$rows  = $wpdb->get_results( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$wpdb->prepare( // phpcs:ignore WordPress.DB.PreparedSQL -- $where holds only placeholders
			"SELECT m.post_id AS id, SUM(CAST(m.meta_value AS UNSIGNED)) AS n FROM {$wpdb->postmeta} m INNER JOIN {$wpdb->posts} p ON p.ID = m.post_id
			WHERE m.meta_key IN ($kin) AND p.post_status = 'publish' AND p.post_type IN ($in) AND $where
			GROUP BY m.post_id ORDER BY n DESC LIMIT %d", // phpcs:ignore WordPress.DB.PreparedSQL
			array_merge( $keys, $types, $args, array( $limit ) )
		)
	);
	$out = array();
	foreach ( (array) $rows as $r ) {
		if ( (int) $r->n > 0 ) {
			$out[ (int) $r->id ] = (int) $r->n;
		}
	}
	return $out;
}

add_action(
	'rest_api_init',
	function () {
		register_rest_route(
			'tawhed/v1',
			'/views',
			array(
				'methods'             => 'GET',
				'permission_callback' => '__return_true', // the same numbers every page shows
				'args'                => array(
					'ids'  => array( 'type' => 'string', 'default' => '' ),
					'type' => array( 'type' => 'string', 'default' => '' ),
				),
				'callback'            => function ( WP_REST_Request $q ) {
					$out   = array();
					$types = tawhed_views_types( (string) $q['type'] );
					if ( ! tawhed_num( 'view_on' ) ) {
						$types = array();
					} elseif ( $types ) {
						$key = 'tawhed_views_' . $q['type'];
						$out = get_transient( $key );
						if ( ! is_array( $out ) ) {
							$out = tawhed_views_query( 'p.post_type IN (' . implode( ',', array_fill( 0, count( $types ), '%s' ) ) . ')', $types, 5000 );
							set_transient( $key, $out, 10 * MINUTE_IN_SECONDS );
						}
					} else {
						$ids = array_slice( array_values( array_unique( array_filter( array_map( 'absint', explode( ',', substr( (string) $q['ids'], 0, 2000 ) ) ) ) ) ), 0, 100 );
						if ( $ids ) {
							$out = tawhed_views_query( 'm.post_id IN (' . implode( ',', array_fill( 0, count( $ids ), '%d' ) ) . ')', $ids, 100 );
						}
					}
					$res = rest_ensure_response( (object) $out );
					$res->header( 'Cache-Control', 'public, max-age=' . ( $types ? 600 : 120 ) );
					return $res;
				},
			)
		);
	}
);

/**
 * The same number for the dashboard's lists (owner, 26 Dec 2026), always there, whatever «أرقام العرض» shows on the site:
 * the field tawhed_vw, given only with context=edit.
 */
add_action(
	'rest_api_init',
	function () {
		foreach ( tawhed_sections() as $s ) {
			register_rest_field(
				$s['type'],
				'tawhed_vw',
				array(
					'get_callback' => fn( $p ) => array_sum( array_map( fn( $k ) => (int) get_post_meta( $p['id'], $k, true ), tawhed_views_keys() ) ),
					'schema'       => array( 'type' => 'integer', 'context' => array( 'edit' ), 'readonly' => true ),
				)
			);
		}
	}
);

/** What assets/site/views.js needs; printed before it. Empty when the counts are not shown (they are still counted). */
function tawhed_views_config() {
	return array(
		'count' => rest_url( 'tawhed/v1/count-media' ),
		'book'  => rest_url( 'tawhed/v1/count' ), // reads and downloads of books and issues
		'url'   => tawhed_num( 'view_on' ) ? rest_url( 'tawhed/v1/views' ) : '',
		'min'   => tawhed_num( 'view_min' ),
	);
}

/** The tag on an item's own page: its count in words, and the visit itself is counted (views.js). Escaped. */
function tawhed_views_tag( $post_id, $class = '' ) {
	return '<span class="' . esc_attr( trim( 'vw ' . $class ) ) . '" data-vw="' . (int) $post_id . '" data-k="v" data-long data-hit="' . (int) $post_id . '" hidden></span>';
}
