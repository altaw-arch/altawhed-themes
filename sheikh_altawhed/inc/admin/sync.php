<?php
/**
 * «مواقع المشايخ» (owner's request, 27 Dec 2026): an item published on altawhed.net for a sheikh who has a site of his own
 * (sheikh_altawhed) is added there by itself; and what the sheikh published there and is not here is shown, to choose from.
 *
 * Nobody writes in the other's site: each READS what the other publishes for everyone.
 *
 *   altawhed.net   GET  tawhed/v1/sync-feed   the items of one sheikh published after a given moment (public, small)
 *                  «مواقع المشايخ»: which sheikh has which site. A minute after publishing, a signal goes to that site.
 *   sheikh's site  POST tawhed/v1/sync-ping   the signal. It carries nothing: the site only goes and reads its source.
 *                  GET  tawhed/v1/sync-info   whose site this is, and whether it follows the source
 *                  Besides the signal it asks twice a day. What it finds is compared with what it has:
 *                    the same link, or an item without a link by the same title   → here already, nothing is added
 *                    the same title with another link (unless in another series)  → waits for a decision
 *                    more than TAWHED_SYNC_MANY at once                           → wait for a decision (a mistake, a break-in)
 *                    what was deleted here                                        → does not come back
 *
 * The meta kept: _tawhed_pub_at (when the item became public, to the feed), _tawhed_no_sync (not for the sheikh's site),
 * _tawhed_src («host|id» of the same item on the other site; one row for each).
 *
 * The same file in both themes. The comparison itself: tawhed_sync_index() and tawhed_sync_judge(), used by mirror.php too.
 */

defined( 'ABSPATH' ) || exit;

const TAWHED_SYNC_MANY  = 30; // more new items than this at once are not added without a person
const TAWHED_SYNC_BATCH = 6;  // items made in one run (each may bring a picture)
const TAWHED_SYNC_PAGE  = 20; // items in one answer of the feed

/** Is this a sheikh's own site? */
function tawhed_sync_is_one() {
	return function_exists( 'tawhed_site_sheikh_id' );
}

/** A site as it is written in _tawhed_src: its host (and port), without «www.». */
function tawhed_sync_host( $url ) {
	$h = strtolower( (string) wp_parse_url( (string) $url, PHP_URL_HOST ) );
	$p = (int) wp_parse_url( (string) $url, PHP_URL_PORT );
	return preg_replace( '/^www\./', '', $h ) . ( $p && 80 !== $p && 443 !== $p ? ':' . $p : '' );
}

/** The item types of the sections: type => key. */
function tawhed_sync_types() {
	$out = array();
	foreach ( tawhed_sections() as $k => $s ) {
		$out[ $s['type'] ] = $k;
	}
	return $out;
}

/** One answer of the other site (JSON), or WP_Error with words for people. */
function tawhed_sync_read( $site, $route, $args = array(), $timeout = 20 ) {
	$url = trailingslashit( $site ) . '?rest_route=' . rawurlencode( $route );
	foreach ( $args as $k => $v ) {
		$url .= '&' . $k . '=' . rawurlencode( (string) $v );
	}
	$ask = array( 'timeout' => $timeout, 'limit_response_size' => 30 * MB_IN_BYTES );
	$res = tawhed_xfer_get( $url, $ask );
	if ( is_wp_error( $res ) && 'http_request_failed' === $res->get_error_code() ) { // a line that broke: once more (it only reads)
		$res = tawhed_xfer_get( $url, $ask );
	}
	if ( is_wp_error( $res ) ) {
		return new WP_Error( 'tawhed_sync', 'تعذّر الوصول إلى ' . tawhed_sync_host( $site ) . ': ' . $res->get_error_message(), array( 'status' => 502 ) );
	}
	$code = (int) wp_remote_retrieve_response_code( $res );
	$j    = json_decode( (string) wp_remote_retrieve_body( $res ), true );
	if ( 200 === $code && is_array( $j ) ) {
		return $j;
	}
	$why = is_array( $j ) && is_string( $j['code'] ?? null ) ? $j['code'] : '';
	if ( 'tawhed_mirror_nosheikh' === $why ) {
		return new WP_Error( 'tawhed_sync', 'لا يوجد في ' . tawhed_sync_host( $site ) . ' شيخ بهذا الاسم. تأكد أن الاسم مكتوب في الموقعين كتابة واحدة.', array( 'status' => 404 ) );
	}
	if ( 'rest_no_route' === $why || ! is_array( $j ) ) {
		return new WP_Error( 'tawhed_sync', 'الموقع ' . tawhed_sync_host( $site ) . ' لا يجيب بعد: ثبّت عليه آخر نسخة من القالب أولًا.', array( 'status' => 502 ) );
	}
	return new WP_Error( 'tawhed_sync', 'ردّ ' . tawhed_sync_host( $site ) . ' بخطأ (' . $code . ')، حاول بعد قليل.', array( 'status' => 502 ) );
}

/* ------------------------------------------------------------------ is an item here already? */

/** What this site has: its items by link, by title, and by their place on the other site. */
function tawhed_sync_index() {
	global $wpdb;
	$ix = array( 'link' => array(), 'gone' => array(), 'title' => array(), 'src' => array() );
	// phpcs:disable WordPress.DB.DirectDatabaseQuery
	$rows = $wpdb->get_results( "SELECT p.ID, p.post_type, p.post_title, p.post_status, m1.meta_value AS url, m2.meta_value AS yt FROM {$wpdb->posts} p LEFT JOIN {$wpdb->postmeta} m1 ON m1.post_id = p.ID AND m1.meta_key = 'tawhed_media_url' LEFT JOIN {$wpdb->postmeta} m2 ON m2.post_id = p.ID AND m2.meta_key = 'tawhed_youtube_id' WHERE p.post_type LIKE 'tawhed\\_%' AND p.post_status NOT IN ('auto-draft','inherit')" );
	$srcs = $wpdb->get_results( "SELECT m.post_id, m.meta_value, p.post_status FROM {$wpdb->postmeta} m JOIN {$wpdb->posts} p ON p.ID = m.post_id WHERE m.meta_key = '_tawhed_src'" );
	// phpcs:enable
	foreach ( (array) $rows as $r ) {
		$k = tawhed_mirror_key( (string) $r->url, (string) $r->yt );
		if ( 'trash' === $r->post_status ) {
			if ( '' !== $k ) {
				$ix['gone'][ $k ] = (int) $r->ID;
			}
			continue;
		}
		if ( '' !== $k ) {
			$ix['link'][ $k ] = (int) $r->ID;
		}
		$ix['title'][ $r->post_type . '|' . tawhed_mirror_norm( $r->post_title ) ][] = (int) $r->ID;
	}
	foreach ( (array) $srcs as $r ) {
		$ix['src'][ $r->meta_value ] = 'trash' === $r->post_status ? -(int) $r->post_id : (int) $r->post_id;
	}
	return $ix;
}

