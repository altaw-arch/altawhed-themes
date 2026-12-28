<?php
/**
 * Importer: reads a sheikh's old WordPress site (its address is entered on the screen) and brings its posts into the
 * theme's sections, for review.
 *
 * The reading, parsing and creating all happen in the browser (assets/admin/importer.js):
 * - the old site's REST API is read directly from the browser (WordPress sends CORS headers); this file only offers a
 *   small cached proxy as a fallback, for when the browser cannot read it (GET, that one host, /wp/v2/ only);
 * - items are created through the core REST endpoints of the section post types;
 * - images are uploaded from the browser when it can read them, otherwise through the theme's /tawhed/v1/image route;
 * - every media link is checked by this server (a one-byte request), a few at a time; a broken one under /media/ is
 *   tried on the archive (TAWHED_IMPORT_ARCHIVE).
 * Every item gets the site's sheikh (inc/site-sheikh.php does it on saving): the importer never asks for one.
 *
 * Options: tawhed_import_source (the old site's address), tawhed_import_mapping (old category id => row),
 * tawhed_about_import ({ html, url }: the old «سيرة الشيخ», read by the «عن الشيخ» editor), tawhed_old_links (old
 * post id => new item, kept with old-content.php's tawhed_old_remember_links()).
 */

defined( 'ABSPATH' ) || exit;

/** Where the files of the old sites are archived: a broken …/media/<path> is tried at <archive><path>. */
const TAWHED_IMPORT_ARCHIVE = 'https://www.ansarelsonna.com/altawhed/media/';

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
					'sanitize_callback' => fn( $v ) => absint( $v ),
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
					'sanitize_callback' => fn( $v ) => esc_url_raw( (string) $v ),
					'auth_callback'     => fn() => current_user_can( 'edit_posts' ),
				)
			);
		}
	},
	20
);

/* ---------- The old site's address ---------- */

/** The saved address of the old site («https://example.com/»), or ''. */
function tawhed_import_source() {
	$src = (string) get_option( 'tawhed_import_source', '' );
	return '' === $src ? '' : trailingslashit( $src );
}

/**
 * A typed address made clean: https only (or this very site), no path, user, port or query; never a local or private
 * address. Returns [address, error].
 */
function tawhed_import_clean_source( $raw ) {
	$raw = trim( (string) $raw );
	if ( '' === $raw ) {
		return array( '', '' );
	}
	if ( ! preg_match( '#^[a-z]+://#i', $raw ) ) {
		$raw = 'https://' . $raw;
	}
	$p    = wp_parse_url( $raw );
	$host = strtolower( (string) ( $p['host'] ?? '' ) );
	$here = strtolower( (string) wp_parse_url( home_url(), PHP_URL_HOST ) );
	if ( '' === $host || ! empty( $p['user'] ) || ! empty( $p['pass'] ) ) {
		return array( '', 'العنوان غير صالح.' );
	}
	if ( $host === $here ) {
		return array( trailingslashit( home_url() ), '' ); // the theme installed on the old site itself
	}
	if ( 'https' !== strtolower( (string) ( $p['scheme'] ?? '' ) ) ) {
		return array( '', 'يُقبل العنوان الآمن فقط (https).' );
	}
	if ( ! empty( $p['port'] ) ) {
		return array( '', 'العنوان لا يقبل رقم منفذ.' );
	}
	$url = 'https://' . $host . '/';
	// No local or private addresses (WordPress resolves the name and refuses 127.*, 10.*, 192.168.* …; checked here too,
	// since a filter may open WordPress's own check).
	if ( ! wp_http_validate_url( $url ) || ! tawhed_import_public_host( $host ) ) {
		return array( '', 'هذا العنوان داخلي أو لا يمكن الوصول إليه.' );
	}
	return array( $url, '' );
}

