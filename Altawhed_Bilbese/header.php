<?php
/**
 * Header: logo (the drop mark + «موقع التوحيد / بلبيس»), search «بحث عن...», and the menu (drag to scroll;
 * the current item is a translucent pill). Markup as in the approved prototype.
 */
defined( 'ABSPATH' ) || exit;
$tawhed_current = tawhed_current_key();
?><!DOCTYPE html>
<html <?php language_attributes(); ?> dir="rtl">
<head>
<meta charset="<?php bloginfo( 'charset' ); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1">
<?php wp_head(); ?>
<script>/* While the page's data loads, its empty lists show soft placeholder cards (ui.css .tw-ld), so it never looks empty. */document.documentElement.classList.add('tw-ld');document.addEventListener('DOMContentLoaded',function(){document.documentElement.classList.remove('tw-ld');});</script>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<script>window.TAWHED_SITE=<?php echo wp_json_encode( tawhed_brand()['name'], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP ); ?>;window.TAWHED_SITE_FULL=<?php echo wp_json_encode( tawhed_brand_full(), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP ); ?>;window.TAWHED_NUM=<?php echo wp_json_encode( tawhed_numbers() ); ?>;window.TAWHED_ORG=<?php echo wp_json_encode( tawhed_brand()['org'], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP ); ?>;</script>
<?php echo '<script>' . ( function_exists( 'tawhed_scheme_default_js' ) ? tawhed_scheme_default_js() : '' ) . file_get_contents( TAWHED_DIR . '/assets/site/scheme.js' ) . '</script>'; // phpcs:ignore -- the theme's own file, inline so the chosen mode applies before the page is drawn ?>
<header class="hdr">
  <div class="hdr-top">
    <a class="logo" href="<?php echo esc_url( home_url( '/' ) ); ?>" aria-label="<?php echo esc_attr( tawhed_brand_full() . '، الصفحة الرئيسية' ); ?>"><?php echo tawhed_logo_html() . tawhed_logo_text_html(); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped inside (inc/brand.php) ?></a>
    <form class="search" role="search" method="get" action="<?php echo esc_url( home_url( '/' ) ); ?>"><input name="s" value="<?php echo esc_attr( get_search_query() ); ?>" placeholder="بحث عن..." aria-label="بحث"><button aria-label="بحث"><i class="ti ti-search"></i></button></form>
    <button type="button" class="scheme-btn" id="schemeBtn" aria-label="الوضع الداكن"><i class="ti ti-moon" aria-hidden="true"></i></button>
  </div>
  <nav class="nav" id="nav" aria-label="القائمة الرئيسية"><div class="nav-in">
    <a class="nav-logo" href="<?php echo esc_url( home_url( '/' ) ); ?>" aria-label="الصفحة الرئيسية" tabindex="-1"><?php echo tawhed_logo_html(); // phpcs:ignore WordPress.Security.EscapeOutput ?></a>
    <?php foreach ( tawhed_menu_items() as list( $key, $label, $url ) ) : ?><a<?php echo $key === $tawhed_current ? ' class="on" aria-current="page"' : ''; ?><?php echo 'library' === $key ? ' data-sub="library"' : ''; ?> href="<?php echo esc_url( $url ); ?>"><?php echo esc_html( $label ); ?><?php echo 'library' === $key ? ' <i class="ti ti-chevron-down nav-caret" aria-hidden="true"></i>' : ''; ?></a><?php endforeach; ?>
  </div></nav>
  <?php /* More of the menu on that side: for the finger and the mouse only (the keyboard moves the menu by itself). */ ?>
  <button type="button" class="nav-go l" tabindex="-1" aria-hidden="true" hidden><i class="ti ti-chevron-left"></i></button><button type="button" class="nav-go r" tabindex="-1" aria-hidden="true" hidden><i class="ti ti-chevron-right"></i></button>
</header>
<?php
// «المكتبة» opens its three sections on hover (outside the menu, which scrolls sideways on narrow screens).
$tawhed_lib = array_filter(
	array(
		array( 'books', 'الكتب', 'ti-books', 'tawhed_book' ),
		array( 'articles', 'المقالات', 'ti-article', 'tawhed_article' ),
		array( 'magazine', 'مجلة التوحيد', 'ti-news', 'tawhed_magazine' ),
	),
	fn( $x ) => ( wp_count_posts( $x[3] )->publish ?? 0 ) > 0
);
// Since 0.6.8 the three sections are menu items themselves (tawhed_menu_items()): the submenu only if «المكتبة» is still one.
if ( $tawhed_lib && in_array( 'library', array_column( tawhed_menu_items(), 0 ), true ) ) :
	?>
