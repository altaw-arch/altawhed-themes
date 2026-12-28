<?php
/**
 * «جدول البث المباشر» (owner's idea, 11 Dec 2026): the times of the live broadcasts, entered by hand in
 * «تنظيم المحتوى ← جدول البث», shown in a section of the home page (gm_live_section(), assets/site/main.js).
 *
 * One option, tawhed_live: a list of broadcasts. Each is weekly (one or more days, at a time) or on one day (a date
 * and a time), in the site's time zone (Settings ← General). The server works out the next times (two weeks ahead)
 * and gives them to the page; the page counts down and turns a broadcast into «مباشر الآن» while it runs.
 */

defined( 'ABSPATH' ) || exit;

const TAWHED_LIVE_OPTION = 'tawhed_live';
const TAWHED_LIVE_MAX    = 40; // broadcasts kept

/** One broadcast made safe: every field checked, anything unknown dropped. */
function tawhed_live_clean_item( $x ) {
	$x    = is_array( $x ) ? $x : array();
	foreach ( array( 'id', 'title', 'link', 'mode', 'date', 'time', 'label' ) as $k ) {
		$x[ $k ] = isset( $x[ $k ] ) && is_scalar( $x[ $k ] ) ? (string) $x[ $k ] : '';
	}
	$days = array_values( array_unique( array_filter( array_map( 'intval', (array) ( $x['days'] ?? array() ) ), fn( $d ) => $d >= 0 && $d <= 6 ) ) );
	sort( $days );
	$time = preg_match( '/^([01]\d|2[0-3]):[0-5]\d$/', (string) ( $x['time'] ?? '' ) ) ? (string) $x['time'] : '';
	$date = preg_match( '/^\d{4}-\d\d-\d\d$/', (string) ( $x['date'] ?? '' ) ) && wp_checkdate( (int) substr( $x['date'], 5, 2 ), (int) substr( $x['date'], 8, 2 ), (int) substr( $x['date'], 0, 4 ), $x['date'] ) ? (string) $x['date'] : '';
	$id   = preg_replace( '/[^a-z0-9]/', '', strtolower( (string) ( $x['id'] ?? '' ) ) );
	// One time of a weekly broadcast moved to another day or hour, or cancelled (owner's request, 11 Dec 2026):
	// { usual day (Y-m-d) => 'Y-m-d H:i' | 'cancel' }; old ones (a week past) are dropped.
	$moves = array();
	$okd   = fn( $d ) => preg_match( '/^\d{4}-\d\d-\d\d$/', $d ) && wp_checkdate( (int) substr( $d, 5, 2 ), (int) substr( $d, 8, 2 ), (int) substr( $d, 0, 4 ), $d );
	foreach ( is_array( $x['moves'] ?? null ) ? $x['moves'] : array() as $from => $to ) {
		$from = (string) $from;
		$to   = is_scalar( $to ) ? (string) $to : '';
		if ( count( $moves ) >= 12 || ! $okd( $from ) || strtotime( $from ) < time() - 8 * DAY_IN_SECONDS ) {
			continue;
		}
		if ( 'cancel' === $to || ( preg_match( '/^(\d{4}-\d\d-\d\d) ([01]\d|2[0-3]):[0-5]\d$/', $to, $mm ) && $okd( $mm[1] ) ) ) {
			$moves[ $from ] = $to;
		}
	}
	return array(
		'id'     => '' !== $id ? substr( $id, 0, 16 ) : strtolower( wp_generate_password( 10, false ) ),
		'title'  => mb_substr( sanitize_text_field( (string) ( $x['title'] ?? '' ) ), 0, 120 ),
		'sheikh' => absint( $x['sheikh'] ?? 0 ),
		'series' => absint( $x['series'] ?? 0 ),
		'link'   => esc_url_raw( trim( (string) ( $x['link'] ?? '' ) ), array( 'http', 'https' ) ),
		'mode'   => 'once' === ( $x['mode'] ?? '' ) ? 'once' : 'weekly',
		'days'   => $days,
		'date'   => $date,
		'time'   => $time,
		'label'  => mb_substr( sanitize_text_field( (string) ( $x['label'] ?? '' ) ), 0, 60 ),
		'dur'    => max( 5, min( 600, absint( $x['dur'] ?? 60 ) ?: 60 ) ),
		'on'     => ! isset( $x['on'] ) || (bool) $x['on'],
		'moves'  => 'once' === ( $x['mode'] ?? '' ) ? array() : $moves,
	);
}

/** The saved broadcasts (only complete ones: a title, a time, and days or a date). */
function tawhed_live_items() {
	$saved = get_option( TAWHED_LIVE_OPTION, array() );
	$out   = array();
	foreach ( is_array( $saved ) ? $saved : array() as $x ) {
		$x = tawhed_live_clean_item( $x );
		if ( '' !== $x['title'] && '' !== $x['time'] && ( 'once' === $x['mode'] ? '' !== $x['date'] : (bool) $x['days'] ) ) {
			$out[] = $x;
		}
	}
	return $out;
}

