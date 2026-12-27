<?php
/**
 * Importer: reads the current site (altawhed.net) and brings its content into the theme's sections, for review.
 *
 * The reading, parsing and creating all happen in the browser (assets/admin/importer.js):
 * - the old site's REST API is read directly from the browser (it sends CORS headers); this file only offers a
 *   small cached proxy as a fallback, for when the browser cannot read it;
 * - items are created through the core REST endpoints of the section post types, as drafts by default;
 * - images are uploaded from the browser when it can read them, otherwise through the theme's /tawhed/v1/image route.
 *
 * This file adds: the screen (Tools → استيراد من الموقع الحالي), two post meta keys to remember where an item came
 * from (and so never import it twice), and a few REST routes: the saved category mapping, the list of items already
 * imported, the map of already-imported images, and the proxy.
 */

defined( 'ABSPATH' ) || exit;

const TAWHED_IMPORT_SOURCE = 'https://altawhed.net/';

/* ---------- Where an item came from ---------- */

add_action(
	'init',
	function () {
		foreach ( tawhed_sections() as $s ) {
			register_post_meta(
				$s['type'],
				'tawhed_source_id',
				array(
					'type'              => 'integer',
					'single'            => true,
					'show_in_rest'      => true,
					'sanitize_callback' => 'absint',
					'auth_callback'     => fn() => current_user_can( 'edit_posts' ),
				)
			);
			register_post_meta(
				$s['type'],
				'tawhed_source_url',
				array(
					'type'              => 'string',
					'single'            => true,
					'show_in_rest'      => true,
					'sanitize_callback' => 'esc_url_raw',
					'auth_callback'     => fn() => current_user_can( 'edit_posts' ),
				)
			);
		}
	},
	20
);

/* ---------- Screen ---------- */

add_action(
	'admin_menu',
	function () {
		$GLOBALS['tawhed_importer_hook'] = add_management_page( 'استيراد من الموقع الحالي', 'استيراد من الموقع الحالي', 'manage_options', 'tawhed-importer', 'tawhed_importer_render' );
	}
);

function tawhed_importer_render() {
	// The old posts hidden by «المحتوى القديم» cannot be read by the import (it reads published posts only).
	$hidden = function_exists( 'tawhed_old_hidden_count' ) ? tawhed_old_hidden_count() : 0;
	$note   = $hidden ? '<div class="tve" dir="rtl"><div class="tve-notice bad"><i class="ti ti-alert-circle"></i><div>' . esc_html( 'المحتوى القديم مُخفى أو في السلة (' . $hidden . ' منشورًا)، والنقل لا يقرأ إلا المنشور. أعِده أولًا من ' ) . '<a href="' . esc_url( admin_url( 'tools.php?page=tawhed-old-content' ) ) . '">«المحتوى القديم»</a>.</div></div></div>' : '';
	echo '<div class="wrap">' . tawhed_import_tabs( 'tawhed-importer' ) . $note . '<div id="tawhed-screen" class="tve tvi" dir="rtl"><p class="tve-loading">' . esc_html( 'جارٍ تحميل أداة الاستيراد…' ) . '</p></div></div>';
}

add_action(
	'admin_enqueue_scripts',
	function ( $hook ) {
		if ( empty( $GLOBALS['tawhed_importer_hook'] ) || $hook !== $GLOBALS['tawhed_importer_hook'] ) {
			return;
		}
		tawhed_enqueue_admin_base();
		wp_enqueue_style( 'tawhed-importer', TAWHED_URI . '/assets/admin/importer.css', array( 'tawhed-admin' ), TAWHED_VERSION . '.' . filemtime( TAWHED_DIR . '/assets/admin/importer.css' ) );
		wp_enqueue_script( 'tawhed-importer', TAWHED_URI . '/assets/admin/importer.js', array( 'wp-api-fetch', 'tawhed-combo', 'tawhed-admin-common' ), TAWHED_VERSION . '.' . filemtime( TAWHED_DIR . '/assets/admin/importer.js' ), true );
		wp_add_inline_script(
			'tawhed-importer',
			'window.TAWHED_IMP = ' . wp_json_encode( tawhed_importer_data(), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP ) . ';',
			'before'
		);
	}
);

