<?php
/**
 * The site's colour. The public pages have one colour to choose, as in the original theme: --accent (style.css works
 * every other step out from it). The inner pages (gm_pages_palette_css()) and the dashboard's screens take theirs from the
 * same one.
 *
 * Saved in the option tawhed_palette: { main }. Until it is saved: the colour of the original's Customizer, then its green.
 */

defined( 'ABSPATH' ) || exit;

// ---- colour arithmetic -------------------------------------------------------------------------------------------
function tawhed_hex_rgb( $hex ) {
	$h = ltrim( (string) $hex, '#' );
	return array( hexdec( substr( $h, 0, 2 ) ), hexdec( substr( $h, 2, 2 ) ), hexdec( substr( $h, 4, 2 ) ) );
}
function tawhed_rgb_hex( $rgb ) {
	return sprintf( '#%02X%02X%02X', ...array_map( fn( $v ) => max( 0, min( 255, (int) round( $v ) ) ), $rgb ) );
}
/** $a moved toward $b by $t (0 … 1). */
function tawhed_mix( $a, $b, $t ) {
	$x = tawhed_hex_rgb( $a );
	$y = tawhed_hex_rgb( $b );
	return tawhed_rgb_hex( array( $x[0] + ( $y[0] - $x[0] ) * $t, $x[1] + ( $y[1] - $x[1] ) * $t, $x[2] + ( $y[2] - $x[2] ) * $t ) );
}
function tawhed_luminance( $hex ) {
	$c = array_map(
		function ( $v ) {
			$v /= 255;
			return $v <= 0.03928 ? $v / 12.92 : ( ( $v + 0.055 ) / 1.055 ) ** 2.4;
		},
		tawhed_hex_rgb( $hex )
	);
	return 0.2126 * $c[0] + 0.7152 * $c[1] + 0.0722 * $c[2];
}
function tawhed_contrast( $a, $b ) {
	$x = tawhed_luminance( $a );
	$y = tawhed_luminance( $b );
	return ( max( $x, $y ) + 0.05 ) / ( min( $x, $y ) + 0.05 );
}
/** A colour darkened step by step until white text on it, and it on $bg, both reach 4.5:1. */
function tawhed_readable( $hex, $bg ) {
	for ( $i = 0; $i < 40 && ( tawhed_contrast( '#FFFFFF', $hex ) < 4.5 || tawhed_contrast( $hex, $bg ) < 4.5 ); $i++ ) {
		$hex = tawhed_mix( $hex, '#000000', 0.05 );
	}
	return $hex;
}
function tawhed_valid_hex( $v ) {
	return is_string( $v ) && preg_match( '/^#[0-9A-Fa-f]{6}$/', $v ) ? strtoupper( $v ) : '';
}

const GM_ACCENT = '#1B4D3E';
const GM_PAPER  = '#F5EEDC'; // the page's background (style.css --bg)

/** The site's colour, #RRGGBB. */
function tawhed_accent() {
	$saved = (array) get_option( 'tawhed_palette', array() );
	return tawhed_valid_hex( $saved['main'] ?? '' ) ?: ( tawhed_valid_hex( sanitize_hex_color( (string) gm_old_mod( 'accent' ) ) ) ?: GM_ACCENT );
}

/** The colours the dashboard's variables are worked out from. */
function tawhed_get_palette() {
	return array( 'main' => tawhed_readable( tawhed_accent(), '#FAF7F0' ), 'second' => tawhed_readable( tawhed_accent(), '#FAF7F0' ), 'gold' => '#C9A24A', 'bgColor' => '#FAF7F0' );
}

