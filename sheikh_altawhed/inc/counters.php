<?php
/**
 * The footer's counters (owner, 22 Dec 2026): a slim white card resting on the footer's edge, one column for each
 * section with how many items it has; the numbers count up when the visitor reaches them, once for each page opened.
 *
 * The totals come from the site's own data (tawhed_front_totals(), stored with the data files), so a counter always
 * says what its section's page says. The sections, their names and their order are the menu's.
 * Settings: «أرقام العرض» (foot_on: shown or not; foot_min: a section with fewer items has no counter).
 * Look: assets/site/chrome.css (.fcnt).
 */

defined( 'ABSPATH' ) || exit;

/** How many items each section's page lists: menu key => count. $data: tawhed_front_build(). */
function tawhed_front_totals( $data ) {
	$site  = $data['site'];
	$audio = $data['audio'];
	$sound = count( $audio['SINGLES'] );
	foreach ( $audio['SERIES'] as $s ) { // the audio page lists the lessons too (archive-tawhed_audio.php)
		$sound += count( array_filter( $s['lessons'], fn( $l ) => ! empty( $l['mp3'] ) || ! empty( $l['yt'] ) ) );
	}
	return array(
		'videos'        => count( $site['VIDEOS'] ),
		'audio'         => $sound,
		'recitations'   => count( $audio['RECITATIONS'] ),
		'books'         => count( $site['BOOKS'] ),
		'articles'      => count( $site['ARTICLES'] ?? array() ),
		'consultations' => count( $site['QA'] ),
		'msh'           => count( $site['MSH'] ?? array() ),
		'series'        => count( $audio['SERIES'] ),
	);
}

/** The counters shown: [[name, address, count], …]; empty when turned off or when no section has enough items. */
function tawhed_foot_counters() {
	if ( ! tawhed_num( 'foot_on' ) ) {
		return array();
	}
	$totals = tawhed_front_data_file()['totals'] ?? array();
	$out    = array();
	foreach ( tawhed_menu_items() as list( $key, $label, $url ) ) {
		$n = (int) ( $totals[ $key ] ?? 0 );
		if ( $n >= max( 1, tawhed_num( 'foot_min' ) ) ) {
			$out[] = array( $label, $url, $n );
		}
	}
	return $out;
}

/** Printed by footer.php right before the footer's bar, outside the page area: it stays while pages are swapped. */
function tawhed_foot_counters_html() {
	$list = tawhed_foot_counters();
	if ( ! $list ) {
		return;
	}
	echo '<nav class="fcnt' . ( count( $list ) > 5 ? ' many' : '' ) . ( count( $list ) > 6 ? ' more' : '' ) . '" id="fcnt" aria-label="أقسام الموقع وعدد موادها" style="--n:' . count( $list ) . '">';
	foreach ( $list as list( $label, $url, $n ) ) {
		$num = number_format( $n );
		echo '<a href="' . esc_url( $url ) . '" aria-label="' . esc_attr( $label . ': ' . $num ) . '"><b data-n="' . (int) $n . '">' . esc_html( $num ) . '</b><span>' . esc_html( $label ) . '</span></a>';
	}
	echo '</nav>';
	?>
<script>(function(){var box=document.getElementById('fcnt');if(!box||!('IntersectionObserver' in window)||matchMedia('(prefers-reduced-motion: reduce)').matches)return;
var ns=[].slice.call(box.querySelectorAll('b')),run=0,io=null,zero=function(){run++;ns.forEach(function(el){put(el,0);});};
function put(el,v){el.textContent=String(v).replace(/\B(?=(\d{3})+$)/g,',');}
function play(){var me=++run,t0=performance.now();requestAnimationFrame(function f(now){if(me!==run)return;var more=false;
ns.forEach(function(el,i){var t=Math.max(0,Math.min(1,(now-t0-i*130)/1500));put(el,Math.round(+el.dataset.n*(1-Math.pow(1-t,4))));if(t<1)more=true;});if(more)requestAnimationFrame(f);});}
/* Waiting at zero until reached; again for each page opened (nav.js swaps pages without a reload). */
function arm(){zero();if(io)io.disconnect();io=new IntersectionObserver(function(es){if(es.some(function(e){return e.isIntersecting;})){io.disconnect();play();}},{threshold:.4});io.observe(box);}
/* Watched only once the page's lists are filled: before that the footer stands high, in view, and it would count too early. */
zero();document.addEventListener('DOMContentLoaded',arm);addEventListener('tawhed:enter',arm);})();
/* The floating strips («اخترنا لك», install) never cover the counters: at the end of a long page they step aside (so does
   the floating search on narrow screens); on a short page, where the counters are always in view, they stand above them. */
(function(){var box=document.getElementById('fcnt'),d=document.documentElement;if(!box||!('IntersectionObserver' in window))return;
var on=false;function set(){var long=d.scrollHeight>innerHeight+200;d.classList.toggle('fcnt-in',on&&long);d.classList.toggle('fcnt-low',on&&!long);
if(on&&!long)d.style.setProperty('--fcnt-up',Math.round(d.scrollHeight-scrollY-box.getBoundingClientRect().top-(parseFloat(getComputedStyle(d).getPropertyValue('--player-h'))||0)+10)+'px');}
new IntersectionObserver(function(es){on=es[es.length-1].isIntersecting;set();},{threshold:.3}).observe(box);
addEventListener('resize',set);addEventListener('tawhed:enter',set);})();</script>
	<?php
}