/**
 * An item of the other site against this one's: [ state, local id ].
 *   here  the same item is here      gone  it was here and was deleted
 *   ask   the same title in the same place, with another link      new  not here
 */
function tawhed_sync_judge( $x, $ix, $host ) {
	$key  = is_string( $x['key'] ?? null ) ? $x['key'] : '';
	$type = tawhed_sections()[ $key ]['type'] ?? '';
	$src  = $host . '|' . (int) ( $x['id'] ?? 0 );
	if ( isset( $ix['src'][ $src ] ) ) {
		$id = $ix['src'][ $src ];
		return $id < 0 ? array( 'gone', -$id ) : array( 'here', $id );
	}
	// It came from here in the first place.
	$mine = tawhed_sync_host( home_url( '/' ) ) . '|';
	foreach ( is_array( $x['src'] ?? null ) ? $x['src'] : array() as $s ) {
		if ( is_string( $s ) && 0 === strpos( $s, $mine ) ) {
			$p = get_post( (int) substr( $s, strlen( $mine ) ) );
			if ( ! $p || 0 !== strpos( $p->post_type, 'tawhed_' ) || 'trash' === $p->post_status ) {
				return array( 'gone', $p ? $p->ID : 0 );
			}
			return array( 'here', $p->ID );
		}
	}
	$m = is_array( $x['meta'] ?? null ) ? $x['meta'] : array();
	$k = tawhed_mirror_key( is_scalar( $m['tawhed_media_url'] ?? '' ) ? (string) ( $m['tawhed_media_url'] ?? '' ) : '', is_scalar( $m['tawhed_youtube_id'] ?? '' ) ? (string) ( $m['tawhed_youtube_id'] ?? '' ) : '' );
	if ( '' !== $k && isset( $ix['link'][ $k ] ) ) {
		return array( 'here', $ix['link'][ $k ] );
	}
	if ( '' !== $k && isset( $ix['gone'][ $k ] ) ) {
		return array( 'gone', $ix['gone'][ $k ] );
	}
	$t    = tawhed_mirror_norm( html_entity_decode( is_scalar( $x['title'] ?? '' ) ? (string) ( $x['title'] ?? '' ) : '', ENT_QUOTES, 'UTF-8' ) );
	$same = '' === $t ? array() : ( $ix['title'][ $type . '|' . $t ] ?? array() );
	if ( ! $same ) {
		return array( 'new', 0 );
	}
	if ( '' === $k ) { // an article, a consultation: its title is all there is to go by
		return array( 'here', $same[0] );
	}
	// «الدرس الأول» is in every series: the same title counts only where the series is the same, or one of the two has none.
	$theirs = array_map( 'tawhed_mirror_norm', array_filter( is_array( $x['series'] ?? null ) ? $x['series'] : array(), 'is_string' ) );
	foreach ( $same as $id ) {
		$ours = array_map( 'tawhed_mirror_norm', tawhed_mirror_term_names( $id, 'tawhed_series' ) );
		if ( ! $theirs || ! $ours || array_intersect( $theirs, $ours ) ) {
			return array( 'ask', $id );
		}
	}
	return array( 'new', 0 );
}

/** The local item and the other site's are one: written once. */
function tawhed_sync_tie( $id, $src ) {
	if ( $id && ! in_array( $src, get_post_meta( $id, '_tawhed_src' ), true ) ) {
		add_post_meta( $id, '_tawhed_src', $src );
	}
	$w = tawhed_sync_waiting();
	if ( isset( $w[ $src ] ) ) { // settled another way (chosen in the comparison): nothing left to decide
		unset( $w[ $src ] );
		update_option( 'tawhed_sync_wait', $w, false );
	}
}

/* ------------------------------------------------------------------ when an item becomes public */

/** The moment a published item is new to the sheikh's site: at publishing, when it is given to the sheikh, when its box is ticked again. */
function tawhed_sync_touch( $id ) {
	$types = tawhed_sync_types();
	if ( ! isset( $types[ get_post_type( $id ) ] ) || 'publish' !== get_post_status( $id ) ) {
		return;
	}
	update_post_meta( $id, '_tawhed_pub_at', time() );
	update_option( 'tawhed_export_rev', uniqid( '', true ), false );
	$GLOBALS['tawhed_sync_touched'][ (int) $id ] = 1;
}
add_action(
	'transition_post_status',
	function ( $new, $old, $post ) {
		if ( 'publish' === $new && 'publish' !== $old ) {
			tawhed_sync_touch( $post->ID );
		}
	},
	10,
	3
);
add_action(
	'set_object_terms',
	function ( $id, $terms, $tt, $tax, $append, $old ) {
		if ( 'tawhed_sheikh' === $tax && array_diff( array_map( 'intval', (array) $tt ), array_map( 'intval', (array) $old ) ) ) {
			tawhed_sync_touch( $id );
		}
	},
	10,
	6
);
// The signal, once the whole request is done (the item's sheikhs and its box are saved after its status).
add_action(
	'shutdown',
	function () {
		$ids = array_keys( (array) ( $GLOBALS['tawhed_sync_touched'] ?? array() ) );
		if ( ! $ids || tawhed_sync_is_one() ) {
			return;
		}
		$sites = tawhed_sync_sites();
		if ( ! $sites ) {
			return;
		}
		$due = array();
		foreach ( $ids as $id ) {
			if ( get_post_meta( $id, '_tawhed_no_sync', true ) ) {
				continue;
			}
			$t = get_the_terms( $id, 'tawhed_sheikh' );
			foreach ( is_array( $t ) ? $t : array() as $x ) {
				if ( isset( $sites[ $x->term_id ] ) ) {
					$due[ $x->term_id ] = 0;
				}
			}
		}
		if ( $due ) {
			update_option( 'tawhed_sync_due', $due + (array) get_option( 'tawhed_sync_due', array() ), false );
			if ( ! wp_next_scheduled( 'tawhed_sync_signal' ) ) { // many items one after the other: one signal
				wp_schedule_single_event( time() + MINUTE_IN_SECONDS, 'tawhed_sync_signal' );
			}
		}
	}
);

