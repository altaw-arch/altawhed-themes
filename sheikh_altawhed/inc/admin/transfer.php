<?php
/**
 * «نقل الملفات» (owner's request, 11 Dec 2026): copies files from a share link (Google Drive, Dropbox, OneDrive,
 * MediaFire, archive.org or any direct link; a file or a whole folder) into any folder of «حسابات الملفات» or the
 * site's own files, server to server: nothing passes through the owner's device or uses his internet package.
 *
 * In pieces (16 MB by default): each request fetches one piece of the source (an HTTP Range request) and writes it at
 * its place in the destination, then forgets it. So a file never sits whole on this hosting (it is nearly full), no
 * request runs long enough to be cut by the hosting, and a broken transfer continues from the last piece written.
 * The file grows under a hidden name («.name.tawhed-part»), and takes its own name only once its size is the source's.
 *
 * REST (tawhed/v1, administrator only):
 *   POST transfer/resolve { url }           → { source, title, items: [ {name, url, size|null} ], folders: [ {name, url} ] }
 *   POST transfer/probe   { urls: [] }      → { items: [ {url, name, size, ranges} ] } (sizes a folder listing lacks)
 *   POST transfer/piece   { url, root, folder, name, offset, total, piece } (+ X-Tawhed-Ftp-Pass for an FTP account)
 *        → { offset, total } | { done, name, size, url } | { skipped, name, size, url }
 *
 * Safety: administrator only; only http(s) links, fetched with wp_safe_remote_get (never an address inside the server's
 * own network, redirects included); only the kinds of files the accounts accept (never scripts or web pages); names
 * cleaned so nothing is written outside the chosen folder (Tawhed_Files_FS keeps every path inside its account).
 */

defined( 'ABSPATH' ) || exit;

const TAWHED_XFER_PIECE = 16 * MB_IN_BYTES;
const TAWHED_XFER_UA    = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/124.0 Safari/537.36';

/** An http(s) address outside the server's own network (wp_http_validate_url: the address is looked up and checked). */
function tawhed_xfer_url_ok( $url ) {
	$ok = (bool) preg_match( '#^https?://#i', (string) $url ) && wp_http_validate_url( $url ) && tawhed_xfer_ips( (string) wp_parse_url( $url, PHP_URL_HOST ) );
	return (bool) preg_match( '#^https?://#i', (string) $url ) && (bool) apply_filters( 'tawhed_xfer_url_ok', $ok, $url );
}

/**
 * The addresses of a host, all of them public: [] when one of them is not (the server's own network, link-local such
 * as 169.254.169.254 — cloud servers' metadata —, carrier-grade NAT 100.64/10, reserved, IPv6 local …) or none is found.
 */
