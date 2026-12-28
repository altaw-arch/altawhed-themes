<?php
/**
 * Theme bootstrap for gmalalmarakby, the site of Sheikh Gamal Al-Marakby: the public pages of the original theme
 * («بوابة» 1.0.0), on the engine and dashboard of sheikh_altawhed 0.2.95. What is this theme's own is in inc/gm/.
 */

defined( 'ABSPATH' ) || exit;

define( 'TAWHED_VERSION', '1.2.0' ); // raise with every release so browsers fetch the new files
define( 'TAWHED_DIR', get_template_directory() );
define( 'TAWHED_URI', get_template_directory_uri() );

require TAWHED_DIR . '/inc/msh.php';
require TAWHED_DIR . '/inc/content-model.php';
require TAWHED_DIR . '/inc/video-backup.php'; // a YouTube video's copy on the storage
require TAWHED_DIR . '/inc/numbers.php'; // «أرقام العرض»
require TAWHED_DIR . '/inc/seasons.php'; // «ملفات المواسم»
require TAWHED_DIR . '/inc/hardening.php';
require TAWHED_DIR . '/inc/sheikhs.php';
require TAWHED_DIR . '/inc/live.php'; // «جدول البث المباشر»
require TAWHED_DIR . '/inc/site-sheikh.php';
require TAWHED_DIR . '/inc/palette.php';
require TAWHED_DIR . '/inc/identity.php';
require TAWHED_DIR . '/inc/about-design.php';
require TAWHED_DIR . '/inc/images.php';
require TAWHED_DIR . '/inc/links.php';
require TAWHED_DIR . '/inc/rest.php';
require TAWHED_DIR . '/inc/title-clean.php';
require TAWHED_DIR . '/inc/gm/look.php'; // «شكل الواجهة»
require TAWHED_DIR . '/inc/gm/legacy.php'; // the original theme's post types, while content of theirs is left
require TAWHED_DIR . '/inc/gm/items.php'; // what the pages print
require TAWHED_DIR . '/inc/gm/live-search.php';
require TAWHED_DIR . '/inc/gm/migrate.php'; // «نقل المحتوى القديم»
require TAWHED_DIR . '/inc/gm/legacy-view.php'; // the original's items on the pages before they are moved
require TAWHED_DIR . '/inc/front/data.php';
require TAWHED_DIR . '/inc/front/routes.php';
require TAWHED_DIR . '/inc/front/permalinks.php';
require TAWHED_DIR . '/inc/front/download.php';
require TAWHED_DIR . '/inc/front/assets.php';
require TAWHED_DIR . '/inc/front/share-meta.php';
require TAWHED_DIR . '/inc/front/counts.php';
require TAWHED_DIR . '/inc/front/picks.php'; // suggestions while listening
require TAWHED_DIR . '/inc/front/views.php';
require TAWHED_DIR . '/inc/front/durations.php';
require TAWHED_DIR . '/inc/front/ask.php';
require TAWHED_DIR . '/inc/speed.php';
require TAWHED_DIR . '/inc/front/app.php';
require TAWHED_DIR . '/inc/admin/base.php';
require TAWHED_DIR . '/inc/admin/sections-admin.php';
require TAWHED_DIR . '/inc/admin/title-index.php';
require TAWHED_DIR . '/inc/admin/import-hub.php';
require TAWHED_DIR . '/inc/admin/import-tools.php';
require TAWHED_DIR . '/inc/admin/channels.php';
require TAWHED_DIR . '/inc/admin/fix-drafts.php';
require TAWHED_DIR . '/inc/admin/importer.php';
require TAWHED_DIR . '/inc/admin/manage.php';
require TAWHED_DIR . '/inc/admin/manage-versions.php';
require TAWHED_DIR . '/inc/admin/updater.php'; // updates from GitHub (altaw-arch/altawhed-themes)
require TAWHED_DIR . '/inc/admin/upload.php';
require TAWHED_DIR . '/inc/admin/media-library.php';
require TAWHED_DIR . '/inc/admin/safe-names.php';
require TAWHED_DIR . '/inc/admin/file-accounts.php';
require TAWHED_DIR . '/inc/admin/transfer.php'; // «نقل الملفات» from share links, server to server
require TAWHED_DIR . '/inc/admin/relink.php';
require TAWHED_DIR . '/inc/admin/sync.php'; // «مواقع المشايخ»: what is published here reaches the sheikh's own site by itself
require TAWHED_DIR . '/inc/admin/mirror.php'; // «استيراد من موقع التوحيد»: the export (altawhed.net) and the import (a sheikh's site) // «تحديث الروابط»: items follow their moved files
require TAWHED_DIR . '/inc/admin/shell.php';

