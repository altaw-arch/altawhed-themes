<?php
/* Ported from the approved prototype page sheikh-audio.html by port.js. Edit the prototype and re-run the port, or edit here and keep both in step. */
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

.shead{display:flex;align-items:center;gap:18px;background:#fff;border:.5px solid var(--line);border-radius:18px;padding:18px;margin-bottom:8px;flex-wrap:wrap}
.shead .ph{width:96px;height:96px;border-radius:50%;background:var(--burgundy, #7A1F1F);color:var(--gold-t, #E9D9A6);font-size:24px;display:flex;align-items:center;justify-content:center;border:3px solid #fff;box-shadow:0 0 0 2px var(--gold);flex:none}
.shead h1{margin:0;font-size:24px;line-height:1.5}
.shead p{margin:4px 0 0;font-size:13px;color:var(--ink-2)}
.shead .acts{margin-inline-start:auto;display:flex;gap:8px}
.shead .acts button{display:inline-flex;align-items:center;gap:6px;border-radius:10px;padding:8px 14px;font-family:Cairo;font-size:13px;font-weight:700;cursor:pointer;border:.5px solid var(--line);background:#fff;color:var(--ink)}
.shead .acts button.btn-primary{background:var(--burgundy);color:#fff;border-color:var(--burgundy)}
</style>
<div class="wrap">
  <div class="crumbs"><a href="<?php echo esc_url( tawhed_url( 'home' ) ); ?>">الرئيسية</a><i class="ti ti-chevron-left"></i><a href="<?php echo esc_url( tawhed_url( 'audio' ) ); ?>">صوتيات</a><i class="ti ti-chevron-left"></i><span class="cur" id="crumb"></span></div>
  <div class="shead"><span class="ph" id="ph"></span><div><h1 id="nm"></h1><p id="stats"></p></div>
    <div class="acts"><button class="btn-primary" id="playAll"><i class="ti ti-player-play"></i>تشغيل الكل</button><button data-share><i class="ti ti-share"></i>مشاركة</button></div></div>
  <div class="tabs" id="tabs"><button class="on" data-t="series">السلاسل<span class="n" id="n1"></span></button><button data-t="singles">المحاضرات المفردة<span class="n" id="n2"></span></button></div>
  <div class="filters-row"><label class="lsearch"><i class="ti ti-search"></i><input id="q" placeholder="ابحث في صوتيات الشيخ"></label></div>
  <div id="pane"></div>
</div>
<?php
add_action(
	'wp_footer',
	function () {
		echo '<script data-tp>window.TAWHED_CURRENT = ' . wp_json_encode( tawhed_sheikh_fullname( get_query_var( 'tawhed_page' ) ? get_term_by( 'slug', get_query_var( 'tawhed_sheikh' ), 'tawhed_sheikh' ) : get_queried_object() ), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG ) . ";</script>\n";
		?>
<script data-tp>(() => {


const arCount = (n, [one, two, few, many]) => n === 1 ? one : n === 2 ? two : (n % 100 >= 3 && n % 100 <= 10) ? n + ' ' + few : n + ' ' + many;
const S = TawhedSheikhs, A = TawhedAudio, D = TawhedAudioData, $ = id => document.getElementById(id);
const norm = s => (s || '').replace(/[\u064B-\u0652\u0670\u0640]/g, '').replace(/[أإآ]/g, 'ا').replace(/ى/g, 'ي').replace(/ة/g, 'ه');
const seriesCount = sh => D.SERIES.filter(s => s.sheikh === sh).length;
const sheikhAudio = sh => D.SERIES.filter(s => s.sheikh === sh).flatMap(s => s.lessons).length + D.SINGLES.filter(x => x.sheikh === sh).length;
const sheikhUrl = sh => 'sheikh-audio.html?s=' + encodeURIComponent(sh);
const trackOf = x => ({ id: x.id, src: x.mp3, title: x.t, sheikh: x.sheikh || x.reciter });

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
      ${x.mp3 ? `<a href="${window.TawhedDL ? TawhedDL(x.mp3) : x.mp3}" download aria-label="تحميل"><i class="ti ti-download"></i></a>` : ''}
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

const sh = (window.TAWHED_CURRENT || new URLSearchParams(location.search).get('s') || '');
const series = D.SERIES.filter(s => s.sheikh === sh), singles = D.SINGLES.filter(x => x.sheikh === sh);
const PLAY = new URLSearchParams(location.search).get('play');
let tab = series.length && !(PLAY && singles.some(x => x.id === PLAY)) ? 'series' : 'singles', q = '';
// The open tab is kept in the address (?t=), so a reload returns to it.
{ const P0 = new URLSearchParams(location.search), t0 = P0.get('t'); if ((t0 === 'series' || t0 === 'singles') && !P0.get('play')) tab = t0; }
const keepTab = t => { const u = new URL(location.href); u.searchParams.set('t', t); history.replaceState(history.state, '', u); };
document.title = S.display(sh) + ' – صوتيات – ' + (window.TAWHED_SITE || '');
$('crumb').innerHTML = S.displayHTML(sh); $('nm').innerHTML = S.displayHTML(sh); S.render($('ph'), sh);
$('stats').textContent = [arCount(series.length, ['سلسلة واحدة', 'سلسلتان', 'سلاسل', 'سلسلة']), arCount(singles.length, ['محاضرة مفردة', 'محاضرتان مفردتان', 'محاضرات مفردة', 'محاضرة مفردة'])].join(' · ');
$('n1').textContent = series.length; $('n2').textContent = singles.length;
const tabs = $('tabs').querySelectorAll('button');
tabs.forEach(b => { b.classList.toggle('on', b.dataset.t === tab); b.onclick = () => { tab = b.dataset.t; keepTab(tab); tabs.forEach(x => x.classList.toggle('on', x === b)); render(); }; });
$('q').addEventListener('input', e => { q = norm(e.target.value.trim()); render(); });
function render() {
  if (tab === 'series') {
    const list = series.filter(s => !q || norm(s.title).includes(q));
    $('pane').innerHTML = list.length ? '<div class="sergrid">' + list.map(s => `
      <a class="sercard${s.lessons.length ? '' : ' empty-s'}" href="series.html?id=${s.id}"><div class="top"${s.img ? ` style="--img:url(${s.img})"` : ''}><i class="ti ti-list-numbers"></i><b>${s.title}</b></div>
      <div class="bot">${s.lessons.length ? arCount(s.lessons.length, ['درس واحد', 'درسان', 'دروس', 'درسًا']) + (s.lessons.some(l => l.yt) ? ' · صوت وفيديو' : ' · صوت') : 'لا دروس فيها بعد'}
      <span class="play" title="تشغيل السلسلة" aria-label="تشغيل السلسلة"><i class="ti ti-player-play"></i></span></div></a>`).join('') + '</div>' : '<div class="empty">لا نتائج</div>';
  } else {
    const list = singles.filter(x => !q || norm(x.t).includes(q));
    $('pane').innerHTML = list.length ? '<div class="tracks">' + list.map(x => rowHTML(x, { noSheikh: true })).join('') + '</div>' : '<div class="empty">لا توجد محاضرات مفردة لهذا الشيخ</div>';
    S.hydrate($('pane')); paintRows(A.state());
  }
}
wireRows($('pane'), () => singles);
// Play everything this sheikh has in the preview, starting with the single lectures.
$('playAll').onclick = () => { const first = singles.concat(series.flatMap(s => s.lessons)).find(x => x.mp3); if (first) A.play(trackOf(first)); };
render();
TawhedMark(PLAY);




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
