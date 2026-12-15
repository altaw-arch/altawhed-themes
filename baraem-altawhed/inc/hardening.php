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
