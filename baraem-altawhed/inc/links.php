<?php
/**
 * Link detection shared by every section's editor: the editor is given a link and the
 * site picks the right player from it. Nothing is embedded by hand.
 */

defined( 'ABSPATH' ) || exit;

/**
 * @return array{kind:string,section:string,youtube_id?:string,short?:bool,ext?:string}
 *   kind:    youtube | drive | video | audio | pdf | unknown
 *   section: which editor the link belongs to: video | audio | book | ''
 */
function baraem_detect_link( $url ) {
	$url = trim( (string) $url );
	if ( ! wp_http_validate_url( $url ) ) {
		return array( 'kind' => 'unknown', 'section' => '' );
	}
	if ( preg_match( '~(?:youtube\.com/(?:watch\?(?:.*&)?v=|shorts/|live/|embed/)|youtu\.be/)([\w-]{11})~i', $url, $m ) ) {
		return array(
			'kind'       => 'youtube',
			'section'    => 'video',
			'youtube_id' => $m[1],
			'short'      => (bool) preg_match( '~/shorts/~i', $url ),
		);
	}
	$drive = baraem_drive_id( $url );
	if ( $drive ) {
		return array( 'kind' => 'drive', 'section' => 'video', 'drive_id' => $drive );
	}
	$path = strtolower( (string) wp_parse_url( $url, PHP_URL_PATH ) );
	$ext  = pathinfo( $path, PATHINFO_EXTENSION );
	$map  = array(
		'mp4'  => array( 'video', 'video' ),
		'webm' => array( 'video', 'video' ),
		'm3u8' => array( 'video', 'video' ),
		'mp3'  => array( 'audio', 'audio' ),
		'm4a'  => array( 'audio', 'audio' ),
		'ogg'  => array( 'audio', 'audio' ),
		'wav'  => array( 'audio', 'audio' ),
		'pdf'  => array( 'pdf', 'book' ),
	);
	if ( isset( $map[ $ext ] ) ) {
		return array( 'kind' => $map[ $ext ][0], 'section' => $map[ $ext ][1], 'ext' => $ext );
	}
	return array( 'kind' => 'unknown', 'section' => '' );
}

/**
 * The file id of a Google Drive link («drive.google.com/file/d/ID/preview», «…/open?id=ID», «…/uc?id=ID»), or ''.
 * Baraem's episodes were embedded from Google Drive before this dashboard.
 */
function baraem_drive_id( $url ) {
	$url = (string) $url;
	if ( preg_match( '~^https?://(?:drive|docs)\.google\.com/(?:file/d/|open\?(?:.*&)?id=|uc\?(?:.*&)?id=)([\w-]{20,})~i', $url, $m ) ) {
		return $m[1];
	}
	return '';
}

/** The picture Google Drive shows for a shared file (videos: a frame), 1280 px wide. */
function baraem_drive_thumb( $id ) {
	return 'https://drive.google.com/thumbnail?id=' . rawurlencode( (string) $id ) . '&sz=w1280';
}

/** The address that plays a Drive file inside a page. */
function baraem_drive_embed( $id ) {
	return 'https://drive.google.com/file/d/' . rawurlencode( (string) $id ) . '/preview';
}

/**
 * The file itself, for a <video> in the site's own player: through Google's Drive API with the site's key (theme
 * options). Google refuses the plain download address to a page on another site (403 for every browser), so without
 * a key this is '' and the item plays in Drive's own player. The file must be shared «anyone with the link».
 */
function baraem_drive_stream( $id ) {
	$key = (string) baraem_opt( 'baraem_drive_key' );
	if ( '' === $key ) {
		return '';
	}
	return 'https://www.googleapis.com/drive/v3/files/' . rawurlencode( (string) $id ) . '?alt=media&supportsAllDrives=true&key=' . rawurlencode( $key );
}

/**
 * What a shared Drive video file says about itself, read by this server (a browser cannot: Google refuses it):
 * [ 'title' => its file name without the extension, 'duration' => seconds or 0, 'size' => bytes ]. Cached for a day.
 *
 * @param string $id Drive file id.
 * @return array|null Null when the file cannot be read (not shared, not found…).
 */