/** A host on the public internet: a name that resolves to public addresses only (never localhost, 10.*, 192.168.* …). */
function tawhed_import_public_host( $host ) {
	$host = strtolower( trim( (string) $host, '.[]' ) );
	if ( '' === $host || 'localhost' === $host || preg_match( '/\.(localhost|local|internal|test|invalid)$/', $host ) ) {
		return false;
	}
	$public = fn( $ip ) => (bool) filter_var( $ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE );
	if ( filter_var( $host, FILTER_VALIDATE_IP ) ) {
		return $public( $host ); // an address typed as such: never a private one
	}
	$ips = (array) gethostbynamel( $host );
	if ( ! $ips ) {
		return false;
	}
	foreach ( $ips as $ip ) {
		// A name that resolves to a private address: only where WordPress itself is told the host is external
		// (the same filter as its own check; a test server resolves every name to a private address).
		if ( ! $public( $ip ) && ! apply_filters( 'http_request_host_is_external', false, $host, 'https://' . $host . '/' ) ) {
			return false;
		}
	}
	return true;
}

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
	$self   = trailingslashit( home_url() ) === tawhed_import_source();
	$note   = $hidden && $self ? '<div class="tve" dir="rtl"><div class="tve-notice bad"><i class="ti ti-alert-circle"></i><div>' . esc_html( 'المحتوى القديم مُخفى أو في السلة (' . $hidden . ' منشورًا)، والنقل لا يقرأ إلا المنشور. أعِده أولًا من ' ) . '<a href="' . esc_url( admin_url( 'tools.php?page=tawhed-old-content' ) ) . '">«المحتوى القديم»</a>.</div></div></div>' : '';
	echo '<div class="wrap">' . tawhed_import_tabs( 'tawhed-importer' ) . $note . '<div id="tawhed-screen" class="tve tvi" dir="rtl"><p class="tve-loading">' . esc_html( 'جارٍ تحميل أداة الاستيراد…' ) . '</p></div></div>'; // phpcs:ignore WordPress.Security.EscapeOutput -- built escaped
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
			'type'     => $s['type'],
			'plural'   => $s['plural'],
			'single'   => $s['single'],
			'ti'       => $s['ti'],
			'catTax'   => $s['cat'][0] ?? '',
			'series'   => (bool) $s['series'],
			'media'    => $s['media'],
			'image'    => (bool) $s['image'],
			'attach'   => (bool) $s['attachments'],
			'fields'   => array_keys( $s['fields'] ),
			'richBody' => (bool) $s['body'][1],
		);
		if ( $s['cat'] ) {
			$cats[ $s['cat'][0] ] = tawhed_admin_terms( $s['cat'][0] );
		}
	}
	$sheikh = null;
	$sid    = function_exists( 'tawhed_site_sheikh_id' ) ? tawhed_site_sheikh_id() : 0;
	foreach ( $sid ? tawhed_admin_sheikhs() : array() as $s ) {
		if ( (int) $s['id'] === (int) $sid ) {
			$sheikh = array( 'id' => (int) $s['id'], 'title' => $s['title'], 'name' => $s['name'] );
		}
	}
	$about = get_option( 'tawhed_about_import' );
	return array(
		'source'     => tawhed_import_source(),
		'home'       => trailingslashit( home_url() ),
		'sheikh'     => $sheikh,
		'identity'   => admin_url( 'admin.php?page=tawhed-identity' ),
		'sections'   => $sections,
		'cats'       => $cats,
		'seriesList' => tawhed_admin_series(),
		'topics'     => tawhed_get_topics(),
		'mapping'    => tawhed_importer_get_mapping(),
		'imported'   => tawhed_importer_imported(),
		'media'      => (object) tawhed_importer_media_map(),
		'about'      => is_array( $about ) ? array( 'url' => (string) ( $about['url'] ?? '' ), 'at' => (string) ( $about['at'] ?? '' ) ) : null,
		'archive'    => TAWHED_IMPORT_ARCHIVE,
		'libraries'  => array_map( fn( $k ) => tawhed_screen_url( $k, 'library' ), array_combine( array_keys( tawhed_sections() ), array_keys( tawhed_sections() ) ) ),
	);
}

/* ---------- Saved state ---------- */

