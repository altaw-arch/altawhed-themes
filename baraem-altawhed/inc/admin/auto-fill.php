<?php
/**
 * Pictures and durations of the episodes, completed by themselves while the dashboard is open (assets/admin/auto-fill.js).
 *
 *  - Picture: an episode on Google Drive whose picture is missing, or is shared with other episodes (the old site gave
 *    every episode of a series its series' picture), takes the picture Drive shows for its own file. An episode with
 *    a picture of its own is left as it is. The server imports it (a browser cannot read Drive's pictures), three a
 *    request.
 *  - Duration: a Google Drive episode or an MP4 file is read by the server from a few of its bytes
 *    (baraem_remote_mp4_duration()); YouTube and other files are read in the browser, one at a time.
 * An item that could not be completed is tried again only later (a day for a picture, a week for a duration: meta
 * _baraem_gd_img / _baraem_dur_tried hold the time), so nothing is asked again in a loop.
 *
 * REST (baraem/v1, edit_others_posts): GET auto/todo · POST auto/images · POST auto/duration { id, duration }
 */

defined( 'ABSPATH' ) || exit;

/** Drive episodes whose picture is to be taken from Drive: [ids]. Two light queries, whatever the number of episodes. */
function baraem_auto_image_todo( $limit ) {
	global $wpdb;
	$types = "'" . implode( "','", array_map( 'esc_sql', baraem_types() ) ) . "'";
	// phpcs:disable WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL
	// Pictures used by more than one item (a series' picture given to all its episodes).
	$shared = array_flip( $wpdb->get_col( "SELECT meta_value FROM {$wpdb->postmeta} WHERE meta_key = '_thumbnail_id' AND meta_value <> '' GROUP BY meta_value HAVING COUNT(*) > 1" ) );
	$rows   = $wpdb->get_results(
		$wpdb->prepare(
			"SELECT p.ID AS id, t.meta_value AS thumb FROM {$wpdb->posts} p
			JOIN {$wpdb->postmeta} k ON k.post_id = p.ID AND k.meta_key = 'baraem_media_kind' AND k.meta_value = 'drive'
			LEFT JOIN {$wpdb->postmeta} t ON t.post_id = p.ID AND t.meta_key = '_thumbnail_id'
			LEFT JOIN {$wpdb->postmeta} d ON d.post_id = p.ID AND d.meta_key = '_baraem_gd_img'
			WHERE p.post_type IN ($types) AND p.post_status IN ('publish','draft','future','private')
			AND ( d.meta_value IS NULL OR ( d.meta_value <> '1' AND CAST(d.meta_value AS UNSIGNED) <= %d ) )
			ORDER BY p.post_date DESC",
			time() - DAY_IN_SECONDS
		)
	);
	// phpcs:enable
	$out = array();
	foreach ( (array) $rows as $r ) {
		if ( ! (int) $r->thumb || isset( $shared[ $r->thumb ] ) ) {
			$out[] = (int) $r->id;
			if ( count( $out ) >= $limit ) {
				break;
			}
		}
	}
	return $out;
}

/** Items with a link and no duration, not tried yet: [ [id, type, url, youtube id], … ]. */
function baraem_auto_duration_todo( $limit ) {
	global $wpdb;
	$types = "'" . implode( "','", array_map( 'esc_sql', baraem_types() ) ) . "'";
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL
	$rows = $wpdb->get_results( $wpdb->prepare( "SELECT p.ID AS id, p.post_type AS type, u.meta_value AS url FROM {$wpdb->posts} p JOIN {$wpdb->postmeta} u ON u.post_id = p.ID AND u.meta_key = 'baraem_media_url' AND u.meta_value <> '' LEFT JOIN {$wpdb->postmeta} d ON d.post_id = p.ID AND d.meta_key = 'baraem_duration' WHERE p.post_type IN ($types) AND p.post_status IN ('publish','draft','future','private') AND ( d.meta_value IS NULL OR d.meta_value = '' OR d.meta_value = '0' ) AND NOT EXISTS ( SELECT 1 FROM {$wpdb->postmeta} x WHERE x.post_id = p.ID AND x.meta_key = '_baraem_dur_tried' AND ( x.meta_value = '1' OR CAST(x.meta_value AS UNSIGNED) > %d ) ) ORDER BY p.post_date DESC LIMIT %d", time() - 7 * DAY_IN_SECONDS, $limit ) );
	$out  = array();
	foreach ( (array) $rows as $r ) {
		$d     = baraem_detect_link( $r->url );
		$out[] = array(
			'id'    => (int) $r->id,
			'video' => 'baraem_video' === $r->type,
			'yt'    => (string) ( $d['youtube_id'] ?? '' ),
			'drive' => (string) ( $d['drive_id'] ?? '' ),
			'url'   => $r->url,
		);
	}
	return $out;
}

