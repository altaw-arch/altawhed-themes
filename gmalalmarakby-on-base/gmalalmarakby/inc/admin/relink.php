<?php
/**
 * «تحديث الروابط» (owner's request, 11 Dec 2026): a file's link is kept in each item that uses it, so moving or
 * renaming the file on its server left those items pointing at nothing. Three things here:
 *
 *   1. Moving or renaming in «الملفات» (inc/admin/file-accounts.php) changes the links of the items that use the file or
 *      folder at the same time (tawhed_relink_apply), and says beforehand how many items use it (files/usage).
 *   2. The «تحديث الروابط» screen, for files moved with an FTP program: an old path and a new one → the items touched,
 *      their links before and after, then the change; the new path is checked to exist first. Every change is logged
 *      and can be undone.
 *   3. A check of the items' links: a link into one of the accounts is judged by the account itself (is the file
 *      there?), any other by asking for its first byte; a broken one is offered the files of the same name in its account.
 *
 * Where links live: the item's main link (meta tawhed_media_url), its attached files (meta tawhed_attachments), the text
 * of the item (post_content) and the image of a series or sheikh (term meta tawhed_image). A link is matched as written:
 * with its letters encoded (%D8%…) or not, over http or https. In the meta (a whole value is one link) it must be the
 * whole link or a path under the folder; in a text it must end where a link ends (a quote, a bracket, a space …).
 *
 * The log (option tawhed_relink_log, newest first, 30 kept): { id, time, old, new, dir, why, n, root, places: { "post:12:media" =>
 * fingerprint of the value written } }. Written BEFORE the changes (a request cut by a time limit still leaves its
 * record). An undo changes back only the places that still hold what was written (a later edit is never overwritten),
 * and only when the file or folder is back at its old place.
 */

defined( 'ABSPATH' ) || exit;

const TAWHED_RELINK_MAX = 5000;

/* ------------------------------------------------------------------ matching and replacing */

/** A link with each part of its path encoded (%D8%…); the host and its port as they are. */
function tawhed_relink_enc( $u ) {
	if ( ! preg_match( '#^(https?://[^/]+)(.*)$#i', (string) $u, $m ) ) {
		return (string) $u;
	}
	return $m[1] . (string) preg_replace_callback( '~(?<=/)([^/?#]+)~', fn( $x ) => rawurlencode( rawurldecode( $x[1] ) ), $m[2] );
}

/**
 * The forms a link may be written in: [ old form => [ new form in the same writing, encoded? ] ]. The plain (decoded)
 * forms first, the encoded ones after them, so that for a link of plain letters the encoded writing is the one kept.
 * A new link never carries a quote or < > as such (it could close an attribute in a text).
 */
function tawhed_relink_pairs( $old, $new ) {
	$safe  = fn( $u ) => strtr( $u, array( '"' => '%22', "'" => '%27', '<' => '%3C', '>' => '%3E' ) );
	$pairs = array();
	foreach ( array( false => 'rawurldecode', true => 'tawhed_relink_enc' ) as $enc => $form ) {
		$o = call_user_func( $form, $old );
		$n = $safe( call_user_func( $form, $new ) );
		foreach ( array( 'https://', 'http://' ) as $scheme ) {
			$oo = (string) preg_replace( '#^https?://#i', $scheme, $o );
			if ( strlen( $oo ) > 10 ) { // never an empty form (it would match everything)
				$pairs[ $oo ] = array( (string) preg_replace( '#^https?://#i', $scheme, $n ), (bool) $enc );
			}
		}
	}
	return $pairs;
}

/**
 * $s with the link (a file) or the links under it (a folder) changed. $whole: $s is one link (meta), so the link must
 * start it; otherwise $s is a text, and the link must end where links end.
 */
function tawhed_relink_str( $s, $pairs, $dir, $whole ) {
	foreach ( $pairs as $o => list( $n, $enc ) ) {
		if ( $whole ) {
			$pat = '{^' . preg_quote( $o ) . ( $dir ? '(?=/|$|[?#])' : '(?=$|[?#])' ) . '}u';
		} else {
			// A folder: a space never ends it («دروس قديمة/…» is not «دروس», «a (2)/» is not «a»). A file: a space ends
			// it (a link written in a sentence), but not one followed by a bracket («x.mp3 (2).mp3» is not «x.mp3»).
			$end = $dir ? '[?#"\'<>\])]' : '[?#"\'<>\])]|\s(?!\()';
			$pat = '{' . preg_quote( $o ) . ( $dir ? '(?=/|$|' . $end . ')' : '(?=$|' . $end . ')' ) . '}u';
		}
		$r = preg_replace( $pat, addcslashes( $n, '\\$' ), (string) $s );
		$s = null === $r ? $s : $r; // a pattern that fails changes nothing
	}
	return (string) $s;
}

