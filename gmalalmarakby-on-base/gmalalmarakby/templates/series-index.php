<?php
defined( 'ABSPATH' ) || exit;
get_header();
?>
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
#pane .sec-h{margin-top:34px;padding-top:26px;background:linear-gradient(90deg,transparent,rgba(var(--gold-rgb, 201,162,74),.55) 12%,rgba(var(--gold-rgb, 201,162,74),.55) 88%,transparent) top/100% 1px no-repeat}
#pane .sec-h:first-child{margin-top:6px;padding-top:0;background:none}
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

.vgrid{display:grid;grid-template-columns:repeat(auto-fill,minmax(250px,1fr));gap:22px 16px}
.vc{display:block;cursor:pointer}
.vc .th{aspect-ratio:16/9;border-radius:12px;background:var(--deep, #3B0F0F) center/cover;position:relative;overflow:hidden;transition:border-radius .2s}
.vc:hover .th{border-radius:4px}
.vc .th .badge{position:absolute;bottom:6px;left:6px;background:rgba(0,0,0,.8);color:#fff;font-size:calc(11px*var(--fz,1));padding:1px 6px;border-radius:5px}
.vc .th .play{position:absolute;inset:0;display:flex;align-items:center;justify-content:center;opacity:0;transition:opacity .2s;background:rgba(0,0,0,.25)}
.vc .th .play span{width:52px;height:52px;border-radius:50%;background:var(--gold);color:#1C1C1C;display:flex;align-items:center;justify-content:center;font-size:calc(24px*var(--fz,1))}
.vc:hover .th .play{opacity:1}
.vc .row{display:flex;gap:10px;margin-top:10px}
.vc .av{width:36px;height:36px;border-radius:50%;background:var(--burgundy);color:var(--gold-t, #E9D9A6);font-size:calc(11px*var(--fz,1));display:flex;align-items:center;justify-content:center;flex:none;border:1.5px solid var(--gold)}
.vc h3{margin:0 0 3px;font-size:calc(15px*var(--fz,1));line-height:1.55;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden}
.vc .who{font-size:calc(12.5px*var(--fz,1))}
.vc .when{font-size:calc(12px*var(--fz,1));color:var(--ink-2)}

.bgrid{display:grid;grid-template-columns:repeat(auto-fill,minmax(170px,1fr));gap:16px}
@media(max-width:560px){.bgrid{grid-template-columns:repeat(2,minmax(0,1fr));gap:12px}}
.bc{background:var(--surface,#fff);border:.5px solid var(--line);border-radius:14px;padding:10px;display:flex;flex-direction:column;transition:border-color .15s,transform .15s}
.bc:hover{border-color:var(--gold);transform:translateY(-2px)}
.cover{container-type:inline-size;aspect-ratio:3/4.2;border-radius:5px 9px 9px 5px;position:relative;overflow:hidden;box-shadow:0 8px 18px rgba(var(--deep-rgb, 59,15,15),.2),inset 5px 0 0 rgba(0,0,0,.18);
  display:flex;flex-direction:column;align-items:center;justify-content:center;color:var(--gold-t, #F3E6C4);text-align:center}
.cover::before{content:"";position:absolute;inset:3.7cqw;border:1.5px solid var(--gold);border-radius:4px}
.cover::after{content:"";position:absolute;inset:5.6cqw;border:.5px solid rgba(var(--gold-rgb, 201,162,74),.55);border-radius:3px}
.cover .orn{color:var(--gold);font-size:6.7cqw;letter-spacing:1.5cqw;position:relative}
.cover .ct{font-family:Amiri,serif;font-weight:700;font-size:11cqw;line-height:1.35;margin:3.7cqw 0;padding:0 10cqw;position:relative;color:#fff}
.cover .ca{font-size:5cqw;padding:0 10cqw;position:relative}
.cover.img{background-size:cover;background-position:center;background-color:var(--sand, #F1ECDF)}
.cover.img::before,.cover.img::after{display:none}
.cover .sk-t{color:rgba(var(--gold-t-rgb, 233,217,166),.75)}.cover .sk-n{color:var(--gold-t, #F3E6C4)}
.bc h3{margin:10px 2px 2px;font-size:calc(14px*var(--fz,1));line-height:1.6;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden;min-height:2.6em}
.bc .who{font-size:calc(12px*var(--fz,1));margin:0 2px;display:flex;align-items:center;gap:6px;min-height:22px}
.bc .who.none{color:#A8A29A}
.bc .acts{display:flex;align-items:center;gap:4px;margin-top:10px;padding-top:8px;border-top:.5px solid var(--sand, #EFE9DC)}
.bc .acts a.det{flex:1;font-size:calc(12.5px*var(--fz,1));font-weight:700;color:var(--burgundy);display:inline-flex;align-items:center;gap:4px}
.bc .acts .ic{width:32px;height:32px;border-radius:50%;border:.5px solid var(--line);background:var(--surface,#fff);color:var(--ink-2);display:inline-flex;align-items:center;justify-content:center;font-size:calc(16px*var(--fz,1));cursor:pointer}
.bc .acts .ic:hover{background:var(--burgundy);border-color:var(--burgundy);color:#fff}
.bc .acts .ic.off{opacity:.35;pointer-events:none}

.cons{display:grid;grid-template-columns:minmax(0,1fr) 290px;gap:20px;align-items:start}
@media(max-width:920px){.cons{grid-template-columns:minmax(0,1fr)}.cons aside{display:none}}
.cons aside{position:sticky;top:14px;display:grid;gap:14px}
@media(max-width:920px){.cons aside{display:none}}
.csearch{padding:10px 12px;border-bottom:.5px solid var(--line)}
.csearch input{width:100%;height:34px;border:.5px solid var(--line);border-radius:8px;padding:0 10px;font-family:var(--font-body);font-size:calc(13px*var(--fz,1));outline:none;box-sizing:border-box}
.ask{border-radius:14px;padding:16px;color:#fff;background:var(--burgundy-d, #5A1414)}
.ask h3{margin:0 0 4px;font-size:calc(16px*var(--fz,1))}.ask p{margin:0 0 10px;font-size:calc(12.5px*var(--fz,1));color:var(--sand, #F1E9D2);line-height:1.8}
.ask a{display:inline-flex;align-items:center;gap:6px;background:var(--gold);color:#1C1C1C;font-weight:700;font-size:calc(13px*var(--fz,1));padding:7px 14px;border-radius:10px}
.qcard{background:var(--surface,#fff);border:.5px solid var(--line);border-radius:14px;padding:14px 16px;margin-bottom:12px;transition:border-color .15s}
.qcard:hover{border-color:var(--gold)}
.qcard h2{margin:0 0 6px;font-size:calc(17px*var(--fz,1));line-height:1.6}
.qcard h2 a:hover{color:var(--burgundy)}
.qcard .ex{margin:0 0 10px;font-size:calc(14px*var(--fz,1));line-height:1.9;color:#3A3F46;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden}
.qcard .meta{border:0;padding-bottom:0;display:flex;align-items:center;gap:8px 12px;flex-wrap:wrap;font-size:calc(12.5px*var(--fz,1));color:var(--ink-2)}
.qcard .cat{background:var(--burgundy);color:#fff;font-size:calc(11.5px*var(--fz,1));font-weight:600;padding:2px 10px;border-radius:20px;cursor:pointer;border:0;font-family:var(--font-body)}
.qcard .who{display:inline-flex;align-items:center;gap:6px}
.qcard .acts{margin-inline-start:auto;display:flex;gap:4px}
.qcard .acts button{width:32px;height:32px;border-radius:50%;border:.5px solid var(--line);background:var(--surface,#fff);color:var(--ink-2);cursor:pointer;display:inline-flex;align-items:center;justify-content:center;font-size:calc(16px*var(--fz,1))}
.qcard .acts button:hover,.qcard .acts button.on{background:var(--burgundy);border-color:var(--burgundy);color:#fff}

.sercard .top .tp{position:absolute;top:10px;left:10px;font-size:calc(11px*var(--fz,1));font-weight:700;background:rgba(255,255,255,.16);color:var(--gold-t, #F3E6C4);padding:2px 9px;border-radius:20px}
.sercard .bot .nm2{font-size:calc(12.5px*var(--fz,1));min-width:0;flex:1;line-height:1.6;overflow-wrap:anywhere}.sercard .top{flex:1}.sercard .bot .play{flex:none;align-self:center}
.counts{display:flex;flex-wrap:wrap;justify-content:center;gap:4px;margin-top:4px}
.counts span{display:inline-flex;align-items:center;gap:3px;font-size:calc(11.5px*var(--fz,1));background:var(--sand);color:var(--ink-2);border-radius:20px;padding:1px 8px}
.counts i{font-size:calc(13px*var(--fz,1));color:var(--burgundy)}

.topics{display:flex;gap:6px;flex-wrap:wrap;margin:-4px 0 16px}
.topics button{all:unset;cursor:pointer;font-size:calc(13px*var(--fz,1));font-weight:600;padding:5px 14px;border-radius:20px;border:.5px solid var(--line);background:var(--surface,#fff);color:var(--ink-2)}
.topics button:hover{background:var(--burgundy);border-color:var(--burgundy);color:#fff}
.topics button.on{background:var(--green);border-color:var(--green);color:#fff}
.topics button.on:hover{background:var(--burgundy);border-color:var(--burgundy)}
.topics .n{font-size:calc(11px*var(--fz,1));opacity:.8;margin-inline-start:4px}
</style>
<div class="wrap">
  <div class="crumbs"><a href="<?php echo esc_url( tawhed_url( 'home' ) ); ?>">الرئيسية</a><i class="ti ti-chevron-left"></i><span class="cur">السلاسل</span></div>
  <div class="lhead"><div><h1>السلاسل</h1><p id="count"></p></div></div>
  <div class="filters-row"><label class="lsearch"><i class="ti ti-search"></i><input id="q" placeholder="ابحث عن سلسلة"></label><div id="fSheikh"></div><div id="fTopic"></div></div>
  <div id="pane"></div>
</div>
<?php
add_action(
	'wp_footer',
	function () {
		?>
<script data-tp>(() => {


const arCount = (n, [one, two, few, many]) => n === 1 ? one : n === 2 ? two : (n % 100 >= 3 && n % 100 <= 10) ? n + ' ' + few : n + ' ' + many;
// The site gives this page the series alone (no lessons, their count only: window.TawhedSeriesList), not every section.
const S = TawhedSheikhs, A = TawhedAudio, D = window.TawhedSeriesList ? { SERIES: window.TawhedSeriesList, SINGLES: [], RECITATIONS: [] } : TawhedAudioData, $ = id => document.getElementById(id);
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

const T = TawhedSiteData;
// Same sheikh however the name is written.
const same = (a, b) => { const x = S.find(a), y = S.find(b); return x && y ? x.name === y.name : a === b; };
const MONTHS = ['يناير','فبراير','مارس','أبريل','مايو','يونيو','يوليو','أغسطس','سبتمبر','أكتوبر','نوفمبر','ديسمبر'];
const fmtDate = d => { if (!d || !/^\d{4}-/.test(d)) return d || ''; const [y, m, day] = d.split('-').map(Number); return day + '/\u200F' + m + '/\u200F' + y; };
// What a sheikh has in each section.
function holdings(sh) {
  const series = D.SERIES.filter(s => same(s.sheikh, sh));
  return {
    videos: T.VIDEOS.filter(v => same(v.sheikh, sh)),
    audio: D.SINGLES.filter(x => same(x.sheikh, sh)).concat(series.flatMap(s => s.lessons)),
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
  return `<a class="sercard${n || s.books ? '' : ' empty-s'}" href="${s.url && s.books ? s.url : `series.html?id=${s.id}`}"><div class="top"${s.img ? ` style="--img:url(${s.img})"` : ''}><span class="tp">${topicOf(s.id)}</span><b>${s.title}</b></div>
    <div class="bot">${withSheikh && !window.TAWHED_ONE ? `<span class="mini" data-sheikh="${String(s.sheikh ?? '').replace(/&/g, '&amp;').replace(/"/g, '&quot;')}"></span><span class="nm2">${S.displayHTML(s.sheikh)}</span>` : (n ? arCount(n, ['درس واحد', 'درسان', 'دروس', 'درسًا']) : s.books ? arCount(s.books, ['كتاب واحد', 'كتابان', 'كتب', 'كتابًا']) : 'لم تُنقل دروسها بعد')}
    <span class="play" title="تشغيل السلسلة" aria-label="تشغيل السلسلة"><i class="ti ti-player-play"></i></span></div></a>`;
}

let q = '', who = 'all', topic = 'all';
const sheikhs = [...new Set(D.SERIES.map(s => s.sheikh).filter(Boolean))];
TawhedCombo.create($('fSheikh'), { label: 'الشيخ', placeholder: 'ابحث عن شيخ', onChange: v => { who = v; render(); },
  items: [{ value: 'all', label: 'كل المشايخ', icon: 'ti-users', count: D.SERIES.length }, ...sheikhs.map(s => ({ value: s, sheikh: s, count: D.SERIES.filter(x => x.sheikh === s).length }))] });
const fTopic = TawhedCombo.create($('fTopic'), { label: 'التخصص', search: false, onChange: v => { topic = v; render(); },
  items: [{ value: 'all', label: 'كل التخصصات', count: D.SERIES.length }, ...Object.keys(TOPICS).map(t => ({ value: t, label: t, count: D.SERIES.filter(s => topicOf(s.id) === t).length })).filter(x => x.count)] });
$('q').addEventListener('input', e => { q = norm(e.target.value.trim()); render(); });
function render() {
  const list = D.SERIES.filter(s => (!q || norm(s.title).includes(q) || norm(S.display(s.sheikh)).includes(q)) && (who === 'all' || s.sheikh === who) && (topic === 'all' || topicOf(s.id) === topic));
  $('count').textContent = arCount(list.length, ['سلسلة واحدة', 'سلسلتان', 'سلاسل', 'سلسلة']);
  if (!list.length) { $('pane').innerHTML = '<div class="empty">لا نتائج</div>'; return; }
  // Grouped by topic when no topic is chosen.
  const groups = topic === 'all' ? Object.keys(TOPICS) : [topic];
  $('pane').innerHTML = groups.map(t => { const g = list.filter(s => topicOf(s.id) === t); if (!g.length) return '';
    return `<h2 class="sec-h"><i class="ti ti-bookmarks"></i>${t}<span style="font-size:calc(13px*var(--fz,1));color:var(--ink-2);font-weight:400">${arCount(g.length, ['سلسلة واحدة', 'سلسلتان', 'سلاسل', 'سلسلة'])}</span></h2>
      <div class="sergrid">${g.map(s => seriesCard(s, true)).join('')}</div>`; }).join('');
  S.hydrate($('pane'));
}
render();




})();</script>
		<?php
	},
	99 // after the shared scripts (wp_print_footer_scripts runs at 20)
);
get_footer();
