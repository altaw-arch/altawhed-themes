<?php
/**
 * What the public site tells a stranger, kept to what it needs:
 * - the editors' user names (the login name of the site's administrator was readable at /wp/v2/users and ?author=1,
 *   half of what a password-guessing attack needs), from the REST API, author pages, oEmbed and the login errors;
 * - WordPress's version (in a <meta> and in every core file's ?ver=), which points to known weaknesses of a version;
 * - and a few browser protections in the response headers.
 *
 * @package Baraem
 */

defined( 'ABSPATH' ) || exit;

// ---------- User names ----------

// The users' list and pages in the REST API: only for someone logged in (the block editor's author list keeps working).
add_filter(
	'rest_endpoints',
	function ( $endpoints ) {
		if ( ! is_user_logged_in() ) {
			foreach ( array_keys( $endpoints ) as $route ) {
				if ( 0 === strpos( $route, '/wp/v2/users' ) ) {
					unset( $endpoints[ $route ] );
				}
			}
		}
		return $endpoints;
	}
);

// Author pages (?author=1 → the login name in the address): the site has none for visitors; they go to the home page.
add_action(
	'template_redirect',
	function () {
		if ( is_author() && ! is_user_logged_in() ) {
			wp_safe_redirect( home_url( '/' ), 301 );
			exit;
		}
	},
	1
);

// The embed card of a page (oEmbed) names its author: the site's name instead.
add_filter(
	'oembed_response_data',
	function ( $data ) {
		$data['author_name'] = get_bloginfo( 'name' );
		$data['author_url']  = home_url( '/' );
		return $data;
	}
);

// One message for a wrong name and a wrong password: «the password for the user X is wrong» confirmed that X exists.
add_filter(
	'login_errors',
	function ( $error ) {
		global $errors;
		$codes = is_wp_error( $errors ) ? $errors->get_error_codes() : array();
		if ( array_intersect( $codes, array( 'invalid_username', 'invalid_email', 'incorrect_password' ) ) ) {
			return '<strong>خطأ:</strong> اسم المستخدم أو كلمة المرور غير صحيحة.';
		}
		return $error;
	}
);

// ---------- WordPress's version ----------

remove_action( 'wp_head', 'wp_generator' );
add_filter( 'the_generator', '__return_empty_string' );

// Core files keep a ?ver= that changes with each update (so browsers still fetch the new file), but not the version itself.
foreach ( array( 'script_loader_src', 'style_loader_src' ) as $baraem_hook ) {
	add_filter(
		$baraem_hook,
		function ( $src ) {
			$ver = (string) $GLOBALS['wp_version'];
			if ( false !== strpos( (string) $src, 'ver=' . $ver ) ) {
				$src = add_query_arg( 'ver', substr( wp_hash( 'v' . $ver ), 0, 8 ), $src );
			}
			return $src;
		},
		99
	);
}

// ---------- Browser protections ----------

add_action(
	'send_headers',
	function () {
		if ( headers_sent() ) {
			return;
		}
		header( 'X-Content-Type-Options: nosniff' );          // a file is only what its type says
		header( 'X-Frame-Options: SAMEORIGIN' );              // no other site shows these pages inside a frame
		// The page's address only (not its path) to other sites. The Google Drive key is limited to this site's address,
		// which this still sends: never set it to no-referrer, or Drive episodes fall back to Drive's player.
		header( 'Referrer-Policy: strict-origin-when-cross-origin' );
		header( 'Permissions-Policy: camera=(), microphone=(), geolocation=(), payment=(), usb=()' );
	}
);

// A password-protected item: the password form, never its content (the theme's templates print the content directly).
add_action(
	'template_redirect',
	function () {
		if ( ! is_singular() || ! post_password_required() ) {
			return;
		}
		nocache_headers();
		get_header();
		echo '<main style="max-width:640px;margin:40px auto;padding:0 18px">' . get_the_password_form() . '</main>'; // phpcs:ignore WordPress.Security.EscapeOutput -- core form
		get_footer();
		exit;
	},
	5
);

