<?php
defined( 'ABSPATH' ) || exit;
get_header();
?>
<style>
/* One article: a reading page. A narrow column centred on the page; the text large, with generous line height. */
.art-progress{position:fixed;top:0;inset-inline:0;height:3px;z-index:60;pointer-events:none}
.art-progress span{display:block;height:100%;width:0;background:var(--gold);transition:width .1s linear}
.art-main{padding:22px 26px}
.art-side{position:sticky;top:14px}
.art-side .sugg{margin-top:0}
.art-head{padding-bottom:16px;border-bottom:.5px solid var(--line);margin-bottom:22px}
.art-cat{display:inline-block;background:var(--burgundy);color:#fff;font-size:calc(12px*var(--fz,1));font-weight:700;padding:3px 12px;border-radius:999px}
.art-cat:hover{background:var(--green)}
.art-head h1{font-size:calc(28px*var(--fz,1));line-height:1.55;margin:10px 0 8px;color:var(--ink)}
.art-lede{font-family:Amiri,serif;font-size:calc(19px*var(--fz,1));line-height:1.9;color:var(--ink-2);margin:0 0 12px}
.art-by{display:flex;align-items:center;justify-content:space-between;gap:10px 22px;flex-wrap:wrap;margin-top:6px}
.art-who{display:flex;align-items:center;gap:10px;color:var(--ink);text-align:start}
.art-who .av{width:46px;height:46px;border-radius:50%;background:var(--burgundy, #7A1F1F);color:var(--gold-t, #E9D9A6);display:flex;align-items:center;justify-content:center;font-size:calc(14px*var(--fz,1));flex:none;border:2px solid #fff;box-shadow:0 0 0 1.5px var(--gold);overflow:hidden}
.art-who small{display:block;font-size:calc(11px*var(--fz,1));color:var(--ink-2)}
.art-who>span:last-child{font-size:calc(15px*var(--fz,1));font-weight:700}
.art-meta{display:flex;gap:14px;font-size:calc(13px*var(--fz,1));color:var(--ink-2)}
.art-meta i{color:var(--gold);margin-inline-end:4px}
/* The date on the author's line, after the name (under it when the line is too narrow). */
.art-line{display:flex;align-items:center;flex-wrap:wrap;gap:2px 14px}
.art-line>a{color:inherit}
.art-date{display:inline-flex;align-items:center;gap:5px;font-size:calc(13px*var(--fz,1));font-weight:400;color:var(--ink-2)}
.art-date i{color:var(--gold);font-size:calc(15px*var(--fz,1))}
.art-tools{display:flex;gap:6px;margin-top:14px;flex-wrap:wrap}
.art-tools button{all:unset;cursor:pointer;display:flex;align-items:center;gap:6px;height:34px;min-width:34px;justify-content:center;padding:0 10px;border-radius:999px;border:.5px solid var(--line);background:var(--surface,#fff);color:var(--ink-2);font-size:calc(13px*var(--fz,1));font-weight:600;box-sizing:border-box}
.art-tools button i{font-size:calc(17px*var(--fz,1))}
.art-tools button:hover{background:var(--burgundy);border-color:var(--burgundy);color:#fff}
.art-pic{margin:0 0 22px}
.art-pic img{display:block;width:100%;height:auto;border-radius:14px}
/* With a picture (option د, the owner's choice): it is the darkened background of the head (category, title, writer,
   date), as the slider and the listening head do; the text over it is light and in the vertical middle (owner's
   request), on an even shade. The tools stay under it. */
.art-head.has-pic .art-hi{position:relative;border-radius:16px;overflow:hidden;min-height:250px;display:flex;flex-direction:column;justify-content:center;align-items:flex-start;padding:26px 28px;color:#fff;background:linear-gradient(rgba(var(--night-rgb, 20,6,6),.18),rgba(var(--night-rgb, 20,6,6),.18)),var(--img) center/cover no-repeat,var(--deep, #3B0F0F)}
/* Each text on the picture in its own see-through box, square-cornered and as long as the text (owner's request):
   a title of two lines gets a box per line (box-decoration-break). The picture shows everywhere else. */
.art-head.has-pic .art-hbox{display:flex;flex-direction:column;align-items:flex-start;gap:8px;max-width:100%}
.art-head.has-pic h1,.art-head.has-pic .art-lede{margin:0;line-height:1.9}
.art-head.has-pic h1>span,.art-head.has-pic .art-lede>span{background:rgba(var(--night-rgb, 20,6,6),.88);padding:2px 12px;-webkit-box-decoration-break:clone;box-decoration-break:clone;text-shadow:none}
.art-head.has-pic .art-by{margin:0}
/* The writer's box holds his picture with his name and the date (owner's request). */
.art-head.has-pic .art-who{background:rgba(var(--night-rgb, 20,6,6),.88);padding:8px 12px 8px 14px}
.art-head.has-pic .art-who .av{box-shadow:0 0 0 1.5px var(--gold-l, #E9C96A)}
/* The category capsule in green (gold under the pointer), apart from the title's dark box (owner, 13 Dec 2026: the pale one vanished on a light picture). */
.art-head.has-pic .art-cat{align-self:flex-start;background:var(--green);border:0;color:#fff;box-shadow:0 2px 8px rgba(0,0,0,.25);transition:background .15s,color .15s}
.art-head.has-pic .art-cat:hover,.art-head.has-pic .art-cat:focus-visible{background:var(--gold-l, #E9C96A);color:rgb(var(--night-rgb, 20,6,6))}
.art-head.has-pic h1{color:#fff;text-shadow:0 2px 14px rgba(0,0,0,.35)}
.art-head.has-pic .art-lede{color:var(--sand, #F1E9D2)}
.art-head.has-pic .art-who{color:#fff}
.art-head.has-pic .art-who small,.art-head.has-pic .art-date{color:rgba(255,255,255,.82)}
.art-head.has-pic .art-date i{color:var(--gold-l, #E9C96A)}
.art-head.has-pic .art-line>a,.art-head.has-pic .art-line .sk-n{color:var(--gold-l, #E9C96A)}
.art-head.has-pic .art-line .sk-t,.art-head.has-pic .art-line .sk-r{color:rgba(255,255,255,.8)}
@media(max-width:620px){.art-head.has-pic .art-hi{min-height:220px;padding:16px 14px;border-radius:14px}}
@media print{.art-head.has-pic .art-hi,.art-head.has-pic .art-hbox,.art-head.has-pic h1>span,.art-head.has-pic .art-who>span,.art-head.has-pic .art-cat{background:none;border:0;color:#000;padding:0;min-height:0}.art-head.has-pic .art-hi *{color:#000 !important;text-shadow:none}}
/* The text in a classic Arabic face. */
.art-body{--fs:22px;font-family:Amiri,serif;font-size:calc(var(--fs)*var(--fz,1));line-height:2;color:var(--ink)}
.art-body p{margin:0 0 1.1em}
.art-body h2,.art-body h3,.art-body h4{font-family:var(--font-body);color:var(--burgundy);line-height:1.6;margin:1.4em 0 .5em}
/* Headings inside the article stay well below its title (owner's request): about 23px against the title's 28. */
.art-body h2{font-size:1.05em}.art-body h3{font-size:.98em}.art-body h4{font-size:.92em}
.art-body a{color:var(--green);text-decoration:underline;text-underline-offset:3px}
.art-body blockquote{margin:1.2em 0;padding:12px 18px;border-inline-start:4px solid var(--gold);background:var(--cream-l, #FBF6EA);border-radius:8px;font-size:1.04em}
.art-body ul,.art-body ol{padding-inline-start:1.4em;margin:0 0 1.1em}
.art-body img{max-width:100%;height:auto;border-radius:10px}
/* Arabic has no italics: a browser slants the letters and they look broken. Emphasis stays upright, in colour. */
.art-body em,.art-body i{font-style:normal;color:var(--burgundy)}
.art-body strong,.art-body b{font-weight:700}
/* Tables (articles brought from Word have them): framed cells, the first row as the head, wide ones scroll. */
.art-body table{border-collapse:collapse;width:100%;margin:0 0 1.1em;font-size:.88em;display:block;overflow-x:auto}
.art-body td,.art-body th{border:1px solid var(--line);padding:8px 14px;vertical-align:top}
.art-body tr:first-child td,.art-body th{background:var(--sand);font-weight:700}
.art-att{margin:26px 0 0;background:var(--surface,#fff);border:.5px solid var(--line);border-radius:14px;padding:14px 16px}
.art-att h2{font-size:calc(15px*var(--fz,1));margin:0 0 8px;display:flex;align-items:center;gap:6px;color:var(--burgundy)}
.art-att a{display:flex;align-items:center;gap:8px;padding:8px 0;border-top:.5px solid var(--line);color:var(--ink);font-size:calc(14px*var(--fz,1))}
.art-att a:first-of-type{border-top:0}
.art-att a i{color:var(--green);font-size:calc(18px*var(--fz,1))}
.art-att a:hover{color:var(--burgundy)}
.art-author{display:flex;align-items:center;gap:14px;margin:28px 0 0;padding:16px 18px;border-radius:16px;background:var(--surface,#fff);border:.5px solid var(--line)}
.art-author .av{width:64px;height:64px;border-radius:50%;background:var(--burgundy, #7A1F1F);color:var(--gold-t, #E9D9A6);display:flex;align-items:center;justify-content:center;font-size:calc(18px*var(--fz,1));flex:none;border:3px solid #fff;box-shadow:0 0 0 2px var(--gold);overflow:hidden}
.art-author>div{min-width:0;flex:1}
.art-author small{display:block;font-size:calc(12px*var(--fz,1));color:var(--ink-2)}
.art-author b{display:block;font-size:calc(17px*var(--fz,1));white-space:nowrap}
.art-author .n{font-size:calc(12px*var(--fz,1));color:var(--ink-2)}
.art-author .go{flex:none;font-size:calc(13px*var(--fz,1));font-weight:700;color:var(--green);display:flex;align-items:center;gap:2px}
/* (related articles are now the suggestions box beside the article) */
.art-rel .sec-h{display:flex;align-items:center;gap:8px;margin:30px 0 12px;font-size:calc(18px*var(--fz,1));color:var(--burgundy)}
.art-rel .sec-h i{color:var(--gold)}
.art-list{background:var(--surface,#fff);border:.5px solid var(--line);border-radius:14px;overflow:hidden}
.art-list a{display:block;padding:12px 16px;border-top:.5px solid var(--line)}
.art-list a:first-child{border-top:0}
.art-list a:hover{background:var(--cream-l, #FBF8F1)}
.art-list b{display:block;font-size:calc(15px*var(--fz,1));line-height:1.6;color:var(--ink)}
.art-list a:hover b{color:var(--burgundy)}
.art-list a>span{display:flex;align-items:center;gap:6px;margin-top:4px;font-size:calc(12px*var(--fz,1));color:var(--ink-2);flex-wrap:nowrap}
.art-list .mini{width:22px;height:22px;border-radius:50%;background:var(--burgundy, #7A1F1F);color:var(--gold-t, #E9D9A6);font-size:calc(9px*var(--fz,1));display:flex;align-items:center;justify-content:center;flex:none;overflow:hidden}
.art-nav{display:grid;grid-template-columns:1fr 1fr;gap:12px;margin:22px 0 10px}
.art-nav a{display:block;padding:12px 16px;border-radius:14px;background:var(--surface,#fff);border:.5px solid var(--line)}
.art-nav a.nx{text-align:end}
.art-nav a:hover{border-color:var(--gold)}
.art-nav small{display:flex;align-items:center;gap:4px;font-size:calc(12px*var(--fz,1));color:var(--ink-2)}
.art-nav a.nx small{justify-content:flex-end}
.art-nav b{display:block;font-size:calc(14px*var(--fz,1));line-height:1.6;margin-top:4px;color:var(--ink)}
@media(max-width:920px){.art-side{position:static}}
@media(max-width:620px){.art-main{padding:16px}.art-head h1{font-size:calc(23px*var(--fz,1))}.art-lede{font-size:calc(17px*var(--fz,1))}.art-body{--fs:19px;line-height:2}.art-tools button span{display:none}.art-nav{grid-template-columns:1fr}.art-author{flex-wrap:wrap}.art-author .go{margin-inline-start:auto}}
@media print{.art-progress,.art-tools,.art-rel,.art-nav,.art-author .go{display:none!important}.art-body{--fs:14pt}}
</style>
<?php get_template_part( 'parts/article' ); ?>
<?php
add_action(
	'wp_footer',
	function () {
		echo '<script data-tp>window.TAWHED_CURRENT = ' . wp_json_encode( (string) get_queried_object_id(), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG ) . ";</script>\n";
		?>
<script data-tp>(() => {

// Reading tools: text size (kept in this browser), copy the link, print, and the reading progress line at the top.
const $ = id => document.getElementById(id);
const body = $('artBody'), KEY = 'tawhed-article-size', SIZES = [17, 19, 20, 22, 24, 26, 28];
let size = +(localStorage.getItem(KEY) || 0) || (innerWidth <= 620 ? 19 : 22);
const applySize = () => { body.style.setProperty('--fs', size + 'px'); };
applySize();
const step = d => { const i = Math.max(0, Math.min(SIZES.length - 1, SIZES.indexOf(SIZES.reduce((a, b) => Math.abs(b - size) < Math.abs(a - size) ? b : a)) + d)); size = SIZES[i]; localStorage.setItem(KEY, size); applySize(); };
$('artBigger').onclick = () => step(1);
$('artSmaller').onclick = () => step(-1);
$('artPrint').onclick = () => print();
$('artCopy').onclick = async () => {
  try { await navigator.clipboard.writeText(location.href.split('#')[0]); } catch (_) {}
  const t = $('toast'); if (t) { t.textContent = 'نُسخ رابط المقال'; t.classList.add('show'); setTimeout(() => t.classList.remove('show'), 1800); }
};
const bar = $('artProgress').firstElementChild;
const prog = () => { const r = body.getBoundingClientRect(), h = r.height - innerHeight * .6; bar.style.width = Math.max(0, Math.min(100, (-r.top + innerHeight * .2) / Math.max(1, h) * 100)) + '%'; };
addEventListener('scroll', prog, { passive: true }); addEventListener('resize', prog); prog();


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