/**
 * The next times of the broadcasts that are on, from one that is running now to two weeks ahead, soonest first:
 * [ { id, title, sheikh (full name), series {name, url}|null, link, label, start, end } ] with start / end in ms (UTC).
 */
function tawhed_live_upcoming( $days_ahead = 14, $max = 12 ) {
	$tz   = wp_timezone();
	$now  = new DateTimeImmutable( 'now', $tz );
	$stop = $now->modify( '+' . (int) $days_ahead . ' days' );
	$out  = array();
	foreach ( tawhed_live_items() as $x ) {
		if ( ! $x['on'] ) {
			continue;
		}
		$dates = array();
		if ( 'once' === $x['mode'] ) {
			$dates[] = $x['date'];
		} else {
			for ( $i = -1; $i <= $days_ahead; $i++ ) { // from yesterday: one that began before midnight may still run
				$day = $now->modify( ( $i >= 0 ? '+' : '' ) . $i . ' days' );
				if ( in_array( (int) $day->format( 'w' ), $x['days'], true ) ) {
					$dates[] = $day->format( 'Y-m-d' );
				}
			}
			// Times moved from a usual day already past (moved later): still to come.
			$dates = array_values( array_unique( array_merge( $dates, array_keys( array_filter( (array) $x['moves'], fn( $t ) => 'cancel' !== $t ) ) ) ) );
		}
		$sk  = $x['sheikh'] ? get_term( $x['sheikh'], 'tawhed_sheikh' ) : null;
		$ser = $x['series'] ? get_term( $x['series'], 'tawhed_series' ) : null;
		foreach ( $dates as $date ) {
			// This time of a weekly broadcast moved (another day or hour) or cancelled.
			$moved = (string) ( $x['moves'][ $date ] ?? '' );
			if ( 'cancel' === $moved ) {
				continue;
			}
			$start = DateTimeImmutable::createFromFormat( 'Y-m-d H:i', '' !== $moved ? $moved : $date . ' ' . $x['time'], $tz );
			if ( ! $start ) {
				continue;
			}
			$end = $start->modify( '+' . (int) $x['dur'] . ' minutes' );
			if ( $end <= $now || $start > $stop ) {
				continue;
			}
			$out[] = array(
				'id'     => $x['id'] . '-' . str_replace( '-', '', $date ), // by its usual day, moved or not
				'day'    => $date, // its usual day: the key of a move (manage-live.js)
				'moved'  => '' !== $moved, // moved: shown with its date, as a one-off
				'title'  => $x['title'],
				'sheikh' => $sk && ! is_wp_error( $sk ) && function_exists( 'tawhed_sheikh_fullname' ) ? preg_replace( '/[\x00-\x1F\x7F]+/u', ' ', tawhed_sheikh_fullname( $sk ) ) : '',
				'series' => $ser && ! is_wp_error( $ser ) ? array( 'name' => preg_replace( '/[\x00-\x1F\x7F]+/u', ' ', html_entity_decode( $ser->name, ENT_QUOTES, 'UTF-8' ) ), 'url' => (string) get_term_link( $ser ) ) : null,
				'link'   => $x['link'],
				'yt'     => '' !== tawhed_live_yt_target( $x['link'] ), // its start is checked on YouTube (see tawhed/v1/live-status)
				'mode'   => $x['mode'], // weekly: its day only; once: its date too (the home page's table)
				'label'  => $x['label'],
				'start'  => $start->getTimestamp() * 1000,
				'end'    => $end->getTimestamp() * 1000,
			);
		}
	}
	usort( $out, fn( $a, $b ) => $a['start'] <=> $b['start'] );
	return array_slice( $out, 0, $max );
}

/** «عرض البث في الموقع» (owner's request, 11 Dec 2026): off until it is switched on in «جدول البث». */
function tawhed_live_shown() {
	return (bool) get_option( 'tawhed_live_show', false );
}

