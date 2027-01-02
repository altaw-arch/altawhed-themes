<?php
/* Ported from the approved prototype page audio.html by port.js. Edit the prototype and re-run the port, or edit here and keep both in step. */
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
.amore{display:block;margin:20px auto 0;font-family:Cairo;font-size:14px;font-weight:700;padding:9px 26px;border-radius:999px;border:.5px solid var(--line);background:#fff;color:var(--burgundy);cursor:pointer}
.amore:hover{background:var(--burgundy);border-color:var(--burgundy);color:#fff}
.amore[hidden]{display:none}
.tabs .n{font-size:11px;background:var(--sand);color:var(--ink-2);border-radius:20px;padding:0 7px;margin-inline-start:4px}
</style>
<div class="wrap">
  <div class="crumbs"><a href="<?php echo esc_url( tawhed_url( 'home' ) ); ?>">الرئيسية</a><i class="ti ti-chevron-left"></i><span class="cur">صوتيات</span></div>
  <div class="lhead"><div><h1>صوتيات</h1><p id="count"></p></div></div>
  <div id="people"></div>
  <div class="filters-row"><label class="lsearch"><i class="ti ti-search"></i><input id="q" placeholder="ابحث في الصوتيات"></label><div id="fWho"></div><div id="fCat"></div><div id="fSort"></div></div>
  <div id="fHead"></div>
  <div class="tracks" id="latest"></div>
  <button type="button" id="more" hidden></button>
</div>
<?php
add_action(
	'wp_footer',
	function () {
		?>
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

// One way of filtering in every section (assets/site/filters.js): search · sheikh · category · order, a heading that
// says what is shown, «مسح التصفية», «عرض المزيد». Every audio item, newest first.
const F = TawhedFilters, ONE = !!window.TAWHED_ONE;
const ALL = D.SERIES.flatMap(s => s.lessons.filter(l => l.snd).map(l => Object.assign({ seriesTitle: s.title, series: s.id, sheikh: s.sheikh }, l)))
  .concat(D.SINGLES).map((x, i) => [x, i]).sort((p, r) => String(r[0].date || '').localeCompare(String(p[0].date || '')) || p[1] - r[1]).map(p => p[0]);
// A shared item's link (/aud/<id>/ → ?play=): that item first in the list, and marked.
const PLAY = new URLSearchParams(location.search).get('play');
{ const i = PLAY ? ALL.findIndex(x => x.id === PLAY) : -1; if (i > 0) ALL.unshift(ALL.splice(i, 1)[0]); }
let q = '', qRaw = '', cat = window.TAWHED_CAT || 'all', who = 'all', sort = 'new', shownList = ALL;
const forms = ['مادة صوتية واحدة', 'مادتان صوتيتان', 'مواد صوتية', 'مادة صوتية'];
// The series and the sheikhs that have audio: one of videos alone is not counted here.
const SER = D.SERIES.filter(s => s.lessons.some(l => l.snd)).length, WHO = D.sheikhs.filter(s => ALL.some(x => x.sheikh === s));
$('count').textContent = ONE
  ? arCount(ALL.length, forms) + (SER ? ' · ' + arCount(SER, ['سلسلة واحدة', 'سلسلتان', 'سلاسل', 'سلسلة']) : '')
  : arCount(WHO.length, ['شيخ واحد', 'شيخان', 'مشايخ', 'شيخًا']) + ' · ' + arCount(SER, ['سلسلة واحدة', 'سلسلتان', 'سلاسل', 'سلسلة']);
const fWho = TawhedCombo.create($('fWho'), { label: 'الشيخ', placeholder: 'ابحث عن شيخ', onChange: v => { who = v; PR.set(v); pg.reset(); render(); },
  items: [{ value: 'all', label: 'كل المشايخ', icon: 'ti-users', count: ALL.length }, ...D.sheikhs.map(s => ({ value: s, sheikh: s, count: ALL.filter(x => x.sheikh === s).length })).filter(x => x.count)] });
if (ONE && D.sheikhs.length < 2) $('fWho').remove(); // one sheikh: nothing to choose
const catItems = [{ value: 'all', label: 'كل الصوتيات', count: ALL.length }, { value: 'series', label: 'السلاسل العلمية', count: ALL.filter(x => x.seriesTitle).length }, ...[...new Set(D.SINGLES.map(x => x.cat).filter(Boolean))].map(c => ({ value: c, label: c, count: D.SINGLES.filter(x => x.cat === c).length })), ...D.SERIES.filter(s => s.lessons.some(l => l.mp3)).map(s => ({ value: 'ser:' + s.id, label: s.title, icon: 'ti-list-numbers', count: s.lessons.filter(l => l.mp3).length }))];
if (!catItems.some(i => i.value === cat)) cat = 'all'; // a category page with nothing to list
const fCat = TawhedCombo.create($('fCat'), { label: 'التصنيف', placeholder: 'ابحث عن تصنيف', value: cat, onChange: v => { cat = v; pg.reset(); render(); },
  items: catItems });

F.sort($('fSort'), v => { sort = v; pg.reset(); render(); }, { views: 'audio', word: 'الأكثر استماعًا' });
const head = F.head($('fHead'), { all: ONE ? 'كل الصوتيات' : 'جديد الصوتيات' });
const pg = F.pager($('more'), (window.TAWHED_NUM || {}).page_audio || (ONE ? 40 : 30));
$('more').addEventListener('click', () => { pg.more(); render(); });
$('q').addEventListener('input', e => { qRaw = e.target.value.trim(); q = norm(qRaw); pg.reset(); render(); });
function clearAll() { q = qRaw = ''; $('q').value = ''; cat = 'all'; fCat.set('all'); who = 'all'; fWho.set('all'); PR.set('all'); pg.reset(); render(); }
function render() {
  const ser = String(cat).startsWith('ser:') && D.SERIES.find(z => 'ser:' + z.id === cat);
  let lt = (ser ? ser.lessons.filter(x => x.mp3).map(l => Object.assign({ sheikh: ser.sheikh }, l)) : ALL.filter(x => cat === 'all' || (cat === 'series' ? x.seriesTitle : x.cat === cat)))
    .filter(x => (who === 'all' || x.sheikh === who) && (!q || norm(x.t).includes(q)));
  if (!ser || sort !== 'new') lt = F.order(lt, sort, x => x.t);
  shownList = lt;
  const catLabel = cat === 'all' ? '' : cat === 'series' ? 'السلاسل العلمية' : ser ? ser.title : cat;
  head.show({ parts: [who !== 'all' ? 'صوتيات ' + S.display(who) : '', catLabel, qRaw ? 'بحث «' + qRaw + '»' : ''], count: arCount(lt.length, forms) }, clearAll);
  $('latest').innerHTML = lt.length ? pg.take(lt).map(x => rowHTML(x, ser ? { num: true } : {})).join('') : (pg.take([]), '<div class="empty">لا نتائج</div>');
  S.hydrate(document); paintRows(A.state());
}
wireRows($('latest'), () => shownList);
// The sheikhs of this section in a row of cards; a card filters like the list above (his page opens from his name).
const PR = TawhedPeople.mount($('people'), { people: WHO.map(s => ({ name: s, count: ALL.filter(x => x.sheikh === s).length })),
  forms, total: ALL.length, all: 'كل المشايخ', value: who, onPick: v => { who = v; fWho.set(v); pg.reset(); render(); } });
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
