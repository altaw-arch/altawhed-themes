<?php
/**
 * Durations that fill themselves (sheikh_altawhed). See the spec, section «المدد».
 *
 * Layer 1 (the editor reads a duration when a link is entered: section-editor.js) is untouched. Two layers here:
 *
 * 2. The server, in the background: an hourly WP-Cron event (tawhed_durations_cron) takes up to 20 published items with
 *    no tawhed_duration whose media it can read: an MP3 file (its first 64 KB: the Xing/Info or VBRI header, else the
 *    size and the bitrate), an MP4 / M4A / M4V / MOV file (the movie header, found with small Range requests) or a
 *    YouTube video (its page gives the length). A failed item is marked in _tawhed_dur_try { t: time, n: count } and
 *    tried again after a day, then after a week, then no more. Run by hand (admin): POST tawhed/v1/durations/run.
 * 3. The visitors: when the site's player meets an item with no duration (audio.js, the video page), it says so:
 *    POST tawhed/v1/duration { id, seconds }. The number is never saved (anyone could send any number); the report only
 *    has the server read that item now, in the background (one event per item, the limits as for the media counter:
 *    30 reports per visitor and 600 for the whole site an hour, and the retry waits above).
 *
 * tawhed_durations_left() counts the published items still without a duration («إكمال المدد» shows it).
 */

defined( 'ABSPATH' ) || exit;

const TAWHED_DUR_TYPES = array( 'tawhed_video', 'tawhed_audio', 'tawhed_recitation', 'tawhed_consult' );
const TAWHED_DUR_HOOK  = 'tawhed_durations_cron';
const TAWHED_DUR_ONE   = 'tawhed_duration_one';
const TAWHED_DUR_MP4   = array( 'mp4', 'm4a', 'm4v', 'mov' ); // read from the movie header

/* ---------------------------------------------------------------- MP3 header reading (pure: no WordPress) */

/** Where the audio starts after an ID3v2 tag at the start of $buf (0 when there is none). */
function tawhed_mp3_id3_end( $buf ) {
	if ( strlen( $buf ) < 10 || 'ID3' !== substr( $buf, 0, 3 ) ) {
		return 0;
	}
	$b = array_values( unpack( 'C4', substr( $buf, 6, 4 ) ) );
	$n = ( ( $b[0] & 0x7f ) << 21 ) | ( ( $b[1] & 0x7f ) << 14 ) | ( ( $b[2] & 0x7f ) << 7 ) | ( $b[3] & 0x7f );
	return 10 + $n + ( ( ord( $buf[5] ) & 0x10 ) ? 10 : 0 ); // + the footer when the flag says there is one
}

/** An MPEG audio layer III frame header (4 bytes as an integer) → its fields, or null when it is not one. */
function tawhed_mp3_frame( $h ) {
	if ( ( $h & 0xFFE00000 ) !== 0xFFE00000 ) {
		return null;
	}
	$ver = ( $h >> 19 ) & 3; // 0 MPEG 2.5 · 1 reserved · 2 MPEG 2 · 3 MPEG 1
	$lay = ( $h >> 17 ) & 3; // 1 = layer III
	$bri = ( $h >> 12 ) & 15;
	$sri = ( $h >> 10 ) & 3;
	if ( 1 === $ver || 1 !== $lay || 0 === $bri || 15 === $bri || 3 === $sri ) {
		return null;
	}
	$v1   = 3 === $ver;
	$kbps = $v1
		? array( 0, 32, 40, 48, 56, 64, 80, 96, 112, 128, 160, 192, 224, 256, 320 )[ $bri ]
		: array( 0, 8, 16, 24, 32, 40, 48, 56, 64, 80, 96, 112, 128, 144, 160 )[ $bri ];
	$rate = array( 0 => array( 11025, 12000, 8000 ), 2 => array( 22050, 24000, 16000 ), 3 => array( 44100, 48000, 32000 ) )[ $ver ][ $sri ];
	$mono = 3 === ( ( $h >> 6 ) & 3 );
	return array(
		'ver'  => $ver,
		'kbps' => $kbps,
		'rate' => $rate,
		'spf'  => $v1 ? 1152 : 576, // samples per frame
		'len'  => intdiv( ( $v1 ? 144 : 72 ) * $kbps * 1000, $rate ) + ( ( $h >> 9 ) & 1 ),
		'side' => $v1 ? ( $mono ? 17 : 32 ) : ( $mono ? 9 : 17 ), // side information: the Xing tag follows it
	);
}

