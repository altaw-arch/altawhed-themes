<?php
/**
 * «عن الجمعية» alone, without the site's header or footer, for the window the footer link opens.
 * Its content is made in its own editor, «واجهة الموقع ← عن الجمعية» (inc/about-design.php, option tawhed_about).
 */
defined( 'ABSPATH' ) || exit;
$tawhed_about = function_exists( 'tawhed_about_get' ) ? tawhed_about_get() : null;
?><!DOCTYPE html>
<html <?php language_attributes(); ?> dir="rtl">
<head>
<meta charset="<?php bloginfo( 'charset' ); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="color-scheme" content="light dark">
<meta name="robots" content="noindex">
<title><?php echo esc_html( tawhed_about_label() ); ?></title>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700&display=swap">
<?php tawhed_icons_preload(); ?><link rel="stylesheet" href="<?php echo esc_url( tawhed_icons_css() . "?ver=" . TAWHED_VERSION ); ?>">
<link rel="stylesheet" href="<?php echo esc_url( TAWHED_URI . '/assets/site/about.css?ver=' . ( function_exists( 'tawhed_asset_ver' ) ? tawhed_asset_ver( 'assets/site/about.css' ) : TAWHED_VERSION ) ); ?>">
<style>
body{margin:0;font-family:Cairo,sans-serif;background:var(--p-cream, #FAF7F0);color:#1F2328;line-height:2;font-size:15.5px}
main{max-width:760px;margin:0 auto;padding:22px 20px}
h1{font-size:22px;color:#7A1F1F;margin:0 0 10px}
img{max-width:100%;height:auto;border-radius:12px}
a{color:var(--burgundy, #7A1F1F)}
@media (prefers-color-scheme: dark){body{background:#15100F;color:#EDE6DA}h1,a{color:#E9C96A}}
</style>
</head>
<body>
<?php echo '<script>' . ( function_exists( 'tawhed_scheme_default_js' ) ? tawhed_scheme_default_js() : '' ) . file_get_contents( TAWHED_DIR . '/assets/site/scheme.js' ) . '</script>'; // phpcs:ignore -- the theme's own file: the box follows the light / dark mode chosen on the site ?>
<main>
<?php if ( $tawhed_about ) : ?>
	<?php echo tawhed_about_html( $tawhed_about ); // phpcs:ignore WordPress.Security.EscapeOutput -- built escaped ?>
	<script src="<?php echo esc_url( TAWHED_URI . '/assets/site/about.js?ver=' . ( function_exists( 'tawhed_asset_ver' ) ? tawhed_asset_ver( 'assets/site/about.js' ) : TAWHED_VERSION ) ); ?>"></script>
	<script>window.TawhedAbout && TawhedAbout.wire(document.querySelector('main'));</script>
<?php endif; ?>
</main>
</body>
</html>