/*
 * Imported pictures: old image (its attachment id on the old site «m123», or its address) => the attachment here.
 * Each key is kept on the attachment itself (post meta _tawhed_import_key), written in one step, so two images at once
 * never lose one of the keys. The older option tawhed_import_media is still read, for what it holds.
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

/**
 * One mapping row per old category id:
 *   role     section | series | ignore
 *   section  a section key (role section); cat / catNew its category there (existing id, or a name to create)
 *   short    the posts are short videos («مقاطع»: tawhed_is_short)
 *   series / seriesNew   the series (role series): an existing term id, or the name to create
 * routes.php (is_category) and revert.php read role, section, cat and series.
 */
function tawhed_importer_sanitize_mapping( $raw ) {
	$roles    = array( 'section', 'series', 'ignore' );
	$sections = array_keys( tawhed_sections() );
	$out      = array();
	foreach ( (array) $raw as $id => $row ) {
		$id = absint( $id );
		if ( ! $id || ! is_array( $row ) ) {
			continue;
		}
		$out[ $id ] = array(
			'role'      => in_array( $row['role'] ?? '', $roles, true ) ? $row['role'] : 'ignore',
			'section'   => in_array( $row['section'] ?? '', $sections, true ) ? $row['section'] : '',
			'cat'       => absint( $row['cat'] ?? 0 ),
			'catNew'    => sanitize_text_field( $row['catNew'] ?? '' ),
			'short'     => ! empty( $row['short'] ),
			'series'    => absint( $row['series'] ?? 0 ),
			'seriesNew' => sanitize_text_field( $row['seriesNew'] ?? '' ),
			'name'      => sanitize_text_field( $row['name'] ?? '' ),
			'path'      => sanitize_text_field( $row['path'] ?? '' ),
			'parent'    => absint( $row['parent'] ?? 0 ),
			'count'     => absint( $row['count'] ?? 0 ),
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
			'/importer/source',
			array(
				'methods'             => 'POST',
				'permission_callback' => $admin,
				'args'                => array( 'url' => array( 'required' => true, 'type' => 'string' ) ),
				'callback'            => function ( WP_REST_Request $req ) {
					list( $url, $err ) = tawhed_import_clean_source( $req['url'] );
					if ( $err ) {
						return new WP_Error( 'tawhed_source', $err, array( 'status' => 400 ) );
					}
					$before = tawhed_import_source();
					update_option( 'tawhed_import_source', $url, false );
					// Another site: its categories have other numbers, so the old mapping no longer applies.
					if ( $before && $before !== $url ) {
						update_option( 'tawhed_import_mapping', array(), false );
					}
					return rest_ensure_response( array( 'source' => $url, 'changed' => $before !== $url ) );
				},
			)
		);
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
		// An image already in this site's media library (the theme installed on the old site itself): used as it is.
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
		// Media links checked by this server, a few at a time: { urls: [...] } → { results: { url: {...} } }.
		register_rest_route(
			'tawhed/v1',
			'/importer/check',
			array(
				'methods'             => 'POST',
				'permission_callback' => $admin,
				'args'                => array( 'urls' => array( 'required' => true, 'type' => 'array', 'items' => array( 'type' => 'string' ) ) ),
				'callback'            => function ( WP_REST_Request $req ) {
					$out = array();
					foreach ( array_slice( array_unique( array_map( 'strval', (array) $req['urls'] ) ), 0, 5 ) as $url ) {
						$out[ $url ] = tawhed_importer_check_link( $url );
					}
					return rest_ensure_response( array( 'results' => (object) $out ) );
				},
			)
		);
		// The old «سيرة الشيخ» page, kept for the «عن الشيخ» editor (it reads tawhed_about_import).
		register_rest_route(
			'tawhed/v1',
			'/importer/about',
			array(
				'methods'             => 'POST',
				'permission_callback' => $admin,
				'args'                => array(
					'html'  => array( 'required' => true, 'type' => 'string' ),
					'url'   => array( 'type' => 'string', 'default' => '' ),
					'title' => array( 'type' => 'string', 'default' => '' ),
				),
				'callback'            => function ( WP_REST_Request $req ) {
					$html = trim( wp_kses_post( mb_substr( (string) $req['html'], 0, 200000 ) ) );
					if ( '' === trim( wp_strip_all_tags( $html ) ) ) {
						return new WP_Error( 'tawhed_about', 'الصفحة بلا نص.', array( 'status' => 400 ) );
					}
					$data = array(
						'html'  => $html,
						'url'   => esc_url_raw( (string) $req['url'] ),
						'title' => sanitize_text_field( (string) $req['title'] ),
						'at'    => current_time( 'mysql' ),
					);
					update_option( 'tawhed_about_import', $data, false );
					return rest_ensure_response( array( 'ok' => true, 'url' => $data['url'], 'at' => $data['at'] ) );
				},
			)
		);
		// After an import run: old post → new item kept in tawhed_old_links (old-content.php), so ?p=123 keeps working.
		// done: every scanned item that has a section is here now («المحتوى القديم» reads tawhed_import_done).
		register_rest_route(
			'tawhed/v1',
			'/importer/links',
			array(
				'methods'             => 'POST',
				'permission_callback' => $admin,
				'args'                => array( 'done' => array( 'type' => 'boolean', 'default' => false ) ),
				'callback'            => function ( WP_REST_Request $req ) {
					if ( $req['done'] ) {
						update_option( 'tawhed_import_done', current_time( 'mysql' ), false );
					}
					return rest_ensure_response( array( 'kept' => function_exists( 'tawhed_old_remember_links' ) ? tawhed_old_remember_links() : 0 ) );
				},
			)
		);
	}
);

