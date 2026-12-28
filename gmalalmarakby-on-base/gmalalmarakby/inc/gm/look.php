<?php
/**
 * «شكل الواجهة»: what the site's owner chose in the original theme's Customizer (Appearance → Customize), now in our
 * dashboard: the two lines of the name, the calligraphy picture of the name, the hero's title, saying and picture, the
 * picture of shared links, the numbers' strip and the call to follow.
 *
 * Saved in the option gm_look, each value only once it is saved here. Until then the original theme's own setting is
 * read (this theme's theme_mods, or those of the folder it had before: «bawaba»), then its default, so a site that
 * changes to this version looks the same before anything is saved.
 *
 * Screen: «واجهة الموقع ← شكل الواجهة» (assets/admin/manage-look.js). REST: POST tawhed/v1/look.
 */

defined( 'ABSPATH' ) || exit;

/** key => [default, kind: text | lines | image | bool]. */
function gm_look_fields() {
	return array(
		'brand_pre'     => array( 'موقع فضيلة الشيخ الدكتور', 'text' ),
		'brand_name'    => array( 'جمال المراكبي', 'text' ),
		'show_name_img' => array( 1, 'bool' ),
		'brand_img'     => array( '', 'image' ),
		'hero_title'    => array( '', 'text' ),
		'hero_text'     => array( "«يظنُّ الناسُ بي خيرًا وإنّي\nلَشرُّ الناسِ إن لم تعفُ عنّي»", 'lines' ),
		'hero_bg'       => array( '', 'image' ),
		'social_img'    => array( '', 'image' ),
		'show_stats'    => array( 1, 'bool' ),
		'cta_title'     => array( 'تابع الجديد', 'text' ),
		'cta_text'      => array( 'اشترك في قناتنا ليصلك كل درس ومقال جديد فور نشره.', 'lines' ),
	);
}

/** A setting of the original theme's Customizer, or null: this theme's, else the one of its former folder name. */
function gm_old_mod( $key ) {
	static $mods = null;
	if ( null === $mods ) {
		$mods = array_merge( (array) get_option( 'theme_mods_bawaba', array() ), (array) get_theme_mods() );
	}
	return isset( $mods[ $key ] ) && is_scalar( $mods[ $key ] ) ? $mods[ $key ] : null;
}

function gm_look_all() {
	static $all = null;
	if ( null === $all || ! empty( $GLOBALS['gm_look_changed'] ) ) {
		$GLOBALS['gm_look_changed'] = false;
		$saved = get_option( 'gm_look' );
		$saved = is_array( $saved ) ? $saved : array();
		$all   = array();
		foreach ( gm_look_fields() as $k => list( $def, $kind ) ) {
			$v         = $saved[ $k ] ?? gm_old_mod( $k ) ?? $def;
			$all[ $k ] = 'bool' === $kind ? ( $v ? 1 : 0 ) : (string) $v;
		}
	}
	return $all;
}

function gm_look( $key ) {
	return gm_look_all()[ $key ] ?? '';
}

/** One of the theme's own pictures (assets/images). */
function gm_img( $name ) {
	return TAWHED_URI . '/assets/images/' . $name;
}

/**
 * The picture shown when an item has none: articles, audio and books, as in the original ('' for the others).
 * $social: the 1200×630 copy for shared links.
 */
function gm_default_thumb( $key, $social = false ) {
	$map = array( 'article' => 'article', 'msh' => 'article', 'audio' => 'audio', 'recitation' => 'audio', 'book' => 'book' );
	return isset( $map[ $key ] ) ? gm_img( $map[ $key ] . ( $social ? '-social.jpg' : '-default.jpg' ) ) : '';
}

/* ---------- the dashboard screen ---------- */

function tawhed_manage_data_look() {
	return array(
		'look'     => gm_look_all(),
		'defaults' => array_map( fn( $f ) => $f[0], gm_look_fields() ),
		'images'   => array( 'brand_img' => gm_img( 'name.png' ), 'hero_bg' => gm_img( 'hero.jpg' ), 'social_img' => gm_img( 'social.jpg' ) ),
		'name'     => get_bloginfo( 'name' ),
		'home'     => home_url( '/' ),
		'identity' => tawhed_manage_url( 'identity' ),
		'contact'  => tawhed_manage_url( 'contact' ),
	);
}

add_action(
	'rest_api_init',
	function () {
		register_rest_route(
			'tawhed/v1',
			'/look',
			array(
				'methods'             => 'POST',
				'permission_callback' => fn() => current_user_can( 'edit_theme_options' ),
				'callback'            => function ( WP_REST_Request $r ) {
					$in  = (array) $r->get_json_params();
					$out = gm_look_all();
					foreach ( gm_look_fields() as $k => list( , $kind ) ) {
						if ( ! array_key_exists( $k, $in ) || ! is_scalar( $in[ $k ] ) ) {
							continue; // not sent: as it was
						}
						$v         = $in[ $k ];
						$out[ $k ] = array(
							'bool'  => fn() => rest_sanitize_boolean( $v ) ? 1 : 0,
							'image' => fn() => esc_url_raw( trim( (string) $v ), array( 'http', 'https' ) ),
							'lines' => fn() => mb_substr( sanitize_textarea_field( (string) $v ), 0, 600 ),
							'text'  => fn() => mb_substr( sanitize_text_field( (string) $v ), 0, 160 ),
						)[ $kind ]();
					}
					update_option( 'gm_look', $out, true );
					$GLOBALS['gm_look_changed'] = true;
					tawhed_front_invalidate();
					return rest_ensure_response( array( 'ok' => true, 'look' => gm_look_all() ) );
				},
			)
		);
	}
);
