<?php
/**
 * «هوية الموقع» (Altawhed_Bilbese, owner 16 Dec 2026): the site's name and the line under it, the logo, the square icon,
 * the footer's rights line, the association's word («الجمعية»), the installed app's name and colours, and the picture
 * and description of shared links. Before this they were written in the templates; each default below is exactly what
 * was written there, so nothing changes on the site until the owner saves something else.
 *
 * Saved in:
 *   tawhed_brand   { name, sub, logo_id, logo, logo_named, copy, org, app_name, app_short, app_color, app_bg,
 *                    desc, share_img }
 *
 * The screen itself: «واجهة الموقع ← هوية الموقع» (assets/admin/manage-identity.js).
 */

defined( 'ABSPATH' ) || exit;

/** Every field's default: what the templates showed before. */
function tawhed_brand_defaults() {
	return array(
		'name'       => 'موقع التوحيد',
		'sub'        => 'بلبيس',
		'logo_id'    => 0,
		'logo'       => '',   // '' = the theme's drop mark
		'logo_named' => false, // does the logo picture hold the site's name? (then the name is not written beside it)
		'copy'       => 'جميع الحقوق محفوظة لموقع التوحيد (بلبيس)',
		'org'        => 'الجمعية', // «عن الجمعية», «أحد مشايخ الجمعية»
		'app_name'   => 'موقع التوحيد - بلبيس',
		'app_short'  => 'موقع التوحيد',
		'app_color'  => '#5A1414',
		'app_bg'     => '#2A0808',
		'desc'       => 'جمعية أنصار السنة المحمدية – بلبيس: مرئيات، وصوتيات، وتلاوات، وكتب، واستشارات، ومجلة التوحيد.',
		'share_img'  => '',   // '' = assets/site/share-default.jpg
		'icon_id'    => 0,    // the square icon (its own, not WordPress's site icon, which this theme hides)
		'app_desc'   => 'مرئيات وصوتيات وكتب ومقالات وتلاوات واستشارات جمعية أنصار السنة المحمدية ببلبيس',
		'c_main'     => '#7A1F1F', // the site's colours: burgundy, green, gold (the header and footer follow them)
		'c_second'   => '#1F6B45',
		'c_gold'     => '#C9A24A',
	);
}

/** The identity as saved, each empty field filled from its default. */
function tawhed_brand() {
	static $b = null;
	if ( null === $b ) {
		$d     = tawhed_brand_defaults();
		$saved = (array) get_option( 'tawhed_brand', array() );
		$b     = $d;
		foreach ( $d as $k => $v ) {
			if ( ! isset( $saved[ $k ] ) ) {
				continue;
			}
			if ( is_bool( $v ) ) {
				$b[ $k ] = (bool) $saved[ $k ];
			} elseif ( is_int( $v ) ) {
				$b[ $k ] = (int) $saved[ $k ];
			} elseif ( '' !== trim( (string) $saved[ $k ] ) || in_array( $k, array( 'logo', 'share_img', 'sub' ), true ) ) {
				$b[ $k ] = (string) $saved[ $k ];
			}
		}
	}
	return $b;
}

/** «عن الجمعية» (the about page's title, the footer button, the dashboard screen). */
function tawhed_about_label() {
	return 'عن ' . tawhed_brand()['org'];
}

/** The square icon chosen in «هوية الموقع» at $size px, else ''. */
function tawhed_square_icon( $size = 192 ) {
	$id = (int) tawhed_brand()['icon_id'];
	return $id && wp_attachment_is_image( $id ) ? (string) wp_get_attachment_image_url( $id, array( $size, $size ) ) : '';
}

/** The header's logo: the picture chosen, else the theme's drop mark. $cls is added to the element. */
function tawhed_logo_html( $cls = '' ) {
	$b = tawhed_brand();
	if ( '' !== $b['logo'] ) {
		return '<img class="logo-drop logo-img ' . esc_attr( $cls ) . '" src="' . esc_url( $b['logo'] ) . '" alt="" style="aspect-ratio:auto;width:auto;max-width:220px;background:none;object-fit:contain">';
	}
	return '<span class="logo-drop ' . esc_attr( $cls ) . '" aria-hidden="true"></span>';
}