/**
 * The duration of an MP3 file from a piece of it.
 * $buf: the file's bytes from offset $at (normally 0: its first 64 KB); $size: the whole file's length (0 if unknown).
 * → array( 'dur' => seconds (float, 0 when not found), 'need' => an offset to read from when the ID3 tag is longer than
 *   $buf (the frames start after it), 'how' => xing | vbri | cbr, 'start' => the first frame's offset, 'kbps', 'rate' ).
 */
function tawhed_mp3_duration( $buf, $size = 0, $at = 0 ) {
	$out = array( 'dur' => 0.0 );
	$len = strlen( $buf );
	$i   = 0 === $at ? tawhed_mp3_id3_end( $buf ) : 0;
	if ( $i + 4 > $len ) {
		return $i ? $out + array( 'need' => $i ) : $out;
	}
	for ( ; ( $i = strpos( $buf, "\xFF", $i ) ) !== false && $i + 4 <= $len; $i++ ) {
		$f = tawhed_mp3_frame( unpack( 'N', substr( $buf, $i, 4 ) )[1] );
		if ( ! $f ) {
			continue;
		}
		// A real frame is followed by another of the same kind (a stray 0xFFE… inside other data is not).
		$next = $i + $f['len'];
		if ( $next + 4 <= $len ) {
			$g = tawhed_mp3_frame( unpack( 'N', substr( $buf, $next, 4 ) )[1] );
			if ( ! $g || $g['ver'] !== $f['ver'] || $g['rate'] !== $f['rate'] ) {
				continue;
			}
		}
		$out += array( 'start' => $at + $i, 'kbps' => $f['kbps'], 'rate' => $f['rate'] );
		$tag = substr( $buf, $i + 4 + $f['side'], 12 );
		if ( 'Xing' === substr( $tag, 0, 4 ) || 'Info' === substr( $tag, 0, 4 ) ) {
			$flags = strlen( $tag ) >= 8 ? unpack( 'N', substr( $tag, 4, 4 ) )[1] : 0;
			$n     = ( $flags & 1 ) && strlen( $tag ) >= 12 ? unpack( 'N', substr( $tag, 8, 4 ) )[1] : 0;
			if ( $n > 0 ) {
				$out['dur'] = $n * $f['spf'] / $f['rate'];
				$out['how'] = 'xing';
				return $out;
			}
			if ( 'Xing' === substr( $tag, 0, 4 ) ) {
				return $out; // variable bitrate without its frame count: the size cannot tell
			}
		}
		$v = substr( $buf, $i + 36, 18 );
		if ( 'VBRI' === substr( $v, 0, 4 ) && strlen( $v ) >= 18 ) {
			$n = unpack( 'N', substr( $v, 14, 4 ) )[1];
			if ( $n > 0 ) {
				$out['dur'] = $n * $f['spf'] / $f['rate'];
				$out['how'] = 'vbri';
				return $out;
			}
		}
		if ( $size > $at + $i ) {
			$out['dur'] = ( $size - $at - $i ) * 8 / ( $f['kbps'] * 1000 );
			$out['how'] = 'cbr';
		}
		return $out;
	}
	return $out;
}

/* ---------------------------------------------------------------- MP4 / M4A / MOV and YouTube */

/**
 * The duration (seconds, float) in an MP4-family file's movie header (moov → mvhd), or 0. The boxes at the top of the
 * file are walked with small Range requests: the moov box is often at the end, after the media data, and its place is
 * known from the sizes of the boxes before it.
 */