function tawhed_xfer_ips( $host ) {
	$host = trim( strtolower( (string) $host ), '[]' );
	if ( '' === $host ) {
		return array();
	}
	if ( filter_var( $host, FILTER_VALIDATE_IP ) ) {
		$ips = array( $host );
	} else {
		$ips = (array) @gethostbynamel( $host ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
		if ( function_exists( 'dns_get_record' ) ) {
			foreach ( (array) @dns_get_record( $host, DNS_AAAA ) as $r ) { // phpcs:ignore WordPress.PHP.NoSilencedErrors
				if ( ! empty( $r['ipv6'] ) ) {
					$ips[] = $r['ipv6'];
				}
			}
		}
	}
	$ips = array_values( array_filter( array_unique( $ips ) ) );
	foreach ( $ips as $ip ) {
		$cgnat = preg_match( '/^100\.(6[4-9]|[7-9]\d|1[01]\d|12[0-7])\./', $ip );
		if ( $cgnat || ! filter_var( $ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE ) ) {
			return array();
		}
	}
	return $ips;
}

/** A GET with the browser-like headers the storage sites expect. */
function tawhed_xfer_get( $url, $args = array() ) {
	$headers = array_merge( array( 'User-Agent' => TAWHED_XFER_UA, 'Accept-Language' => 'ar,en;q=0.8' ), $args['headers'] ?? array() );
	unset( $args['headers'] );
	$hops = isset( $args['redirection'] ) ? (int) $args['redirection'] : 6;
	$args = array_merge( array( 'timeout' => 30, 'limit_response_size' => 8 * MB_IN_BYTES, 'headers' => $headers ), $args, array( 'redirection' => 0 ) );
	// Redirects followed here, one by one: each new address is checked like the first (WordPress's own check lets
	// some inside addresses through), and each request goes to the very address that was checked.
	for ( $i = 0; ; $i++ ) {
		if ( ! tawhed_xfer_url_ok( $url ) ) {
			return new WP_Error( 'tawhed_xfer', 'عنوان غير مسموح: ' . (string) wp_parse_url( $url, PHP_URL_HOST ) );
		}
		$pin = tawhed_xfer_pin( $url );
		$res = wp_safe_remote_get( $url, $args );
		if ( $pin ) {
			remove_action( 'http_api_curl', $pin );
		}
		$code = is_wp_error( $res ) ? 0 : (int) wp_remote_retrieve_response_code( $res );
		$loc  = is_wp_error( $res ) ? '' : (string) wp_remote_retrieve_header( $res, 'location' );
		if ( $code < 300 || $code > 399 || '' === $loc || $i >= $hops ) {
			return $res;
		}
		$url = WP_Http::make_absolute_url( $loc, $url );
	}
}

/** The request to $url goes to the address just checked (cURL's CURLOPT_RESOLVE): no other lookup in between. */
function tawhed_xfer_pin( $url ) {
	$host = (string) wp_parse_url( $url, PHP_URL_HOST );
	$ips  = filter_var( $host, FILTER_VALIDATE_IP ) ? array() : tawhed_xfer_ips( $host );
	if ( ! $ips || ! defined( 'CURLOPT_RESOLVE' ) ) {
		return null;
	}
	$port = (int) ( wp_parse_url( $url, PHP_URL_PORT ) ?: ( 0 === stripos( $url, 'https' ) ? 443 : 80 ) );
	$ip   = false !== strpos( $ips[0], ':' ) ? '[' . $ips[0] . ']' : $ips[0];
	$fn   = function ( $handle, $r, $u ) use ( $host, $port, $ip, $url ) {
		if ( $u === $url ) {
			curl_setopt( $handle, CURLOPT_RESOLVE, array( $host . ':' . $port . ':' . $ip ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		}
	};
	add_action( 'http_api_curl', $fn, 10, 3 );
	return $fn;
}

/** The file name a response gives (Content-Disposition, RFC 5987 first), else the link's last part. */
function tawhed_xfer_name_of( $res, $url ) {
	$cd = (string) wp_remote_retrieve_header( $res, 'content-disposition' );
	if ( preg_match( "/filename\*\s*=\s*(?:UTF-8|utf-8)''([^;]+)/", $cd, $m ) ) {
		$n = rawurldecode( trim( $m[1], " \"'" ) );
	} elseif ( preg_match( '/filename\s*=\s*"([^"]+)"/', $cd, $m ) || preg_match( '/filename\s*=\s*([^;]+)/', $cd, $m ) ) {
		$n = trim( $m[1], " \"'" );
		$n = preg_match( '//u', $n ) ? $n : mb_convert_encoding( $n, 'UTF-8', 'ISO-8859-1' );
	} else {
		$n = rawurldecode( basename( (string) wp_parse_url( $url, PHP_URL_PATH ) ) );
	}
	return tawhed_safe_name( $n );
}

/**
 * A small look at a file link: [ ok, name, total size (-1 unknown), honours ranges, error ].
 * Asks for its first byte: a 206 answer gives the full size in Content-Range.
 */
function tawhed_xfer_probe( $url ) {
	$res = tawhed_xfer_get( tawhed_xfer_direct( $url ), array( 'headers' => array( 'Range' => 'bytes=0-0' ), 'limit_response_size' => 65536, 'timeout' => 20 ) );
	if ( is_wp_error( $res ) ) {
		return array( false, '', -1, false, 'تعذّر الوصول إلى الرابط: ' . $res->get_error_message() );
	}
	$code = (int) wp_remote_retrieve_response_code( $res );
	$type = strtolower( (string) wp_remote_retrieve_header( $res, 'content-type' ) );
	if ( 206 !== $code && 200 !== $code ) {
		return array( false, '', -1, false, 403 === $code || 401 === $code ? 'الملف غير مشارك للعموم (اجعل المشاركة «أي شخص لديه الرابط»)' : 'المصدر ردّ بالرمز ' . $code );
	}
	if ( false !== strpos( $type, 'text/html' ) ) {
		return array( false, '', -1, false, 'الرابط يفتح صفحة لا ملفًا (قد يكون الملف غير مشارك للعموم، أو تجاوز حد التنزيل في المصدر)' );
	}
	$name  = tawhed_xfer_name_of( $res, $url );
	$total = -1;
	if ( 206 === $code && preg_match( '#/(\d+)\s*$#', (string) wp_remote_retrieve_header( $res, 'content-range' ), $m ) ) {
		$total = (int) $m[1];
	} elseif ( 200 === $code ) {
		$len   = wp_remote_retrieve_header( $res, 'content-length' );
		$total = '' !== $len ? (int) $len : -1;
	}
	return array( true, $name, $total, 206 === $code, '' );
}

/* ------------------------------------------------------------------ the sources: a share link → its files */

function tawhed_xfer_host_is( $url, $host ) {
	$h = strtolower( (string) wp_parse_url( $url, PHP_URL_HOST ) );
	return $h === $host || substr( $h, -strlen( '.' . $host ) ) === '.' . $host;
}

/**
 * → [ source label, title, items: [ {name, url, size|null} ], folders: [ {name, url} ] ] or WP_Error.
 * A folder's files come with size null when the source's listing has none: the screen asks transfer/probe for them.
 */
function tawhed_xfer_resolve( $url ) {
	$url = trim( (string) $url );
	if ( ! tawhed_xfer_url_ok( $url ) ) {
		return new WP_Error( 'tawhed_xfer', 'الرابط غير صالح: يجب أن يبدأ بـ https://', array( 'status' => 400 ) );
	}
	foreach ( (array) apply_filters( 'tawhed_xfer_sources', array( 'tawhed_xfer_src_drive', 'tawhed_xfer_src_dropbox', 'tawhed_xfer_src_onedrive', 'tawhed_xfer_src_mediafire', 'tawhed_xfer_src_archive' ) ) as $fn ) {
		$r = call_user_func( $fn, $url );
		if ( null !== $r ) {
			return $r;
		}
	}
	return tawhed_xfer_src_direct( $url );
}

/** Any link to a file. */
function tawhed_xfer_src_direct( $url, $label = 'رابط مباشر' ) {
	list( $ok, $name, $total, , $err ) = tawhed_xfer_probe( $url );
	if ( ! $ok ) {
		return new WP_Error( 'tawhed_xfer', $err, array( 'status' => 400 ) );
	}
	return array( $label, $name, array( array( 'name' => $name, 'url' => $url, 'size' => $total >= 0 ? $total : null ) ), array() );
}

/** Google Drive: a file (/file/d/ID, open?id=, uc?id=) or a folder (/drive/folders/ID, the whole list in one page). */
function tawhed_xfer_src_drive( $url ) {
	if ( ! tawhed_xfer_host_is( $url, 'drive.google.com' ) && ! tawhed_xfer_host_is( $url, 'docs.google.com' ) && ! tawhed_xfer_host_is( $url, 'drive.usercontent.google.com' ) ) {
		return null;
	}
	if ( preg_match( '#/folders/([\w-]{10,})#', $url, $m ) ) {
		$res = tawhed_xfer_get( 'https://drive.google.com/embeddedfolderview?id=' . $m[1], array( 'limit_response_size' => 8 * MB_IN_BYTES ) );
		if ( is_wp_error( $res ) || 200 !== (int) wp_remote_retrieve_response_code( $res ) ) {
			return new WP_Error( 'tawhed_xfer', 'تعذّر فتح مجلد درايف. تأكد أن مشاركته «أي شخص لديه الرابط».', array( 'status' => 400 ) );
		}
		$html  = (string) wp_remote_retrieve_body( $res );
		$title = preg_match( '#<title>([^<]*)</title>#', $html, $t ) ? html_entity_decode( $t[1], ENT_QUOTES, 'UTF-8' ) : '';
		$items = array();
		$dirs  = array();
		// Each entry: <div class="flip-entry" id="entry-ID"> … <a href="…/file/d/ID/…|…/folders/ID"> … <div class="flip-entry-title">name</div>
		preg_match_all( '#<div class="flip-entry" id="entry-([\w-]+)".*?href="([^"]+)".*?class="flip-entry-title">([^<]*)<#s', $html, $all, PREG_SET_ORDER );
		foreach ( $all as $e ) {
			$name = html_entity_decode( $e[3], ENT_QUOTES, 'UTF-8' );
			if ( false !== strpos( $e[2], '/folders/' ) ) {
				$dirs[] = array( 'name' => $name, 'url' => 'https://drive.google.com/drive/folders/' . $e[1] );
			} else {
				$items[] = array( 'name' => tawhed_safe_name( $name ), 'url' => 'https://drive.usercontent.google.com/download?id=' . $e[1] . '&export=download&confirm=t', 'size' => null );
			}
		}
		if ( ! $items && ! $dirs && false === strpos( $html, 'flip-entry' ) ) {
			return new WP_Error( 'tawhed_xfer', 'مجلد درايف غير مشارك للعموم، أو الرابط غير صحيح.', array( 'status' => 400 ) );
		}
		return array( 'Google Drive', $title, $items, $dirs );
	}
	if ( preg_match( '#/(?:file|document|presentation|spreadsheets)/d/([\w-]{20,})#', $url, $m ) || preg_match( '#[?&]id=([\w-]{20,})#', $url, $m ) ) {
		return tawhed_xfer_src_direct( 'https://drive.usercontent.google.com/download?id=' . $m[1] . '&export=download&confirm=t', 'Google Drive' );
	}
	return new WP_Error( 'tawhed_xfer', 'لم أتعرّف على رابط درايف هذا. انسخ رابط الملف أو المجلد من زر «مشاركة».', array( 'status' => 400 ) );
}

/**
 * A link that leads to its file only after a page is read (MediaFire's file page): the file's own address, read again
 * at most every 20 minutes (its address carries a token that expires). Any other link is its own address.
 */
function tawhed_xfer_direct( $url ) {
	if ( preg_match( '#^https?://(?:www\.)?mediafire\.com/file/#i', $url ) ) {
		$key = 'tawhed_xfer_mf_' . md5( $url );
		$hit = get_transient( $key );
		if ( $hit ) {
			return $hit;
		}
		$res = tawhed_xfer_get( $url, array( 'limit_response_size' => 2 * MB_IN_BYTES ) );
		if ( ! is_wp_error( $res ) && preg_match( '#href="(https?://download\d*\.mediafire\.com/[^"]+)"#', (string) wp_remote_retrieve_body( $res ), $m ) ) {
			set_transient( $key, html_entity_decode( $m[1] ), 20 * MINUTE_IN_SECONDS );
			return html_entity_decode( $m[1] );
		}
	}
	return $url;
}

/** Cookies as a Cookie header, values as the site sent them. */
function tawhed_xfer_cookie( $jar ) {
	return implode( '; ', array_map( fn( $k, $v ) => $k . '=' . $v, array_keys( $jar ), $jar ) );
}

/**
 * Follows a link's redirects one by one, keeping the cookies the sites set on the way (OneDrive, Dropbox need them).
 * Cookies are sent back only to hosts of the same site ($site). → [ final url, cookies name => value, response ] or WP_Error.
 */
function tawhed_xfer_hops( $url, $site, $max = 10 ) {
	$jars = array();
	for ( $i = 0; $i < $max; $i++ ) {
		$h    = strtolower( (string) wp_parse_url( $url, PHP_URL_HOST ) );
		$jar  = $jars[ $h ] ?? array();
		$send = tawhed_xfer_host_is( $url, $site ) && $jar ? array( 'Cookie' => tawhed_xfer_cookie( $jar ) ) : array();
		$res  = tawhed_xfer_get( $url, array( 'redirection' => 0, 'headers' => $send, 'limit_response_size' => 4 * MB_IN_BYTES ) );
		if ( is_wp_error( $res ) ) {
			return $res;
		}
		// Read raw: WordPress's own reading url-decodes the values («+» becomes a space), which spoils OneDrive's cookie.
		foreach ( (array) wp_remote_retrieve_header( $res, 'set-cookie' ) as $sc ) {
			if ( tawhed_xfer_host_is( $url, $site ) && preg_match( '/^\s*([^=;\s]+)=([^;]*)/', (string) $sc, $cm ) ) {
				$jars[ $h ][ $cm[1] ] = $cm[2];
			}
		}
		$code = (int) wp_remote_retrieve_response_code( $res );
		$loc  = (string) wp_remote_retrieve_header( $res, 'location' );
		if ( $code < 300 || $code > 399 || '' === $loc ) {
			return array( $url, $jars[ $h ] ?? array(), $res );
		}
		$url = WP_Http::make_absolute_url( $loc, $url );
		if ( ! tawhed_xfer_url_ok( $url ) ) {
			return new WP_Error( 'tawhed_xfer', 'الرابط يحوّل إلى عنوان غير مسموح', array( 'status' => 400 ) );
		}
	}
	return new WP_Error( 'tawhed_xfer', 'تحويلات كثيرة في الرابط', array( 'status' => 400 ) );
}

/** Dropbox: a file (/scl/fi/…, /s/…) is its link with dl=1; a folder (/scl/fo/…) is listed as the web page lists it. */
function tawhed_xfer_src_dropbox( $url ) {
	if ( ! tawhed_xfer_host_is( $url, 'dropbox.com' ) ) {
		return null;
	}
	$dl = fn( $u ) => preg_replace( '/([?&])dl=0\b/', '$1dl=1', ( false === strpos( $u, 'dl=' ) ? $u . ( false === strpos( $u, '?' ) ? '?' : '&' ) . 'dl=1' : $u ) );
	if ( ! preg_match( '#/scl/fo/([a-z0-9]+)/([\w-]+)#i', $url, $m ) ) {
		return tawhed_xfer_src_direct( $dl( remove_query_arg( 'st', $url ) ), 'Dropbox' );
	}
	// A sub-folder's link (/scl/fo/KEY/HASH/name): Dropbox does not list it without signing in.
	if ( preg_match( '#/scl/fo/[a-z0-9]+/[\w-]+/[^?]#i', $url ) ) {
		return new WP_Error( 'tawhed_xfer', 'المجلدات الفرعية في Dropbox لا تُفتح من هنا: افتح المجلد الفرعي في Dropbox، وانسخ رابط مشاركته هو (زر «مشاركة» ← «نسخ الرابط»)، وضعه هنا.', array( 'status' => 400 ) );
	}
	$hop = tawhed_xfer_hops( $url, 'dropbox.com' );
	if ( is_wp_error( $hop ) ) {
		return $hop;
	}
	list( , $jar, $page ) = $hop;
	$csrf  = $jar['__Host-js_csrf'] ?? '';
	$title = preg_match( '#<title>([^<]*)</title>#', (string) wp_remote_retrieve_body( $page ), $t ) ? trim( preg_replace( array( '/^\s*Dropbox\s*-\s*/i', '/\s*-\s*(Simplify your life|Dropbox)\s*$/i' ), '', html_entity_decode( $t[1], ENT_QUOTES, 'UTF-8' ) ) ) : '';
	if ( '' === $csrf ) {
		return new WP_Error( 'tawhed_xfer', 'تعذّر فتح مجلد Dropbox (تأكد أن رابطه مشارك للعموم)', array( 'status' => 400 ) );
	}
	$items   = array();
	$dirs    = array();
	$voucher = '';
	for ( $page_n = 0; $page_n < 30; $page_n++ ) {
		$res = wp_safe_remote_post(
			'https://www.dropbox.com/list_shared_link_folder_entries',
			array(
				'timeout' => 30,
				'headers' => array( 'User-Agent' => TAWHED_XFER_UA, 'Cookie' => tawhed_xfer_cookie( $jar ) ),
				'body'    => array_filter(
					array(
						't'           => $csrf,
						'link_key'    => $m[1],
						'secure_hash' => $m[2],
						'rlkey'       => (string) ( wp_parse_args( (string) wp_parse_url( $url, PHP_URL_QUERY ) )['rlkey'] ?? '' ),
						'sub_path'    => '',
						'link_type'   => 's',
						'voucher'     => $voucher,
					),
					fn( $v, $k ) => '' !== $v || 'sub_path' === $k,
					ARRAY_FILTER_USE_BOTH
				),
			)
		);
		$j = is_wp_error( $res ) ? null : json_decode( (string) wp_remote_retrieve_body( $res ), true );
		if ( ! is_array( $j ) || ! isset( $j['entries'] ) ) {
			return $items || $dirs ? array( 'Dropbox', $title, $items, $dirs ) : new WP_Error( 'tawhed_xfer', 'تعذّر قراءة محتوى مجلد Dropbox', array( 'status' => 502 ) );
		}
		foreach ( (array) $j['entries'] as $e ) {
			$href = (string) ( $e['href'] ?? '' );
			$name = (string) ( $e['filename'] ?? '' );
			if ( '' === $href || '' === $name ) {
				continue;
			}
			if ( ! empty( $e['is_dir'] ) ) {
				$dirs[] = array( 'name' => $name, 'url' => $href );
			} else {
				$items[] = array( 'name' => tawhed_safe_name( $name ), 'url' => $dl( $href ), 'size' => isset( $e['bytes'] ) ? (int) $e['bytes'] : null );
			}
		}
		$voucher = (string) ( $j['next_request_voucher'] ?? '' );
		if ( empty( $j['has_more_entries'] ) || '' === $voucher ) {
			break;
		}
	}
	return array( 'Dropbox', $title, $items, $dirs );
}

/**
 * OneDrive (1drv.ms, onedrive.live.com) and OneDrive for Business / SharePoint: the link is opened once (it gives a
 * cookie), then the share's own API answers with the file — or the folder's files — and their download addresses.
 * Those addresses expire after about an hour: the screen reads the folder again when one does (tawhed_xfer_expired).
 * A sub-folder is opened by its id: the link then ends with «#tawhed-item=ID».
 */
function tawhed_xfer_src_onedrive( $url ) {
	$sp = (bool) preg_match( '#^https?://[\w.-]+\.sharepoint\.com/#i', $url );
	if ( ! $sp && ! tawhed_xfer_host_is( $url, '1drv.ms' ) && ! tawhed_xfer_host_is( $url, 'onedrive.live.com' ) ) {
		return null;
	}
	$item = preg_match( '/#tawhed-item=([\w!.-]+)$/', $url, $im ) ? $im[1] : '';
	$link = preg_replace( '/#.*$/', '', $url );
	$hop  = tawhed_xfer_hops( $link, $sp ? 'sharepoint.com' : 'live.com' );
	if ( is_wp_error( $hop ) ) {
		return $hop;
	}
	list( $final, $jar ) = $hop;
	$host  = $sp || preg_match( '#^https?://([\w.-]+\.sharepoint\.com)/#i', $final, $hm ) ? (string) wp_parse_url( isset( $hm[1] ) ? $final : $link, PHP_URL_HOST ) : 'onedrive.live.com';
	$share = 'u!' . rtrim( strtr( base64_encode( $link ), '+/', '-_' ), '=' );
	$api   = 'https://' . $host . '/_api/v2.0/shares/' . $share . '/driveItem' . ( '' !== $item ? '/items/' . rawurlencode( $item ) : '' );
	$res   = tawhed_xfer_get( $api, array( 'headers' => array( 'Accept' => 'application/json', 'Cookie' => tawhed_xfer_cookie( $jar ) ) ) );
	$j     = is_wp_error( $res ) ? null : json_decode( (string) wp_remote_retrieve_body( $res ), true );
	if ( ! is_array( $j ) || empty( $j['name'] ) ) {
		return new WP_Error( 'tawhed_xfer', 'تعذّر فتح رابط OneDrive (تأكد أن مشاركته «أي شخص لديه الرابط»)', array( 'status' => 400 ) );
	}
	$items = array();
	$dirs  = array();
	$add   = function ( $x ) use ( &$items, &$dirs, $link ) {
		if ( isset( $x['folder'] ) ) {
			$dirs[] = array( 'name' => (string) $x['name'], 'url' => $link . '#tawhed-item=' . (string) ( $x['id'] ?? '' ) );
		} elseif ( ! empty( $x['@content.downloadUrl'] ) ) {
			$items[] = array( 'name' => tawhed_safe_name( (string) $x['name'] ), 'url' => (string) $x['@content.downloadUrl'], 'size' => isset( $x['size'] ) ? (int) $x['size'] : null );
		}
	};
	if ( isset( $j['folder'] ) ) {
		// A folder's files: asked apart (asking a file's children is an error), page after page (@odata.nextLink).
		$next = $api . '/children?$top=500';
		for ( $p = 0; $p < 20 && $next; $p++ ) {
			$c    = json_decode( (string) wp_remote_retrieve_body( tawhed_xfer_get( $next, array( 'headers' => array( 'Accept' => 'application/json', 'Cookie' => tawhed_xfer_cookie( $jar ) ) ) ) ), true );
			foreach ( (array) ( $c['value'] ?? array() ) as $x ) {
				$add( $x );
			}
			$next = isset( $c['@odata.nextLink'] ) && tawhed_xfer_host_is( (string) $c['@odata.nextLink'], (string) wp_parse_url( $api, PHP_URL_HOST ) ) ? (string) $c['@odata.nextLink'] : '';
		}
	} else {
		$add( $j );
	}
	return array( 'OneDrive', (string) $j['name'], $items, $dirs );
}

/** MediaFire: a file page (its download address is read from it when the file is moved) or a folder (its public API). */
function tawhed_xfer_src_mediafire( $url ) {
	if ( ! tawhed_xfer_host_is( $url, 'mediafire.com' ) ) {
		return null;
	}
	$api = fn( $what, $q ) => json_decode( (string) wp_remote_retrieve_body( tawhed_xfer_get( 'https://www.mediafire.com/api/1.5/' . $what . '.php?response_format=json&' . $q ) ), true );
	if ( preg_match( '#/file/([a-z0-9]+)#i', $url, $m ) ) {
		$i = $api( 'file/get_info', 'quick_key=' . $m[1] )['response']['file_info'] ?? null;
		if ( ! $i ) {
			return new WP_Error( 'tawhed_xfer', 'تعذّر فتح ملف MediaFire', array( 'status' => 400 ) );
		}
		return array( 'MediaFire', (string) $i['filename'], array( array( 'name' => tawhed_safe_name( (string) $i['filename'] ), 'url' => 'https://www.mediafire.com/file/' . $m[1] . '/file', 'size' => (int) $i['size'] ) ), array() );
	}
	if ( ! preg_match( '#/folder/([a-z0-9]+)#i', $url, $m ) ) {
		return tawhed_xfer_src_direct( $url, 'MediaFire' );
	}
	$info  = $api( 'folder/get_info', 'folder_key=' . $m[1] )['response']['folder_info'] ?? array();
	$items = array();
	$dirs  = array();
	foreach ( array( 'files', 'folders' ) as $type ) {
		for ( $chunk = 1; $chunk <= 40; $chunk++ ) {
			$c = $api( 'folder/get_content', 'folder_key=' . $m[1] . '&content_type=' . $type . '&chunk=' . $chunk )['response']['folder_content'] ?? null;
			if ( ! $c ) {
				break;
			}
			foreach ( (array) ( $c['files'] ?? array() ) as $x ) {
				if ( empty( $x['password_protected'] ) || 'no' === $x['password_protected'] ) {
					$items[] = array( 'name' => tawhed_safe_name( (string) $x['filename'] ), 'url' => 'https://www.mediafire.com/file/' . $x['quickkey'] . '/file', 'size' => (int) $x['size'] );
				}
			}
			foreach ( (array) ( $c['folders'] ?? array() ) as $x ) {
				$dirs[] = array( 'name' => (string) $x['name'], 'url' => 'https://www.mediafire.com/folder/' . $x['folderkey'] );
			}
			if ( 'yes' !== ( $c['more_chunks'] ?? '' ) ) {
				break;
			}
		}
	}
	if ( ! $items && ! $dirs && ! $info ) {
		return new WP_Error( 'tawhed_xfer', 'تعذّر فتح مجلد MediaFire', array( 'status' => 400 ) );
	}
	return array( 'MediaFire', (string) ( $info['name'] ?? '' ), $items, $dirs );
}

/** archive.org: an item's original files (not the copies the site makes of them). */
function tawhed_xfer_src_archive( $url ) {
	if ( ! tawhed_xfer_host_is( $url, 'archive.org' ) || ! preg_match( '#/(?:details|download)/([\w.@-]+)(?:/(.+))?#', (string) wp_parse_url( $url, PHP_URL_PATH ), $m ) ) {
		return null;
	}
	if ( ! empty( $m[2] ) && false !== strpos( $m[2], '.' ) ) { // a link to one file of the item
		return tawhed_xfer_src_direct( 'https://archive.org/download/' . $m[1] . '/' . $m[2], 'archive.org' );
	}
	$j = json_decode( (string) wp_remote_retrieve_body( tawhed_xfer_get( 'https://archive.org/metadata/' . $m[1], array( 'limit_response_size' => 16 * MB_IN_BYTES ) ) ), true );
	if ( ! is_array( $j ) || empty( $j['files'] ) ) {
		return new WP_Error( 'tawhed_xfer', 'تعذّر فتح هذا العنصر في archive.org', array( 'status' => 400 ) );
	}
	if ( 'true' === (string) ( $j['metadata']['access-restricted-item'] ?? '' ) ) {
		return new WP_Error( 'tawhed_xfer', 'هذا العنصر في archive.org مقيّد (لا يُنزَّل إلا بتسجيل الدخول)', array( 'status' => 400 ) );
	}
	$items = array();
	foreach ( $j['files'] as $f ) {
		if ( 'original' !== ( $f['source'] ?? '' ) || empty( $f['name'] ) || 0 === strpos( basename( (string) $f['name'] ), '__ia_' ) ) {
			continue;
		}
		$items[] = array( 'name' => tawhed_safe_name( basename( (string) $f['name'] ) ), 'url' => 'https://archive.org/download/' . $m[1] . '/' . implode( '/', array_map( 'rawurlencode', explode( '/', (string) $f['name'] ) ) ), 'size' => isset( $f['size'] ) ? (int) $f['size'] : null );
	}
	$title = $j['metadata']['title'] ?? $m[1];
	return array( 'archive.org', is_array( $title ) ? (string) reset( $title ) : (string) $title, $items, array() );
}

/* ------------------------------------------------------------------ one piece */

/** A piece written into a file of this hosting at its place (the gathering of a file for a server that refuses appending). */
function tawhed_xfer_local_write( $src, $dst, $offset ) {
	$out = @fopen( $dst, 'cb' ); // phpcs:ignore WordPress.WP.AlternativeFunctions,WordPress.PHP.NoSilencedErrors
	$in  = @fopen( $src, 'rb' ); // phpcs:ignore WordPress.WP.AlternativeFunctions,WordPress.PHP.NoSilencedErrors
	if ( ! $out || ! $in ) {
		return false;
	}
	$ok = 0 === fseek( $out, (int) $offset ) && false !== stream_copy_to_stream( $in, $out ) && fflush( $out ) && ftruncate( $out, ftell( $out ) );
	fclose( $in ); // phpcs:ignore WordPress.WP.AlternativeFunctions
	fclose( $out ); // phpcs:ignore WordPress.WP.AlternativeFunctions
	return $ok;
}

/** The account's folder, opened with the password sent along (FTP), and allowed to receive files. */
function tawhed_xfer_fs( WP_REST_Request $req ) {
	$root = (string) $req['root'];
	if ( ! tawhed_files_can( $root, 'change' ) ) {
		return new WP_Error( 'tawhed_xfer', 'ليس لك الكتابة في هذا الحساب', array( 'status' => 403 ) );
	}
	if ( tawhed_rel_hidden( (string) $req['folder'] ) ) {
		return new WP_Error( 'tawhed_xfer', 'المجلدات المخفية لا يُنقل إليها', array( 'status' => 403 ) );
	}
	return Tawhed_Files_FS::open( $root, tawhed_ftp_pass( $req ) );
}

function tawhed_xfer_piece( WP_REST_Request $req ) {
	$url    = trim( (string) $req['url'] );
	$name   = tawhed_safe_name( (string) $req['name'] );
	$folder = tawhed_safe_rel( (string) $req['folder'] );
	$offset = max( 0, (int) $req['offset'] );
	$want   = (int) $req['total']; // the source's size as listed (-1 unknown)
	$piece  = max( MB_IN_BYTES, min( 32 * MB_IN_BYTES, (int) $req['piece'] ?: TAWHED_XFER_PIECE ) );
	if ( ! tawhed_xfer_url_ok( $url ) ) {
		return new WP_Error( 'tawhed_xfer', 'رابط المصدر غير صالح', array( 'status' => 400 ) );
	}
	if ( '' === $name || '.' === $name[0] || ! tawhed_account_ext_ok( $name ) ) {
		return new WP_Error( 'tawhed_xfer', 'هذا النوع من الملفات لا يُنقل (المسموح: الصوتيات والمرئيات والصور والمستندات والملفات المضغوطة)', array( 'status' => 400 ) );
	}
	$fs = tawhed_xfer_fs( $req );
	if ( is_wp_error( $fs ) ) {
		return $fs;
	}
	if ( function_exists( 'set_time_limit' ) ) {
		@set_time_limit( 300 ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
	}
	$join = fn( $n ) => ( '' !== $folder ? $folder . '/' : '' ) . $n;
	// The start: a file of that name already there with the same size is the same file (nothing to do); another one
	// with that name keeps it, and this one takes «name-1», «name-2» …
	if ( 0 === $offset ) {
		$have = $fs->size( $join( $name ) );
		// A file of that name is there and the source's size is not known yet (the move began before the list's sizes
		// were read): the source is asked, so the same file is not taken twice («name-1»).
		if ( $have >= 0 && $want <= 0 ) {
			list( $pok, , $psize ) = tawhed_xfer_probe( $url );
			$want                  = $pok && $psize > 0 ? $psize : $want;
		}
		if ( $have >= 0 && $want > 0 && $have === $want ) {
			return rest_ensure_response( array( 'skipped' => true, 'name' => $name, 'size' => $have, 'url' => $fs->url( $join( $name ) ) ) );
		}
		if ( $have >= 0 ) {
			$stem = pathinfo( $name, PATHINFO_FILENAME );
			$ext  = pathinfo( $name, PATHINFO_EXTENSION );
			for ( $i = 1; $i < 500 && $fs->exists( $join( $name ) ); $i++ ) {
				$name = $stem . '-' . $i . ( '' !== $ext ? '.' . $ext : '' );
			}
		}
	}
	// The unfinished file: hidden («.name.tawhed-part»), or — on a server that refuses names starting with a dot (owner's
	// report, 11 Dec 2026) — visible («name.tawhed-part»); whichever is already there is the one going on.
	$hidden = $join( '.' . $name . '.tawhed-part' );
	$plain  = $join( $name . '.tawhed-part' );
	$part   = $hidden;
	// A server that refuses adding to a file (REST/APPE: «Append/Restart not permitted», owner's report, 11 Dec 2026):
	// the pieces are gathered on this hosting, and the whole file goes up in one upload at the end (remembered per account).
	$root   = (string) $req['root'];
	$gather = $fs->is_remote() && ! empty( ( (array) get_option( 'tawhed_xfer_noappend', array() ) )[ $root ] );
	$local  = tawhed_upload_tmp_dir() . '/xfer-' . md5( $root . '|' . $join( $name ) ) . '.part';
	if ( $gather ) {
		clearstatcache();
		$sofar = file_exists( $local ) ? (int) filesize( $local ) : -1;
	} else {
		$sofar = $fs->size( $hidden );
		if ( $sofar < 0 ) {
			$vs = $fs->size( $plain );
			if ( $vs >= 0 ) {
				$part  = $plain;
				$sofar = $vs;
			}
		}
	}
	if ( $offset > 0 && $sofar !== $offset ) {
		// The destination knows best where the file stands (a piece written but its answer lost, or a resumed transfer).
		$sofar = max( 0, $sofar );
		if ( $want > 0 && $sofar > $want ) {
			$sofar = 0;
		}
		return rest_ensure_response( array( 'offset' => $sofar, 'total' => $want, 'name' => $name, 'resync' => true ) );
	}
	if ( 0 === $offset && $sofar > 0 && ( $want <= 0 || $sofar < $want ) ) {
		return rest_ensure_response( array( 'offset' => $sofar, 'total' => $want, 'name' => $name, 'resync' => true ) ); // continues an earlier attempt
	}

	// The piece: to a temporary file of this hosting, never more than one piece at a time.
	if ( ! function_exists( 'wp_tempnam' ) ) {
		require_once ABSPATH . 'wp-admin/includes/file.php';
	}
	$tmp  = wp_tempnam( 'tawhed-xfer' );
	register_shutdown_function( fn() => file_exists( $tmp ) && @unlink( $tmp ) ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
	$free = function_exists( 'disk_free_space' ) ? @disk_free_space( dirname( $tmp ) ) : false; // phpcs:ignore WordPress.PHP.NoSilencedErrors
	if ( false !== $free && $free < $piece + 8 * MB_IN_BYTES ) {
		wp_delete_file( $tmp );
		return new WP_Error( 'tawhed_xfer', 'لا توجد مساحة كافية على الاستضافة حتى لقطعة واحدة (' . size_format( $piece ) . ')', array( 'status' => 507 ) );
	}
	if ( $gather && 0 === $offset && $want > 0 ) {
		$lfree = function_exists( 'disk_free_space' ) ? @disk_free_space( dirname( $local ) ) : false; // phpcs:ignore WordPress.PHP.NoSilencedErrors
		if ( false !== $lfree && $lfree < $want + $piece + 16 * MB_IN_BYTES ) {
			wp_delete_file( $tmp );
			return new WP_Error( 'tawhed_xfer', 'الخادم المقصود لا يقبل الرفع على أجزاء، فيُجمع الملف على الاستضافة أولًا، ولا توجد عليها مساحة تكفي هذا الملف (' . size_format( $want ) . ')', array( 'status' => 507 ) );
		}
	}
	$res = tawhed_xfer_get(
		tawhed_xfer_direct( $url ),
		array(
			'timeout'             => 180,
			'stream'              => true,
			'filename'            => $tmp,
			'limit_response_size' => $piece,
			'headers'             => array( 'Range' => 'bytes=' . $offset . '-' . ( $offset + $piece - 1 ) ),
		)
	);
	$fail = function ( $msg, $status = 502 ) use ( $tmp ) {
		wp_delete_file( $tmp );
		return new WP_Error( 'tawhed_xfer', $msg, array( 'status' => $status ) );
	};
	if ( is_wp_error( $res ) ) {
		return $fail( 'انقطع التنزيل من المصدر: ' . $res->get_error_message() );
	}
	$code = (int) wp_remote_retrieve_response_code( $res );
	$type = strtolower( (string) wp_remote_retrieve_header( $res, 'content-type' ) );
	if ( false !== strpos( $type, 'text/html' ) ) {
		return $fail( 'المصدر أرسل صفحة بدل الملف (قد يكون غير مشارك، أو تجاوز حد التنزيل اليومي)', 400 );
	}
	clearstatcache();
	$got   = (int) @filesize( $tmp ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
	$total = $want;
	if ( 206 === $code ) {
		if ( ! preg_match( '#bytes\s+(\d+)-\d+/(\d+)#', (string) wp_remote_retrieve_header( $res, 'content-range' ), $cr ) || (int) $cr[1] !== $offset ) {
			return $fail( 'المصدر أرسل جزءًا غير المطلوب' );
		}
		$total = (int) $cr[2];
	} elseif ( 200 === $code ) {
		// The whole file from its start: fine when it fits in one piece; a bigger one cannot be taken in pieces.
		$len = wp_remote_retrieve_header( $res, 'content-length' );
		if ( $offset > 0 || ( '' !== $len && (int) $len > $got ) || $got >= $piece ) {
			return $fail( 'هذا المصدر لا يسمح بالتنزيل على أجزاء، والملف أكبر من أن يُنقل دفعة واحدة', 400 );
		}
		$total = $got;
	} else {
		// A link that expires (OneDrive, MediaFire): the screen reads the folder again and goes on from the same place.
		if ( in_array( $code, array( 401, 403, 410 ), true ) && preg_match( '#microsoftpersonalcontent\.com|sharepoint\.com|mediafire\.com|dropboxusercontent\.com#i', $url ) ) {
			wp_delete_file( $tmp );
			delete_transient( 'tawhed_xfer_mf_' . md5( $url ) );
			return new WP_Error( 'tawhed_xfer_expired', 'انتهت صلاحية رابط التنزيل', array( 'status' => 409 ) );
		}
		return $fail( 403 === $code || 401 === $code ? 'المصدر رفض التنزيل (الملف غير مشارك للعموم)' : 'المصدر ردّ بالرمز ' . $code );
	}
	if ( $got <= 0 ) {
		return $fail( 'لم يصل شيء من المصدر' );
	}
	if ( $gather ) {
		if ( ! tawhed_xfer_local_write( $tmp, $local, $offset ) ) {
			return $fail( 'تعذّرت الكتابة المؤقتة على الاستضافة (قد تكون مساحتها ممتلئة)', 507 );
		}
	} elseif ( ! $fs->write_at( $tmp, $part, $offset ) ) {
		$why = $fs->write_error;
		// Not a refusal to add: a full disk here, or a connection cut in the middle. What is there stays, and it is tried again.
		if ( $offset > 0 && ( ! $fs->is_remote() || $fs->size( $part ) !== $offset ) ) {
			return $fail( 'تعذّرت الكتابة: ' . ( $why ?: 'سبب غير معروف' ), 500 );
		}
		if ( $offset > 0 ) {
			// The server refuses adding to a file: from now on this account's files are gathered here first; this file
			// starts again (its first piece, on the server, goes).
			$flags          = (array) get_option( 'tawhed_xfer_noappend', array() );
			$flags[ $root ] = 1;
			update_option( 'tawhed_xfer_noappend', $flags, false );
			$fs->remove( $part );
			wp_delete_file( $tmp );
			return rest_ensure_response( array( 'offset' => 0, 'total' => $total, 'name' => $name, 'resync' => true, 'gather' => true ) );
		}
		// A hidden name refused: once more under a visible one.
		if ( $part === $hidden && false === strpos( $why, 'المجلد' ) && $fs->write_at( $tmp, $plain, 0 ) ) {
			$part = $plain;
		} else {
			return $fail( 'تعذّرت الكتابة في المجلد المقصود: ' . ( $fs->write_error ?: $why ?: 'سبب غير معروف' ), 500 );
		}
	}
	wp_delete_file( $tmp );
	$now = $offset + $got;
	if ( $now < $total ) {
		return rest_ensure_response( array( 'offset' => $now, 'total' => $total, 'name' => $name ) );
	}
	// Gathered whole on this hosting: checked, then up in one upload, then its copy here goes.
	if ( $gather ) {
		clearstatcache();
		if ( (int) @filesize( $local ) !== $total ) { // phpcs:ignore WordPress.PHP.NoSilencedErrors
			wp_delete_file( $local );
			return new WP_Error( 'tawhed_xfer', 'اكتمل التنزيل لكن حجمه غير حجم المصدر. أعد نقل الملف.', array( 'status' => 500 ) );
		}
		if ( ! $fs->write_at( $local, $hidden, 0 ) ) {
			if ( ! $fs->write_at( $local, $plain, 0 ) ) {
				$why = $fs->write_error;
				wp_delete_file( $local );
				return new WP_Error( 'tawhed_xfer', 'تعذّر رفع الملف إلى المجلد المقصود: ' . ( $why ?: 'سبب غير معروف' ), array( 'status' => 500 ) );
			}
			$part = $plain;
		} else {
			$part = $hidden;
		}
		wp_delete_file( $local );
	}
	// Done: the size in the destination must be the source's before the file takes its name.
	$size = $fs->size( $part );
	if ( $size !== $total ) {
		$fs->remove( $part );
		return new WP_Error( 'tawhed_xfer', 'اكتمل النقل لكن الحجم في الوجهة (' . size_format( max( 0, $size ) ) . ') غير حجم المصدر (' . size_format( $total ) . '). أعد نقل الملف.', array( 'status' => 500 ) );
	}
	if ( $fs->exists( $join( $name ) ) ) { // made meanwhile by someone else: this one steps aside
		$stem = pathinfo( $name, PATHINFO_FILENAME );
		$ext  = pathinfo( $name, PATHINFO_EXTENSION );
		for ( $i = 1; $i < 500 && $fs->exists( $join( $name ) ); $i++ ) {
			$name = $stem . '-' . $i . ( '' !== $ext ? '.' . $ext : '' );
		}
	}
	error_clear_last();
	if ( ! $fs->rename( $part, $join( $name ) ) ) {
		$e = error_get_last();
		return new WP_Error( 'tawhed_xfer', 'اكتمل النقل وتعذّرت تسمية الملف باسمه' . ( $e ? ': ' . preg_replace( '/^\w+\(\):\s*/', '', (string) $e['message'] ) : '' ), array( 'status' => 500 ) );
	}
	return rest_ensure_response( array( 'done' => true, 'name' => $name, 'size' => $size, 'url' => $fs->url( $join( $name ) ) ) );
}

/* ------------------------------------------------------------------ REST */

add_action(
	'rest_api_init',
	function () {
		$admin = fn() => current_user_can( 'manage_options' );
		register_rest_route(
			'tawhed/v1',
			'/transfer/resolve',
			array(
				'methods'             => 'POST',
				'permission_callback' => $admin,
				'callback'            => function ( WP_REST_Request $req ) {
					$r = tawhed_xfer_resolve( (string) $req['url'] );
					if ( is_wp_error( $r ) ) {
						return $r;
					}
					list( $source, $title, $items, $folders ) = $r;
					$items = array_values( array_filter( $items, fn( $x ) => '' !== $x['name'] ) );
					foreach ( $items as &$x ) {
						$x['ok'] = tawhed_account_ext_ok( $x['name'] ); // shown, but not offered, when its kind is not accepted
					}
					unset( $x );
					return rest_ensure_response( array( 'source' => $source, 'title' => sanitize_text_field( $title ), 'items' => array_slice( $items, 0, 3000 ), 'folders' => array_slice( $folders, 0, 500 ) ) );
				},
			)
		);
		register_rest_route(
			'tawhed/v1',
			'/transfer/probe',
			array(
				'methods'             => 'POST',
				'permission_callback' => $admin,
				'callback'            => function ( WP_REST_Request $req ) {
					$out = array();
					foreach ( array_slice( (array) $req['urls'], 0, 8 ) as $u ) {
						$u = (string) $u;
						if ( ! tawhed_xfer_url_ok( $u ) ) {
							continue;
						}
						list( $ok, $name, $total, $ranges, $err ) = tawhed_xfer_probe( $u );
						$out[] = array( 'url' => $u, 'ok' => $ok, 'name' => $name, 'size' => $total, 'ranges' => $ranges, 'error' => $err );
					}
					return rest_ensure_response( array( 'items' => $out ) );
				},
			)
		);
		register_rest_route(
			'tawhed/v1',
			'/transfer/piece',
			array(
				'methods'             => 'POST',
				'permission_callback' => $admin,
				'callback'            => 'tawhed_xfer_piece',
			)
		);
	}
);

/* ------------------------------------------------------------------ the dashboard screen («نقل الملفات») */

function tawhed_manage_data_transfer() {
	return array(
		'accounts'    => array_map( fn( $a ) => array( 'id' => $a['id'], 'name' => $a['name'], 'kind' => $a['kind'] ), tawhed_file_accounts() ),
		'ftp'         => function_exists( 'ftp_connect' ),
		'accountsUrl' => tawhed_manage_url( 'accounts' ),
	);
}