add_action(
	'rest_api_init',
	function () {
		$can = fn() => current_user_can( 'edit_others_posts' );
		register_rest_route(
			'baraem/v1',
			'/auto/todo',
			array(
				'methods'             => 'GET',
				'permission_callback' => $can,
				'callback'            => fn() => rest_ensure_response(
					array(
						'images'    => count( baraem_auto_image_todo( 1000 ) ),
						'durations' => baraem_auto_duration_todo( 20 ),
					)
				),
			)
		);
		register_rest_route(
			'baraem/v1',
			'/auto/images',
			array(
				'methods'             => 'POST',
				'permission_callback' => fn() => current_user_can( 'edit_others_posts' ) && current_user_can( 'upload_files' ),
				'callback'            => function () {
					$done = 0;
					foreach ( baraem_auto_image_todo( 3 ) as $id ) {
						update_post_meta( $id, '_baraem_gd_img', time() ); // tried: asked again only a day later (Drive may have been unreachable)
						$drive = baraem_drive_id( (string) get_post_meta( $id, 'baraem_media_url', true ) );
						if ( ! $drive ) {
							continue;
						}
						$req = new WP_REST_Request( 'POST', '/baraem/v1/image' );
						$req->set_param( 'url', baraem_drive_thumb( $drive ) );
						$req->set_param( 'title', get_the_title( $id ) );
						$req->set_param( 'key', 'gd:' . $drive );
						$res = baraem_rest_import_image( $req );
						if ( is_wp_error( $res ) ) {
							continue; // the episode keeps the picture it had
						}
						$att = (int) ( $res->get_data()['id'] ?? 0 );
						if ( $att ) {
							set_post_thumbnail( $id, $att );
							update_post_meta( $id, '_baraem_gd_img', 1 );
							++$done;
						}
					}
					if ( $done ) {
						baraem_front_invalidate();
					}
					return rest_ensure_response( array( 'done' => $done, 'left' => count( baraem_auto_image_todo( 1000 ) ) ) );
				},
			)
		);
		// Google Drive episodes and MP4 files: read by the server (a few small requests per file), two a request.
		register_rest_route(
			'baraem/v1',
			'/auto/server-durations',
			array(
				'methods'             => 'POST',
				'permission_callback' => $can,
				'callback'            => function () {
					$done = 0;
					$n    = 0;
					foreach ( baraem_auto_duration_todo( 40 ) as $x ) {
						if ( $x['yt'] || ( ! $x['drive'] && ! preg_match( '~\.(mp4|m4v|mov|m4a)(\?|$)~i', $x['url'] ) ) ) {
							continue; // YouTube and other files: read in the browser
						}
						if ( ++$n > 2 ) {
							break;
						}
						$d = baraem_remote_mp4_duration( baraem_media_bytes_url( $x['url'] ) );
						if ( $d > 0 ) {
							update_post_meta( $x['id'], 'baraem_duration', $d );
							baraem_front_invalidate();
							++$done;
						}
						update_post_meta( $x['id'], '_baraem_dur_tried', $d > 0 ? 1 : time() );
					}
					return rest_ensure_response( array( 'done' => $done, 'more' => $n > 2 ) );
				},
			)
		);
		register_rest_route(
			'baraem/v1',
			'/auto/duration',
			array(
				'methods'             => 'POST',
				'permission_callback' => $can,
				'args'                => array(
					'id'       => array( 'required' => true, 'type' => 'integer' ),
					'duration' => array( 'type' => 'integer', 'default' => 0 ),
				),
				'callback'            => function ( WP_REST_Request $req ) {
					$id = (int) $req['id'];
					if ( ! in_array( get_post_type( $id ), baraem_types(), true ) || ! current_user_can( 'edit_post', $id ) ) {
						return new WP_Error( 'baraem_auto', 'مادة غير معروفة', array( 'status' => 404 ) );
					}
					$d = max( 0, (int) $req['duration'] );
					if ( $d > 0 ) {
						update_post_meta( $id, 'baraem_duration', $d );
						baraem_front_invalidate();
					}
					update_post_meta( $id, '_baraem_dur_tried', $d > 0 ? 1 : time() ); // unread: tried again a week later
					return rest_ensure_response( array( 'ok' => true ) );
				},
			)
		);
	}
);

// On every dashboard screen of our frame: the quiet worker (it does nothing when nothing is missing).
add_action(
	'admin_enqueue_scripts',
	function () {
		if ( ! function_exists( 'baraem_shell_on' ) || ! baraem_shell_on() || ! current_user_can( 'edit_others_posts' ) ) {
			return;
		}
		wp_enqueue_script( 'baraem-auto-fill', BARAEM_URI . '/assets/admin/auto-fill.js', array( 'wp-api-fetch' ), baraem_asset_ver( 'assets/admin/auto-fill.js' ), true );
	}
);

/*
 * A picture chosen in the dashboard is the editor's: the filler took Drive's in its place when the same picture was used by
 * another episode too (26 Dec 2026). Marked as tried «for ever»; taking the picture away gives the item back to the filler.
 */
add_filter(
	'rest_request_before_callbacks',
	function ( $res, $handler, $req ) {
		$GLOBALS['baraem_by_hand'] = $req instanceof WP_REST_Request && 0 === strpos( $req->get_route(), '/wp/v2/baraem_' );
		return $res;
	},
	10,
	3
);
function baraem_hand_picture( $meta_id, $post_id, $key ) {
	if ( '_thumbnail_id' === $key && ! empty( $GLOBALS['baraem_by_hand'] ) ) {
		update_post_meta( $post_id, '_baraem_gd_img', '9999999999' );
	}
}
add_action( 'added_post_meta', 'baraem_hand_picture', 10, 3 );
add_action( 'updated_post_meta', 'baraem_hand_picture', 10, 3 );
add_action(
	'deleted_post_meta',
	function ( $ids, $post_id, $key ) {
		if ( '_thumbnail_id' === $key ) {
			delete_post_meta( $post_id, '_baraem_gd_img', '9999999999' );
		}
	},
	10,
	3
);