/** Every colour variable of the dashboard's screens, worked out from the palette. */
function tawhed_palette_vars( $p = null ) {
	$p    = $p ?: tawhed_get_palette();
	$m    = $p['main'];
	$s    = $p['second'];
	$g    = $p['gold'];
	$bg   = $p['bgColor'];
	$k    = '#000000';
	$w    = '#FFFFFF';
	$rgb  = fn( $hex ) => implode( ',', tawhed_hex_rgb( $hex ) );
	$vars = array(
		'burgundy'    => $m,
		'burgundy-l'  => tawhed_mix( $m, $w, 0.12 ),
		'burgundy-d'  => tawhed_mix( $m, $k, 0.26 ),
		'deep'        => tawhed_mix( $m, $k, 0.52 ),
		'deep-2'      => tawhed_mix( $m, $k, 0.66 ),
		'deep-3'      => tawhed_mix( $m, $k, 0.79 ),
		'hdr-a'       => tawhed_mix( $m, $k, 0.15 ),
		'hdr-b'       => tawhed_mix( $s, $k, 0.35 ),
		'ft-a'        => $m,
		'ft-b'        => $s,
		'green'       => $s,
		'green-l'     => tawhed_mix( $s, $w, 0.12 ),
		'green-d'     => tawhed_mix( $s, $k, 0.26 ),
		'green-t'     => tawhed_mix( $s, $w, 0.9 ),
		'gold'        => $g,
		'gold-l'      => tawhed_mix( $g, $w, 0.3 ),
		'gold-d'      => tawhed_mix( $g, $k, 0.47 ),
		'gold-t'      => tawhed_mix( $g, $w, 0.55 ),
		'gold-p'      => tawhed_mix( $g, $w, 0.85 ),
		'cream'       => $bg,
		'cream-l'     => tawhed_mix( $bg, $w, 0.4 ),
		'sand'        => tawhed_mix( $bg, $g, 0.1 ),
		'line'        => tawhed_mix( $bg, '#7A6A4A', 0.14 ),
	);
	$vars += array(
		'burgundy-rgb' => $rgb( $m ),
		'deep-rgb'     => $rgb( $vars['deep'] ),
		'night-rgb'    => $rgb( tawhed_mix( $m, $k, 0.84 ) ),
		'tint-p-rgb'   => $rgb( tawhed_mix( $m, $k, 0.6 ) ),
		'tint-s-rgb'   => $rgb( tawhed_mix( $s, $k, 0.6 ) ),
		'gold-rgb'     => $rgb( $g ),
		'gold-l-rgb'   => $rgb( $vars['gold-l'] ),
		'gold-t-rgb'   => $rgb( $vars['gold-t'] ),
		'green-rgb'    => $rgb( $s ),
	);
	return $vars;
}

/** The variables as one CSS rule. */
function tawhed_palette_css( $p = null ) {
	$out = '';
	foreach ( tawhed_palette_vars( $p ) as $k => $v ) {
		$out .= "--{$k}:{$v};";
	}
	return ':root{' . $out . '}';
}

/**
 * The inner pages' colours: the engine's variables from the site's own look (style.css), so that they and the home page
 * read as one site: its colour, a darker step of it where the engine has its second one, its gold, paper, lines and ink.
 */
function gm_pages_palette_css() {
	$m = tawhed_readable( tawhed_accent(), GM_PAPER );
	$v = tawhed_palette_vars( array( 'main' => $m, 'second' => tawhed_mix( $m, '#000000', 0.22 ), 'gold' => '#C9A24A', 'bgColor' => GM_PAPER ) );
	$v = array(
		'line'  => '#DDD0B0',
		'sand'  => '#EFE4CA',
		'ink'   => '#2B2218',
		'ink-2' => '#6B5F4E',
	) + $v;
	$out = '';
	foreach ( $v as $k => $c ) {
		$out .= "--{$k}:{$c};";
	}
	return ':root{' . $out . '}';
}

/** The colour of the phone's status bar in the installed app, and of the app's splash screen. */
function tawhed_app_color() {
	return tawhed_accent();
}
function tawhed_app_background() {
	return GM_PAPER;
}

// The dashboard too: the theme's screens set their own --burgundy, --green, --gold … on body.tawhed-shell and .tve;
// the same selectors, printed after their stylesheets, give them the site's colours.
add_action(
	'admin_head',
	function () {
		echo '<style id="tawhed-palette">' . str_replace( ':root{', ':root,body.tawhed-shell,.tve,.tve-modal{', tawhed_palette_css() ) . '</style>' . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput -- colours checked as #RRGGBB
	},
	99
);