/** Everything the screen needs at once. */
function tawhed_importer_data() {
	$sections = array();
	$cats     = array();
	foreach ( tawhed_sections() as $key => $s ) {
		$sections[ $key ] = array(
			'type'    => $s['type'],
			'plural'  => $s['plural'],
			'single'  => $s['single'],
			'ti'      => $s['ti'],
			'catTax'  => $s['cat'][0] ?? '',
			'people'  => (bool) $s['people'],
			'series'  => (bool) $s['series'],
			'media'   => $s['media'],
			'image'   => (bool) $s['image'],
			'attach'  => (bool) $s['attachments'],
			'fields'  => array_keys( $s['fields'] ),
			'richBody' => (bool) $s['body'][1],
		);
		if ( $s['cat'] ) {
			$cats[ $s['cat'][0] ] = tawhed_admin_terms( $s['cat'][0] );
		}
	}
	return array(
		'source'     => tawhed_import_source(),
		'auto'       => (bool) get_option( 'tawhed_import_pending' ) && ! get_option( 'tawhed_import_done' ),
		'sections'   => $sections,
		'cats'       => $cats,
		'sheikhs'    => tawhed_admin_sheikhs(),
		'seriesList' => tawhed_admin_series(),
		'topics'     => tawhed_get_topics(),
		'mapping'    => tawhed_importer_get_mapping(),
		'imported'   => tawhed_importer_imported(),
		'media'      => (object) tawhed_importer_media_map(),
		'libraries'  => array_map( fn( $k ) => tawhed_screen_url( $k, 'library' ), array_combine( array_keys( tawhed_sections() ), array_keys( tawhed_sections() ) ) ),
	);
}

/* ---------- Saved state ---------- */

/*
 * Imported pictures: old image (its attachment id on the old site «m123», or its address) => the attachment here.
 * Each key is kept on the attachment itself (post meta _tawhed_import_key), written in one step. Before 0.6.1 they were
 * all in one option that every image read and wrote back whole: two images at once lost one of the two keys, and the
 * lost picture was downloaded and copied again on the next visit. That option is still read, for what it holds.
 */
function tawhed_importer_media_key( $key ) {
	return substr( preg_replace( '/[\x00-\x1F\x7F<>"]/', '', wp_unslash( (string) $key ) ), 0, 300 ); // addresses keep their %XX
}

/** Every key => attachment id (only attachments that still exist). */
function tawhed_importer_media_map() {
	global $wpdb;
	$map = array();
	foreach ( (array) get_option( 'tawhed_import_media', array() ) as $k => $id ) {
		if ( 'attachment' === get_post_type( (int) $id ) ) {
			$map[ $k ] = (int) $id;
		}
	}
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery
	$rows = $wpdb->get_results( "SELECT m.meta_value AS k, m.post_id AS id FROM {$wpdb->postmeta} m JOIN {$wpdb->posts} p ON p.ID = m.post_id AND p.post_type = 'attachment' WHERE m.meta_key = '_tawhed_import_key'" );
	foreach ( $rows as $r ) {
		$map[ $r->k ] = (int) $r->id;
	}
	return $map;
}

/** The attachment already imported for a key, or 0. */
function tawhed_importer_media_find( $key ) {
	global $wpdb;
	$key = tawhed_importer_media_key( $key );
	if ( '' === $key ) {
		return 0;
	}
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery
	$id = (int) $wpdb->get_var( $wpdb->prepare( "SELECT m.post_id FROM {$wpdb->postmeta} m JOIN {$wpdb->posts} p ON p.ID = m.post_id AND p.post_type = 'attachment' WHERE m.meta_key = '_tawhed_import_key' AND m.meta_value = %s LIMIT 1", $key ) );
	if ( ! $id ) {
		$old = (array) get_option( 'tawhed_import_media', array() );
		$id  = (int) ( $old[ $key ] ?? 0 );
		$id  = 'attachment' === get_post_type( $id ) ? $id : 0;
	}
	return $id;
}

