<?php
/**
 * «مقارنة القنوات» (تنظيم آلي): what the association's YouTube and Telegram channels published in a period and the
 * site does not have yet, with its links. The comparison is worked out in the browser (assets/admin/import-tools.js);
 * the server only relays what a browser cannot fetch from another site, to these two sites only, for managers only,
 * with short timeouts, and answers in a few fields.
 *
 * REST (tawhed/v1, manage_options):
 *   POST channels/youtube        { handle | channel, token? } → { channel, items: [{ id, t, ago, dur }], token }
 *                                 the channel's whole uploads list (videos, shorts, streams), 100 per call, newest first
 *   POST channels/youtube-dates  { ids: [≤ 10] } → { dates: { id: Y-m-d } } exact publishing days
 *   POST channels/telegram       { channel, before? } → { items: [{ id, link, date, text, files, yt }], before, closed }
 *                                 the channel's public page (t.me/s/…), 20 posts per call, newest first
 *   GET  channels/site-index      → { items: [[type, title, youtube id, file name, address]] } what the site has
 * Without a YouTube key: YouTube's own web page data (it may change one day; the tool then says it could not read).
 */

defined( 'ABSPATH' ) || exit;

const TAWHED_YT_CONTEXT = array( 'client' => array( 'clientName' => 'WEB', 'clientVersion' => '2.20241201.00.00', 'hl' => 'ar', 'gl' => 'EG' ) );

function tawhed_channels_http( $url, $body = null ) {
	$args = array(
		'timeout'     => 15,
		'redirection' => 2,
		'headers'     => array( 'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/124 Safari/537.36', 'Accept-Language' => 'ar' ),
	);
	if ( null !== $body ) {
		$args['headers']['Content-Type'] = 'application/json';
		$args['body']                    = wp_json_encode( $body );
		$r                               = wp_remote_post( $url, $args );
	} else {
		$r = wp_remote_get( $url, $args );
	}
	if ( is_wp_error( $r ) ) {
		return new WP_Error( 'tawhed_channels', 'تعذّر الاتصال: ' . $r->get_error_message(), array( 'status' => 502 ) );
	}
	return array( (int) wp_remote_retrieve_response_code( $r ), (string) wp_remote_retrieve_body( $r ), $r );
}

/** Every value under the key $key anywhere in $data (YouTube's answers are deep and change shape). */
function tawhed_channels_find( $data, $key, &$out = array() ) {
	if ( is_array( $data ) ) {
		foreach ( $data as $k => $v ) {
			if ( $k === $key ) {
				$out[] = $v;
			}
			tawhed_channels_find( $v, $key, $out );
		}
	}
	return $out;
}

function tawhed_channels_yt( $endpoint, $body ) {
	$r = tawhed_channels_http( 'https://www.youtube.com/youtubei/v1/' . $endpoint . '?prettyPrint=false', array_merge( array( 'context' => TAWHED_YT_CONTEXT ), $body ) );
	if ( is_wp_error( $r ) ) {
		return $r;
	}
	$data = json_decode( $r[1], true );
	return is_array( $data ) && 200 === $r[0] ? $data : new WP_Error( 'tawhed_channels', 'لم يُجب يوتيوب كما يُنتظر (' . $r[0] . '). إن تكرر فربما غيّر يوتيوب صفحاته، وتحتاج الأداة تحديثًا.', array( 'status' => 502 ) );
}