/**
 * Only GET requests to the saved old site's /wp/v2/ REST API, as <source>/?rest_route=/wp/v2/…&… or
 * <source>/wp-json/wp/v2/…?…; small pages; cached for 10 minutes so repeated screens do not load the old site.
 */
function tawhed_importer_proxy( WP_REST_Request $req ) {
	$source = tawhed_import_source();
	$url    = (string) $req['url'];
	$parts  = wp_parse_url( $url );
	$shost  = strtolower( (string) wp_parse_url( $source, PHP_URL_HOST ) );
	$sscheme = strtolower( (string) wp_parse_url( $source, PHP_URL_SCHEME ) );
	$ok     = $source && $parts && $sscheme === strtolower( $parts['scheme'] ?? '' ) && $shost === strtolower( $parts['host'] ?? '' )
		&& empty( $parts['user'] ) && empty( $parts['port'] ) && empty( $parts['fragment'] );
	$query  = array();
	$route  = '';
	if ( $ok ) {
		wp_parse_str( $parts['query'] ?? '', $query );
		$path = (string) ( $parts['path'] ?? '/' );
		if ( in_array( $path, array( '/', '' ), true ) ) {
			$route = (string) ( $query['rest_route'] ?? '' );
			unset( $query['rest_route'] );
		} elseif ( 0 === strpos( $path, '/wp-json/' ) ) {
			$route = substr( $path, 8 );
		}
		$ok = (bool) preg_match( '~^/wp/v2/(posts|categories|media|pages)(/\d+)?$~', $route );
		foreach ( $query as $k => $v ) {
			if ( ! preg_match( '/^[a-z_]+$/', (string) $k ) || ! is_scalar( $v ) ) {
				$ok = false;
			}
		}
	}
	if ( ! $ok ) {
		return new WP_Error( 'tawhed_proxy', 'رابط غير مسموح به', array( 'status' => 400 ) );
	}
	// Small pages only: 20 posts or pages with their text, 100 categories or pictures.
	$max                = preg_match( '~^/wp/v2/(posts|pages)~', $route ) ? 20 : 100;
	$query['per_page']  = min( $max, max( 1, absint( $query['per_page'] ?? 10 ) ) );
	$key                = 'tawhed_imp_' . md5( $source . $route . wp_json_encode( $query ) );
	$hit                = get_transient( $key );
	if ( false === $hit ) {
		$hit = null;
		// The ?rest_route= form first (the old sites answer it), then /wp-json/.
		foreach ( array( add_query_arg( array_map( 'rawurlencode', array( 'rest_route' => $route ) + $query ), $source ), add_query_arg( array_map( 'rawurlencode', $query ), untrailingslashit( $source ) . '/wp-json' . $route ) ) as $try ) {
			$res = wp_safe_remote_get( $try, array( 'timeout' => 10, 'redirection' => 2, 'limit_response_size' => 6 * MB_IN_BYTES, 'headers' => array( 'Accept' => 'application/json' ) ) );
			if ( is_wp_error( $res ) ) {
				return new WP_Error( 'tawhed_proxy', 'تعذّر الاتصال بالموقع الحالي: ' . $res->get_error_message(), array( 'status' => 502 ) );
			}
			$code = (int) wp_remote_retrieve_response_code( $res );
			$body = json_decode( wp_remote_retrieve_body( $res ), true );
			if ( 400 === $code && is_array( $body ) && 'rest_post_invalid_page_number' === ( $body['code'] ?? '' ) ) {
				return new WP_Error( 'rest_post_invalid_page_number', 'لا صفحة بهذا الرقم', array( 'status' => 400 ) );
			}
			if ( $code < 400 && is_array( $body ) ) {
				$hit = array(
					'body'       => $body,
					'total'      => (int) wp_remote_retrieve_header( $res, 'x-wp-total' ),
					'totalPages' => (int) wp_remote_retrieve_header( $res, 'x-wp-totalpages' ),
				);
				break;
			}
		}
		if ( null === $hit ) {
			return new WP_Error( 'tawhed_proxy', 'ردّ غير متوقع من الموقع الحالي: لا يبدو موقع ووردبريس بواجهة مفتوحة.', array( 'status' => 502 ) );
		}
		set_transient( $key, $hit, 10 * MINUTE_IN_SECONDS );
	}
	return rest_ensure_response( $hit );
}