function tawhed_importer_media_remember( $key, $id ) {
	$key = tawhed_importer_media_key( $key );
	if ( '' !== $key && $id && ! in_array( $key, (array) get_post_meta( $id, '_tawhed_import_key' ), true ) ) {
		add_post_meta( $id, '_tawhed_import_key', $key );
	}
}

function tawhed_importer_get_mapping() {
	$m = get_option( 'tawhed_import_mapping', array() );
	return is_array( $m ) ? (object) $m : (object) array();
}

/** One mapping row per old category id. */
function tawhed_importer_sanitize_mapping( $raw ) {
	$roles    = array( 'section', 'sheikh', 'series', 'ignore' );
	$sections = array_keys( tawhed_sections() );
	$out      = array();
	foreach ( (array) $raw as $id => $row ) {
		$id = absint( $id );
		if ( ! $id || ! is_array( $row ) ) {
			continue;
		}
		$role    = in_array( $row['role'] ?? '', $roles, true ) ? $row['role'] : 'ignore';
		$section = in_array( $row['section'] ?? '', $sections, true ) ? $row['section'] : '';
		$out[ $id ] = array(
			'role'       => $role,
			'section'    => $section,
			'cat'        => absint( $row['cat'] ?? 0 ),
			'catNew'     => sanitize_text_field( $row['catNew'] ?? '' ),
			'sheikh'     => absint( $row['sheikh'] ?? 0 ),
			'sheikhNew'  => sanitize_text_field( $row['sheikhNew'] ?? '' ),
			'sheikhDr'   => ! empty( $row['sheikhDr'] ),
			'series'     => absint( $row['series'] ?? 0 ),
			'seriesNew'  => sanitize_text_field( $row['seriesNew'] ?? '' ),
			'scan'       => ! empty( $row['scan'] ),
			'name'       => sanitize_text_field( $row['name'] ?? '' ),
			'path'       => sanitize_text_field( $row['path'] ?? '' ),
			'parent'     => absint( $row['parent'] ?? 0 ),
			'count'      => absint( $row['count'] ?? 0 ),
		);
	}
	return $out;
}

/** Old post id => [new post id, post type, status] for everything imported so far (trash included). */
function tawhed_importer_imported() {
	global $wpdb;
	$types = array_map( fn( $s ) => $s['type'], array_values( tawhed_sections() ) );
	$in    = implode( ',', array_fill( 0, count( $types ), '%s' ) );
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQLPlaceholders
	$rows = $wpdb->get_results( $wpdb->prepare( "SELECT m.meta_value AS src, p.ID AS id, p.post_type AS type, p.post_status AS status FROM {$wpdb->postmeta} m JOIN {$wpdb->posts} p ON p.ID = m.post_id WHERE m.meta_key = 'tawhed_source_id' AND p.post_type IN ($in)", $types ) );
	$out  = array();
	foreach ( $rows as $r ) {
		$out[ (int) $r->src ] = array( (int) $r->id, $r->type, $r->status );
	}
	return (object) $out;
}

/* ---------- REST ---------- */