function tawhed_channels_youtube( WP_REST_Request $req ) {
	$channel = preg_replace( '/[^A-Za-z0-9_-]/', '', (string) $req['channel'] );
	$token   = preg_replace( '/[^A-Za-z0-9_%=-]/', '', (string) $req['token'] );
	if ( ! $token && ! preg_match( '/^UC[\w-]{22}$/', $channel ) ) {
		// A handle (@name) or a channel address: its page names the channel.
		$handle = ltrim( preg_replace( '~^.*youtube\.com/~i', '', trim( (string) $req['handle'] ) ), '@' );
		$handle = preg_replace( '/[^\w.\-]/u', '', explode( '/', $handle )[0] );
		if ( '' === $handle ) {
			return new WP_Error( 'tawhed_channels', 'اكتب اسم قناة يوتيوب (مثل ‎@altawhedneteg‎).', array( 'status' => 400 ) );
		}
		$page = tawhed_channels_http( 'https://www.youtube.com/@' . rawurlencode( $handle ) );
		if ( is_wp_error( $page ) ) {
			return $page;
		}
		if ( ! preg_match( '/"(?:channelId|externalId)":"(UC[\w-]{22})"/', $page[1], $m ) ) {
			return new WP_Error( 'tawhed_channels', 'لم تُعرف قناة يوتيوب بهذا الاسم.', array( 'status' => 404 ) );
		}
		$channel = $m[1];
	}
	$data = $token ? tawhed_channels_yt( 'browse', array( 'continuation' => $token ) ) : tawhed_channels_yt( 'browse', array( 'browseId' => 'VLUU' . substr( $channel, 2 ) ) );
	if ( is_wp_error( $data ) ) {
		return $data;
	}
	$items = array();
	foreach ( tawhed_channels_find( $data, 'lockupViewModel' ) as $lv ) {
		$id = (string) ( $lv['contentId'] ?? '' );
		if ( ! preg_match( '/^[\w-]{11}$/', $id ) ) {
			continue;
		}
		$parts = array();
		foreach ( tawhed_channels_find( $lv['metadata'] ?? array(), 'metadataParts' ) as $row ) {
			foreach ( (array) $row as $p ) {
				if ( isset( $p['text']['content'] ) ) {
					$parts[] = (string) $p['text']['content'];
				}
			}
		}
		$badge   = tawhed_channels_find( $lv['contentImage'] ?? array(), 'thumbnailBadgeViewModel' );
		$items[] = array(
			'id'  => $id,
			't'   => (string) ( $lv['metadata']['lockupMetadataViewModel']['title']['content'] ?? '' ),
			'ago' => (string) end( $parts ), // «قبل 3 أيام»: the last part of the line under the title
			'dur' => (string) ( $badge[0]['text'] ?? '' ),
		);
	}
	$next = '';
	foreach ( array_merge( tawhed_channels_find( $data, 'continuationItemViewModel' ), tawhed_channels_find( $data, 'continuationItemRenderer' ) ) as $c ) {
		$t = tawhed_channels_find( $c, 'token' );
		if ( $t ) {
			$next = (string) end( $t );
		}
	}
	return rest_ensure_response( array( 'channel' => $channel, 'items' => $items, 'token' => $items ? $next : '' ) );
}

/**
 * The day of a moment as the channels write it («2026-11-30T17:00:00-08:00»), by the site's own clock: YouTube writes it by
 * California's, so a video published at night here had the day before (owner, 24 Dec 2026). A bare day stays as it is.
 */
function tawhed_channels_day( $s ) {
	if ( ! preg_match( '/^\d{4}-\d\d-\d\d/', (string) $s ) ) {
		return '';
	}
	$at = strlen( $s ) > 10 ? date_create_immutable( $s ) : false;
	return $at ? $at->setTimezone( wp_timezone() )->format( 'Y-m-d' ) : substr( $s, 0, 10 );
}

function tawhed_channels_youtube_dates( WP_REST_Request $req ) {
	$dates = array();
	foreach ( array_slice( (array) $req['ids'], 0, 10 ) as $id ) {
		$id = (string) $id;
		if ( ! preg_match( '/^[\w-]{11}$/', $id ) ) {
			continue;
		}
		$data = tawhed_channels_yt( 'player', array( 'videoId' => $id ) );
		$day  = is_wp_error( $data ) ? '' : (string) ( $data['microformat']['playerMicroformatRenderer']['publishDate'] ?? $data['microformat']['playerMicroformatRenderer']['uploadDate'] ?? '' );
		$dates[ $id ] = tawhed_channels_day( $day );
	}
	return rest_ensure_response( array( 'dates' => $dates ) );
}