function tawhed_dur_of_mp4( $url ) {
	$pos  = 0;
	$size = 0;
	for ( $k = 0; $k < 12; $k++ ) {
		$got = tawhed_dur_fetch( $url, $pos, 16 );
		if ( ! $got || strlen( $got[0] ) < 8 ) {
			return 0;
		}
		$size = $size ?: (int) $got[1];
		$len  = unpack( 'N', substr( $got[0], 0, 4 ) )[1];
		$type = substr( $got[0], 4, 4 );
		$head = 8;
		if ( 1 === $len && strlen( $got[0] ) >= 16 ) {
			$len  = unpack( 'J', substr( $got[0], 8, 8 ) )[1]; // a 64-bit size (large media data)
			$head = 16;
		} elseif ( 0 === $len ) {
			$len = $size ? $size - $pos : 0; // to the end of the file
		}
		if ( ! preg_match( '/^[a-zA-Z0-9 ]{4}$/', $type ) || $len < $head ) {
			return 0; // not an MP4-family file
		}
		if ( 'moov' === $type ) {
			$m = tawhed_dur_fetch( $url, $pos + $head, (int) min( $len - $head, 65536 ) );
			$i = $m ? strpos( $m[0], 'mvhd' ) : false;
			if ( false === $i || strlen( $m[0] ) < $i + 36 ) {
				return 0;
			}
			$h = substr( $m[0], $i + 4 );
			if ( 1 === ord( $h[0] ) ) { // version 1: 64-bit times
				$scale = unpack( 'N', substr( $h, 20, 4 ) )[1];
				$dur   = unpack( 'J', substr( $h, 24, 8 ) )[1];
			} else {
				$scale = unpack( 'N', substr( $h, 12, 4 ) )[1];
				$dur   = unpack( 'N', substr( $h, 16, 4 ) )[1];
			}
			return $scale > 0 && $dur > 0 && $dur < PHP_INT_MAX ? $dur / $scale : 0;
		}
		$pos += $len;
		if ( $size && $pos >= $size ) {
			return 0;
		}
	}
	return 0;
}

/** The length (seconds) of the YouTube video $id from its own page, or 0. */
function tawhed_dur_of_youtube( $id ) {
	if ( ! preg_match( '/^[A-Za-z0-9_-]{6,20}$/', (string) $id ) ) {
		return 0;
	}
	$res = wp_safe_remote_get(
		'https://www.youtube.com/watch?v=' . $id,
		array(
			'timeout'             => 10,
			'redirection'         => 2,
			'headers'             => array( 'Accept-Language' => 'en' ),
			'cookies'             => array( 'CONSENT' => 'YES+1' ),
			'limit_response_size' => 3 * MB_IN_BYTES,
		)
	);
	$body = is_wp_error( $res ) || 200 !== (int) wp_remote_retrieve_response_code( $res ) ? '' : (string) wp_remote_retrieve_body( $res );
	if ( preg_match( '/"lengthSeconds"\s*:\s*"(\d+)"/', $body, $m ) ) {
		return (float) $m[1];
	}
	if ( preg_match( '/itemprop="duration"\s+content="PT(?:(\d+)H)?(?:(\d+)M)?(?:(\d+)S)?"/', $body, $m ) ) {
		return (float) ( (int) ( $m[1] ?? 0 ) * 3600 + (int) ( $m[2] ?? 0 ) * 60 + (int) ( $m[3] ?? 0 ) );
	}
	return 0;
}

/** The duration (seconds, rounded) of an item's media, read by the server itself, or 0. */
function tawhed_dur_of_item( $url, $yt = '', $kind = '' ) {
	if ( 'youtube' === $kind ) {
		$d = tawhed_dur_of_youtube( $yt );
	} else {
		$ext = strtolower( pathinfo( (string) wp_parse_url( (string) $url, PHP_URL_PATH ), PATHINFO_EXTENSION ) );
		if ( in_array( $ext, TAWHED_DUR_MP4, true ) ) {
			$safe = function_exists( 'tawhed_safe_url' ) ? tawhed_safe_url( $url ) : $url;
			$d    = $safe ? tawhed_dur_of_mp4( $safe ) : 0;
		} else {
			return tawhed_dur_of_mp3( $url );
		}
	}
	$d = (int) round( $d );
	return $d >= 1 && $d <= 36000 ? $d : 0;
}

/** The SQL condition for items whose duration the server can read (k: media kind, u: media url, y: YouTube id). */
function tawhed_dur_readable_sql() {
	$like = array( "k.meta_value = 'audio'", "( k.meta_value = 'youtube' AND COALESCE( y.meta_value, '' ) <> '' )" );
	foreach ( array_merge( array( 'mp3' ), TAWHED_DUR_MP4 ) as $ext ) {
		$like[] = "LOWER( u.meta_value ) LIKE '%.{$ext}'";
		$like[] = "LOWER( u.meta_value ) LIKE '%.{$ext}?%'";
	}
	return '( ( k.meta_value IS NULL OR k.meta_value <> \'pdf\' ) AND ( ' . implode( ' OR ', $like ) . ' ) )';
}