add_action(
	'rest_api_init',
	function () {
		$admin = fn() => current_user_can( 'manage_options' );
		register_rest_route(
			'tawhed/v1',
			'/importer/mapping',
			array(
				array(
					'methods'             => 'GET',
					'permission_callback' => $admin,
					'callback'            => fn() => rest_ensure_response( tawhed_importer_get_mapping() ),
				),
				array(
					'methods'             => 'POST',
					'permission_callback' => $admin,
					'args'                => array( 'mapping' => array( 'required' => true, 'type' => 'object' ) ),
					'callback'            => function ( WP_REST_Request $req ) {
						$clean = tawhed_importer_sanitize_mapping( $req['mapping'] );
						update_option( 'tawhed_import_mapping', $clean, false );
						return rest_ensure_response( (object) $clean );
					},
				),
			)
		);
		register_rest_route(
			'tawhed/v1',
			'/importer/imported',
			array(
				'methods'             => 'GET',
				'permission_callback' => $admin,
				'callback'            => fn() => rest_ensure_response( tawhed_importer_imported() ),
			)
		);
		// Old image (attachment id on the old site, or its URL) => new attachment id, so a shared image is imported once.
		register_rest_route(
			'tawhed/v1',
			'/importer/media',
			array(
				'methods'             => 'POST',
				'permission_callback' => $admin,
				'args'                => array(
					'key' => array( 'required' => true, 'type' => 'string' ),
					'id'  => array( 'required' => true, 'type' => 'integer' ),
				),
				'callback'            => function ( WP_REST_Request $req ) {
					$key = tawhed_importer_media_key( $req['key'] );
					$id  = absint( $req['id'] );
					if ( ! $key || ! $id || 'attachment' !== get_post_type( $id ) ) {
						return new WP_Error( 'tawhed_media', 'بيانات غير صالحة', array( 'status' => 400 ) );
					}
					tawhed_importer_media_remember( $key, $id );
					return rest_ensure_response( array( 'ok' => true ) );
				},
			)
		);
		// An image already in this site's media library (the theme installed on the current site): its attachment, so
		// the picture is used as it is and never copied. Matched by the old attachment id when it is this site's own,
		// else by its file address (also the resized copies, «-300x300.jpg»). 0 when it is not here.
		register_rest_route(
			'tawhed/v1',
			'/importer/find-image',
			array(
				'methods'             => 'POST',
				'permission_callback' => $admin,
				'args'                => array(
					'url' => array( 'required' => true, 'type' => 'string' ),
					'fm'  => array( 'type' => 'integer', 'default' => 0 ),
				),
				'callback'            => fn( WP_REST_Request $req ) => rest_ensure_response( array( 'id' => tawhed_importer_find_image( (string) $req['url'], absint( $req['fm'] ) ) ) ),
			)
		);
		// Fallback reader for when the browser cannot read the old site itself.
		register_rest_route(
			'tawhed/v1',
			'/importer/proxy',
			array(
				'methods'             => 'GET',
				'permission_callback' => $admin,
				'args'                => array( 'url' => array( 'required' => true, 'type' => 'string' ) ),
				'callback'            => 'tawhed_importer_proxy',
			)
		);
	}
);

/**
 * Only GET requests to the old site's /wp/v2/ REST API, in the form https://altawhed.net/?rest_route=/wp/v2/…&…
 * Responses are cached for 10 minutes so repeated screens do not load the old site.
 */
