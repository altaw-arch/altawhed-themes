<?php
/**
 * Faster pages on Apache (checked on altawhed.net, 8 Dec 2026: no compression and no browser caching were sent).
 * A marked block in the site's root .htaccess, the way WordPress writes its own rules (insert_with_markers):
 * - compression (gzip) of pages, styles, scripts and data files;
 * - browser caching: styles and scripts a month (the theme's carry ?ver=, its data files a hash in their names, so a
 *   change is a new address), fonts a year; pictures a day only: «استبدال» in the files screen keeps a picture's address,
 *   so a replaced picture reaches every visitor within a day (owner's choice).
 * Each part is inside <IfModule>: a server without that module ignores it. Written once per theme version, only when the
 * file is writable; removed when another theme is activated.
 */

defined( 'ABSPATH' ) || exit;

define( 'TAWHED_SPEED_MARKER', ( tawhed_one() ? 'sheikh_altawhed' : 'Altawhed_Bilbese' ) . ' speed' ); // the name already in the sites' .htaccess

function tawhed_speed_rules() {
	return array(
		'<IfModule mod_deflate.c>',
		'	AddOutputFilterByType DEFLATE text/html text/plain text/css text/xml text/javascript application/javascript application/x-javascript application/json application/xml application/rss+xml image/svg+xml font/ttf font/otf',
		'</IfModule>',
		'<IfModule mod_expires.c>',
		'	ExpiresActive On',
		'	ExpiresByType text/css "access plus 1 month"',
		'	ExpiresByType text/javascript "access plus 1 month"',
		'	ExpiresByType application/javascript "access plus 1 month"',
		'	ExpiresByType application/x-javascript "access plus 1 month"',
		'	ExpiresByType image/jpeg "access plus 1 day"',
		'	ExpiresByType image/png "access plus 1 day"',
		'	ExpiresByType image/webp "access plus 1 day"',
		'	ExpiresByType image/gif "access plus 1 day"',
		'	ExpiresByType image/svg+xml "access plus 1 day"',
		'	ExpiresByType image/x-icon "access plus 1 day"',
		'	ExpiresByType font/woff2 "access plus 1 year"',
		'	ExpiresByType font/woff "access plus 1 year"',
		'	ExpiresByType font/ttf "access plus 1 year"',
		'</IfModule>',
	);
}

/** The root .htaccess, when this is Apache and the file can be written; '' otherwise. */
function tawhed_speed_file() {
	global $is_apache;
	if ( ! $is_apache ) {
		return '';
	}
	require_once ABSPATH . 'wp-admin/includes/file.php';
	require_once ABSPATH . 'wp-admin/includes/misc.php';
	$file = get_home_path() . '.htaccess';
	return ( file_exists( $file ) ? wp_is_writable( $file ) : wp_is_writable( dirname( $file ) ) ) ? $file : '';
}

add_action(
	'admin_init',
	function () {
		if ( get_option( 'tawhed_speed_rules' ) === TAWHED_VERSION || ! current_user_can( 'manage_options' ) ) {
			return;
		}
		update_option( 'tawhed_speed_rules', TAWHED_VERSION, false ); // tried once per version, written or not
		$file = tawhed_speed_file();
		if ( $file ) {
			insert_with_markers( $file, TAWHED_SPEED_MARKER, tawhed_speed_rules() );
		}
	}
);

add_action(
	'switch_theme',
	function () {
		$file = tawhed_speed_file();
		if ( $file && file_exists( $file ) ) {
			insert_with_markers( $file, TAWHED_SPEED_MARKER, array() );
		}
		delete_option( 'tawhed_speed_rules' );
	}
);