/* ------------------------------------------------------------------ altawhed.net: the sites, the signal, the box */

/** The sheikhs' sites: sheikh's term id => { url, ok (last answer), err, info }. */
function tawhed_sync_sites() {
	return array_filter( (array) get_option( 'tawhed_sync_sites', array() ), 'is_array' );
}
function tawhed_sync_site_note( $term, $note ) {
	$s = tawhed_sync_sites();
	if ( isset( $s[ $term ] ) ) {
		$s[ $term ] = array_merge( $s[ $term ], $note );
		update_option( 'tawhed_sync_sites', $s, false );
	}
}

/** «يوجد جديد» to one site: true, or WP_Error. */
function tawhed_sync_send( $site ) {
	$url = trailingslashit( $site ) . '?rest_route=' . rawurlencode( '/tawhed/v1/sync-ping' );
	if ( ! tawhed_xfer_url_ok( $url ) ) {
		return new WP_Error( 'tawhed_sync', 'عنوان غير مسموح' );
	}
	$pin = tawhed_xfer_pin( $url );
	$res = wp_safe_remote_post( $url, array( 'timeout' => 10, 'redirection' => 0, 'limit_response_size' => 65536 ) );
	if ( $pin ) {
		remove_action( 'http_api_curl', $pin );
	}
	if ( is_wp_error( $res ) ) {
		return $res;
	}
	$code = (int) wp_remote_retrieve_response_code( $res );
	return $code >= 200 && $code < 300 ? true : new WP_Error( 'tawhed_sync', 'الرد ' . $code );
}

/** The signals waiting; one that does not arrive is sent again, three times in all (the site asks by itself anyway). */
function tawhed_sync_signal_run() {
	$due = (array) get_option( 'tawhed_sync_due', array() );
	delete_option( 'tawhed_sync_due' );
	$sites = tawhed_sync_sites();
	$again = array();
	foreach ( $due as $term => $tries ) {
		if ( ! isset( $sites[ $term ] ) ) {
			continue;
		}
		$r = tawhed_sync_send( $sites[ $term ]['url'] );
		if ( is_wp_error( $r ) ) {
			tawhed_sync_site_note( $term, array( 'err' => 'لم تصل الإشارة: ' . $r->get_error_message() ) );
			if ( $tries < 2 ) {
				$again[ $term ] = $tries + 1;
			}
		} else {
			tawhed_sync_site_note( $term, array( 'ok' => time(), 'err' => '' ) );
		}
	}
	if ( $again ) {
		update_option( 'tawhed_sync_due', (array) get_option( 'tawhed_sync_due', array() ) + $again, false );
		if ( ! wp_next_scheduled( 'tawhed_sync_signal' ) ) {
			wp_schedule_single_event( time() + 11 * MINUTE_IN_SECONDS, 'tawhed_sync_signal' );
		}
	}
}
add_action( 'tawhed_sync_signal', 'tawhed_sync_signal_run' );

/** The linked site asked who it is: its answer kept, or WP_Error. */
function tawhed_sync_check( $term, $url ) {
	$j = tawhed_sync_read( $url, '/tawhed/v1/sync-info', array(), 12 );
	if ( is_wp_error( $j ) ) {
		return $j;
	}
	if ( ! isset( $j['sheikh'] ) ) {
		return new WP_Error( 'tawhed_sync', 'هذا العنوان ليس موقع شيخ بقالبنا.', array( 'status' => 400 ) );
	}
	$t = get_term( $term, 'tawhed_sheikh' );
	return array(
		'sheikh'  => sanitize_text_field( (string) $j['sheikh'] ),
		'on'      => ! empty( $j['on'] ),
		'source'  => sanitize_text_field( (string) ( $j['source'] ?? '' ) ),
		'waiting' => (int) ( $j['waiting'] ?? 0 ),
		'last'    => (int) ( $j['last'] ?? 0 ),
		'match'   => $t && ! is_wp_error( $t ) && tawhed_mirror_name( (string) $j['sheikh'] ) === tawhed_mirror_name( $t->name ),
	);
}

/** «مواقع المشايخ» for its screen. */
function tawhed_sync_sites_view() {
	$out = array();
	foreach ( tawhed_sync_sites() as $term => $s ) {
		$t = get_term( (int) $term, 'tawhed_sheikh' );
		if ( ! $t || is_wp_error( $t ) ) {
			continue;
		}
		$out[] = array(
			'id'   => (int) $term,
			'name' => function_exists( 'tawhed_sheikh_fullname' ) ? tawhed_sheikh_fullname( $t ) : $t->name,
			'url'  => $s['url'],
			'ok'   => empty( $s['ok'] ) ? '' : wp_date( 'j/n/Y - H:i', (int) $s['ok'] ),
			'err'  => (string) ( $s['err'] ?? '' ),
			'info' => is_array( $s['info'] ?? null ) ? array_merge( $s['info'], array( 'last' => empty( $s['info']['last'] ) ? '' : wp_date( 'j/n/Y - H:i', (int) $s['info']['last'] ) ) ) : null,
		);
	}
	return $out;
}
function tawhed_manage_data_sites() {
	$secs = array();
	foreach ( tawhed_sections() as $k => $s ) {
		$secs[ $k ] = array( $s['plural'], $s['ti'] ?? 'ti-file' );
	}
	return array( 'sites' => tawhed_sync_sites_view(), 'sheikhs' => tawhed_admin_sheikhs(), 'sections' => $secs );
}

