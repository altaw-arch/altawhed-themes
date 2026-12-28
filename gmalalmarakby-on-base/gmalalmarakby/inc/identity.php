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
		'sub'     => (string) get_option( 'blogdescription' ), // the line under the name: WordPress's own tagline, as in the original
		'desc'    => (string) ( $saved['desc'] ?? '' ),
		'logo_id' => isset( $saved['logo'] ) ? (int) ( $saved['logo_id'] ?? 0 ) : (int) get_theme_mod( 'custom_logo' ),
		'logo'    => isset( $saved['logo'] ) ? (string) $saved['logo'] : (string) wp_get_attachment_image_url( (int) get_theme_mod( 'custom_logo' ), 'full' ), // until it is saved here: the Customizer's
		// The square icon (browser tab, installed app): WordPress's own site icon.
		'icon_id' => (int) get_option( 'site_icon' ),
		'icon'    => tawhed_square_icon( 192 ),
		// Words of the site (owner, 16 Dec 2026): empty = the theme's own.
		'copy'        => (string) ( $saved['copy'] ?? gm_old_mod( 'footer_text' ) ?? '' ), // the footer's rights line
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
	$v = trim( tawhed_identity()['copy'] );
	return '' !== $v ? $v : '© ' . wp_date( 'Y' ) . ' ' . get_bloginfo( 'name' ) . ' — جميع الحقوق محفوظة';
}

/**
 * The site's square icon (browser tab, home screen, installed app) at $size px: the one chosen in «هوية الموقع»
 * (WordPress's site icon, read here directly: the public pages print their own icon links, inc/front/assets.php), else ''.
 */
function tawhed_square_icon( $size = 192 ) {
	$id = (int) get_option( 'site_icon' );
	return $id && wp_attachment_is_image( $id ) ? (string) wp_get_attachment_image_url( $id, array( $size, $size ) ) : '';
}

/** The short description: the one written, else one made from the sheikh's name (nothing invented). */
function tawhed_site_desc() {
	$id = tawhed_identity();
	if ( '' !== $id['desc'] || '' !== $id['sub'] ) {
		return '' !== $id['desc'] ? $id['desc'] : $id['sub'];
	}
	$sk = tawhed_site_sheikh_id();
	return $sk ? 'مرئيات وصوتيات ومقالات وكتب واستشارات ' . tawhed_sheikh_display( $sk ) . '.' : 'مرئيات وصوتيات ومقالات وكتب واستشارات.';
}

/** The data the identity screen starts from. */
function tawhed_manage_data_identity() {
	$sk    = tawhed_site_sheikh_id();
	$term  = $sk ? get_term( $sk, 'tawhed_sheikh' ) : null;
	$parts = $term && ! is_wp_error( $term ) ? tawhed_sheikh_parts( $term ) : array( 'name' => '', 'late' => false, 'photo' => '' );
	return array(
		'identity'    => tawhed_identity(),
		'sheikh'      => array(
			'id'    => $sk,
			'name'  => $sk ? $parts['name'] : (string) ( gm_old_mod( 'brand_name' ) ?? 'جمال المراكبي' ), // the first time
			'kind'  => $term && ! is_wp_error( $term ) ? tawhed_sheikh_kind( $term ) : 'dr',
			'late'  => (bool) $parts['late'],
			'photo' => $parts['photo'],
		),
		'accent'      => tawhed_accent(),
		'paper'       => GM_PAPER,
		'copyDefault' => '© ' . wp_date( 'Y' ) . ' ' . get_bloginfo( 'name' ) . ' — جميع الحقوق محفوظة',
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
 * Saves the identity. Body: { name, sub, desc, logo_id, logo, sheikh: { name, kind, late, photo }, accent }.
 * Returns the colour as kept (it may have been darkened, so that white text on it is read).
 */
function tawhed_identity_save( WP_REST_Request $r ) {
	$name = sanitize_text_field( (string) $r['name'] );
	$sk   = (array) $r['sheikh'];
	$skn  = sanitize_text_field( (string) ( $sk['name'] ?? '' ) );
	if ( '' === $name || '' === $skn ) {
		return new WP_Error( 'tawhed_identity', 'اكتب اسم الموقع واسم الشيخ.', array( 'status' => 400 ) );
	}
	$accent = tawhed_valid_hex( $r['accent'] ?? '' );
	if ( ! $accent ) {
		return new WP_Error( 'tawhed_identity', 'اختر لون الموقع.', array( 'status' => 400 ) );
	}
	update_option( 'blogname', $name );
	update_option( 'blogdescription', sanitize_text_field( (string) $r['sub'] ) );
	$icon = absint( $r['icon_id'] );
	update_option( 'site_icon', $icon && wp_attachment_is_image( $icon ) ? $icon : 0 );
	update_option(
		'tawhed_identity',
		array(
			'desc'    => sanitize_textarea_field( (string) $r['desc'] ),
			'logo_id' => absint( $r['logo_id'] ),
			'logo'    => esc_url_raw( (string) $r['logo'] ),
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
	$kept = $accent === tawhed_accent() ? $accent : tawhed_readable( $accent, GM_PAPER ); // a colour the site already has stays as it is
	update_option( 'tawhed_palette', array( 'main' => $kept ) );
	update_option( 'tawhed_identity_done', 1 );
	if ( function_exists( 'tawhed_front_invalidate' ) ) {
		tawhed_front_invalidate(); // the sheikh's name and photo are in the site's data
	}
	return array(
		'ok'       => true,
		'sheikhId' => $id,
		'adjusted' => $kept !== $accent,
		'accent'   => $kept,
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