/**
 * The version of one of the theme's files: the theme version and the file's last change. Browsers keep the theme's
 * files; with this they fetch a file again as soon as it changes (before, an edited file kept its old address within
 * the same theme version, and browsers went on showing the old one).
 */
function tawhed_asset_ver( $rel ) {
	$path = TAWHED_DIR . '/' . ltrim( (string) $rel, '/' );
	return TAWHED_VERSION . ( is_file( $path ) ? '.' . filemtime( $path ) : '' );
}
// The same for every theme file loaded through WordPress (wp_enqueue_style / wp_enqueue_script).
foreach ( array( 'style_loader_src', 'script_loader_src' ) as $tawhed_f ) {
	add_filter(
		$tawhed_f,
		function ( $src ) {
			$base = TAWHED_URI . '/';
			if ( 0 !== strpos( (string) $src, $base ) || false === strpos( $src, 'ver=' . TAWHED_VERSION ) ) {
				return $src;
			}
			$rel = strtok( substr( $src, strlen( $base ) ), '?' );
			return add_query_arg( 'ver', tawhed_asset_ver( $rel ), $src );
		}
	);
}

// Every uploaded or imported picture made WordPress write 7–8 copies of it. The site never shows the two largest
// (1536 and 2048 px): they are no longer made, which saves time and disk on every upload and in the import.
add_filter(
	'intermediate_image_sizes_advanced',
	function ( $sizes ) {
		unset( $sizes['1536x1536'], $sizes['2048x2048'] );
		return $sizes;
	}
);

add_action(
	'after_setup_theme',
	function () {
		add_theme_support( 'title-tag' );
		add_theme_support( 'post-thumbnails' );
		add_theme_support( 'html5', array( 'search-form', 'gallery', 'caption', 'style', 'script' ) );
		add_theme_support( 'automatic-feed-links' );
		add_theme_support( 'responsive-embeds' );
		add_theme_support( 'custom-logo', array( 'height' => 120, 'width' => 120, 'flex-height' => true, 'flex-width' => true ) );
		// The original's names, so the copies already made of a site's pictures go on being used.
		add_image_size( 'bawaba-card', 640, 360, true );
		add_image_size( 'bawaba-book', 480, 640, true );
		register_nav_menus( array( 'primary' => 'القائمة الرئيسية', 'footer' => 'قائمة التذييل' ) );
	}
);
add_action(
	'widgets_init',
	function () {
		foreach ( array( 1, 2, 3 ) as $i ) {
			register_sidebar(
				array(
					'name'          => 'التذييل ' . $i,
					'id'            => 'footer-' . $i,
					'before_widget' => '<section id="%1$s" class="widget %2$s">',
					'after_widget'  => '</section>',
					'before_title'  => '<h2 class="widget-title">',
					'after_title'   => '</h2>',
				)
			);
		}
	}
);

/*
 * 0.6.8: on altawhed.net WordPress did not write files itself (its «filesystem method» was not «direct», with no FTP
 * details), so uploading the theme and switching versions both failed («تعذّر الوصول إلى ملفات الموقع»), although
 * Site Health showed wp-content and themes writable. Where they are, WordPress writes directly.
 */
add_filter(
	'filesystem_method',
	function ( $method ) {
		return ( 'direct' !== $method && wp_is_writable( WP_CONTENT_DIR ) && wp_is_writable( get_theme_root() ) ) ? 'direct' : $method;
	}
);
