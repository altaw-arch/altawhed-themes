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
</style>
<div class="wrap">
  <div class="crumbs"><a href="<?php echo esc_url( tawhed_url( 'home' ) ); ?>">الرئيسية</a><i class="ti ti-chevron-left"></i><a href="<?php echo esc_url( tawhed_url( 'library' ) ); ?>">المكتبة</a><i class="ti ti-chevron-left"></i><span class="cur">الكتب</span></div>
  <div class="lhead">
    <div><h1>الكتب</h1><p id="count"></p></div>
  </div>
  <div id="people"></div>
  <div class="filters-row"><label class="lsearch"><i class="ti ti-search"></i><input id="q" placeholder="ابحث عن كتاب"></label><div id="fAuthor"></div><div id="fCat"></div><div id="fSort"></div></div>
  <div id="fHead"></div>
  <div class="bgrid" id="grid"></div>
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

// Real books from the site's كتب section (titles, dates and PDF links as on altawhed.net).
// The site gives an author for only two of them, so the rest show no author.
const BOOKS = window.TawhedSiteData.BOOKS; // a category page chooses its category in the list below
const COLORS = ['var(--burgundy, #7A1F1F)', 'var(--green, #1F6B45)', 'var(--burgundy-d, #5A2020)', 'var(--gold-d, #6B4E16)', 'var(--deep, #3B0F0F)', 'var(--green-d, #174F34)'];
const S = TawhedSheikhs, $ = id => document.getElementById(id);
const norm = s => (s || '').replace(/[\u064B-\u0652\u0670\u0640]/g, '').replace(/[أإآ]/g, 'ا').replace(/ى/g, 'ي').replace(/ة/g, 'ه').toLowerCase(); // «الايمان» finds «الإيمان»
let who = 'all', q = '', sort = 'new', cat = window.TAWHED_CAT || 'all';
const F = TawhedFilters, head = F.head($('fHead'), { all: 'جديد الكتب' }), pg = F.pager($('more'), (window.TAWHED_NUM || {}).page_book || 24);
$('more').addEventListener('click', () => { pg.more(); render(); });
const shortTitle = t => t.replace(/^كتاب\s+/, '');
const coverTitle = t => { const w = shortTitle(t).split(' '); return w.length > 2 ? w.slice(0, Math.ceil(w.length / 2)).join(' ') + '<br>' + w.slice(Math.ceil(w.length / 2)).join(' ') : w.join(' '); };

// Author filter: only authors the site records, with counts.
const authors = [...new Set(BOOKS.filter(b => b.author).map(b => b.author))];
const fAu = TawhedCombo.create($('fAuthor'), { label: 'المؤلف', placeholder: 'ابحث عن مؤلف', onChange: v => { who = v; PR.set(v); pg.reset(); render(); },
  items: [{ value: 'all', label: 'كل المؤلفين', icon: 'ti-users', count: BOOKS.length },
    ...authors.map(a => ({ value: a, sheikh: a, count: BOOKS.filter(b => b.author === a).length }))] });
F.sort($('fSort'), v => { sort = v; pg.reset(); render(); }, { views: 'book', word: 'الأكثر قراءة' });
const cats = [...new Set(BOOKS.flatMap(b => b.cats || []))];
if (cat !== 'all' && !cats.includes(cat)) cat = 'all';
const fCa = cats.length ? TawhedCombo.create($('fCat'), { label: 'التصنيف', placeholder: 'ابحث عن تصنيف', value: cat, onChange: v => { cat = v; pg.reset(); render(); },
  items: [{ value: 'all', label: 'كل الكتب', count: BOOKS.length }, ...cats.map(c => ({ value: c, label: c, count: BOOKS.filter(b => (b.cats || []).includes(c)).length }))] }) : null;
if (!fCa) $('fCat').remove();
$('q').addEventListener('input', e => { q = e.target.value.trim(); pg.reset(); render(); });
function clearAll() { q = ''; $('q').value = ''; who = 'all'; fAu.set('all'); PR.set('all'); cat = 'all'; fCa && fCa.set('all'); pg.reset(); render(); }
// The sheikhs among the authors, in a row of cards; a card filters like the dropdown.
const PR = TawhedPeople.mount($('people'), { people: authors.filter(a => S.find(a)).map(a => ({ name: a, count: BOOKS.filter(b => b.author === a).length })),
  forms: ['كتاب واحد', 'كتابان', 'كتب', 'كتابًا'], total: BOOKS.length, all: 'كل المؤلفين', value: who, onPick: v => { who = v; fAu.set(v); pg.reset(); render(); } });

function render() {
  let list = BOOKS.filter(b => (who === 'all' || b.author === who) && (cat === 'all' || (b.cats || []).includes(cat)) && (!q || norm(b.title).includes(norm(q))));
  list.sort((a, b) => sort === 'az' ? shortTitle(a.title).localeCompare(shortTitle(b.title), 'ar') : sort === 'old' ? a.date.localeCompare(b.date) : b.date.localeCompare(a.date));
  if (sort === 'views') list = F.order(list, sort);
  const n = arCount(list.length, ['كتاب واحد', 'كتابان', 'كتب', 'كتابًا']);
  $('count').textContent = n;
  head.show({ parts: [who !== 'all' ? 'كتب ' + (S.find(who) ? S.display(who) : who) : '', cat !== 'all' ? cat : '', q ? 'بحث «' + q + '»' : ''], count: n }, clearAll);
  $('grid').innerHTML = list.length ? pg.take(list).map((b, i) => `
    <div class="bc">
      <a href="${b.page || 'book.html'}"><div class="cover${b.img ? ' img' : ''}" style="${b.img ? 'background-image:url(' + b.img + ')' : 'background:radial-gradient(circle at 50% 50%,transparent 0 46%,rgba(var(--gold-rgb, 201,162,74),.10) 47% 49%,transparent 50%) 0 0/36px 36px,linear-gradient(160deg,' + COLORS[BOOKS.indexOf(b) % COLORS.length] + ' 0%,var(--deep-2, #2A0A0A) 100%)'}">${TawhedNew.pic(b, 'book')}
        ${b.img ? '' : `<div class="orn">✦ ✦ ✦</div><div class="ct">${coverTitle(b.title)}</div>${b.author && !window.TAWHED_ONE ? `<div class="ca" data-sheikh-name="${String(b.author ?? '').replace(/&/g, '&amp;').replace(/"/g, '&quot;')}" data-plain></div>` : ''}`}</div></a>
      <h3><a href="${b.page || 'book.html'}">${b.title}</a></h3>${TawhedVw(b, 'r')}
      ${window.TAWHED_ONE ? '' : b.author ? `<div class="who"><span class="mini" data-sheikh="${String(b.author ?? '').replace(/&/g, '&amp;').replace(/"/g, '&quot;')}"></span><span>${S.displayHTML(b.author)}</span></div>` : '<div class="who none">—</div>'}
      <div class="acts bc-acts"><a class="ic" aria-label="عرض" title="عرض" href="${b.page || 'book.html'}"><i class="ti ti-book-2"></i></a>${b.pdf && !b.ro ? `<a class="ic" href="${b.pdf}" download aria-label="تحميل" title="تحميل"><i class="ti ti-download"></i></a>` : ''}</div>
    </div>`).join('') : (pg.take([]), '<div class="empty">لا توجد نتائج</div>');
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
