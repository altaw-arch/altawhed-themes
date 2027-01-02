<?php
/**
 * gmalalmarakby, the site of Sheikh Gamal Al-Marakby: a child theme of sheikh_altawhed. The parent is the engine (the
 * sections, the inner pages, the dashboard, imports, updates); what is here is this site's own only:
 *
 *   inc/gm/look.php         «شكل الواجهة»: the header's words, the hero, the numbers' strip
 *   inc/gm/engine.php       what the parent is told (its filters): sections' words, colours, menu, settings, data
 *   inc/gm/front.php        the public pages: styles and scripts, /tpc/ (topics), former addresses, titles
 *   inc/gm/home.php         the home page's parts that need more than a loop
 *   inc/gm/admin.php        the dashboard: this site's screens and menu
 *   inc/gm/items.php        what the home page and the lists print of an item
 *   inc/gm/legacy*.php, migrate.php   the original theme's content, shown and moved («نقل المحتوى القديم»)
 *   inc/gm/mrk.php          the items of the site's former tool (mrk_*), moved by the same screen
 *   inc/gm/live-search.php, seo.php   the header's live search; what search engines and shared links read
 *
 * WordPress loads this file before the parent's functions.php: nothing here calls the parent while loading.
 *
 * As released it is ONE theme (tools/build.py): the parent's files with these over them, and the parent's functions.php as
 * functions-base.php, loaded at the end of this file.
 */

defined( 'ABSPATH' ) || exit;

// 1.2.0 stood alone: when this version is put over its files, WordPress still has it written as its own parent, and the
// parent is not loaded. The name is corrected and the page asked for again; it happens once.
if ( ! is_file( __DIR__ . '/functions-base.php' ) && get_template() === get_stylesheet() ) {
	if ( is_file( get_theme_root() . '/sheikh_altawhed/functions.php' ) ) {
		update_option( 'template', 'sheikh_altawhed' );
		delete_option( 'gm_rewrite_version' ); // the addresses are written again with the parent's
		if ( 'GET' === ( $_SERVER['REQUEST_METHOD'] ?? '' ) && ! wp_doing_ajax() && ! wp_doing_cron() && ! headers_sent() ) {
			nocache_headers();
			header( 'Location: ' . esc_url_raw( '/' . ltrim( (string) wp_unslash( $_SERVER['REQUEST_URI'] ?? '' ), '/\\' ) ), true, 302 );
			exit;
		}
	} elseif ( ! is_admin() && ! wp_doing_cron() && 'wp-login.php' !== ( $GLOBALS['pagenow'] ?? '' ) ) {
		wp_die( 'الموقع تحت التحديث، ويعود قريبًا.', 'تحديث', array( 'response' => 503 ) );
	} else {
		add_action(
			'admin_notices',
			function () {
				echo '<div class="notice notice-error"><p>' . esc_html( 'هذا القالب يعمل مع القالب الأصل sheikh_altawhed، وهو غير موجود. ثبّته ثم أعد فتح الموقع.' ) . '</p></div>';
			}
		);
	}
	return;
}

define( 'GM_VERSION', '2.0.13' ); // the same as style.css
define( 'GM_DIR', get_stylesheet_directory() );
define( 'GM_URI', get_stylesheet_directory_uri() );

/** The version of one of this theme's files: browsers fetch it again as soon as it changes. */
function gm_asset_ver( $rel ) {
	$path = GM_DIR . '/' . ltrim( (string) $rel, '/' );
	return GM_VERSION . ( is_file( $path ) ? '.' . filemtime( $path ) : '' );
}

foreach ( array( 'look', 'legacy', 'items', 'live-search', 'migrate', 'mrk', 'legacy-view', 'engine', 'front', 'home', 'seo', 'admin' ) as $gm_f ) {
	require GM_DIR . '/inc/gm/' . $gm_f . '.php';
}

add_action(
	'after_setup_theme',
	function () {
		add_theme_support( 'automatic-feed-links' );
		add_theme_support( 'responsive-embeds' );
		add_theme_support( 'custom-logo', array( 'height' => 120, 'width' => 120, 'flex-height' => true, 'flex-width' => true ) );
		// The original's names, so the copies already made of a site's pictures go on being used.
		add_image_size( 'bawaba-card', 640, 360, true );
		add_image_size( 'bawaba-book', 480, 640, true );
		register_nav_menus( array( 'primary' => 'القائمة الرئيسية' ) );
	}
);

if ( is_file( __DIR__ . '/functions-base.php' ) ) {
	// Once: this theme updates itself (owner, 29 Dec 2026). Turned off in «المظهر ← قوالب», it stays off.
	add_action(
		'admin_init',
		function () {
			if ( ! get_option( 'gm_auto_update' ) && current_user_can( 'update_themes' ) ) {
				update_option( 'gm_auto_update', 1, false );
				update_site_option( 'auto_update_themes', array_values( array_unique( array_merge( (array) get_site_option( 'auto_update_themes', array() ), array( get_stylesheet() ) ) ) ) );
			}
		}
	);
	require __DIR__ . '/functions-base.php';
}
