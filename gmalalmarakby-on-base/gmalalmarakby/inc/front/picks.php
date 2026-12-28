<?php
/**
 * Suggested videos and audio for the floating window (assets/site/install.js; «أرقام العرض ← الاقتراحات» shows it):
 * GET tawhed/v1/picks[?sk=<sheikh term id>] → { pick: [...], sk: [...] }: «اخترنا لك» = the most played / viewed (the
 * counts of inc/front/counts.php), the newest and a few at random (mixed, about 60); sk = that sheikh's items. Each item:
 * { id, src (audio file), k: a|v, t, u, w, img }. Kept 6 hours; the visitor's interests never reach the server.
 */

defined( 'ABSPATH' ) || exit;

add_action(
	'rest_api_init',
	function () {
		register_rest_route(
			'tawhed/v1',
			'/picks',
			array(
				'methods'             => 'GET',
				'permission_callback' => '__return_true',
				'args'                => array( 'sk' => array( 'type' => 'integer', 'default' => 0 ) ),
				'callback'            => function ( WP_REST_Request $req ) {
					$out = array( 'pick' => tawhed_picks_general() );
					$sk  = (int) $req['sk'];
					if ( $sk && term_exists( $sk, 'tawhed_sheikh' ) ) {
						$out['sk'] = tawhed_picks_by_sheikh( $sk );
					}
					$res = rest_ensure_response( $out );
					$res->header( 'Cache-Control', 'public, max-age=1800' );
					return $res;
				},
			)
		);
	}
);

/** One item for the window: kind (a audio, v video), title, address, sheikh, picture. */
function tawhed_pick_item( $p ) {
	$t   = get_the_terms( $p->ID, 'tawhed_sheikh' );
	$yt  = 'youtube' === get_post_meta( $p->ID, 'tawhed_media_kind', true ) ? (string) get_post_meta( $p->ID, 'tawhed_youtube_id', true ) : '';
	$img = function_exists( 'tawhed_post_img' ) ? tawhed_post_img( $p->ID ) : (string) get_the_post_thumbnail_url( $p->ID, 'medium' );
	if ( ! $img && preg_match( '/^[\w-]{11}$/', $yt ) ) {
		$img = 'https://i.ytimg.com/vi/' . $yt . '/mqdefault.jpg';
	}
	if ( ! $img && $t && ! is_wp_error( $t ) ) {
		$img = (string) get_term_meta( $t[0]->term_id, 'tawhed_photo', true ); // an audio item without a picture: its sheikh
	}
	$src = 'tawhed_video' !== $p->post_type && ! $yt ? tawhed_safe_url( get_post_meta( $p->ID, 'tawhed_media_url', true ) ) : '';
	return array(
		'id'  => ( 'tawhed_video' === $p->post_type ? 'v' : 'a' ) . $p->ID,
		'src' => $src, // an audio file: ▶ plays it in the site's player (an item without one opens its page)
		'nd'  => (int) (bool) get_post_meta( $p->ID, 'tawhed_no_dl', true ), // to listen to only
		'k'   => 'tawhed_video' === $p->post_type ? 'v' : 'a',
		't'   => function_exists( 'tawhed_data_title' ) ? tawhed_data_title( $p ) : html_entity_decode( wp_strip_all_tags( get_the_title( $p ) ), ENT_QUOTES, 'UTF-8' ), // plain text, as in the data files
		'u'   => get_permalink( $p ),
		'w'   => $t && ! is_wp_error( $t ) ? tawhed_sheikh_fullname( $t[0] ) : '',
		'img' => tawhed_safe_url( $img ),
	);
}

function tawhed_picks_query( $args ) {
	return get_posts(
		array_merge(
			array(
				'post_type'      => array( 'tawhed_audio', 'tawhed_video' ),
				'post_status'    => 'publish',
				'has_password'   => false,
				'posts_per_page' => 20,
				'no_found_rows'  => true,
			),
			$args
		)
	);
}

/** «اخترنا لك»: the most played and viewed, the newest, and some at random; each once. Kept 6 hours. */
function tawhed_picks_general() {
	$cached = get_transient( 'tawhed_picks_v2' );
	if ( is_array( $cached ) ) {
		return $cached;
	}
	$posts = array_merge(
		tawhed_picks_query( array( 'post_type' => 'tawhed_audio', 'meta_key' => '_tawhed_plays', 'orderby' => 'meta_value_num', 'order' => 'DESC' ) ), // phpcs:ignore WordPress.DB.SlowDBQuery
		tawhed_picks_query( array( 'post_type' => 'tawhed_video', 'meta_key' => '_tawhed_views', 'orderby' => 'meta_value_num', 'order' => 'DESC' ) ), // phpcs:ignore WordPress.DB.SlowDBQuery
		tawhed_picks_query( array( 'orderby' => 'date', 'order' => 'DESC' ) ),
		tawhed_picks_query( array( 'orderby' => 'rand' ) )
	);
	$seen = array();
	$out  = array();
	foreach ( $posts as $p ) {
		if ( isset( $seen[ $p->ID ] ) ) {
			continue;
		}
		$seen[ $p->ID ] = true;
		$out[]          = tawhed_pick_item( $p );
	}
	set_transient( 'tawhed_picks_v2', $out, 6 * HOUR_IN_SECONDS );
	return $out;
}

/** A sheikh's items (newest and random), for a visitor who listens to him most. Kept 6 hours. */
function tawhed_picks_by_sheikh( $term_id ) {
	$key    = 'tawhed_picks2_sk_' . (int) $term_id;
	$cached = get_transient( $key );
	if ( is_array( $cached ) ) {
		return $cached;
	}
	$tax   = array( array( 'taxonomy' => 'tawhed_sheikh', 'terms' => (int) $term_id ) );
	$posts = array_merge(
		tawhed_picks_query( array( 'tax_query' => $tax, 'orderby' => 'date', 'order' => 'DESC', 'posts_per_page' => 12 ) ), // phpcs:ignore WordPress.DB.SlowDBQuery
		tawhed_picks_query( array( 'tax_query' => $tax, 'orderby' => 'rand', 'posts_per_page' => 12 ) ) // phpcs:ignore WordPress.DB.SlowDBQuery
	);
	$seen = array();
	$out  = array();
	foreach ( $posts as $p ) {
		if ( ! isset( $seen[ $p->ID ] ) ) {
			$seen[ $p->ID ] = true;
			$out[]          = tawhed_pick_item( $p );
		}
	}
	set_transient( $key, $out, 6 * HOUR_IN_SECONDS );
	return $out;
}
