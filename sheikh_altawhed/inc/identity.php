<?php
/**
 * «هوية الموقع» (sheikh_altawhed): what makes one sheikh's site his: the site's name and the line under it, a short
 * description (for sharing and the installed app), the logo, the sheikh himself (name, title, photo) and the colours.
 *
 * Saved in:
 *   blogname                 the site's name (WordPress's own, so the tab titles and feeds follow)
 *   tawhed_identity          { sub, desc, logo_id, logo, logo_size: s|m|l, logo_plate: bool }
 *   tawhed_site_sheikh       the sheikh's term (inc/site-sheikh.php)
 *   tawhed_palette           the colours (inc/palette.php)
 *   tawhed_identity_done     set on the first save: until then the dashboard opens this screen first (the wizard)
 *
 * The screen itself: «واجهة الموقع ← هوية الموقع» (assets/admin/manage-identity.js).
 */

defined( 'ABSPATH' ) || exit;

/** The identity with its defaults: { name, sub, desc, logo_id, logo }. */
function tawhed_identity() {
	$saved = (array) get_option( 'tawhed_identity', array() );
	return array(
		'name'    => (string) get_bloginfo( 'name' ),
		'sub'     => (string) ( $saved['sub'] ?? '' ),
		'desc'    => (string) ( $saved['desc'] ?? '' ),
		'logo_id' => (int) ( $saved['logo_id'] ?? 0 ),
		'logo'    => (string) ( $saved['logo'] ?? '' ),
		// The header logo's height (s 44, m 58, l 72 px on wide screens) and a light plate behind it for a logo drawn
		// in dark colours (the header is dark).
		'logo_size'  => in_array( $saved['logo_size'] ?? '', array( 's', 'm', 'l' ), true ) ? $saved['logo_size'] : 'm',
		'logo_plate' => ! empty( $saved['logo_plate'] ),
		// Does the logo picture hold the site's name? Yes: the logo alone. No: the logo, and the name (and line) beside it.
		'logo_named' => ! isset( $saved['logo_named'] ) || ! empty( $saved['logo_named'] ),
		// The square icon (browser tab, installed app): WordPress's own site icon.
		'icon_id' => (int) get_option( 'site_icon' ),
		'icon'    => tawhed_square_icon( 192 ),
		// Words of the site (owner, 16 Dec 2026): empty = the theme's own.
		'copy'        => (string) ( $saved['copy'] ?? '' ),        // the footer's rights line
		'about_label' => (string) ( $saved['about_label'] ?? '' ), // «عن الشيخ»
		'msh_label'   => (string) ( $saved['msh_label'] ?? '' ),   // «بقلم المشرف»
	);
}

/** «عن الشيخ»: the menu item, the page's title and its screen. */
function tawhed_about_label() {
	$v = trim( (string) ( ( (array) get_option( 'tawhed_identity', array() ) )['about_label'] ?? '' ) );
	return '' !== $v ? $v : 'عن الشيخ';
}

/** «بقلم المشرف»: the supervisor's section. */
function tawhed_msh_label() {
	$v = trim( (string) ( ( (array) get_option( 'tawhed_identity', array() ) )['msh_label'] ?? '' ) );
	return '' !== $v ? $v : 'بقلم المشرف';
}

/** The footer's rights line. */
function tawhed_copy_line() {
	$v = trim( (string) ( ( (array) get_option( 'tawhed_identity', array() ) )['copy'] ?? '' ) );
	return '' !== $v ? $v : (string) apply_filters( 'tawhed_copy_default', 'جميع الحقوق محفوظة لموقع ' . get_bloginfo( 'name' ) );
}

/**
 * The site's square icon (browser tab, home screen, installed app) at $size px: the one chosen in «هوية الموقع»
 * (WordPress's site icon, read here directly: the public pages print their own icon links, inc/front/assets.php), else ''.
 */
function tawhed_square_icon( $size = 192 ) {
	$id = (int) get_option( 'site_icon' );
	return $id && wp_attachment_is_image( $id ) ? (string) wp_get_attachment_image_url( $id, array( $size, $size ) ) : '';
}