// The editor's box «تُضاف إلى موقع الشيخ»: to the editor only (context edit), and nowhere when no sheikh has a site.
add_action(
	'rest_api_init',
	function () {
		if ( tawhed_sync_is_one() || ! tawhed_sync_sites() ) {
			return;
		}
		register_rest_field(
			array_keys( tawhed_sync_types() ),
			'tawhed_share',
			array(
				'schema'          => array( 'type' => 'boolean', 'context' => array( 'edit' ) ),
				'get_callback'    => fn( $p ) => ! get_post_meta( (int) $p['id'], '_tawhed_no_sync', true ),
				'update_callback' => function ( $v, $post ) {
					$off = (bool) get_post_meta( $post->ID, '_tawhed_no_sync', true );
					if ( ! $v && ! $off ) {
						update_post_meta( $post->ID, '_tawhed_no_sync', 1 );
						update_option( 'tawhed_export_rev', uniqid( '', true ), false );
					} elseif ( $v && $off ) {
						delete_post_meta( $post->ID, '_tawhed_no_sync' );
						tawhed_sync_touch( $post->ID );
					}
				},
			)
		);
	}
);

/* ------------------------------------------------------------------ the sheikh's site: following the source */

/** Its settings: on, status (publish|draft), off (sections not taken), by (whose name the items carry). */
function tawhed_sync_opts() {
	$o = (array) get_option( 'tawhed_sync', array() );
	return array(
		'on'     => ! empty( $o['on'] ),
		'status' => 'draft' === ( $o['status'] ?? '' ) ? 'draft' : 'publish',
		'off'    => array_values( array_filter( (array) ( $o['off'] ?? array() ), 'is_string' ) ),
		'by'     => (int) ( $o['by'] ?? 0 ),
	);
}
function tawhed_sync_state( $set = null ) {
	$s = (array) get_option( 'tawhed_sync_state', array() );
	if ( null !== $set ) {
		$s = array_merge( $s, $set );
		update_option( 'tawhed_sync_state', $s, false );
	}
	return $s;
}
function tawhed_sync_waiting() {
	return array_filter( (array) get_option( 'tawhed_sync_wait', array() ), 'is_array' );
}
/** Items not wanted here, or deleted for good: «host|id» => 1. */
function tawhed_sync_skipped() {
	return (array) get_option( 'tawhed_sync_skip', array() );
}
function tawhed_sync_skip( $srcs ) {
	$s = tawhed_sync_skipped();
	foreach ( (array) $srcs as $x ) {
		$s[ (string) $x ] = 1;
	}
	update_option( 'tawhed_sync_skip', array_slice( $s, -8000, null, true ), false );
}
function tawhed_sync_log( $what, $title, $id = 0 ) {
	$l = (array) get_option( 'tawhed_sync_log', array() );
	array_unshift( $l, array( time(), $what, mb_substr( (string) $title, 0, 160 ), (int) $id ) );
	update_option( 'tawhed_sync_log', array_slice( $l, 0, 60 ), false );
}

// Deleted for good (from the trash): it stays out.
add_action(
	'before_delete_post',
	function ( $id ) {
		$src = get_post_meta( $id, '_tawhed_src' );
		if ( $src ) {
			tawhed_sync_skip( $src );
		}
	}
);

/** Twice a day, at an hour of its own; nothing when it is off. */
function tawhed_sync_plan() {
	$next = wp_next_scheduled( 'tawhed_sync_pull' );
	$on   = tawhed_sync_is_one() && tawhed_sync_opts()['on'];
	if ( $on && ! $next ) {
		wp_schedule_event( time() + wp_rand( HOUR_IN_SECONDS, 12 * HOUR_IN_SECONDS ), 'twicedaily', 'tawhed_sync_pull' );
	} elseif ( ! $on && $next ) {
		wp_clear_scheduled_hook( 'tawhed_sync_pull' );
	}
}
add_action( 'admin_init', 'tawhed_sync_plan' );
add_action(
	'switch_theme',
	function () {
		foreach ( array( 'tawhed_sync_pull', 'tawhed_sync_now', 'tawhed_sync_signal' ) as $h ) {
			wp_clear_scheduled_hook( $h );
		}
	}
);

/** What the source calls this site's sheikh: its own number once known (a name may be rewritten), and the name. */
function tawhed_sync_who() {
	$t = get_term( tawhed_site_sheikh_id(), 'tawhed_sheikh' );
	if ( ! $t || is_wp_error( $t ) ) {
		return new WP_Error( 'tawhed_sync', 'لم يُحدَّد شيخ هذا الموقع بعد («هوية الموقع» ← شيخ الموقع)', array( 'status' => 400 ) );
	}
	$st = tawhed_sync_state();
	return array( 'sheikh' => $t->name, 'sid' => ( $st['src'] ?? '' ) === tawhed_mirror_source() && ( $st['name'] ?? '' ) === $t->name ? (int) ( $st['sid'] ?? 0 ) : 0 );
}

/** An item kept for a decision: enough to show it (the item itself is read again when it is added). */
function tawhed_sync_card( $x, $why, $id ) {
	$m = is_array( $x['meta'] ?? null ) ? $x['meta'] : array();
	return array(
		'key'    => (string) $x['key'],
		'title'  => mb_substr( sanitize_text_field( html_entity_decode( is_scalar( $x['title'] ?? '' ) ? (string) ( $x['title'] ?? '' ) : '', ENT_QUOTES, 'UTF-8' ) ), 0, 200 ),
		'date'   => preg_match( '/^\d{4}-\d\d-\d\d/', is_scalar( $x['date'] ?? '' ) ? (string) ( $x['date'] ?? '' ) : '', $d ) ? $d[0] : '',
		'dur'    => is_scalar( $m['tawhed_duration'] ?? 0 ) ? (int) ( $m['tawhed_duration'] ?? 0 ) : 0,
		'media'  => esc_url_raw( is_scalar( $m['tawhed_media_url'] ?? '' ) ? (string) ( $m['tawhed_media_url'] ?? '' ) : '', array( 'http', 'https' ) ),
		'series' => mb_substr( sanitize_text_field( implode( '، ', array_filter( is_array( $x['series'] ?? null ) ? $x['series'] : array(), 'is_string' ) ) ), 0, 200 ),
		'link'   => esc_url_raw( is_scalar( $x['link'] ?? '' ) ? (string) ( $x['link'] ?? '' ) : '', array( 'http', 'https' ) ),
		'why'    => $why,
		'id'     => (int) $id,
	);
}

