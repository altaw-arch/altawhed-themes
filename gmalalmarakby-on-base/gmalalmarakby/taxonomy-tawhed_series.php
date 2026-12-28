<?php
defined( 'ABSPATH' ) || exit;
$gm_term  = get_queried_object();
$gm_all   = array_map( 'get_post', gm_series_ids( $gm_term ) );
$gm_books = array_values( array_filter( $gm_all, fn( $p ) => 'book' === gm_key( $p ) ) );
$gm_only  = $gm_books && count( $gm_books ) === count( $gm_all ); // books alone: no player
get_header();
?>
<link rel="stylesheet" href="<?php echo esc_url( TAWHED_URI . '/assets/vendor/plyr/plyr.css' ); ?>">
<style>
.lhead{display:flex;align-items:flex-end;justify-content:space-between;gap:12px;flex-wrap:wrap;margin-bottom:14px}
.lhead h1{margin:0;font-size:calc(26px*var(--fz,1))}
.lhead p{margin:2px 0 0;font-size:calc(13px*var(--fz,1));color:var(--ink-2)}
.filters-row{display:flex;gap:8px;flex-wrap:wrap;margin-bottom:18px;position:relative;z-index:5}
.filters-row>*{flex:1 1 200px;min-width:0}
.filters-row .tcb-btn{min-width:0}
.lsearch{display:flex;align-items:center;gap:6px;background:var(--surface,#fff);border:.5px solid var(--line);border-radius:10px;padding:0 10px;height:38px;flex:1.4 1 240px;min-width:0}
.lsearch i{color:var(--ink-2)}
.lsearch input{border:0;outline:none;flex:1;font-family:var(--font-body);font-size:calc(13px*var(--fz,1));background:none;min-width:0}
@media(max-width:560px){.filters-row .lsearch{flex:1 1 100%}.filters-row>div{flex:1 1 calc(50% - 4px)}.filters-row .tcb-btn .lab{display:none}}
.empty{padding:30px 16px;text-align:center;color:var(--ink-2);font-size:calc(14px*var(--fz,1))}
.sec-h{display:flex;align-items:center;gap:8px;margin:22px 0 12px;font-size:calc(18px*var(--fz,1));color:var(--burgundy)}
.sec-h i{color:var(--gold);font-size:calc(20px*var(--fz,1))}
.sec-h a{margin-inline-start:auto;font-size:calc(13px*var(--fz,1));color:var(--green);font-weight:600}
/* Sheikh cards */
.sgrid{display:grid;grid-template-columns:repeat(auto-fill,minmax(170px,1fr));gap:14px}
@media(max-width:560px){.sgrid{grid-template-columns:repeat(2,minmax(0,1fr));gap:10px}}
.scard{background:var(--surface,#fff);border:.5px solid var(--line);border-radius:16px;padding:18px 12px 14px;text-align:center;display:flex;flex-direction:column;align-items:center;gap:6px;transition:border-color .15s,transform .15s,box-shadow .15s}
.scard:hover{border-color:var(--gold);transform:translateY(-3px);box-shadow:0 10px 22px rgba(var(--deep-rgb, 59,15,15),.10)}
.scard .ph{width:86px;height:86px;border-radius:50%;background:var(--burgundy, #7A1F1F);color:var(--gold-t, #E9D9A6);font-size:calc(22px*var(--fz,1));display:flex;align-items:center;justify-content:center;border:3px solid #fff;box-shadow:0 0 0 2px var(--gold)}
.scard .nm{font-size:calc(14.5px*var(--fz,1));font-weight:700;line-height:1.5;margin-top:6px}
.scard .st{font-size:calc(12px*var(--fz,1));color:var(--ink-2)}
.scard .go{margin-top:6px;font-size:calc(12px*var(--fz,1));font-weight:700;color:var(--burgundy);display:inline-flex;align-items:center;gap:4px}
/* Audio rows */
.tracks{background:var(--surface,#fff);border:.5px solid var(--line);border-radius:14px;overflow:hidden}
.tr{display:flex;align-items:center;gap:12px;padding:11px 16px;border-bottom:.5px solid var(--sand, #EFE9DC);transition:background .15s}
.tr:last-child{border-bottom:0}
.tr:hover{background:var(--cream-l, #FBF8F1)}
.tr.now{background:var(--sand, #F6EFDD)}
.tr .num{width:24px;text-align:center;font-size:calc(12px*var(--fz,1));color:var(--ink-2);flex:none}
.tr .pb{width:40px;height:40px;border-radius:50%;border:0;background:var(--burgundy);color:#fff;font-size:calc(18px*var(--fz,1));cursor:pointer;display:flex;align-items:center;justify-content:center;flex:none}
.tr.now .pb{background:var(--gold);color:#1C1C1C}
.tr .tt{flex:1;min-width:0}
.tr .tt b{display:block;font-size:calc(14.5px*var(--fz,1));line-height:1.6;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.tr .who{display:flex;align-items:center;gap:7px;font-size:calc(12.5px*var(--fz,1));margin-top:2px;flex-wrap:wrap}
.tr .who a.ser{font-size:calc(11.5px*var(--fz,1));color:#fff;background:var(--burgundy);padding:1px 9px;border-radius:20px}
.tr .who a.ser:hover{filter:brightness(.85)}.tr .who a.ser i{color:inherit}
.mini{width:22px;height:22px;border-radius:50%;background:var(--burgundy);color:var(--gold-t, #E9D9A6);font-size:calc(9px*var(--fz,1));display:inline-flex;align-items:center;justify-content:center;flex:none;border:1px solid var(--gold)}
.tr .eq{display:none;align-items:flex-end;gap:2px;height:14px;margin-inline-start:4px}
.tr.now.playing .eq{display:inline-flex}
.tr .eq i{width:3px;background:var(--green);animation:eq .9s ease-in-out infinite}
.tr .eq i:nth-child(2){animation-delay:.2s}.tr .eq i:nth-child(3){animation-delay:.4s}
@keyframes eq{0%,100%{height:4px}50%{height:14px}}
.tr .acts{display:flex;gap:4px}
.tr .acts a,.tr .acts button{width:34px;height:34px;border-radius:50%;border:.5px solid var(--line);background:var(--surface,#fff);color:var(--ink-2);display:inline-flex;align-items:center;justify-content:center;font-size:calc(16px*var(--fz,1));cursor:pointer}
.tr .acts a:hover,.tr .acts button:hover{background:var(--burgundy);border-color:var(--burgundy);color:#fff}
@media(max-width:560px){.tr{padding:10px 12px;gap:9px}.tr .acts .hide-sm{display:none}}
/* Series cards */
.sergrid{display:grid;grid-template-columns:repeat(auto-fill,minmax(230px,1fr));gap:14px}
.sercard{background:var(--surface,#fff);border:.5px solid var(--line);border-radius:14px;overflow:hidden;display:flex;flex-direction:column;transition:border-color .15s,transform .15s}
.sercard:hover{border-color:var(--gold);transform:translateY(-2px)}
.sercard .top{background:linear-gradient(0deg,rgba(var(--night-rgb, 20,6,6),.88) 0%,rgba(var(--night-rgb, 20,6,6),.35) 70%,rgba(var(--night-rgb, 20,6,6),.15) 100%),var(--img,var(--burgundy-d, #5A1414));background-size:cover;background-position:center;color:#fff;padding:16px 14px;min-height:130px;display:flex;align-items:flex-end;position:relative}
.sercard .top i{position:absolute;top:12px;left:12px;font-size:calc(22px*var(--fz,1));color:var(--gold-l, #E9C96A)}
.sercard .top b{font-size:calc(15.5px*var(--fz,1));line-height:1.55}
.sercard .bot{padding:10px 14px;display:flex;align-items:center;gap:8px;font-size:calc(12.5px*var(--fz,1));color:var(--ink-2)}
.sercard .bot .play{margin-inline-start:auto;display:inline-flex;align-items:center;gap:5px;background:var(--burgundy);color:#fff;border-radius:20px;padding:4px 12px;font-weight:700;font-size:calc(12px*var(--fz,1))}
.sercard:hover .bot .play{background:var(--green)}
.sercard.empty-s .bot .play{background:var(--line, #E7E0D0);color:var(--ink-2)}
/* Tabs (solid, light) */
.tabs{display:flex;gap:6px;margin:6px 0 14px;border-bottom:.5px solid var(--line)}
.tabs button{all:unset;cursor:pointer;padding:9px 14px;font-size:calc(14px*var(--fz,1));font-weight:600;color:var(--ink-2);border-bottom:3px solid transparent;margin-bottom:-.5px}
.tabs button:hover{color:var(--burgundy)}
.tabs button.on{color:var(--burgundy);border-bottom-color:var(--burgundy)}
.tabs .n{font-size:calc(11px*var(--fz,1));background:var(--sand);color:var(--ink-2);border-radius:20px;padding:0 7px;margin-inline-start:4px}

.slay[hidden]{display:none!important}
.gm-sbooks{display:grid;grid-template-columns:repeat(auto-fill,minmax(150px,1fr));gap:14px}
.gm-sbooks a{background:var(--surface,#fff);border:.5px solid var(--line);border-radius:14px;padding:10px;color:var(--ink);transition:border-color .15s,transform .15s}
.gm-sbooks a:hover{border-color:var(--gold);transform:translateY(-2px)}
.gm-sbooks .im{display:flex;align-items:center;justify-content:center;aspect-ratio:3/4;border-radius:9px;overflow:hidden;background:var(--sand);color:var(--burgundy);font-size:calc(40px*var(--fz,1))}
.gm-sbooks img{width:100%;height:100%;object-fit:cover}
.gm-sbooks b{display:block;margin-top:8px;font-size:calc(14px*var(--fz,1));line-height:1.6}
.slay{display:grid;grid-template-columns:minmax(0,1fr) 360px;gap:20px;align-items:start}
@media(max-width:960px){.slay{grid-template-columns:minmax(0,1fr)}}
.stage{background:var(--surface,#fff);border:.5px solid var(--line);border-radius:16px;overflow:hidden}
.mode{display:flex;gap:6px;padding:10px 12px;border-bottom:.5px solid var(--line);align-items:center}
.mode button{all:unset;cursor:pointer;display:inline-flex;align-items:center;gap:6px;padding:6px 14px;border-radius:20px;font-size:calc(13px*var(--fz,1));font-weight:700;border:.5px solid var(--line);color:var(--ink-2);background:var(--surface,#fff)}
.mode button:hover{background:var(--burgundy);border-color:var(--burgundy);color:#fff}
.mode button.on{background:var(--green);border-color:var(--green);color:#fff}
.mode button.on:hover{background:var(--burgundy);border-color:var(--burgundy)}
.mode .pos{margin-inline-start:auto;font-size:calc(12.5px*var(--fz,1));color:var(--ink-2)}
.player-wrap{background:#000;aspect-ratio:16/9;position:relative}
.player-wrap .plyr{--plyr-color-main:var(--gold);height:100%}
.listen{padding:30px 20px;min-height:200px;display:flex;align-items:center;gap:18px;color:#fff;background:linear-gradient(270deg,rgba(var(--night-rgb, 20,6,6),.9) 0%,rgba(var(--night-rgb, 20,6,6),.72) 55%,rgba(var(--night-rgb, 20,6,6),.45) 100%),var(--img,var(--burgundy-d, #5A1414));background-size:cover;background-position:center}
.listen .ph{width:92px;height:92px;border-radius:50%;flex:none;background:var(--deep, #3B0F0F);color:var(--gold-t, #E9D9A6);display:flex;align-items:center;justify-content:center;font-size:calc(22px*var(--fz,1));border:3px solid rgba(255,255,255,.85)}
.listen .lt{flex:1;min-width:0}
.listen .lt small{color:var(--gold-l, #E9C96A);font-size:calc(12.5px*var(--fz,1))}
.listen .lt b{display:block;font-size:calc(20px*var(--fz,1));line-height:1.5;margin:2px 0}
.listen .lt .sk-t,.listen .lt .sk-r{color:rgba(255,255,255,.75)}.listen .lt .sk-n{color:var(--gold-l, #E9C96A)}
.listen .big{width:62px;height:62px;border-radius:50%;border:0;background:var(--gold);color:#1C1C1C;font-size:calc(26px*var(--fz,1));cursor:pointer;display:flex;align-items:center;justify-content:center;flex:none}
.listen .big:hover{background:var(--gold-l, #DDBB66)}
@media(max-width:560px){.listen{padding:16px 14px;min-height:0;gap:12px;background:linear-gradient(rgba(var(--night-rgb, 20,6,6),.84),rgba(var(--night-rgb, 20,6,6),.84)),var(--img,var(--burgundy-d, #5A1414));background-size:cover;background-position:center}.listen .ph{width:58px;height:58px}.listen .lt b{font-size:calc(16px*var(--fz,1))}.listen .lt span{font-size:calc(13px*var(--fz,1))}.listen .big{width:48px;height:48px;font-size:calc(20px*var(--fz,1))}}
.info{padding:14px 16px}
.info h1{margin:0 0 6px;font-size:calc(20px*var(--fz,1));line-height:1.5}
.info .meta{display:flex;align-items:center;gap:8px;flex-wrap:wrap;font-size:calc(13px*var(--fz,1));color:var(--ink-2)}
.info .meta a.ser{color:#fff;background:var(--burgundy);border-radius:20px;padding:2px 10px;font-size:calc(12px*var(--fz,1));font-weight:600}
.info .meta a.ser:hover{filter:brightness(.85)}.info .meta a.ser i{color:inherit}
.navb{display:flex;gap:8px;padding:0 16px 16px}
.navb button{display:inline-flex;align-items:center;gap:6px;border-radius:10px;padding:8px 14px;font-family:var(--font-body);font-size:calc(13px*var(--fz,1));font-weight:700;cursor:pointer;border:.5px solid var(--line);background:var(--surface,#fff);color:var(--ink)}
.navb button:hover{background:var(--burgundy);border-color:var(--burgundy);color:#fff}
.navb label{margin-inline-start:auto;display:inline-flex;align-items:center;gap:6px;font-size:calc(13px*var(--fz,1));color:var(--ink-2);cursor:pointer}
/* The lessons list is as tall as the lesson beside it (--stage-h, set by the script below), never taller than the
   screen; the rest scrolls inside it. On a long lesson it stays in view while the page scrolls (sticky). */
.plist{background:var(--surface,#fff);border:.5px solid var(--line);border-radius:16px;overflow:hidden;position:sticky;top:14px;display:flex;flex-direction:column;max-height:min(var(--stage-h,100vh),calc(100vh - 28px - var(--player-h,0px)))}
@media(max-width:960px){.plist{position:static;max-height:70vh}}
.plist .ph2{padding:12px 14px;background:var(--burgundy-d, #5A1414);color:#fff}
.plist .ph2 b{display:block;font-size:calc(15px*var(--fz,1));line-height:1.5}
.plist .ph2 small{font-size:calc(12px*var(--fz,1));color:var(--gold-l, #E9C96A)}
.plist ol{list-style:none;margin:0;padding:4px;flex:1;min-height:0;overflow:auto;scrollbar-width:thin}
.plist li{display:flex;align-items:center;gap:10px;padding:9px 10px;border-radius:10px;cursor:pointer;font-size:calc(13.5px*var(--fz,1));line-height:1.5}
.plist li:hover{background:var(--cream-l, #FBF6EA)}
.plist li.cur{background:var(--green-t, #EAF3EE);color:var(--green);font-weight:700}
.plist li .n{width:26px;height:26px;border-radius:50%;background:var(--sand);color:var(--ink-2);display:flex;align-items:center;justify-content:center;font-size:calc(12px*var(--fz,1));flex:none}
.plist li.cur .n{background:var(--green);color:#fff}
/* Each lesson's duration (owner's request), numbers left to right, before the audio / video icons. */
.plist li .d{margin-inline-start:auto;flex:none;font-size:calc(11.5px*var(--fz,1));color:var(--ink-2);direction:ltr;unicode-bidi:isolate}
.plist li .d + .k{margin-inline-start:6px}
.plist li .k{margin-inline-start:auto;display:flex;gap:4px;color:var(--ink-2);font-size:calc(15px*var(--fz,1))}
</style>
<div class="wrap">
  <div class="crumbs"><a href="<?php echo esc_url( tawhed_url( 'home' ) ); ?>">الرئيسية</a><i class="ti ti-chevron-left"></i><a href="<?php echo esc_url( tawhed_url( 'audio' ) ); ?>">صوتيات</a><i class="ti ti-chevron-left"></i><a id="crumbSh" href="#"></a><i class="ti ti-chevron-left"></i><span class="cur" id="crumb"></span></div>
  <div class="slay"<?php echo $gm_only ? ' hidden' : ''; ?>>
    <section class="stage">
      <div class="mode" id="mode"><button data-m="listen"><i class="ti ti-headphones"></i>استماع</button><button data-m="watch"><i class="ti ti-video"></i>مشاهدة</button><span class="pos" id="pos"></span></div>
      <div id="view"></div>
      <div class="info"><h1 id="title"></h1><div class="meta" id="meta"></div></div>
      <div class="navb"><button id="prev"><i class="ti ti-player-skip-forward"></i>السابق</button><button id="next">التالي<i class="ti ti-player-skip-back"></i></button>
        <label><input type="checkbox" id="auto" checked> انتقال تلقائي</label></div>
    </section>
    <aside class="plist"><div class="ph2"><b id="stitle"></b><small id="scount"></small></div><ol id="list"></ol></aside>
  </div>
  <?php if ( $gm_books ) : // the parts of one book, or books beside the lessons ?>
	<?php if ( $gm_only ) : ?><div class="lhead"><h1><?php echo esc_html( $gm_term->name ); ?></h1></div><?php else : ?><h2 class="sec-h"><i class="ti ti-books"></i>كتب السلسلة</h2><?php endif; ?>
  <div class="gm-sbooks">
	<?php foreach ( $gm_books as $gm_b ) : ?>
	<a href="<?php echo esc_url( get_permalink( $gm_b ) ); ?>"><span class="im"><?php echo tawhed_post_img( $gm_b ) ? '<img src="' . esc_url( tawhed_post_img( $gm_b ) ) . '" alt="" loading="lazy">' : '<i class="ti ti-book"></i>'; ?></span><b><?php echo esc_html( tawhed_data_title( $gm_b ) ); ?></b></a>
	<?php endforeach; ?>
  </div>
  <?php endif; ?>
</div>
<?php
add_action(
	'wp_footer',
	function () {
		echo '<script data-tp>window.TAWHED_CURRENT = ' . wp_json_encode( (string) get_queried_object_id(), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG ) . ";</script>\n";
		?>
<script data-tp src="<?php echo esc_url( TAWHED_URI . '/assets/vendor/plyr/plyr.polyfilled.min.js' ); ?>"></script>
<script data-tp>(() => {


const arCount = (n, [one, two, few, many]) => n === 1 ? one : n === 2 ? two : (n % 100 >= 3 && n % 100 <= 10) ? n + ' ' + few : n + ' ' + many;
const S = TawhedSheikhs, A = TawhedAudio, D = TawhedAudioData, $ = id => document.getElementById(id);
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
      ${x.yt ? `<a class="hide-sm" href="series.html?id=${x.series}&n=${x.n}&watch=1" aria-label="مشاهدة"><i class="ti ti-video"></i></a>` : ''}
      <a href="${window.TawhedDL ? TawhedDL(x.mp3) : x.mp3}" download aria-label="تحميل"><i class="ti ti-download"></i></a>
      <button class="hide-sm" data-share data-share-title="${x.t}" data-share-url="${x.url || ''}" aria-label="مشاركة"><i class="ti ti-share"></i></button>
    </div></div>`;
}
// Rows play through the site-wide bottom player and show which one is playing.
function wireRows(root, list) {
  root.addEventListener('click', e => {
    const b = e.target.closest('.pb, .tt b'); if (!b) return; // the name plays too
    const x = list().find(z => z.id === b.closest('.tr').dataset.id);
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

const escS = v => String(v ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
const P = new URLSearchParams(location.search);
// A series with no lessons yet is not in the data: its own name and an empty list, never another series.
const ser = D.SERIES.find(s => s.id === (P.get('id') || window.TAWHED_CURRENT)) || { id: '', title: document.title.split(' – ')[0], sheikh: '', lessons: [] };
// The lessons list follows the height of the lesson beside it (listening or watching, short or long title).
(() => { const st = document.querySelector('.slay > .stage'), pl = document.querySelector('.slay > .plist'); if (!st || !pl || !window.ResizeObserver) return;
  const fit = () => pl.style.setProperty('--stage-h', st.offsetHeight + 'px'); new ResizeObserver(fit).observe(st); fit(); })();
const L = ser.lessons;
const byPost = L.findIndex(l => (l.p || []).map(String).includes(P.get('a'))); // a lesson's own address (routes.php)
let i = Math.max(0, byPost >= 0 ? byPost : L.findIndex(l => String(l.n) === P.get('n'))), mode = P.get('watch') && L[i] && (L[i].yt || L[i].file) ? 'watch' : 'listen', player = null;
// Something to watch: a YouTube video or an uploaded video file (series 341 «صفة الحج» has MP4 files only).
const vid = l => !!(l && (l.yt || l.file));
const fileUrl = u => { try { return encodeURI(decodeURI(u)); } catch (_) { return u; } };
document.title = ser.title + ' – ' + (window.TAWHED_SITE || '');
if (ser.sheikh) { $('crumbSh').innerHTML = S.displayHTML(ser.sheikh); $('crumbSh').href = sheikhUrl(ser.sheikh); } else { $('crumbSh').nextElementSibling?.remove(); $('crumbSh').remove(); }
$('crumb').textContent = ser.title;
$('stitle').textContent = ser.title;
$('scount').textContent = L.length ? arCount(L.length, ['درس واحد', 'درسان', 'دروس', 'درسًا']) + (ser.sheikh ? ' · ' + S.display(ser.sheikh) : '') : 'لا دروس بعد';

// A video lesson with a copy on the site (l.alt): shown when YouTube does not play it, or when asked for.
let onCopy = null;
function show(play) {
  const l = L[i];
  if (onCopy !== l) onCopy = null;
  if (!l && document.querySelector('.slay').hidden) return; // books alone
  if (!l) { $('view').innerHTML = '<div class="empty">لا دروس في هذه السلسلة بعد.</div>'; $('mode').style.display = 'none'; document.querySelector('.navb').style.display = 'none'; document.querySelector('.stage .info').style.display = 'none'; return; }
  if (mode === 'watch' && !vid(l)) mode = 'listen';
  // A lesson with a video only (no audio file) is watched: «استماع» had nothing to play, so the lesson seemed broken
  // (owner: series 338 «شرح العقيدة الطحاوية», all on YouTube). Its «استماع» button is not offered.
  if (mode === 'listen' && !l.mp3 && vid(l)) mode = 'watch';
  $('mode').querySelectorAll('button').forEach(b => { b.classList.toggle('on', b.dataset.m === mode); b.style.display = (b.dataset.m === 'watch' && !vid(l)) || (b.dataset.m === 'listen' && !l.mp3) ? 'none' : ''; });
  $('pos').textContent = 'الدرس ' + (i + 1) + ' من ' + L.length;
  $('title').textContent = l.t;
  $('meta').innerHTML = `<span class="mini" data-sheikh="${escS((l.sheikh || ser.sheikh))}"></span><span>${S.displayHTML((l.sheikh || ser.sheikh))}</span><a class="ser" href="series.html?id=${escS(ser.id)}" title="سلسلة: ${escS(ser.title)}"><i class="ti ti-stack-2" aria-hidden="true"></i>${escS(ser.title)}</a>${TawhedVw(l, mode === 'watch' ? 'v' : 'p', { long: true })}`;
  if (mode === 'watch' && l.vp) TawhedViews.hit(l.vp); else TawhedViews.leave(); // a play is counted by the player (install.js)
  if (player) { player.destroy(); player = null; }
  if (mode === 'watch') {
    A.pause();
    const yt = l.yt && onCopy !== l, copy = l.yt && l.alt;
    $('view').innerHTML = (yt
      ? `<div class="player-wrap"><div id="yt" data-plyr-provider="youtube" data-plyr-embed-id="${l.yt}" dir="ltr"></div></div>`
      : `<div class="player-wrap"><video id="yt" playsinline preload="metadata" src="${escS(fileUrl(l.yt ? l.alt : l.file))}" dir="ltr"></video></div>`)
      + (copy ? `<button type="button" id="altBtn" style="display:block;margin:8px 0 0;font:600 calc(13px*var(--fz,1)) var(--font-body);border:1px solid var(--gold, #C9A24A);border-radius:8px;padding:5px 12px;cursor:pointer;background:transparent;color:inherit">${yt ? 'لا يعمل؟ شاهد من الموقع' : 'العودة إلى يوتيوب'}</button>` : '');
    if (copy) $('altBtn').onclick = () => { onCopy = yt ? l : null; show(true); };
    const vm = !yt && TawhedVimeo(l.file); // Vimeo plays in its own player
    if (vm) $('view').innerHTML = `<div class="player-wrap"><iframe src="${escS(vm + (vm.includes('?') ? '&' : '?') + 'dnt=1' + (play ? '&autoplay=1' : ''))}" title="${escS(l.t)}" allow="autoplay; encrypted-media; picture-in-picture; fullscreen" allowfullscreen style="border:0;width:100%;height:100%;position:absolute;inset:0"></iframe></div>`;
    else player = new Plyr('#yt', { iconUrl: <?php echo wp_json_encode( TAWHED_URI . '/assets/vendor/plyr/plyr.svg', JSON_UNESCAPED_SLASHES ); ?>, youtube: { noCookie: false, rel: 0 }, controls: ['play-large', 'rewind', 'play', 'fast-forward', 'progress', 'current-time', 'mute', 'volume', 'settings', 'fullscreen'], settings: ['speed'], seekTime: 10 });
    if (player) player.on('ended', () => { if ($('auto').checked && i < L.length - 1) { i++; show(true); } });
    if (play && player) player.once('ready', () => player.play());
    if (copy && yt) { const mine = player; ['error', 'ready'].forEach(ev => player.on(ev, () => { const e = mine.media && mine.media.error; if (player === mine && L[i] === l && e && [2, 5, 100, 101, 150, 153].includes(+e.code)) { onCopy = l; show(play); } })); } // on «ready» too: YouTube may tell of it before the player listens
  } else {
    $('view').innerHTML = `<div class="listen"${listenImage(l) ? ` style="--img:${listenImage(l)}"` : ''}><span class="ph" data-sheikh="${escS((l.sheikh || ser.sheikh))}"></span><div class="lt"><small>الدرس ${escS(l.n)}</small><b>${escS(l.t)}</b><span>${S.displayHTML((l.sheikh || ser.sheikh))}</span></div>
      <button class="big" id="big" aria-label="تشغيل"><i class="ti ti-player-play"></i></button></div>`;
    $('big').onclick = () => { const st = A.state(); st.track && st.track.id === l.id ? A.toggle() : A.play(trackOf(l)); };
    if (play) A.play(trackOf(l));
  }
  $('list').innerHTML = L.map((x, k) => `<li class="${k === i ? 'cur' : ''}" data-k="${k}"><span class="n">${escS(x.n)}</span><span>${escS(x.t)}</span>${x.dur && window.TawhedDur ? `<span class="d">${TawhedDur(x.dur)}</span>` : ''}<span class="k">${vid(x) ? '<i class="ti ti-video" title="فيديو"></i>' : ''}${x.mp3 ? '<i class="ti ti-headphones" title="صوت"></i>' : ''}</span></li>`).join('');
  $('list').querySelector('.cur')?.scrollIntoView({ block: 'nearest' });
  S.hydrate(document); paintBig(A.state());
  history.replaceState(null, '', `?id=${ser.id}&n=${l.n}${mode === 'watch' ? '&watch=1' : ''}`);
}
// Background of the listen view: the lesson's own picture, else the series picture, else the sheikh's photo.
function listenImage(l) {
  if (l.img || ser.img) return `url('${l.img || ser.img}')`;
  const id = l.yt || (L.find(x => x.yt) || {}).yt;
  if (id) return `url(https://i.ytimg.com/vi/${id}/hqdefault.jpg)`;
  const p = S.find((l.sheikh || ser.sheikh)); return p && p.img ? `url('${encodeURI(p.img).replace(/'/g, '%27')}')` : '';
}
function paintBig(st) { const b = $('big'), l = L[i]; if (!b || !l) return; b.innerHTML = st.track && st.track.id === l.id && st.playing ? '<i class="ti ti-player-pause"></i>' : '<i class="ti ti-player-play"></i>'; }
// Audio: move to the next lesson when one ends.
addEventListener('pagehide', A.onChange(st => {
  paintBig(st);
  if (st.ended && mode === 'listen' && $('auto').checked && st.track && L[i] && st.track.id === L[i].id && i < L.length - 1) { i++; show(true); }
  // «أكمل الاستماع» (assets/site/install.js): a lesson playing keeps the next one on this device; the last one clears it.
  if (st.playing && st.track && L[i] && st.track.id === L[i].id && window.TawhedTaste) {
    const nx = L[i + 1];
    TawhedTaste.cont(nx ? { u: `${location.pathname}?id=${ser.id}&n=${nx.n}`, t: nx.t, st: ser.title, w: nx.sheikh || ser.sheikh, img: nx.img || ser.img || '', k: 'a', id: nx.id, src: nx.mp3 || '', nd: nx.nodl } : null);
  }
}));
$('mode').onclick = e => { const b = e.target.closest('button'); if (!b) return; mode = b.dataset.m; show(true); };
$('list').onclick = e => { const li = e.target.closest('li'); if (!li) return; i = +li.dataset.k; show(true); };
$('prev').onclick = () => { if (i > 0) { i--; show(true); } };
$('next').onclick = () => { if (i < L.length - 1) { i++; show(true); } };
// Opening a series plays its lesson at once (owner's request) when it has audio; a video lesson waits for a click.
// A browser that blocks sound before any click on the site just leaves the play button there.
show(mode === 'listen' && !!(L[i] && L[i].mp3));




})();</script>
		<?php
	},
	99 // after the shared scripts (wp_print_footer_scripts runs at 20)
);
get_footer();