/** The name and the line under it, as the header shows them (nothing when the logo picture holds the name). */
function tawhed_logo_text_html() {
	$b = tawhed_brand();
	if ( '' !== $b['logo'] && $b['logo_named'] ) {
		return '';
	}
	return '<div><div class="logo-name">' . esc_html( $b['name'] ) . '</div>' . ( '' !== $b['sub'] ? '<div class="logo-sub">' . esc_html( $b['sub'] ) . '</div>' : '' ) . '</div>';
}

/** «موقع التوحيد - بلبيس»: the name with its line, for labels and the media player. */
function tawhed_brand_full() {
	$b = tawhed_brand();
	return '' !== $b['sub'] ? $b['name'] . ' - ' . $b['sub'] : $b['name'];
}

function tawhed_valid_hex( $v ) {
	$v = strtoupper( trim( (string) $v ) );
	return preg_match( '/^#[0-9A-F]{6}$/', $v ) ? $v : '';
}

/** #RRGGBB mixed toward $b by $t (0..1). */
function tawhed_brand_mix( $a, $b, $t ) {
	$x = array_map( 'hexdec', str_split( ltrim( $a, '#' ), 2 ) );
	$y = array_map( 'hexdec', str_split( ltrim( $b, '#' ), 2 ) );
	$o = '#';
	foreach ( array( 0, 1, 2 ) as $i ) {
		$o .= sprintf( '%02X', (int) round( $x[ $i ] + ( $y[ $i ] - $x[ $i ] ) * $t ) );
	}
	return $o;
}

/**
 * The colours chosen, as CSS variables over the stylesheets' own (which keep the original values as fallbacks).
 * '' while they are the original ones: the site then stays exactly as it was.
 */
function tawhed_brand_colors_css() {
	$b = tawhed_brand();
	$d = tawhed_brand_defaults();
	if ( $b['c_main'] === $d['c_main'] && $b['c_second'] === $d['c_second'] && $b['c_gold'] === $d['c_gold'] ) {
		return '';
	}
	$m = $b['c_main'];
	$s = $b['c_second'];
	// html:root: above the :root that some page templates print in their own <style> (book, magazine, video).
	return 'html:root{--burgundy:' . $m . ';--burgundy-d:' . tawhed_brand_mix( $m, '#000000', 0.26 ) . ';--deep:' . tawhed_brand_mix( $m, '#000000', 0.52 )
		. ';--green:' . $s . ';--gold:' . $b['c_gold']
		. ';--grad:linear-gradient(232deg,' . tawhed_brand_mix( $m, '#000000', 0.15 ) . ' 0%,' . tawhed_brand_mix( $s, '#000000', 0.35 ) . ' 100%)'
		. ';--ft-grad:linear-gradient(230deg,' . $m . ' 0%,' . $s . ' 100%)}';
}

// After the stylesheets' own :root, on every public page (colours checked as #RRGGBB on saving).
add_action(
	'wp_head',
	function () {
		$css = tawhed_brand_colors_css();
		if ( '' !== $css ) {
			echo '<style id="tawhed-colors">' . $css . '</style>' . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput
		}
	},
	100
);

/*
 * What the shared files ask about the site's identity; a sheikh's site answers the same in inc/identity.php and palette.php.
 */