/* ---------------------------------------------------------------- layer 2: the server, in the background */

/** $len bytes of $url from $from (a Range request, short timeout) → array( body, size ) or null. */
function tawhed_dur_fetch( $url, $from, $len ) {
	$res = wp_safe_remote_get(
		$url,
		array(
			'timeout'             => 8,
			'redirection'         => 3,
			'headers'             => array( 'Range' => 'bytes=' . $from . '-' . ( $from + $len - 1 ) ),
			'limit_response_size' => $len,
		)
	);
	$code = is_wp_error( $res ) ? 0 : (int) wp_remote_retrieve_response_code( $res );
	if ( 206 !== $code && 200 !== $code ) {
		return null;
	}
	$body = (string) wp_remote_retrieve_body( $res );
	$size = 0;
	if ( 206 === $code && preg_match( '~/(\d+)\s*$~', (string) wp_remote_retrieve_header( $res, 'content-range' ), $m ) ) {
		$size = (int) $m[1];
	} elseif ( 200 === $code ) {
		if ( $from > 0 ) {
			return null; // the host ignores Range: what came is the file's start, not the part asked for
		}
		$size = (int) wp_remote_retrieve_header( $res, 'content-length' );
		$body = substr( $body, 0, $len );
	}
	return array( $body, $size );
}

/** The duration (seconds, rounded) of the MP3 file at $url, or 0. Reads 64 KB, and 16 KB more after a long ID3 tag. */
function tawhed_dur_of_mp3( $url ) {
	$url = function_exists( 'tawhed_safe_url' ) ? tawhed_safe_url( $url ) : $url;
	$got = $url ? tawhed_dur_fetch( $url, 0, 65536 ) : null;
	if ( ! $got ) {
		return 0;
	}
	list( $body, $size ) = $got;
	if ( ! $size ) {
		$head = wp_safe_remote_head( $url, array( 'timeout' => 8, 'redirection' => 3 ) );
		$size = is_wp_error( $head ) ? 0 : (int) wp_remote_retrieve_header( $head, 'content-length' );
	}
	$r = tawhed_mp3_duration( $body, $size );
	if ( ! empty( $r['need'] ) && $r['need'] < $size ) {
		$more = tawhed_dur_fetch( $url, $r['need'], 16384 ); // a picture in the ID3 tag: the frames start further on
		$r    = $more ? tawhed_mp3_duration( $more[0], $size, $r['need'] ) : $r;
	}
	$d = (int) round( $r['dur'] );
	return $d >= 1 && $d <= 36000 ? $d : 0;
}

/**
 * The items the server can read now: published, an MP3 / MP4-family file or a YouTube video, no duration, and not waiting
 * for a retry (a day after the first failure, a week after the second; none after the third).
 * → array( post id => array( url, YouTube id, kind ) ).
 */
function tawhed_dur_todo( $max = 20, $only = 0 ) {
	global $wpdb;
	$types = "'" . implode( "','", TAWHED_DUR_TYPES ) . "'";
	$can   = tawhed_dur_readable_sql();
	$rows  = $wpdb->get_results( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		"SELECT p.ID, u.meta_value AS url, y.meta_value AS yt, k.meta_value AS kind, t.meta_value AS try
		FROM {$wpdb->posts} p
		LEFT JOIN {$wpdb->postmeta} u ON u.post_id = p.ID AND u.meta_key = 'tawhed_media_url'
		LEFT JOIN {$wpdb->postmeta} y ON y.post_id = p.ID AND y.meta_key = 'tawhed_youtube_id'
		LEFT JOIN {$wpdb->postmeta} d ON d.post_id = p.ID AND d.meta_key = 'tawhed_duration'
		LEFT JOIN {$wpdb->postmeta} k ON k.post_id = p.ID AND k.meta_key = 'tawhed_media_kind'
		LEFT JOIN {$wpdb->postmeta} t ON t.post_id = p.ID AND t.meta_key = '_tawhed_dur_try'
		WHERE p.post_type IN ($types) AND p.post_status = 'publish' " . ( $only ? 'AND p.ID = ' . (int) $only : '' ) . "
		AND ( d.meta_value IS NULL OR d.meta_value IN ( '', '0' ) )
		AND ( COALESCE( u.meta_value, '' ) <> '' OR COALESCE( y.meta_value, '' ) <> '' )
		AND $can
		AND ( t.meta_value IS NULL OR t.meta_value NOT LIKE '%s:1:\"n\";i:3;%' )
		ORDER BY ( t.meta_value IS NULL ) DESC, p.ID DESC
		LIMIT 400"
	); // phpcs:ignore WordPress.DB.PreparedSQL -- no input in it
	$now = time();
	$out = array();
	foreach ( (array) $rows as $r ) {
		$try = $r->try ? maybe_unserialize( $r->try ) : null;
		if ( is_array( $try ) ) {
			$n    = (int) ( $try['n'] ?? 0 );
			$wait = 1 === $n ? DAY_IN_SECONDS : ( 2 === $n ? WEEK_IN_SECONDS : PHP_INT_MAX );
			if ( $n >= 3 || $now < (int) ( $try['t'] ?? 0 ) + $wait ) {
				continue;
			}
		}
		$out[ (int) $r->ID ] = array( (string) $r->url, (string) $r->yt, (string) $r->kind );
		if ( count( $out ) >= $max ) {
			break;
		}
	}
	return $out;
}

