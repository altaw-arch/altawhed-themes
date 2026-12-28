<?php
/**
 * How many times a book or a magazine issue was read (its page opened, or its reader) and downloaded, counted
 * from zero. POST tawhed/v1/count { id, kind: read | download, v } → { ok, id, n: its number now }. One count per device, item and kind every 12 hours, crawlers
 * left out: tawhed_count_once().
 * POST tawhed/v1/count-media { kind: view, id } (an item's page opened, a lesson watched) or { kind: play, src } (an audio
 * file started in the site's player; found by its address) → { ok, id, n }, stored in _tawhed_views / _tawhed_plays.
 * «n» is the number the pages show: every kind together, the original theme's count included.
 * Kept in post meta _tawhed_reads / _tawhed_downloads (not «tawhed_…», so counting never rebuilds the site's data file).
 */

defined( 'ABSPATH' ) || exit;

/** The visitor's address as a hash (the address itself is never kept). */
function tawhed_visitor_key() {
	$ip = (string) ( $_SERVER['REMOTE_ADDR'] ?? '' ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
	// An IPv6 visitor is one /64 (security review): one connection has a whole block of addresses to rotate through.
	$bin = filter_var( $ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6 ) ? @inet_pton( $ip ) : false; // phpcs:ignore WordPress.PHP.NoSilencedErrors
	if ( $bin && 16 === strlen( $bin ) ) {
		$ip = bin2hex( substr( $bin, 0, 8 ) ) . '::/64';
	}
	return md5( wp_hash( $ip ) );
}

/**
 * At most $max uses of $what per visitor (and $site for the whole site when given) within $period seconds, counted from
 * the first use (a fixed window: further uses do not push the end back). → true while allowed.
 */
function tawhed_rate_ok( $what, $max, $site = 0, $period = HOUR_IN_SECONDS ) {
	$take = function ( $key, $limit ) use ( $period ) {
		$now = time();
		$w   = get_transient( $key );
		if ( ! is_array( $w ) || ( $w['until'] ?? 0 ) <= $now ) {
			$w = array( 'n' => 0, 'until' => $now + $period );
		}
		if ( $w['n'] >= $limit ) {
			return null;
		}
		$w['n']++;
		return $w;
	};
	$mine = $take( 'tawhed_rl_' . $what . '_' . tawhed_visitor_key(), $max );
	$all  = $site ? $take( 'tawhed_rl_' . $what . '_all', $site ) : array();
	if ( null === $mine || null === $all ) {
		return false;
	}
	set_transient( 'tawhed_rl_' . $what . '_' . tawhed_visitor_key(), $mine, max( 1, $mine['until'] - time() ) );
	if ( $site ) {
		set_transient( 'tawhed_rl_' . $what . '_all', $all, max( 1, $all['until'] - time() ) );
	}
	return true;
}

/** A crawler or a tool that says so (search engines, link previews, tests), or a visitor that says nothing at all: never counted. */
function tawhed_is_bot() {
	$ua = (string) ( $_SERVER['HTTP_USER_AGENT'] ?? '' ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- only matched
	return '' === trim( $ua ) || (bool) preg_match( '~(?<!cu)bot(?:\b|[/;_-])|crawl|spider|slurp|facebookexternalhit|inspectiontool|google-|googleother|mediapartners|headless|lighthouse|phantom|monitor|uptime|curl/|wget|python|java/|okhttp|go-http|axios|scrapy~i', $ua );
}

/**
 * Counts one view, play, read or download of an item. → true when it was counted.
 *
 * One per device, item and kind every 12 hours (owner, 23 Dec 2026: before, one per network, so a family or a mobile
 * operator's customers behind one address were one visitor). The device is a random number its browser keeps (views.js),
 * which says nothing about the visitor; since it can be made up, one network adds at most 15 to an item in 12 hours.
 * Only short hashes are kept, in one row per network and item, for 12 hours. Nothing is ever refused to the visitor.
 */
function tawhed_count_once( $id, $kind, $device ) {
	global $wpdb;
	$keys = array( 'view' => '_tawhed_views', 'play' => '_tawhed_plays', 'read' => '_tawhed_reads', 'download' => '_tawhed_downloads' );
	$id   = (int) $id;
	if ( ! $id || ! isset( $keys[ $kind ] ) || tawhed_is_bot() ) {
		return false;
	}
	$device = is_string( $device ) && preg_match( '/^[a-f0-9]{32}$/', $device ) ? $device : ''; // without one: the network is the visitor, as before
	$me     = substr( md5( wp_hash( 'd' . $device ) ), 0, 12 );
	$mark   = 'tawhed_cn_' . md5( tawhed_visitor_key() . '|' . $id . '|' . $kind );
	$since  = time() - 12 * HOUR_IN_SECONDS;
	$seen   = array_filter( (array) ( get_transient( $mark ) ?: array() ), fn( $t ) => (int) $t > $since );
	// The rows are in the database: at most 6000 counts an hour for the whole site, 600 for a network.
	if ( isset( $seen[ $me ] ) || count( $seen ) >= 15 || ! tawhed_rate_ok( 'cntn', 600, 6000 ) ) {
		return false;
	}
	$seen[ $me ] = time();
	set_transient( $mark, $seen, 12 * HOUR_IN_SECONDS );
	// Added in the database itself: two visitors at the same moment are two.
	$key = $keys[ $kind ];
	add_post_meta( $id, $key, 0, true );
	$wpdb->query( $wpdb->prepare( "UPDATE {$wpdb->postmeta} SET meta_value = CAST(meta_value AS UNSIGNED) + 1 WHERE post_id = %d AND meta_key = %s", $id, $key ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	wp_cache_delete( $id, 'post_meta' );
	return true;
}

/** A book's readings (with what the original theme had counted for it) or downloads. */
function tawhed_count_of( $post_id, $kind ) {
	return 'read' === $kind ? gm_views( $post_id ) : (int) get_post_meta( $post_id, '_tawhed_downloads', true );
}

add_action(
	'rest_api_init',
	function () {
		register_rest_route(
			'tawhed/v1',
			'/count',
			array(
				'methods'             => 'POST',
				'permission_callback' => '__return_true',
				'args'                => array(
					'id'   => array( 'required' => true, 'type' => 'integer' ),
					'kind' => array( 'required' => true, 'type' => 'string', 'enum' => array( 'read', 'download' ) ),
					'v'    => array( 'type' => 'string', 'default' => '' ), // the device (views.js)
				),
				'callback'            => function ( WP_REST_Request $req ) {
					$id = (int) $req['id'];
					if ( 'book' !== gm_key( $id ) || 'publish' !== get_post_status( $id ) ) {
						return new WP_Error( 'tawhed_count', 'مادة غير معروفة', array( 'status' => 404 ) );
					}
					tawhed_count_once( $id, $req['kind'], $req['v'] );
					return rest_ensure_response( array( 'ok' => true, 'id' => $id, 'n' => tawhed_count_of( $id, $req['kind'] ), 'total' => gm_views( $id ) ) ); // for the page to show at once
				},
			)
		);
		register_rest_route(
			'tawhed/v1',
			'/count-media',
			array(
				'methods'             => 'POST',
				'permission_callback' => '__return_true',
				'args'                => array(
					'kind' => array( 'type' => 'string', 'enum' => array( 'view', 'play' ), 'default' => 'view' ),
					'id'   => array( 'type' => 'integer', 'default' => 0 ),
					'src'  => array( 'type' => 'string', 'default' => '' ),
					'v'    => array( 'type' => 'string', 'default' => '' ), // the device (views.js)
				),
				'callback'            => function ( WP_REST_Request $req ) {
					$id = (int) $req['id'];
					if ( 'play' === $req['kind'] ) {
						$id = gm_item_of_file( (string) $req['src'], $id );
					}
					$key = gm_key( $id );
					if ( ! $id || '' === $key || 'book' === $key || 'publish' !== get_post_status( $id ) ) {
						return rest_ensure_response( array( 'ok' => false ) ); // nothing to count; never an error for the visitor
					}
					tawhed_count_once( $id, $req['kind'], $req['v'] );
					// The item's number now, for the page to show at once (views.js).
					return rest_ensure_response( array( 'ok' => true, 'id' => $id, 'n' => tawhed_num( 'view_on' ) ? gm_views( $id ) : 0 ) );
				},
			)
		);
	}
);

/**
 * The published audio item whose file is $src (as the player plays it): $own when it is really its file, for two items
 * may share one; else the first found. 0 for none.
 */
function gm_item_of_file( $src, $own = 0 ) {
	global $wpdb;
	$src = esc_url_raw( $src );
	if ( '' === $src ) {
		return 0;
	}
	// The player's address has its Arabic letters and spaces encoded (tawhed_safe_url); the saved one may have them as they
	// were written, so plays of files with Arabic names were never counted (22 Dec 2026).
	$raw   = rawurldecode( $src );
	$as    = array_values( array_unique( array( $src, $raw, str_replace( ' ', '%20', $raw ) ) ) );
	$types = array_merge( gm_types( 'audio' ), gm_types( 'recitation' ) );
	$in    = fn( $list ) => implode( ',', array_fill( 0, count( $list ), '%s' ) );
	$keys  = array( 'tawhed_media_url', '_bawaba_audio_url' );
	if ( $own && in_array( get_post_type( $own ), $types, true ) ) {
		foreach ( $keys as $k ) {
			if ( in_array( (string) get_post_meta( $own, $k, true ), $as, true ) ) {
				return $own;
			}
		}
	}
	return (int) $wpdb->get_var( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$wpdb->prepare( // phpcs:ignore WordPress.DB.PreparedSQL -- only placeholders
			"SELECT m.post_id FROM {$wpdb->postmeta} m JOIN {$wpdb->posts} p ON p.ID = m.post_id WHERE p.post_status = 'publish' AND p.post_type IN (" . $in( $types ) . ') AND m.meta_key IN (' . $in( $keys ) . ') AND m.meta_value IN (' . $in( $as ) . ') LIMIT 1', // phpcs:ignore WordPress.DB
			array_merge( $types, $keys, $as )
		)
	);
}