/** One tiny request (the first byte) to a link: [code, type] or a WP_Error. */
function tawhed_importer_probe( $url ) {
	$res = wp_safe_remote_get(
		function_exists( 'tawhed_safe_url' ) ? tawhed_safe_url( $url ) : $url,
		array(
			'timeout'             => 6,
			'redirection'         => 3,
			'limit_response_size' => 4096,
			'headers'             => array( 'Range' => 'bytes=0-0' ),
		)
	);
	if ( is_wp_error( $res ) ) {
		return $res;
	}
	return array( (int) wp_remote_retrieve_response_code( $res ), strtolower( (string) wp_remote_retrieve_header( $res, 'content-type' ) ) );
}

/** A media file answers: 200 or 206, and not a web page (some hosts answer every missing file with an HTML page). */
function tawhed_importer_probe_ok( $p ) {
	return is_array( $p ) && in_array( $p[0], array( 200, 206 ), true ) && false === strpos( $p[1], 'text/html' );
}

/**
 * A file that is not there: 404, 410, or a web page in its place. Any other answer (403 to a server's question, 429, 503…)
 * says nothing about the file: a link that works for visitors was replaced, or its item kept as a draft, for a day.
 */
function tawhed_importer_probe_dead( $p ) {
	return is_array( $p ) && ( in_array( (int) $p[0], array( 404, 410 ), true ) || ( in_array( (int) $p[0], array( 200, 206 ), true ) && false !== strpos( (string) $p[1], 'text/html' ) ) );
}

/**
 * A media link checked: { ok: true|false|null (could not check), code, type, fixed: the archive's copy that works, or '' }.
 * A link that fails and whose path holds /media/ is tried at TAWHED_IMPORT_ARCHIVE + the rest of the path.
 */