/**
 * Does the theme's own mark (the Tawhed drop) stand for this site? Only when the site has neither a square icon nor a
 * logo of its own: a sheikh's site with its own logo never shows another site's mark.
 */
function tawhed_theme_mark() {
	return (bool) apply_filters( 'tawhed_theme_mark', '' === tawhed_square_icon() && '' === (string) ( ( (array) get_option( 'tawhed_identity', array() ) )['logo'] ?? '' ) );
}

/** The installed app's name, short name and description (inc/front/app.php). */
function tawhed_app_texts() {
	return array( 'name' => get_bloginfo( 'name' ), 'short' => wp_html_excerpt( get_bloginfo( 'name' ), 24, '' ), 'desc' => tawhed_site_desc() );
}

/** The colours of the app's «no connection» note and bar. */
function tawhed_app_note() {
	$v = tawhed_palette_vars();
	return array( 'bg' => $v['deep'], 'tx' => $v['gold-p'], 'sub' => $v['gold-t'], 'gold' => $v['gold'] );
}

/** The mark in the dashboard's menu: [ address, is it the site's whole logo, on a light plate ]; موقع التوحيد's mark until one is chosen. */
function tawhed_shell_logo() {
	$i = tawhed_identity();
	return array( $i['logo'] ?: ( has_site_icon() ? get_site_icon_url( 96 ) : (string) apply_filters( 'tawhed_shell_mark', TAWHED_URI . '/assets/site/logo-mark.png' ) ), (bool) $i['logo'], ! empty( $i['logo_plate'] ) );
}

/** The pictures «هوية الموقع» uses: address => title («الوسائط»). */
function tawhed_identity_pictures() {
	$logo = tawhed_identity()['logo'];
	return $logo ? array( $logo => 'شعار الموقع' ) : array();
}

/** The site's picture for shared links: the logo when it is not a wide strip, else the sheikh's photo, else the site icon. */
function tawhed_share_site_image( $logo, $photo ) {
	$wide = false;
	if ( $logo ) {
		$id   = attachment_url_to_postid( preg_replace( '/-\d+x\d+(?=\.\w+$)/', '', (string) $logo ) );
		$m    = $id ? wp_get_attachment_metadata( $id ) : array();
		$size = ( ! empty( $m['width'] ) && ! empty( $m['height'] ) ) ? array( (int) $m['width'], (int) $m['height'] ) : array( 0, 0 );
		if ( ! $size[0] && preg_match( '/-(\d+)x(\d+)\.\w+$/', (string) $logo, $wh ) ) {
			$size = array( (int) $wh[1], (int) $wh[2] ); // a sized copy's own name says its size
		}
		$wide = $size[1] > 0 && $size[0] / $size[1] > 2;
	}
	if ( $logo && ! $wide ) {
		return $logo;
	}
	return $photo ?: ( get_site_icon_url( 512 ) ?: (string) $logo );
}

/**
 * The picture of a shared link (owner, 13 Dec 2026): never the Altawhed site's own picture (assets/site/share-default.jpg
 * is altawhed.net's), and not a wide strip of a logo, which WhatsApp and Facebook cut: the sheikh's photo then.
 */
function tawhed_share_image() {
	$skp = tawhed_site_sheikh_id() ? tawhed_sheikh_parts( tawhed_site_sheikh_id() ) : array( 'photo' => '' );
	return tawhed_share_site_image( tawhed_identity()['logo'], $skp['photo'] );
}

function tawhed_site_name() {
	return (string) get_bloginfo( 'name' );
}

/** The short description: the one written, else one made from the sheikh's name (nothing invented). */
function tawhed_site_desc() {
	$id = tawhed_identity();
	if ( '' !== $id['desc'] ) {
		return $id['desc'];
	}
	$sk = tawhed_site_sheikh_id();
	return (string) apply_filters( 'tawhed_desc_default', $sk ? 'مرئيات وصوتيات ومقالات وكتب واستشارات ' . tawhed_sheikh_display( $sk ) . '.' : 'مرئيات وصوتيات ومقالات وكتب واستشارات.' );
}

