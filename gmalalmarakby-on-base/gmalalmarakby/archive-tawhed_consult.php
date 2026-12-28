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

.cons{display:grid;grid-template-columns:minmax(0,1fr) 290px;gap:20px;align-items:start}
.cons.no-ask{grid-template-columns:minmax(0,1fr)}
@media(max-width:920px){.cons{grid-template-columns:minmax(0,1fr)}}
.cons aside{position:sticky;top:14px;display:grid;gap:14px}
@media(max-width:920px){.cons aside{position:static;order:-1}} /* on a phone it is above the list: the only way to it there */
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
</style>
<div class="wrap">
  <div class="crumbs"><a href="<?php echo esc_url( tawhed_url( 'home' ) ); ?>">الرئيسية</a><i class="ti ti-chevron-left"></i><span class="cur" id="crumb">استشارات</span></div>
  <div class="lhead">
    <div><h1 id="h1">استشارات</h1><p id="count"></p></div>
  </div>
  <div id="people"></div>
  <div class="filters-row"><label class="lsearch"><i class="ti ti-search"></i><input id="q" placeholder="ابحث في الاستشارات"></label><div id="fWho"></div><div id="fCat"></div><div id="fSort"></div></div>
  <div id="fHead"></div>
  <?php $tawhed_ask = tawhed_ask_href(); // '' = no button («التواصل والاستشارات») ?>
  <div class="cons<?php echo $tawhed_ask ? '' : ' no-ask'; ?>">
    <div><div id="list"></div><button type="button" id="more" hidden></button></div>
    <?php if ( $tawhed_ask ) : ?>
    <aside>
      <div class="ask"><h3>لديك سؤال؟</h3><p>أرسل استشارتك، ويجيب عنها الشيخ.</p><a href="<?php echo '#ask' === $tawhed_ask ? '#ask' : esc_url( $tawhed_ask ); ?>"<?php echo '#ask' === $tawhed_ask ? ' data-ask' : ''; ?>><i class="ti ti-send"></i>أرسل استشارتك</a></div>
    </aside>
    <?php endif; ?>
  </div>
