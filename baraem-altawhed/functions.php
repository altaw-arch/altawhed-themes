<?php
/**
 * Baraem Altawhed theme functions.
 *
 * @package Baraem
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'BARAEM_VER', '2.0.30' );
define( 'BARAEM_VERSION', BARAEM_VER ); // the name the dashboard code (ported from the Altawhed theme) uses
define( 'BARAEM_DIR', get_template_directory() );
define( 'BARAEM_URI', get_template_directory_uri() );

// Content: the three sections and their dashboard (ported from the Altawhed theme, reduced to what Baraem needs).
require BARAEM_DIR . '/inc/content-model.php';
require BARAEM_DIR . '/inc/links.php';
require BARAEM_DIR . '/inc/hardening.php';
require BARAEM_DIR . '/inc/permalinks.php';
require BARAEM_DIR . '/inc/images.php';
require BARAEM_DIR . '/inc/rest.php';
require BARAEM_DIR . '/inc/title-clean.php';
require BARAEM_DIR . '/inc/episode-thumbs.php';
require BARAEM_DIR . '/inc/search-index.php';
require BARAEM_DIR . '/inc/admin/base.php';
require BARAEM_DIR . '/inc/admin/sections-admin.php';
require BARAEM_DIR . '/inc/admin/title-index.php';
require BARAEM_DIR . '/inc/admin/import-hub.php';
require BARAEM_DIR . '/inc/admin/import-tools.php';
require BARAEM_DIR . '/inc/admin/old-content.php';
require BARAEM_DIR . '/inc/admin/fix-drafts.php';
require BARAEM_DIR . '/inc/admin/importer.php';
require BARAEM_DIR . '/inc/admin/auto-fill.php';
require BARAEM_DIR . '/inc/admin/manage.php';
require BARAEM_DIR . '/inc/admin/site-options.php';
require BARAEM_DIR . '/inc/admin/manage-versions.php';
require BARAEM_DIR . '/inc/admin/updater.php'; // updates from GitHub (altaw-arch/altawhed-themes)
require BARAEM_DIR . '/inc/admin/revert.php';
require BARAEM_DIR . '/inc/admin/upload.php';
require BARAEM_DIR . '/inc/admin/media-library.php';
require BARAEM_DIR . '/inc/admin/safe-names.php';
require BARAEM_DIR . '/inc/admin/file-accounts.php';
require BARAEM_DIR . '/inc/admin/shell.php';

// The public site.
require get_template_directory() . '/inc/helpers.php';
require get_template_directory() . '/inc/term-meta.php';
require get_template_directory() . '/inc/sections.php';
require get_template_directory() . '/inc/drawer.php';
require get_template_directory() . '/inc/customizer.php';
require get_template_directory() . '/inc/pwa.php';
require get_template_directory() . '/inc/social-meta.php';

/*
 * An Arabic site, right to left, whatever the language chosen in WordPress's settings: before this the pages took their
 * direction from that language, so a site set to English showed every page left to right.
 */
add_action(
	'wp_loaded',
	function () {
		if ( isset( $GLOBALS['wp_locale'] ) ) {
			$GLOBALS['wp_locale']->text_direction = 'rtl';
		}
	},
	0
);
add_filter( 'language_attributes', fn() => 'dir="rtl" lang="ar"', 99 );

/**
 * Theme setup.
 */
function baraem_setup() {
	load_theme_textdomain( 'baraem', get_template_directory() . '/languages' );

	add_theme_support( 'title-tag' );
	add_theme_support( 'post-thumbnails' );
	add_theme_support( 'responsive-embeds' );
	add_theme_support(
		'custom-logo',
		array(
			'height'      => 300,
			'width'       => 300,
			'flex-height' => true,
			'flex-width'  => true,
		)
	);
	add_theme_support( 'html5', array( 'search-form', 'gallery', 'caption', 'style', 'script' ) );

	register_nav_menus(
		array(
			'primary' => 'القائمة الرئيسية',
			'footer'  => 'قائمة التذييل',
		)
	);

	add_image_size( 'baraem-card', 640, 360, true );
	add_image_size( 'baraem-cover', 1280, 720, true );
}
add_action( 'after_setup_theme', 'baraem_setup' );

/**
 * Styles and scripts.
 */
function baraem_assets() {
	// The fonts are kept in the theme (assets/fonts, from Google Fonts): visitors' browsers ask no outside server.
	wp_enqueue_style( 'baraem-fonts', get_template_directory_uri() . '/assets/fonts/fonts.css', array(), baraem_asset_ver( 'assets/fonts/fonts.css' ) );
	wp_enqueue_style( 'baraem', get_stylesheet_uri(), array( 'baraem-fonts' ), baraem_asset_ver( 'style.css' ) );

	wp_enqueue_script( 'baraem', get_template_directory_uri() . '/assets/js/app.js', array(), baraem_asset_ver( 'assets/js/app.js' ), true );

	// The site's player (as in the Altawhed theme: Plyr) on an item's page, over YouTube, Drive and hosted files alike.
	// Kept in the theme (assets/vendor/plyr, checked against npm), never from a CDN: no outside server can change it.
	if ( is_singular( baraem_types() ) ) {
		$plyr = get_template_directory_uri() . '/assets/vendor/plyr/';
		wp_enqueue_style( 'baraem-plyr', $plyr . 'plyr.css', array(), '3.7.8' );
		wp_enqueue_script( 'baraem-plyr', $plyr . 'plyr.polyfilled.min.js', array(), '3.7.8', true );
		wp_enqueue_script( 'baraem-player', get_template_directory_uri() . '/assets/js/player.js', array( 'baraem-plyr', 'baraem' ), baraem_asset_ver( 'assets/js/player.js' ), true );
		wp_localize_script( 'baraem-player', 'BARAEM_PLAYER', array( 'icons' => $plyr . 'plyr.svg' ) );
	}
	wp_localize_script(
		'baraem',
		'BARAEM',
		array(
			'sw'           => baraem_sw_url(),
			'scope'        => baraem_home_path(),
			'installDelay' => 1000 * baraem_num( 'baraem_install_delay' ),
			'snoozeDays'   => baraem_num( 'baraem_install_snooze' ),
			'searchIndex'  => rest_url( 'baraem/v1/search-index' ), // the live search (13 Dec 2026)
		)
	);
}
add_action( 'wp_enqueue_scripts', 'baraem_assets' );

/**
 * Preconnect to Google Fonts.
 *
 * @param array  $urls          URLs.
 * @param string $relation_type Relation.
 * @return array
 */
function baraem_resource_hints( $urls, $relation_type ) {
	// The fonts are now the theme's own: no early connection to Google (it told Google of every visit).
	return $urls;
}
add_filter( 'wp_resource_hints', 'baraem_resource_hints', 10, 2 );
