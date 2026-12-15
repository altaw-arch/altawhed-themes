<?php
/**
 * REST endpoints used by the editors.
 *
 * POST baraem/v1/inspect   { url, raw_title? } → what the link is, plus title/sheikh suggestions for YouTube.
 *                          raw_title: the title the browser fetched itself, when the server cannot reach YouTube.
 * POST baraem/v1/image     { url, title }   → imports an image into the media library (e.g. the video's thumbnail)
 */

defined( 'ABSPATH' ) || exit;

add_action(
	'rest_api_init',
	function () {
		register_rest_route(
			'baraem/v1',
			'/inspect',
			array(
				'methods'             => 'POST',
				'permission_callback' => function () {
					return current_user_can( 'edit_posts' );
				},
				'args'                => array(
					'url'       => array( 'required' => true, 'type' => 'string' ),
					'raw_title' => array( 'type' => 'string', 'default' => '' ),
				),
				'callback'            => 'baraem_rest_inspect',
			)
		);
		register_rest_route(
			'baraem/v1',
			'/image',
			array(
				'methods'             => 'POST',
				'permission_callback' => function () {
					return current_user_can( 'upload_files' );
				},
				'args'                => array(
					'url'   => array( 'required' => true, 'type' => 'string' ),
					'title' => array( 'type' => 'string', 'default' => '' ),
					// The importer's key for this picture: imported once, whatever the browser retries.
					'key'   => array( 'type' => 'string', 'default' => '' ),
				),
				'callback'            => 'baraem_rest_import_image',
			)
		);
	}
);

function baraem_rest_inspect( WP_REST_Request $req ) {
	$url  = esc_url_raw( $req['url'] );
	$info = baraem_detect_link( $url );
	if ( 'youtube' === $info['kind'] ) {
		$id       = $info['youtube_id'];
		$watch    = 'https://www.youtube.com/watch?v=' . $id;
		$given    = sanitize_text_field( $req['raw_title'] );
		if ( $given ) {
			$data = array( 'title' => $given );
		} else {
			// Short timeout: a slow outside server must never hold a PHP worker; the editor falls back to the browser.
			$response = wp_remote_get( 'https://www.youtube.com/oembed?format=json&url=' . rawurlencode( $watch ), array( 'timeout' => 6 ) );
			$data     = is_wp_error( $response ) ? null : json_decode( wp_remote_retrieve_body( $response ), true );
		}
		if ( is_array( $data ) && ! empty( $data['title'] ) ) {
			$split               = baraem_split_title_and_sheikh( $data['title'] );
			$info['raw_title']   = $data['title'];
			$info['title']       = $split['title'];
			$info['sheikh_id']   = $split['sheikh_id'];
			$info['channel']     = $data['author_name'] ?? '';
			// A numbered lesson: its series and place in it, and the site's series of that name if there is one.
			$ser = function_exists( 'baraem_title_series' ) ? baraem_title_series( $info['title'] ) : null;
			if ( $ser && '' !== $ser['name'] ) {
				$info['series_name']  = $ser['name'];
				$info['series_order'] = $ser['order'];
				$info['series_id']    = baraem_title_series_find( $ser['name'], (int) $split['sheikh_id'] );
			}
		} else {
			$info['lookup_error'] = 'تعذّر جلب بيانات الفيديو من يوتيوب. يمكنك كتابة العنوان يدويًا.';
		}
		$info['thumbnail'] = 'https://i.ytimg.com/vi/' . $id . '/maxresdefault.jpg';
		$info['thumbnail_fallback'] = 'https://i.ytimg.com/vi/' . $id . '/hqdefault.jpg';
	} elseif ( 'drive' === $info['kind'] ) {
		// A shared Drive file's picture (a frame Google chose); the server imports it, a browser cannot read it.
		$info['thumbnail'] = baraem_drive_thumb( $info['drive_id'] );
		// Its file name (as the title) and duration, read by this server.
		$meta = baraem_drive_meta( $info['drive_id'] );
		if ( $meta ) {
			$info['title']    = $meta['title'];
			$info['duration'] = $meta['duration'];
		} else {
			$info['lookup_error'] = 'تعذّرت قراءة الملف من Google Drive: تأكد أنه مشارك «لأي شخص لديه الرابط».';
		}
		$info['site_player'] = '' !== baraem_drive_stream( $info['drive_id'] );
	}
	return rest_ensure_response( $info );
}

function baraem_rest_import_image( WP_REST_Request $req ) {
	require_once ABSPATH . 'wp-admin/includes/media.php';
	require_once ABSPATH . 'wp-admin/includes/file.php';
	require_once ABSPATH . 'wp-admin/includes/image.php';
	$url = esc_url_raw( $req['url'] );
	if ( ! wp_http_validate_url( $url ) ) {
		return new WP_Error( 'baraem_image', 'رابط الصورة غير صالح.', array( 'status' => 400 ) );
	}
	$key = (string) $req['key'];
	if ( '' !== $key && function_exists( 'baraem_importer_media_find' ) ) {
		$have = baraem_importer_media_find( $key );
		if ( $have ) {
			return rest_ensure_response( array( 'id' => $have, 'url' => wp_get_attachment_image_url( $have, 'medium_large' ), 'existing' => true ) );
		}
	}
	// The server fetches the picture itself, so it works for sites that do not let the browser read their images
	// (the old site included). Short timeout: a slow outside server must never hold a PHP worker for long.
	$tmp = baraem_download_capped( $url, 20, 20 * MB_IN_BYTES ); // a picture: 20 MB at most
	if ( is_wp_error( $tmp ) ) {
		return new WP_Error( 'baraem_image', 'تعذّر جلب الصورة: ' . $tmp->get_error_message(), array( 'status' => 400 ) );
	}
	// The file's real type decides, not its link: links like thumb.php?src=… or /image?id=5 carry no extension.
	$mime = wp_get_image_mime( $tmp );
	$exts = array( 'image/jpeg' => 'jpg', 'image/png' => 'png', 'image/gif' => 'gif', 'image/webp' => 'webp' );
	if ( ! $mime || ! isset( $exts[ $mime ] ) ) {
		wp_delete_file( $tmp );
		return new WP_Error( 'baraem_image', 'الرابط لا يؤدي إلى صورة.', array( 'status' => 400 ) );
	}
	$name = sanitize_file_name( rawurldecode( wp_basename( (string) wp_parse_url( $url, PHP_URL_PATH ) ) ) );
	$name = preg_replace( '/\.[^.]*$/', '', $name ) ?: 'image-' . time();
	$name .= '.' . $exts[ $mime ];
	$id = media_handle_sideload( array( 'name' => $name, 'tmp_name' => $tmp ), 0, sanitize_text_field( $req['title'] ) );
	if ( is_wp_error( $id ) ) {
		wp_delete_file( $tmp );
		return new WP_Error( 'baraem_image', 'تعذّر استيراد الصورة: ' . $id->get_error_message(), array( 'status' => 400 ) );
	}
	$title = sanitize_text_field( $req['title'] );
	if ( $title ) {
		update_post_meta( $id, '_wp_attachment_image_alt', $title );
	}
	if ( '' !== $key && function_exists( 'baraem_importer_media_remember' ) ) {
		baraem_importer_media_remember( $key, $id );
	}
	return rest_ensure_response(
		array(
			'id'  => $id,
			'url' => wp_get_attachment_image_url( $id, 'medium_large' ),
		)
	);
}
