<?php
/**
 * Security hardening (audit of Dec 2026).
 * - Names that reach the site's scripts (sheikh names, book authors) never carry quotes or angle brackets, so they
 *   cannot break out of an HTML attribute where the scripts print them.
 * - Only editors and above (manage_categories) can create sheikhs and series; contributors and authors still choose
 *   among the existing ones.
 * - Password-protected items: their page shows WordPress's password form instead of the content.
 * - Visitors cannot list the site's user accounts (REST /wp/v2/users, ?author=N).
 */

defined( 'ABSPATH' ) || exit;

/** A name made safe for any HTML context the scripts may put it in: quotes become typographic ones, brackets go. */
function tawhed_clean_name( $v ) {
	return trim( str_replace( array( '"', '`', '<', '>' ), array( '”', '', '', '' ), (string) $v ) );
}

/** sanitize_callback for free-text name fields (tawhed_author). */
function tawhed_sanitize_name( $v ) {
	return tawhed_clean_name( sanitize_text_field( (string) $v ) );
}

// New sheikh / series terms: editors and above only, and never a name with quotes or brackets.
add_filter(
	'pre_insert_term',
	function ( $term, $taxonomy ) {
		if ( ! in_array( $taxonomy, array( 'tawhed_sheikh', 'tawhed_series' ), true ) || is_wp_error( $term ) ) {
			return $term;
		}
		if ( is_user_logged_in() && ! current_user_can( 'manage_categories' ) ) {
			return new WP_Error( 'tawhed_term_cap', 'لا تملك صلاحية إضافة شيخ أو سلسلة جديدة؛ اختر من الموجود.' );
		}
		return tawhed_clean_name( $term );
	},
	10,
	2
);
add_filter(
	'wp_update_term_data',
	function ( $data, $term_id, $taxonomy ) {
		if ( in_array( $taxonomy, array( 'tawhed_sheikh', 'tawhed_series' ), true ) && isset( $data['name'] ) ) {
			$data['name'] = tawhed_clean_name( $data['name'] );
		}
		return $data;
	},
	10,
	3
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

// No user listing for visitors.
add_filter(
	'rest_endpoints',
	function ( $endpoints ) {
		if ( ! is_user_logged_in() ) {
			unset( $endpoints['/wp/v2/users'], $endpoints['/wp/v2/users/(?P<id>[\d]+)'] );
		}
		return $endpoints;
	}
);
add_action(
	'template_redirect',
	function () {
		if ( ! is_user_logged_in() && ( is_author() || isset( $_GET['author'] ) ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			wp_safe_redirect( home_url( '/' ), 301 );
			exit;
		}
	},
	1
);

/** A YouTube video id, or '' (it is printed into styles and attributes by the site's scripts). */
function tawhed_safe_yt( $v ) {
	$v = trim( (string) $v );
	return preg_match( '/^[A-Za-z0-9_-]{6,20}$/', $v ) ? $v : '';
}

// Password-protected items: their media and files are not given out through WordPress's own REST answers either
// (the theme's meta fields are public there), unless to someone editing them.
add_action(
	'rest_api_init',
	function () {
		if ( ! function_exists( 'tawhed_sections' ) ) {
			return;
		}
		foreach ( tawhed_sections() as $s ) {
			add_filter(
				'rest_prepare_' . $s['type'],
				function ( $res, $post, $req ) {
					if ( 'edit' !== $req['context'] && post_password_required( $post ) && $res instanceof WP_REST_Response ) {
						$d = $res->get_data();
						unset( $d['meta'], $d['tawhed_thumb'] );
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

// No user names in the sitemaps or in embeds either.
add_filter( 'wp_sitemaps_add_provider', fn( $provider, $name ) => 'users' === $name ? false : $provider, 10, 2 );
add_filter(
	'oembed_response_data',
	function ( $data ) {
		unset( $data['author_name'], $data['author_url'] );
		return $data;
	}
);

/*
 * Requests to other sites (security review, 10 Dec 2026). WordPress's «safe» requests (wp_safe_remote_*, download_url: the
 * download copies, the PDF reader, the durations, the pictures, the importer) refuse the private networks 10/8, 172.16/12
 * and 192.168/16, but not 169.254/16 (a cloud server's metadata service, with its keys) nor IPv6 private ranges, and a
 * redirect is checked the same way. Here every address such a request goes to, and every redirect, must be public.
 */
function tawhed_host_is_public( $url ) {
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
	$GLOBALS['tawhed_pin'][ $host ] = $v4 ? $v4[0] : '';
	return true;
}
// A checked request goes to the address that was checked, not to a second answer of the name server.
add_action(
	'http_api_curl',
	function ( $handle, $r, $url ) {
		if ( empty( $GLOBALS['tawhed_safe_request'] ) || ! defined( 'CURLOPT_RESOLVE' ) ) {
			return;
		}
		$p    = wp_parse_url( $url );
		$host = strtolower( trim( (string) ( $p['host'] ?? '' ), '[]' ) );
		$ip   = $GLOBALS['tawhed_pin'][ $host ] ?? '';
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
		if ( ! tawhed_host_is_public( $url ) ) {
			return new WP_Error( 'http_request_not_executed', 'عنوان غير مسموح.' );
		}
		$GLOBALS['tawhed_safe_request'] = true; // its redirects are checked below
		return $pre;
	},
	10,
	3
);
add_action( 'http_api_debug', function () { $GLOBALS['tawhed_safe_request'] = false; } );
add_action(
	'requests-requests.before_redirect',
	function ( $location ) {
		if ( ! empty( $GLOBALS['tawhed_safe_request'] ) && ! tawhed_host_is_public( $location ) ) {
			$GLOBALS['tawhed_safe_request'] = false;
			$ex = class_exists( '\WpOrg\Requests\Exception' ) ? '\WpOrg\Requests\Exception' : 'Requests_Exception';
			throw new $ex( 'A redirect to a private address.', 'tawhed_private_redirect' );
		}
	}
);