</div>
<?php
add_action(
	'wp_footer',
	function () {
		?>
<script data-tp>(() => {

// Arabic number agreement: 1 and 2 have their own forms, 3–10 take the plural, 11+ the singular.
const arCount = (n, [one, two, few, many]) => n === 1 ? one : n === 2 ? two : (n % 100 >= 3 && n % 100 <= 10) ? n + ' ' + few : n + ' ' + many;

// Real consultations from the site (titles, questions, categories, dates and answering sheikh as on altawhed.net).
const MUHAMMAD = 'الشيخ الدكتور محمد عبد العزيز', SABRI = 'الشيخ الدكتور صبري عبد المجيد', SHAWADFI = 'الشيخ صفوت الشوادفي';
const QA = window.TawhedSiteData.QA;
const CATS = window.TawhedSiteData.CATS;
const MONTHS = ['يناير','فبراير','مارس','أبريل','مايو','يونيو','يوليو','أغسطس','سبتمبر','أكتوبر','نوفمبر','ديسمبر'];
const fmtDate = d => { const [y, m, day] = d.split('-').map(Number); return day + '/\u200F' + m + '/\u200F' + y; };
const S = TawhedSheikhs, $ = id => document.getElementById(id);
const norm = s => (s || '').replace(/[\u064B-\u0652\u0670\u0640]/g, '').replace(/[أإآ]/g, 'ا').replace(/ى/g, 'ي').replace(/ة/g, 'ه').toLowerCase(); // «الايمان» finds «الإيمان»
let cat = window.TAWHED_CAT || 'all', who = 'all', q = '', sort = 'new';
const F = TawhedFilters, head = F.head($('fHead'), { all: 'أحدث الاستشارات' }), pg = F.pager($('more'), (window.TAWHED_NUM || {}).page_consult || 20);
F.sort($('fSort'), v => { sort = v; pg.reset(); render(); }, { views: 'consult' });
$('more').addEventListener('click', () => { pg.more(); render(); });
const saved = () => JSON.parse(localStorage.getItem('tawhed-saved') || '[]');
// Text as text: entities read once, then escaped (no «&amp;» shown, no markup let through).
const dec = s => { const t = document.createElement('textarea'); t.innerHTML = String(s == null ? '' : s); return t.value; };
const ex = s => dec(s).replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));

// Searchable dropdowns: categories (with counts; empty ones dimmed) and answering sheikhs (with photos).
const fCat = TawhedCombo.create($('fCat'), { label: 'التصنيف', placeholder: 'ابحث عن تصنيف', value: cat, onChange: v => { cat = v; pg.reset(); render(); },
  items: [{ value: 'all', label: 'كل الاستشارات', icon: 'ti-list', count: QA.length },
    ...CATS.map(c => ({ value: c, label: c, count: QA.filter(x => x.cat === c).length })).filter(x => x.count)] });
const whos = [...new Set(QA.map(x => x.who))];
const fWh = TawhedCombo.create($('fWho'), { label: 'المجيب', placeholder: 'ابحث عن شيخ', onChange: v => { who = v; PR.set(v); pg.reset(); render(); },
  items: [{ value: 'all', label: 'كل المشايخ', icon: 'ti-users', count: QA.length },
    ...whos.map(w => ({ value: w, sheikh: w, count: QA.filter(x => x.who === w).length }))] });
document.addEventListener('click', e => {
  const c = e.target.closest('.qcard [data-c]');
  if (c) { cat = c.dataset.c; fCat.set(cat); pg.reset(); render(); scrollTo({ top: 0, behavior: 'smooth' }); }
  const sv = e.target.closest('[data-save]');
  if (sv) { const s = saved(), i = s.indexOf(sv.dataset.save); i < 0 ? s.push(sv.dataset.save) : s.splice(i, 1); localStorage.setItem('tawhed-saved', JSON.stringify(s)); sv.classList.toggle('on', i < 0); }
});
$('q').addEventListener('input', e => { q = e.target.value.trim(); pg.reset(); render(); });
function clearAll() { q = ''; $('q').value = ''; cat = 'all'; fCat.set('all'); who = 'all'; fWh.set('all'); PR.set('all'); pg.reset(); render(); }
// The answering sheikhs in a row of cards; a card filters like the dropdown.
const PR = TawhedPeople.mount($('people'), { people: whos.map(w => ({ name: w, count: QA.filter(x => x.who === w).length })),
  forms: ['استشارة واحدة', 'استشارتان', 'استشارات', 'استشارة'], total: QA.length, all: 'كل المشايخ', value: who, onPick: v => { who = v; fWh.set(v); pg.reset(); render(); } });

function render() {
  const list = QA.filter(x => (cat === 'all' || x.cat === cat) && (who === 'all' || x.who === who) && (!q || norm(x.t).includes(norm(q)) || norm(x.q).includes(norm(q))))
    .sort((a, b) => sort === 'az' ? 0 : sort === 'old' ? a.date.localeCompare(b.date) : b.date.localeCompare(a.date));
  if (sort === 'az' || sort === 'views') list.splice(0, list.length, ...F.order(list, sort, x => x.t));
  $('h1').textContent = cat === 'all' ? 'استشارات' : 'استشارات ' + cat;
  $('crumb').textContent = cat === 'all' ? 'استشارات' : cat;
  const n = arCount(list.length, ['استشارة واحدة', 'استشارتان', 'استشارات', 'استشارة']);
  $('count').textContent = n;
  head.show({ parts: [who !== 'all' ? 'استشارات ' + S.display(who) : '', cat !== 'all' ? cat : '', q ? 'بحث «' + q + '»' : ''], count: n }, clearAll);
  const sv = saved();
  $('list').innerHTML = list.length ? pg.take(list).map(x => `
    <article class="qcard">
      <h2><a href="${ex(x.page || 'consultation.html')}">${ex(x.t)}</a>${TawhedNew.badge(x, 'qa')}</h2>
      ${x.q ? `<p class="ex">${ex(x.q)}</p>` : ''}
      <div class="meta">
        ${x.cat ? `<button class="cat" data-c="${ex(x.cat)}">${ex(x.cat)}</button>` : ''}
        ${x.rec ? `<span class="rec"><i class="ti ${x.rec === 'video' ? 'ti-video' : 'ti-headphones'}"></i>${x.rec === 'video' ? 'مرئية' : 'صوتية'}</span>` : ''}
        ${window.TAWHED_ONE || !x.who ? '' : `<span class="who"><span class="mini" data-sheikh="${String(x.who ?? '').replace(/&/g, '&amp;').replace(/"/g, '&quot;')}"></span><span>${S.displayHTML(x.who)}</span></span>`}
        <span><i class="ti ti-calendar" style="vertical-align:-2px"></i> ${fmtDate(x.date)}</span>
        ${TawhedVw(x)}
        <span class="acts">
          <button class="${sv.includes(x.p) ? 'on' : ''}" data-save="${x.p}" aria-label="حفظ في المفضلة"><i class="ti ti-bookmark"></i></button>
          <button data-share data-share-title="${ex(x.t)}" data-share-url="${new URL(x.page || 'consultation.html', location.href).href}" aria-label="مشاركة"><i class="ti ti-share"></i></button>
        </span>
      </div>
    </article>`).join('') : (pg.take([]), '<div class="empty">لا توجد استشارات بهذا الاختيار</div>');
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

})();</script>
		<?php
	},
	99 // after the shared scripts (wp_print_footer_scripts runs at 20)
);
get_footer();