function baraem_drive_meta( $id ) {
	$id = preg_replace( '/[^\w-]/', '', (string) $id );
	if ( '' === $id ) {
		return null;
	}
	$cache = get_transient( 'baraem_dm_' . $id );
	if ( is_array( $cache ) ) {
		return $cache;
	}
	$url  = baraem_media_bytes_url( 'https://drive.google.com/file/d/' . $id . '/view' );
	$head = wp_safe_remote_get( $url, array( 'timeout' => 10, 'headers' => array( 'Range' => 'bytes=0-0' ), 'limit_response_size' => 1024 ) );
	if ( is_wp_error( $head ) || ! in_array( (int) wp_remote_retrieve_response_code( $head ), array( 200, 206 ), true ) ) {
		return null;
	}
	$type = (string) wp_remote_retrieve_header( $head, 'content-type' );
	if ( 0 !== strpos( $type, 'video/' ) && 0 !== strpos( $type, 'audio/' ) ) {
		return null; // An HTML page: the file is not shared, or Google wants a sign-in.
	}
	$size = preg_match( '~/(\d+)$~', (string) wp_remote_retrieve_header( $head, 'content-range' ), $m ) ? (int) $m[1] : 0;
	$name = '';
	$disp = (string) wp_remote_retrieve_header( $head, 'content-disposition' );
	if ( preg_match( "~filename\*=UTF-8''([^;]+)~i", $disp, $m ) ) {
		$name = rawurldecode( $m[1] );
	} elseif ( preg_match( '~filename="([^"]+)"~i', $disp, $m ) ) {
		$name = $m[1];
	}
	$name = trim( preg_replace( '/\s+/u', ' ', str_replace( '_', ' ', preg_replace( '/\.[a-z0-9]{2,4}$/i', '', $name ) ) ) );
	$out  = array(
		'title'    => $name,
		'duration' => baraem_remote_mp4_duration( $url ),
		'size'     => $size,
	);
	set_transient( 'baraem_dm_' . $id, $out, DAY_IN_SECONDS );
	return $out;
}

/**
 * download_url() with a ceiling: the server stops reading past $max bytes, so a link to a huge file (or one that never
 * ends) can never fill the disk or hold PHP for long. Same safe request (no inside addresses). → temp file or WP_Error.
 */
function baraem_download_capped( $url, $timeout, $max ) {
	require_once ABSPATH . 'wp-admin/includes/file.php';
	$tmp = wp_tempnam( wp_basename( (string) wp_parse_url( $url, PHP_URL_PATH ) ) );
	if ( ! $tmp ) {
		return new WP_Error( 'baraem_download', 'تعذّر إنشاء ملف مؤقت على الخادم.' );
	}
	$r = wp_safe_remote_get( $url, array( 'timeout' => $timeout, 'stream' => true, 'filename' => $tmp, 'limit_response_size' => $max + 1 ) );
	if ( is_wp_error( $r ) ) {
		wp_delete_file( $tmp );
		return $r;
	}
	$code = (int) wp_remote_retrieve_response_code( $r );
	clearstatcache( true, $tmp );
	if ( 200 !== $code ) {
		wp_delete_file( $tmp );
		return new WP_Error( 'baraem_download', 'أجاب الخادم الآخر بالرمز ' . $code . '.' );
	}
	if ( filesize( $tmp ) > $max ) {
		wp_delete_file( $tmp );
		return new WP_Error( 'baraem_download', 'الملف أكبر من ' . size_format( $max ) . '.' );
	}
	return $tmp;
}

/** Arabic-insensitive normalisation used when matching sheikh names in titles. */
function baraem_normalize_ar( $s ) {
	$s = preg_replace( '/[\x{064B}-\x{0652}\x{0670}\x{0640}]/u', '', (string) $s );
	$s = str_replace( array( 'أ', 'إ', 'آ', 'ى', 'ة' ), array( 'ا', 'ا', 'ا', 'ي', 'ه' ), $s );
	// Not \b: in PCRE it is ASCII-only, so it never matches before an Arabic word.
	$s = preg_replace( '/(?:^|\s)(?:الشيخ|الدكتور|د\.|د\/)\s*/u', ' ', $s );
	return trim( preg_replace( '/\s+/u', ' ', $s ) );
}

/**
 * Splits a channel title like "فأما اليتيم فلا تقهر l الشيخ سيد عبدالعال" into the lesson title
 * and a suggested sheikh term (matched against the sheikhs list).
 *
 * @return array{title:string,sheikh_id:int}
 */
