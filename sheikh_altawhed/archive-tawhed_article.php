<?php
/* Ported from the approved prototype page articles.html by port.js. Edit the prototype and re-run the port, or edit here and keep both in step. */
defined( 'ABSPATH' ) || exit;
get_header();
?>
<style>
/* المقالات: a list of articles to read (no picture cards): title, excerpt, writer with his photo, date and reading time. */
/* The page head, search and filters are the same as every other section of the site. */
.lhead{display:flex;align-items:flex-end;justify-content:space-between;gap:12px;flex-wrap:wrap;margin-bottom:14px}
.lhead h1{margin:0;font-size:26px}
.lhead p{margin:2px 0 0;font-size:13px;color:var(--ink-2)}
.lsearch{display:flex;align-items:center;gap:6px;background:#fff;border:.5px solid var(--line);border-radius:10px;padding:0 10px;height:38px;min-width:220px;flex:0 1 300px}
.lsearch i{color:var(--ink-2)}
.lsearch input{border:0;outline:none;flex:1;font-family:Cairo;font-size:13px;background:none;min-width:0}
.filters-row{display:flex;gap:8px;flex-wrap:wrap;margin-bottom:16px;position:relative;z-index:5}
.filters-row>*{flex:1 1 200px;min-width:0}
.filters-row .lsearch{flex:1.4 1 240px;min-width:0;max-width:none}
.filters-row .tcb-btn{min-width:0}
@media(max-width:560px){.filters-row .lsearch{flex:1 1 100%}.filters-row>div{flex:1 1 calc(50% - 4px)}.filters-row .tcb-btn .lab{display:none}}
/* One card per article, as the consultations (not one long box). */
.alist{display:block}
.arow{display:block;padding:18px 20px;background:#fff;border:.5px solid var(--line);border-radius:14px;margin-bottom:12px;position:relative;overflow:hidden;transition:background .15s,border-color .15s}
.arow:hover{border-color:var(--gold)}
.arow:hover{background:var(--cream-l, #FBF8F1)}
.arow::before{content:"";position:absolute;inset-block:18px;inset-inline-start:0;width:3px;border-radius:3px;background:var(--gold);opacity:0;transition:opacity .15s}
.arow:hover::before{opacity:1}
.arow .top{display:flex;align-items:center;gap:6px 12px;flex-wrap:wrap;margin-bottom:10px;font-size:12px;color:var(--ink-2)}
.arow .top i{color:var(--gold)}
.acat{display:inline-block;background:var(--burgundy);color:#fff;font-size:11px;font-weight:700;padding:2px 10px;border-radius:999px}
.arow h2{font-size:19px;line-height:1.6;margin:0 0 6px;color:var(--ink)}
.arow:hover h2{color:var(--burgundy)}
.arow .ex{margin:0;color:var(--ink-2);font-family:Amiri,serif;font-size:17px;line-height:1.9;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden}
.arow .bot{display:flex;align-items:center;gap:8px 12px;margin-top:10px} /* the writer and «اقرأ المقال»: a line of their own, never over the excerpt */
.arow .by{display:flex;align-items:center;gap:8px;min-width:0;font-size:13px}
.arow .by .av{width:30px;height:30px;border-radius:50%;background:var(--burgundy, #7A1F1F);color:var(--gold-t, #E9D9A6);font-size:10px;display:flex;align-items:center;justify-content:center;flex:none}
.arow .by small{color:var(--ink-2)}
.arow .go{margin-inline-start:auto;flex:none;color:var(--green);font-size:13px;font-weight:700;display:flex;align-items:center;gap:2px}
.amore{display:block;margin:20px auto 0;font-family:Cairo;font-size:14px;font-weight:700;padding:9px 26px;border-radius:999px;border:.5px solid var(--line);background:#fff;color:var(--burgundy);cursor:pointer}
.amore:hover{background:var(--burgundy);border-color:var(--burgundy);color:#fff}
.amore[hidden]{display:none}
.aempty{text-align:center;color:var(--ink-2);padding:40px 10px}
@media(max-width:620px){.arow{padding:14px}.arow h2{font-size:17px}.arow .go,.arow .bot.solo{display:none}}
</style>
<?php $tawhed_msh = 'msh' === ( $GLOBALS['tawhed_art_kind'] ?? '' ); /* «بقلم المشرف» uses this page too (archive-tawhed_msh.php) */ ?>
<div class="wrap">
  <div class="crumbs"><a href="<?php echo esc_url( tawhed_url( 'home' ) ); ?>">الرئيسية</a><i class="ti ti-chevron-left"></i><a href="<?php echo esc_url( tawhed_url( 'library' ) ); ?>">المكتبة</a><i class="ti ti-chevron-left"></i><span class="cur" id="crumb">المقالات</span></div>
  <div class="lhead">
    <div><h1 id="h1"><?php echo esc_html( $tawhed_msh ? tawhed_msh_label() : 'المقالات' ); ?></h1><p id="count"></p></div>
  </div>
  <div id="people"></div>
  <div class="filters-row"><label class="lsearch"><i class="ti ti-search"></i><input id="q" placeholder="<?php echo esc_attr( $tawhed_msh ? 'ابحث في ' . tawhed_msh_label() : 'ابحث في المقالات' ); ?>"></label><div id="fWho"></div><div id="fCat"></div><div id="fSort"></div></div>
  <div id="fHead"></div>
  <div class="alist" id="list"></div>
  <button class="amore" id="more" hidden>عرض المزيد</button>
</div>
<?php
add_action(
	'wp_footer',
	function () {
		?>
<script data-tp>(() => {

// Arabic number agreement: 1 and 2 have their own forms, 3–10 take the plural, 11+ the singular.
const arCount = (n, [one, two, few, many]) => n === 1 ? one : n === 2 ? two : (n % 100 >= 3 && n % 100 <= 10) ? n + ' ' + few : n + ' ' + many;
const fmtDate = d => { if (!d || !/^\d{4}-/.test(d)) return d || ''; const [y, m, day] = d.split('-').map(Number); return day + '/\u200F' + m + '/\u200F' + y; };
const esc = s => String(s || '').replace(/[&<>"]/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]));
const norm = s => (s || '').replace(/[ً-ْٰـ]/g, '').replace(/[أإآ]/g, 'ا').replace(/ى/g, 'ي').replace(/ة/g, 'ه');
// Articles of the site, newest first: { p, title, excerpt, who, page, date, cats }.
const NSEC = <?php echo 'msh' === ( $GLOBALS['tawhed_art_kind'] ?? '' ) ? "'msh'" : "'article'"; ?>; // «جديد»: this list's section
const ARTICLES = ((window.TawhedSiteData && window.TawhedSiteData[<?php echo 'msh' === ( $GLOBALS['tawhed_art_kind'] ?? '' ) ? "'MSH'" : "'ARTICLES'"; ?>]) || []).slice().sort((a, b) => (b.date || '').localeCompare(a.date || ''));
const LBL = NSEC === 'msh' ? (window.TAWHED_MSH || 'بقلم المشرف') : 'المقالات';
const S = TawhedSheikhs, $ = id => document.getElementById(id);
const PER = 15;
let cat = window.TAWHED_CAT || 'all', q = '', shown = PER, sort = 'new';
const F = TawhedFilters, head = F.head($('fHead'), { all: NSEC === 'msh' ? LBL : 'أحدث المقالات' });
F.sort($('fSort'), v => { sort = v; shown = PER; render(); }, { views: NSEC });

// Searchable dropdowns as in every section: categories and writers (with photos); only what has articles is listed.
let who = 'all';
const cats = [...new Set(ARTICLES.flatMap(a => a.cats || []))];
const whos = [...new Set(ARTICLES.map(a => a.who).filter(Boolean))];
const fCa = cats.length ? TawhedCombo.create($('fCat'), { label: 'التصنيف', placeholder: 'ابحث عن تصنيف', value: cat, onChange: v => { cat = v; shown = PER; render(); },
  items: [{ value: 'all', label: 'كل المقالات', icon: 'ti-list', count: ARTICLES.length }, ...cats.map(c => ({ value: c, label: c, count: ARTICLES.filter(a => (a.cats || []).includes(c)).length }))] }) : null;
if (!fCa) $('fCat').remove();
const fWh = whos.length ? TawhedCombo.create($('fWho'), { label: 'الكاتب', placeholder: 'ابحث عن كاتب', onChange: v => { who = v; PR.set(v); shown = PER; render(); },
  items: [{ value: 'all', label: 'كل الكتّاب', icon: 'ti-users', count: ARTICLES.length }, ...whos.map(w => ({ value: w, sheikh: w, count: ARTICLES.filter(a => a.who === w).length }))] }) : null;
if (!fWh) $('fWho').remove();
// The writers in a row of cards; a card filters like the dropdown.
const PR = TawhedPeople.mount($('people'), { people: whos.map(w => ({ name: w, count: ARTICLES.filter(a => a.who === w).length })),
  forms: ['مقال واحد', 'مقالان', 'مقالات', 'مقالًا'], total: ARTICLES.length, all: 'كل الكتّاب', value: who, onPick: v => { who = v; fWh && fWh.set(v); shown = PER; render(); } });
$('q').addEventListener('input', e => { q = norm(e.target.value.trim()); shown = PER; render(); });
$('more').addEventListener('click', () => { shown += PER; render(); });
function clearAll() { q = ''; $('q').value = ''; cat = 'all'; fCa && fCa.set('all'); who = 'all'; fWh && fWh.set('all'); PR.set('all'); shown = PER; render(); }

function render() {
  const list = F.order(ARTICLES.filter(a => (cat === 'all' || (a.cats || []).includes(cat)) && (who === 'all' || a.who === who) && (!q || norm(a.title + ' ' + (a.excerpt || '') + ' ' + (a.who ? S.display(a.who) : '')).includes(q))), sort);
  const n = arCount(list.length, ['مقال واحد', 'مقالان', 'مقالات', 'مقالًا']), qs = $('q').value.trim();
  $('count').textContent = n;
  head.show({ parts: [who !== 'all' ? 'مقالات ' + S.display(who) : '', cat !== 'all' ? cat : '', qs ? 'بحث «' + qs + '»' : ''], count: n }, clearAll);
  if ($('crumb')) $('crumb').textContent = cat === 'all' ? LBL : cat;
  $('list').innerHTML = list.length ? list.slice(0, shown).map(a => `<a class="arow" href="${a.page}">
    <h2>${esc(a.title)}${TawhedNew.badge(a, NSEC)}</h2>
    <div class="top">${(a.cats || [])[0] ? `<span class="acat">${esc(a.cats[0]).replace(/&amp;amp;/g, '&amp;')}</span>` : ''}<span><i class="ti ti-calendar"></i> ${fmtDate(a.date)}</span>${TawhedVw(a)}</div>
    ${a.excerpt ? `<p class="ex">${esc(a.excerpt)}</p>` : ''}
    <div class="bot${a.who && !window.TAWHED_ONE ? '' : ' solo'}">${a.who && !window.TAWHED_ONE ? `<div class="by"><span class="av" data-sheikh="${esc(a.who)}"></span><span><small>بقلم </small>${S.displayHTML(a.who)}</span></div>` : ''}<span class="go">اقرأ المقال <i class="ti ti-chevron-left"></i></span></div>
  </a>`).join('') : `<div class="aempty">${ARTICLES.length ? 'لا توجد مقالات بهذا الاختيار' : 'لا توجد مقالات بعد'}</div>`;
  $('more').hidden = list.length <= shown;
  S.hydrate($('list'));
}
render();


// Drag-to-scroll for the menu and chip rows, no scrollbar.
function dragScroll(n) { let d = false, mv = false, sx = 0, sl = 0;
  n.addEventListener('pointerdown', e => { if (e.pointerType !== 'mouse' || e.button) return; d = true; mv = false; sx = e.clientX; sl = n.scrollLeft; n.classList.add('drag'); });
  addEventListener('pointermove', e => { if (!d) return; const dx = e.clientX - sx; if (Math.abs(dx) > 4) mv = true; n.scrollLeft = sl - dx; });
  addEventListener('pointerup', () => { d = false; n.classList.remove('drag'); }); addEventListener('pointercancel', () => { d = false; n.classList.remove('drag'); });
  n.addEventListener('click', e => { if (mv) { e.preventDefault(); e.stopPropagation(); } }, true);
}
// The menu is in the header, which stays from page to page: bound once per visit (assets/site/nav.js).
(window.TawhedNav ? TawhedNav.once : (k, f) => f())('nav-drag', () => document.querySelectorAll('#nav').forEach(dragScroll));

})();</script>
		<?php
	},
	99 // after the shared scripts (wp_print_footer_scripts runs at 20)
);
get_footer();
