<?php
/* Ported from the approved prototype page home.html by port.js. Edit the prototype and re-run the port, or edit here and keep both in step. */
defined( 'ABSPATH' ) || exit;
get_header();
?>
<style>
.lhead{display:flex;align-items:flex-end;justify-content:space-between;gap:12px;flex-wrap:wrap;margin-bottom:14px}
.lhead h1{margin:0;font-size:26px}
.lhead p{margin:2px 0 0;font-size:13px;color:var(--ink-2)}
.filters-row{display:flex;gap:8px;flex-wrap:wrap;margin-bottom:18px;position:relative;z-index:5}
.filters-row>*{flex:1 1 200px;min-width:0}
.filters-row .tcb-btn{min-width:0}
.lsearch{display:flex;align-items:center;gap:6px;background:#fff;border:.5px solid var(--line);border-radius:10px;padding:0 10px;height:38px;flex:1.4 1 240px;min-width:0}
.lsearch i{color:var(--ink-2)}
.lsearch input{border:0;outline:none;flex:1;font-family:Cairo;font-size:13px;background:none;min-width:0}
@media(max-width:560px){.filters-row .lsearch{flex:1 1 100%}.filters-row>div{flex:1 1 calc(50% - 4px)}.filters-row .tcb-btn .lab{display:none}}
.empty{padding:30px 16px;text-align:center;color:var(--ink-2);font-size:14px}
.sec-h{display:flex;align-items:center;gap:8px;margin:22px 0 12px;font-size:18px;color:var(--burgundy)}
.sec-h i{color:var(--gold);font-size:20px}
.sec-h a{margin-inline-start:auto;font-size:13px;color:var(--green);font-weight:600}
.sec-h a i{display:inline-block;transition:transform .2s ease}
.sec-h a:hover i,.sec-h a:focus-visible i{transform:translateX(-5px)}
.sec-h a:hover{text-decoration:none} /* the arrow moving is the response; an underline ran on under the gap it leaves */
/* Sheikh cards */
.sgrid{display:grid;grid-template-columns:repeat(auto-fill,minmax(170px,1fr));gap:14px}
@media(max-width:560px){.sgrid{grid-template-columns:repeat(2,minmax(0,1fr));gap:10px}}
.scard{background:#fff;border:.5px solid var(--line);border-radius:16px;padding:18px 12px 14px;text-align:center;display:flex;flex-direction:column;align-items:center;gap:6px;transition:border-color .15s,transform .15s,box-shadow .15s}
.scard:hover{border-color:var(--gold);transform:translateY(-3px);box-shadow:0 10px 22px rgba(var(--deep-rgb, 59,15,15),.10)}
.scard .ph{width:86px;height:86px;border-radius:50%;background:var(--burgundy, #7A1F1F);color:var(--gold-t, #E9D9A6);font-size:22px;display:flex;align-items:center;justify-content:center;border:3px solid #fff;box-shadow:0 0 0 2px var(--gold)}
.scard .nm{font-size:14.5px;font-weight:700;line-height:1.5;margin-top:6px}
.scard .st{font-size:12px;color:var(--ink-2)}
.scard .go{margin-top:6px;font-size:12px;font-weight:700;color:var(--burgundy);display:inline-flex;align-items:center;gap:4px}
/* Audio rows */
.tracks{background:#fff;border:.5px solid var(--line);border-radius:14px;overflow:hidden}
.tr{display:flex;align-items:center;gap:12px;padding:11px 16px;border-bottom:.5px solid var(--p-sand, #EFE9DC);transition:background .15s}
.tr:last-child{border-bottom:0}
.tr:hover{background:var(--cream-l, #FBF8F1)}
.tr.now{background:var(--p-sand, #F6EFDD)}
.tr .num{width:24px;text-align:center;font-size:12px;color:var(--ink-2);flex:none}
.tr .pb{width:40px;height:40px;border-radius:50%;border:0;background:var(--burgundy);color:#fff;font-size:18px;cursor:pointer;display:flex;align-items:center;justify-content:center;flex:none}
.tr.now .pb{background:var(--gold);color:#1C1C1C}
.tr .tt{flex:1;min-width:0}
.tr .tt b{display:block;font-size:14.5px;line-height:1.6;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.tr .who{display:flex;align-items:center;gap:7px;font-size:12.5px;margin-top:2px;flex-wrap:wrap}
.tr .who a.ser{font-size:11.5px;color:#fff;background:var(--ser-bg,var(--green));padding:1px 9px;border-radius:20px}
.tr .who a.ser:hover{background:var(--ser-hb,var(--gold,#C9A24A));color:var(--ser-hc,#2A1E05);filter:var(--ser-hf,none)}.tr .who a.ser i{color:inherit}
.mini{width:22px;height:22px;border-radius:50%;background:var(--burgundy);color:var(--gold-t, #E9D9A6);font-size:9px;display:inline-flex;align-items:center;justify-content:center;flex:none;border:1px solid var(--gold)}
.tr .eq{display:none;align-items:flex-end;gap:2px;height:14px;margin-inline-start:4px}
.tr.now.playing .eq{display:inline-flex}
.tr .eq i{width:3px;background:var(--green);animation:eq .9s ease-in-out infinite}
.tr .eq i:nth-child(2){animation-delay:.2s}.tr .eq i:nth-child(3){animation-delay:.4s}
@keyframes eq{0%,100%{height:4px}50%{height:14px}}
.tr .acts{display:flex;gap:4px}
.tr .acts a,.tr .acts button{width:34px;height:34px;border-radius:50%;border:.5px solid var(--line);background:#fff;color:var(--ink-2);display:inline-flex;align-items:center;justify-content:center;font-size:16px;cursor:pointer}
.tr .acts a:hover,.tr .acts button:hover{background:var(--burgundy);border-color:var(--burgundy);color:#fff}
@media(max-width:560px){.tr{padding:10px 12px;gap:9px}.tr .acts .hide-sm{display:none}}
/* Series cards */
.sergrid{display:grid;grid-template-columns:repeat(auto-fill,minmax(230px,1fr));gap:14px}
.sercard{background:#fff;border:.5px solid var(--line);border-radius:14px;overflow:hidden;display:flex;flex-direction:column;transition:border-color .15s,transform .15s}
.sercard:hover{border-color:var(--gold);transform:translateY(-2px)}
.sercard .top{background:linear-gradient(0deg,rgba(var(--night-rgb, 20,6,6),.88) 0%,rgba(var(--night-rgb, 20,6,6),.35) 70%,rgba(var(--night-rgb, 20,6,6),.15) 100%),var(--img,var(--p-burgundy-d, #5A1414));background-size:cover;background-position:center;color:#fff;padding:16px 14px;min-height:130px;display:flex;align-items:flex-end;position:relative}
.sercard .top i{position:absolute;top:12px;left:12px;font-size:22px;color:var(--gold-l, #E9C96A)}
.sercard .top b{font-size:15.5px;line-height:1.55}
.sercard .bot{padding:10px 14px;display:flex;align-items:center;gap:8px;font-size:12.5px;color:var(--ink-2)}
.sercard .bot .play{margin-inline-start:auto;display:inline-flex;align-items:center;gap:5px;background:var(--burgundy);color:#fff;border-radius:20px;padding:4px 12px;font-weight:700;font-size:12px}
.sercard:hover .bot .play{background:var(--green)}
.sercard.empty-s .bot .play{background:var(--p-line, #E7E0D0);color:var(--ink-2)}
/* Tabs (solid, light) */
.tabs{display:flex;gap:6px;margin:6px 0 14px;border-bottom:.5px solid var(--line)}
.tabs button{all:unset;cursor:pointer;padding:9px 14px;font-size:14px;font-weight:600;color:var(--ink-2);border-bottom:3px solid transparent;margin-bottom:-.5px}
.tabs button:hover{color:var(--burgundy)}
.tabs button.on{color:var(--burgundy);border-bottom-color:var(--burgundy)}
.tabs .n{font-size:11px;background:var(--sand);color:var(--ink-2);border-radius:20px;padding:0 7px;margin-inline-start:4px}

.vgrid{display:grid;grid-template-columns:repeat(auto-fill,minmax(250px,1fr));gap:22px 16px}
.vc{display:block;cursor:pointer}
.vc .th{aspect-ratio:16/9;border-radius:12px;background:var(--deep, #3B0F0F) center/cover;position:relative;overflow:hidden;transition:border-radius .2s}
.vc:hover .th{border-radius:4px}
.vc .th .badge{position:absolute;bottom:6px;left:6px;background:rgba(0,0,0,.8);color:#fff;font-size:11px;padding:1px 6px;border-radius:5px}
.vc .th .play{position:absolute;inset:0;display:flex;align-items:center;justify-content:center;opacity:0;transition:opacity .2s;background:rgba(0,0,0,.25)}
.vc .th .play span{width:52px;height:52px;border-radius:50%;background:var(--gold);color:#1C1C1C;display:flex;align-items:center;justify-content:center;font-size:24px}
.vc:hover .th .play{opacity:1}
.vc .row{display:flex;gap:10px;margin-top:10px}
.vc .av{width:36px;height:36px;border-radius:50%;background:var(--burgundy);color:var(--gold-t, #E9D9A6);font-size:11px;display:flex;align-items:center;justify-content:center;flex:none;border:1.5px solid var(--gold)}
.vc h3{margin:0 0 3px;font-size:15px;line-height:1.55;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden}
.vc .who{font-size:12.5px}
.vc .when{font-size:12px;color:var(--ink-2)}

.bgrid{display:grid;grid-template-columns:repeat(auto-fill,minmax(170px,1fr));gap:16px}
@media(max-width:560px){.bgrid{grid-template-columns:repeat(2,minmax(0,1fr));gap:12px}}
.bc{background:#fff;border:.5px solid var(--line);border-radius:14px;padding:10px;display:flex;flex-direction:column;transition:border-color .15s,transform .15s}
.bc:hover{border-color:var(--gold);transform:translateY(-2px)}
.cover{container-type:inline-size;aspect-ratio:3/4.2;border-radius:5px 9px 9px 5px;position:relative;overflow:hidden;box-shadow:0 8px 18px rgba(var(--deep-rgb, 59,15,15),.2),inset 5px 0 0 rgba(0,0,0,.18);
  display:flex;flex-direction:column;align-items:center;justify-content:center;color:var(--gold-t, #F3E6C4);text-align:center}
.cover::before{content:"";position:absolute;inset:3.7cqw;border:1.5px solid var(--gold);border-radius:4px}
.cover::after{content:"";position:absolute;inset:5.6cqw;border:.5px solid rgba(var(--gold-rgb, 201,162,74),.55);border-radius:3px}
.cover .orn{color:var(--gold);font-size:6.7cqw;letter-spacing:1.5cqw;position:relative}
.cover .ct{font-family:Amiri,serif;font-weight:700;font-size:11cqw;line-height:1.35;margin:3.7cqw 0;padding:0 10cqw;position:relative;color:#fff}
.cover .ca{font-size:5cqw;padding:0 10cqw;position:relative}
.cover.img{background-size:cover;background-position:center;background-color:var(--p-sand, #F1ECDF)}
.cover.img::before,.cover.img::after{display:none}
.cover .sk-t{color:rgba(var(--gold-t-rgb, 233,217,166),.75)}.cover .sk-n{color:var(--gold-t, #F3E6C4)}
.bc h3{margin:10px 2px 2px;font-size:14px;line-height:1.6;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden;min-height:2.6em}
.bc .who{font-size:12px;margin:0 2px;display:flex;align-items:center;gap:6px;min-height:22px}
.bc .who.none{color:#A8A29A}
.bc .acts{display:flex;align-items:center;gap:4px;margin-top:10px;padding-top:8px;border-top:.5px solid var(--p-sand, #EFE9DC)}
.bc .acts a.det{flex:1;font-size:12.5px;font-weight:700;color:var(--burgundy);display:inline-flex;align-items:center;gap:4px}
.bc .acts .ic{width:32px;height:32px;border-radius:50%;border:.5px solid var(--line);background:#fff;color:var(--ink-2);display:inline-flex;align-items:center;justify-content:center;font-size:16px;cursor:pointer}
.bc .acts .ic:hover{background:var(--burgundy);border-color:var(--burgundy);color:#fff}
.bc .acts .ic.off{opacity:.35;pointer-events:none}

.cons{display:grid;grid-template-columns:minmax(0,1fr) 290px;gap:20px;align-items:start}
@media(max-width:920px){.cons{grid-template-columns:minmax(0,1fr)}.cons aside{display:none}}
.cons aside{position:sticky;top:14px;display:grid;gap:14px}
@media(max-width:920px){.cons aside{display:none}}
.csearch{padding:10px 12px;border-bottom:.5px solid var(--line)}
.csearch input{width:100%;height:34px;border:.5px solid var(--line);border-radius:8px;padding:0 10px;font-family:Cairo;font-size:13px;outline:none;box-sizing:border-box}
.ask{border-radius:14px;padding:16px;color:#fff;background:var(--p-burgundy-d, #5A1414)}
.ask h3{margin:0 0 4px;font-size:16px}.ask p{margin:0 0 10px;font-size:12.5px;color:var(--p-sand, #F1E9D2);line-height:1.8}
.ask a{display:inline-flex;align-items:center;gap:6px;background:var(--gold);color:#1C1C1C;font-weight:700;font-size:13px;padding:7px 14px;border-radius:10px}
.qcard{background:#fff;border:.5px solid var(--line);border-radius:14px;padding:14px 16px;margin-bottom:12px;transition:border-color .15s}
.qcard:hover{border-color:var(--gold)}
.qcard h2{margin:0 0 6px;font-size:17px;line-height:1.6}
.qcard h2 a:hover{color:var(--burgundy)}
.qcard .ex{margin:0 0 10px;font-size:14px;line-height:1.9;color:#3A3F46;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden}
.qcard .meta{border:0;padding-bottom:0;display:flex;align-items:center;gap:8px 12px;flex-wrap:wrap;font-size:12.5px;color:var(--ink-2)}
.qcard .cat{background:var(--burgundy);color:#fff;font-size:11.5px;font-weight:600;padding:2px 10px;border-radius:20px;cursor:pointer;border:0;font-family:Cairo}
.qcard .who{display:inline-flex;align-items:center;gap:6px}
.qcard .acts{margin-inline-start:auto;display:flex;gap:4px}
.qcard .acts button{width:32px;height:32px;border-radius:50%;border:.5px solid var(--line);background:#fff;color:var(--ink-2);cursor:pointer;display:inline-flex;align-items:center;justify-content:center;font-size:16px}
.qcard .acts button:hover,.qcard .acts button.on{background:var(--burgundy);border-color:var(--burgundy);color:#fff}

.sercard .top .tp{position:absolute;top:10px;left:10px;font-size:11px;font-weight:700;background:rgba(255,255,255,.16);color:var(--gold-t, #F3E6C4);padding:2px 9px;border-radius:20px}
.sercard .bot .nm2{font-size:12.5px;min-width:0;flex:1;line-height:1.6;overflow-wrap:anywhere}.sercard .top{flex:1}.sercard .bot .play{flex:none;align-self:center}
.counts{display:flex;flex-wrap:wrap;justify-content:center;gap:4px;margin-top:4px}
.counts span{display:inline-flex;align-items:center;gap:3px;font-size:11.5px;background:var(--sand);color:var(--ink-2);border-radius:20px;padding:1px 8px}
.counts i{font-size:13px;color:var(--burgundy)}

/* minmax(0,1fr): the column never grows wider than the screen, even with the sideways video row inside it. */
.home{display:grid;grid-template-columns:minmax(0,1fr);gap:8px}
.cols2{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:20px;align-items:start}
.hb[hidden]{display:none}
/* 0.6.8: more room between the home page's sections (the owner chose space over a drawn separator). */
.wrap.home>.hb:not([hidden])~.hb:not([hidden]),.wrap.home>.hb:not([hidden])~.cols2,.wrap.home>.cols2~.hb:not([hidden]),.wrap.home>.cols2~.cols2{margin-top:44px}
@media(max-width:700px){.wrap.home>.hb:not([hidden])~.hb:not([hidden]),.wrap.home>.hb:not([hidden])~.cols2,.wrap.home>.cols2~.hb:not([hidden]),.wrap.home>.cols2~.cols2{margin-top:30px}}
@media(max-width:900px){.cols2{grid-template-columns:minmax(0,1fr)}}
.hq{display:block;padding:12px 16px;border-bottom:.5px solid var(--p-sand, #EFE9DC);transition:background .15s}
.hq:last-child{border-bottom:0}
.hq:hover{background:var(--cream-l, #FBF8F1)}
.hq b{display:block;font-size:14.5px;line-height:1.6;margin-bottom:5px}
.hq:hover b{color:var(--burgundy)}
.hq .m{display:flex;align-items:center;gap:8px;flex-wrap:wrap;font-size:12px;color:var(--ink-2)}
.hq .m .c{background:var(--burgundy);color:#fff;border-radius:20px;padding:1px 9px;font-size:11px;font-weight:600}
.ppl{display:grid;grid-template-columns:repeat(auto-fill,minmax(92px,1fr));gap:10px;background:#fff;border:.5px solid var(--line);border-radius:14px;padding:14px}
.ppl a{display:flex;flex-direction:column;align-items:center;gap:6px;text-align:center;font-size:12px;line-height:1.5;padding:6px;border-radius:12px}
.ppl a:hover{background:var(--cream-l, #FBF6EA)}
.ppl .ph{width:58px;height:58px;border-radius:50%;background:var(--burgundy, #7A1F1F);color:var(--gold-t, #E9D9A6);display:flex;align-items:center;justify-content:center;font-size:15px;border:2px solid #fff;box-shadow:0 0 0 1.5px var(--gold)}
.home .bgrid{grid-template-columns:repeat(auto-fill,minmax(150px,1fr))}
.home .wrap-sec{margin-top:6px}
/* Videos, books and the magazine: one row each, moved by dragging or with the arrow on its outer edge (white circle);
   at the end the arrow turns round and goes back to the start. Desktop shows 4 videos / 6 covers at a time. */
.vrow{position:relative}
.home #hVideos,.home #hBooks,.home #hMag,.home #hSeries{display:flex;overflow-x:auto;scroll-snap-type:x proximity;scrollbar-width:none;padding-bottom:2px;cursor:grab;-webkit-overflow-scrolling:touch;overscroll-behavior-x:contain;touch-action:pan-x pan-y}
.home #hVideos::-webkit-scrollbar,.home #hBooks::-webkit-scrollbar,.home #hMag::-webkit-scrollbar,.home #hSeries::-webkit-scrollbar{display:none}
.home #hSeries{gap:14px}
.home #hSeries .sercard{flex:0 0 calc((100% - 42px) / 4);min-width:230px;scroll-snap-align:start}
.home #hVideos{gap:16px}
.home #hVideos .vc{flex:0 0 calc((100% - 48px) / 4);min-width:230px;scroll-snap-align:start}
.home #hBooks,.home #hMag{gap:14px}
.home #hBooks .bc,.home #hMag .bc{flex:0 0 calc((100% - 70px) / 6);min-width:150px;scroll-snap-align:start}
.home .drag{cursor:grabbing;scroll-snap-type:none;scroll-behavior:auto;user-select:none}
.vnext{display:flex;position:absolute;left:-6px;top:50%;transform:translateY(-50%);z-index:2;width:40px;height:40px;border-radius:50%;border:0;background:#fff;color:var(--burgundy, #7A1F1F);font-size:20px;align-items:center;justify-content:center;cursor:pointer;box-shadow:0 2px 10px rgba(0,0,0,.18)}
.vnext:hover{background:var(--burgundy);color:#fff}
.vnext[hidden]{display:none}
.vnext.prev{left:auto;right:-6px}

@media(max-width:700px){
  .home #hVideos{gap:12px}
  .home #hVideos .vc{flex:0 0 82%;min-width:0}
  .home #hBooks,.home #hMag{gap:12px}
  .home #hBooks .bc,.home #hMag .bc{flex:0 0 42%;min-width:0}
  .home #hSeries .sercard{flex:0 0 78%;min-width:0}
}
</style>
<div class="wrap home">
  <div class="hero-row solo" id="heroRow"><?php ob_start(); do_action( 'tawhed_home_top' ); $tawhed_top = (string) ob_get_clean(); // a child theme's own part in the slider's place, the live schedule beside it ?><div id="hero"<?php echo '' !== $tawhed_top ? ' data-own' : ''; ?>><?php echo $tawhed_top; // phpcs:ignore WordPress.Security.EscapeOutput -- the template's own markup ?></div><aside class="live-box" id="liveBox" hidden aria-label="جدول البث المباشر"></aside></div>
  <?php if ( function_exists( 'tawhed_season_home_band' ) ) { tawhed_season_home_band(); } // «ملفات المواسم» in their season (inc/seasons.php) ?>

  <section class="hb" data-k="videos"><h2 class="sec-h"><i class="ti ti-video"></i>جديد المرئيات<a href="<?php echo esc_url( tawhed_url( 'videos' ) ); ?>">عرض القسم <i class="ti ti-chevron-left"></i></a></h2><div class="vrow"><div class="vgrid" id="hVideos"></div><button class="vnext" id="vNext" aria-label="المقطع التالي"><i class="ti ti-chevron-left"></i></button></div></section>
  <section class="hb" data-k="audio"><h2 class="sec-h"><i class="ti ti-headphones"></i>جديد الصوتيات<a href="<?php echo esc_url( tawhed_url( 'audio' ) ); ?>">عرض القسم <i class="ti ti-chevron-left"></i></a></h2><div class="tracks" id="hAudio"></div></section>
  <section class="hb" data-k="consult"><h2 class="sec-h"><i class="ti ti-message-question"></i>جديد الاستشارات<a href="<?php echo esc_url( tawhed_url( 'consultations' ) ); ?>">عرض القسم <i class="ti ti-chevron-left"></i></a></h2><div class="tracks" id="hQa"></div></section>
  <section class="hb" data-k="articles"><h2 class="sec-h"><i class="ti ti-article"></i>جديد المقالات<a href="<?php echo esc_url( tawhed_url( 'articles' ) ); ?>">عرض القسم <i class="ti ti-chevron-left"></i></a></h2><div class="tracks" id="hArts"></div></section>
  <?php if ( post_type_exists( 'tawhed_msh' ) ) : ?><section class="hb" data-k="msh"><h2 class="sec-h"><i class="ti ti-pencil"></i>جديد <?php echo esc_html( tawhed_msh_label() ); ?><a href="<?php echo esc_url( tawhed_url( 'msh' ) ); ?>">عرض القسم <i class="ti ti-chevron-left"></i></a></h2><div class="tracks" id="hMsh"></div></section><?php endif; ?>
  <section class="hb" data-k="series"><h2 class="sec-h"><i class="ti ti-list-numbers"></i><?php echo esc_html( tawhed_series_word() ); ?><a href="<?php echo esc_url( tawhed_url( 'series' ) ); ?>">عرض القسم <i class="ti ti-chevron-left"></i></a></h2><div class="vrow"><div class="sergrid" id="hSeries"></div><button class="vnext" id="sNext" aria-label="السلسلة التالية"><i class="ti ti-chevron-left"></i></button></div></section>
  <section class="hb" data-k="books"><h2 class="sec-h"><i class="ti ti-books"></i>جديد الكتب<a href="<?php echo esc_url( tawhed_url( 'books' ) ); ?>">عرض القسم <i class="ti ti-chevron-left"></i></a></h2><div class="vrow"><div class="bgrid" id="hBooks"></div><button class="vnext" id="bNext" aria-label="الكتاب التالي"><i class="ti ti-chevron-left"></i></button></div></section>
  <?php if ( ! tawhed_one() ) : ?>
  <section class="hb" data-k="magazine"><h2 class="sec-h"><i class="ti ti-news"></i>جديد مجلة التوحيد<a href="<?php echo esc_url( tawhed_url( 'magazine' ) ); ?>">عرض القسم <i class="ti ti-chevron-left"></i></a></h2><div class="vrow"><div class="bgrid" id="hMag"></div><button class="vnext" id="mNext" aria-label="العدد التالي"><i class="ti ti-chevron-left"></i></button></div></section>
  <?php endif; ?>
  <section class="hb" data-k="recitations"><h2 class="sec-h"><i class="ti ti-book"></i>تلاوات<a href="<?php echo esc_url( tawhed_url( 'recitations' ) ); ?>">عرض القسم <i class="ti ti-chevron-left"></i></a></h2><div class="tracks" id="hRecit"></div></section>
  <?php if ( ! tawhed_one() ) : ?>
  <section class="hb" data-k="duaat"><h2 class="sec-h"><i class="ti ti-users"></i>المشايخ والدعاة<a href="<?php echo esc_url( tawhed_url( 'duaat' ) ); ?>">عرض القسم <i class="ti ti-chevron-left"></i></a></h2><div id="hPeople"></div></section>
  <?php endif; ?>
</div>
<?php
add_action(
	'wp_footer',
	function () {
		$slides = function_exists( 'tawhed_get_slides' ) && apply_filters( 'tawhed_home_slider', true ) ? tawhed_get_slides( true ) : array(); // live slides only (on, within dates)
		// Plain text for the slider, which escapes everything itself: WordPress keeps titles and terms as HTML (&amp; &#8230;),
		// and escaped again they showed as «&amp;» on the slide (review, 11 Dec 2026).
		$tawhed_plain = fn( $v ) => is_string( $v ) ? html_entity_decode( $v, ENT_QUOTES | ENT_HTML5, 'UTF-8' ) : $v;
		foreach ( (array) $slides as $tawhed_i => $tawhed_s ) {
			if ( ! is_array( $tawhed_s ) ) {
				continue;
			}
			foreach ( array( 'title', 'text', 'kicker' ) as $tawhed_f ) {
				if ( isset( $tawhed_s[ $tawhed_f ] ) ) {
					$slides[ $tawhed_i ][ $tawhed_f ] = $tawhed_plain( $tawhed_s[ $tawhed_f ] );
				}
			}
			foreach ( array( 'btn1', 'btn2' ) as $tawhed_b ) {
				if ( isset( $tawhed_s[ $tawhed_b ]['label'] ) ) {
					$slides[ $tawhed_i ][ $tawhed_b ]['label'] = $tawhed_plain( $tawhed_s[ $tawhed_b ]['label'] );
				}
			}
		}
		echo '<script data-tp>window.TAWHED_SLIDES = ' . wp_json_encode( is_array( $slides ) ? array_values( $slides ) : array(), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG ) . ";</script>\n";
		?>
<script data-tp src="<?php echo esc_url( TAWHED_URI . '/assets/site/slides.js?ver=' . tawhed_asset_ver( 'assets/site/slides.js' ) ); ?>"></script>
<?php if ( function_exists( 'tawhed_live_print' ) ) { tawhed_live_print(); } ?>
<script data-tp src="<?php echo esc_url( TAWHED_URI . '/assets/site/live.js?ver=' . tawhed_asset_ver( 'assets/site/live.js' ) ); ?>"></script>
<script data-tp>window.TawhedLive && TawhedLive(); /* each time the home page is shown (assets/site/live.js) */</script>
<script data-tp>(() => {


const arCount = (n, [one, two, few, many]) => n === 1 ? one : n === 2 ? two : (n % 100 >= 3 && n % 100 <= 10) ? n + ' ' + few : n + ' ' + many;
// The home page's own small data (the newest of each section and the counts) when the site gives it, else the full data.
const H = window.TawhedHome;
const S = TawhedSheikhs, A = TawhedAudio, D = H ? H.audio : TawhedAudioData, $ = id => document.getElementById(id);
const norm = s => (s || '').replace(/[\u064B-\u0652\u0670\u0640]/g, '').replace(/[أإآ]/g, 'ا').replace(/ى/g, 'ي').replace(/ة/g, 'ه');
const seriesCount = sh => D.SERIES.filter(s => s.sheikh === sh).length;
const sheikhAudio = sh => D.SERIES.filter(s => s.sheikh === sh).flatMap(s => s.lessons).length + D.SINGLES.filter(x => x.sheikh === sh).length;
const sheikhUrl = sh => 'sheikh-audio.html?s=' + encodeURIComponent(sh);
const trackOf = x => ({ id: x.id, src: x.mp3, title: x.t, sheikh: x.sheikh || x.reciter, nodl: x.nodl });

// One audio row. opts.num shows the lesson number, opts.series links the series it belongs to.
function rowHTML(x, opts = {}) {
  const s = x.series && D.SERIES.find(z => z.id === x.series);
  return `<div class="tr" data-id="${x.id}">
    ${opts.num ? `<span class="num">${x.n}</span>` : ''}
    <button class="pb" aria-label="تشغيل ${x.t}"><i class="ti ti-player-play"></i></button>
    <div class="tt">${TawhedNew.title(x, x.reciter ? 'recit' : 'audio', `<b>${x.t}</b>`)}<div class="who">${opts.noSheikh || window.TAWHED_ONE ? '' : `<span class="mini" data-sheikh="${String(x.sheikh || x.reciter || '').replace(/&/g, '&amp;').replace(/"/g, '&quot;')}"></span><span>${S.displayHTML(x.sheikh || x.reciter)}</span>`}
      ${s && !opts.num ? `<a class="ser" href="series.html?id=${s.id}" title="سلسلة: ${String(s.title).replace(/&/g, '&amp;').replace(/"/g, '&quot;')}"><i class="ti ti-stack-2" aria-hidden="true"></i>${s.title}</a>` : ''}${x.dur && window.TawhedDur ? `<span class="dur"><i class="ti ti-clock"></i>${TawhedDur(x.dur)}</span>` : ''}${TawhedVw(x, x.mp3 ? 'p' : 'v', { cls: 'dur' })}<span class="eq" aria-hidden="true"><i></i><i></i><i></i></span></div></div>
    <div class="acts">
      ${x.yt ? `<a${x.mp3 ? ' class="hide-sm"' : ''} data-watch href="${x.series ? `series.html?id=${x.series}&n=${x.n}&watch=1` : 'https://www.youtube.com/watch?v=' + x.yt}"${x.series ? '' : ' target="_blank" rel="noopener"'} aria-label="مشاهدة"><i class="ti ti-video"></i></a>` : ''}
      ${x.mp3 && !x.nodl ? `<a href="${window.TawhedDL ? TawhedDL(x.mp3) : x.mp3}" download aria-label="تحميل"><i class="ti ti-download"></i></a>` : ''}
      <button class="hide-sm" data-share data-share-title="${x.t}" data-share-url="${x.url || ''}" aria-label="مشاركة"><i class="ti ti-share"></i></button>
    </div></div>`;
}
// Rows play through the site-wide bottom player and show which one is playing.
function wireRows(root, list) {
  root.addEventListener('click', e => {
    const b = e.target.closest('.pb, .tt b'); if (!b) return; // the name plays too
    const x = list().find(z => z.id === b.closest('.tr').dataset.id); if (!x) return;
    if (!x.mp3) { const w = b.closest('.tr').querySelector('[data-watch]'); if (w) w.click(); return; } // on YouTube only: it is watched
    const st = A.state();
    st.track && st.track.id === x.id ? A.toggle() : A.play(trackOf(x));
  });
}
function paintRows(st) {
  document.querySelectorAll('.tr').forEach(r => {
    const now = st.track && st.track.id === r.dataset.id;
    r.classList.toggle('now', !!now); r.classList.toggle('playing', !!(now && st.playing));
    const pb = r.querySelector('.pb'); if (pb) pb.innerHTML = now && st.playing ? '<i class="ti ti-player-pause"></i>' : '<i class="ti ti-player-play"></i>';
  });
}
addEventListener('pagehide', A.onChange(paintRows));

const T = H ? H.site : TawhedSiteData;
// Same sheikh however the name is written.
const same = (a, b) => { const x = S.find(a), y = S.find(b); return x && y ? x.name === y.name : a === b; };
const MONTHS = ['يناير','فبراير','مارس','أبريل','مايو','يونيو','يوليو','أغسطس','سبتمبر','أكتوبر','نوفمبر','ديسمبر'];
const fmtDate = d => { if (!d || !/^\d{4}-/.test(d)) return d || ''; const [y, m, day] = d.split('-').map(Number); return day + '/\u200F' + m + '/\u200F' + y; };
// What a sheikh has in each section.
function holdings(sh) {
  const series = D.SERIES.filter(s => same(s.sheikh, sh));
  return {
    videos: T.VIDEOS.filter(v => same(v.sheikh, sh)),
    audio: D.SINGLES.filter(x => same(x.sheikh, sh)).concat(series.flatMap(s => s.lessons.filter(l => l.snd))),
    series,
    books: T.BOOKS.filter(b => b.author && same(b.author, sh)),
    qa: T.QA.filter(x => same(x.who, sh)),
    recit: D.RECITATIONS.filter(r => same(r.reciter, sh)),
  };
}
const SECTIONS = [
  { k: 'videos', label: 'مرئيات', icon: 'ti-video', forms: ['مادة مرئية', 'مادتان مرئيتان', 'مواد مرئية', 'مادة مرئية'] },
  { k: 'audio', label: 'صوتيات', icon: 'ti-headphones', forms: ['مادة صوتية', 'مادتان صوتيتان', 'مواد صوتية', 'مادة صوتية'] },
  { k: 'series', label: 'السلاسل', icon: 'ti-list-numbers', forms: ['سلسلة واحدة', 'سلسلتان', 'سلاسل', 'سلسلة'] },
  { k: 'books', label: 'كتب', icon: 'ti-book', forms: ['كتاب واحد', 'كتابان', 'كتب', 'كتابًا'] },
  { k: 'qa', label: 'استشارات', icon: 'ti-message-question', forms: ['استشارة واحدة', 'استشارتان', 'استشارات', 'استشارة'] },
  { k: 'recit', label: 'تلاوات', icon: 'ti-book', forms: ['تلاوة واحدة', 'تلاوتان', 'تلاوات', 'تلاوة'] },
];
const TOPICS = (() => { const T = window.TawhedTopics || [], all = window.TawhedSeriesList || (((window.TawhedAudioData || {}).SERIES || []).length ? window.TawhedAudioData.SERIES : ((window.TawhedHome || {}).audio || {}).SERIES || []), o = {}; T.forEach(t => { o[t] = all.filter(s => s.topic === t).map(s => s.id); }); const rest = all.filter(s => !T.includes(s.topic)).map(s => s.id); if (rest.length) o['أخرى'] = rest; return o; })();
const topicOf = id => Object.keys(TOPICS).find(t => TOPICS[t].includes(id)) || 'أخرى';
const profileUrl = sh => 'sheikh.html?s=' + encodeURIComponent(sh);
function seriesCard(s, withSheikh) {
  const n = s.count ?? s.lessons.length;
  return `<a class="sercard${n ? '' : ' empty-s'}" href="series.html?id=${s.id}"><div class="top"${s.img ? ` style="--img:url(${s.img})"` : ''}><span class="tp">${topicOf(s.id)}</span><b>${s.title}</b></div>
    <div class="bot">${withSheikh && !window.TAWHED_ONE ? `<span class="mini" data-sheikh="${String(s.sheikh ?? '').replace(/&/g, '&amp;').replace(/"/g, '&quot;')}"></span><span class="nm2">${S.displayHTML(s.sheikh)}</span>` : (n ? arCount(n, ['درس واحد', 'درسان', 'دروس', 'درسًا']) : 'لم تُنقل دروسها بعد')}
    <span class="play" title="تشغيل السلسلة" aria-label="تشغيل السلسلة"><i class="ti ti-player-play"></i></span></div></a>`;
}

// Slider: slides saved from the dashboard's slider editor (or the defaults).
(Array.isArray(window.TAWHED_SLIDES) && TAWHED_SLIDES.length) ? TawhedSlides.mount($('hero'), TAWHED_SLIDES) : $('hero').dataset.own === undefined && $('hero').remove();

// Each block reuses its section's look and shows the latest items; an empty section is not shown.
// The home blocks in order, shown or not, and how many items each: «واجهة الموقع ← الرئيسية والقائمة» (these are its defaults).
const HOME = <?php echo wp_json_encode( function_exists( 'tawhed_get_site_settings' ) ? tawhed_get_site_settings()['home'] : array(), JSON_HEX_TAG | JSON_HEX_AMP ); ?>;
const HN = (k, d) => { const b = HOME.find(x => x.key === k); return b ? b.count : d; };
const hide = id => { const sec = $(id).closest('.hb'); if (sec) sec.hidden = true; };
const V = T.VIDEOS.slice(0, HN('videos', 4));
V.length ? $('hVideos').innerHTML = V.map(v => `<a class="vc" href="index.html#${v.id}"><div class="th" style="background-image:url(${v.img || (v.yt ? 'https://i.ytimg.com/vi/' + v.yt + '/hqdefault.jpg' : '')})">${TawhedNew.pic(v, 'video')}${v.dur && window.TawhedDur ? `<span class="vdur">${TawhedDur(v.dur)}</span>` : ''}<span class="play"><span><i class="ti ti-player-play"></i></span></span></div>
  <div class="row">${window.TAWHED_ONE ? '' : `<span class="av" data-sheikh="${String(v.sheikh ?? '').replace(/&/g, '&amp;').replace(/"/g, '&quot;')}"></span>`}<div style="min-width:0"><h3>${v.title}</h3>${window.TAWHED_ONE ? '' : `<div class="who">${S.displayHTML(v.sheikh)}</div>`}${v.date ? `<div class="when">${v.date}${TawhedVw(v)}</div>` : ''}</div></div></a>`).join('') : hide('hVideos');

// Narrow screens: the arrow on the outer (left) edge moves to the next video; it hides at the end.

const latestAudio = D.latest.slice(0, HN('audio', 5));
$('hAudio').innerHTML = latestAudio.map(x => rowHTML(x)).join('');
wireRows($('hAudio'), () => latestAudio);

const Q = T.QA.slice().sort((a, b) => b.date.localeCompare(a.date)).slice(0, HN('consult', 5));
$('hQa').innerHTML = Q.map(x => `<a class="hq" href="${x.page || 'consultation.html'}">${TawhedNew.title(x, 'qa', `<b>${x.t}</b>`)}<span class="m">${x.cat ? `<span class="c">${x.cat}</span>` : ''}${window.TAWHED_ONE || !x.who ? '' : `<span class="mini" data-sheikh="${String(x.who ?? '').replace(/&/g, '&amp;').replace(/"/g, '&quot;')}"></span><span>${S.displayHTML(x.who)}</span>`}<span>${fmtDate(x.date)}</span>${TawhedVw(x)}</span></a>`).join('');

// Articles: a list, like the consultations (title, category, writer with photo, date).
// «بقلم المشرف»: the same list, from its own items.
const MSHS = ((T.MSH) || []).slice().sort((a, b) => (b.date || '').localeCompare(a.date || '')).slice(0, HN('msh', 5));
if ($('hMsh')) $('hMsh').innerHTML = MSHS.map(x => `<a class="hq" href="${x.page}">${TawhedNew.title(x, 'msh', `<b>${x.title}</b>`)}<span class="m">${(x.cats || [])[0] ? `<span class="c">${x.cats[0]}</span>` : ''}<span>${fmtDate(x.date)}</span>${TawhedVw(x)}</span></a>`).join('');
const ARTS = ((T.ARTICLES) || []).slice().sort((a, b) => (b.date || '').localeCompare(a.date || '')).slice(0, HN('articles', 5));
$('hArts').innerHTML = ARTS.map(x => `<a class="hq" href="${x.page || 'articles.html'}">${TawhedNew.title(x, 'article', `<b>${x.title}</b>`)}<span class="m">${(x.cats || [])[0] ? `<span class="c">${x.cats[0]}</span>` : ''}${x.who && !window.TAWHED_ONE ? `<span class="mini" data-sheikh="${String(x.who ?? '').replace(/&/g, '&amp;').replace(/"/g, '&quot;')}"></span><span>${S.displayHTML(x.who)}</span>` : ''}<span>${fmtDate(x.date)}</span>${TawhedVw(x)}</span></a>`).join('');

D.SERIES.length ? $('hSeries').innerHTML = D.SERIES.slice(0, HN('series', 8)).map(s => seriesCard(s, true)).join('') : hide('hSeries');

const COLORS = ['var(--burgundy, #7A1F1F)', 'var(--green, #1F6B45)', 'var(--p-burgundy-d, #5A2020)', 'var(--gold-d, #6B4E16)', 'var(--deep, #3B0F0F)', 'var(--green-d, #174F34)'];
$('hBooks').innerHTML = T.BOOKS.slice(0, HN('books', 6)).map((b, k) => `<div class="bc"><div class="cover${b.img ? ' img' : ''}" style="${b.img ? 'background-image:url(' + b.img + ')' : 'background:linear-gradient(160deg,' + COLORS[k % COLORS.length] + ' 0%,var(--deep-2, #2A0A0A) 100%)'}">${TawhedNew.pic(b, 'book')}${b.img ? '' : '<div class="orn">✦ ✦ ✦</div><div class="ct">' + b.title.replace(/^كتاب\s+/, '') + '</div>'}</div><h3><a href="${b.page || 'book.html'}">${b.title}</a></h3>${TawhedVw(b, 'r')}
  <div class="acts bc-acts"><span class="ic" aria-hidden="true"><i class="ti ti-book-2"></i></span>${b.pdf && !b.ro ? `<a class="ic" href="${b.pdf}" download aria-label="تحميل" title="تحميل"><i class="ti ti-download"></i></a>` : ''}</div></div>`).join('');

// Narrow screens: the arrow on the outer edge moves to the next item; at the end it turns round and goes back to the start.
// The rows: drag to move (a drag is not a click), the arrow for the next item; at the end it goes back to the start;
// no arrow when everything fits.
const edgeArrow = (rowId, btnId, card, pic) => { const row = $(rowId), btn = $(btnId); if (!row || !btn) return;
  // Two arrows: «back» on the right once the row has moved, «on» on the left while there is more.
  const prev = btn.cloneNode(true); prev.removeAttribute('id'); prev.classList.add('prev'); prev.innerHTML = '<i class="ti ti-chevron-right"></i>'; prev.setAttribute('aria-label', 'السابق'); btn.after(prev);
  const step = () => { const c = row.querySelector(card); return c ? c.getBoundingClientRect().width + 14 : 300; };
  const atEnd = () => Math.abs(row.scrollLeft) + row.clientWidth >= row.scrollWidth - 4;
  const atStart = () => Math.abs(row.scrollLeft) < 4;
  btn.onclick = () => row.scrollBy({ left: -step(), behavior: 'smooth' });
  prev.onclick = () => row.scrollBy({ left: step(), behavior: 'smooth' });
  const upd = () => { const over = row.scrollWidth > row.clientWidth + 4; btn.hidden = !over || atEnd(); prev.hidden = !over || atStart();
    const p = row.querySelector(pic); if (p) { const top = (p.offsetTop + p.offsetHeight / 2) + 'px'; btn.style.top = top; prev.style.top = top; } };
  // The mouse drags; a finger scrolls the row natively (smooth, never stuck).
  let down = false, moved = false, sx = 0, sl = 0;
  row.addEventListener('pointerdown', e => { if (e.pointerType !== 'mouse' || e.button) return; down = true; moved = false; sx = e.clientX; sl = row.scrollLeft; });
  addEventListener('pointermove', e => { if (!down) return; const dx = e.clientX - sx; if (Math.abs(dx) > 5) { moved = true; row.classList.add('drag'); } if (moved) row.scrollLeft = sl - dx; });
  const stop = () => { down = false; row.classList.remove('drag'); };
  addEventListener('pointerup', stop); addEventListener('pointercancel', stop); addEventListener('blur', stop);
  row.addEventListener('click', e => { if (moved) { e.preventDefault(); e.stopPropagation(); moved = false; } }, true);
  row.addEventListener('dragstart', e => e.preventDefault());
  row.addEventListener('scroll', upd, { passive: true }); addEventListener('resize', upd); setTimeout(upd, 300); upd(); };
edgeArrow('hVideos', 'vNext', '.vc', '.th');
edgeArrow('hBooks', 'bNext', '.bc', '.cover');

// The magazine: the newest issues, as covers (like the books).
if ($('hMag')) {
const MAGS = ((T.MAGAZINE) || []).slice(0, HN('magazine', 6));
$('hMag').innerHTML = MAGS.map((m, k) => `<div class="bc"><div class="cover${m.img ? ' img' : ''}" style="${m.img ? 'background-image:url(' + m.img + ')' : 'background:radial-gradient(circle at 50% 50%,transparent 0 46%,rgba(201,162,74,.10) 47% 49%,transparent 50%) 0 0/36px 36px,linear-gradient(160deg,' + COLORS[(k + 2) % COLORS.length] + ' 0%,#2A0A0A 100%)'}">${TawhedNew.pic(m, 'mag')}${m.img ? '' : `<div class="orn">✦ ✦ ✦</div><div class="ct">${m.title}</div>`}</div><h3><a href="${m.page || 'book.html'}">${m.title}</a></h3>${TawhedVw(m, 'r')}
  <div class="acts bc-acts"><span class="ic" aria-hidden="true"><i class="ti ti-book-2"></i></span>${m.pdf ? `<a class="ic" href="${window.TawhedDL ? TawhedDL(m.pdf) : m.pdf}" download aria-label="تحميل" title="تحميل"><i class="ti ti-download"></i></a>` : ''}</div></div>`).join('');
edgeArrow('hMag', 'mNext', '.bc', '.cover');
}
edgeArrow('hSeries', 'sNext', '.sercard', '.top');
edgeArrow('hFiles', 'fNext', '.mlf-tile', '.mlf-tile'); // «ملفات المواسم» (inc/seasons.php), when there

// Recitations at random (owner's request): a new pick from the pool on every visit.
const R = D.RECITATIONS.map(x => [Math.random(), x]).sort((a, b) => a[0] - b[0]).map(p => p[1]).slice(0, HN('recitations', 4));
$('hRecit').innerHTML = R.map(x => rowHTML(x)).join('');
wireRows($('hRecit'), () => R);

// How many items each sheikh has: counted by the site (H.counts) or here from the full data.
const HC = {}; if (H) for (const k in H.counts) { const c = (S.find(k) || {}).name || k; HC[c] = (HC[c] || 0) + H.counts[k]; }
const total = sh => H ? (HC[(S.find(sh) || {}).name || sh] || 0) : SECTIONS.reduce((n, s) => n + holdings(sh)[s.k].length, 0);
const people = S.list.map(x => x[0]).filter(sh => total(sh) > 0).slice(0, HN('duaat', 12));
// The sheikhs in a row of cards, as at the top of every section: photo, name, and how many items each has on the site.
if ($('hPeople')) TawhedPeople.mount($('hPeople'), { people: people.map(sh => ({ name: sh, count: total(sh) })),
  forms: ['مادة واحدة', 'مادتان', 'مواد', 'مادة'], href: profileUrl });

// Layout: the blocks in the order of HOME; one switched off or empty is not shown. Two list blocks next to each other
// (audio, recitations, consultations, articles) sit side by side when the width allows (.cols2 stacks them on narrow screens).
(() => {
  const wrap = document.querySelector('.wrap.home'), LISTS = ['audio', 'recitations', 'consult', 'articles', 'msh'], secs = {};
  wrap.querySelectorAll('.hb').forEach(sec => { secs[sec.dataset.k] = sec; const box = sec.querySelector('[id]:not(button)'); if (!box || !box.children.length) sec.hidden = true; });
  HOME.forEach(b => { if (!b.on && secs[b.key]) secs[b.key].hidden = true; });
  const keys = HOME.map(b => b.key).concat(Object.keys(secs).filter(k => !HOME.some(b => b.key === k)));
  const shown = keys.map(k => secs[k]).filter(sec => sec && !sec.hidden);
  for (let i = 0; i < shown.length; i++) {
    const a = shown[i], b = shown[i + 1];
    if (b && LISTS.includes(a.dataset.k) && LISTS.includes(b.dataset.k)) { const row = document.createElement('div'); row.className = 'cols2'; row.append(a, b); wrap.append(row); i++; }
    else wrap.append(a);
  }
})();
S.hydrate(document); paintRows(A.state());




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
