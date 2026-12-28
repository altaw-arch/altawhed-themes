<?php
/**
 * «تحميل» downloads the file at once, never opens it in the browser (the owner's request).
 *
 * Browsers obey the download attribute only for a file on the site's own address. A file elsewhere (the magazine on
 * ansarelsonna.com, or altawhed.net seen from a copy of the site) was opened in the browser instead. Such a link now
 * goes through /?tawhed_dl=<file address>: the file must be one of the site's items (never any address), the server
 * fetches it once and keeps it a week in uploads/tawhed-cache/dl/, and the visitor downloads that copy from the site
 * itself (the same address, so the download attribute works). Every later download is a plain file from the disk.
 */

defined( 'ABSPATH' ) || exit;

/** The link for «تحميل»: the file itself when it is on this site, else through the site. */
function tawhed_download_url( $url ) {
	$url = (string) $url;
	if ( '' === $url ) {
		return '';
	}
	$here = wp_parse_url( home_url(), PHP_URL_HOST );
	$host = wp_parse_url( $url, PHP_URL_HOST );
	if ( ! $host || strtolower( $host ) === strtolower( (string) $here ) ) {
		return $url;
	}
	return add_query_arg( 'tawhed_dl', rawurlencode( $url ), home_url( '/' ) );
}

// The same rule for the page scripts (audio rows, attachments): window.TawhedDL(url).
add_action(
	'wp_enqueue_scripts',
	function () {
		$js = 'window.TawhedDL=function(u){if(!u)return u;try{var x=new URL(u,location.href);if(x.host===location.host)return u;}catch(e){return u;}return ' . wp_json_encode( home_url( '/' ) ) . '+"?tawhed_dl="+encodeURIComponent(u);};';
		wp_add_inline_script( 'tawhed-links', $js, 'before' );
	},
	20
);

add_filter( 'query_vars', fn( $v ) => array_merge( $v, array( 'tawhed_dl' ) ) );