function tawhed_importer_check_link( $url ) {
	$url = esc_url_raw( $url );
	$out = array( 'ok' => null, 'code' => 0, 'type' => '', 'fixed' => '', 'err' => '' );
	$host = strtolower( (string) wp_parse_url( $url, PHP_URL_HOST ) );
	$own  = strtolower( (string) wp_parse_url( home_url(), PHP_URL_HOST ) ) === $host;
	if ( ! $url || ! wp_http_validate_url( $url ) || ( ! $own && ! tawhed_import_public_host( $host ) ) ) {
		$out['ok']  = false;
		$out['err'] = 'رابط غير صالح';
		return $out;
	}
	$cache = get_transient( 'tawhed_chk_' . md5( $url ) );
	if ( is_array( $cache ) && ( ! empty( $cache['ok'] ) || tawhed_importer_probe_dead( array( $cache['code'], $cache['type'] ) ) ) ) {
		return $cache;
	}
	$p = tawhed_importer_probe( $url );
	if ( is_wp_error( $p ) ) {
		$out['err'] = $p->get_error_message(); // not kept: tried again next time
		return $out;
	}
	list( $out['code'], $out['type'] ) = $p;
	$out['ok'] = tawhed_importer_probe_ok( $p );
	if ( ! $out['ok'] && ! tawhed_importer_probe_dead( $p ) ) {
		$out['ok']  = null; // not kept either
		$out['err'] = 'HTTP ' . $out['code'];
		return $out;
	}
	$path      = (string) wp_parse_url( $url, PHP_URL_PATH );
	$at        = strpos( $path, '/media/' );
	if ( ! $out['ok'] && false !== $at ) {
		$alt = TAWHED_IMPORT_ARCHIVE . ltrim( substr( $path, $at + 7 ), '/' );
		if ( $alt !== $url ) {
			$q = tawhed_importer_probe( $alt );
			if ( tawhed_importer_probe_ok( $q ) ) {
				$out['fixed'] = $alt;
			}
		}
	}
	set_transient( 'tawhed_chk_' . md5( $url ), $out, DAY_IN_SECONDS );
	return $out;
}

/** This site's own attachment for an image address (or the old attachment id when the old site is this site), or 0. */
function tawhed_importer_find_image( $url, $fm = 0 ) {
	$url  = esc_url_raw( $url );
	$bare = fn( $h ) => preg_replace( '/^www\./', '', strtolower( (string) $h ) );
	$here = $bare( wp_parse_url( home_url(), PHP_URL_HOST ) );
	$host = $bare( wp_parse_url( $url, PHP_URL_HOST ) );
	$src  = $bare( wp_parse_url( tawhed_import_source(), PHP_URL_HOST ) );
	if ( ! $here || $src !== $here ) {
		return 0; // another site: its pictures are imported
	}
	if ( $fm && 'attachment' === get_post_type( $fm ) ) {
		return $fm;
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
					$was = is_string( $req['tawhed_was'] ) ? esc_url_raw( $req['tawhed_was'] ) : '';
					if ( '' !== $was ) {
						$prepared->meta_input['_tawhed_media_was'] = $was; // its own link, where the archive's copy took its place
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

// Posts copied back by «الرجوع إلى الشكل السابق» are never read as old posts to import again (the theme on the old site).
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

/** Where an old category leads now (its mapping row): the section's page, its category there, or the series; or ''. */
function tawhed_importer_cat_target( $cat_id ) {
	$row = ( (array) get_option( 'tawhed_import_mapping', array() ) )[ (int) $cat_id ] ?? null;
	if ( ! is_array( $row ) ) {
		return '';
	}
	$to = '';
	if ( 'section' === ( $row['role'] ?? '' ) && ! empty( $row['section'] ) ) {
		$s  = tawhed_sections()[ $row['section'] ] ?? null;
		$to = ! empty( $row['cat'] ) && $s && $s['cat'] ? get_term_link( (int) $row['cat'], $s['cat'][0] ) : ( $s ? get_post_type_archive_link( $s['type'] ) : '' );
	} elseif ( 'series' === ( $row['role'] ?? '' ) && ! empty( $row['series'] ) ) {
		$to = get_term_link( (int) $row['series'], 'tawhed_series' );
	}
	return is_wp_error( $to ) ? '' : (string) $to;
}

// An old category's address (?cat=7) on a new site, where that category does not exist: to its section or series.
// (When the category is still here, routes.php leads it the same way.)
add_action(
	'template_redirect',
	function () {
		$cat = absint( get_query_var( 'cat' ) );
		if ( ! $cat || ! is_404() ) {
			return;
		}
		$to = tawhed_importer_cat_target( $cat );
		if ( $to ) {
			wp_safe_redirect( $to, 301 );
			exit;
		}
	},
	0
);
