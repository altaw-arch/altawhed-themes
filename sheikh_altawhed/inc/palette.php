<?php
/**
 * The site's colours (sheikh_altawhed): each sheikh's site has its own.
 *
 * A palette is three colours chosen by hand: the main colour (where موقع التوحيد has its burgundy), the second (its
 * green) and the gold. Every other colour of the site is worked out from them: the header and footer gradients, the
 * darker and lighter steps, the pale tints, and the page background (its own choice: from the main colour, or one of
 * three off-whites). They reach the site as CSS variables (--burgundy, --green, --gold, --cream …): the theme's
 * stylesheets read only those, each with موقع التوحيد's value as fallback, so nothing breaks where they are missing.
 *
 * Saved in the option tawhed_palette: { key, main, second, gold, bg }.
 */

defined( 'ABSPATH' ) || exit;

/** The ready palettes: key => [name, main, second, gold]. Each was checked for contrast (4.5:1 or more). */
function tawhed_palettes() {
	return array(
		'green'     => array( 'أخضر', '#1D6B3C', '#7A4B1F', '#C9A24A' ),
		'green-dk'  => array( 'أخضر داكن', '#14532D', '#1F5E66', '#C9A24A' ),
		'emerald'   => array( 'زمردي', '#0F5E4C', '#7A4B1F', '#C9A24A' ),
		'teal'      => array( 'فيروزي', '#0B6670', '#1F5E3A', '#D1A54A' ),
		'navy'      => array( 'كحلي', '#1E3A6E', '#2A6670', '#C9A24A' ),
		'sea'       => array( 'أزرق بحري', '#0D4F7A', '#1F6B5A', '#D1A54A' ),
		'honey'     => array( 'بني عسلي', '#6E4320', '#2D5E4A', '#CFA24A' ),
		'violet'    => array( 'بنفسجي', '#4E2A6E', '#1F5E66', '#C9A24A' ),
		'olive'     => array( 'زيتوني', '#4A5A1E', '#7A3E1F', '#C9A24A' ),
		'charcoal'  => array( 'فحمي', '#2F3B47', '#7A4B1F', '#C9A24A' ),
		'burgundy'  => array( 'عنابي', '#7A1F1F', '#1F6B45', '#C9A24A' ),
	);
}

/** The page backgrounds: key => [name, colour or '' (worked out from the main colour)]. */
function tawhed_backgrounds() {
	return array(
		'tinted' => array( 'من لون الموقع', '' ),
		'cream'  => array( 'أوف وايت كريمي', '#FAF7F0' ),
		'ivory'  => array( 'أوف وايت عاجي', '#FBFAF5' ),
		'grey'   => array( 'أوف وايت رمادي', '#F7F7F5' ),
	);
}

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

/**
 * The saved palette, made safe: { key, main, second, gold, bg, adjusted }. A ready palette is taken as it is; a custom
 * one («custom») is darkened where needed for contrast (adjusted = true says so).
 */
function tawhed_get_palette() {
	$saved = (array) get_option( 'tawhed_palette', array() );
	// A preview for the site's manager (the identity screen opens the site with ?tawhed_palette=teal&tawhed_bg=grey):
	// shown to them only, nothing saved.
	// phpcs:disable WordPress.Security.NonceVerification
	if ( isset( $_GET['tawhed_palette'] ) && is_user_logged_in() && current_user_can( 'manage_options' ) ) {
		$saved = array(
			'key'    => sanitize_key( wp_unslash( $_GET['tawhed_palette'] ) ),
			'main'   => tawhed_valid_hex( wp_unslash( $_GET['tawhed_main'] ?? '' ) ),
			'second' => tawhed_valid_hex( wp_unslash( $_GET['tawhed_second'] ?? '' ) ),
			'gold'   => tawhed_valid_hex( wp_unslash( $_GET['tawhed_gold'] ?? '' ) ),
			'bg'     => sanitize_key( wp_unslash( $_GET['tawhed_bg'] ?? ( $saved['bg'] ?? '' ) ) ),
		);
	}
	// phpcs:enable
	$all   = tawhed_palettes();
	$key   = (string) ( $saved['key'] ?? '' );
	$bgk   = isset( tawhed_backgrounds()[ $saved['bg'] ?? '' ] ) ? $saved['bg'] : 'cream';
	if ( 'custom' === $key && tawhed_valid_hex( $saved['main'] ?? '' ) ) {
		$main   = tawhed_valid_hex( $saved['main'] );
		$second = tawhed_valid_hex( $saved['second'] ?? '' ) ?: '#7A4B1F';
		$gold   = tawhed_valid_hex( $saved['gold'] ?? '' ) ?: '#C9A24A';
	} else {
		$key                    = isset( $all[ $key ] ) ? $key : 'burgundy'; // until a palette is chosen: موقع التوحيد's own
		list( , $main, $second, $gold ) = $all[ $key ];
	}
	$bg       = tawhed_backgrounds()[ $bgk ][1] ?: tawhed_mix( $main, '#FFFFFF', 0.955 );
	$m2       = tawhed_readable( $main, $bg );
	$s2       = tawhed_readable( $second, $bg );
	$adjusted = 'custom' === $key && ( $m2 !== $main || $s2 !== $second );
	return array( 'key' => $key, 'main' => $m2, 'second' => $s2, 'gold' => $gold, 'bg' => $bgk, 'bgColor' => $bg, 'adjusted' => $adjusted );
}