/** The data the identity screen starts from. */
function tawhed_manage_data_identity() {
	$sk    = tawhed_site_sheikh_id();
	$term  = $sk ? get_term( $sk, 'tawhed_sheikh' ) : null;
	$parts = $term && ! is_wp_error( $term ) ? tawhed_sheikh_parts( $term ) : array( 'name' => '', 'late' => false, 'photo' => '' );
	$pal   = tawhed_get_palette();
	$saved = (array) get_option( 'tawhed_palette', array() );
	return array(
		'identity'    => tawhed_identity(),
		'sheikh'      => array(
			'id'    => $sk,
			'name'  => $parts['name'],
			'kind'  => $term && ! is_wp_error( $term ) ? tawhed_sheikh_kind( $term ) : 'sheikh',
			'late'  => (bool) $parts['late'],
			'photo' => $parts['photo'],
		),
		'palettes'    => array_map( fn( $k, $p ) => array( 'key' => $k, 'name' => $p[0], 'main' => $p[1], 'second' => $p[2], 'gold' => $p[3] ), array_keys( tawhed_palettes() ), tawhed_palettes() ),
		'backgrounds' => array_map( fn( $k, $b ) => array( 'key' => $k, 'name' => $b[0], 'color' => $b[1] ), array_keys( tawhed_backgrounds() ), tawhed_backgrounds() ),
		'palette'     => array(
			'key'    => isset( $saved['key'] ) ? $pal['key'] : '',
			'main'   => 'custom' === $pal['key'] ? (string) ( $saved['main'] ?? '' ) : '',
			'second' => 'custom' === $pal['key'] ? (string) ( $saved['second'] ?? '' ) : '',
			'gold'   => 'custom' === $pal['key'] ? (string) ( $saved['gold'] ?? '' ) : '',
			'bg'     => $pal['bg'],
		),
		'msh'         => function_exists( 'tawhed_msh_on' ) && tawhed_msh_on(), // «بقلم المشرف» (inc/msh.php)
		'firstRun'    => ! get_option( 'tawhed_identity_done' ),
		'home'        => home_url( '/' ),
		'dashboard'   => admin_url( 'admin.php?page=tawhed-dashboard' ),
	);
}

add_action(
	'rest_api_init',
	function () {
		register_rest_route(
			'tawhed/v1',
			'/identity',
			array(
				'methods'             => 'POST',
				'permission_callback' => fn() => current_user_can( 'manage_categories' ) && current_user_can( 'edit_theme_options' ),
				'callback'            => 'tawhed_identity_save',
			)
		);
	}
);

/**
 * Saves the identity. Body: { name, sub, desc, logo_id, logo, sheikh: { name, kind, late, photo }, palette: { key,
 * main, second, gold, bg } }. Returns the palette as kept (a custom one may have been darkened for contrast).
 */
