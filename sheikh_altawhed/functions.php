<?php
/**
 * Theme bootstrap for sheikh_altawhed: one sheikh's site, built over Altawhed_Bilbese (موقع التوحيد – بلبيس): this
 * folder holds only what is its own, tools/build.py joins the two.
 */

defined( 'ABSPATH' ) || exit;

define( 'TAWHED_VERSION', '0.2.110' ); // raise with every release so browsers fetch the new files
define( 'TAWHED_DIR', get_template_directory() );
define( 'TAWHED_URI', get_template_directory_uri() );

define( 'TAWHED_ONE', true ); // one sheikh's site (inc/site-kind.php)

require TAWHED_DIR . '/inc/site-kind.php';
require TAWHED_DIR . '/inc/msh.php';
require TAWHED_DIR . '/inc/content-model.php';
require TAWHED_DIR . '/inc/video-backup.php'; // a YouTube video's copy on the storage
require TAWHED_DIR . '/inc/numbers.php'; // «أرقام العرض»
require TAWHED_DIR . '/inc/seasons.php'; // «ملفات المواسم»
require TAWHED_DIR . '/inc/counters.php'; // the footer's counters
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
require TAWHED_DIR . '/inc/front/data.php';
require TAWHED_DIR . '/inc/front/routes.php';
require TAWHED_DIR . '/inc/front/permalinks.php';
require TAWHED_DIR . '/inc/front/download.php';
require TAWHED_DIR . '/inc/front/assets.php';
require TAWHED_DIR . '/inc/front/share-meta.php';
require TAWHED_DIR . '/inc/front/counts.php';
require TAWHED_DIR . '/inc/front/picks.php';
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
require TAWHED_DIR . '/inc/admin/old-content.php';
require TAWHED_DIR . '/inc/admin/fix-drafts.php';
require TAWHED_DIR . '/inc/admin/fix-series.php'; // «ضمّ المواد إلى سلاسلها»
require TAWHED_DIR . '/inc/admin/importer.php';
require TAWHED_DIR . '/inc/admin/autosetup.php';
require TAWHED_DIR . '/inc/admin/manage.php';
require TAWHED_DIR . '/inc/admin/manage-versions.php';
require TAWHED_DIR . '/inc/admin/updater.php'; // updates from GitHub (altaw-arch/altawhed-themes)
require TAWHED_DIR . '/inc/admin/revert.php';
require TAWHED_DIR . '/inc/admin/upload.php';
require TAWHED_DIR . '/inc/admin/media-library.php';
require TAWHED_DIR . '/inc/admin/safe-names.php';
require TAWHED_DIR . '/inc/admin/file-accounts.php';
require TAWHED_DIR . '/inc/admin/transfer.php'; // «نقل الملفات» from share links, server to server
require TAWHED_DIR . '/inc/admin/relink.php';
require TAWHED_DIR . '/inc/admin/drop-place.php'; // «الملفات»: whose a dropped file is, and its usual folder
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