function tawhed_importer_proxy( WP_REST_Request $req ) {
	$url   = (string) $req['url'];
	$parts = wp_parse_url( $url );
	$ok    = $parts && 'https' === ( $parts['scheme'] ?? '' ) && 'altawhed.net' === strtolower( $parts['host'] ?? '' )
		&& in_array( $parts['path'] ?? '/', array( '/', '' ), true ) && empty( $parts['user'] ) && empty( $parts['port'] ) && empty( $parts['fragment'] );
	$query = array();
	if ( $ok ) {
		wp_parse_str( $parts['query'] ?? '', $query );
		$route = (string) ( $query['rest_route'] ?? '' );
		$ok    = (bool) preg_match( '~^/wp/v2/(posts|categories|tags|media|pages)(/\d+)?$~', $route );
		foreach ( $query as $k => $v ) {
			if ( ! preg_match( '/^[a-z_]+$/', (string) $k ) || ! is_scalar( $v ) ) {
				$ok = false;
			}
		}
	}
	if ( ! $ok ) {
		return new WP_Error( 'tawhed_proxy', 'رابط غير مسموح به', array( 'status' => 400 ) );
	}
	$clean = add_query_arg( array_map( 'rawurlencode', $query ), TAWHED_IMPORT_SOURCE );
	$key   = 'tawhed_imp_' . md5( $clean );
	$hit   = get_transient( $key );
	if ( false === $hit ) {
		$res = wp_remote_get( $clean, array( 'timeout' => 10, 'headers' => array( 'Accept' => 'application/json' ) ) );
		if ( is_wp_error( $res ) ) {
			return new WP_Error( 'tawhed_proxy', 'تعذّر الاتصال بالموقع الحالي: ' . $res->get_error_message(), array( 'status' => 502 ) );
		}
		$code = (int) wp_remote_retrieve_response_code( $res );
		$body = json_decode( wp_remote_retrieve_body( $res ), true );
		if ( $code >= 400 || null === $body ) {
			return new WP_Error( 'tawhed_proxy', 'ردّ غير متوقع من الموقع الحالي (' . $code . ')', array( 'status' => 502 ) );
		}
		$hit = array(
			'body'       => $body,
			'total'      => (int) wp_remote_retrieve_header( $res, 'x-wp-total' ),
			'totalPages' => (int) wp_remote_retrieve_header( $res, 'x-wp-totalpages' ),
		);
		set_transient( $key, $hit, 10 * MINUTE_IN_SECONDS );
	}
	return rest_ensure_response( $hit );
}

/** This site's own attachment for an image address (or the old attachment id when the old site is this site), or 0. */
function tawhed_importer_find_image( $url, $fm = 0 ) {
	$url  = esc_url_raw( $url );
	$bare = fn( $h ) => preg_replace( '/^www\./', '', strtolower( (string) $h ) );
	$here = $bare( wp_parse_url( home_url(), PHP_URL_HOST ) );
	$host = $bare( wp_parse_url( $url, PHP_URL_HOST ) );
	$live = $bare( wp_parse_url( TAWHED_IMPORT_SOURCE, PHP_URL_HOST ) );
	$src  = $bare( wp_parse_url( tawhed_import_source(), PHP_URL_HOST ) ); // this site itself, on the old site or a copy of it
	$same = $here && ( $host === $here || $src === $here ); // the old posts are this site's own
	if ( ! $same ) {
		return 0;
	}
	if ( $fm && $src === $here && 'attachment' === get_post_type( $fm ) ) {
		return $fm;
	}
	// A copy of the site: its posts may still carry the live site's address for pictures that are here too.
	if ( $src === $here && $host === $live && $host !== $here ) {
		$url  = preg_replace( '#^(https?://)(www\.)?' . preg_quote( $live, '#' ) . '#i', untrailingslashit( home_url() ), $url );
		$host = $here;
	}
	if ( $host !== $here ) {
		return 0;
	}
	$id = attachment_url_to_postid( $url );
	if ( ! $id ) {
		$id = attachment_url_to_postid( preg_replace( '/-\d+x\d+(?=\.[a-z0-9]+$)/i', '', $url ) ); // a resized copy of the original
	}
	if ( ! $id ) {
		$id = attachment_url_to_postid( preg_replace( '/-scaled(?=\.[a-z0-9]+$)/i', '', $url ) );
	}
	return (int) $id;
}

/**
 * Where the old posts are read from: this site itself when the theme runs on the current site (same address: no
 * cross-site reading, images used as they are), else the current site's address.
 */