/** «البث المباشر» on the home page: the next times; nothing while there is none or it is not shown. */
function gm_live_section( $max = 6 ) {
	$items = tawhed_live_shown() ? tawhed_live_upcoming( 14, (int) $max ) : array();
	if ( ! $items ) {
		return;
	}
	$days = array( 'الأحد', 'الاثنين', 'الثلاثاء', 'الأربعاء', 'الخميس', 'الجمعة', 'السبت' );
	$tz   = wp_timezone();
	// The server's clock goes with it (data-now), so a visitor's wrong clock does not show a wrong «مباشر الآن».
	echo '<section class="gm-home-section sec-live" aria-labelledby="h-live"><div class="gm-wrap"><div class="gm-sec-head"><h2 id="h-live"><span class="gm-h-ico">' . gm_icon( 'video' ) . '</span>البث المباشر</h2></div>' // phpcs:ignore WordPress.Security.EscapeOutput -- the theme's own SVG
		. '<ul class="gm-live-list" data-now="' . esc_attr( (string) ( time() * 1000 ) ) . '" data-status="' . esc_url( rest_url( 'tawhed/v1/live-status' ) ) . '">';
	foreach ( $items as $x ) {
		$at   = ( new DateTimeImmutable( '@' . intdiv( $x['start'], 1000 ) ) )->setTimezone( $tz );
		$when = $days[ (int) $at->format( 'w' ) ] . ( 'once' === $x['mode'] || $x['moved'] ? ' ' . wp_date( 'j F', $at->getTimestamp() ) : '' ) . '، ' . $at->format( 'g:i' ) . ( (int) $at->format( 'G' ) < 12 ? ' ص' : ' م' );
		$by   = $x['series'] ? '<a href="' . esc_url( $x['series']['url'] ) . '">' . esc_html( $x['series']['name'] ) . '</a>' : '';
		echo '<li data-id="' . esc_attr( $x['id'] ) . '" data-start="' . esc_attr( (string) $x['start'] ) . '" data-end="' . esc_attr( (string) $x['end'] ) . '"' . ( $x['yt'] ? ' data-yt="1"' : '' ) . '>'
			. '<small class="gm-live-when" data-t="' . esc_attr( $when ) . '">' . esc_html( $when ) . '</small><b>' . esc_html( $x['title'] ) . '</b>' . ( $by ? '<small>' . $by . '</small>' : '' ) // phpcs:ignore WordPress.Security.EscapeOutput -- escaped above
			. ( $x['link'] ? '<a class="gm-btn gm-small" href="' . esc_url( $x['link'] ) . '" target="_blank" rel="noopener noreferrer">' . esc_html( $x['label'] ?: 'رابط البث' ) . '</a>' : '' ) . '</li>';
	}
	echo '</ul></div></section>';
}

/* ------------------------------------------------------------------ the dashboard screen («جدول البث») */

function tawhed_manage_data_live() {
	return array(
		'items'    => tawhed_live_items(),
		'all'      => array_map( 'tawhed_live_clean_item', (array) get_option( TAWHED_LIVE_OPTION, array() ) ),
		'sheikhs'  => function_exists( 'tawhed_admin_sheikhs' ) ? tawhed_admin_sheikhs() : array(),
		'series'   => function_exists( 'tawhed_admin_series' ) ? array_map( fn( $s ) => array_merge( $s, array( 'name' => html_entity_decode( (string) $s['name'], ENT_QUOTES, 'UTF-8' ) ) ), tawhed_admin_series() ) : array(),
		'upcoming' => tawhed_live_upcoming(),
		'show'     => tawhed_live_shown(),
		'tz'       => wp_timezone_string(),
		'home'     => home_url( '/' ),
		'settings' => admin_url( 'options-general.php' ),
	);
}

add_action(
	'rest_api_init',
	function () {
		register_rest_route(
			'tawhed/v1',
			'/settings/live',
			array(
				'methods'             => 'POST',
				'permission_callback' => fn() => current_user_can( 'edit_theme_options' ),
				'callback'            => function ( WP_REST_Request $req ) {
					$in = (array) $req->get_json_params();
					if ( isset( $in['items'] ) ) {
						$list = array_slice( array_values( (array) $in['items'] ), 0, TAWHED_LIVE_MAX );
						update_option( TAWHED_LIVE_OPTION, array_map( 'tawhed_live_clean_item', $list ), false );
					}
					if ( isset( $in['show'] ) ) {
						update_option( 'tawhed_live_show', (bool) $in['show'], true );
					}
					return rest_ensure_response(
						array(
							'all'      => array_map( 'tawhed_live_clean_item', (array) get_option( TAWHED_LIVE_OPTION, array() ) ),
							'upcoming' => tawhed_live_upcoming(),
							'show'     => tawhed_live_shown(),
						)
					);
				},
			)
		);
		// Has a scheduled broadcast begun on YouTube? Public (the home page asks it), but it checks only the broadcast
		// named by its id — never an address given by the visitor — and only from 5 minutes before its time to 30
		// minutes after (owner's rule, 11 Dec 2026). One check every 4 minutes at most for the whole site, whatever the
		// number of visitors.
		register_rest_route(
			'tawhed/v1',
			'/live-status',
			array(
				'methods'             => 'GET',
				'permission_callback' => '__return_true',
				'args'                => array( 'id' => array( 'type' => 'string', 'required' => true ) ),
				'callback'            => 'tawhed_live_status',
			)
		);
	}
);