/** The places that may hold a link (LIKE finds them; the exact rule decides later): [ [ kind, id, where, key ] ]. */
function tawhed_relink_places( $old ) {
	global $wpdb;
	$found = array();
	$likes = array();
	foreach ( array_keys( tawhed_relink_pairs( $old, $old ) ) as $o ) {
		$likes[] = '%' . $wpdb->esc_like( $o ) . '%';
	}
	$any = fn( $col ) => '(' . implode( ' OR ', array_fill( 0, count( $likes ), $col . ' LIKE %s' ) ) . ')';
	// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.DirectDatabaseQuery
	$meta = $wpdb->get_results( $wpdb->prepare( "SELECT m.post_id, m.meta_key FROM {$wpdb->postmeta} m JOIN {$wpdb->posts} p ON p.ID = m.post_id WHERE p.post_type LIKE 'tawhed\\_%%' AND p.post_status <> 'auto-draft' AND m.meta_key IN ('tawhed_media_url','tawhed_alt_url','tawhed_attachments') AND " . $any( 'm.meta_value' ) . ' LIMIT ' . TAWHED_RELINK_MAX, $likes ) );
	foreach ( (array) $meta as $r ) {
		$found[] = array( 'post', (int) $r->post_id, array( 'tawhed_media_url' => 'media', 'tawhed_alt_url' => 'alt' )[ $r->meta_key ] ?? 'attach', $r->meta_key );
	}
	$text = $wpdb->get_col( $wpdb->prepare( "SELECT ID FROM {$wpdb->posts} WHERE post_type LIKE 'tawhed\\_%%' AND post_status <> 'auto-draft' AND " . $any( 'post_content' ) . ' LIMIT ' . TAWHED_RELINK_MAX, $likes ) );
	foreach ( (array) $text as $id ) {
		$found[] = array( 'post', (int) $id, 'content', 'post_content' );
	}
	$terms = $wpdb->get_results( $wpdb->prepare( "SELECT term_id, meta_key FROM {$wpdb->termmeta} WHERE meta_key IN ('tawhed_image','tawhed_photo','tawhed_cover') AND " . $any( 'meta_value' ) . ' LIMIT 500', $likes ) );
	// phpcs:enable
	foreach ( (array) $terms as $r ) { // a series' picture, a sheikh's photo, a season's cover
		$found[] = array( 'term', (int) $r->term_id, substr( $r->meta_key, 7 ), $r->meta_key );
	}
	return $found;
}

/** A place's name in the log: "post:12:media". */
function tawhed_relink_key( $f ) {
	return $f[0] . ':' . $f[1] . ':' . $f[2];
}

/** The text a place holds (an attachments list as one JSON string, for matching and fingerprints). */
function tawhed_relink_value( $f ) {
	list( $kind, $id, $where, $key ) = $f;
	if ( 'term' === $kind ) {
		return (string) get_term_meta( $id, $key, true );
	}
	if ( 'content' === $where ) {
		return (string) get_post_field( 'post_content', $id, 'raw' );
	}
	$v = get_post_meta( $id, $key, true );
	return is_array( $v ) ? (string) wp_json_encode( $v, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) : (string) $v;
}

/**
 * What a place becomes: [ value to store, its fingerprint, before (shown), after (shown) ] or null (no change).
 */
