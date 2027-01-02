<?php
/**
 * Suggested videos and audio for the floating window (assets/site/install.js; owner's request, 9 Dec 2026), and the
 * counts that make «الأكثر رواجًا» possible:
 * - POST tawhed/v1/count-media { kind: view, id } (a video's, an article's or a consultation's page opened, a lesson watched) or { kind: play, src } (an audio file started in
 *   the site's player; found by its address). One count per device, item and kind every 12 hours, as for books
 *   (tawhed_count_once(), inc/front/counts.php). → { ok, id, n: the item's number now }. Stored in _tawhed_views / _tawhed_plays
 *   (with «_», so counting never rebuilds the site's data file).
 * - GET tawhed/v1/picks[?sk=<sheikh term id>] → { pick: [...], sk: [...] }: «اخترنا لك» = the most played / viewed, the
 *   newest and a few at random (mixed, about 60); sk = that sheikh's items (for «حسب اهتمامك»). Each item:
 *   { id, src (audio file), k: a|v, t, u, w, img }. Kept 6 hours; the visitor's interests never reach the server, only a sheikh's id.
 */

defined( 'ABSPATH' ) || exit;

add_action(
	'rest_api_init',
	function () {
		register_rest_route(
			'tawhed/v1',
			'/count-media',
			array(
				'methods'             => 'POST',
				'permission_callback' => '__return_true',
				'args'                => array(
					'kind' => array( 'required' => true, 'type' => 'string', 'enum' => array( 'view', 'play' ) ),
					'id'   => array( 'type' => 'integer', 'default' => 0 ),
					'src'  => array( 'type' => 'string', 'default' => '' ),
					'v'    => array( 'type' => 'string', 'default' => '' ), // the device (views.js)
				),
				'callback'            => function ( WP_REST_Request $req ) {
					$kind = $req['kind'];
					$id   = 0;
					if ( 'view' === $kind ) {
						$id = (int) $req['id'];
						$ok = in_array( get_post_type( $id ), tawhed_types_with( array( 'tawhed_video', 'tawhed_audio', 'tawhed_article', 'tawhed_consult', 'tawhed_msh' ) ), true ); // tawhed_audio: a lesson watched
					} else {
						// The file's address as the player plays it: the item whose media address it is.
						$src = esc_url_raw( (string) $req['src'] );
						if ( '' !== $src ) {
							global $wpdb;
							// The player's address has its Arabic letters and spaces encoded (tawhed_safe_url); the saved one may have
							// them as they were written, so plays of files with Arabic names were never counted (22 Dec 2026).
							$raw = rawurldecode( $src );
							$as  = array_values( array_unique( array( $src, $raw, str_replace( ' ', '%20', $raw ) ) ) );
							$id  = (int) $wpdb->get_var( $wpdb->prepare( "SELECT m.post_id FROM {$wpdb->postmeta} m JOIN {$wpdb->posts} p ON p.ID = m.post_id WHERE p.post_status = 'publish' AND p.post_type IN ('tawhed_audio','tawhed_recitation') AND m.meta_key = 'tawhed_media_url' AND m.meta_value IN (" . implode( ',', array_fill( 0, count( $as ), '%s' ) ) . ') LIMIT 1', $as ) ); // phpcs:ignore WordPress.DB
							$id  = $id ?: (int) apply_filters( 'tawhed_item_of_file', 0, $as );
							// Two items may share one file: the one played, when it is really its file.
							$own = (int) $req['id'];
							if ( $own && $own !== $id && in_array( (string) get_post_meta( $own, 'tawhed_media_url', true ), $as, true ) ) {
								$id = $own;
							}
						}
						$ok = $id && in_array( get_post_type( $id ), tawhed_types_with( array( 'tawhed_audio', 'tawhed_recitation' ) ), true );
					}
					if ( ! $ok || 'publish' !== get_post_status( $id ) ) {
						return rest_ensure_response( array( 'ok' => false ) ); // nothing to count; never an error for the visitor
					}
					tawhed_count_once( $id, $kind, $req['v'] );
					// The item's number now, for the page to show at once (views.js).
					$n = tawhed_num( 'view_on' ) ? ( tawhed_views_query( 'm.post_id = %d', array( $id ), 1 )[ $id ] ?? 0 ) : 0;
					return rest_ensure_response( array( 'ok' => true, 'id' => $id, 'n' => $n ) );
				},
			)
		);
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
	return apply_filters( 'tawhed_pick_item', array(
		'id'  => ( 'tawhed_video' === $p->post_type ? 'v' : 'a' ) . $p->ID,
		'src' => $src, // an audio file: ▶ plays it in the site's player (an item without one opens its page)
		'k'   => 'tawhed_video' === $p->post_type ? 'v' : 'a',
		't'   => function_exists( 'tawhed_data_title' ) ? tawhed_data_title( $p ) : html_entity_decode( wp_strip_all_tags( get_the_title( $p ) ), ENT_QUOTES, 'UTF-8' ), // plain text, as in the data files
		'u'   => get_permalink( $p ),
		'w'   => $t && ! is_wp_error( $t ) ? tawhed_sheikh_fullname( $t[0] ) : '',
		'img' => tawhed_safe_url( $img ),
	), $p );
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