function baraem_split_title_and_sheikh( $raw ) {
	$parts = preg_split( '/\s+(?:l|\||–|-|ـ)\s+/u', (string) $raw );
	$title = trim( $parts[0] ?? $raw );
	$rest  = baraem_normalize_ar( implode( ' ', array_slice( $parts, 1 ) ) . ' ' . $raw );
	$rest  = str_replace( ' ', '', $rest );
	// The full name first ("سيد عبدالعال" = "سيد عبد العال"). The first two words alone ("أحمد سليمان" for
	// "أحمد سليمان أيوب") only when exactly one sheikh has them: else "محمد حسن …" went to whichever came first.
	$full  = array();
	$short = array();
	foreach ( get_terms( array( 'taxonomy' => 'baraem_sheikh', 'hide_empty' => false ) ) as $term ) {
		$name = str_replace( ' ', '', baraem_normalize_ar( $term->name ) );
		$two  = implode( '', array_slice( preg_split( '/\s+/u', baraem_normalize_ar( $term->name ) ), 0, 2 ) );
		if ( $name && false !== mb_strpos( $rest, $name ) ) {
			$full[ (int) $term->term_id ] = mb_strlen( $name );
		} elseif ( $two && false !== mb_strpos( $rest, $two ) ) {
			$short[] = (int) $term->term_id;
		}
	}
	// Two full names in the text ("أحمد سليمان" inside "أحمد سليمان أيوب"): the longest is the one meant.
	arsort( $full );
	$found = $full ? (int) array_key_first( $full ) : ( 1 === count( $short ) ? $short[0] : 0 );
	// The title cleaned (owner, 14 Dec 2026): signs, hashtags, tags and the sheikh's name with his titles go.
	$title = function_exists( 'baraem_clean_title' ) ? baraem_clean_title( $raw ) : $title;
	return array( 'title' => $title, 'sheikh_id' => $found );
}

/**
 * The duration of an MP4 / MOV / M4A file on another server, in seconds (0 when unknown), without downloading it:
 * the file is a row of boxes (ftyp, mdat, moov…); only each box's first bytes are read to jump to the next one, then the
 * start of «moov», whose «mvhd» holds the duration. A few small requests (Google Drive's episodes put «moov» at the
 * end, after the whole video).
 */
function baraem_remote_mp4_duration( $url ) {
	$get = function ( $from, $to ) use ( $url ) {
		$r = wp_safe_remote_get( $url, array( 'timeout' => 10, 'redirection' => 5, 'headers' => array( 'Range' => 'bytes=' . $from . '-' . $to ), 'limit_response_size' => $to - $from + 1 ) );
		if ( is_wp_error( $r ) || ! in_array( (int) wp_remote_retrieve_response_code( $r ), array( 200, 206 ), true ) ) {
			return array( '', 0 );
		}
		$range = (string) wp_remote_retrieve_header( $r, 'content-range' );
		$total = preg_match( '~/(\d+)$~', $range, $m ) ? (float) $m[1] : 0;
		$body  = (string) wp_remote_retrieve_body( $r );
		// A server that ignores Range sends the whole file: only its start is used, and no further box is asked for.
		return array( substr( $body, 0, $to - $from + 1 ), $total ? $total : ( 200 === (int) wp_remote_retrieve_response_code( $r ) ? -1 : 0 ) );
	};
	$off   = 0;
	$total = PHP_INT_MAX;
	for ( $n = 0; $n < 24 && $off < $total; $n++ ) {
		list( $h, $t ) = $get( $off, $off + 15 );
		if ( strlen( $h ) < 8 || $t < 0 ) {
			return 0;
		}
		$total = $t ? $t : $total;
		$size  = unpack( 'N', substr( $h, 0, 4 ) )[1];
		$type  = substr( $h, 4, 4 );
		if ( 1 === $size && strlen( $h ) >= 16 ) {
			$hi   = unpack( 'N', substr( $h, 8, 4 ) )[1];
			$lo   = unpack( 'N', substr( $h, 12, 4 ) )[1];
			$size = $hi * 4294967296 + $lo;
		} elseif ( 0 === $size ) {
			$size = $total - $off;
		}
		if ( ! preg_match( '/^[a-z0-9 ]{4}$/i', $type ) || $size < 8 ) {
			return 0; // not an MP4 file
		}
		if ( 'moov' === $type ) {
			list( $m ) = $get( $off, $off + min( $size, 8191 ) );
			$i = strpos( $m, 'mvhd' );
			if ( false === $i || strlen( $m ) < $i + 32 ) {
				return 0;
			}
			$v = ord( $m[ $i + 4 ] );
			if ( 1 === $v ) {
				$ts = unpack( 'N', substr( $m, $i + 24, 4 ) )[1];
				$du = unpack( 'N', substr( $m, $i + 28, 4 ) )[1] * 4294967296 + unpack( 'N', substr( $m, $i + 32, 4 ) )[1];
			} else {
				$ts = unpack( 'N', substr( $m, $i + 16, 4 ) )[1];
				$du = unpack( 'N', substr( $m, $i + 20, 4 ) )[1];
			}
			return $ts ? (int) round( $du / $ts ) : 0;
		}
		$off += $size;
	}
	return 0;
}

/** The address of a file's bytes: a Google Drive file's download address, else the link itself. */
function baraem_media_bytes_url( $url ) {
	$id = baraem_drive_id( $url );
	return $id ? 'https://drive.usercontent.google.com/download?id=' . rawurlencode( $id ) . '&export=download&confirm=t' : (string) $url;
}