/**
 * One batch (the cron event, or an admin by hand; $only: that item alone) →
 * array( 'done' => n, 'failed' => n, 'items' => [ id => seconds|0 ] ).
 */
function tawhed_durations_batch( $max = 20, $only = 0 ) {
	if ( get_transient( 'tawhed_dur_lock' ) ) {
		return array( 'done' => 0, 'failed' => 0, 'items' => array(), 'busy' => true );
	}
	set_transient( 'tawhed_dur_lock', 1, 5 * MINUTE_IN_SECONDS );
	$t0    = time();
	$done  = 0;
	$fail  = 0;
	$items = array();
	foreach ( tawhed_dur_todo( $max, $only ) as $id => $m ) {
		if ( time() - $t0 > 60 ) {
			break; // slow hosts: the rest waits for the next hour
		}
		$d = tawhed_dur_of_item( $m[0], $m[1], $m[2] );
		if ( $d && ! ( (int) get_post_meta( $id, 'tawhed_duration', true ) > 0 ) ) {
			update_post_meta( $id, 'tawhed_duration', $d );
			delete_post_meta( $id, '_tawhed_dur_try' );
			delete_post_meta( $id, '_tawhed_dur_reports' ); // left by older versions
			$done++;
		} elseif ( ! $d ) {
			$try = get_post_meta( $id, '_tawhed_dur_try', true );
			update_post_meta( $id, '_tawhed_dur_try', array( 't' => time(), 'n' => ( is_array( $try ) ? (int) ( $try['n'] ?? 0 ) : 0 ) + 1 ) );
			$fail++;
		}
		$items[ $id ] = $d;
	}
	if ( $done && function_exists( 'tawhed_front_invalidate' ) ) {
		tawhed_front_invalidate(); // once for the batch: the site's data is rebuilt with the new durations
	}
	delete_transient( 'tawhed_dur_lock' );
	return array( 'done' => $done, 'failed' => $fail, 'items' => $items );
}

add_action( TAWHED_DUR_HOOK, fn() => tawhed_durations_batch( 20 ) );
add_action( TAWHED_DUR_ONE, fn( $id ) => tawhed_durations_batch( 1, (int) $id ) );
add_action(
	'init',
	function () {
		if ( ! wp_next_scheduled( TAWHED_DUR_HOOK ) ) {
			wp_schedule_event( time() + 10 * MINUTE_IN_SECONDS, 'hourly', TAWHED_DUR_HOOK );
		}
	}
);
add_action( 'switch_theme', fn() => wp_clear_scheduled_hook( TAWHED_DUR_HOOK ) );