function tawhed_import_source() {
	// For a trial on a test copy only: read the old-style posts of this same site (set by hand; empty on the real site).
	if ( get_option( 'tawhed_import_source_self' ) ) {
		return trailingslashit( home_url() );
	}
	$here = strtolower( (string) wp_parse_url( home_url(), PHP_URL_HOST ) );
	$src  = strtolower( (string) wp_parse_url( TAWHED_IMPORT_SOURCE, PHP_URL_HOST ) );
	if ( preg_replace( '/^www\./', '', $here ) === preg_replace( '/^www\./', '', $src ) ) {
		return trailingslashit( home_url() );
	}
	// A copy of the site (a trial on a sub-domain, a move to new hosting with its database): the old posts are here
	// already, with their pictures, so they are read here. Only a site without them reads the live site.
	$posts = wp_count_posts( 'post' );
	// Old posts hidden by «المحتوى القديم» are still here: the source stays this site.
	return ( ( $posts && (int) $posts->publish > 0 ) || ( function_exists( 'tawhed_old_hidden_count' ) && tawhed_old_hidden_count() > 0 ) ) ? trailingslashit( home_url() ) : TAWHED_IMPORT_SOURCE;
}

// Switched on: the import of the current site's posts is due (once; nothing of the old site is touched).
add_action(
	'after_switch_theme',
	function () {
		if ( ! get_option( 'tawhed_import_done' ) ) {
			update_option( 'tawhed_import_pending', 1, false );
			delete_option( 'tawhed_import_redirected' );
		}
	}
);
// Until it is finished, opening the dashboard (or the themes screen right after switching) leads to the import, which runs by itself.
add_action(
	'admin_init',
	function () {
		if ( ! get_option( 'tawhed_import_pending' ) || get_option( 'tawhed_import_done' ) || ! current_user_can( 'manage_options' ) || wp_doing_ajax() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) {
			return;
		}
		global $pagenow;
		// Once only, from the dashboard's home (never the themes screen): the import never stands in the way.
		if ( 'index.php' === $pagenow && empty( $_GET['page'] ) && ! is_network_admin() && ! get_option( 'tawhed_import_redirected' ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			update_option( 'tawhed_import_redirected', 1, false );
			wp_safe_redirect( admin_url( 'tools.php?page=tawhed-importer' ) );
			exit;
		}
	}
);
add_action(
	'rest_api_init',
	function () {
		register_rest_route(
			'tawhed/v1',
			'/importer/auto-done',
			array(
				'methods'             => 'POST',
				'permission_callback' => fn() => current_user_can( 'manage_options' ),
				'callback'            => function () {
					update_option( 'tawhed_import_done', current_time( 'mysql' ), false );
					delete_option( 'tawhed_import_pending' );
					return rest_ensure_response( array( 'ok' => true ) );
				},
			)
		);
	}
);

// While the import is not finished, a notice on the other dashboard screens leads back to it (it carries on by itself there).
add_action(
	'admin_notices',
	function () {
		if ( ! get_option( 'tawhed_import_pending' ) || get_option( 'tawhed_import_done' ) || ! current_user_can( 'manage_options' ) || 'tools_page_tawhed-importer' === ( get_current_screen()->id ?? '' ) || 'tawhed-dashboard' === ( $_GET['page'] ?? '' ) ) { // phpcs:ignore WordPress.Security.NonceVerification -- the home screen says it itself
			return;
		}
		echo '<div class="notice notice-info"><p>نقل مواد الموقع إلى الأقسام الجديدة لم يكتمل. <a href="' . esc_url( admin_url( 'tools.php?page=tawhed-importer' ) ) . '">متابعة النقل</a> (يعمل وحده، ولا يحذف شيئًا من الموقع القديم).</p></div>';
	}
);

/**
 * The server keeps every old post imported once only, whatever the browser does (two tabs, a retry after a timeout):
 * an item with the same old post id is refused; and the old id is written together with the item, not after it.
 */
add_action(
	'init',
	function () {
		foreach ( tawhed_sections() as $s ) {
			add_filter(
				'rest_pre_insert_' . $s['type'],
				function ( $prepared, WP_REST_Request $req ) {
					$meta = (array) ( $req['meta'] ?? array() );
					$src  = absint( $meta['tawhed_source_id'] ?? 0 );
					if ( ! $src || ! empty( $prepared->ID ) ) {
						return $prepared;
					}
					$have = get_posts(
						array(
							'post_type'      => array_map( fn( $x ) => $x['type'], array_values( tawhed_sections() ) ),
							'post_status'    => 'any',
							'posts_per_page' => 1,
							'fields'         => 'ids',
							'no_found_rows'  => true,
							'meta_query'     => array( array( 'key' => 'tawhed_source_id', 'value' => (string) $src ) ), // phpcs:ignore WordPress.DB.SlowDBQuery
						)
					);
					if ( $have ) {
						return new WP_Error( 'tawhed_duplicate', 'مستورد سابقًا', array( 'status' => 409, 'id' => (int) $have[0] ) );
					}
					// What comes from the other site is filtered as an author's text is (security review, 12 Dec 2026: an
					// administrator's own save skips that filter, so a «javascript:» link or an «onerror» in an old post stayed as it was).
					if ( isset( $prepared->post_content ) ) {
						$prepared->post_content = wp_kses_post( (string) $prepared->post_content );
					}
					if ( isset( $prepared->post_title ) ) {
						$prepared->post_title = wp_kses( (string) $prepared->post_title, array() );
					}
					if ( isset( $prepared->post_excerpt ) ) {
						$prepared->post_excerpt = wp_kses( (string) $prepared->post_excerpt, array() );
					}
					$prepared->meta_input = array( 'tawhed_source_id' => $src, 'tawhed_source_url' => esc_url_raw( (string) ( $meta['tawhed_source_url'] ?? '' ) ) );
					$note = is_string( $req['tawhed_note'] ) ? mb_substr( sanitize_text_field( $req['tawhed_note'] ), 0, 300 ) : '';
					if ( '' !== $note ) {
						$prepared->meta_input['_tawhed_import_note'] = $note; // what it lacks («مراجعة المسودات»)
					}
					return $prepared;
				},
				10,
				2
			);
		}
	},
	30
);

// Posts copied back by «الرجوع إلى الشكل السابق» are never read as old posts to import again.
add_filter(
	'rest_post_query',
	function ( $args, $req ) {
		if ( $req->get_param( 'tawhed_skip_reverted' ) ) {
			$args['meta_query']   = (array) ( $args['meta_query'] ?? array() ); // phpcs:ignore WordPress.DB.SlowDBQuery
			$args['meta_query'][] = array( 'key' => 'tawhed_reverted_from', 'compare' => 'NOT EXISTS' );
		}
		return $args;
	},
	10,
	2
);

/**
 * Covers of the magazine's issues from altawhedmag.com (the magazine's own site): there every cover is named
 * /issue/<year>/<year><month>_<issue number>.jpg, so an issue's cover is found by its Hijri year and month, without guessing.
 * The server reads the year's page once (kept a week) and gives back month => cover address; the importer then imports the
 * cover instead of drawing the first page of the PDF (much less to download). Nothing found: the PDF's first page as before.
 * GET tawhed/v1/importer/mag-covers?year=1447 → { covers: { "1": "https://altawhedmag.com/issue/1447/144701_649.jpg", … } }
 */
define( 'TAWHED_MAG_COVERS', 'https://altawhedmag.com/' );

function tawhed_mag_covers( $year ) {
	$year = absint( $year );
	if ( $year < 1390 || $year > 1500 ) {
		return array();
	}
	$cached = get_transient( 'tawhed_magcov_' . $year );
	if ( is_array( $cached ) ) {
		return $cached;
	}
	$get = function ( $url ) {
		$r = wp_safe_remote_get( $url, array( 'timeout' => 20, 'redirection' => 3 ) );
		return is_wp_error( $r ) || 200 !== (int) wp_remote_retrieve_response_code( $r ) ? '' : (string) wp_remote_retrieve_body( $r );
	};
	// The year's page: its link on the home page ends with «-1447هـ».
	$home = get_transient( 'tawhed_magcov_home' );
	if ( ! is_string( $home ) || '' === $home ) {
		$home = $get( TAWHED_MAG_COVERS );
		if ( '' === $home ) {
			return array(); // not kept: tried again next time
		}
		set_transient( 'tawhed_magcov_home', $home, DAY_IN_SECONDS );
	}
	$page = '';
	if ( preg_match_all( '#href="(/index\.php/[^"]+)"#', $home, $m ) ) {
		foreach ( $m[1] as $href ) {
			if ( preg_match( '/-' . $year . 'هـ$/u', rawurldecode( $href ) ) ) {
				$page = $href;
				break;
			}
		}
	}
	$html   = $page ? $get( untrailingslashit( TAWHED_MAG_COVERS ) . $page ) : '';
	$covers = tawhed_mag_covers_parse( $year, $html );
	if ( $html ) {
		set_transient( 'tawhed_magcov_' . $year, $covers, WEEK_IN_SECONDS );
	}
	return $covers;
}

add_action(
	'rest_api_init',
	function () {
		register_rest_route(
			'tawhed/v1',
			'/importer/mag-covers',
			array(
				'methods'             => 'GET',
				'permission_callback' => fn() => current_user_can( 'manage_options' ),
				'args'                => array( 'year' => array( 'required' => true, 'type' => 'integer' ) ),
				'callback'            => fn( WP_REST_Request $req ) => rest_ensure_response( array( 'covers' => (object) tawhed_mag_covers( $req['year'] ) ) ),
			)
		);
	}
);

/** Hijri month (1–12) from a text such as «المحرم», «ربيع الآخر», «جمادى الأولى», «ذو القعدة»; 0 when none. */
function tawhed_hmonth_of( $text ) {
	$t = preg_replace( '/[\x{064B}-\x{0652}\x{0670}\x{0640}]/u', '', (string) $text );
	$t = str_replace( array( 'أ', 'إ', 'آ', 'ى', 'ة' ), array( 'ا', 'ا', 'ا', 'ي', 'ه' ), $t );
	$t = ' ' . trim( preg_replace( '/\s+/u', ' ', $t ) ) . ' ';
	$rules = array(
		1  => '(ال)?محرم',
		2  => 'صفر',
		3  => 'ربيع (ال)?اول',
		4  => 'ربيع (ال)?(اخر|ثاني)',
		5  => 'جماد[يا] (ال)?(اولي|اول)',
		6  => 'جماد[يا] (ال)?(اخره|اخر|ثانيه|ثاني)',
		7  => 'رجب',
		8  => 'شعبان',
		9  => 'رمضان',
		10 => 'شوال',
		11 => '(ذو|ذي) القعده',
		12 => '(ذو|ذي) الحجه',
	);
	foreach ( $rules as $n => $rx ) {
		if ( preg_match( '/ ' . $rx . ' /u', $t ) ) {
			return $n;
		}
	}
	return 0;
}

/** month => cover address, read from a year's page of the magazine's site. */
function tawhed_mag_covers_parse( $year, $html ) {
	$covers = array();
	// The year's page lists its issues: «…/1447هـ/المحرم-649», «…/1412هـ/المحرم-عدد-229». Each cover is
	// /issue/<year>/<year><month, 2 digits>_<issue number>.jpg; an issue whose cover is missing there falls back to its PDF.
	if ( $html && preg_match_all( '#href="(/index\.php/[^"]+)"#', $html, $m ) ) {
		foreach ( $m[1] as $href ) {
			$path = rawurldecode( $href );
			if ( ! preg_match( '#-' . $year . 'هـ/([^/?"]+?)-(?:عدد-)?(\d+)$#u', $path, $x ) ) {
				continue;
			}
			$month = tawhed_hmonth_of( str_replace( '-', ' ', $x[1] ) );
			if ( $month && ! isset( $covers[ $month ] ) ) {
				$covers[ $month ] = untrailingslashit( TAWHED_MAG_COVERS ) . sprintf( '/issue/%d/%d%02d_%d.jpg', $year, $year, $month, (int) $x[2] );
			}
		}
	}
	return $covers;
}
