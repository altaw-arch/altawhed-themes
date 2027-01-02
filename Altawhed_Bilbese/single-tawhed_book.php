<?php
/* Ported from the approved prototype page book.html by port.js. Edit the prototype and re-run the port, or edit here and keep both in step. */
defined( 'ABSPATH' ) || exit;
get_header();
?>
<style>
:root{--ink:#1F2328;--ink-2:#4B5563} /* the brand colours come from the site's palette (inc/palette.php) */
*{box-sizing:border-box}
body{margin:0;font-family:Cairo,sans-serif;background:var(--cream);color:var(--ink)}
a{color:inherit;text-decoration:none}
button{font-family:inherit}

/* Header */
.hdr{background:var(--grad,linear-gradient(232deg,var(--hdr-a, #6D0404) 0%,var(--hdr-b, #004900) 100%))}
.hdr-top{max-width:1180px;margin:auto;padding:14px 18px;display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap}
.logo{display:flex;align-items:center;gap:10px}
/* Water-drop logo, shown alone. The demo crops it from the site header image; the theme uses its own file. */
.logo-drop{display:block;height:54px;aspect-ratio:140/243;flex:none;background:url("<?php echo esc_url( TAWHED_URI . '/assets/site/logo-mark.png' ); ?>") no-repeat center/contain;filter:drop-shadow(0 1px 2px rgba(0,0,0,.25))}
.logo-name{font-family:Cairo,sans-serif;font-size:21px;font-weight:700;color:#fff;line-height:1.25}
.logo-sub{font-family:Cairo,sans-serif;font-size:13px;font-weight:600;color:var(--gold-l, #E9C96A);line-height:1.2}
.search{display:flex;background:#fff;border-radius:8px;overflow:hidden;flex:0 1 280px}
.search input{border:0;flex:1;font-family:Cairo;font-size:13px;padding:0 10px;height:36px;outline:none}
.search button{border:0;background:var(--gold);padding:0 12px;cursor:pointer}
.nav{overflow-x:auto;scrollbar-width:none;white-space:nowrap;cursor:grab;user-select:none;padding:6px 10px;background:rgba(0,0,0,.18);border-top:.5px solid rgba(255,255,255,.18)}
.nav::-webkit-scrollbar{display:none}
.nav-in{max-width:1180px;margin:auto;display:flex;gap:2px}
.nav a{flex:none;padding:5px 13px;font-size:13px;color:var(--gold-t, #E9DFC4);border-radius:20px;-webkit-user-drag:none}
.nav a:hover{color:#fff;background:rgba(255,255,255,.07)}
.nav a.on{color:#fff;font-weight:600;background:rgba(255,255,255,.18)}
.gold-line{height:3px;background:var(--gold)}

/* Page */
.wrap{max-width:1180px;margin:auto;padding:16px 18px 40px}
.crumbs{font-size:13px;color:var(--ink-2);display:flex;gap:6px;align-items:center;flex-wrap:wrap;margin-bottom:14px}
.crumbs a:hover{color:var(--burgundy)}
.crumbs .cur{color:var(--burgundy);font-weight:600}
.layout{display:grid;grid-template-columns:300px minmax(0,1fr);gap:20px;align-items:start}
@media(max-width:860px){.layout{grid-template-columns:minmax(0,1fr)}}
.card{background:#fff;border:.5px solid var(--line);border-radius:14px}
.card-h{display:flex;align-items:center;gap:8px;padding:14px 16px;border-bottom:.5px solid var(--line);font-weight:700;font-size:15px;color:var(--burgundy)}
.card-h i{font-size:19px;color:var(--gold)}
.card-b{padding:14px 16px}

/* Book side card */
.side{position:sticky;top:14px;padding:16px;text-align:center}
@media(max-width:860px){
  .side{position:static;display:grid;grid-template-columns:120px minmax(0,1fr);gap:14px;text-align:right;align-items:start}
  .side>div:last-child{display:contents}
  .side>.cover{grid-column:1;grid-row:1;align-self:center}
  .bhead{grid-column:2;grid-row:1;align-self:center}
  .side.author-below .author{grid-column:1/-1;justify-content:flex-start;margin-top:-4px}
  .side .acts{grid-column:1/-1;margin-top:0;gap:6px}
  .side .acts .btn{padding:9px 4px;gap:5px}
  .side .author{padding:6px 8px;gap:7px}.side .author .av{width:30px;height:30px}.side .author b{font-size:13px}
  .side .btitle{font-size:18px;margin:2px 0 8px}.side .chip{margin:0 0 4px}
}
.cover{container-type:inline-size;aspect-ratio:3/4.2;border-radius:6px 10px 10px 6px;position:relative;overflow:hidden;box-shadow:0 10px 24px rgba(var(--deep-rgb, 59,15,15),.25),inset 6px 0 0 rgba(0,0,0,.18)}
.cover.gen{background:
  radial-gradient(circle at 50% 50%,transparent 0 46%,rgba(var(--gold-rgb, 201,162,74),.10) 47% 49%,transparent 50%) 0 0/46px 46px,
  linear-gradient(160deg,var(--burgundy, #7A1F1F) 0%,var(--p-burgundy-d, #4A1212) 100%);
  display:flex;flex-direction:column;align-items:center;justify-content:center;padding:0;color:var(--gold-t, #F3E6C4)}
.cover.img>*,.cover.gen.img::before,.cover.gen.img::after{display:none}
.cover.gen::before{content:"";position:absolute;inset:3.7cqw;border:1.5px solid var(--gold);border-radius:4px}
.cover.gen::after{content:"";position:absolute;inset:5.6cqw;border:.5px solid rgba(var(--gold-rgb, 201,162,74),.55);border-radius:3px}
.cover .orn{color:var(--gold);font-size:6.7cqw;letter-spacing:1.5cqw;position:relative}
.cover .ct{font-family:Amiri,serif;font-weight:700;font-size:12.7cqw;line-height:1.35;margin:3.7cqw 0;padding:0 8cqw;text-align:center;position:relative;color:#fff}
.cover .ca{font-size:4.9cqw;padding:0 8cqw;text-align:center;color:var(--gold-t, #E9D9A6);position:relative}
.cover .sk-t{color:rgba(var(--gold-t-rgb, 233,217,166),.75)}.cover .sk-n{color:var(--gold-t, #F3E6C4)}
.cover .cb{position:absolute;bottom:8cqw;font-size:3.7cqw;color:rgba(var(--gold-t-rgb, 233,217,166),.75)}
/* Everything on the cover scales with the cover width, so it shrinks as one piece. */
@container (max-width:180px){.cb{display:none}}
.chip{display:inline-flex;align-items:center;gap:5px;background:var(--green-t, #EAF3EE);color:var(--green);font-size:12px;font-weight:600;padding:3px 12px;border-radius:20px;margin:14px 0 6px}
.btitle{font-size:21px;font-weight:700;margin:4px 0 10px;line-height:1.5}
.author{display:flex;align-items:center;justify-content:flex-start;text-align:start;gap:9px;padding:8px;border-radius:10px;background:var(--sand)}
@media(max-width:860px){.author{justify-content:flex-start}.side .btn small{display:none}.side .btn{white-space:nowrap;font-size:13px}}
.author .av{width:34px;height:34px;border-radius:50%;background:var(--burgundy);color:var(--gold-t, #E9D9A6);display:flex;align-items:center;justify-content:center;font-size:12px;border:1.5px solid var(--gold);flex:none}
.author small{display:block;font-size:11px;color:var(--ink-2)}
.author b{font-size:14px;color:var(--burgundy)}
/* تحميل · قراءة · مشاركة side by side whenever there is room; in a narrow space, three icons side by side (the words stay for screen readers and as tooltips). */
.acts{display:grid;grid-auto-flow:column;grid-auto-columns:minmax(0,1fr);gap:8px;margin-top:14px;container-type:inline-size}
.acts .btn{white-space:nowrap;padding:10px 4px;gap:5px;font-size:13px}
@container (max-width: 239px){.acts .btn .lb{position:absolute;width:1px;height:1px;overflow:hidden;clip-path:inset(50%)}.acts .btn{padding:10px 0}.acts .btn i{font-size:20px}}
.btn{border:0;border-radius:10px;padding:10px 14px;font-size:14px;font-weight:700;cursor:pointer;display:flex;align-items:center;justify-content:center;gap:7px;transition:filter .15s}
.btn:hover{filter:brightness(1.06)}
.btn-gold{background:var(--gold);color:#1C1C1C}
.btn-line{background:#fff;color:var(--burgundy);border:1px solid var(--burgundy)}
.btn small{font-weight:400;font-size:11px;opacity:.8}
.btn-share{width:100%;background:#fff;color:var(--green);border:1px solid var(--green);font-weight:700}
/* .acts: above ui.css's shared hover (burgundy background), which left burgundy text on a burgundy button. */
.acts .btn-share:hover{background:var(--green);border-color:var(--green);color:#fff}
.share{display:flex;justify-content:center;gap:8px;margin-top:14px;padding-top:12px;border-top:.5px solid var(--p-sand, #EFE9DC)}
@media(max-width:860px){.share{justify-content:flex-start}}
.share a,.share button{width:34px;height:34px;border-radius:50%;border:.5px solid var(--line);background:#fff;display:inline-flex;align-items:center;justify-content:center;color:var(--ink-2);cursor:pointer;font-size:15px;transition:all .15s}
.share a:hover,.share button:hover{color:#fff;background:var(--green);border-color:var(--green)}

/* Details */
.details{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:0 24px}
@media(max-width:560px){.details{grid-template-columns:1fr}}
.dr{display:flex;align-items:center;gap:8px;padding:10px 0;border-bottom:.5px solid var(--p-sand, #EFE9DC);font-size:13.5px}
.dr i{color:var(--green);font-size:17px}
.dr span{color:var(--ink-2)}
.dr b{margin-inline-start:auto;font-weight:600}
.dr b a{color:var(--burgundy)}
.tags{display:flex;gap:6px;flex-wrap:wrap}
.tag{font-size:12px;background:var(--sand);padding:3px 10px;border-radius:20px;color:var(--ink-2)}
.tag:hover{background:var(--p-line, #E9E0C9);color:var(--burgundy)}
.about{font-size:15px;line-height:2;margin:0}

/* Files */
.file{display:flex;align-items:center;gap:12px;padding:10px;border:.5px solid var(--line);border-radius:12px;margin-bottom:8px}
.file .n{width:30px;height:30px;border-radius:8px;background:var(--burgundy);color:#fff;display:flex;align-items:center;justify-content:center;font-weight:700;font-size:13px;flex:none}
.file .fi{flex:1;min-width:0}
.file .fi b{display:block;font-size:14px}
.file .fi small{font-size:12px;color:var(--ink-2)}
.file .fbtns{display:flex;gap:6px}
.sbtn{border-radius:8px;padding:6px 12px;font-size:12.5px;font-weight:600;cursor:pointer;display:inline-flex;align-items:center;gap:5px;border:0}
.sbtn.d{background:var(--green);color:#fff}
.sbtn.r{background:#fff;color:var(--green);border:1px solid var(--green)}
@media(max-width:560px){.file{flex-wrap:wrap}.file .fbtns{width:100%}.file .fbtns .sbtn{flex:1;justify-content:center}}

/* Related */
.rel{display:grid;grid-template-columns:repeat(auto-fill,minmax(120px,1fr));gap:14px}
.rb{cursor:pointer}
.rb .cover{box-shadow:0 6px 14px rgba(var(--deep-rgb, 59,15,15),.18)}
.rb p{margin:8px 0 0;font-size:13px;font-weight:600;line-height:1.5}
.rb:hover p{color:var(--burgundy)}
.col{display:grid;gap:16px}

/* Reader (PDF.js) */
.reader{position:fixed;inset:0;background:#2B2626;z-index:50;display:none;flex-direction:column}
.reader.open{display:flex}
.rbar{display:flex;align-items:center;gap:6px;padding:8px 12px;background:var(--p-burgundy-d, #5A1414);color:var(--gold-t, #F3E6C4);flex-wrap:wrap;border-bottom:2px solid var(--gold)}
.rbar .rt{flex:1;min-width:120px;font-size:15px;font-weight:700;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.rgrp{display:flex;align-items:center;gap:4px;background:rgba(255,255,255,.08);border-radius:10px;padding:3px}
.rbtn{background:transparent;border:0;color:#fff;border-radius:8px;min-width:32px;height:32px;padding:0 8px;cursor:pointer;font-size:13px;display:inline-flex;gap:5px;align-items:center;justify-content:center}
.rbtn:hover{background:rgba(255,255,255,.14)}
.rbtn i{font-size:18px}
.rbtn.close{background:rgba(255,255,255,.12)}
.pg{display:flex;align-items:center;gap:4px;font-size:13px;color:var(--gold-t, #E9D9A6)}
.pg input{width:46px;height:28px;border:0;border-radius:6px;text-align:center;font-family:Cairo;font-size:13px;background:#fff;color:var(--ink)}
.zoomv{font-size:12px;color:var(--gold-t, #E9D9A6);min-width:42px;text-align:center}
.sbox{display:none;align-items:center;gap:6px;padding:8px 12px;background:var(--deep, #3B0F0F);border-bottom:.5px solid rgba(255,255,255,.1)}
.sbox.open{display:flex}
.sbox input{flex:1;max-width:320px;height:32px;border:0;border-radius:8px;padding:0 10px;font-family:Cairo;font-size:13px}
.sbox span{font-size:12px;color:var(--gold-t, #E9D9A6);min-width:70px}
.pages{flex:1;overflow:auto;scrollbar-gutter:stable;padding:18px 12px 40px;scroll-behavior:smooth}
.page{background:#fff;box-shadow:0 4px 16px rgba(0,0,0,.4);position:relative;margin:0 auto 28px}
.page canvas{display:block;width:100%;height:100%}
.page .pn{position:absolute;bottom:-20px;left:0;right:0;text-align:center;font-size:11px;color:#bdb6a8}
.page.hit{outline:3px solid var(--gold);outline-offset:2px}
.rmsg{color:var(--gold-t, #E9D9A6);text-align:center;padding:40px 20px;font-size:14px;line-height:1.9}
.rmsg .spin{width:34px;height:34px;border:3px solid rgba(var(--gold-rgb, 201,162,74),.25);border-top-color:var(--gold);border-radius:50%;margin:0 auto 12px;animation:sp 0.9s linear infinite}
@keyframes sp{to{transform:rotate(360deg)}}
.rnote{background:var(--gold-d, #6B4E16);color:var(--gold-t, #FFF3D6);font-size:12px;padding:6px 12px;text-align:center}
.resume-pill{position:absolute;bottom:18px;left:50%;transform:translateX(-50%);background:var(--gold);color:#1C1C1C;border:0;border-radius:20px;padding:8px 16px;font-family:Cairo;font-weight:700;font-size:13px;cursor:pointer;box-shadow:0 6px 18px rgba(0,0,0,.35);display:none}
.reader-body{flex:1;display:flex;flex-direction:column;position:relative;min-height:0}
@media(max-width:620px){.hide-sm{display:none!important}.rbar .rt{order:-1;flex-basis:100%}}

/* Mobile sticky bar */
.mbar{display:none}
@media(max-width:860px){
  .mbar{display:flex;gap:8px;position:fixed;bottom:var(--player-h,0px);right:0;left:0;padding:10px 12px;background:#fff;border-top:.5px solid var(--line);z-index:40;box-shadow:0 -6px 18px rgba(0,0,0,.06)}
  .mbar .btn{flex:1;padding:9px}
  body{padding-bottom:64px;--page-pad:64px}
}

/* Footer */
.ft{background:var(--ft-grad,linear-gradient(230deg,var(--ft-a, #8B0000) 0%,var(--ft-b, #007F29) 100%));padding:9px 18px;display:flex;gap:16px;justify-content:center}
.ft a{color:#fff;font-size:17px;transition:opacity .15s}
.ft a:hover{opacity:.85}
.copy{background:#000;color:var(--p-line, #E9E4D6);text-align:center;font-size:12px;padding:7px 18px}
</style>
<?php get_template_part( 'parts/book' ); ?>
<?php
add_action(
	'wp_footer',
	function () {
		echo '<script data-tp>window.TAWHED_CURRENT = ' . wp_json_encode( (string) get_queried_object_id(), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG ) . ";</script>\n";
		echo '<script data-tp>window.TAWHED_PDF = ' . wp_json_encode( (string) get_post_meta( get_queried_object_id(), 'tawhed_media_url', true ), JSON_UNESCAPED_SLASHES | JSON_HEX_TAG ) . ";</script>\n";
		echo '<script data-tp>window.TAWHED_READ = ' . wp_json_encode( rest_url( 'tawhed/v1/read/' . get_queried_object_id() ), JSON_UNESCAPED_SLASHES | JSON_HEX_TAG ) . ";</script>\n";
		?>
<script data-tp>(() => {

const PDF = window.TAWHED_PDF || '';





// On narrow screens the cover sits beside the book info and grows to the height of that box,
// keeping its book proportions. If that makes it too wide, it is capped and the whole cover scales down.
// The author stays under the book title; the cover only grows as far as it can without squeezing the
// author name. Only if the name cannot fit even beside the smallest cover does it move to its own row below.
(() => {
  const RATIO = 3 / 4.2, MAX_SHARE = 0.5, MIN_W = 96;
  const side = document.querySelector('.side'), info = side.querySelector('.bhead'), author = side.querySelector('.author');
  const mq = matchMedia('(max-width:860px)');
  let busy = false;

  function placeAuthor(below) {
    if (!author) return; // a book without an author: only the cover is sized
    if (below && author.parentElement === info) info.after(author);
    if (!below && author.parentElement !== info) info.appendChild(author);
    side.classList.toggle('author-below', below);
  }
  // Squeezed = the name breaks onto two lines, or "(رحمه الله)" drops below the name.
  const nameEl = author && author.querySelector('b'), extra = nameEl && nameEl.nextElementSibling;
  // The name is made of several coloured parts, so count distinct line positions, not boxes.
  const lineTops = el => new Set([...el.getClientRects()].map(r => Math.round(r.top / 4))).size;
  const squeezed = () => !!nameEl && lineTops(nameEl) > 1 ||
    (extra && Math.abs(extra.getBoundingClientRect().top - nameEl.getClientRects()[0].top) > 4);
  const setW = w => { side.style.gridTemplateColumns = w + 'px minmax(0,1fr)'; };
  function size() {
    const gap = 14, inner = side.clientWidth - 32;  // card padding is 16px each side
    let w = 120;
    for (let i = 0; i < 4; i++) {
      setW(w);
      const next = Math.max(MIN_W, Math.min(info.offsetHeight * RATIO, (inner - gap) * MAX_SHARE));
      if (Math.abs(next - w) < 1) break;
      w = Math.round(next);
    }
    setW(w);
    return w;
  }
  function fit() {
    if (busy) return;
    busy = true;
    if (!mq.matches) { placeAuthor(false); side.style.gridTemplateColumns = ''; }
    else {
      placeAuthor(false);
      setW(MIN_W);
      if (squeezed()) { placeAuthor(true); size(); }
      else {
        let w = size();
        while (squeezed() && w > MIN_W) { w = Math.max(MIN_W, w - 6); setW(w); }
      }
    }
    requestAnimationFrame(() => { busy = false; });
  }
  new ResizeObserver(fit).observe(side);
  mq.addEventListener('change', fit);
  fit();
})();

})();</script>
<script data-tp type="module">
// Book reader built on PDF.js. In the theme the PDF is served from the site itself (same origin).
import * as pdfjsLib from 'https://cdnjs.cloudflare.com/ajax/libs/pdf.js/4.4.168/pdf.min.mjs';
const PDFJS = 'https://cdnjs.cloudflare.com/ajax/libs/pdf.js/4.4.168/';
pdfjsLib.GlobalWorkerOptions.workerSrc = PDFJS + 'pdf.worker.min.mjs';

const BOOK = { id: 'book-' + window.TAWHED_CURRENT, src: window.TAWHED_PDF || '' };
// Used only in this demo when altawhed.net does not answer.


const $ = id => document.getElementById(id);
const reader = $('reader'), pagesEl = $('rPages');
let doc = null, base = 1, zoom = 1, pageEls = [], current = 1, observer, visObserver;
let hits = [], hitIdx = -1, textCache = {};

const saveKey = 'tawhed-book-page-' + BOOK.id;
const msg = (html, spin) => { pagesEl.innerHTML = `<div class="rmsg">${spin ? '<div class="spin"></div>' : ''}${html}</div>`; };

async function loadDoc() {
  const opts = { cMapUrl: PDFJS + 'cmaps/', cMapPacked: true, standardFontDataUrl: PDFJS + 'standard_fonts/' };
  try {
    return await pdfjsLib.getDocument({ url: BOOK.src, ...opts }).promise;
  } catch (e) {
    if (!window.TAWHED_READ) throw e;
    const piece = async (s0, s1) => { const r = await fetch(window.TAWHED_READ + (window.TAWHED_READ.includes('?') ? '&' : '?') + 'start=' + s0 + '&end=' + s1); if (!r.ok) throw e; return { total: +r.headers.get('X-Tawhed-Total') || 0, data: new Uint8Array(await r.arrayBuffer()) }; };
    const first = await piece(0, 262143); if (!first.total) throw e;
    const tr = new pdfjsLib.PDFDataRangeTransport(first.total, first.data);
    tr.requestDataRange = (b0, b1) => { piece(b0, b1 - 1).then(x => tr.onDataRange(b0, x.data)).catch(() => {}); };
    return await pdfjsLib.getDocument({ range: tr, length: first.total, rangeChunkSize: 262144, disableAutoFetch: true, ...opts }).promise;
  }
}

async function open() {
  window.TawhedAudio?.pause();  // reading a book stops the site audio player
  reader.classList.add('open');
  document.body.style.overflow = 'hidden';
  if (doc) return;
  msg('جارٍ تحميل الكتاب…', true);
  try { doc = await loadDoc(); }
  catch (e) { msg('تعذّر فتح الكتاب. يمكنك تحميله وقراءته على جهازك.'); return; }
  $('rTotal').textContent = doc.numPages;
  const first = await doc.getPage(1);
  base = first.getViewport({ scale: 1 });
  build();
  setTimeout(() => { trackPos = true; }, 1500);
  const saved = parseInt(localStorage.getItem(saveKey) || '0', 10);
  if (saved > 1 && saved <= doc.numPages) {
    const pill = $('rResume');
    pill.textContent = 'متابعة القراءة من صفحة ' + saved;
    pill.style.display = 'block';
    pill.onclick = () => { goTo(saved); pill.style.display = 'none'; };
    setTimeout(() => pill.style.display = 'none', 8000);
  }
}

function fitScale() {
  // clientWidth includes the 12px side padding; keep a few px spare so no horizontal scrollbar appears.
  const avail = Math.min(pagesEl.clientWidth - 32, 1000);
  return avail / base.width;
}

function build() {
  pagesEl.innerHTML = '';
  pageEls = [];
  const scale = fitScale() * zoom;
  const w = Math.round(base.width * scale), h = Math.round(base.height * scale);
  observer?.disconnect(); visObserver?.disconnect();
  // Drawn when near, and freed when far: a long book kept every page in memory and could empty the tab on a phone.
  observer = new IntersectionObserver(es => es.forEach(e => {
    if (e.isIntersecting) { render(+e.target.dataset.n); return; }
    delete e.target.dataset.done;
    const c = e.target.querySelector('canvas'); if (c) { c.width = c.height = 0; c.remove(); }
  }), { root: pagesEl, rootMargin: '1200px 0px' });
  // The page at the middle of the reader (half of it in view never happened where a page is taller than the screen).
  visObserver = new IntersectionObserver(es => {
    es.forEach(e => { if (e.isIntersecting) setCurrent(+e.target.dataset.n); });
  }, { root: pagesEl, rootMargin: '-45% 0px -54% 0px', threshold: 0 });
  for (let n = 1; n <= doc.numPages; n++) {
    const el = document.createElement('div');
    el.className = 'page'; el.dataset.n = n;
    el.style.width = w + 'px'; el.style.height = h + 'px';
    el.innerHTML = `<span class="pn">${n}</span>`;
    pagesEl.appendChild(el); pageEls.push(el);
    observer.observe(el); visObserver.observe(el);
  }
  $('rZoom').textContent = Math.round(zoom * 100) + '%';
}

async function render(n) {
  const el = pageEls[n - 1];
  if (!el || el.dataset.done === String(zoom)) return;
  el.dataset.done = String(zoom);
  const page = await doc.getPage(n);
  const scale = fitScale() * zoom, dpr = window.devicePixelRatio || 1;
  const vp = page.getViewport({ scale: scale * dpr });
  const canvas = document.createElement('canvas');
  canvas.width = vp.width; canvas.height = vp.height;
  await page.render({ canvasContext: canvas.getContext('2d'), viewport: vp }).promise;
  if (!el.isConnected || el.dataset.done !== String(zoom)) { canvas.width = canvas.height = 0; return; } // gone far meanwhile
  el.querySelector('canvas')?.remove();
  el.prepend(canvas);
}

// Saving the reading position starts only after the reader has settled, so opening
// the book (which shows page 1 first) does not overwrite the saved page.
let trackPos = false;
addEventListener('tawhed:leave', () => { if (doc) doc.destroy(); doc = null; }); // nav.js: the page is left without a reload
function setCurrent(n) {
  current = n;
  $('rPage').value = n;
  if (trackPos) localStorage.setItem(saveKey, n);
}
function goTo(n) {
  n = Math.max(1, Math.min(doc.numPages, n));
  pageEls[n - 1]?.scrollIntoView({ block: 'start' });
  setCurrent(n);
}
function setZoom(z) {
  const keep = current;
  zoom = Math.max(0.5, Math.min(3, Math.round(z * 100) / 100));
  build(); goTo(keep);
}

// Search: finds pages containing the word. Arabic diacritics and letter forms are ignored when matching.
const norm = s => s.replace(/[ً-ْٰـ]/g, '').replace(/[أإآ]/g, 'ا').replace(/ى/g, 'ي').replace(/ة/g, 'ه').replace(/\s+/g, ' ').toLowerCase();
async function pageText(n) {
  if (!textCache[n]) { const tc = await (await doc.getPage(n)).getTextContent(); textCache[n] = norm(tc.items.map(i => i.str).join(' ')); }
  return textCache[n];
}
async function search() {
  const q = norm($('rQuery').value.trim());
  pageEls.forEach(p => p.classList.remove('hit'));
  hits = []; hitIdx = -1;
  if (!q || !doc) { $('rFound').textContent = ''; return; }
  $('rFound').textContent = 'جارٍ البحث…';
  for (let n = 1; n <= doc.numPages; n++) if ((await pageText(n)).includes(q)) hits.push(n);
  hits.forEach(n => pageEls[n - 1].classList.add('hit'));
  if (!hits.length) { $('rFound').textContent = 'لا نتائج'; return; }
  step(1);
}
function step(d) {
  if (!hits.length) return;
  hitIdx = (hitIdx + d + hits.length) % hits.length;
  goTo(hits[hitIdx]);
  $('rFound').textContent = `صفحة ${hits[hitIdx]} · ${hitIdx + 1} من ${hits.length}`;
}

function close() {
  reader.classList.remove('open');
  document.body.style.overflow = '';
  if (document.fullscreenElement) document.exitFullscreen();
}

document.querySelectorAll('[data-read]').forEach(b => b.onclick = open);
$('closeReader').onclick = close;
$('rPrev').onclick = () => goTo(current - 1);
$('rNext').onclick = () => goTo(current + 1);
$('rPage').onchange = e => goTo(parseInt(e.target.value, 10) || 1);
$('rZoomIn').onclick = () => setZoom(zoom + 0.25);
$('rZoomOut').onclick = () => setZoom(zoom - 0.25);
$('rFit').onclick = () => setZoom(1);
$('rFull').onclick = () => document.fullscreenElement ? document.exitFullscreen() : reader.requestFullscreen?.();
$('rSearchBtn').onclick = () => { $('rSearch').classList.toggle('open'); $('rQuery').focus(); };
$('rQuery').onkeydown = e => { if (e.key === 'Enter') { hits.length && e.target.dataset.q === e.target.value ? step(1) : (e.target.dataset.q = e.target.value, search()); } };
$('rFindNext').onclick = () => step(1);
$('rFindPrev').onclick = () => step(-1);
addEventListener('keydown', e => {
  if (!reader.classList.contains('open') || e.target.tagName === 'INPUT') return;
  if (e.key === 'Escape') close();
  // Arabic books turn right-to-left: the left arrow goes forward.
  if (e.key === 'ArrowLeft') goTo(current + 1);
  if (e.key === 'ArrowRight') goTo(current - 1);
  if (e.key === '+' || e.key === '=') setZoom(zoom + 0.25);
  if (e.key === '-') setZoom(zoom - 0.25);
});
let rt; addEventListener('resize', () => { if (!doc || !reader.classList.contains('open')) return; clearTimeout(rt); rt = setTimeout(() => setZoom(zoom), 200); });
</script>
<script data-tp>(window.TawhedNav ? TawhedNav.once : (k, f) => f())('nav-drag', () => {
(() => { const n = document.getElementById('nav'); let d=false, mv=false, sx=0, sl=0;
  n.addEventListener('pointerdown', e => { if (e.pointerType !== 'mouse' || e.button) return; d=true; mv=false; sx=e.clientX; sl=n.scrollLeft; n.classList.add('drag'); });
  addEventListener('pointermove', e => { if(!d) return; const dx=e.clientX-sx; if(Math.abs(dx)>4) mv=true; n.scrollLeft=sl-dx; });
  addEventListener('pointerup', () => { d=false; n.classList.remove('drag'); }); addEventListener('pointercancel', () => { d=false; n.classList.remove('drag'); });
  n.querySelectorAll('a').forEach(a => a.addEventListener('click', e => { if(mv) e.preventDefault(); }));
})();
});</script>
		<?php
	},
	99 // after the shared scripts (wp_print_footer_scripts runs at 20)
);
get_footer();