/** Published items with media and no duration: array( 'all' => n, 'mp3' => n of them the server can still read ). */
function tawhed_durations_left() {
	global $wpdb;
	$types = "'" . implode( "','", TAWHED_DUR_TYPES ) . "'";
	$can   = tawhed_dur_readable_sql();
	$row   = $wpdb->get_row( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		"SELECT COUNT(*) AS n_all,
			SUM( $can AND ( t.meta_value IS NULL OR t.meta_value NOT LIKE '%s:1:\"n\";i:3;%' ) ) AS n_mp3
		FROM {$wpdb->posts} p
		LEFT JOIN {$wpdb->postmeta} u ON u.post_id = p.ID AND u.meta_key = 'tawhed_media_url'
		LEFT JOIN {$wpdb->postmeta} y ON y.post_id = p.ID AND y.meta_key = 'tawhed_youtube_id'
		LEFT JOIN {$wpdb->postmeta} d ON d.post_id = p.ID AND d.meta_key = 'tawhed_duration'
		LEFT JOIN {$wpdb->postmeta} k ON k.post_id = p.ID AND k.meta_key = 'tawhed_media_kind'
		LEFT JOIN {$wpdb->postmeta} t ON t.post_id = p.ID AND t.meta_key = '_tawhed_dur_try'
		WHERE p.post_type IN ($types) AND p.post_status = 'publish'
		AND ( d.meta_value IS NULL OR d.meta_value IN ( '', '0' ) )
		AND ( COALESCE( u.meta_value, '' ) <> '' OR COALESCE( y.meta_value, '' ) <> '' )
		AND ( k.meta_value IS NULL OR k.meta_value <> 'pdf' )"
	); // phpcs:ignore WordPress.DB.PreparedSQL -- no input in it
	return array( 'all' => (int) ( $row->n_all ?? 0 ), 'mp3' => (int) ( $row->n_mp3 ?? 0 ) );
}

/* ---------------------------------------------------------------- layer 3: the visitors */

/**
 * A visitor's player found that item $id has no duration. The number it sends is never saved (anyone can send any
 * number): it only asks the server to read the item's duration itself, from the file or from YouTube, soon, in the
 * background. → 'queued', or '' (not such an item, already has a duration, nothing the server can read, waiting for a
 * retry, too many reports).
 */
function tawhed_dur_report( $id, $seconds ) {
	$id      = (int) $id;
	$seconds = (float) $seconds;
	if ( $seconds < 1 || $seconds > 36000 || ! in_array( get_post_type( $id ), TAWHED_DUR_TYPES, true ) || 'publish' !== get_post_status( $id ) ) {
		return '';
	}
	if ( (int) get_post_meta( $id, 'tawhed_duration', true ) > 0 ) {
		return ''; // never over a duration already there
	}
	if ( ! tawhed_rate_ok( 'dur', 30, 600 ) || wp_next_scheduled( TAWHED_DUR_ONE, array( $id ) ) || ! tawhed_dur_todo( 1, $id ) ) {
		return '';
	}
	wp_schedule_single_event( time(), TAWHED_DUR_ONE, array( $id ) );
	return 'queued';
}

add_action(
	'rest_api_init',
	function () {
		register_rest_route(
			'tawhed/v1',
			'/duration',
			array(
				'methods'             => 'POST',
				'permission_callback' => '__return_true',
				'args'                => array(
					'id'      => array( 'required' => true, 'type' => 'integer' ),
					'seconds' => array( 'required' => true, 'type' => 'number' ),
				),
				'callback'            => function ( WP_REST_Request $req ) {
					$r = tawhed_dur_report( (int) $req['id'], (float) $req['seconds'] );
					return rest_ensure_response( array( 'ok' => '' !== $r, 'r' => $r ) ); // never an error for the visitor
				},
			)
		);
		// One batch of layer 2 by hand (and for tests): what the hourly event does.
		register_rest_route(
			'tawhed/v1',
			'/durations/run',
			array(
				'methods'             => 'POST',
				'permission_callback' => fn() => current_user_can( 'manage_options' ),
				'args'                => array( 'id' => array( 'type' => 'integer', 'default' => 0 ) ),
				'callback'            => fn( WP_REST_Request $req ) => rest_ensure_response( tawhed_durations_batch( 20, (int) $req['id'] ) + array( 'left' => tawhed_durations_left() ) ),
			)
		);
	}
);


// The address the site's player sends durations to (assets/site/audio.js, also used by the video page).
add_action(
	'wp_enqueue_scripts',
	function () {
		if ( wp_script_is( 'tawhed-audio', 'enqueued' ) ) {
			wp_add_inline_script( 'tawhed-audio', 'window.TAWHED_DUR=' . wp_json_encode( rest_url( 'tawhed/v1/duration' ), JSON_UNESCAPED_SLASHES | JSON_HEX_TAG ) . ';', 'before' );
		}
	},
	20
);
