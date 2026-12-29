<?php
/* Ported from the approved prototype page index.html by port.js. Edit the prototype and re-run the port, or edit here and keep both in step. */
defined( 'ABSPATH' ) || exit;
get_header();
?>
<link rel="stylesheet" href="<?php echo esc_url( TAWHED_URI . '/assets/vendor/plyr/plyr.css' ); ?>">
<link rel="preload" as="script" href="<?php echo esc_url( TAWHED_URI . '/assets/vendor/plyr/plyr.polyfilled.min.js' ); ?>">
<style>
:root{ --ink:#1F2328; --ink-2:#4B5563; } /* the brand colours come from the site's palette (inc/palette.php) */
*{box-sizing:border-box}
body{margin:0;font-family:Cairo,sans-serif;background:var(--cream);color:var(--ink)}
a{color:inherit;text-decoration:none}

/* Header */
.hdr{background:linear-gradient(232deg,var(--hdr-a, #6D0404) 0%,var(--hdr-b, #004900) 100%)}
.hdr-top{max-width:1240px;margin:auto;padding:14px 18px;display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap}
.logo{display:flex;align-items:center;gap:10px}
/* Water-drop logo, shown alone. The demo crops it from the site header image; the theme uses its own file. */
.logo-drop{display:block;height:54px;aspect-ratio:140/243;flex:none;background:url("<?php echo esc_url( TAWHED_URI . '/assets/site/logo-mark.png' ); ?>") no-repeat center/contain;filter:drop-shadow(0 1px 2px rgba(0,0,0,.25))}
.logo-name{font-family:Cairo,sans-serif;font-size:21px;font-weight:700;color:#fff;line-height:1.25}
.logo-sub{font-family:Cairo,sans-serif;font-size:13px;font-weight:600;color:var(--gold-l, #E9C96A);line-height:1.2}
.search{display:flex;background:#fff;border-radius:8px;overflow:hidden;flex:0 1 280px}
.search input{border:0;flex:1;font-family:Cairo;font-size:13px;padding:0 10px;height:36px;outline:none}
.search button{border:0;background:var(--gold);padding:0 12px;cursor:pointer}
/* As on every other page (it was a flex box here, which centred the menu on this page only). */
.nav{overflow-x:auto;scrollbar-width:none;white-space:nowrap;cursor:grab;user-select:none;padding:6px 10px;background:rgba(0,0,0,.18);border-top:.5px solid rgba(255,255,255,.18)}
.nav::-webkit-scrollbar{display:none}
.nav-in{max-width:1180px;margin:auto;display:flex;gap:2px}
.nav a{flex:none;padding:5px 13px;font-size:13px;color:var(--gold-t, #E9DFC4);border-radius:20px;-webkit-user-drag:none}
.nav a:hover{color:#fff;background:rgba(255,255,255,.07)}
.nav a.on{color:#fff;font-weight:600;background:rgba(255,255,255,.18)}
.gold-line{height:3px;background:var(--gold)}

/* Breadcrumbs (shared component) */
.crumbs{max-width:1240px;margin:auto;padding:14px 18px 0;font-size:13px;color:var(--ink-2);display:flex;gap:6px;align-items:center;flex-wrap:wrap}
.crumbs a:hover{color:var(--burgundy)}
.crumbs .cur{color:var(--burgundy);font-weight:600}

/* Watch layout */
.watch{max-width:1240px;margin:auto;padding:14px 18px 18px;display:grid;grid-template-columns:minmax(0,1fr) 340px;gap:22px}
@media(max-width:900px){.watch{grid-template-columns:1fr}}
/* The suggestions list scrolls inside itself and never makes the page longer: on wide screens it is as tall as the video
   column; on narrow screens, below the video, it has a fixed height. */
@media(max-width:900px){.watch>aside #list{max-height:min(520px,65vh);overflow-y:auto;scrollbar-width:thin;scrollbar-color:rgba(var(--burgundy-rgb, 122,31,31),.35) transparent}}
@media(min-width:901px){.watch>aside{contain:size;display:flex;flex-direction:column;min-height:0}.watch>aside #list{flex:1 1 0;min-height:0;overflow-y:auto;padding-inline-end:4px;scrollbar-width:thin;scrollbar-color:rgba(var(--burgundy-rgb, 122,31,31),.35) transparent}}

/* Player theme (Plyr) */
/* The player's frame is there from the first paint, before the player library has loaded (it pushed the page down when
   it came), with the video's picture in it; a vertical video (a short) gets a narrow frame no taller than most of the
   screen, centred, instead of a giant one (owner's request, 10 Dec 2026). */
.player-wrap{border-radius:14px;overflow:hidden;background:#000 center/cover no-repeat;position:relative;aspect-ratio:16/9}
.player-wrap.vert{aspect-ratio:9/16;height:min(72vh,640px);width:auto;max-width:100%;margin-inline:auto}
#playerHost,#playerHost>.plyr{height:100%}
#playerHost{container-type:inline-size}
/* The volume (owner's request, 10 Dec 2026): the button after the progress bar. On a wide player its slider slides out to
   the button's right on hover (or a first tap on a touch screen), the progress bar giving it the room, and goes back
   after; nothing is covered (the settings, with the speed, stay in view). On a narrow player it opens upward (below). */
.player-wrap .plyr__controls{column-gap:8px}
.player-wrap .plyr__volume{position:relative;flex:none;min-width:0;max-width:none;width:auto} /* flex:none: never squeezed under the next button */
.player-wrap .plyr__volume input[type="range"]{width:0;min-width:0;opacity:0;margin:0;transition:width .2s ease,opacity .2s ease,margin .2s ease}
.player-wrap .plyr__volume:is(:hover,:focus-within,.open) input[type="range"]{width:70px;opacity:1;margin-inline:6px 2px}
.player-wrap .plyr__volume:is(:hover,:focus-within,.open) .plyr__tooltip{display:none!important} /* the button's label («كتم») sat under the open slider */
.player-wrap .plyr__progress__container{flex:1 1 auto;min-width:70px}
/* A narrow player (a phone, or the frame of a vertical video): the 10-second jumps and the length step aside, so the
   progress bar keeps a usable width. */
@container (max-width: 520px){
  .plyr [data-plyr="rewind"],.plyr [data-plyr="fast-forward"],.plyr .plyr__time--duration{display:none!important}
  /* …and the volume slider opens upward, standing on its button (no room beside it). */
  .player-wrap .plyr__volume input[type="range"]{position:absolute;left:50%;bottom:calc(100% + 54px);width:90px;margin:0;padding:8px 10px;box-sizing:content-box;transform:translateX(-50%) rotate(-90deg);background:#141010;box-shadow:0 4px 14px rgba(0,0,0,.45);border-radius:10px;z-index:6;opacity:0;visibility:hidden;transition:opacity .15s,visibility .15s}
  .player-wrap .plyr__volume:is(:hover,:focus-within,.open) input[type="range"]{width:90px;margin:0;opacity:1;visibility:visible}
  .player-wrap .plyr__volume:is(:hover,.open)::after{content:"";position:absolute;left:-8px;right:-8px;bottom:100%;height:120px} /* the pointer crosses to it without closing it */
}
/* Play / pause and the 10-second jumps in the middle of the picture, as the well-known players have them (owner's request,
   10 Dec 2026): shown with the controls (a tap, the mouse moving, or paused), hidden while it plays untouched. */
.player-wrap .tw-center{position:absolute;inset:0;z-index:3;display:flex;align-items:center;justify-content:center;gap:clamp(18px,8cqw,48px);pointer-events:none;opacity:0;transition:opacity .2s}
.player-wrap .plyr:not(.plyr--hide-controls) .tw-center,.player-wrap .plyr--paused .tw-center{opacity:1}
.player-wrap .tw-center button{all:unset;box-sizing:border-box;pointer-events:auto;cursor:pointer;display:flex;align-items:center;justify-content:center;border-radius:50%;color:#fff;background:rgba(0,0,0,.45);width:52px;height:52px;font-size:26px;transition:background .15s,transform .15s}
.player-wrap .tw-center button:hover{background:rgba(0,0,0,.65);transform:scale(1.06)}
.player-wrap .tw-center .tw-pp{width:72px;height:72px;font-size:34px;background:var(--gold, #C9A24A);color:#1C1C1C}
.player-wrap .tw-center .tw-pp:hover{background:#E9C96A}
.player-wrap .tw-center button:focus-visible{outline:2px solid #fff;outline-offset:3px}
@container (max-width: 520px){.player-wrap .plyr__controls [data-plyr="play"]{display:none!important}.player-wrap .tw-center button{width:46px;height:46px;font-size:23px}.player-wrap .tw-center .tw-pp{width:62px;height:62px;font-size:30px}}
.player-wrap .plyr__video-wrapper,.player-wrap .plyr__video-embed{height:100%;padding-bottom:0!important;aspect-ratio:auto!important}
.player-wrap video{width:100%;height:100%;object-fit:contain}
.player-wrap .plyr{--plyr-color-main:var(--gold);--plyr-video-control-color:#fff;--plyr-video-control-color-hover:#1C1C1C;
  --plyr-font-family:Cairo,sans-serif;--plyr-badge-background:var(--burgundy);--plyr-menu-background:#fff;--plyr-menu-color:var(--ink);
  --plyr-range-thumb-background:#fff;--plyr-video-range-track-background:rgba(255,255,255,.3);--plyr-control-radius:8px;border-radius:14px}
.plyr--video .plyr__controls{background:linear-gradient(transparent,rgba(0,0,0,.75));padding-top:30px}
.plyr__control--overlaid{background:var(--gold)!important;color:#1C1C1C!important;padding:22px!important}
.plyr__control--overlaid svg{width:22px;height:22px}
.resume{position:absolute;top:10px;left:10px;z-index:5;background:rgba(0,0,0,.75);color:#fff;font-size:12px;padding:5px 10px;border-radius:8px;display:none;gap:8px;align-items:center}
.altbar{display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:6px 12px;margin-top:8px;font-size:13px;color:var(--ink-2)}
.altbar[hidden]{display:none}
.altbar button{font:600 13px Cairo,sans-serif;border:1px solid var(--gold);border-radius:8px;padding:5px 12px;cursor:pointer;background:transparent;color:inherit}
.altbar button:hover,.altbar.call button{background:var(--gold);color:#1C1C1C}
.resume button{font-family:Cairo;font-size:12px;border:0;border-radius:6px;padding:2px 8px;cursor:pointer;background:var(--gold)}

h1{font-size:20px;font-weight:600;margin:14px 0 10px;line-height:1.5}
.channel{display:flex;align-items:center;gap:12px;flex-wrap:wrap}
.avatar{width:46px;height:46px;border-radius:50%;background:var(--burgundy);color:var(--gold-t, #E9D9A6);display:flex;align-items:center;justify-content:center;font-size:15px;border:2px solid var(--gold);flex:none}
.ch-name{font-size:15px;font-weight:600}.ch-meta{font-size:12px;color:var(--ink-2)}
/* More than one sheikh: each one's photo and name side by side, each leading to his page (as in a shared YouTube channel). */
.ch-one{display:flex;align-items:center;gap:12px;flex:1;min-width:140px}
.chans{display:flex;flex-wrap:wrap;gap:8px 10px;flex:1;min-width:0}
.ch-one[hidden],.chans[hidden],.btn[hidden]{display:none!important} /* over the site-wide «.btn:has(> i.ti)» display rule */
.chans{gap:10px 22px}
.chan{display:inline-flex;align-items:center;gap:10px;color:var(--ink)}
.chan .ch-name{font-size:15px}
.chan:hover .sk-n{text-decoration:underline;text-underline-offset:5px}
.btn{border-radius:20px;padding:7px 15px;font-size:13px;font-family:Cairo;cursor:pointer;display:inline-flex;align-items:center;gap:6px;border:0}
.btn-primary{background:var(--burgundy);color:#fff}
.btn-ghost{background:#fff;border:.5px solid var(--line);color:var(--ink)}
.btn-ic{width:36px;height:36px;padding:0;justify-content:center;font-size:18px;text-decoration:none}
.desc{background:var(--sand);border-radius:12px;padding:12px 14px;margin-top:14px;font-size:14px;line-height:1.9}
.desc .meta{font-size:12px;color:var(--ink-2);margin-bottom:4px}
.desc .meta a{color:var(--green)}
/* The video's attachments, under its description (inside the same box, so they follow its light and dark colours). */
.vatt{margin-top:10px;padding-top:6px;border-top:.5px solid var(--line)}
.vatt[hidden]{display:none}
.vatt b{display:flex;align-items:center;gap:6px;font-size:13px;margin:2px 0}
.vatt a{display:flex;align-items:center;gap:8px;padding:6px 0;color:inherit;text-decoration:none;font-size:14px}
.vatt a i{font-size:18px;color:var(--green);flex:none}
.vatt a:hover span{text-decoration:underline;text-underline-offset:4px}

/* Suggestions */
.filters{display:flex;gap:6px;margin-bottom:12px;overflow-x:auto;scrollbar-width:none}
.filters button{font-family:Cairo;font-size:12px;padding:4px 12px;border-radius:20px;background:#fff;border:.5px solid var(--line);color:var(--ink-2);cursor:pointer;white-space:nowrap}
.filters button.on{background:var(--ink);color:#fff;border-color:var(--ink)}
.filters button[hidden]{display:none}
.sg{display:flex;gap:10px;padding:6px;border-radius:10px;cursor:pointer;margin-bottom:4px}
.sg:hover{background:var(--sand)}
.sg.playing{background:var(--sand);outline:1px solid var(--gold)}
.thumb{width:150px;flex:none;aspect-ratio:16/9;border-radius:8px;position:relative;overflow:hidden;background:var(--deep, #3B0F0F) center/cover}
.thumb .dur{position:absolute;bottom:4px;left:4px;background:rgba(0,0,0,.8);color:#fff;font-size:11px;padding:0 5px;border-radius:4px}
.sg p{margin:0 0 2px;font-size:13px;font-weight:600;line-height:1.5}
.sg small{display:block;font-size:12px;color:var(--ink-2)}
.sg .sgch{display:flex;align-items:center;gap:6px;margin:2px 0}
.mini{width:22px;height:22px;border-radius:50%;background:var(--burgundy);color:var(--gold-t, #E9D9A6);font-size:9px;display:inline-flex;align-items:center;justify-content:center;flex:none;border:1px solid var(--gold)}

/* The suggestions' places while the site's data comes (owner, 15 Dec 2026: the page showed empty first). */
.sg.sk{cursor:default}.sg.sk:hover{background:none}
.sg.sk .thumb,.sg.sk .skl{background:var(--line);animation:tw-skp 1.2s ease-in-out infinite}
.sg.sk .skl{display:block;height:11px;border-radius:6px;margin:8px 0}.sg.sk .skl.s{width:55%}
@keyframes tw-skp{50%{opacity:.45}}
@media (prefers-reduced-motion:reduce){.sg.sk .thumb,.sg.sk .skl{animation:none}}
.note{max-width:1240px;margin:0 auto 24px;padding:0 18px;font-size:12px;color:var(--ink-2)}
kbd{background:#fff;border:.5px solid var(--line);border-radius:4px;padding:0 5px;font-family:inherit}
</style>
<?php
// This video, written in the page from the start (owner, 15 Dec 2026: the page came empty, then filled once the site's
// data and the player had loaded); the page's script then writes the same again.
$tawhed_vp   = get_queried_object();
$tawhed_vt   = tawhed_data_title( $tawhed_vp );
$tawhed_vcat = get_the_terms( $tawhed_vp->ID, 'tawhed_video_cat' );
$tawhed_vcat = $tawhed_vcat && ! is_wp_error( $tawhed_vcat ) ? $tawhed_vcat[0]->name : '';
$tawhed_vdt  = date_i18n( "j/\u{200F}n/\u{200F}Y", strtotime( $tawhed_vp->post_date ) );
?>
<div class="crumbs">
  <a href="<?php echo esc_url( tawhed_url( 'home' ) ); ?>">الرئيسية</a><i class="ti ti-chevron-left"></i>
  <a href="<?php echo esc_url( tawhed_url( 'videos' ) ); ?>">مرئيات</a><i class="ti ti-chevron-left"></i>
  <span class="cur" id="crumbCur"><?php echo esc_html( $tawhed_vt ); ?></span>
</div>
<main class="watch">
  <section>
    <?php
    $tawhed_pv  = get_queried_object_id();
    $tawhed_pvy = 'youtube' === get_post_meta( $tawhed_pv, 'tawhed_media_kind', true ) ? tawhed_safe_yt( get_post_meta( $tawhed_pv, 'tawhed_youtube_id', true ) ) : '';
    $tawhed_pvi = get_the_post_thumbnail_url( $tawhed_pv, 'large' ) ?: ( $tawhed_pvy ? 'https://i.ytimg.com/vi/' . rawurlencode( $tawhed_pvy ) . '/hqdefault.jpg' : '' );
    ?>
    <div class="player-wrap<?php echo get_post_meta( $tawhed_pv, 'tawhed_is_short', true ) ? ' vert' : ''; ?>"<?php echo $tawhed_pvi ? ' style="background-image:url(' . esc_url( $tawhed_pvi ) . ')"' : ''; ?>>
      <div class="resume" id="resume"><span id="resumeText"></span><button id="resumeBtn">متابعة</button></div>
      <div id="playerHost"></div>
    </div>
    <div class="altbar" id="altBar" hidden><span id="altText" role="status"></span><button type="button" id="altBtn"></button></div>

    <h1 id="title"><?php echo esc_html( $tawhed_vt ); ?></h1>
    <div class="channel">
      <div class="ch-one" id="chOne" hidden><div class="avatar" id="avatar"></div>
      <div style="flex:1;min-width:140px"><div class="ch-name" id="sheikh"></div><div class="ch-meta" id="sheikhMeta"></div></div></div>
      <div class="chans" id="chans" hidden></div>
      <a class="btn btn-ghost btn-ic" id="dlBtn" href="#" download hidden aria-label="تحميل" title="تحميل"><i class="ti ti-download" aria-hidden="true"></i></a>
      <button class="btn btn-ghost btn-ic" id="shareBtn" data-share aria-label="مشاركة" title="مشاركة"><i class="ti ti-share" aria-hidden="true"></i></button>
    </div>
    <div class="desc">
      <div class="meta" id="meta"><?php echo esc_html( $tawhed_vdt ) . ( $tawhed_vcat ? ' · <span>' . esc_html( $tawhed_vcat ) . '</span>' : '' ); ?></div>
      <div id="desc"><?php echo esc_html( tawhed_plain_text( $tawhed_vp->post_content, $tawhed_vp->post_title ) ); ?></div>
      <div class="vatt" id="vatt" hidden></div>
    </div>
  </section>

  <aside>
    <div class="filters" id="filters">
      <button data-f="sheikh">للشيخ</button>
      <button data-f="sug">مقترح</button>
    </div>
    <div id="list"><?php echo str_repeat( '<div class="sg sk" aria-hidden="true"><div class="thumb"></div><div style="flex:1;min-width:0"><i class="skl"></i><i class="skl s"></i></div></div>', 6 ); ?></div>
  </aside>
</main>
<?php
add_action(
	'wp_footer',
	function () {
		echo '<script data-tp>window.TAWHED_CURRENT = ' . wp_json_encode( 'v' . get_queried_object_id(), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG ) . ";</script>\n";
		// This video itself, for when the site's data does not list it yet (it is rebuilt at most once a minute for visitors,
		// so a video shared the moment it is published would otherwise open another video, or nothing on a site with no
		// other video). The same fields as its entry in the data (inc/front/data.php), the few the player needs.
		$tawhed_v   = get_queried_object();
		$tawhed_src = tawhed_video_source( $tawhed_v->ID ); // YouTube or a file, and YouTube's copy on the storage
		$tawhed_sk  = get_the_terms( $tawhed_v->ID, 'tawhed_sheikh' );
		$tawhed_cur = array(
			'id'     => 'v' . $tawhed_v->ID,
			'yt'     => $tawhed_src['yt'],
			'file'   => $tawhed_src['file'],
			'alt'    => $tawhed_src['alt'],
			'title'  => tawhed_data_title( $tawhed_v ), // as in the data (entities decoded): the page's script writes it again
			'desc'   => tawhed_plain_text( $tawhed_v->post_content, $tawhed_v->post_title ),
			'cats'   => ( $tawhed_vc = get_the_terms( $tawhed_v->ID, 'tawhed_video_cat' ) ) && ! is_wp_error( $tawhed_vc ) ? wp_list_pluck( $tawhed_vc, 'name' ) : array(),
			'sheikh' => $tawhed_sk && ! is_wp_error( $tawhed_sk ) ? tawhed_sheikh_fullname( $tawhed_sk[0] ) : '',
			'type'   => tawhed_video_type( $tawhed_v->ID ),
			'date'   => date_i18n( "j/\u{200F}n/\u{200F}Y", strtotime( $tawhed_v->post_date ) ),
			'url'    => get_permalink( $tawhed_v ),
			'dur'    => (int) get_post_meta( $tawhed_v->ID, 'tawhed_duration', true ),
		);
		echo '<script data-tp>window.TAWHED_CURRENT_ITEM = ' . wp_json_encode( $tawhed_cur, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG ) . ";</script>\n";
		?>
<script data-tp>(() => {

// The player library from the site itself (before: another site, which the page waited for before it showed anything),
// loaded once per visit; the page is written at once and the player put in when the library is there. If the site's
// copy does not load, the library's own address is tried.
const PLYR = { js: <?php echo wp_json_encode( TAWHED_URI . '/assets/vendor/plyr/plyr.polyfilled.min.js', JSON_UNESCAPED_SLASHES ); ?>, svg: <?php echo wp_json_encode( TAWHED_URI . '/assets/vendor/plyr/plyr.svg', JSON_UNESCAPED_SLASHES ); ?>, cdn: 'https://cdn.jsdelivr.net/npm/plyr@3.7.8/dist/plyr.polyfilled.min.js' };
const addJs = src => new Promise(res => { const s = document.createElement('script'); s.src = src; s.onload = s.onerror = res; document.head.appendChild(s); });
const whenPlyr = () => window.Plyr ? Promise.resolve() : (window.TawhedPlyrLoad = window.TawhedPlyrLoad || addJs(PLYR.js)
  .then(() => window.Plyr || addJs(PLYR.cdn).then(() => { if (window.Plyr) window.TawhedPlyrCdn = true; }))
  .then(() => { if (!window.Plyr) window.TawhedPlyrLoad = null; })); // not loaded: tried again for the next video
// Without the library (both addresses failed): the video plays in the browser's own player, or YouTube's.
function plainPlayer(item, host, autoplay) {
  const wrap = host.parentElement; // the frame as buildPlayer() sets it: narrow for a short, the picture behind
  wrap.classList.toggle('vert', !!item.short);
  wrap.style.backgroundImage = item.type === 'youtube' ? `url("https://i.ytimg.com/vi/${encodeURIComponent(item.src)}/hqdefault.jpg")` : '';
  host.innerHTML = item.type === 'youtube'
    ? `<iframe src="https://www.youtube.com/embed/${encodeURIComponent(item.src)}?rel=0${autoplay ? '&autoplay=1' : ''}" title="${escH(item.title)}" allow="autoplay; encrypted-media; picture-in-picture; fullscreen" allowfullscreen style="border:0;width:100%;height:100%"></iframe>`
    : `<video controls playsinline preload="metadata" style="width:100%;height:100%" src="${escH(item.src)}"></video>`;
}

// Real videos from the site's مقاطع section. Titles and sheikhs as published on the site's
// YouTube channel (قناة التوحيد - بلبيس); sheikh names as on the site's الدعاة page.
// Dates are known only for the first four (from the current homepage).
// This video first when the data does not list it yet (printed by the page itself, above).
const CUR = window.TAWHED_CURRENT_ITEM;
const VSRC = (window.TawhedSiteData.VIDEOS || []).slice();
if (CUR && !VSRC.some(v => v.id === CUR.id)) VSRC.unshift(CUR);
const ITEMS = VSRC.map(v => ({ id: v.id, type: v.yt ? 'youtube' : window.TawhedEmbed && TawhedEmbed(v.file) ? 'embed' : 'file', src: v.yt || v.file, alt: v.yt && v.alt || '', title: v.title, sheikh: v.sheikh, sheikhs: v.sheikhs || [], short: v.type === 'short', date: v.date, cat: (v.cats || [])[0] || '', img: v.img, url: v.url, desc: v.desc, attach: v.attach || [], dur: +v.dur || 0 }));
// Each video's own designed image on the site (its featured image).
const VIMG = {};


const AR_I18N = {
  restart:'إعادة', rewind:'رجوع {seektime} ث', play:'تشغيل', pause:'إيقاف', fastForward:'تقديم {seektime} ث',
  seek:'تنقّل', seekLabel:'{currentTime} من {duration}', played:'تم تشغيله', buffered:'تم تحميله', currentTime:'الوقت الحالي',
  duration:'المدة', volume:'الصوت', mute:'كتم', unmute:'إلغاء الكتم', enableCaptions:'تفعيل الترجمة', disableCaptions:'إيقاف الترجمة',
  download:'تحميل', enterFullscreen:'ملء الشاشة', exitFullscreen:'خروج من ملء الشاشة', frameTitle:'مشغّل {title}',
  captions:'الترجمة', settings:'الإعدادات', pip:'صورة داخل صورة', menuBack:'رجوع', speed:'السرعة', normal:'عادية',
  quality:'الجودة', loop:'تكرار', disabled:'معطّل', enabled:'مفعّل',
};

let player = null, current = null, filter = 'sheikh', firstLoad = true;
// The open suggestions tab is kept in the address (?t=), so a reload returns to it.
const keepTab = t => { const u = new URL(location.href); u.searchParams.set('t', t); history.replaceState(history.state, '', u); };
const $ = id => document.getElementById(id);
const fmt = s => { s = Math.floor(s); const h = Math.floor(s/3600), m = Math.floor(s%3600/60), x = String(s%60).padStart(2,'0'); return h ? `${h}:${String(m).padStart(2,'0')}:${x}` : `${m}:${x}`; };
const saveKey = id => 'tawhed-pos-' + id;

function buildPlayer(item){
  if (player) { player.destroy(); }
  const host = $('playerHost');
  host.innerHTML = '';
  // The frame follows this video: narrow for a short (and for a file found to be vertical once it is read), its picture behind.
  const wrap = host.parentElement;
  wrap.classList.toggle('vert', !!item.short);
  wrap.style.backgroundImage = item.type === 'youtube' ? `url("https://i.ytimg.com/vi/${encodeURIComponent(item.src)}/hqdefault.jpg")` : '';
  // The player UI stays left-to-right so the progress bar fills in the familiar direction.
  const el = item.type === 'youtube'
    ? Object.assign(document.createElement('div'), { dir:'ltr' })
    : Object.assign(document.createElement('video'), { dir:'ltr', playsInline:true, preload:'metadata' });
  if (item.type === 'youtube') { el.dataset.plyrProvider = 'youtube'; el.dataset.plyrEmbedId = item.src; }
  else { const s = document.createElement('source'); s.src = item.src; s.type = 'video/mp4'; el.appendChild(s); }
  if (item.type !== 'youtube') el.addEventListener('loadedmetadata', () => { if (el.videoWidth && el.videoHeight) wrap.classList.toggle('vert', el.videoHeight > el.videoWidth); });
  host.appendChild(el);

  // The volume after the progress bar (owner's request); its slider slides out on hover (see the CSS).
  const controls = ['play','current-time','progress','duration','mute','volume','settings','fullscreen']; // play and the 10-second jumps are also in the middle (below)
  if (item.type === 'file') controls.splice(controls.indexOf('fullscreen'), 0, 'download'); // YouTube does not allow downloads.

  player = new Plyr(el, {
    controls, settings:['speed'], i18n:AR_I18N, seekTime:10,
    speed:{ selected:1, options:[0.75,1,1.25,1.5,1.75,2] },
    keyboard:{ focused:true, global:true }, tooltips:{ controls:true, seek:true }, iconUrl: window.TawhedPlyrCdn ? 'https://cdn.plyr.io/3.7.8/plyr.svg' : PLYR.svg,
    youtube:{ noCookie:false, rel:0, modestbranding:1, iv_load_policy:3 },
    urls: item.type === 'file' ? { download: window.TawhedDL ? TawhedDL(item.src) : item.src } : {},
  });

  // The volume slider on a touch screen (no hover): the first tap opens it instead of muting, a tap elsewhere closes it.
  const vol = host.querySelector('.plyr__volume');
  if (vol) {
    let touch = false;
    vol.addEventListener('pointerdown', e => { touch = e.pointerType !== 'mouse'; }, true);
    vol.addEventListener('click', e => { if (touch && !vol.classList.contains('open') && e.target.closest('[data-plyr="mute"]')) { e.preventDefault(); e.stopPropagation(); vol.classList.add('open'); } }, true);
    document.addEventListener('pointerdown', e => { if (!vol.contains(e.target)) vol.classList.remove('open'); });
  }

  // The buttons in the middle (see the CSS .tw-center): back 10 seconds, play / pause, forward 10 seconds.
  player.on('ready', () => {
    const box = player.elements && player.elements.container;
    if (!box || box.querySelector('.tw-center')) return;
    const c = document.createElement('div');
    c.className = 'tw-center'; c.dir = 'ltr';
    c.innerHTML = '<button type="button" class="tw-rw" aria-label="رجوع 10 ثوانٍ"><i class="ti ti-rewind-backward-10" aria-hidden="true"></i></button>'
      + '<button type="button" class="tw-pp" aria-label="تشغيل"><i class="ti ti-player-play-filled" aria-hidden="true"></i></button>'
      + '<button type="button" class="tw-ff" aria-label="تقديم 10 ثوانٍ"><i class="ti ti-rewind-forward-10" aria-hidden="true"></i></button>';
    box.appendChild(c);
    const pp = c.querySelector('.tw-pp');
    const paint = () => { const on = player.playing; pp.innerHTML = '<i class="ti ti-player-' + (on ? 'pause' : 'play') + '-filled" aria-hidden="true"></i>'; pp.setAttribute('aria-label', on ? 'إيقاف مؤقت' : 'تشغيل'); };
    c.querySelector('.tw-rw').onclick = e => { e.stopPropagation(); player.rewind(10); };
    c.querySelector('.tw-ff').onclick = e => { e.stopPropagation(); player.forward(10); };
    pp.onclick = e => { e.stopPropagation(); player.togglePlay(); };
    ['play', 'playing', 'pause', 'ended'].forEach(ev => player.on(ev, paint));
    paint();
  });

  // Resume from where the viewer stopped last time.
  const saved = parseFloat(localStorage.getItem(saveKey(item.id)) || 0);
  $('resume').style.display = 'none';
  player.on('ready', () => {
    if (saved > 5) {
      $('resumeText').textContent = 'توقفت عند ' + fmt(saved);
      $('resume').style.display = 'flex';
      $('resumeBtn').onclick = () => { player.currentTime = saved; player.play(); $('resume').style.display = 'none'; };
    }
  });
  let last = 0;
  player.on('timeupdate', () => {
    const t = player.currentTime;
    if (Math.abs(t - last) > 3) { last = t; localStorage.setItem(saveKey(item.id), t); }
  });
  player.on('playing', () => { $('resume').style.display = 'none'; });
  // Playing a video stops the site audio player.
  player.on('play', () => window.TawhedAudio?.pause());
  player.on('ended', () => localStorage.removeItem(saveKey(item.id)));
  // A video with no duration in the site's data: once the player knows it, it is sent to the site (assets/site/audio.js,
  // inc/front/durations.php), which saves it when two different visitors agree.
  if (!item.dur) {
    const pl = player, pid = parseInt(String(item.id).slice(1), 10);
    const tell = () => { const d = pl.duration; if (item.dur || !(d > 0) || !isFinite(d)) return; item.dur = Math.round(d); window.TawhedAudio?.reportDur?.(pid, d); };
    ['loadedmetadata', 'durationchange', 'ready', 'playing'].forEach(ev => pl.on(ev, tell));
  }
}

// A YouTube video with a copy on the site: the copy takes its place when YouTube says the video is deleted, private or not
// allowed here; when YouTube does not answer at all (closed on the visitor's network) the button calls for it.
let altTimer = 0;
function altBar(item, onCopy, text, call) {
  $('altBar').hidden = !item.alt;
  $('altBar').classList.toggle('call', !!call);
  $('altText').textContent = text || (onCopy ? 'تشاهد نسخة الموقع.' : '');
  $('altBtn').textContent = onCopy ? 'العودة إلى يوتيوب' : 'لا يعمل؟ شاهد من الموقع';
  $('altBtn').onclick = () => { const at = player && player.currentTime || 0; if (at > 5) localStorage.setItem(saveKey(item.id), at); mount(item, true, !onCopy); };
}
function mount(item, autoplay, onCopy, text) {
  const v = onCopy ? Object.assign({}, item, { type: 'file', src: item.alt }) : item;
  const host = $('playerHost');
  clearTimeout(altTimer);
  altBar(item, onCopy, text);
  whenPlyr().then(() => {
    // Another video chosen meanwhile, or another page opened (nav.js) before the library came: nothing to put in.
    if (current !== item || !host || !document.contains(host)) return;
    // Another site's own player (window.TawhedEmbed: a child theme's; the address of its frame, or '').
    if (v.type === 'embed') {
      if (player) { player.destroy(); player = null; }
      $('resume').style.display = 'none';
      host.innerHTML = `<iframe src="${escH(TawhedEmbed(v.src, autoplay))}" title="${escH(v.title)}" allow="autoplay; encrypted-media; picture-in-picture; fullscreen" allowfullscreen style="border:0;width:100%;height:100%;position:absolute;inset:0"></iframe>`;
      if (autoplay) window.TawhedAudio?.pause();
      return;
    }
    if (!window.Plyr) { plainPlayer(v, host, autoplay); return; }
    buildPlayer(v);
    if (autoplay) player.once('ready', () => player.play());
    if (!item.alt || onCopy) return;
    const mine = player;
    // Asked on «ready» too: YouTube tells of it the moment it is ready, before the player library listens.
    ['error', 'ready'].forEach(ev => player.on(ev, () => {
      const e = mine.media && mine.media.error;
      if (player === mine && current === item && e && [2, 5, 100, 101, 150, 153].includes(+e.code)) mount(item, autoplay, true, 'الفيديو غير متاح على يوتيوب، وهذه نسخة الموقع.');
    }));
    altTimer = setTimeout(() => { if (player === mine && current === item && !mine.ready) altBar(item, false, 'يوتيوب لا يستجيب.', true); }, 9000);
  });
}

function load(item, autoplay){
  current = item;
  mount(item, autoplay);
  $('title').textContent = item.title;
  $('shareBtn').dataset.shareTitle = item.title;
  // «تحميل»: an uploaded video only (YouTube does not allow downloads), through the site's download link.
  $('dlBtn').hidden = item.type !== 'file' || !item.src;
  $('dlBtn').href = item.type === 'file' && item.src ? (window.TawhedDL ? TawhedDL(item.src) : item.src) : '#';
  $('shareBtn').dataset.shareUrl = item.url || (location.href.split('#')[0] + '#' + item.id); // the video's own address
  $('crumbCur').textContent = item.title;
  TawhedSheikhs.render($('avatar'), item.sheikh);
  $('sheikh').innerHTML = TawhedSheikhs.displayHTML(item.sheikh);
  $('sheikhMeta').textContent = arCount(ITEMS.filter(i => i.sheikh === item.sheikh).length, ['مادة مرئية واحدة', 'مادتان مرئيتان', 'مواد مرئية', 'مادة مرئية']);
  // Several sheikhs: all of them side by side, each with his photo and name, each leading to his page.
  const many = (item.sheikhs || []).filter(Boolean);
  // One sheikh's site (TAWHED_ONE): every video is his, so no photo, name or «كل مواد الشيخ» under the title.
  const one = !!window.TAWHED_ONE;
  $('chOne').hidden = one || many.length > 1; $('chans').hidden = one || many.length < 2;
  if (!one && many.length > 1) {
    $('chans').innerHTML = many.map(sh => `<a class="chan" href="${(window.TAWHED_URLS && TAWHED_URLS.about) || '#'}"><span class="avatar" data-sheikh="${String(sh ?? '').replace(/&/g, '&amp;').replace(/"/g, '&quot;')}"></span><span class="ch-name">${TawhedSheikhs.displayHTML(sh)}</span></a>`).join('');
    TawhedSheikhs.hydrate($('chans'));
  }
  // The sheikh (photo and name) leads to the «عن الشيخ» page (TawhedAboutOpen, assets/site/share.js; before, a window).
  Object.assign($('chOne'), { tabIndex: 0, title: <?php echo wp_json_encode( tawhed_about_label(), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP ); ?> }); $('chOne').setAttribute('role', 'link'); $('chOne').style.cursor = 'pointer';
  $('chOne').onclick = e => { if (e.target.closest('a')) return; e.preventDefault(); window.TawhedAboutOpen && TawhedAboutOpen(); };
  $('chOne').onkeydown = e => { if (e.key === 'Enter') { e.preventDefault(); window.TawhedAboutOpen && TawhedAboutOpen(); } };
  $('meta').innerHTML = [item.date, item.cat && `<span>${item.cat}</span>`, item.series && `<span>سلسلة: ${item.series}</span>`].filter(Boolean).join(' · ') + TawhedVw(item, 'v', { long: true });
  $('desc').textContent = item.desc || '';
  // Attachments [{title, url}]: each downloads through the site's download link, named by its title or file name.
  const att = (item.attach || []).filter(a => a && a.url);
  const fileName = u => { try { return decodeURIComponent(String(u).split(/[?#]/)[0].split('/').pop()); } catch (_) { return String(u); } };
  $('vatt').hidden = !att.length;
  $('vatt').innerHTML = att.length ? '<b><i class="ti ti-paperclip"></i>مرفقات</b>' + att.map(a => `<a href="${escH(window.TawhedDL ? TawhedDL(a.url) : a.url)}" download><i class="ti ti-file-download" aria-hidden="true"></i><span>${escH(a.title || fileName(a.url))}</span></a>`).join('') : '';
  document.title = item.title + ' – ' + (window.TAWHED_SITE || '');
  // Suggestions, two tabs of at most MAX_SUG videos each, in random order (reshuffled for each video):
  // «للشيخ» the same sheikh's other videos; «مقترح» others not already listed there, the same topic first.
  const others = shuffle(ITEMS.filter(i => i.id !== item.id));
  const bySheikh = i => !!item.sheikh && (i.sheikh === item.sheikh || (i.sheikhs || []).includes(item.sheikh));
  // One sheikh's site: no «للشيخ» tab (all of them are his); «مقترح» alone.
  lists.sheikh = one ? [] : others.filter(bySheikh).slice(0, MAX_SUG);
  const shown = new Set(lists.sheikh.map(i => i.id)), rest = others.filter(i => !shown.has(i.id));
  const sameCat = i => !!item.cat && i.cat === item.cat;
  lists.sug = rest.filter(sameCat).concat(rest.filter(i => !sameCat(i))).slice(0, MAX_SUG);
  // An empty tab is hidden; the first one with items is chosen.
  const has = { sheikh: lists.sheikh.length > 0, sug: lists.sug.length > 0 };
  $('filters').querySelectorAll('button').forEach(b => { b.hidden = !has[b.dataset.f]; });
  const want = firstLoad && new URLSearchParams(location.search).get('t'); firstLoad = false;
  filter = ['sheikh', 'sug'].includes(want) && has[want] ? want : ['sheikh', 'sug'].find(k => has[k]) || 'sheikh';
  $('filters').querySelectorAll('button').forEach(b => b.classList.toggle('on', b.dataset.f === filter));
  renderList();
}

// Sheikh names follow one rule everywhere: "د/ فلان" for doctors, otherwise "الشيخ/ فلان".
const sheikhName = n => TawhedSheikhs.display(n);
// Arabic number agreement: 1 and 2 have their own forms, 3–10 take the plural, 11+ the singular.
const arCount = (n, [one, two, few, many]) => n === 1 ? one : n === 2 ? two : (n % 100 >= 3 && n % 100 <= 10) ? n + ' ' + few : n + ' ' + many;
const shuffle = arr => { const a = arr.slice(); for (let i = a.length - 1; i > 0; i--) { const j = Math.floor(Math.random() * (i + 1)); [a[i], a[j]] = [a[j], a[i]]; } return a; };
const MAX_SUG = 6; // the most videos in each suggestions tab
const lists = { sheikh: [], sug: [] };
const escH = v => String(v ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'})[c]);

function renderList(){
  const list = lists[filter] || [];
  $('list').innerHTML = list.map(i => {
    const bg = i.img ? `background-image:url(${i.img})` : i.type === 'youtube' ? `background-image:url(https://i.ytimg.com/vi/${i.src}/mqdefault.jpg)` : 'background:linear-gradient(135deg,var(--green, #1F6B45),var(--deep, #3B0F0F))';
    return `<div class="sg" data-id="${escH(i.id)}">
      <div class="thumb" style="${bg}"></div>
      <div style="min-width:0"><p>${i.title}</p>${window.TAWHED_ONE ? '' : `<small class="sgch"><span class="mini" data-sheikh="${String(i.sheikh ?? '').replace(/&/g, '&amp;').replace(/"/g, '&quot;')}"></span><span>${TawhedSheikhs.displayHTML(i.sheikh)}</span></small>`}${i.date ? `<small>${escH(i.date)}</small>` : ''}</div></div>`;
  }).join('');
  TawhedSheikhs.hydrate($('list'));
  $('list').querySelectorAll('.sg').forEach(el => el.onclick = () => {
    const it = ITEMS.find(i => i.id === el.dataset.id);
    load(it, true); window.scrollTo({top:0,behavior:'smooth'});
    TawhedViews.hit(+String(it.id).slice(1)); // no page is opened, so it is counted here
    // The address follows the video (its own page on the site, else #id): reloading or sharing keeps it; back returns.
    const u = it.url ? new URL(it.url, location.href) : new URL('#' + it.id, location.href);
    u.search = location.search;
    if (u.href !== location.href) { history.pushState(history.state, '', u.href); history.replaceState(history.state, '', u.href); }
  });
}

$('filters').querySelectorAll('button').forEach(b => b.onclick = () => {
  $('filters').querySelectorAll('button').forEach(x => x.classList.remove('on')); b.classList.add('on'); filter = b.dataset.f; keepTab(filter); renderList();
});

// Drag-to-scroll menu, no scrollbar.


const first = ITEMS.find(i => i.id === (window.TAWHED_CURRENT || location.hash.slice(1))) || ITEMS[0];
// Opened from a suggestion (?play=1, assets/site/install.js): it starts playing at once; the mark leaves the address.
const autoPlay = new URLSearchParams(location.search).get('play') === '1';
if (autoPlay) { const u = new URL(location.href); u.searchParams.delete('play'); history.replaceState(history.state, '', u); }
if (first) load(first, autoPlay); // no video at all: the page stays as it is, without an error

})();</script>
<script data-tp>(window.TawhedNav ? TawhedNav.once : (k, f) => f())('nav-drag', () => {
(n => { if (!n) return; let d = false, mv = false, sx = 0, sl = 0;
  n.addEventListener('pointerdown', e => { if (e.pointerType !== 'mouse' || e.button) return; d = true; mv = false; sx = e.clientX; sl = n.scrollLeft; n.classList.add('drag'); });
  addEventListener('pointermove', e => { if (!d) return; const dx = e.clientX - sx; if (Math.abs(dx) > 4) mv = true; n.scrollLeft = sl - dx; });
  addEventListener('pointerup', () => { d = false; n.classList.remove('drag'); }); addEventListener('pointercancel', () => { d = false; n.classList.remove('drag'); });
  n.addEventListener('click', e => { if (mv) { e.preventDefault(); e.stopPropagation(); } }, true);
})(document.getElementById('nav'));
});</script>
		<?php
	},
	99 // after the shared scripts (wp_print_footer_scripts runs at 20)
);
get_footer();