function tawhed_relink_change( $f, $pairs, $dir ) {
	list( , $id, $where, $key ) = $f;
	if ( 'attach' === $where ) {
		$list = get_post_meta( $id, $key, true );
		if ( ! is_array( $list ) ) {
			return null;
		}
		$was = array();
		$now = array();
		foreach ( $list as &$a ) {
			if ( is_array( $a ) && isset( $a['url'] ) ) {
				$u = tawhed_relink_str( (string) $a['url'], $pairs, $dir, true );
				if ( $u !== $a['url'] ) {
					$was[]    = $a['url'];
					$now[]    = $u;
					$a['url'] = $u;
				}
			}
		}
		unset( $a );
		return $now ? array( $list, md5( (string) wp_json_encode( $list, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) ), implode( "\n", $was ), implode( "\n", $now ) ) : null;
	}
	$before = tawhed_relink_value( $f );
	$after  = tawhed_relink_str( $before, $pairs, $dir, 'content' !== $where );
	if ( $after === $before ) {
		return null;
	}
	if ( 'content' === $where ) { // the text is long: only its links, before and after
		preg_match_all( '~https?://[^\s"\'<>]+~u', $before, $b );
		preg_match_all( '~https?://[^\s"\'<>]+~u', $after, $a );
		return array( $after, md5( $after ), implode( "\n", array_diff( $b[0], $a[0] ) ), implode( "\n", array_diff( $a[0], $b[0] ) ) );
	}
	return array( $after, md5( $after ), $before, $after );
}

/** Writes a place (WordPress's own functions: caches, the item's date and history, the site's data refreshed). */
function tawhed_relink_write( $f, $value ) {
	list( $kind, $id, $where, $key ) = $f;
	if ( 'term' === $kind ) {
		update_term_meta( $id, $key, wp_slash( $value ) );
	} elseif ( 'content' === $where ) {
		// The text is changed only in its links: written as it is (the editor's own filtering ran when it was saved).
		$kses = has_filter( 'content_save_pre', 'wp_filter_post_kses' );
		if ( $kses ) {
			kses_remove_filters();
		}
		wp_update_post( array( 'ID' => $id, 'post_content' => wp_slash( $value ) ) );
		if ( $kses ) {
			kses_init_filters();
		}
	} else {
		update_post_meta( $id, $key, wp_slash( $value ) );
	}
}

/**
 * The changes of $old (a file's link, or a folder's: then every link under it) to $new: [ [ place, change ] ].
 * Only places the person may edit. $only: an undo ([ 'places' => [ key => fingerprint ] ]: a place still holding what
 * was written) or one item ([ 'posts' => [ ids ] ]).
 */
function tawhed_relink_plan( $old, $new, $dir, $only = null ) {
	$pairs = tawhed_relink_pairs( $old, $new );
	$plan  = array();
	$seen  = array();
	foreach ( tawhed_relink_places( $old ) as $f ) {
		$k = tawhed_relink_key( $f );
		if ( isset( $seen[ $k ] ) ) {
			continue;
		}
		$seen[ $k ] = true;
		if ( isset( $only['places'] ) && ( ! isset( $only['places'][ $k ] ) || md5( tawhed_relink_value( $f ) ) !== $only['places'][ $k ] ) ) {
			continue;
		}
		if ( isset( $only['posts'] ) && ( 'post' !== $f[0] || ! in_array( $f[1], (array) $only['posts'], true ) ) ) {
			continue;
		}
		if ( 'term' === $f[0] ? ! current_user_can( 'manage_categories' ) : ! current_user_can( 'edit_post', $f[1] ) ) {
			continue;
		}
		$c = tawhed_relink_change( $f, $pairs, (bool) $dir );
		if ( $c ) {
			$plan[] = array( $f, $c );
		}
	}
	return $plan;
}

/** A plan as the preview shows it. */
function tawhed_relink_rows( $plan ) {
	$rows = array();
	foreach ( $plan as list( $f, $c ) ) {
		$title  = 'term' === $f[0] ? ( get_term( $f[1] )->name ?? '' ) : get_the_title( $f[1] );
		$rows[] = array(
			'id'     => $f[1],
			'kind'   => $f[0],
			'title'  => html_entity_decode( (string) $title, ENT_QUOTES, 'UTF-8' ),
			'where'  => $f[2],
			'edit'   => 'term' === $f[0] ? '' : (string) get_edit_post_link( $f[1], 'raw' ),
			'before' => mb_substr( $c[2], 0, 600 ),
			'after'  => mb_substr( $c[3], 0, 600 ),
		);
	}
	return $rows;
}

/**
 * Changes $old to $new in every item (see tawhed_relink_plan). → [ items changed, log id ]. The log entry is written
 * first, then the places.
 */
