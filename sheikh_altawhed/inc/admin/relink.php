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
 * with its letters encoded (%D8%…) or not or in part, over http or https, with www or without. In the meta (a whole value is one link) it must be the
 * whole link or a path under the folder; in a text it must end where a link ends (a quote, a bracket, a space …).
 *
 * The log (option tawhed_relink_log, newest first, 30 kept, and more of those of one item): { id, time, old, new, dir, why, n, root, places: { "post:12:media" =>
 * fingerprint of the value written } }. Written BEFORE the changes (a request cut by a time limit still leaves its
 * record). An undo changes back only the places that still hold what was written (a later edit is never overwritten),
 * and only when the file or folder is back at its old place.
 */

defined( 'ABSPATH' ) || exit;

const TAWHED_RELINK_MAX = 5000;

/* ------------------------------------------------------------------ matching and replacing */

/** A link in its parts: [ scheme, host (and port), path with its letters plain, the rest (?… or #…) ] or null. */
function tawhed_relink_parts( $u ) {
	return preg_match( '~^(https?)://([^/?#]+)([^?#]*)(.*)$~is', trim( (string) $u ), $m ) ? array( strtolower( $m[1] ), strtolower( $m[2] ), preg_replace( '#/{2,}#', '/', rawurldecode( $m[3] ) ), $m[4] ) : null;
}

/**
 * How the old link is found and what it becomes: [ re: its pattern without its end, host: a word every form of it holds,
 * to: what a match becomes ], or null when one of the two is not a link.
 *
 * A real link is often written half encoded («…/الدرس%20الأول.mp3» as WordPress saves it, «…%D8%AF (2).mp3» as browsers
 * copy it): each letter is matched plain or encoded. http or https, and with www or without, are the same file; they stay
 * as they are written when only the path changes, and become the new link's own otherwise. A match written plain becomes plain, any
 * other encoded; a new link never carries a quote or < > as such (it could close an attribute in a text).
 */
function tawhed_relink_rule( $old, $new ) {
	$o = tawhed_relink_parts( $old );
	$n = tawhed_relink_parts( $new );
	if ( ! $o || ! $n ) {
		return null;
	}
	$bare = fn( $h ) => (string) preg_replace( '/^www\./', '', $h );
	$path = '';
	// (Old servers' names in Windows letters, %C7%E1…, are not UTF-8: byte by byte then, and only encoded.)
	$utf = (bool) preg_match( '//u', $o[2] );
	foreach ( $utf ? preg_split( '//u', $o[2], -1, PREG_SPLIT_NO_EMPTY ) : str_split( $o[2] ) as $c ) {
		if ( '/' === $c || preg_match( '/[A-Za-z0-9]/', $c ) ) {
			$path .= '/' === $c ? '/+' : $c; // («/media//series/…», typed by mistake in old sites, opens the same file)
			continue;
		}
		if ( ! $utf && ord( $c ) > 127 ) {
			$path .= '(?i:' . rawurlencode( $c ) . ')';
			continue;
		}
		$path .= '(?:' . preg_quote( $c ) . ( '&' === $c ? '(?:amp;|\#0?38;)?' : '' ) . '|(?i:' . ( preg_match( '/[._~-]/', $c ) ? '%' . bin2hex( $c ) : rawurlencode( $c ) ) . '))';
	}
	$safe  = fn( $u ) => strtr( $u, array( '"' => '%22', "'" => '%27', '<' => '%3C', '>' => '%3E' ) );
	$plain = $safe( $n[2] . $n[3] );
	$coded = implode( '/', array_map( 'rawurlencode', explode( '/', $n[2] ) ) ) . $safe( $n[3] );
	return array(
		're'   => '(?i:(https?)://(www\.|)' . preg_quote( $bare( $o[1] ) ) . ')' . $path . str_replace( '&', '&(?:amp;|\#0?38;)?', preg_quote( $o[3] ) ),
		'host' => $bare( $o[1] ),
		'to'   => function ( $m ) use ( $o, $n, $bare, $plain, $coded ) {
			$as_is = ! preg_match( '/%[0-9A-F]{2}/i', $m[0] ) && preg_match( '/[^\x21-\x7E]/', $m[0] ) && preg_match( '/^[^%?#]*$/u', $n[2] );
			return ( $o[0] === $n[0] && $o[1] === $n[1] ? $m[1] : $n[0] ) . '://' . ( $o[1] === $n[1] ? $m[2] . $bare( $n[1] ) : $n[1] ) . ( $as_is ? $plain : $coded );
		},
	);
}