<div class="nav-sub" id="navSub-library" role="menu" aria-label="أقسام المكتبة" hidden>
	<?php foreach ( $tawhed_lib as list( $k, $l, $ic ) ) : ?><a role="menuitem" href="<?php echo esc_url( tawhed_url( $k ) ); ?>"><i class="ti <?php echo esc_attr( $ic ); ?>"></i><?php echo esc_html( $l ); ?></a><?php endforeach; ?>
</div>
<script>(function(){if(!matchMedia('(hover:hover)').matches)return;var t=document.querySelector('#nav [data-sub="library"]'),m=document.getElementById('navSub-library'),h=0;if(!t||!m)return;
var shut=false;/* a choice was just made: closed until the pointer leaves */
function show(){if(shut)return;clearTimeout(h);var r=t.getBoundingClientRect();m.hidden=false;m.style.top=(r.bottom+6)+'px';m.style.right=Math.max(8,innerWidth-r.right-(m.offsetWidth-r.width)/2)+'px';m.classList.add('open');}
function hide(){h=setTimeout(function(){m.classList.remove('open');m.hidden=true;},180);}
function close(){clearTimeout(h);m.classList.remove('open');m.hidden=true;shut=true;if(document.activeElement&&m.contains(document.activeElement))document.activeElement.blur();}
/* The page changes without reloading (nav.js) while the pointer is still over the menu: it closes on the click itself. */
m.addEventListener('click',function(e){if(e.target.closest('a'))close();});t.addEventListener('click',close);
t.addEventListener('mouseleave',function(){shut=false;});m.addEventListener('mouseleave',function(){shut=false;});
t.addEventListener('mouseenter',show);t.addEventListener('mouseleave',hide);t.addEventListener('focus',show);m.addEventListener('mouseenter',function(){clearTimeout(h);});m.addEventListener('mouseleave',hide);
m.addEventListener('focusout',function(e){if(!m.contains(e.relatedTarget))hide();});addEventListener('scroll',function(){if(!m.hidden){m.classList.remove('open');m.hidden=true;}},{passive:true});})();</script>
<?php endif; ?>
<div class="gold-line"></div>
<script>/* On scrolling down the menu follows at the top with the logo only; back at the top it returns to its place. */
(function(){var h=document.querySelector('.hdr'),n=document.getElementById('nav'),top=h.querySelector('.hdr-top'),on=false,tick=false;
function at(){var y=top.getBoundingClientRect().bottom+scrollY;return y;}
function set(v){if(v===on)return;on=v;if(v){h.style.setProperty('--navh',n.offsetHeight+'px');h.classList.add('stuck');document.documentElement.style.setProperty('--navh-fixed',n.offsetHeight+'px');}else{h.classList.add('unsticking');h.classList.remove('stuck');setTimeout(function(){h.classList.remove('unsticking');},300);}}
function chk(){tick=false;var y=scrollY,lim=at();set(on?y>lim-10:y>lim+60);}
addEventListener('scroll',function(){if(!tick){tick=true;requestAnimationFrame(chk);}},{passive:true});addEventListener('resize',chk);chk();})();
/* The menu's edges (assets/site/ui.css): which side has more of it, and where its visible part begins and ends. */
(function(){var h=document.querySelector('.hdr'),n=document.getElementById('nav'),b=n.querySelector('.nav-in'),L=h.querySelector('.nav-go.l'),R=h.querySelector('.nav-go.r'),t=false;
function draw(){t=false;var max=n.scrollWidth-n.clientWidth,p=Math.abs(n.scrollLeft),l=max>2&&p<max-2,r=max>2&&p>2;
n.classList.toggle('fade-l',l);n.classList.toggle('fade-r',r);L.hidden=!l;R.hidden=!r;h.style.setProperty('--nav-go',n.clientHeight+'px');
if(l||r){var x=n.getBoundingClientRect(),y=b.getBoundingClientRect();b.style.setProperty('--nl',(x.left-y.left)+'px');b.style.setProperty('--nr',(x.right-y.left)+'px');}}
function ask(){if(!t){t=true;requestAnimationFrame(draw);}}
function go(d){n.scrollBy({left:d*Math.max(120,n.clientWidth*.6),behavior:matchMedia('(prefers-reduced-motion: reduce)').matches?'auto':'smooth'});}
L.addEventListener('click',function(){go(-1);});R.addEventListener('click',function(){go(1);});
n.addEventListener('scroll',draw,{passive:true});addEventListener('resize',ask);if(window.ResizeObserver){var o=new ResizeObserver(ask);o.observe(n);o.observe(b);}
if(document.fonts&&document.fonts.ready)document.fonts.ready.then(ask);draw();})();</script>
<div id="tawhed-page"><?php /* The page area (it takes the screen's height the header and footer leave, so a short page keeps the footer at the bottom): nav.js swaps it on navigation; the header above and the footer, toast and audio player after it stay. */ ?><?php do_action( 'tawhed_page_start' ); ?>