function tawhed_relink_apply( $old, $new, $dir, $why = '', $only = null ) {
	$old = untrailingslashit( trim( (string) $old ) );
	$new = untrailingslashit( trim( (string) $new ) );
	if ( '' === $old || '' === $new || $old === $new || ! preg_match( '#^https?://\S+$#i', $old ) || ! preg_match( '#^https?://\S+$#i', $new ) ) {
		return array( 0, '' );
	}
	if ( function_exists( 'set_time_limit' ) ) {
		@set_time_limit( 300 ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
	}
	$plan = tawhed_relink_plan( $old, $new, $dir, $only );
	if ( ! $plan ) {
		return array( 0, '' );
	}
	$items  = array();
	$places = array();
	foreach ( $plan as list( $f, $c ) ) {
		$items[ $f[0] . $f[1] ]           = true;
		$places[ tawhed_relink_key( $f ) ] = $c[1];
	}
	$acc   = tawhed_relink_account_of( $old );
	$entry = array(
		'id'     => strtolower( wp_generate_password( 10, false ) ),
		'time'   => current_time( 'Y-m-d H:i' ),
		'old'    => $old,
		'new'    => $new,
		'dir'    => (bool) $dir,
		'why'    => mb_substr( sanitize_text_field( $why ), 0, 80 ),
		'n'      => count( $items ),
		'root'   => $acc ? $acc[0] : null,
		'places' => $places,
	);
	$log = (array) get_option( 'tawhed_relink_log', array() );
	array_unshift( $log, $entry );
	update_option( 'tawhed_relink_log', array_slice( $log, 0, 30 ), false );
	foreach ( $plan as list( $f, $c ) ) {
		tawhed_relink_write( $f, $c[0] );
	}
	if ( function_exists( 'tawhed_front_invalidate' ) ) {
		tawhed_front_invalidate();
	}
	return array( count( $items ), $entry['id'] );
}

/** The same until nothing is left: one pass reads TAWHED_RELINK_MAX places, and the rest stayed on the old link unsaid. */
function tawhed_relink_all( $old, $new, $dir, $why = '' ) {
	$n    = 0;
	$last = '';
	for ( $i = 0; $i < 20; $i++ ) {
		list( $c, $id ) = tawhed_relink_apply( $old, $new, $dir, $why );
		$n             += $c;
		$last           = $id ?: $last;
		if ( $c < 1000 ) {
			break;
		}
	}
	return array( $n, $last );
}

/** The log without its places (they are for the undo only). */
function tawhed_relink_log_public() {
	return array_map(
		fn( $e ) => array_diff_key( (array) $e, array( 'places' => 1, 'ids' => 1 ) ),
		array_values( (array) get_option( 'tawhed_relink_log', array() ) )
	);
}

/* ------------------------------------------------------------------ an account's links */

/** The public link of a path in an account ('' = the site's files): '' when the account has none (see «إدارة FTP»). */
function tawhed_relink_account_url( $root, $rel ) {
	$rel = tawhed_safe_rel( $rel );
	if ( '' === (string) $root ) {
		list( , $base ) = tawhed_upload_base();
	} else {
		$acc  = tawhed_file_account( (string) $root );
		$base = $acc ? (string) ( $acc['url'] ?? '' ) : '';
		if ( ! $base && $acc && 'local' === $acc['kind'] ) { // a folder inside the site has the site's address
			$site = wp_normalize_path( untrailingslashit( ABSPATH ) );
			$real = wp_normalize_path( (string) realpath( (string) $acc['path'] ) );
			$base = $real && 0 === strpos( $real . '/', $site . '/' ) ? home_url( substr( $real, strlen( $site ) ) ) : '';
		}
	}
	if ( ! $base ) {
		return '';
	}
	return untrailingslashit( $base ) . ( '' !== $rel ? '/' . implode( '/', array_map( 'rawurlencode', explode( '/', $rel ) ) ) : '' );
}

/** The account a link belongs to, and the path inside it: [ root, rel ] or null. */
function tawhed_relink_account_of( $url ) {
	$roots = array_merge( array( '' ), array_map( fn( $a ) => $a['id'], tawhed_file_accounts() ) );
	$u     = rawurldecode( preg_replace( '#^https?://#i', '', (string) $url ) );
	$best  = null;
	foreach ( $roots as $root ) {
		$base = rawurldecode( preg_replace( '#^https?://#i', '', untrailingslashit( tawhed_relink_account_url( $root, '' ) ) ) );
		if ( '' !== $base && ( 0 === strpos( $u, $base . '/' ) || $u === $base ) && ( ! $best || strlen( $base ) > strlen( $best[2] ) ) ) {
			$best = array( $root, tawhed_safe_rel( preg_replace( '/[?#].*$/', '', (string) substr( $u, strlen( $base ) + 1 ) ) ), $base );
		}
	}
	return $best ? array( $best[0], $best[1] ) : null;
}

/* ------------------------------------------------------------------ the links of all items, for the check */

/** A page of the items' file links: [ { id, title, where, url } ] (YouTube and other sites' pages left out). */
function tawhed_relink_items( $page, $per = 150 ) {
	global $wpdb;
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery
	$rows = $wpdb->get_results( $wpdb->prepare( "SELECT m.post_id, m.meta_key, m.meta_value, p.post_title FROM {$wpdb->postmeta} m JOIN {$wpdb->posts} p ON p.ID = m.post_id WHERE p.post_type LIKE 'tawhed\\_%%' AND p.post_status IN ('publish','draft','pending','future','private') AND m.meta_key IN ('tawhed_media_url','tawhed_alt_url','tawhed_attachments') AND m.meta_value <> '' ORDER BY m.meta_id LIMIT %d OFFSET %d", $per, max( 0, (int) $page ) * $per ) );
	$out  = array();
	foreach ( (array) $rows as $r ) {
		$urls = 'tawhed_attachments' === $r->meta_key ? wp_list_pluck( array_filter( (array) maybe_unserialize( $r->meta_value ), 'is_array' ), 'url' ) : array( $r->meta_value );
		foreach ( $urls as $u ) {
			$u = (string) $u;
			if ( preg_match( '#^https?://#i', $u ) && ! preg_match( '#youtube\.com|youtu\.be|facebook\.com|t\.me/#i', $u ) ) {
				$out[] = array( 'id' => (int) $r->post_id, 'title' => html_entity_decode( $r->post_title, ENT_QUOTES, 'UTF-8' ), 'where' => array( 'tawhed_attachments' => 'attach', 'tawhed_alt_url' => 'alt' )[ $r->meta_key ] ?? 'media', 'url' => $u );
			}
		}
	}
	return array( $out, count( (array) $rows ) === $per );
}

/**
 * A link outside the accounts: is its file there? 'ok' | 'missing' (404/410) | 'error' (no answer: not judged).
 * Asked like the transfer tool asks (inc/admin/transfer.php): no address inside the server's own network.
 */
function tawhed_relink_check_url( $url ) {
	$args = array( 'timeout' => 6, 'redirection' => 4, 'headers' => array( 'Range' => 'bytes=0-0' ), 'limit_response_size' => 4096 );
	$res  = function_exists( 'tawhed_xfer_get' ) ? tawhed_xfer_get( $url, $args ) : wp_safe_remote_get( $url, $args );
	if ( is_wp_error( $res ) ) {
		return 'error';
	}
	$code = (int) wp_remote_retrieve_response_code( $res );
	if ( 404 === $code || 410 === $code ) {
		return 'missing';
	}
	return $code >= 200 && $code < 400 ? 'ok' : 'error';
}

/* ------------------------------------------------------------------ REST */

add_action(
	'rest_api_init',
	function () {
		$admin = fn() => current_user_can( 'manage_options' );
		$route = fn( $path, $method, $cb, $perm = null ) => register_rest_route( 'tawhed/v1', $path, array( 'methods' => $method, 'permission_callback' => $perm ?: $admin, 'callback' => $cb ) );

		// How many items use a file or folder of an account (before moving, renaming or deleting it in «الملفات»).
		$route(
			'/files/usage',
			'GET',
			function ( WP_REST_Request $req ) {
				$root = (string) $req['root'];
				if ( ! tawhed_files_can( $root, 'change' ) ) { // those who may move or delete it
					return new WP_Error( 'tawhed_files', 'ليس لك الوصول إلى هذا الحساب', array( 'status' => 403 ) );
				}
				$url = tawhed_relink_account_url( $root, (string) $req['path'] );
				if ( '' === $url ) {
					return rest_ensure_response( array( 'count' => -1 ) ); // the account has no public link: unknown
				}
				$items = array();
				foreach ( tawhed_relink_plan( $url, $url . '-x', (bool) $req['dir'] ) as list( $f ) ) {
					$items[ $f[0] . $f[1] ] = true;
				}
				return rest_ensure_response( array( 'count' => count( $items ) ) );
			},
			fn() => current_user_can( 'upload_files' )
		);

		// The «تحديث الروابط» screen: from an account and two paths, or from two links.
		$pair = function ( WP_REST_Request $req ) {
			if ( '' !== (string) $req['oldUrl'] ) {
				return array( esc_url_raw( (string) $req['oldUrl'] ), esc_url_raw( (string) $req['newUrl'] ) );
			}
			return array( tawhed_relink_account_url( (string) $req['root'], (string) $req['from'] ), tawhed_relink_account_url( (string) $req['root'], (string) $req['to'] ) );
		};
		$route(
			'/relink/preview',
			'POST',
			function ( WP_REST_Request $req ) use ( $pair ) {
				list( $old, $new ) = $pair( $req );
				if ( '' === $old || '' === $new ) {
					return new WP_Error( 'tawhed_relink', 'هذا الحساب بلا «رابط عام» في «إدارة FTP»، فلا يُعرف رابط ملفاته. أضفه هناك أولًا، أو اكتب الرابطين بنفسك.', array( 'status' => 400 ) );
				}
				// The new place must be there (the account opened with its password when it is FTP).
				$exists = null;
				$acc    = '' === (string) $req['oldUrl'] ? array( (string) $req['root'], (string) $req['to'] ) : tawhed_relink_account_of( $new );
				if ( $acc ) {
					$fs = Tawhed_Files_FS::open( $acc[0], tawhed_ftp_pass( $req ) );
					if ( is_wp_error( $fs ) ) {
						return $fs;
					}
					$exists = $fs->exists( $acc[1] );
				}
				$rows = tawhed_relink_rows( tawhed_relink_plan( $old, $new, (bool) $req['dir'] ) );
				return rest_ensure_response( array( 'old' => $old, 'new' => $new, 'exists' => $exists, 'root' => $acc ? $acc[0] : null, 'rows' => array_slice( $rows, 0, 1000 ), 'count' => count( $rows ) ) );
			}
		);
		$route(
			'/relink/apply',
			'POST',
			function ( WP_REST_Request $req ) use ( $pair ) {
				list( $old, $new ) = $pair( $req );
				list( $n, $id )    = tawhed_relink_all( $old, $new, (bool) $req['dir'], (string) $req['why'] ?: 'أداة تحديث الروابط' );
				return rest_ensure_response( array( 'changed' => $n, 'log' => $id ) );
			}
		);
		$route( '/relink/log', 'GET', fn() => rest_ensure_response( array( 'log' => tawhed_relink_log_public() ) ) );
		$route(
			'/relink/undo',
			'POST',
			function ( WP_REST_Request $req ) {
				$log = (array) get_option( 'tawhed_relink_log', array() );
				foreach ( $log as $e ) {
					if ( ( $e['id'] ?? '' ) !== (string) $req['id'] || ! empty( $e['undone'] ) ) {
						continue;
					}
					if ( empty( $e['places'] ) ) {
						return new WP_Error( 'tawhed_relink', 'هذا التغيير قديم، لا يمكن التراجع عنه من هنا', array( 'status' => 409 ) );
					}
					// The links go back only if the file or folder is back at its old place.
					$acc = tawhed_relink_account_of( $e['old'] );
					if ( $acc ) {
						$fs = Tawhed_Files_FS::open( $acc[0], tawhed_ftp_pass( $req ) );
						if ( is_wp_error( $fs ) ) {
							return $fs;
						}
						if ( ! $fs->exists( $acc[1] ) ) {
							return new WP_Error( 'tawhed_relink', 'الملف أو المجلد ليس في مكانه القديم (' . $acc[1] . '). أعده إليه أولًا ثم تراجع، وإلا صارت الروابط إلى مكان فارغ.', array( 'status' => 409 ) );
						}
					}
					$before    = count( (array) $e['places'] );
					list( $n ) = tawhed_relink_apply( $e['new'], $e['old'], ! empty( $e['dir'] ), 'تراجع', array( 'places' => (array) $e['places'] ) );
					if ( $n ) {
						$log = (array) get_option( 'tawhed_relink_log', array() ); // the undo logged itself on top
						foreach ( $log as &$x ) {
							if ( ( $x['id'] ?? '' ) === $e['id'] ) {
								$x['undone'] = current_time( 'Y-m-d H:i' );
							}
						}
						unset( $x );
						update_option( 'tawhed_relink_log', $log, false );
					}
					return rest_ensure_response( array( 'changed' => $n, 'places' => $before ) );
				}
				return new WP_Error( 'tawhed_relink', 'هذا التغيير غير موجود أو تُراجع عنه من قبل', array( 'status' => 404 ) );
			}
		);

		// The check: the items' links page by page, then some links at a time.
		$route(
			'/relink/items',
			'GET',
			function ( WP_REST_Request $req ) {
				list( $items, $more ) = tawhed_relink_items( (int) $req['page'] );
				return rest_ensure_response( array( 'items' => $items, 'more' => $more ) );
			}
		);
		$route(
			'/relink/check',
			'POST',
			function ( WP_REST_Request $req ) {
				$out = array();
				foreach ( array_slice( array_unique( array_map( 'strval', (array) $req['urls'] ) ), 0, 5 ) as $u ) {
					// A link into one of the accounts is judged by the account (relink/exists); any other by its first byte.
					$acc   = tawhed_relink_account_of( $u );
					$state = $acc ? 'account' : ( preg_match( '#^https?://#i', $u ) ? tawhed_relink_check_url( $u ) : 'error' );
					$out[] = array( 'url' => $u, 'state' => $state, 'root' => $acc ? $acc[0] : null, 'rel' => $acc ? $acc[1] : '' );
				}
				return rest_ensure_response( array( 'items' => $out ) );
			}
		);
		// Which of these paths are files in the account (asked of the account itself, not of a list).
		$route(
			'/relink/exists',
			'POST',
			function ( WP_REST_Request $req ) {
				$fs = Tawhed_Files_FS::open( (string) $req['root'], tawhed_ftp_pass( $req ) );
				if ( is_wp_error( $fs ) ) {
					return $fs;
				}
				$have = array();
				foreach ( array_slice( array_map( 'strval', (array) $req['rels'] ), 0, 30 ) as $rel ) {
					$have[ $rel ] = $fs->size( $rel ) >= 0;
				}
				return rest_ensure_response( array( 'have' => $have ) );
			}
		);
		// An account's files, every folder (for «files of the same name»): kept an hour.
		$route(
			'/relink/index',
			'GET',
			function ( WP_REST_Request $req ) {
				$root = (string) $req['root'];
				$key  = 'tawhed_relink_idx_' . md5( $root );
				$hit  = $req['fresh'] ? false : get_transient( $key );
				if ( is_array( $hit ) ) {
					return rest_ensure_response( $hit + array( 'cached' => true ) );
				}
				$fs = Tawhed_Files_FS::open( $root, tawhed_ftp_pass( $req ) );
				if ( is_wp_error( $fs ) ) {
					return $fs;
				}
				if ( function_exists( 'set_time_limit' ) ) {
					@set_time_limit( 300 ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
				}
				$out = array( 'files' => $fs->walk( '', 20000 ), 'partial' => $fs->walk_partial );
				set_transient( $key, $out, HOUR_IN_SECONDS );
				return rest_ensure_response( $out + array( 'cached' => false ) );
			}
		);
		// One item's link, from a broken one to the file chosen (logged, can be undone).
		$route(
			'/relink/fix',
			'POST',
			function ( WP_REST_Request $req ) {
				$id   = (int) $req['id'];
				$root = (string) $req['root'];
				$new  = tawhed_relink_account_url( $root, (string) $req['rel'] );
				$old  = esc_url_raw( (string) $req['url'] );
				if ( ! $id || ! get_post( $id ) || '' === $new || '' === $old ) {
					return new WP_Error( 'tawhed_relink', 'بيانات ناقصة', array( 'status' => 400 ) );
				}
				list( $n, $log ) = tawhed_relink_apply( $old, $new, false, 'إصلاح رابط مكسور', array( 'posts' => array( $id ) ) );
				return rest_ensure_response( array( 'changed' => $n, 'url' => $new, 'log' => $log ) );
			}
		);
	}
);

/* ------------------------------------------------------------------ the dashboard screen («تحديث الروابط») */

function tawhed_manage_data_relink() {
	return array(
		'accounts' => array_merge( array( array( 'id' => '', 'name' => 'ملفات الموقع', 'kind' => 'site', 'url' => tawhed_relink_account_url( '', '' ) ) ), array_map( fn( $a ) => array( 'id' => $a['id'], 'name' => $a['name'], 'kind' => $a['kind'], 'url' => tawhed_relink_account_url( $a['id'], '' ) ), tawhed_file_accounts() ) ),
		'log'      => tawhed_relink_log_public(),
		'filesUrl' => tawhed_manage_url( 'files' ),
	);
}
