<?php
/* Ported from the approved prototype page library.html by port.js. Edit the prototype and re-run the port, or edit here and keep both in step. */
defined( 'ABSPATH' ) || exit;
get_header();
?>
<style>
/* المكتبة: the hub of its sections (الكتب، المقالات، والمجلة في موقع التوحيد): a card for each, then the newest items of each. */
.lhead{display:flex;align-items:flex-end;justify-content:space-between;gap:12px;flex-wrap:wrap;margin-bottom:14px}
.lhead h1{margin:0;font-size:26px}
.lhead p{margin:2px 0 0;font-size:13px;color:var(--ink-2)}
.lcards{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:14px;margin-bottom:6px}
.lcard{display:flex;align-items:center;gap:14px;padding:16px 18px;border-radius:16px;background:#fff;border:.5px solid var(--line);color:var(--ink);transition:border-color .15s,transform .15s}
.lcard:hover{border-color:var(--gold);transform:translateY(-2px)}
.lcard .ic{width:50px;height:50px;flex:none;border-radius:14px;background:var(--c);display:flex;align-items:center;justify-content:center;font-size:25px;color:var(--gold-t, #E9D9A6)}
.lcard .tx{display:flex;flex-direction:column;gap:2px;min-width:0}
.lcard b{font-size:18px;color:var(--ink)}
.lcard small{color:var(--ink-2);font-size:13px}
.lcard .go{margin-inline-start:auto;width:32px;height:32px;flex:none;border-radius:50%;border:.5px solid var(--line);display:flex;align-items:center;justify-content:center;color:var(--gold);font-size:17px}
.lcard:hover .go{background:var(--gold);border-color:var(--gold);color:#fff}
.lsec{margin-top:8px}
.lsec .sec-h{display:flex;align-items:center;gap:8px;margin:22px 0 12px;font-size:18px;color:var(--burgundy)}
.lsec .sec-h i{color:var(--gold);font-size:20px}
.lsec .sec-h a{margin-inline-start:auto;font-size:13px;color:var(--green);font-weight:600}
.lrow{display:grid;grid-template-columns:repeat(6,minmax(0,1fr));gap:14px}
.lbook{display:flex;flex-direction:column;gap:6px;min-width:0}
.lbook .cv{aspect-ratio:3/4;border-radius:10px;background:center/cover no-repeat var(--sand);display:flex;flex-direction:column;align-items:center;justify-content:center;text-align:center;padding:10px;color:var(--gold-t, #E9D9A6);font-family:Amiri,serif;font-size:15px;line-height:1.6;border:.5px solid var(--line)}
.lbook .cv.gen{background:radial-gradient(circle at 50% 50%,transparent 0 46%,rgba(var(--gold-rgb, 201,162,74),.10) 47% 49%,transparent 50%) 0 0/36px 36px,linear-gradient(160deg,var(--c,var(--burgundy, #7A1F1F)) 0%,var(--deep-2, #2A0A0A) 100%)}
.lbook .cv.gen .orn{color:var(--gold);font-size:11px;letter-spacing:4px;margin-bottom:6px}
.lbook h3{font-size:13px;line-height:1.6;margin:0;color:var(--ink)}
.lbook:hover h3{color:var(--burgundy)}
.lbook small{font-size:12px;color:var(--ink-2)}
.larts{background:#fff;border:.5px solid var(--line);border-radius:16px;overflow:hidden}
.lart{display:block;padding:14px 18px;border-top:.5px solid var(--line)}
.lart:first-child{border-top:0}
.lart:hover{background:var(--cream-l, #FBF8F1)}
.lart h3{font-size:16px;line-height:1.6;margin:0 0 4px;color:var(--ink)}
.lart:hover h3{color:var(--burgundy)}
.lart .ex{margin:0 0 6px;color:var(--ink-2);font-family:Amiri,serif;font-size:16px;line-height:1.8;display:-webkit-box;-webkit-line-clamp:1;-webkit-box-orient:vertical;overflow:hidden}
.lart .by{display:flex;align-items:center;gap:6px;font-size:12px;color:var(--ink-2);flex-wrap:nowrap}
.lart .by .mini{width:22px;height:22px;border-radius:50%;background:var(--burgundy, #7A1F1F);color:var(--gold-t, #E9D9A6);font-size:9px;display:flex;align-items:center;justify-content:center;flex:none}
.lempty{text-align:center;color:var(--ink-2);padding:40px 10px}
@media(max-width:1000px){.lrow{grid-template-columns:repeat(4,minmax(0,1fr))}}
@media(max-width:760px){.lcards{grid-template-columns:1fr;gap:10px}.lcard{padding:12px 14px}.lcard .ic{width:42px;height:42px;font-size:21px}
  .lrow{grid-template-columns:none;grid-auto-flow:column;grid-auto-columns:38%;overflow-x:auto;scrollbar-width:none;padding-bottom:4px}.lrow::-webkit-scrollbar{display:none}}
</style>
<div class="wrap">
  <div class="crumbs"><a href="<?php echo esc_url( tawhed_url( 'home' ) ); ?>">الرئيسية</a><i class="ti ti-chevron-left"></i><span class="cur">المكتبة</span></div>
  <div class="lhead"><div><h1>المكتبة</h1><p id="count"></p></div></div>
  <div class="lcards" id="cards"></div>
  <section class="lsec" id="sBooks"><h2 class="sec-h"><i class="ti ti-books"></i>جديد الكتب<a href="<?php echo esc_url( tawhed_url( 'books' ) ); ?>">كل الكتب <i class="ti ti-chevron-left"></i></a></h2><div class="lrow" id="books"></div></section>
  <section class="lsec" id="sArts"><h2 class="sec-h"><i class="ti ti-article"></i>جديد المقالات<a href="<?php echo esc_url( tawhed_url( 'articles' ) ); ?>">كل المقالات <i class="ti ti-chevron-left"></i></a></h2><div class="larts" id="arts"></div></section>
<?php if ( ! tawhed_one() ) : ?>
  <section class="lsec" id="sMag"><h2 class="sec-h"><i class="ti ti-news"></i>جديد مجلة التوحيد<a href="<?php echo esc_url( tawhed_url( 'magazine' ) ); ?>">كل الأعداد <i class="ti ti-chevron-left"></i></a></h2><div class="lrow" id="mag"></div></section>
<?php endif; ?>
</div>
<?php
add_action(
	'wp_footer',
	function () {
		?>
<script data-tp>(() => {

const arCount = (n, [one, two, few, many]) => n === 1 ? one : n === 2 ? two : (n % 100 >= 3 && n % 100 <= 10) ? n + ' ' + few : n + ' ' + many;
const fmtDate = d => { if (!d || !/^\d{4}-/.test(d)) return d || ''; const [y, m, day] = d.split('-').map(Number); return day + '/\u200F' + m + '/\u200F' + y; };
const esc = s => String(s || '').replace(/[&<>"]/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]));
const T = window.TawhedSiteData || {}, U = window.TAWHED_URLS || {}, S = TawhedSheikhs, $ = id => document.getElementById(id);
const COLORS = ['var(--burgundy, #7A1F1F)', 'var(--green, #1F6B45)', 'var(--p-burgundy-d, #5A2020)', 'var(--gold-d, #6B4E16)', 'var(--deep, #3B0F0F)', 'var(--green-d, #174F34)'];
const BOOKS = (T.BOOKS || []).slice().sort((a, b) => (b.date || '').localeCompare(a.date || ''));
const ARTS = (T.ARTICLES || []).slice().sort((a, b) => (b.date || '').localeCompare(a.date || ''));
const MAG = (T.MAGAZINE || []).slice(); // already newest first (by Hijri year and month)

// The sections of the library, always all of them (one still empty says so).
const SECS = [
  { k: 'books', label: 'الكتب', ic: 'ti-books', c: 'var(--burgundy, #7A1F1F)', n: BOOKS.length, url: U.books || 'books.html', forms: ['كتاب واحد', 'كتابان', 'كتب', 'كتابًا'], none: 'لا كتب بعد', box: 'sBooks' },
  { k: 'articles', label: 'المقالات', ic: 'ti-article', c: 'var(--green, #1F6B45)', n: ARTS.length, url: U.articles || 'articles.html', forms: ['مقال واحد', 'مقالان', 'مقالات', 'مقالًا'], none: 'لا مقالات بعد', box: 'sArts' },
  ...(window.TAWHED_ONE ? [] : [{ k: 'magazine', label: 'مجلة التوحيد', ic: 'ti-news', c: '#6B4E16', n: MAG.length, url: U.magazine || 'magazine.html', forms: ['عدد واحد', 'عددان', 'أعداد', 'عددًا'], none: 'لا أعداد بعد', box: 'sMag' }]),
];
$('count').textContent = SECS.filter(s => s.n).map(s => arCount(s.n, s.forms)).join(' · ');
$('cards').innerHTML = SECS.map(s => `<a class="lcard" href="${s.url}" style="--c:${s.c}"><span class="ic"><i class="ti ${s.ic}"></i></span><span class="tx"><b>${s.label}</b><small>${s.n ? arCount(s.n, s.forms) : s.none}</small></span><span class="go"><i class="ti ti-chevron-left"></i></span></a>`).join('');
SECS.forEach(s => { $(s.box).querySelector('.sec-h a').href = s.url; if (!s.n) $(s.box).querySelector('.lrow,.larts').outerHTML = `<div class="lempty">${s.none}</div>`; });

const cover = (b, k, sub) => `<a class="lbook" href="${b.page}">
  <span class="cv${b.img ? '' : ' gen'}" style="${b.img ? `background-image:url('${b.img}')` : `--c:${COLORS[k % COLORS.length]}`}">${b.img ? '' : `<span class="orn">✦ ✦ ✦</span>${esc(b.title.replace(/^كتاب\s+/, ''))}`}</span>
  <h3>${esc(b.title)}</h3>${sub ? `<small>${sub}</small>` : ''}</a>`;
if ($('books')) $('books').innerHTML = BOOKS.slice(0, 6).map((b, k) => cover(b, k, b.author && !window.TAWHED_ONE ? S.display(b.author) : '')).join('');
if ($('mag')) $('mag').innerHTML = MAG.slice(0, 6).map((m, k) => cover(m, k + 2, '')).join('');
if ($('arts')) $('arts').innerHTML = ARTS.slice(0, 5).map(a => `<a class="lart" href="${a.page}">
  <h3>${esc(a.title)}</h3>${a.excerpt ? `<p class="ex">${esc(a.excerpt)}</p>` : ''}
  <span class="by">${a.who && !window.TAWHED_ONE ? `<span class="mini" data-sheikh="${esc(a.who)}"></span><span>بقلم ${S.displayHTML(a.who)}</span><span>·</span>` : ''}<span>${fmtDate(a.date)}</span>${TawhedVw(a)}</span></a>`).join('');
S.hydrate(document);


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