/**
 * $s with the link (a file) or the links under it (a folder) changed. $whole: $s is one link (meta), so the link must
 * start it; otherwise $s is a text, and the link must end where links end.
 */
function tawhed_relink_str( $s, $rule, $dir, $whole ) {
	if ( $whole ) {
		$pat = '{^' . $rule['re'] . ( $dir ? '(?=/|$|[?#])' : '(?=$|[?#])' ) . '}u';
	} else {
		// A folder: a space never ends it («دروس قديمة/…» is not «دروس», «a (2)/» is not «a»). A file: a space ends
		// it (a link written in a sentence), but not one followed by a bracket («x.mp3 (2).mp3» is not «x.mp3»).
		$end = $dir ? '[?#"\'<>\])]' : '[?#"\'<>\])]|\s(?!\()';
		$pat = '{' . $rule['re'] . ( $dir ? '(?=/|$|' . $end . ')' : '(?=$|' . $end . ')' ) . '}u';
	}
	$r = preg_replace_callback( $pat, $rule['to'], (string) $s );
	return null === $r ? (string) $s : $r; // a pattern that fails changes nothing
}

/**
 * The places that may hold a link (its host, in SQL; the exact rule decides later, on the values read here, since a link
 * is written in too many ways for LIKE): [ [ kind, id, where, key ] ].
 */
