<?php
/**
 * «عن الشيخ»: a page of its own, with the site's header, menu and footer (owner, 12 Dec 2026: before, a window over the
 * page, templates/embed-about.php, which stays only for the editor's old links). Address: /about/ (inc/front/routes.php).
 * Its content is made in its own editor, «واجهة الموقع ← عن الشيخ» (inc/about-design.php, option tawhed_about).
 */
defined( 'ABSPATH' ) || exit;
$tawhed_about = function_exists( 'tawhed_about_get' ) ? tawhed_about_get() : null;
add_action(
	'wp_enqueue_scripts',
	fn() => wp_enqueue_style( 'tawhed-about', TAWHED_URI . '/assets/site/about.css', array(), function_exists( 'tawhed_asset_ver' ) ? tawhed_asset_ver( 'assets/site/about.css' ) : TAWHED_VERSION )
);
get_header();
?>
<style>
.tw-about-page{max-width:820px;margin:0 auto}
.tw-about-page .about-body{background:var(--cream, #FAF7F0);border-radius:18px;line-height:2;font-size:calc(15.5px*var(--fz,1))}
.tw-about-page .about-body :where(img:not(.tw-sk-photo img)){max-width:100%;height:auto}
.tw-about-page .about-body a{color:var(--burgundy, #7A1F1F)}
</style>
<div class="wrap tw-about-page sk-own">
  <div class="crumbs"><a href="<?php echo esc_url( tawhed_url( 'home' ) ); ?>">الرئيسية</a><i class="ti ti-chevron-left"></i><span class="cur"><?php echo esc_html( tawhed_about_label() ); ?></span></div>
  <div class="about-body">
	<?php
	if ( $tawhed_about ) {
		echo tawhed_about_html( $tawhed_about ); // phpcs:ignore WordPress.Security.EscapeOutput -- built escaped
	}
	?>
  </div>
</div>
<?php
add_action(
	'wp_footer',
	function () {
		?>
<script data-tp src="<?php echo esc_url( TAWHED_URI . '/assets/site/about.js?ver=' . ( function_exists( 'tawhed_asset_ver' ) ? tawhed_asset_ver( 'assets/site/about.js' ) : TAWHED_VERSION ) ); ?>"></script>
<script data-tp>window.TawhedAbout && TawhedAbout.wire(document.querySelector('.tw-about-page .about-body'));</script>
		<?php
	},
	99
);
get_footer();