function tawhed_channels_telegram( WP_REST_Request $req ) {
	$channel = preg_replace( '/[^A-Za-z0-9_]/', '', preg_replace( '~^.*t\.me/(s/)?~i', '', trim( (string) $req['channel'] ) ) );
	$before  = absint( $req['before'] );
	if ( '' === $channel ) {
		return new WP_Error( 'tawhed_channels', 'اكتب اسم قناة تليجرام.', array( 'status' => 400 ) );
	}
	$r = tawhed_channels_http( 'https://t.me/s/' . $channel . ( $before ? '?before=' . $before : '' ) );
	if ( is_wp_error( $r ) ) {
		return $r;
	}
	$html = $r[1];
	// The public page of a channel that restricts saving its content is not offered: the page of the channel instead.
	if ( false === strpos( $html, 'tgme_widget_message' ) ) {
		return rest_ensure_response( array( 'items' => array(), 'before' => 0, 'closed' => true ) );
	}
	$items = array();
	$min   = 0;
	foreach ( preg_split( '/(?=<div class="tgme_widget_message_wrap)/', $html ) as $block ) {
		if ( ! preg_match( '/data-post="' . preg_quote( $channel, '/' ) . '\/(\d+)"/i', $block, $m ) ) {
			continue;
		}
		$id  = (int) $m[1];
		$min = $min ? min( $min, $id ) : $id;
		preg_match( '/<time[^>]+datetime="([^"]+)"/', $block, $d );
		$text = '';
		if ( preg_match( '/<div class="tgme_widget_message_text[^"]*"[^>]*>(.*?)<\/div>/s', $block, $t ) ) {
			$text = trim( html_entity_decode( wp_strip_all_tags( str_replace( array( '<br>', '<br/>', '<br />' ), "\n", $t[1] ) ), ENT_QUOTES, 'UTF-8' ) );
		}
		preg_match_all( '/class="tgme_widget_message_(?:document_title|audio_title)[^"]*"[^>]*>([^<]+)</', $block, $f );
		preg_match_all( '~(?:youtube\.com/(?:watch\?v=|shorts/|live/)|youtu\.be/)([\w-]{11})~', $block, $y );
		$kind    = false !== strpos( $block, 'tgme_widget_message_video' ) || $y[1] ? 'video' : ( false !== strpos( $block, 'tgme_widget_message_voice' ) || false !== strpos( $block, 'audio_player' ) ? 'audio' : ( $f[1] ? 'file' : ( false !== strpos( $block, 'tgme_widget_message_photo' ) ? 'photo' : 'text' ) ) );
		$items[] = array(
			'id'    => $id,
			'link'  => 'https://t.me/' . $channel . '/' . $id,
			'date'  => isset( $d[1] ) ? tawhed_channels_day( $d[1] ) : '',
			'text'  => mb_substr( $text, 0, 600 ),
			'files' => array_map( fn( $x ) => html_entity_decode( trim( $x ), ENT_QUOTES, 'UTF-8' ), $f[1] ),
			'yt'    => array_values( array_unique( $y[1] ) ),
			'kind'  => $kind,
		);
	}
	return rest_ensure_response( array( 'items' => $items, 'before' => $min > 1 ? $min : 0, 'closed' => false ) );
}

/** What the site has, in a few fields per item, for matching: [type, title, youtube id, file name, address, id, has a copy]. */
function tawhed_channels_site_index() {
	$types = array_values( wp_list_pluck( tawhed_sections(), 'type' ) );
	$ids   = get_posts( array( 'post_type' => $types, 'post_status' => array( 'publish', 'draft', 'pending', 'future' ), 'posts_per_page' => -1, 'fields' => 'ids', 'no_found_rows' => true ) );
	update_meta_cache( 'post', $ids );
	$out = array();
	foreach ( $ids as $id ) {
		$url   = (string) get_post_meta( $id, 'tawhed_media_url', true );
		$out[] = array(
			get_post_type( $id ),
			html_entity_decode( get_the_title( $id ), ENT_QUOTES, 'UTF-8' ),
			(string) get_post_meta( $id, 'tawhed_youtube_id', true ),
			$url && ! preg_match( '~youtu~i', $url ) ? rawurldecode( basename( (string) wp_parse_url( $url, PHP_URL_PATH ) ) ) : '',
			get_permalink( $id ),
			(int) $id,
			(bool) get_post_meta( $id, 'tawhed_alt_url', true ),
		);
	}
	return rest_ensure_response( array( 'items' => $out ) );
}

add_action(
	'rest_api_init',
	function () {
		$can = fn() => current_user_can( 'manage_options' );
		register_rest_route( 'tawhed/v1', '/channels/youtube', array( 'methods' => 'POST', 'permission_callback' => $can, 'callback' => 'tawhed_channels_youtube' ) );
		register_rest_route( 'tawhed/v1', '/channels/youtube-dates', array( 'methods' => 'POST', 'permission_callback' => $can, 'callback' => 'tawhed_channels_youtube_dates' ) );
		register_rest_route( 'tawhed/v1', '/channels/telegram', array( 'methods' => 'POST', 'permission_callback' => $can, 'callback' => 'tawhed_channels_telegram' ) );
		register_rest_route( 'tawhed/v1', '/channels/site-index', array( 'methods' => 'GET', 'permission_callback' => $can, 'callback' => 'tawhed_channels_site_index' ) );
	}
);