function tawhed_theme_mark() {
	return true; // the theme's own mark is this site's
}
function tawhed_site_desc() {
	return tawhed_brand()['desc'];
}
function tawhed_share_image() {
	return tawhed_brand()['share_img'] ?: TAWHED_URI . '/assets/site/share-default.jpg';
}
function tawhed_app_texts() {
	$b = tawhed_brand();
	return array( 'name' => $b['app_name'], 'short' => $b['app_short'], 'desc' => $b['app_desc'] );
}
function tawhed_app_color() {
	return tawhed_brand()['app_color'];
}
function tawhed_app_background() {
	return tawhed_brand()['app_bg'];
}
/** The colours of the app's «no connection» note and bar: the original ones exactly while the site's are the original. */
function tawhed_app_note() {
	$b = tawhed_brand();
	$d = tawhed_brand_defaults();
	$m = $b['c_main'];
	$g = $b['c_gold'];
	return array(
		'bg'   => $d['c_main'] === $m ? '#2A0808' : tawhed_brand_mix( $m, '#000000', 0.6 ),
		'tx'   => $d['c_gold'] === $g ? '#F3E6C4' : tawhed_brand_mix( $g, '#FFFFFF', 0.8 ),
		'sub'  => $d['c_gold'] === $g ? '#E9DFC4' : tawhed_brand_mix( $g, '#FFFFFF', 0.7 ),
		'gold' => $g,
	);
}
/** The mark in the dashboard's menu: [ address, is it the site's whole logo, on a light plate ]. */
function tawhed_shell_logo() {
	return array( tawhed_brand()['logo'] ?: ( tawhed_square_icon( 192 ) ?: TAWHED_URI . '/assets/site/logo-mark.png' ), false, false );
}
/** The pictures «هوية الموقع» uses: address => title («الوسائط»). */
function tawhed_identity_pictures() {
	$b = (array) get_option( 'tawhed_brand', array() );
	return array( (string) ( $b['share_img'] ?? '' ) => 'صورة المشاركة', (string) ( $b['logo'] ?? '' ) => 'شعار الموقع' );
}

/** The data the screen starts from. */
function tawhed_manage_data_identity() {
	return array(
		'brand'    => tawhed_brand(),
		'scheme'   => tawhed_get_site_settings()['scheme'] ?? 'auto',
		'defaults' => tawhed_brand_defaults(),
		'icon_id'  => (int) tawhed_brand()['icon_id'],
		'icon'     => tawhed_square_icon( 192 ),
		'mark'     => TAWHED_URI . '/assets/site/logo-mark.png',
		'share'    => TAWHED_URI . '/assets/site/share-default.jpg',
		'home'     => home_url( '/' ),
	);
}

add_action(
	'rest_api_init',
	function () {
		register_rest_route(
			'tawhed/v1',
			'/brand',
			array(
				'methods'             => 'POST',
				'permission_callback' => fn() => current_user_can( 'edit_theme_options' ),
				'callback'            => 'tawhed_brand_save',
			)
		);
	}
);

/** Saves the identity. An empty text field goes back to its default. */
function tawhed_brand_save( WP_REST_Request $r ) {
	$d   = tawhed_brand_defaults();
	$new = array();
	foreach ( array( 'name', 'sub', 'copy', 'org', 'app_name', 'app_short' ) as $k ) { // phpcs:ignore
		$new[ $k ] = sanitize_text_field( (string) $r[ $k ] );
	}
	$new['desc']       = sanitize_textarea_field( (string) $r['desc'] );
	$new['app_desc']   = sanitize_textarea_field( (string) $r['app_desc'] );
	$new['logo']       = esc_url_raw( (string) $r['logo'] );
	$new['logo_id']    = absint( $r['logo_id'] );
	$new['logo_named'] = (bool) $r['logo_named'];
	$new['share_img']  = esc_url_raw( (string) $r['share_img'] );
	foreach ( array( 'app_color', 'app_bg', 'c_main', 'c_second', 'c_gold' ) as $k ) {
		$new[ $k ] = tawhed_valid_hex( $r[ $k ] ) ?: $d[ $k ];
	}
	if ( '' === $new['name'] ) {
		return new WP_Error( 'tawhed_brand', 'اكتب اسم الموقع.', array( 'status' => 400 ) );
	}
	$icon           = absint( $r['icon_id'] );
	$new['icon_id'] = $icon && wp_attachment_is_image( $icon ) ? $icon : 0;
	update_option( 'tawhed_brand', $new );
	if ( function_exists( 'tawhed_front_invalidate' ) ) {
		tawhed_front_invalidate();
	}
	return array( 'ok' => true );
}
