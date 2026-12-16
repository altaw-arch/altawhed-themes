<?php
/**
 * «عن الشيخ» alone, without the site's header or footer, for the window the footer link opens.
 * Its content is made in its own editor, «إعدادات الموقع ← عن الشيخ» (inc/about-design.php, option tawhed_about).
 */
defined( 'ABSPATH' ) || exit;
$tawhed_about = function_exists( 'tawhed_about_get' ) ? tawhed_about_get() : null;
?><!DOCTYPE html>
<html <?php language_attributes(); ?> dir="rtl">
<head>
<meta charset="<?php bloginfo( 'charset' ); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="color-scheme" content="light">
<meta name="robots" content="noindex">
<title><?php echo esc_html( tawhed_about_label() . ' – ' . get_bloginfo( 'name' ) ); ?></title>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700&family=Amiri:wght@400;700&display=swap">
<?php tawhed_icons_preload(); ?><link rel="stylesheet" href="<?php echo esc_url( tawhed_icons_css() . "?ver=" . TAWHED_VERSION ); ?>">
<link rel="stylesheet" href="<?php echo esc_url( TAWHED_URI . '/assets/site/about.css?ver=' . ( function_exists( 'tawhed_asset_ver' ) ? tawhed_asset_ver( 'assets/site/about.css' ) : TAWHED_VERSION ) ); ?>">
<?php if ( function_exists( 'tawhed_palette_css' ) ) { echo '<style>' . tawhed_palette_css() . '</style>'; } // phpcs:ignore -- the site's colours (inc/palette.php) ?>
<style>
body{margin:0;font-family:Cairo,sans-serif;background:var(--cream, #FAF7F0);color:#1F2328;line-height:2;font-size:15.5px}
main{max-width:780px;margin:0 auto;padding:22px 20px 34px}
img{max-width:100%;height:auto}
a{color:var(--burgundy, #7A1F1F)}
</style>
</head>
<body>
<main>
<?php if ( $tawhed_about ) : ?>
	<?php echo tawhed_about_html( $tawhed_about ); // phpcs:ignore WordPress.Security.EscapeOutput -- built escaped ?>
	<script src="<?php echo esc_url( TAWHED_URI . '/assets/site/about.js?ver=' . ( function_exists( 'tawhed_asset_ver' ) ? tawhed_asset_ver( 'assets/site/about.js' ) : TAWHED_VERSION ) ); ?>"></script>
	<script>window.TawhedAbout && TawhedAbout.wire(document.querySelector('main'));</script>
<?php endif; ?>
</main>
</body>
</html>
