<?php
// Test helper (never in the theme): errors to /gmlog, the theme by query/cookie, seeding.
set_error_handler( function ( $no, $msg, $file, $line ) {
	if ( ! ( error_reporting() & $no ) ) { return false; }
	@file_put_contents( '/gmlog/php.log', date( 'H:i:s' ) . " [$no] $msg @ " . str_replace( '/wordpress/', '', $file ) . ":$line  " . ( $_SERVER['REQUEST_URI'] ?? '' ) . "\n", FILE_APPEND );
	return false;
} );
add_filter( 'xx', '__return_true' );
register_shutdown_function( function () {
	$e = error_get_last();
	if ( $e && in_array( $e['type'], array( 1, 4, 16, 64, 256 ), true ) ) { @file_put_contents( '/gmlog/php.log', "FATAL {$e['message']} @ {$e['file']}:{$e['line']}  " . ( $_SERVER['REQUEST_URI'] ?? '' ) . "\n", FILE_APPEND ); }
} );
add_filter( 'pre_http_request', fn( $r, $a, $u ) => false !== strpos( $u, '127.0.0.1' ) ? $r : new WP_Error( 'off', 'offline test' ), 10, 3 );
add_action( 'init', function () {
	if ( empty( $_GET['gmcmd'] ) ) { return; }
	require_once ABSPATH . 'wp-admin/includes/image.php';
	require_once ABSPATH . 'wp-admin/includes/admin.php';
	header( 'Content-Type: application/json' );
	$c = $_GET['gmcmd'];
	if ( 'php' === $c ) { echo wp_json_encode( eval( file_get_contents( '/gmlog/' . sanitize_key( $_GET['f'] ?? 'run' ) . '.php' ) ), JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT ); }
	exit;
}, 999 );
