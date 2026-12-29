<?php
/** رأس الصفحة (the original's markup; its words and pictures: «شكل الواجهة» and «هوية الموقع»). The home page and the engine's pages share it. */

defined( 'ABSPATH' ) || exit;
?><!doctype html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo( 'charset' ); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1">
<?php wp_head(); ?>
<script><?php echo gm_head_values(); // phpcs:ignore WordPress.Security.EscapeOutput -- JSON made safe for a script (inc/gm/front.php) ?></script>
<script>/* While the page's data loads, its empty lists show soft placeholder cards (ui.css .tw-ld), so it never looks empty. */document.documentElement.classList.add('tw-ld');document.addEventListener('DOMContentLoaded',function(){document.documentElement.classList.remove('tw-ld');});</script>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<a class="gm-skip gm" href="#tawhed-page">انتقل إلى المحتوى</a>

<header class="gm-site-header gm">
	<div class="gm-wrap gm-bar">
		<a class="gm-brand" href="<?php echo esc_url( home_url( '/' ) ); ?>" rel="home">
			<?php
			$gm_id = tawhed_identity();
			if ( '' !== $gm_id['logo'] ) {
				echo ( $gm_id['logo_id'] ? wp_get_attachment_image( $gm_id['logo_id'], 'full', false, array( 'class' => 'gm-brand-logo', 'alt' => '' ) ) : '' )
					?: '<img class="gm-brand-logo" src="' . esc_url( $gm_id['logo'] ) . '" alt="">'; // phpcs:ignore WordPress.Security.EscapeOutput
			}
			?>
			<span class="gm-brand-text">
				<?php
				$gm_pre  = trim( gm_look( 'brand_pre' ) );
				$gm_name = trim( gm_look( 'brand_name' ) );
				if ( '' !== $gm_pre ) {
					echo '<small class="gm-brand-pre">' . esc_html( $gm_pre ) . '</small>';
				}
				if ( '' !== $gm_name && gm_look( 'show_name_img' ) ) {
					echo '<strong class="gm-brand-name"><img src="' . esc_url( gm_look( 'brand_img' ) ?: gm_img( 'name.png' ) ) . '" alt="' . esc_attr( $gm_name ) . '"></strong>';
				} elseif ( '' !== $gm_name . $gm_pre ) {
					echo '' !== $gm_name ? '<strong>' . esc_html( $gm_name ) . '</strong>' : '';
				} else {
					echo '<strong>' . esc_html( get_bloginfo( 'name' ) ) . '</strong>';
				}
				if ( '' !== $gm_id['sub'] ) {
					echo '<small>' . esc_html( $gm_id['sub'] ) . '</small>';
				}
				?>
			</span>
		</a>

		<nav id="nav" class="gm-nav" aria-label="القائمة الرئيسية">
			<?php
			if ( 'wp' === gm_menu_src() ) {
				wp_nav_menu( array( 'theme_location' => 'primary', 'container' => false, 'menu_class' => 'menu', 'fallback_cb' => false, 'depth' => 2 ) );
			} else {
				$gm_now = gm_current_key();
				echo '<ul class="menu">';
				foreach ( tawhed_get_menu_items() as $gm_m ) {
					$gm_on = $gm_m['key'] === $gm_now;
					echo '<li' . ( $gm_on ? ' class="current-menu-item"' : '' ) . '><a href="' . esc_url( $gm_m['url'] ) . '"' . ( $gm_on ? ' aria-current="page"' : '' ) . '>' . esc_html( $gm_m['label'] ) . '</a></li>';
				}
				echo '</ul>';
			}
			?>
		</nav>

		<div class="gm-tools">
			<button type="button" class="gm-tool" id="search-toggle" aria-haspopup="dialog" aria-controls="search-panel" aria-label="بحث">
				<svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
			</button>
			<button type="button" class="gm-tool" id="font-down" aria-label="تصغير الخط">أ−</button>
			<button type="button" class="gm-tool" id="font-up" aria-label="تكبير الخط">أ+</button>
			<button type="button" class="gm-tool gm-menu-toggle" id="menu-toggle" aria-expanded="false" aria-controls="nav" aria-label="القائمة">
				<svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M4 7h16M4 12h16M4 17h16"/></svg>
			</button>
		</div>
	</div>

	<dialog id="search-panel" class="gm-search-panel" aria-labelledby="search-title">
		<div class="gm-search-head">
			<h2 id="search-title">بحث في الموقع</h2>
			<button type="button" class="gm-tool" id="search-close" aria-label="إغلاق البحث">
				<svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg>
			</button>
		</div>
		<?php get_search_form(); ?>
	</dialog>
</header>
<script>/* The sections stay on one line; where they do not fit, they go behind the menu button (style.css .gm-tight). Here, before the page is drawn, so the header does not jump. */
(function(){
	var h=document.querySelector('.gm-site-header'),b=h.querySelector('.gm-bar'),n=h.querySelector('#nav'),m=n&&n.querySelector('.menu'),t=h.querySelector('#menu-toggle'),w=0;
	if(!m)return;
	h.classList.add('gm-one');
	function fit(){
		h.classList.remove('gm-tight');
		var tight=getComputedStyle(n).display==='none'||getComputedStyle(m).flexDirection==='column'||m.scrollWidth>m.clientWidth+1;
		h.classList.toggle('gm-tight',tight);
		if(!tight&&n.classList.contains('open')){n.classList.remove('open');t.setAttribute('aria-expanded','false');}
	}
	fit();
	window.gmNavFit=fit;
	if(window.ResizeObserver)new ResizeObserver(function(){if(b.clientWidth!==w){w=b.clientWidth;fit();}}).observe(b);
	else addEventListener('resize',fit);
	addEventListener('load',fit);
	if(document.fonts&&document.fonts.ready)document.fonts.ready.then(fit);
})();</script>

<?php /* The page: nav.js puts the next one here without a reload; the header, the footer and the audio player stay. */ ?>
<div id="tawhed-page" tabindex="-1"><?php do_action( 'tawhed_page_start' ); // the page's editors, for the editors' bar (inc/admin/shell.php) ?>