add_action(
	'template_redirect',
	function () {
		$url = (string) get_query_var( 'tawhed_dl' );
		if ( '' === $url ) {
			return;
		}
		// The address may come as written in the database or percent-encoded (as the site's data gives it): both are tried.
		$forms = array_values( array_unique( array( $url, rawurldecode( $url ) ) ) );
		$url   = '';
		$ext   = strtolower( pathinfo( (string) wp_parse_url( $forms[0], PHP_URL_PATH ), PATHINFO_EXTENSION ) );
		$ext   = strtolower( rawurldecode( $ext ) );
		$ok    = preg_match( '#^https?://#i', $forms[0] ) && in_array( $ext, array( 'pdf', 'mp3', 'm4a', 'aac', 'ogg', 'opus', 'wav', 'mp4', 'webm', 'mov', 'doc', 'docx', 'zip', 'rar' ), true );
		$up  = wp_upload_dir();
		$dir = trailingslashit( $up['basedir'] ) . 'tawhed-cache/dl';
		$at  = function ( $u ) use ( $dir, $up, $ext ) {
			$name = sanitize_file_name( rawurldecode( wp_basename( (string) wp_parse_url( $u, PHP_URL_PATH ) ) ) );
			$name = str_replace( '.', '_', (string) pathinfo( $name, PATHINFO_FILENAME ) );
			$name = ( '' !== $name ? $name : 'file' ) . '.' . $ext; // the extension checked above, always
			$sub  = substr( md5( $u ), 0, 12 );
			return array( "$dir/$sub/$name", trailingslashit( $up['baseurl'] ) . "tawhed-cache/dl/$sub/" . rawurlencode( $name ) );
		};
		// A copy kept this week was checked when it was made: it is sent without asking the database again (unless its
		// item has since been made «قراءة فقط»).
		$ro = $ok && tawhed_dl_read_only( $forms );
		if ( $ro ) {
			// Made «قراءة فقط» after a copy was kept: the copy goes too, it was public at its own address (security review).
			foreach ( $forms as $f ) {
				wp_delete_file( $at( $f )[0] );
			}
		}
		if ( $ok && ! $ro ) {
			foreach ( $forms as $f ) {
				list( $p, $l ) = $at( $f );
				if ( is_file( $p ) && filemtime( $p ) >= time() - WEEK_IN_SECONDS ) {
					wp_safe_redirect( $l, 302 );
					exit;
				}
			}
		}
		// Only a file that one of the site's published items points at (its media or one of its attachments).
		// Not the file of a book marked «قراءة فقط» while it is «غير كاملة» (security review, 12 Dec 2026: only its button was hidden).
		global $wpdb;
		if ( $ok ) {
			$types = array_map( fn( $s ) => $s['type'], array_values( tawhed_sections() ) );
			$in    = implode( ',', array_fill( 0, count( $types ), '%s' ) );
			foreach ( $forms as $f ) {
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQLPlaceholders
				if ( $wpdb->get_var( $wpdb->prepare( "SELECT 1 FROM {$wpdb->postmeta} m JOIN {$wpdb->posts} p ON p.ID = m.post_id WHERE p.post_status = 'publish' AND p.post_password = '' AND p.post_type IN ($in) AND NOT EXISTS ( SELECT 1 FROM {$wpdb->postmeta} r WHERE r.post_id = p.ID AND r.meta_key = 'tawhed_preview_ro' AND r.meta_value = '1' AND EXISTS ( SELECT 1 FROM {$wpdb->postmeta} v WHERE v.post_id = p.ID AND v.meta_key = 'tawhed_preview' AND v.meta_value = '1' ) ) AND ( ( m.meta_key IN ('tawhed_media_url','tawhed_alt_url') AND m.meta_value = %s ) OR ( m.meta_key = 'tawhed_attachments' AND m.meta_value LIKE %s ) ) LIMIT 1", array_merge( $types, array( $f, '%' . $wpdb->esc_like( '"' . $f . '"' ) . '%' ) ) ) ) ) {
					$url = $f;
					break;
				}
			}
			$ok = '' !== $url;
		}
		if ( ! $ok ) {
			status_header( 404 );
			nocache_headers();
			exit( 'الملف غير موجود' );
		}
		list( $path, $link ) = $at( $url );
		if ( ! is_file( $path ) || filemtime( $path ) < time() - WEEK_IN_SECONDS ) {
			// Another visitor's request is already fetching this file: this one gets the file itself, so a popular
			// new file is fetched once, not once per visitor.
			foreach ( (array) glob( $path . '.*.tmp' ) as $busy ) {
				if ( $busy && is_file( $busy ) && filemtime( $busy ) > time() - 180 ) {
					wp_redirect( tawhed_safe_url( $url ) ); // phpcs:ignore WordPress.Security.SafeRedirect -- the item's own file
					exit;
				}
			}
			// The other host failed in the last ten minutes: the file itself, without trying again on every click.
			if ( is_file( $path . '.fail' ) && filemtime( $path . '.fail' ) > time() - 600 ) {
				wp_redirect( tawhed_safe_url( $url ) ); // phpcs:ignore WordPress.Security.SafeRedirect -- the item's own file
				exit;
			}
			if ( ! wp_mkdir_p( dirname( $path ) ) ) {
				wp_redirect( tawhed_safe_url( $url ) ); // phpcs:ignore WordPress.Security.SafeRedirect -- the item's own file
				exit;
			}
			// Limits on fetching (security review, 10 Dec 2026): each fetch can take a worker for two minutes and bring in up to
			// 300 MB, so a stream of requests for files not kept yet could tie the server up. At most 3 fetches at once for the
			// whole site, 6 an hour from one visitor and 60 an hour in all; past that the visitor gets the file itself.
			$busy_all = 0;
			foreach ( (array) glob( $dir . '/*/*.tmp' ) as $t ) {
				if ( $t && filemtime( $t ) > time() - 180 ) {
					$busy_all++;
				}
			}
			if ( $busy_all >= 3 || ( function_exists( 'tawhed_rate_ok' ) && ! tawhed_rate_ok( 'dl', 6, 60, HOUR_IN_SECONDS ) ) ) {
				wp_redirect( tawhed_safe_url( $url ) ); // phpcs:ignore WordPress.Security.SafeRedirect -- the item's own file
				exit;
			}
			// Fetched once, straight to the disk (not through memory), with a time limit and a size limit.
			$tmp = $path . '.' . wp_generate_password( 6, false ) . '.tmp';
			$res = wp_safe_remote_get( tawhed_safe_url( $url ), array( 'timeout' => 120, 'redirection' => 3, 'stream' => true, 'filename' => $tmp, 'limit_response_size' => 300 * MB_IN_BYTES ) );
			// A copy is kept only when it is whole: as long as the host said, and not cut at the size limit.
			$size = file_exists( $tmp ) ? (int) filesize( $tmp ) : 0;
			$want = is_wp_error( $res ) ? 0 : (int) wp_remote_retrieve_header( $res, 'content-length' );
			$whole = $size > 0 && ( $want ? $size === $want : $size < 300 * MB_IN_BYTES );
			// A web page is never the file: some hosts answer a missing file with their home page and «200» (ansarelsonna.com
			// does: a «soft 404»), which was kept here as the file and downloaded by every visitor for a week.
			$page = ! is_wp_error( $res ) && ( false !== stripos( (string) wp_remote_retrieve_header( $res, 'content-type' ), 'text/html' )
				|| preg_match( '/^(?:\xEF\xBB\xBF)?\s*(<!doctype|<html|<head|<body)/i', file_exists( $tmp ) ? (string) file_get_contents( $tmp, false, null, 0, 256 ) : '' ) );
			if ( is_wp_error( $res ) || 200 !== (int) wp_remote_retrieve_response_code( $res ) || $page || ! $whole || ! @rename( $tmp, $path ) ) { // phpcs:ignore WordPress.PHP.NoSilencedErrors
				if ( file_exists( $tmp ) ) {
					wp_delete_file( $tmp );
				}
				touch( $path . '.fail' );
				wp_redirect( tawhed_safe_url( $url ) ); // phpcs:ignore WordPress.Security.SafeRedirect -- could not keep a copy: the file itself
				exit;
			}
			// The folder downloads instead of opening (Apache), and copies older than a week go now and then.
			if ( ! file_exists( "$dir/.htaccess" ) || false === strpos( (string) file_get_contents( "$dir/.htaccess" ), 'engine off' ) ) { // phpcs:ignore WordPress.WP.AlternativeFunctions
				// Downloads only: scripts and pages are refused here (and the kept copies are always named with an allowed extension).
				file_put_contents( "$dir/.htaccess", "<IfModule mod_headers.c>\nHeader set Content-Disposition attachment\nHeader set X-Content-Type-Options nosniff\n</IfModule>\nOptions -Indexes\n<FilesMatch \"\.(php\d?|phtml|phar|pht|s?html?|svgz?|js|cgi|pl|py)$\">\n<IfModule mod_authz_core.c>\nRequire all denied\n</IfModule>\n<IfModule !mod_authz_core.c>\nDeny from all\n</IfModule>\n</FilesMatch>\n# engine off\n" ); // phpcs:ignore WordPress.WP.AlternativeFunctions
			}
			if ( 1 === wp_rand( 1, 20 ) ) {
				foreach ( (array) glob( "$dir/*/*" ) as $old ) {
					if ( $old && is_file( $old ) && filemtime( $old ) < time() - WEEK_IN_SECONDS ) {
						wp_delete_file( $old );
					}
				}
			}
			// 0.6.8: never more than 1 GB of copies in all (a full hosting disk stops every upload, the theme's
			// included): the oldest go first until 800 MB are left.
			$all   = array();
			$total = 0;
			foreach ( (array) glob( "$dir/*/*" ) as $f ) {
				if ( $f && is_file( $f ) ) {
					$all[ $f ] = (int) filemtime( $f );
					$total    += (int) filesize( $f );
				}
			}
			if ( $total > GB_IN_BYTES ) {
				asort( $all );
				foreach ( array_keys( $all ) as $f ) {
					if ( $total <= 800 * MB_IN_BYTES ) {
						break;
					}
					if ( $f !== $path ) {
						$total -= (int) filesize( $f );
						wp_delete_file( $f );
					}
				}
			}
		}
		wp_safe_redirect( $link, 302 );
		exit;
	},
	1
);

/** Whether one of these addresses is the file of a book now marked «غير كاملة» and «قراءة فقط» (no download for it). */
function tawhed_dl_read_only( $forms ) {
	global $wpdb;
	foreach ( (array) $forms as $f ) {
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		if ( $wpdb->get_var( $wpdb->prepare( "SELECT 1 FROM {$wpdb->postmeta} m JOIN {$wpdb->postmeta} r ON r.post_id = m.post_id AND r.meta_key = 'tawhed_preview_ro' AND r.meta_value = '1' JOIN {$wpdb->postmeta} v ON v.post_id = m.post_id AND v.meta_key = 'tawhed_preview' AND v.meta_value = '1' WHERE m.meta_key = 'tawhed_media_url' AND m.meta_value = %s LIMIT 1", $f ) ) ) {
			return true;
		}
	}
	return false;
}