/**
 * The page to read on YouTube for a broadcast's link: a video («watch?v=», «youtu.be/», «/live/ID») → that video; a
 * channel («/@name», «/channel/UC…», «/c/name», «/user/name») → its «/live» page. '' when the link is not YouTube's.
 */
function tawhed_live_yt_target( $link ) {
	$link = (string) $link;
	if ( ! preg_match( '#^https?://(?:www\.|m\.)?(?:youtube\.com|youtu\.be)/#i', $link ) ) {
		return '';
	}
	if ( preg_match( '#(?:[?&]v=|youtu\.be/|/live/|/shorts/)([\w-]{11})(?:[^\w-]|$)#', $link, $m ) ) {
		return 'https://www.youtube.com/watch?v=' . $m[1];
	}
	if ( preg_match( '#youtube\.com/(@[\w.\-]{1,100}|channel/UC[\w-]{20,30}|c/[\w.\-]{1,100}|user/[\w.\-]{1,100})#i', $link, $m ) ) {
		return 'https://www.youtube.com/' . $m[1] . '/live';
	}
	return '';
}

/** Reads a YouTube page: [ live (bool), the live video's address, its title ]. */
function tawhed_live_yt_read( $target ) {
	$res = wp_safe_remote_get(
		$target,
		array(
			'timeout'             => 8,
			'redirection'         => 3,
			'limit_response_size' => 3145728,
			'headers'             => array(
				'User-Agent'      => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/124.0 Safari/537.36',
				'Accept-Language' => 'ar,en;q=0.8',
				'Cookie'          => 'CONSENT=YES+1; SOCS=CAI',
			),
		)
	);
	if ( is_wp_error( $res ) || 200 !== (int) wp_remote_retrieve_response_code( $res ) ) {
		return array( false, '', '' );
	}
	$html = (string) wp_remote_retrieve_body( $res );
	$live = (bool) preg_match( '/"isLiveNow"\s*:\s*true/', $html );
	$id   = preg_match( '#<link rel="canonical" href="https://www\.youtube\.com/watch\?v=([\w-]{11})"#', $html, $m ) ? $m[1] : '';
	if ( ! $id && preg_match( '/"videoDetails"\s*:\s*\{\s*"videoId"\s*:\s*"([\w-]{11})"/', $html, $m2 ) ) {
		$id = $m2[1];
	}
	$title = preg_match( '#<meta property="og:title" content="([^"]{1,300})"#', $html, $t ) ? html_entity_decode( $t[1], ENT_QUOTES, 'UTF-8' ) : '';
	return array( $live && '' !== $id, $id ? 'https://www.youtube.com/watch?v=' . $id : '', sanitize_text_field( $title ) );
}

function tawhed_live_status( WP_REST_Request $req ) {
	$id  = preg_replace( '/[^a-z0-9\-]/', '', strtolower( (string) $req['id'] ) );
	$occ = null;
	foreach ( tawhed_live_shown() ? tawhed_live_upcoming() : array() as $x ) {
		if ( $x['id'] === $id ) {
			$occ = $x;
			break;
		}
	}
	$no = rest_ensure_response( array( 'live' => false, 'checked' => false ) );
	if ( ! $occ || empty( $occ['yt'] ) ) {
		return $no;
	}
	$now  = time() * 1000;
	$seen = get_transient( 'tawhed_live_seen_' . $id ); // once found live, it stays live until its time ends
	if ( is_array( $seen ) && $now < $occ['end'] ) {
		return rest_ensure_response( array( 'live' => true, 'checked' => true, 'url' => $seen['url'], 'title' => $seen['title'] ) );
	}
	if ( $now < $occ['start'] - 5 * MINUTE_IN_SECONDS * 1000 || $now > $occ['start'] + 30 * MINUTE_IN_SECONDS * 1000 ) {
		return $no; // outside the window: YouTube is not asked
	}
	$key    = 'tawhed_live_yt_' . md5( $id );
	$cached = get_transient( $key );
	if ( ! is_array( $cached ) ) {
		set_transient( $key, array( false, '', '' ), MINUTE_IN_SECONDS ); // visitors arriving together while YouTube is read do not read it again
		$cached = tawhed_live_yt_read( tawhed_live_yt_target( $occ['link'] ) );
		set_transient( $key, $cached, 4 * MINUTE_IN_SECONDS );
	}
	list( $live, $url, $title ) = $cached;
	if ( $live ) {
		set_transient( 'tawhed_live_seen_' . $id, array( 'url' => $url, 'title' => $title ), max( MINUTE_IN_SECONDS, (int) ( ( $occ['end'] - $now ) / 1000 ) + HOUR_IN_SECONDS ) );
	}
	return rest_ensure_response( array( 'live' => (bool) $live, 'checked' => true, 'url' => $live ? $url : '', 'title' => $live ? $title : '' ) );
}