// Password-protected items: their media and files are not given out through WordPress's own REST answers either
// (the theme's meta fields are public there), unless to someone editing them.
add_action(
	'rest_api_init',
	function () {
		if ( ! function_exists( 'baraem_sections' ) ) {
			return;
		}
		foreach ( baraem_sections() as $s ) {
			add_filter(
				'rest_prepare_' . $s['type'],
				function ( $res, $post, $req ) {
					if ( 'edit' !== $req['context'] && post_password_required( $post ) && $res instanceof WP_REST_Response ) {
						$d = $res->get_data();
						unset( $d['meta'] );
						$res->set_data( $d );
					}
					return $res;
				},
				10,
				3
			);
		}
	},
	99
);

// No user names in the sitemaps.
add_filter( 'wp_sitemaps_add_provider', fn( $provider, $name ) => 'users' === $name ? false : $provider, 10, 2 );

/*
 * Requests to other sites (security review, 10 Dec 2026). WordPress's «safe» requests (wp_safe_remote_*, download_url: the
 * download copies, the PDF reader, the durations, the pictures, the importer) refuse the private networks 10/8, 172.16/12
 * and 192.168/16, but not 169.254/16 (a cloud server's metadata service, with its keys) nor IPv6 private ranges, and a
 * redirect is checked the same way. Here every address such a request goes to, and every redirect, must be public.
 */
function baraem_host_is_public( $url ) {
	$host = (string) wp_parse_url( $url, PHP_URL_HOST );
	if ( '' === $host ) {
		return false;
	}
	$host = strtolower( trim( $host, '[]' ) );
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
	if ( ! $ips ) {
		return true; // not resolved here: the request fails on its own
	}
	foreach ( $ips as $ip ) {
		$cgnat = preg_match( '/^100\.(6[4-9]|[7-9]\d|1[01]\d|12[0-7])\./', $ip ); // the shared range 100.64/10, inside some hosts
		if ( $cgnat || ! filter_var( $ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE ) ) {
			return false;
		}
	}
	// The address checked is the one used (below, http_api_curl): an IPv4 one when the host has it.
	$v4 = array_values( array_filter( $ips, fn( $ip ) => filter_var( $ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4 ) ) );
	$GLOBALS['baraem_pin'][ $host ] = $v4 ? $v4[0] : '';
	return true;
}
// A checked request goes to the address that was checked, not to a second answer of the name server.
add_action(
	'http_api_curl',
	function ( $handle, $r, $url ) {
		if ( empty( $GLOBALS['baraem_safe_request'] ) || ! defined( 'CURLOPT_RESOLVE' ) ) {
			return;
		}
		$p    = wp_parse_url( $url );
		$host = strtolower( trim( (string) ( $p['host'] ?? '' ), '[]' ) );
		$ip   = $GLOBALS['baraem_pin'][ $host ] ?? '';
		if ( '' !== $ip && ! filter_var( $host, FILTER_VALIDATE_IP ) ) {
			$port = (int) ( $p['port'] ?? ( 'http' === strtolower( (string) ( $p['scheme'] ?? '' ) ) ? 80 : 443 ) );
			curl_setopt( $handle, CURLOPT_RESOLVE, array( $host . ':' . $port . ':' . $ip ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		}
	},
	10,
	3
);
add_filter(
	'pre_http_request',
	function ( $pre, $args, $url ) {
		if ( false !== $pre || empty( $args['reject_unsafe_urls'] ) ) {
			return $pre;
		}
		if ( ! baraem_host_is_public( $url ) ) {
			return new WP_Error( 'http_request_not_executed', 'عنوان غير مسموح.' );
		}
		$GLOBALS['baraem_safe_request'] = true; // its redirects are checked below
		return $pre;
	},
	10,
	3
);
add_action( 'http_api_debug', function () { $GLOBALS['baraem_safe_request'] = false; } );
add_action(
	'requests-requests.before_redirect',
	function ( $location ) {
		if ( ! empty( $GLOBALS['baraem_safe_request'] ) && ! baraem_host_is_public( $location ) ) {
			$GLOBALS['baraem_safe_request'] = false;
			$ex = class_exists( '\WpOrg\Requests\Exception' ) ? '\WpOrg\Requests\Exception' : 'Requests_Exception';
			throw new $ex( 'A redirect to a private address.', 'baraem_private_redirect' );
		}
	}
);