function tawhed_identity_save( WP_REST_Request $r ) {
	$name = sanitize_text_field( (string) $r['name'] );
	$sk   = (array) $r['sheikh'];
	$skn  = sanitize_text_field( (string) ( $sk['name'] ?? '' ) );
	if ( '' === $name || '' === $skn ) {
		return new WP_Error( 'tawhed_identity', 'اكتب اسم الموقع واسم الشيخ.', array( 'status' => 400 ) );
	}
	update_option( 'blogname', $name );
	$icon = absint( $r['icon_id'] );
	update_option( 'site_icon', $icon && wp_attachment_is_image( $icon ) ? $icon : 0 );
	update_option(
		'tawhed_identity',
		array(
			'sub'     => sanitize_text_field( (string) $r['sub'] ),
			'desc'    => sanitize_textarea_field( (string) $r['desc'] ),
			'logo_id' => absint( $r['logo_id'] ),
			'logo'    => esc_url_raw( (string) $r['logo'] ),
			'logo_size'  => in_array( $r['logo_size'], array( 's', 'm', 'l' ), true ) ? $r['logo_size'] : 'm',
			'logo_plate' => (bool) $r['logo_plate'],
			'logo_named' => (bool) $r['logo_named'],
			'copy'        => sanitize_text_field( (string) $r['copy'] ),
			'about_label' => sanitize_text_field( (string) $r['about_label'] ),
			'msh_label'   => sanitize_text_field( (string) $r['msh_label'] ),
		)
	);
	// The sheikh: the site's own term, made on the first save.
	$id = tawhed_site_sheikh_id();
	if ( $id ) {
		$res = wp_update_term( $id, 'tawhed_sheikh', array( 'name' => $skn ) );
	} else {
		$res = wp_insert_term( $skn, 'tawhed_sheikh' );
		if ( is_wp_error( $res ) && 'term_exists' === $res->get_error_code() ) {
			$res = array( 'term_id' => (int) $res->get_error_data() );
		}
	}
	if ( is_wp_error( $res ) ) {
		return new WP_Error( 'tawhed_identity', 'تعذّر حفظ اسم الشيخ: ' . $res->get_error_message(), array( 'status' => 400 ) );
	}
	$id   = (int) $res['term_id'];
	$kind = in_array( $sk['kind'] ?? '', array( 'dr', 'none' ), true ) ? $sk['kind'] : '';
	update_term_meta( $id, 'tawhed_title', $kind );
	update_term_meta( $id, 'tawhed_late', ! empty( $sk['late'] ) );
	update_term_meta( $id, 'tawhed_photo', esc_url_raw( (string) ( $sk['photo'] ?? '' ) ) );
	update_option( 'tawhed_site_sheikh', $id );
	// Items saved before the sheikh existed get him now (the editors no longer ask).
	$orphans = get_posts(
		array(
			'post_type'      => tawhed_site_sheikh_types(),
			'post_status'    => 'any',
			'posts_per_page' => -1,
			'fields'         => 'ids',
			'tax_query'      => array( array( 'taxonomy' => 'tawhed_sheikh', 'operator' => 'NOT EXISTS' ) ), // phpcs:ignore WordPress.DB.SlowDBQuery
		)
	);
	foreach ( $orphans as $pid ) {
		wp_set_object_terms( $pid, array( $id ), 'tawhed_sheikh' );
	}
	// The colours.
	$p   = (array) $r['palette'];
	$key = sanitize_key( (string) ( $p['key'] ?? '' ) );
	$bg  = sanitize_key( (string) ( $p['bg'] ?? 'cream' ) );
	$new = array( 'key' => 'custom' === $key || isset( tawhed_palettes()[ $key ] ) ? $key : 'burgundy', 'bg' => isset( tawhed_backgrounds()[ $bg ] ) ? $bg : 'cream' );
	if ( 'custom' === $new['key'] ) {
		$new['main']   = tawhed_valid_hex( $p['main'] ?? '' );
		$new['second'] = tawhed_valid_hex( $p['second'] ?? '' );
		$new['gold']   = tawhed_valid_hex( $p['gold'] ?? '' ) ?: '#C9A24A';
		if ( ! $new['main'] || ! $new['second'] ) {
			return new WP_Error( 'tawhed_identity', 'اختر اللونين الأساسي والثانوي.', array( 'status' => 400 ) );
		}
	}
	update_option( 'tawhed_palette', $new );
	update_option( 'tawhed_identity_done', 1 );
	if ( function_exists( 'tawhed_front_invalidate' ) ) {
		tawhed_front_invalidate(); // the sheikh's name and photo are in the site's data
	}
	$kept = tawhed_get_palette();
	return array(
		'ok'       => true,
		'sheikhId' => $id,
		'adjusted' => $kept['adjusted'],
		'main'     => $kept['main'],
		'second'   => $kept['second'],
	);
}

// The first time the dashboard is opened after installing the theme, the identity screen comes first (the wizard).
foreach ( array( 'load-index.php', 'toplevel_page_tawhed-dashboard' ) as $tawhed_hook ) {
	add_action(
		'load-index.php' === $tawhed_hook ? $tawhed_hook : 'load-' . $tawhed_hook,
		function () {
			if ( ! get_option( 'tawhed_identity_done' ) && current_user_can( 'manage_categories' ) && current_user_can( 'edit_theme_options' ) ) {
				wp_safe_redirect( admin_url( 'admin.php?page=tawhed-identity' ) );
				exit;
			}
		}
	);
}
