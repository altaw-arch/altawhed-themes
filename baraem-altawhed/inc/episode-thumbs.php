<?php
/**
 * «مجلد صور الحلقات» (2.0.13): one shared Google Drive folder holding a picture for each Drive video, named
 * <the video's Drive file ID>.jpg (made from the middle of the episode by the thumbnails tool). When it is set in
 * «خيارات الموقع», that picture replaces the automatic Drive picture everywhere the site shows the episode.
 *
 * - A picture chosen by hand always wins: the folder's picture only replaces an automatic one (no featured image, a
 *   featured image the theme fetched from Drive's own thumbnail, or one the auto-fill tool set).
 * - Visitors never wait for Drive: pages read the saved map only; WP-Cron refreshes it hourly, and saving the setting
 *   (or «تحديث الآن») refreshes it at once. If Drive cannot be read, the previous map stays.
 * - The folder must be shared «أي شخص لديه الرابط – مشاهد».
 */

defined( 'ABSPATH' ) || exit;

/** The folder's ID from the option (accepts the folder's link or its ID). '' = not set. */
function baraem_ep_folder( $raw = null ) {
	$s = trim( (string) ( null === $raw ? get_theme_mod( 'baraem_ep_thumbs_folder', '' ) : $raw ) );
	if ( preg_match( '~/folders/([A-Za-z0-9_-]{10,})~', $s, $m ) || preg_match( '~[?&]id=([A-Za-z0-9_-]{10,})~', $s, $m ) ) {
		return $m[1];
	}
	return preg_match( '~^[A-Za-z0-9_-]{10,}$~', $s ) ? $s : '';
}

/** Map «video Drive ID => picture Drive ID» (saved copy only; never reads Drive during a page). */
function baraem_ep_map() {
	static $map = null;
	if ( null !== $map ) {
		return $map;
	}
	$folder = baraem_ep_folder();
	if ( '' === $folder ) {
		return $map = array();
	}
	$saved = get_option( 'baraem_ep_thumbs' );
	if ( ! is_array( $saved ) || ( $saved['folder'] ?? '' ) !== $folder ) {
		if ( ! get_transient( 'baraem_ep_thumbs_fail' ) && ! wp_next_scheduled( 'baraem_ep_thumbs_refresh_now' ) ) {
			wp_schedule_single_event( time(), 'baraem_ep_thumbs_refresh_now' );
		}
		return $map = array();
	}
	return $map = (array) ( $saved['map'] ?? array() );
}

/**
 * Reads the folder from Drive and saves the map. → number of pictures, or WP_Error (the old map is kept).
 */
function baraem_ep_refresh() {
	$folder = baraem_ep_folder();
	if ( '' === $folder ) {
		delete_option( 'baraem_ep_thumbs' );
		return 0;
	}
	$names = baraem_ep_list( $folder );
	if ( is_wp_error( $names ) ) {
		set_transient( 'baraem_ep_thumbs_fail', 1, 10 * MINUTE_IN_SECONDS ); // no retry for 10 minutes
		return $names;
	}
	delete_transient( 'baraem_ep_thumbs_fail' );
	$map = array();
	foreach ( $names as $img => $name ) {
		if ( preg_match( '~^([A-Za-z0-9_-]{10,})\.jpe?g$~i', (string) $name, $m ) && preg_match( '~^[A-Za-z0-9_-]{10,}$~', (string) $img ) ) {
			$map[ $m[1] ] = (string) $img;
		}
	}
	$old = get_option( 'baraem_ep_thumbs' );
	// Drive answers with an empty page at times: the pictures known are kept (another folder, or none, is a real change).
	if ( ! $map && is_array( $old ) && ( $old['folder'] ?? '' ) === $folder && ! empty( $old['map'] ) ) {
		return count( $old['map'] );
	}
	update_option( 'baraem_ep_thumbs', array( 'folder' => $folder, 'map' => $map, 'time' => time() ), false );
	if ( ! is_array( $old ) || ( $old['map'] ?? null ) !== $map ) {
		baraem_front_invalidate();
		baraem_ep_flush_series_images(); // series cards use their first episode's picture (cached 12 h)
	}
	return count( $map );
}
add_action( 'baraem_ep_thumbs_refresh', 'baraem_ep_refresh' );
add_action( 'baraem_ep_thumbs_refresh_now', 'baraem_ep_refresh' );
add_action(
	'init',
	function () {
		if ( '' !== baraem_ep_folder() && ! wp_next_scheduled( 'baraem_ep_thumbs_refresh' ) ) {
			wp_schedule_event( time() + HOUR_IN_SECONDS, 'hourly', 'baraem_ep_thumbs_refresh' );
		}
	}
);
add_action( 'switch_theme', fn() => wp_clear_scheduled_hook( 'baraem_ep_thumbs_refresh' ) );