/** Every colour variable of the site, worked out from the palette. */
function tawhed_palette_vars( $p = null ) {
	$p    = $p ?: tawhed_get_palette();
	$m    = $p['main'];
	$s    = $p['second'];
	$g    = $p['gold'];
	$bg   = $p['bgColor'];
	$k    = '#000000';
	$w    = '#FFFFFF';
	$rgb  = fn( $hex ) => implode( ',', tawhed_hex_rgb( $hex ) );
	// موقع التوحيد keeps its own header and footer reds and greens (brighter than its burgundy and green).
	$own  = 'burgundy' === $p['key'];
	$vars = array(
		'burgundy'    => $m,
		'burgundy-l'  => tawhed_mix( $m, $w, 0.12 ),
		'burgundy-d'  => tawhed_mix( $m, $k, 0.26 ),
		'deep'        => tawhed_mix( $m, $k, 0.52 ),
		'deep-2'      => tawhed_mix( $m, $k, 0.66 ),
		'deep-3'      => tawhed_mix( $m, $k, 0.79 ),
		'hdr-a'       => $own ? '#6D0404' : tawhed_mix( $m, $k, 0.15 ),
		'hdr-b'       => $own ? '#004900' : tawhed_mix( $s, $k, 0.35 ),
		'ft-a'        => $own ? '#8B0000' : $m,
		'ft-b'        => $own ? '#007F29' : $s,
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
		'sand'        => $own && 'cream' === $p['bg'] ? '#F1ECDF' : tawhed_mix( $bg, $g, 0.1 ),
		'line'        => $own && 'cream' === $p['bg'] ? '#E7E0D0' : tawhed_mix( $bg, '#7A6A4A', 0.14 ),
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

/**
 * Names of their own for four of them (--p-sand …): the shared stylesheets ask for these where موقع التوحيد keeps a fixed
 * colour that is not its --sand, --line … (and its dark mode changes those); it does not set them, so its own colour stays.
 * And the few looks that are not the same in the two: a series' chip, the footer's icons, an article's category.
 */
function tawhed_palette_alias() {
	return '--p-sand:var(--sand);--p-line:var(--line);--p-cream:var(--cream);--p-burgundy-d:var(--burgundy-d);'
		. '--ser-bg:var(--burgundy);--ser-hb:var(--burgundy);--ser-hc:#fff;--ser-hf:brightness(.85);--ft-align:center;--ft-s1:0;--art-cat-h:rgb(var(--night-rgb));';
}

/** The variables as one CSS rule. */
function tawhed_palette_css( $p = null ) {
	$out = '';
	foreach ( tawhed_palette_vars( $p ) as $k => $v ) {
		$out .= "--{$k}:{$v};";
	}
	return ':root{' . $out . tawhed_palette_alias() . '}';
}

/** The colour of the phone's status bar in the installed app, and of the app's splash screen. */
function tawhed_app_color() {
	return (string) apply_filters( 'tawhed_app_color', tawhed_palette_vars()['burgundy-d'] );
}
function tawhed_app_background() {
	return (string) apply_filters( 'tawhed_app_background', tawhed_palette_vars()['deep-2'] );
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

// On every page, after the theme's stylesheets (ui.css is printed at 999).
add_action(
	'wp_head',
	function () {
		echo '<style id="tawhed-palette">' . tawhed_palette_css() . '</style>' . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput -- colours checked as #RRGGBB
	},
	1000
);