function tawhed_relink_places( $rule, $dir ) {
	global $wpdb;
	$found = array();
	$like  = '%' . $wpdb->esc_like( $rule['host'] ) . '%';
	$has   = fn( $v ) => preg_match( '{' . $rule['re'] . '}u', (string) $v );
	// phpcs:disable WordPress.DB.DirectDatabaseQuery
	$meta = $wpdb->get_results( $wpdb->prepare( "SELECT m.post_id, m.meta_key, m.meta_value FROM {$wpdb->postmeta} m JOIN {$wpdb->posts} p ON p.ID = m.post_id WHERE p.post_type LIKE 'tawhed\\_%%' AND p.post_status <> 'auto-draft' AND m.meta_key IN ('tawhed_media_url','tawhed_alt_url','tawhed_attachments') AND m.meta_value LIKE %s", $like ) );
	foreach ( (array) $meta as $r ) {
		if ( count( $found ) >= TAWHED_RELINK_MAX ) {
			break;
		}
		// A main link is one link: judged whole here, so that those already changed leave room for the rest.
		if ( 'tawhed_attachments' === $r->meta_key ? $has( $r->meta_value ) : tawhed_relink_str( $r->meta_value, $rule, $dir, true ) !== $r->meta_value ) {
			$found[] = array( 'post', (int) $r->post_id, array( 'tawhed_media_url' => 'media', 'tawhed_alt_url' => 'alt' )[ $r->meta_key ] ?? 'attach', $r->meta_key );
		}
	}
	$text = $wpdb->get_col( $wpdb->prepare( "SELECT ID FROM {$wpdb->posts} WHERE post_type LIKE 'tawhed\\_%%' AND post_status <> 'auto-draft' AND post_content LIKE %s", $like ) );
	foreach ( array_chunk( array_map( 'intval', (array) $text ), 100 ) as $ids ) { // the texts are long: a few in memory at a time
		foreach ( (array) $wpdb->get_results( "SELECT ID, post_content FROM {$wpdb->posts} WHERE ID IN (" . implode( ',', $ids ) . ')' ) as $r ) { // phpcs:ignore WordPress.DB.PreparedSQL
			if ( $has( $r->post_content ) ) {
				$found[] = array( 'post', (int) $r->ID, 'content', 'post_content' );
			}
		}
	}
	$terms = $wpdb->get_results( $wpdb->prepare( "SELECT term_id, meta_key, meta_value FROM {$wpdb->termmeta} WHERE meta_key IN ('tawhed_image','tawhed_photo','tawhed_cover') AND meta_value LIKE %s", $like ) );
	// phpcs:enable
	foreach ( (array) $terms as $r ) { // a series' picture, a sheikh's photo, a season's cover
		if ( $has( $r->meta_value ) ) {
			$found[] = array( 'term', (int) $r->term_id, substr( $r->meta_key, 7 ), $r->meta_key );
		}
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
function tawhed_relink_change( $f, $rule, $dir ) {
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
				$u = tawhed_relink_str( (string) $a['url'], $rule, $dir, true );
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
	$after  = tawhed_relink_str( $before, $rule, $dir, 'content' !== $where );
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
		$was = 'media' === $where ? tawhed_detect_link( (string) get_post_meta( $id, $key, true ) ) : null;
		update_post_meta( $id, $key, wp_slash( $value ) );
		// From YouTube to a file or back: the player follows the item's kind, not its link (it kept playing the old one).
		if ( 'media' === $where ) {
			$now = tawhed_detect_link( (string) $value );
			if ( 'youtube' === $was['kind'] || 'youtube' === $now['kind'] ) {
				update_post_meta( $id, 'tawhed_media_kind', in_array( $now['kind'], array( 'youtube', 'pdf' ), true ) ? $now['kind'] : 'file' );
				update_post_meta( $id, 'tawhed_youtube_id', $now['youtube_id'] ?? '' );
			}
		}
	}
}

/**
 * The changes of $old (a file's link, or a folder's: then every link under it) to $new: [ [ place, change ] ].
 * Only places the person may edit. $only: an undo ([ 'places' => [ key => fingerprint ], 'was' => [ key => value ] ]: a place still
 * holding what was written) or one item ([ 'posts' => [ ids ] ]).
 */
function tawhed_relink_plan( $old, $new, $dir, $only = null ) {
	$rule = tawhed_relink_rule( $old, $new );
	$plan = array();
	$seen = array();
	foreach ( $rule ? tawhed_relink_places( $rule, (bool) $dir ) : array() as $f ) {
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
		$c = tawhed_relink_change( $f, $rule, (bool) $dir );
		if ( $c && isset( $only['was'][ $k ] ) ) {
			$c[0] = $only['was'][ $k ]; // kept as it was: changing the link back would not give the same one
		}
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
	$was    = array();
	$back   = tawhed_relink_rule( $new, $old );
	foreach ( $plan as list( $f, $c ) ) {
		$items[ $f[0] . $f[1] ]           = true;
		$places[ tawhed_relink_key( $f ) ] = $c[1];
		// An undo changes the link back; where that would not lead to the very same address (http and https, www, a link that
		// was at the new place before), the value itself is kept for it.
		$text = 'content' === $f[2];
		$flat = fn( $v ) => rawurldecode( is_array( $v ) ? implode( "\n", array_column( $v, 'url' ) ) : (string) $v );
		$orig = 'attach' === $f[2] ? get_post_meta( $f[1], $f[3], true ) : tawhed_relink_value( $f );
		$undo = is_array( $c[0] ) ? array_map( fn( $a ) => is_array( $a ) && isset( $a['url'] ) ? array( 'url' => tawhed_relink_str( $a['url'], $back, $dir, true ) ) : $a, $c[0] ) : tawhed_relink_str( $c[0], $back, $dir, ! $text );
		if ( $flat( $undo ) !== $flat( $orig ) ) {
			$was[ tawhed_relink_key( $f ) ] = $orig;
		}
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
	) + ( $was ? array( 'was' => $was ) : array() );
	$log = array_values( (array) get_option( 'tawhed_relink_log', array() ) );
	array_unshift( $log, $entry );
	// The last 30, and after them up to 1000 that touched one item («إصلاح كل ما له اقتراح واحد» writes one for each: with 30
	// in all, the others could not be undone, and the changes before them were lost).
	$log = array_values( array_filter( $log, fn( $e, $i ) => $i < 30 || ( $i < 1000 && count( (array) ( $e['places'] ?? array() ) ) < 3 ), ARRAY_FILTER_USE_BOTH ) );
	update_option( 'tawhed_relink_log', $log, false );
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
		fn( $e ) => array_diff_key( (array) $e, array( 'places' => 1, 'was' => 1, 'ids' => 1 ) ),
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
 * A link outside the accounts: is its file there? 'ok' | 'missing' (404/410, or a web page instead of the sound, video or
 * PDF; $file: instead of any file) | 'error' (no answer, or a refusal: not judged).
 * Asked like the transfer tool asks (inc/admin/transfer.php): no address inside the server's own network.
 */
function tawhed_relink_check_url( $url, $file = false ) {
	$args = array( 'timeout' => 6, 'redirection' => 4, 'headers' => array( 'Range' => 'bytes=0-0' ), 'limit_response_size' => 4096 );
	$url  = tawhed_safe_url( $url ); // Arabic letters and spaces, as the players ask for it
	$res  = function_exists( 'tawhed_xfer_get' ) ? tawhed_xfer_get( $url, $args ) : wp_safe_remote_get( $url, $args );
	if ( is_wp_error( $res ) ) {
		return 'error';
	}
	$code = (int) wp_remote_retrieve_response_code( $res );
	if ( 404 === $code || 410 === $code ) {
		return 'missing';
	}
	if ( $code >= 200 && $code < 300 && false !== stripos( (string) wp_remote_retrieve_header( $res, 'content-type' ), 'text/html' ) ) {
		return $file || in_array( tawhed_detect_link( $url )['kind'], array( 'video', 'audio', 'pdf' ), true ) ? 'missing' : 'ok';
	}
	return $code >= 200 && $code < 400 ? 'ok' : 'error';
}

/**
 * The links of a change as they will be, some of them asked for as a visitor asks, before anything is written: a wrong new
 * address, or files that are not there yet, are said first. At most 24 links, from every folder directly under the new
 * address in turn (the files of some folders may have moved, and those of others not), and no longer than some 25 seconds.
 * $fs: the open account of the new address, asked when the link itself does not answer.
 *
 * @return array { total: links, asked, ok, missing: [links that do not open], folders: [their folders], error: how many
 * could not be checked }
 */
function tawhed_relink_probe( $plan, $new, $fs = null ) {
	$out   = array( 'total' => 0, 'asked' => 0, 'ok' => 0, 'missing' => array(), 'folders' => array(), 'error' => 0 );
	$base  = tawhed_relink_parts( $new );
	$links = array(); // link → whether it must be a file (an item's own link), not a page
	foreach ( $plan as list( $f, $c ) ) {
		foreach ( explode( "\n", $c[3] ) as $u ) {
			if ( preg_match( '#^https?://#i', $u ) && 'youtube' !== tawhed_detect_link( $u )['kind'] ) {
				$links[ $u ] = ! empty( $links[ $u ] ) || 'media' === $f[2];
			}
		}
	}
	$groups = array();
	foreach ( array_keys( $links ) as $u ) {
		$p = tawhed_relink_parts( $u );
		$r = $base && $p ? explode( '/', ltrim( (string) substr( $p[2], strlen( rtrim( $base[2], '/' ) ) ), '/' ) ) : array();
		$groups[ count( $r ) > 1 ? $r[0] : '' ][] = $u;
	}
	$out['total'] = count( $links );
	$pick         = array();
	for ( $i = 0; $i < 3; $i++ ) { // of each folder its first, then its last, then one between them
		foreach ( $groups as $g => $list ) {
			$pick[ $list[ array( 0, count( $list ) - 1, intdiv( count( $list ), 2 ) )[ $i ] ] ] = $g;
		}
	}
	$pick   = array_slice( $pick, 0, 24, true );
	$start  = microtime( true );
	$silent = 0;
	foreach ( $pick as $u => $g ) {
		$s = $silent > 2 || microtime( true ) - $start > 25 ? 'error' : tawhed_relink_check_url( $u, $links[ $u ] );
		$silent = 'error' === $s ? $silent + 1 : 0;
		if ( 'error' === $s && $fs ) {
			$acc = tawhed_relink_account_of( $u );
			$s   = $acc && $fs->exists( $acc[1] ) ? 'ok' : $s;
		}
		$out['asked']++;
		if ( 'missing' === $s ) {
			$out['missing'][] = $u;
			if ( '' !== (string) $g && ! in_array( (string) $g, $out['folders'], true ) ) {
				$out['folders'][] = (string) $g;
			}
		} else {
			$out[ $s ]++;
		}
	}
	return $out;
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
				// Without its last «/», as the change itself takes it: with it, «…/media/» was found in no item.
				return array( untrailingslashit( esc_url_raw( (string) $req['oldUrl'] ) ), untrailingslashit( esc_url_raw( (string) $req['newUrl'] ) ) );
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
				$plan = tawhed_relink_plan( $old, $new, (bool) $req['dir'] );
				$rows = tawhed_relink_rows( $plan );
				$probe = tawhed_relink_probe( $plan, $new, $acc ? $fs : null );
				if ( $probe['asked'] && ! $probe['missing'] ) {
					set_transient( 'tawhed_relink_ok_' . md5( $old . '|' . $new . '|' . (int) $req['dir'] ), 1, 10 * MINUTE_IN_SECONDS ); // the change itself need not ask again
				}
				// None: a link that holds the same name elsewhere, shown so that the person sees what the items really have (after
				// a move from another site they still hold its address, not the account's).
				$other = '';
				$tail  = tawhed_relink_parts( $old );
				$tail  = $tail ? '/' . basename( $tail[2] ) . '/' : '//';
				if ( ! $plan && '//' !== $tail ) {
					global $wpdb;
					foreach ( $wpdb->get_col( "SELECT m.meta_value FROM {$wpdb->postmeta} m JOIN {$wpdb->posts} p ON p.ID = m.post_id WHERE p.post_type LIKE 'tawhed\\_%' AND p.post_status <> 'auto-draft' AND m.meta_key = 'tawhed_media_url' AND m.meta_value LIKE '%://%'" ) as $v ) { // phpcs:ignore WordPress.DB.DirectDatabaseQuery
						if ( false !== strpos( rawurldecode( $v ) . '/', $tail ) ) {
							$other = $v;
							break;
						}
					}
				}
				return rest_ensure_response( array( 'old' => $old, 'new' => $new, 'exists' => $exists, 'other' => $other, 'probe' => $probe, 'root' => $acc ? $acc[0] : null, 'rows' => array_slice( $rows, 0, 1000 ), 'count' => count( $rows ) ) );
			}
		);
		$route(
			'/relink/apply',
			'POST',
			function ( WP_REST_Request $req ) use ( $pair ) {
				list( $old, $new ) = $pair( $req );
				// Links to files that do not open are not written unless the person was told and said so (force): a whole host was
				// swapped once for folders whose files had never left the old one.
				$key = 'tawhed_relink_ok_' . md5( $old . '|' . $new . '|' . (int) $req['dir'] );
				if ( ! $req['force'] && ! get_transient( $key ) ) {
					$probe = tawhed_relink_probe( tawhed_relink_plan( $old, $new, (bool) $req['dir'] ), $new );
					if ( $probe['missing'] ) {
						return new WP_Error( 'tawhed_relink_missing', sprintf( 'لم يتغير شيء: جُرّب %1$d من الروابط الجديدة فلم يُفتح منها %2$d، مثل %3$s. انقل الملفات إلى العنوان الجديد أولًا، أو اختر «أعرف، حدّث الروابط على أي حال».', $probe['asked'], count( $probe['missing'] ), $probe['missing'][0] ), array( 'status' => 409, 'probe' => $probe ) );
					}
				}
				delete_transient( $key );
				list( $n, $id ) = tawhed_relink_all( $old, $new, (bool) $req['dir'], (string) $req['why'] ?: 'أداة تحديث الروابط' );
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
					// (force: the person was told it is not there, and wants the former links all the same.)
					if ( $acc && ! $req['force'] ) {
						$fs = Tawhed_Files_FS::open( $acc[0], tawhed_ftp_pass( $req ) );
						if ( is_wp_error( $fs ) ) {
							return $fs;
						}
						if ( ! $fs->exists( $acc[1] ) ) {
							return new WP_Error( 'tawhed_relink_gone', 'الملف أو المجلد ليس في مكانه القديم (' . $acc[1] . '). أعده إليه أولًا ثم تراجع، وإلا صارت الروابط إلى مكان فارغ.', array( 'status' => 409 ) );
						}
					}
					$before    = count( (array) $e['places'] );
					list( $n ) = tawhed_relink_apply( $e['new'], $e['old'], ! empty( $e['dir'] ), 'تراجع', array( 'places' => (array) $e['places'], 'was' => (array) ( $e['was'] ?? array() ) ) );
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
		// A change made sure of leaves the log (the links stay as they are; it can no longer be undone).
		$route(
			'/relink/forget',
			'POST',
			function ( WP_REST_Request $req ) {
				$id   = (string) $req['id'];
				$log  = array_values( (array) get_option( 'tawhed_relink_log', array() ) );
				$left = array_values( array_filter( $log, fn( $e ) => '' === $id || (string) ( $e['id'] ?? '' ) !== $id ) );
				if ( count( $left ) === count( $log ) ) {
					return new WP_Error( 'tawhed_relink', 'هذا التغيير ليس في السجل', array( 'status' => 404 ) );
				}
				update_option( 'tawhed_relink_log', $left, false );
				return rest_ensure_response( array( 'log' => tawhed_relink_log_public() ) );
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