/** Clears the cached series pictures (baraem_series_image) so they pick up new episode pictures. */
function baraem_ep_flush_series_images() {
	global $wpdb;
	$wpdb->query( "DELETE FROM {$wpdb->options} WHERE option_name LIKE '\\_transient\\_baraem\\_simg\\_%' OR option_name LIKE '\\_transient\\_timeout\\_baraem\\_simg\\_%'" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
}

/**
 * The folder's files [ID => name]: the Drive API when the site has a key that works from the server, else the public
 * embedded folder view. → array, or WP_Error.
 */
function baraem_ep_list( $folder ) {
	$key = preg_replace( '/[^A-Za-z0-9_\-]/', '', (string) get_theme_mod( 'baraem_drive_key', '' ) );
	if ( '' !== $key ) {
		$out   = array();
		$token = '';
		for ( $page = 0; $page < 20; $page++ ) {
			$q = array(
				'q'                         => "'" . $folder . "' in parents and trashed=false",
				'fields'                    => 'nextPageToken,files(id,name)',
				'pageSize'                  => 1000,
				'supportsAllDrives'         => 'true',
				'includeItemsFromAllDrives' => 'true',
				'key'                       => $key,
			);
			if ( $token ) {
				$q['pageToken'] = $token;
			}
			$r = wp_remote_get( 'https://www.googleapis.com/drive/v3/files?' . http_build_query( $q ), array( 'timeout' => 15, 'headers' => array( 'Referer' => home_url( '/' ) ) ) );
			if ( is_wp_error( $r ) || 200 !== wp_remote_retrieve_response_code( $r ) ) {
				$out = null; // e.g. the key is limited to visitors' browsers: fall back to the public view below
				break;
			}
			$j = json_decode( wp_remote_retrieve_body( $r ), true );
			foreach ( (array) ( $j['files'] ?? array() ) as $f ) {
				$out[ (string) $f['id'] ] = (string) $f['name'];
			}
			$token = (string) ( $j['nextPageToken'] ?? '' );
			if ( '' === $token ) {
				break;
			}
		}
		if ( null !== $out ) {
			return $out;
		}
	}
	$r = wp_remote_get( 'https://drive.google.com/embeddedfolderview?id=' . rawurlencode( $folder ), array( 'timeout' => 15, 'headers' => array( 'User-Agent' => 'Mozilla/5.0 (compatible; BaraemTheme/2.0)' ) ) );
	if ( is_wp_error( $r ) ) {
		return $r;
	}
	if ( 200 !== wp_remote_retrieve_response_code( $r ) ) {
		return new WP_Error( 'baraem_ep', 'تعذّرت قراءة المجلد (رمز ' . (int) wp_remote_retrieve_response_code( $r ) . '). تأكد أنه مشارك: «أي شخص لديه الرابط».' );
	}
	$out = array();
	foreach ( preg_split( '/(?=<div[^>]+id="entry-)/', wp_remote_retrieve_body( $r ) ) as $block ) {
		if ( ! preg_match( '/^<div[^>]+id="entry-([A-Za-z0-9_-]{10,})"/', $block, $m ) || ! preg_match( '/class="flip-entry-title"[^>]*>([\s\S]*?)<\/div>/', $block, $t ) ) {
			continue;
		}
		$out[ $m[1] ] = trim( html_entity_decode( wp_strip_all_tags( $t[1] ), ENT_QUOTES, 'UTF-8' ) );
	}
	return $out;
}

/** True when the item's featured image is an automatic one (none, Drive's own thumbnail, or set by auto-fill). */
function baraem_ep_image_is_auto( $post_id ) {
	$att = (int) get_post_thumbnail_id( $post_id );
	if ( ! $att ) {
		return true;
	}
	if ( 1 === (int) get_post_meta( $post_id, '_baraem_gd_img', true ) ) {
		return true; // auto-fill set it from Drive
	}
	// Pictures fetched from drive.google.com/thumbnail?id=… are saved as thumbnail.<ext> (thumbnail-1.webp, …).
	$file = wp_basename( (string) get_post_meta( $att, '_wp_attached_file', true ) );
	return (bool) preg_match( '/^thumbnail(-\d+)*(-scaled)?\.(jpe?g|png|webp|gif)$/i', $file );
}

/** The folder's picture for an item, sized for $size, or '' (no folder, no picture, or a hand-picked image). */
function baraem_ep_thumb( $post_id, $size = 'baraem-card' ) {
	$map = baraem_ep_map();
	if ( ! $map ) {
		return '';
	}
	$drive = function_exists( 'baraem_drive_id' ) ? baraem_drive_id( (string) get_post_meta( $post_id, 'baraem_media_url', true ) ) : '';
	if ( '' === $drive || empty( $map[ $drive ] ) || ! baraem_ep_image_is_auto( $post_id ) ) {
		return '';
	}
	$w = array( 'thumbnail' => 'w320', 'medium' => 'w640', 'baraem-card' => 'w640', 'medium_large' => 'w800', 'large' => 'w1280', 'full' => 'w1280' );
	return 'https://drive.google.com/thumbnail?id=' . rawurlencode( $map[ $drive ] ) . '&sz=' . ( $w[ $size ] ?? 'w640' );
}

/* ---------- «خيارات الموقع»: status and «تحديث الآن» ---------- */
function baraem_ep_status() {
	$saved = get_option( 'baraem_ep_thumbs' );
	$ok    = is_array( $saved ) && ( $saved['folder'] ?? '' ) === baraem_ep_folder() && '' !== baraem_ep_folder();
	return array(
		'folder' => (string) get_theme_mod( 'baraem_ep_thumbs_folder', '' ),
		'count'  => $ok ? count( (array) $saved['map'] ) : 0,
		'time'   => $ok ? (int) $saved['time'] : 0,
	);
}

add_action(
	'rest_api_init',
	function () {
		register_rest_route(
			'baraem/v1',
			'/ep-thumbs-refresh',
			array(
				'methods'             => 'POST',
				'permission_callback' => fn() => current_user_can( 'edit_theme_options' ),
				'callback'            => function () {
					if ( '' === baraem_ep_folder() ) {
						return new WP_Error( 'baraem_ep', 'ضع رابط المجلد أولًا ثم احفظ.', array( 'status' => 400 ) );
					}
					$n = baraem_ep_refresh();
					if ( is_wp_error( $n ) ) {
						return new WP_Error( 'baraem_ep', $n->get_error_message(), array( 'status' => 400 ) );
					}
					return rest_ensure_response( baraem_ep_status() );
				},
			)
		);
	}
);
