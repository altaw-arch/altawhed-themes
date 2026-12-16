<?php
/**
 * Installable app (PWA): web manifest, service worker, head tags.
 *
 * Both files are served through query URLs (/?baraem_manifest=1 and
 * /?baraem_sw=1) so they work with any permalink setting and no rewrite rules.
 *
 * @package Baraem
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Manifest URL.
 *
 * @return string
 */
function baraem_manifest_url() {
	return add_query_arg( 'baraem_manifest', '1', home_url( '/' ) );
}

/**
 * Service worker URL (must sit at the site root so its scope covers the site).
 *
 * @return string
 */
function baraem_sw_url() {
	return add_query_arg( 'baraem_sw', BARAEM_VER, home_url( '/' ) );
}

/**
 * Manifest data.
 *
 * @return array
 */
function baraem_manifest() {
	$img  = get_template_directory_uri() . '/assets/img/';
	$name = get_bloginfo( 'name' );
	$m = array(
		'id'               => baraem_home_path(),
		'name'             => $name ? $name : 'براعم التوحيد',
		'short_name'       => baraem_text( 'baraem_app_short' ),
		'description'      => baraem_opt( 'baraem_share_text' ),
		'lang'             => 'ar',
		'dir'              => 'rtl',
		'start_url'        => add_query_arg( 'source', 'app', home_url( '/' ) ),
		'scope'            => baraem_home_path(),
		'display'          => 'standalone',
		'orientation'      => 'any',
		'background_color' => baraem_text( 'baraem_app_bg' ),
		'theme_color'      => baraem_text( 'baraem_app_color' ),
		'categories'       => array( 'kids', 'entertainment', 'education' ),
		'icons'            => array(
			array(
				'src'     => $img . 'icon-192.png',
				'sizes'   => '192x192',
				'type'    => 'image/png',
				'purpose' => 'any',
			),
			array(
				'src'     => $img . 'icon-512.png',
				'sizes'   => '512x512',
				'type'    => 'image/png',
				'purpose' => 'any',
			),
			array(
				'src'     => $img . 'icon-maskable-512.png',
				'sizes'   => '512x512',
				'type'    => 'image/png',
				'purpose' => 'maskable',
			),
		),
	);
	// The site icon chosen in WordPress (Settings → General / the Customizer), else the theme's own.
	if ( has_site_icon() ) {
		$m['icons'] = array(
			array( 'src' => get_site_icon_url( 192 ), 'sizes' => '192x192', 'purpose' => 'any' ),
			array( 'src' => get_site_icon_url( 512 ), 'sizes' => '512x512', 'purpose' => 'any' ),
			array( 'src' => get_site_icon_url( 512 ), 'sizes' => '512x512', 'purpose' => 'maskable' ),
		);
	}
	return $m;
}

/**
 * Serve the manifest and the service worker.
 */
function baraem_pwa_endpoints() {
	// phpcs:disable WordPress.Security.NonceVerification.Recommended
	if ( isset( $_GET['baraem_manifest'] ) ) {
		header( 'Content-Type: application/manifest+json; charset=utf-8' );
		header( 'Cache-Control: public, max-age=3600' );
		header( 'X-Robots-Tag: noindex' );
		echo wp_json_encode( baraem_manifest(), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT );
		exit;
	}
	if ( isset( $_GET['baraem_sw'] ) ) {
		header( 'Content-Type: application/javascript; charset=utf-8' );
		header( 'Cache-Control: no-cache' );
		header( 'Service-Worker-Allowed: ' . baraem_home_path() );
		header( 'X-Robots-Tag: noindex' );
		$sw = file_get_contents( get_template_directory() . '/assets/js/sw.js' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
		echo str_replace( '__BARAEM_VER__', esc_js( BARAEM_VER ), $sw ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		exit;
	}
	// phpcs:enable
}
add_action( 'init', 'baraem_pwa_endpoints', 0 );

/**
 * Head tags for the app.
 */
function baraem_pwa_head() {
	$img = get_template_directory_uri() . '/assets/img/';
	?>
<link rel="manifest" href="<?php echo esc_url( baraem_manifest_url() ); ?>">
<meta name="theme-color" content="<?php echo esc_attr( baraem_text( 'baraem_app_color' ) ); ?>">
<meta name="mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-title" content="<?php echo esc_attr( baraem_text( 'baraem_app_short' ) ); ?>">
<meta name="apple-mobile-web-app-status-bar-style" content="default">
	<?php if ( ! has_site_icon() ) : ?>
<link rel="icon" type="image/png" sizes="192x192" href="<?php echo esc_url( $img . 'icon-192.png' ); ?>">
<link rel="apple-touch-icon" href="<?php echo esc_url( $img . 'apple-touch-icon.png' ); ?>">
		<?php
	endif;
}
add_action( 'wp_head', 'baraem_pwa_head', 2 );
