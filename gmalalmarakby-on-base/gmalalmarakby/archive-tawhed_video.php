<?php
defined( 'ABSPATH' ) || exit;
get_header();
?>
<style>
.lhead{display:flex;align-items:flex-end;justify-content:space-between;gap:12px;flex-wrap:wrap;margin-bottom:14px}
.lhead h1{margin:0;font-size:calc(26px*var(--fz,1))}
.lhead p{margin:2px 0 0;font-size:calc(13px*var(--fz,1));color:var(--ink-2)}
.lsearch{display:flex;align-items:center;gap:6px;background:var(--surface,#fff);border:.5px solid var(--line);border-radius:10px;padding:0 10px;height:38px;min-width:220px;flex:0 1 300px}
.lsearch i{color:var(--ink-2)}
.lsearch input{border:0;outline:none;flex:1;font-family:var(--font-body);font-size:calc(13px*var(--fz,1));background:none;min-width:0}
.lsort{height:38px;border:.5px solid var(--line);border-radius:10px;background:var(--surface,#fff);font-family:var(--font-body);font-size:calc(13px*var(--fz,1));padding:0 10px;color:var(--ink)}
.chips{display:flex;gap:6px;overflow-x:auto;scrollbar-width:none;margin-bottom:16px;cursor:grab;user-select:none}
.chips::-webkit-scrollbar{display:none}
.chips button{flex:none;white-space:nowrap;font-family:var(--font-body);font-size:calc(12.5px*var(--fz,1));padding:5px 13px;border-radius:20px;border:.5px solid var(--line);background:var(--surface,#fff);color:var(--ink-2);cursor:pointer;display:inline-flex;align-items:center;gap:6px}
.chips button.on{background:var(--green);border-color:var(--green);color:#fff}
.chips button.on .sk-t,.chips button.on .sk-n,.chips button.on .sk-r{color:#fff}
.mini{width:22px;height:22px;border-radius:50%;background:var(--burgundy);color:var(--gold-t, #E9D9A6);font-size:calc(9px*var(--fz,1));display:inline-flex;align-items:center;justify-content:center;flex:none;border:1px solid var(--gold)}
.empty{padding:40px 16px;text-align:center;color:var(--ink-2);font-size:calc(14px*var(--fz,1))}
.filters-row{display:flex;gap:8px;flex-wrap:wrap;margin-bottom:16px;position:relative;z-index:5}
/* Search and dropdowns share one row; on narrow screens the search takes a row and the dropdowns sit side by side. */
.filters-row>*{flex:1 1 200px;min-width:0}
.filters-row .lsearch{flex:1.4 1 240px;min-width:0;max-width:none}
.filters-row .tcb-btn{min-width:0}
@media(max-width:560px){.filters-row .lsearch{flex:1 1 100%}.filters-row>div{flex:1 1 calc(50% - 4px)}.filters-row .tcb-btn .lab{display:none}}
.side-box{background:var(--surface,#fff);border:.5px solid var(--line);border-radius:14px;overflow:hidden}
.side-box h3{margin:0;padding:12px 14px;font-size:calc(15px*var(--fz,1));color:var(--burgundy);border-bottom:.5px solid var(--line);display:flex;align-items:center;gap:8px}
.side-box h3 i{color:var(--gold);font-size:calc(18px*var(--fz,1))}
.flist button{all:unset;box-sizing:border-box;display:flex;align-items:center;gap:8px;width:100%;padding:9px 14px;font-size:calc(13.5px*var(--fz,1));cursor:pointer;border-bottom:.5px solid var(--sand, #EFE9DC)}
.flist button:last-child{border-bottom:0}
.flist button:hover{background:var(--cream-l, #FBF8F1)}
.flist button.on{background:var(--green);color:#fff}
.flist button.on .sk-t,.flist button.on .sk-n,.flist button.on .sk-r{color:#fff}
.flist button.zero{color:#A8A29A}
.flist .n{margin-inline-start:auto;font-size:calc(11.5px*var(--fz,1));min-width:26px;text-align:center;padding:1px 7px;border-radius:20px;background:var(--sand);color:var(--ink-2)}
.flist button.on .n{background:rgba(255,255,255,.2);color:#fff}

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
</style>
<div class="wrap">
  <div class="crumbs"><a href="<?php echo esc_url( tawhed_url( 'home' ) ); ?>">الرئيسية</a><i class="ti ti-chevron-left"></i><span class="cur">مرئيات</span></div>
  <div class="lhead">
    <div><h1>مرئيات</h1><p id="count"></p></div>
  </div>
  <div id="people"></div>
  <div class="filters-row"><label class="lsearch"><i class="ti ti-search"></i><input id="q" placeholder="ابحث في المرئيات"></label><div id="fSheikh"></div><div id="fType"></div><div id="fSort"></div></div>
  <div id="fHead"></div>
  <div class="vgrid" id="grid"></div>
  <button type="button" id="more" hidden></button>
</div>
<?php
add_action(
	'wp_footer',
	function () {
		?>
<script data-tp>(() => {

// Arabic number agreement: 1 and 2 have their own forms, 3–10 take the plural, 11+ the singular.
const arCount = (n, [one, two, few, many]) => n === 1 ? one : n === 2 ? two : (n % 100 >= 3 && n % 100 <= 10) ? n + ' ' + few : n + ' ' + many;

// Real videos from the site's مقاطع section; titles and sheikhs as on the site's YouTube channel.
const VIDEOS = window.TawhedSiteData.VIDEOS;
const S = TawhedSheikhs, $ = id => document.getElementById(id);
const norm = s => (s || '').replace(/[\u064B-\u0652\u0670\u0640]/g, '').replace(/[أإآ]/g, 'ا').replace(/ى/g, 'ي').replace(/ة/g, 'ه').toLowerCase(); // «الايمان» finds «الإيمان»
let who = 'all', type = window.TAWHED_CAT || 'all', q = '', sort = 'new';
const F = TawhedFilters, head = F.head($('fHead'), { all: 'جديد المرئيات' }), pg = F.pager($('more'), (window.TAWHED_NUM || {}).page_video || 24);
F.sort($('fSort'), v => { sort = v; pg.reset(); render(); }, { views: 'video' });
$('more').addEventListener('click', () => { pg.more(); render(); });
const sheikhs = [...new Set(VIDEOS.map(v => v.sheikh))];
const fSh = TawhedCombo.create($('fSheikh'), { label: 'الشيخ', placeholder: 'ابحث عن شيخ', onChange: v => { who = v; PR.set(v); pg.reset(); render(); },
  items: [{ value: 'all', label: 'كل المشايخ', icon: 'ti-users', count: VIDEOS.length },
    ...sheikhs.map(s => ({ value: s, sheikh: s, count: VIDEOS.filter(v => v.sheikh === s).length }))] });
const fTy = TawhedCombo.create($('fType'), { label: 'التصنيف', placeholder: 'ابحث عن تصنيف', value: type, onChange: v => { type = v; pg.reset(); render(); },
  items: [{ value: 'all', label: 'كل المرئيات', count: VIDEOS.length },
    ...[...new Set(VIDEOS.flatMap(v => v.cats || []))].map(c => ({ value: c, label: c, count: VIDEOS.filter(v => (v.cats || []).includes(c)).length })),
    // Each series with videos, by name (owner's request, 11 Dec 2026).
    ...[...new Set(VIDEOS.flatMap(v => v.series || []))].map(s => ({ value: 'ser:' + s, label: s, icon: 'ti-list-numbers', count: VIDEOS.filter(v => (v.series || []).includes(s)).length }))].filter(x => x.count) });
$('q').addEventListener('input', e => { q = e.target.value.trim(); pg.reset(); render(); });
function clearAll() { q = ''; $('q').value = ''; who = 'all'; fSh.set('all'); PR.set('all'); type = 'all'; fTy.set('all'); pg.reset(); render(); }
// The sheikhs of this section in a row of cards; a card filters like the dropdown.
const PR = TawhedPeople.mount($('people'), { people: sheikhs.map(s => ({ name: s, count: VIDEOS.filter(v => v.sheikh === s).length })),
  forms: ['مادة مرئية واحدة', 'مادتان مرئيتان', 'مواد مرئية', 'مادة مرئية'], total: VIDEOS.length, all: 'كل المشايخ', value: who, onPick: v => { who = v; fSh.set(v); pg.reset(); render(); } });
function render() {
  const list = F.order(VIDEOS.filter(v => (who === 'all' || v.sheikh === who) && (type === 'all' || (type.startsWith('ser:') ? (v.series || []).includes(type.slice(4)) : (v.cats || []).includes(type))) && (!q || norm(v.title).includes(norm(q)))), sort);
  const n = arCount(list.length, ['مادة مرئية واحدة', 'مادتان مرئيتان', 'مواد مرئية', 'مادة مرئية']);
  $('count').textContent = n;
  head.show({ parts: [who !== 'all' ? 'مرئيات ' + S.display(who) : '', type === 'all' ? '' : type.startsWith('ser:') ? type.slice(4) : type, q ? 'بحث «' + q + '»' : ''], count: n }, clearAll);
  $('grid').innerHTML = list.length ? pg.take(list).map(v => `
    <a class="vc" href="index.html#${v.id}">
      <div class="th" style="background-image:url(${v.img || (v.yt ? 'https://i.ytimg.com/vi/' + v.yt + '/hqdefault.jpg' : '')})">${TawhedNew.pic(v, 'video')}${v.dur && window.TawhedDur ? `<span class="vdur">${TawhedDur(v.dur)}</span>` : ''}<span class="play"><span><i class="ti ti-player-play"></i></span></span></div>
      <div class="row">${window.TAWHED_ONE ? '' : `<span class="av" data-sheikh="${String(v.sheikh ?? '').replace(/&/g, '&amp;').replace(/"/g, '&quot;')}"></span>`}
        <div style="min-width:0"><h3>${v.title}</h3>${window.TAWHED_ONE ? '' : `<div class="who">${S.displayHTML(v.sheikh)}</div>`}${v.date ? `<div class="when">${v.date}${TawhedVw(v)}</div>` : ''}</div></div>
    </a>`).join('') : (pg.take([]), '<div class="empty">لا توجد نتائج</div>');
  S.hydrate($('grid'));
}
render();


// Drag-to-scroll for the menu and chip rows, no scrollbar.
function dragScroll(n) { let d = false, mv = false, sx = 0, sl = 0;
  n.addEventListener('pointerdown', e => { if (e.pointerType !== 'mouse' || e.button) return; d = true; mv = false; sx = e.clientX; sl = n.scrollLeft; n.classList.add('drag'); });
  addEventListener('pointermove', e => { if (!d) return; const dx = e.clientX - sx; if (Math.abs(dx) > 4) mv = true; n.scrollLeft = sl - dx; });
  addEventListener('pointerup', () => { d = false; n.classList.remove('drag'); }); addEventListener('pointercancel', () => { d = false; n.classList.remove('drag'); });
  n.addEventListener('click', e => { if (mv) { e.preventDefault(); e.stopPropagation(); } }, true);
}

})();</script>
		<?php
	},
	99 // after the shared scripts (wp_print_footer_scripts runs at 20)
);
get_footer();