/**
 * One look at the source: what is new there after the last look, a few items at a time (the rest a moment later).
 *
 * @return true|string|WP_Error 'more': some are left
 */
function tawhed_sync_pull_run() {
	if ( ! tawhed_sync_is_one() ) {
		return true;
	}
	$o = tawhed_sync_opts();
	if ( ! $o['on'] ) {
		return true;
	}
	// One run at a time (add_option is one query: only one of two gets it).
	if ( ! add_option( 'tawhed_sync_lock', time(), '', false ) ) {
		if ( (int) get_option( 'tawhed_sync_lock' ) > time() - 10 * MINUTE_IN_SECONDS ) {
			return new WP_Error( 'tawhed_sync_busy', 'الفحص جارٍ الآن', array( 'status' => 409 ) );
		}
		update_option( 'tawhed_sync_lock', time(), false ); // one that stopped half way
	}
	if ( function_exists( 'set_time_limit' ) ) {
		@set_time_limit( 300 ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
	}
	try {
		$r = tawhed_sync_pull_do( $o );
	} finally {
		delete_option( 'tawhed_sync_lock' );
	}
	if ( is_wp_error( $r ) ) {
		// Tried again in a quarter of an hour, twice; then at its next time of the day.
		$n = (int) ( tawhed_sync_state()['fails'] ?? 0 );
		if ( $n < 2 && ! wp_next_scheduled( 'tawhed_sync_now' ) ) {
			wp_schedule_single_event( time() + 15 * MINUTE_IN_SECONDS, 'tawhed_sync_now' );
		}
		tawhed_sync_state( array( 'err' => $r->get_error_message(), 'fails' => $n < 2 ? $n + 1 : 0 ) );
		return $r;
	}
	tawhed_sync_state( array( 'last' => time(), 'err' => '', 'fails' => 0 ) );
	if ( 'more' === $r && ! wp_next_scheduled( 'tawhed_sync_now' ) ) {
		wp_schedule_single_event( time() + 20, 'tawhed_sync_now' );
	}
	return $r;
}
add_action( 'tawhed_sync_pull', 'tawhed_sync_pull_run' );
add_action( 'tawhed_sync_now', 'tawhed_sync_pull_run' );

function tawhed_sync_pull_do( $o ) {
	// One that stopped half way (the server stopped it): cleared, to be made again whole.
	foreach ( get_posts( array( 'post_type' => array_keys( tawhed_sync_types() ), 'post_status' => 'draft', 'numberposts' => 20, 'fields' => 'ids', 'meta_query' => array( array( 'key' => '_tawhed_making', 'value' => time() - 10 * MINUTE_IN_SECONDS, 'compare' => '<', 'type' => 'NUMERIC' ) ) ) ) as $half ) { // phpcs:ignore WordPress.DB.SlowDBQuery
		wp_delete_post( $half, true );
	}
	$site = tawhed_mirror_source();
	$host = tawhed_sync_host( $site );
	$who  = tawhed_sync_who();
	if ( is_wp_error( $who ) ) {
		return $who;
	}
	$st = tawhed_sync_state();
	$j  = tawhed_sync_read( $site, '/tawhed/v1/sync-feed', $who + array( 'since' => (int) ( $st['since'] ?? time() ), 'after' => (int) ( $st['after'] ?? 0 ) ) );
	if ( is_wp_error( $j ) ) {
		return $j;
	}
	$items = array_values( array_filter( (array) ( $j['items'] ?? array() ), 'is_array' ) );
	if ( ! $items ) {
		return true;
	}
	// Too many at once: all of them wait, up to the last one there is now.
	if ( (int) ( $j['total'] ?? 0 ) > TAWHED_SYNC_MANY ) {
		$st = tawhed_sync_state( array( 'hold' => max( (int) ( $st['hold'] ?? 0 ), (int) ( $j['newest'] ?? 0 ) ) ) );
	}
	$ix       = tawhed_sync_index();
	$skip     = tawhed_sync_skipped();
	$sections = tawhed_sections();
	$made     = 0;
	foreach ( $items as $x ) {
		if ( $made >= TAWHED_SYNC_BATCH ) {
			return 'more';
		}
		$rid = (int) ( $x['id'] ?? 0 );
		$at  = (int) ( $x['at'] ?? 0 );
		$src = $host . '|' . $rid;
		$cur = array( 'since' => $at, 'after' => $rid ); // the next look starts after this one
		$key = is_string( $x['key'] ?? null ) ? $x['key'] : '';
		if ( ! $rid || ! $at || ! isset( $sections[ $key ] ) || in_array( $key, $o['off'], true ) || isset( $skip[ $src ] ) || isset( tawhed_sync_waiting()[ $src ] ) ) {
			if ( $rid && $at ) {
				tawhed_sync_state( $cur );
			}
			continue;
		}
		list( $is, $id ) = tawhed_sync_judge( $x, $ix, $host );
		$name            = html_entity_decode( is_scalar( $x['title'] ?? '' ) ? (string) ( $x['title'] ?? '' ) : '', ENT_QUOTES, 'UTF-8' );
		if ( 'here' === $is ) {
			if ( ! isset( $ix['src'][ $src ] ) ) {
				tawhed_sync_tie( $id, $src );
				tawhed_sync_log( 'here', $name, $id );
			}
		} elseif ( 'gone' === $is ) {
			tawhed_sync_skip( $src );
		} elseif ( 'ask' === $is || $at <= (int) ( $st['hold'] ?? 0 ) ) {
			$w         = tawhed_sync_waiting();
			$w[ $src ] = tawhed_sync_card( $x, 'ask' === $is ? 'title' : 'many', $id );
			update_option( 'tawhed_sync_wait', $w, false );
			tawhed_sync_log( 'ask', $name, $id );
		} else {
			$made++;
			$last = tawhed_mirror_last_term();
			$r    = tawhed_mirror_create( $x, true, strtolower( (string) wp_parse_url( $site, PHP_URL_HOST ) ), array( 'status' => $o['status'], 'by' => $o['by'], 'src' => $src ) );
			if ( is_wp_error( $r ) ) {
				$w         = tawhed_sync_waiting();
				$w[ $src ] = tawhed_sync_card( $x, 'fail', 0 );
				update_option( 'tawhed_sync_wait', $w, false );
				tawhed_sync_log( 'fail', $name . ' — ' . $r->get_error_message() );
			} else {
				$went = array_map( fn( $s ) => ( $s[2] ? 'سلسلة جديدة: ' : 'إلى سلسلة: ' ) . $s[1], tawhed_mirror_went( $r, $last ) );
				tawhed_sync_log( 'add', $name . ( $went ? ' — ' . implode( '، ', $went ) : '' ), $r );
				$ix = tawhed_sync_index(); // the next of the same link is not made twice
			}
		}
		tawhed_sync_state( $cur );
	}
	return empty( $j['more'] ) ? true : 'more';
}

/** The items chosen from another site, whole, by their numbers there (at most 20). */
function tawhed_sync_whole( $site, $who, $ids ) {
	$j = tawhed_sync_read( $site, '/tawhed/v1/export', $who + array( 'ids' => implode( ',', array_map( 'intval', $ids ) ) ), 30 );
	if ( is_wp_error( $j ) ) {
		return $j;
	}
	$out = array();
	foreach ( array_filter( (array) ( $j['items'] ?? array() ), 'is_array' ) as $x ) {
		if ( in_array( (int) ( $x['id'] ?? 0 ), $ids, true ) ) {
			$out[ (int) $x['id'] ] = $x;
		}
	}
	return $out;
}

/** The card of the sheikh's site: its settings, how it stands, what waits and what happened. */
function tawhed_sync_view() {
	$o    = tawhed_sync_opts();
	$st   = tawhed_sync_state();
	$fmt  = fn( $t ) => $t ? wp_date( 'j/n/Y - H:i', (int) $t ) : '';
	$wait = array();
	foreach ( tawhed_sync_waiting() as $src => $w ) {
		$p = 'title' === $w['why'] && $w['id'] ? get_post( $w['id'] ) : null;
		$wait[] = array_merge(
			$w,
			array(
				'src'  => (string) $src,
				'mine' => $p ? array(
					'title'  => html_entity_decode( $p->post_title, ENT_QUOTES, 'UTF-8' ),
					'date'   => substr( $p->post_date, 0, 10 ),
					'dur'    => (int) get_post_meta( $p->ID, 'tawhed_duration', true ),
					'media'  => (string) get_post_meta( $p->ID, 'tawhed_media_url', true ),
					'series' => implode( '، ', tawhed_mirror_term_names( $p, 'tawhed_series' ) ),
					'edit'   => (string) get_edit_post_link( $p->ID, 'raw' ),
				) : null,
			)
		);
	}
	$log = array();
	foreach ( array_filter( (array) get_option( 'tawhed_sync_log', array() ), 'is_array' ) as $l ) {
		$log[] = array( 'at' => $fmt( $l[0] ), 'what' => $l[1], 'title' => $l[2], 'edit' => $l[3] ? (string) get_edit_post_link( $l[3], 'raw' ) : '' );
	}
	return array(
		'on'     => $o['on'],
		'status' => $o['status'],
		'off'    => $o['off'],
		'last'   => $fmt( $st['last'] ?? 0 ),
		'err'    => (string) ( $st['err'] ?? '' ),
		'wait'   => $wait,
		'log'    => $log,
		'many'   => TAWHED_SYNC_MANY,
	);
}

/* ------------------------------------------------------------------ REST */

add_action(
	'rest_api_init',
	function () {
		$admin = fn() => current_user_can( 'manage_options' );

		// The feed: public, like the items themselves. No «since»: only the clock and the sheikh's number (to start from).
		register_rest_route(
			'tawhed/v1',
			'/sync-feed',
			array(
				'methods'             => 'GET',
				'permission_callback' => '__return_true',
				'callback'            => function ( WP_REST_Request $req ) {
					if ( ! tawhed_rate_ok( 'feed', 600 ) ) { // several sheikhs' sites may share one server's address
						return new WP_Error( 'tawhed_mirror_busy', 'طلبات كثيرة، حاول بعد قليل', array( 'status' => 429 ) );
					}
					$term = tawhed_mirror_term( (string) $req['sheikh'], (int) $req['sid'] );
					if ( is_wp_error( $term ) ) {
						return $term;
					}
					$out = array( 'sid' => (int) $term->term_id, 'now' => time(), 'items' => array(), 'more' => false, 'total' => 0 );
					if ( ! isset( $req['since'] ) ) {
						return rest_ensure_response( $out );
					}
					global $wpdb;
					$types = implode( ',', array_map( fn( $t ) => "'" . esc_sql( $t ) . "'", array_keys( tawhed_sync_types() ) ) );
					$since = max( 0, (int) $req['since'] );
					// Up to 5 seconds ago: what is being saved this very moment is left for the next look, whole.
					$from = $wpdb->prepare(
						"FROM {$wpdb->postmeta} m JOIN {$wpdb->posts} p ON p.ID = m.post_id
						JOIN {$wpdb->term_relationships} r ON r.object_id = p.ID AND r.term_taxonomy_id = %d
						LEFT JOIN {$wpdb->postmeta} n ON n.post_id = p.ID AND n.meta_key = '_tawhed_no_sync'
						WHERE m.meta_key = '_tawhed_pub_at' AND n.meta_id IS NULL AND p.post_status = 'publish' AND p.post_password = '' AND p.post_type IN ($types)
						AND m.meta_value + 0 <= %d AND ( m.meta_value + 0 > %d OR ( m.meta_value + 0 = %d AND p.ID > %d ) )", // phpcs:ignore WordPress.DB.PreparedSQL
						$term->term_taxonomy_id,
						time() - 5,
						$since,
						$since,
						max( 0, (int) $req['after'] )
					);
					// phpcs:disable WordPress.DB
					$n = $wpdb->get_row( "SELECT COUNT(*) AS n, MAX( m.meta_value + 0 ) AS last $from" );
					if ( ! $n || ! (int) $n->n ) {
						return rest_ensure_response( $out );
					}
					$rows = $wpdb->get_results( "SELECT p.ID AS id, m.meta_value + 0 AS at $from ORDER BY at, p.ID LIMIT " . TAWHED_SYNC_PAGE );
					// phpcs:enable
					$at    = array();
					foreach ( (array) $rows as $r ) {
						$at[ (int) $r->id ] = (int) $r->at;
					}
					list( , $items ) = tawhed_mirror_export( $term, 1, array( 'ids' => array_keys( $at ) ) );
					$by              = array_column( $items, null, 'id' );
					foreach ( $at as $id => $t ) { // in the order they were published
						if ( isset( $by[ $id ] ) ) {
							$out['items'][] = $by[ $id ] + array( 'at' => $t );
						}
					}
					$out['total']  = (int) $n->n;
					$out['newest'] = (int) $n->last;
					$out['more']   = (int) $n->n > count( $at );
					return rest_ensure_response( $out );
				},
			)
		);

		if ( ! tawhed_sync_is_one() ) {
			// «مواقع المشايخ»: add a site, ask one how it is, take one out.
			register_rest_route(
				'tawhed/v1',
				'/sync-sites',
				array(
					'methods'             => 'POST',
					'permission_callback' => $admin,
					'callback'            => function ( WP_REST_Request $req ) {
						$term  = (int) $req['sheikh'];
						$do    = (string) $req['do'];
						$sites = tawhed_sync_sites();
						if ( ! term_exists( $term, 'tawhed_sheikh' ) ) {
							return new WP_Error( 'tawhed_sync', 'اختر الشيخ', array( 'status' => 400 ) );
						}
						if ( 'rm' === $do ) {
							unset( $sites[ $term ] );
							update_option( 'tawhed_sync_sites', $sites, false );
							return rest_ensure_response( array( 'sites' => tawhed_sync_sites_view() ) );
						}
						if ( 'add' === $do ) {
							$url = trim( (string) $req['url'] );
							$url = esc_url_raw( preg_match( '#^https?://#i', $url ) ? $url : 'https://' . $url, array( 'http', 'https' ) );
							if ( ! wp_parse_url( $url, PHP_URL_HOST ) ) {
								return new WP_Error( 'tawhed_sync', 'عنوان الموقع غير صالح', array( 'status' => 400 ) );
							}
							$url = trailingslashit( strtok( $url, '?#' ) );
							if ( tawhed_sync_host( $url ) === tawhed_sync_host( home_url( '/' ) ) ) {
								return new WP_Error( 'tawhed_sync', 'هذا عنوان هذا الموقع نفسه', array( 'status' => 400 ) );
							}
							foreach ( $sites as $t => $s ) {
								if ( (int) $t !== $term && tawhed_sync_host( $s['url'] ) === tawhed_sync_host( $url ) ) {
									return new WP_Error( 'tawhed_sync', 'هذا الموقع مرتبط بشيخ آخر', array( 'status' => 409 ) );
								}
							}
						} else {
							$url = $sites[ $term ]['url'] ?? '';
						}
						if ( ! $url ) {
							return new WP_Error( 'tawhed_sync', 'لا يوجد موقع لهذا الشيخ', array( 'status' => 404 ) );
						}
						$info = tawhed_sync_check( $term, $url );
						if ( 'add' === $do ) {
							if ( is_wp_error( $info ) ) {
								return $info;
							}
							if ( ! $info['match'] ) {
								return new WP_Error( 'tawhed_sync', 'هذا الموقع لشيخ آخر: «' . $info['sheikh'] . '». إن كان هو نفسه فاكتب الاسم في الموقعين كتابة واحدة.', array( 'status' => 409 ) );
							}
							$sites          = tawhed_sync_sites();
							$sites[ $term ] = array( 'url' => $url );
							update_option( 'tawhed_sync_sites', $sites, false );
						}
						tawhed_sync_site_note( $term, is_wp_error( $info ) ? array( 'err' => $info->get_error_message() ) : array( 'ok' => time(), 'err' => '', 'info' => $info ) );
						return rest_ensure_response( array( 'sites' => tawhed_sync_sites_view() ) );
					},
				)
			);
			return;
		}

		// The signal: it takes nothing from the call, so whoever calls it can only have this site ask its source, once in 2 minutes.
		register_rest_route(
			'tawhed/v1',
			'/sync-ping',
			array(
				'methods'             => 'POST',
				'permission_callback' => '__return_true',
				'callback'            => function () {
					if ( ! tawhed_sync_opts()['on'] ) {
						return new WP_REST_Response( array( 'on' => false ), 200 );
					}
					if ( ! wp_next_scheduled( 'tawhed_sync_now' ) ) {
						$when = max( time(), (int) get_transient( 'tawhed_sync_gap' ) ); // within the 2 minutes: at their end, not dropped
						set_transient( 'tawhed_sync_gap', $when + 2 * MINUTE_IN_SECONDS, 5 * MINUTE_IN_SECONDS );
						wp_schedule_single_event( $when, 'tawhed_sync_now' );
						if ( $when <= time() ) {
							spawn_cron(); // now, not at the next visit
						}
					}
					return new WP_REST_Response( array( 'queued' => true ), 202 );
				},
			)
		);
		register_rest_route(
			'tawhed/v1',
			'/sync-info',
			array(
				'methods'             => 'GET',
				'permission_callback' => '__return_true',
				'callback'            => function () {
					$t  = get_term( tawhed_site_sheikh_id(), 'tawhed_sheikh' );
					$st = tawhed_sync_state();
					return rest_ensure_response(
						array(
							'sheikh'  => $t && ! is_wp_error( $t ) ? $t->name : '',
							'on'      => tawhed_sync_opts()['on'],
							'source'  => tawhed_sync_host( tawhed_mirror_source() ),
							'waiting' => count( tawhed_sync_waiting() ),
							'last'    => (int) ( $st['last'] ?? 0 ),
						)
					);
				},
			)
		);

		// Its card: the settings.
		register_rest_route(
			'tawhed/v1',
			'/sync',
			array(
				'methods'             => 'POST',
				'permission_callback' => $admin,
				'callback'            => function ( WP_REST_Request $req ) {
					$o   = tawhed_sync_opts();
					$was = $o['on'];
					if ( isset( $req['on'] ) ) {
						$o['on'] = rest_sanitize_boolean( $req['on'] );
					}
					if ( isset( $req['status'] ) ) {
						$o['status'] = 'draft' === $req['status'] ? 'draft' : 'publish';
					}
					if ( isset( $req['off'] ) ) {
						$o['off'] = array_values( array_intersect( array_keys( tawhed_sections() ), (array) $req['off'] ) );
					}
					if ( $o['on'] && ! $was ) {
						$o['by'] = get_current_user_id();
						$who     = tawhed_sync_who();
						if ( is_wp_error( $who ) ) {
							return $who;
						}
						// The source answers and knows the sheikh, or it is not turned on. From now on only: what is old there is
						// chosen with «مقارنة». Turned on again: from where it stopped.
						$j = tawhed_sync_read( tawhed_mirror_source(), '/tawhed/v1/sync-feed', $who );
						if ( is_wp_error( $j ) ) {
							return $j;
						}
						$st   = tawhed_sync_state();
						$same = ( $st['src'] ?? '' ) === tawhed_mirror_source() && (int) ( $st['sid'] ?? 0 ) === (int) ( $j['sid'] ?? 0 ) && ! empty( $st['since'] );
						tawhed_sync_state(
							array( 'src' => tawhed_mirror_source(), 'name' => $who['sheikh'], 'sid' => (int) ( $j['sid'] ?? 0 ), 'err' => '' )
							+ ( $same ? array() : array( 'since' => max( 1, (int) ( $j['now'] ?? time() ) - 5 ), 'after' => PHP_INT_MAX, 'hold' => 0 ) )
						);
					}
					update_option( 'tawhed_sync', $o, false );
					tawhed_sync_plan();
					return rest_ensure_response( tawhed_sync_view() );
				},
			)
		);
		// «افحص الآن».
		register_rest_route(
			'tawhed/v1',
			'/sync/run',
			array(
				'methods'             => 'POST',
				'permission_callback' => $admin,
				'callback'            => function () {
					$r = tawhed_sync_pull_run();
					return is_wp_error( $r ) ? $r : rest_ensure_response( tawhed_sync_view() + array( 'more' => 'more' === $r ) );
				},
			)
		);
		// What waits: add it · it is the one here · it is the one here, take the new link · not wanted.
		register_rest_route(
			'tawhed/v1',
			'/sync/decide',
			array(
				'methods'             => 'POST',
				'permission_callback' => $admin,
				'callback'            => function ( WP_REST_Request $req ) {
					$do   = (string) $req['do'];
					$wait = tawhed_sync_waiting();
					$srcs = array_values( array_filter( array_slice( array_map( 'strval', (array) $req['src'] ), 0, 'no' === $do ? 500 : 5 ), fn( $s ) => isset( $wait[ $s ] ) ) );
					$errs = array();
					$gone = array(); // the ones settled
					if ( ! in_array( $do, array( 'add', 'same', 'link', 'no' ), true ) ) {
						return new WP_Error( 'tawhed_sync', 'طلب غير معروف', array( 'status' => 400 ) );
					}
					if ( 'no' === $do ) {
						tawhed_sync_skip( $srcs );
						$gone = $srcs;
					} elseif ( 'same' === $do ) {
						foreach ( $srcs as $s ) {
							if ( $wait[ $s ]['id'] && get_post( $wait[ $s ]['id'] ) ) {
								tawhed_sync_tie( $wait[ $s ]['id'], $s );
								$gone[] = $s;
							}
						}
					} elseif ( $srcs ) {
						$who = tawhed_sync_who();
						if ( is_wp_error( $who ) ) {
							return $who;
						}
						$site = tawhed_mirror_source();
						$host = tawhed_sync_host( $site );
						$ids  = array();
						foreach ( $srcs as $s ) {
							if ( 0 === strpos( $s, $host . '|' ) ) {
								$ids[ $s ] = (int) substr( $s, strlen( $host ) + 1 );
							}
						}
						$whole = tawhed_sync_whole( $site, $who, array_values( $ids ) );
						if ( is_wp_error( $whole ) ) {
							return $whole;
						}
						foreach ( $srcs as $s ) {
							$x = $whole[ $ids[ $s ] ?? 0 ] ?? null;
							if ( ! $x ) {
								$errs[] = '«' . $wait[ $s ]['title'] . '» لم تعد منشورة في الموقع الأصل، فأُزيلت من القائمة';
								$gone[] = $s;
								continue;
							}
							if ( 'link' === $do ) {
								$p = $wait[ $s ]['id'];
								if ( ! $p || ! get_post( $p ) ) {
									continue;
								}
								foreach ( array( 'tawhed_media_url', 'tawhed_media_kind', 'tawhed_youtube_id', 'tawhed_duration' ) as $k ) {
									$v = $x['meta'][ $k ] ?? '';
									if ( is_scalar( $v ) ) {
										update_post_meta( $p, $k, wp_slash( $v ) );
									}
								}
								tawhed_sync_tie( $p, $s );
								$gone[] = $s;
								tawhed_sync_log( 'link', $wait[ $s ]['title'], $p );
								continue;
							}
							// The same link may have come here meanwhile; the same title was seen by a person, so it does not stop it.
							list( $is, $id ) = tawhed_sync_judge( $x, tawhed_sync_index(), $host );
							if ( 'here' === $is ) {
								tawhed_sync_tie( $id, $s );
								$gone[] = $s;
								continue;
							}
							$o = tawhed_sync_opts();
							$r = tawhed_mirror_create( $x, true, strtolower( (string) wp_parse_url( $site, PHP_URL_HOST ) ), array( 'status' => $o['status'], 'by' => get_current_user_id(), 'src' => $s ) );
							if ( is_wp_error( $r ) ) {
								$errs[] = '«' . $wait[ $s ]['title'] . '»: ' . $r->get_error_message();
							} else {
								$gone[] = $s;
								tawhed_sync_log( 'add', $wait[ $s ]['title'], $r );
							}
						}
					}
					$wait = array_diff_key( tawhed_sync_waiting(), array_flip( $gone ) ); // read again: a run may have added to it
					update_option( 'tawhed_sync_wait', $wait, false );
					return rest_ensure_response( tawhed_sync_view() + array( 'errors' => $errs, 'done' => count( $gone ) ) );
				},
			)
		);
	}
);
