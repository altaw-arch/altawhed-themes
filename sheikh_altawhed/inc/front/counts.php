<?php
/**
 * How many times a book or a magazine issue was read (its reader opened) and downloaded, counted from zero.
 * POST tawhed/v1/count { id, kind: read | download }. One count per visitor, item and kind every 12 hours
 * (the browser asks once a day; the server keeps a short-lived mark per address, stored as a hash, never the address).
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

function tawhed_count_of( $post_id, $kind ) {
	return (int) get_post_meta( $post_id, 'read' === $kind ? '_tawhed_reads' : '_tawhed_downloads', true );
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
				),
				'callback'            => function ( WP_REST_Request $req ) {
					$id = (int) $req['id'];
					if ( ! in_array( get_post_type( $id ), array( 'tawhed_book', 'tawhed_magazine' ), true ) || 'publish' !== get_post_status( $id ) ) {
						return new WP_Error( 'tawhed_count', 'مادة غير معروفة', array( 'status' => 404 ) );
					}
					// One count per address, item and kind every 12 hours. Nothing is ever refused to the visitor.
					$mark = 'tawhed_cnt_' . md5( tawhed_visitor_key() . '|' . $id . '|' . $req['kind'] );
					// The marks are rows in the database: at most 3000 new ones an hour for the whole site (a flood from changing
					// addresses stops being counted; the visitor is never refused).
					if ( ! get_transient( $mark ) && tawhed_rate_ok( 'cnt', 100, 3000 ) ) {
						set_transient( $mark, 1, 12 * HOUR_IN_SECONDS );
						$key = 'read' === $req['kind'] ? '_tawhed_reads' : '_tawhed_downloads';
						update_post_meta( $id, $key, (int) get_post_meta( $id, $key, true ) + 1 );
					}
					return rest_ensure_response( array( 'ok' => true ) );
				},
			)
		);
	}
);
