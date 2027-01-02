// Shared share menu for every section of the site.
// Any element with [data-share] opens it. Optional: data-share-title, data-share-url.
(() => {
  if (!document.querySelector('link[href*="font-awesome"]')) {
    const fa = document.createElement('link');
    fa.rel = 'stylesheet';
    fa.href = 'https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css';
    document.head.appendChild(fa);
  }

  const style = document.createElement('style');
  style.textContent = `
  .tsh-back{position:fixed;inset:0;background:rgba(var(--night-rgb, 20,8,8),.55);z-index:90;display:none;align-items:center;justify-content:center;padding:16px}
  .tsh-back.open{display:flex}
  .tsh{background:#fff;border-radius:16px;width:100%;max-width:380px;padding:16px 16px 18px;font-family:Cairo,sans-serif;color:#1F2328;box-shadow:0 18px 40px rgba(0,0,0,.25);border-top:4px solid var(--gold, #C9A24A)}
  .tsh-h{display:flex;align-items:center;gap:8px;margin-bottom:4px}
  .tsh-h b{flex:1;font-size:16px;color:var(--burgundy, #7A1F1F)}
  .tsh-x{border:0;background:var(--p-sand, #F1ECDF);width:32px;height:32px;border-radius:50%;cursor:pointer;font-size:16px;color:#4B5563;display:flex;align-items:center;justify-content:center}
  .tsh-t{font-size:13px;color:#4B5563;margin:0 0 14px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
  .tsh-g{display:grid;grid-template-columns:repeat(4,1fr);gap:10px}
  .tsh-g a,.tsh-g button{border:0;background:none;cursor:pointer;font-family:inherit;display:flex;flex-direction:column;align-items:center;gap:6px;font-size:12px;color:#1F2328;text-decoration:none;padding:0}
  .tsh-g span{width:50px;height:50px;border-radius:50%;display:flex;align-items:center;justify-content:center;color:#fff;font-size:22px;transition:transform .15s}
  .tsh-g a:hover span,.tsh-g button:hover span{transform:scale(1.07)}
  .tsh-copy{display:flex;margin-top:16px;border:.5px solid var(--p-line, #E7E0D0);border-radius:10px;overflow:hidden}
  .tsh-copy input{flex:1;min-width:0;border:0;padding:0 10px;font-size:12px;font-family:inherit;color:#4B5563;background:var(--p-cream, #FAF7F0);direction:ltr;outline:none}
  .tsh-copy button{border:0;background:var(--burgundy, #7A1F1F);color:#fff;font-family:inherit;font-size:13px;font-weight:700;padding:9px 14px;cursor:pointer;display:flex;align-items:center;gap:5px}
  .tsh-copy button.done{background:var(--green, #1F6B45)}
  @media(max-width:620px){.tsh-back{align-items:flex-end;padding:0}.tsh{max-width:none;border-radius:18px 18px 0 0;padding-bottom:26px}}`;
  document.head.appendChild(style);

  const back = document.createElement('div');
  back.className = 'tsh-back';
  back.innerHTML = `
    <div class="tsh" role="dialog" aria-modal="true" aria-label="مشاركة">
      <div class="tsh-h"><b>مشاركة</b><button class="tsh-x" aria-label="إغلاق"><i class="ti ti-x"></i></button></div>
      <p class="tsh-t"></p>
      <div class="tsh-g">
        <a data-net="wa" target="_blank" rel="noopener"><span style="background:var(--green, #1F6B45)"><i class="fa-brands fa-whatsapp"></i></span>واتساب</a>
        <a data-net="tg" target="_blank" rel="noopener"><span style="background:var(--burgundy, #7A1F1F)"><i class="fa-brands fa-telegram"></i></span>تليجرام</a>
        <a data-net="fb" target="_blank" rel="noopener"><span style="background:var(--green, #1F6B45)"><i class="fa-brands fa-facebook-f"></i></span>فيسبوك</a>
        <a data-net="x" target="_blank" rel="noopener"><span style="background:var(--burgundy, #7A1F1F)"><i class="fa-brands fa-x-twitter"></i></span>إكس</a>
      </div>
      <div class="tsh-copy"><input readonly aria-label="رابط الصفحة"><button><i class="ti ti-copy"></i><em style="font-style:normal">نسخ</em></button></div>
    </div>`;
  document.body.appendChild(back);

  const q = s => back.querySelector(s);
  const links = {
    wa: (u, t) => `https://wa.me/?text=${encodeURIComponent(t + '\n' + u)}`,
    tg: (u, t) => `https://t.me/share/url?url=${encodeURIComponent(u)}&text=${encodeURIComponent(t)}`,
    fb: (u)    => `https://www.facebook.com/sharer/sharer.php?u=${encodeURIComponent(u)}`,
    x:  (u, t) => `https://twitter.com/intent/tweet?url=${encodeURIComponent(u)}&text=${encodeURIComponent(t)}`,
  };

  function open({ title, url }) {
    q('.tsh-t').textContent = title;
    back.querySelectorAll('[data-net]').forEach(a => a.href = links[a.dataset.net](url, title));
    q('.tsh-copy input').value = url;
    const btn = q('.tsh-copy button');
    btn.classList.remove('done'); btn.querySelector('em').textContent = 'نسخ';
    back.classList.add('open');
  }
  const close = () => back.classList.remove('open');

  q('.tsh-x').onclick = close;
  back.addEventListener('click', e => { if (e.target === back) close(); });
  addEventListener('keydown', e => { if (e.key === 'Escape') close(); });
  q('.tsh-copy button').onclick = async () => {
    const btn = q('.tsh-copy button');
    try { await navigator.clipboard.writeText(q('.tsh-copy input').value); }
    catch (_) { q('.tsh-copy input').select(); document.execCommand('copy'); }
    btn.classList.add('done'); btn.querySelector('em').textContent = 'تم النسخ';
  };

  document.addEventListener('click', e => {
    const t = e.target.closest('[data-share]');
    if (!t) return;
    e.preventDefault();
    const title = t.dataset.shareTitle || document.querySelector('h1')?.innerText || document.title;
    const url = t.dataset.shareUrl || location.href.split('#')[0];
    // On phones, the device's own share sheet lists every installed app.
    if (navigator.share && matchMedia('(pointer:coarse)').matches) {
      navigator.share({ title, url }).catch(() => {});
      return;
    }
    open({ title, url });
  });

  window.TawhedShare = { open, close };
})();

// Site menu: an item cut off at the edge slides fully into view when tapped,
// and the current section's item is fully visible when a page opens.
(() => {
  function reveal(a, smooth) {
    const n = a.closest('.nav'); if (!n) return;
    const r = a.getBoundingClientRect(), nr = n.getBoundingClientRect(), pad = 66; // clear of the edge's fade and arrow; at an end the scroll stops by itself
    let dx = 0;
    if (r.left < nr.left + pad) dx = r.left - nr.left - pad;
    else if (r.right > nr.right - pad) dx = r.right - nr.right + pad;
    if (dx) n.scrollBy({ left: dx, behavior: smooth ? 'smooth' : 'auto' });
  }
  document.addEventListener('click', e => { const a = e.target.closest('.nav a'); if (a) reveal(a, true); }, true);
  const on = () => { const a = document.querySelector('.nav a.on'); if (a) reveal(a, false); };
  if (document.readyState === 'complete') on(); else addEventListener('load', on);
})();

// «عن الجمعية» is a page of its own now (templates/about.php, owner 12 Dec 2026; before, a box inside the page). The
// footer's link leads there; TawhedAboutOpen goes there through the site's own navigation.
window.TawhedAboutOpen = () => { const u = (window.TAWHED_URLS && TAWHED_URLS.about) || '/about/'; window.TawhedNav ? TawhedNav.go(u) : (location.href = u); };

// «أرسل استشارتك»: the site's own form (inc/front/ask.php), in a box inside the page like «عن الجمعية».
// The question goes to the dashboard «بانتظار المراجعة»; the name and contact are optional and never published.
(() => {
  const st = document.createElement('style');
  st.textContent = `
  .ask-in{box-sizing:border-box;width:100%;max-width:792px;margin:22px auto;padding:0 16px;display:none}
  body.ask-open .ask-in{display:block}
  body.ask-open #tawhed-page>*:not(.ask-in){display:none!important}
  .ask-box{box-sizing:border-box;position:relative;background:#fff;border:.5px solid var(--p-line, #E7E0D0);border-radius:18px;padding:22px 22px 24px}
  .ask-box h2{margin:0 0 4px;font-size:22px;color:var(--ink,#1F2328);display:flex;align-items:center;gap:8px}
  .ask-box h2 i{color:var(--gold, #C9A24A)}
  .ask-box>p{margin:0 0 16px;color:var(--ink-2,#4B5563);font-size:14px;line-height:1.9}
  .ask-box label{display:grid;gap:6px;font-size:13.5px;font-weight:600;color:var(--ink-2,#4B5563);margin-bottom:12px}
  .ask-box input,.ask-box textarea{font:15px Cairo,sans-serif;color:var(--ink,#1F2328);background:#fff;border:1px solid var(--p-line, #E7E0D0);border-radius:12px;padding:10px 12px;width:100%;box-sizing:border-box}
  .ask-box textarea{min-height:170px;line-height:1.9;resize:vertical}
  .ask-box input:focus,.ask-box textarea:focus{outline:none;border-color:var(--gold, #C9A24A);box-shadow:0 0 0 1px var(--gold, #C9A24A)}
  .ask-box .two{display:grid;grid-template-columns:1fr 1fr;gap:12px}
  .ask-box .hint{font-weight:400;font-size:12px}
  /* A label's words and its note on one line, the field under them (the note used to drop to a line of its own). */
  .ask-box .lb{display:flex;align-items:baseline;gap:6px;flex-wrap:wrap}
  /* The trap field: hidden without moving it off-screen (on a right-to-left page, far left widens the page). */
  .ask-box .hp{position:absolute;width:1px;height:1px;margin:0;padding:0;overflow:hidden;clip-path:inset(50%);white-space:nowrap;opacity:0;pointer-events:none}
  .ask-box .acts{display:flex;align-items:center;gap:10px;flex-wrap:wrap;margin-top:6px}
  .ask-box button.send{font:700 15px Cairo,sans-serif;border:0;border-radius:12px;padding:10px 22px;background:var(--green, #1F6B45);color:#fff;cursor:pointer;display:inline-flex;align-items:center;gap:6px}
  .ask-box button.send:hover{background:var(--green-d, #174F34)}
  .ask-box button.send[disabled]{opacity:.6;cursor:wait}
  .ask-box .msg{font-size:14px;font-weight:600}
  .ask-box .msg.bad{color:#B3261E}
  .ask-done{text-align:center;padding:30px 10px}
  .ask-done i{font-size:46px;color:var(--green, #1F6B45)}
  .ask-x{position:absolute;top:12px;left:12px;width:36px;height:36px;border-radius:50%;border:.5px solid var(--p-line, #E7E0D0);background:#fff;color:var(--burgundy, #7A1F1F);font-size:18px;cursor:pointer;display:flex;align-items:center;justify-content:center}
  .ask-x:hover{background:var(--green, #1F6B45);border-color:var(--green, #1F6B45);color:#fff}
  @media(max-width:620px){.ask-in{margin:14px auto;padding:0 10px}.ask-box{padding:18px 14px}.ask-box .two{grid-template-columns:1fr}}
  ${window.TAWHED_ONE ? '' : `@media (prefers-color-scheme: dark){
    .ask-box{background:#221B1A;border-color:rgba(255,255,255,.12)}
    .ask-box h2{color:#EDE6DA}
    .ask-box>p,.ask-box label{color:#B8AC9C}
    .ask-box input,.ask-box textarea{background:#15100F;border-color:rgba(255,255,255,.14);color:#EDE6DA}
    .ask-box button.send:hover{background:#fff;color:#1C1C1C}
    .ask-box .msg.bad{color:#F2A7A7}
    .ask-x{background:#221B1A;border-color:rgba(255,255,255,.14);color:#EDE6DA}
    .ask-x:hover{background:#fff;border-color:#fff;color:#1C1C1C}
  }`}`;
  document.head.appendChild(st);
  const url = (window.TAWHED_URLS && TAWHED_URLS.ask) || '/wp-json/tawhed/v1/ask';
  let box = null, opened = 0;
  function form() {
    return `<div class="ask-box" role="dialog" aria-label="أرسل استشارتك"><button type="button" class="ask-x" aria-label="إغلاق"><i class="ti ti-x"></i></button>
      <h2><i class="ti ti-message-question"></i>أرسل استشارتك</h2>
      <p>اكتب سؤالك، ويجيب عنه ${window.TAWHED_ONE ? 'الشيخ' : 'أحد مشايخ ' + String(window.TAWHED_ORG || 'الجمعية').replace(/[&<>"']/g, c => '&#' + c.charCodeAt(0) + ';')}، ثم يُنشر الجواب في قسم الاستشارات دون ذكر اسمك.</p>
      <form novalidate>
        <label><span class="lb">سؤالك</span><textarea name="question" required maxlength="4000" placeholder="اكتب سؤالك بوضوح…"></textarea></label>
        <div class="two">
          <label><span class="lb">الاسم <span class="hint">(اختياري، لا يُنشر)</span></span><input name="name" maxlength="80" autocomplete="name"></label>
          <label><span class="lb">للتواصل عند الحاجة <span class="hint">(اختياري، لا يُنشر)</span></span><input name="contact" maxlength="120" placeholder="بريد أو هاتف"></label>
        </div>
        <label class="hp" aria-hidden="true">اتركه فارغًا<input name="website" tabindex="-1" autocomplete="off"></label>
        ${window.TAWHED_TS ? '<div class="ts" style="margin:4px 0 10px;min-height:65px"></div>' : ''}
        <div class="acts"><button class="send" type="submit"><i class="ti ti-send"></i>إرسال</button><span class="msg" aria-live="polite"></span></div>
      </form></div>`;
  }
  function open() {
    const page = document.getElementById('tawhed-page') || document.body;
    if (!box || !box.isConnected) {
      box = document.createElement('section');
      box.className = 'ask-in';
      page.prepend(box);
      box.addEventListener('click', e => { if (e.target.closest('.ask-x')) close(); });
      box.addEventListener('submit', send);
    }
    box.innerHTML = form();
    opened = Date.now();
    tsMount();
    document.body.classList.add('ask-open');
    scrollTo({ top: 0, behavior: 'smooth' });
    setTimeout(() => box.querySelector('textarea').focus({ preventScroll: true }), 300);
  }
  // Cloudflare Turnstile, when the site has its keys (window.TAWHED_TS, inc/front/ask.php): loaded the first time the form opens.
  let tsId = null, tsLoad = null;
  function tsMount() {
    const el = window.TAWHED_TS && box.querySelector('.ts'); tsId = null;
    if (!el) return;
    tsLoad = tsLoad || new Promise((ok, no) => { const s = document.createElement('script'); s.src = 'https://challenges.cloudflare.com/turnstile/v0/api.js?render=explicit'; s.async = true; s.onload = ok; s.onerror = no; document.head.appendChild(s); });
    tsLoad.then(() => { if (el.isConnected) tsId = turnstile.render(el, { sitekey: TAWHED_TS, language: 'ar', theme: 'auto' }); }).catch(() => { tsLoad = null; });
  }
  function close() { document.body.classList.remove('ask-open'); if (location.hash === '#ask') history.replaceState(null, '', location.pathname + location.search); }
  async function send(e) {
    e.preventDefault();
    const f = e.target, msg = f.querySelector('.msg'), btn = f.querySelector('.send');
    const q = f.question.value.trim();
    if (q.length < 15) { msg.className = 'msg bad'; msg.textContent = 'اكتب سؤالك بوضوح (15 حرفًا على الأقل).'; f.question.focus(); return; }
    const ts = window.TAWHED_TS ? (tsId !== null && window.turnstile ? turnstile.getResponse(tsId) || '' : '') : '';
    if (window.TAWHED_TS && !ts) { msg.className = 'msg bad'; msg.textContent = 'أكمل خانة التحقق قبل الإرسال.'; return; }
    btn.disabled = true; msg.className = 'msg'; msg.textContent = 'جارٍ الإرسال…';
    try {
      const r = await fetch(url, { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ question: q, name: f.name.value, contact: f.contact.value, hp: f.website.value, t: Math.round((Date.now() - opened) / 1000), ts }) });
      const j = await r.json().catch(() => ({}));
      if (!r.ok) throw new Error(j.message || 'تعذّر الإرسال الآن؛ حاول بعد قليل.');
      box.querySelector('.ask-box').innerHTML = '<button type="button" class="ask-x" aria-label="إغلاق"><i class="ti ti-x"></i></button><div class="ask-done"><i class="ti ti-circle-check"></i><h2 style="justify-content:center">وصل سؤالك</h2><p>جزاك الله خيرًا. يُنشر الجواب في قسم الاستشارات بعد أن يجيب عنه أحد المشايخ.</p></div>';
    } catch (err) {
      btn.disabled = false; msg.className = 'msg bad'; msg.textContent = err.message;
      if (tsId !== null && window.turnstile) turnstile.reset(tsId); // an answer is good once
    }
  }
  addEventListener('keydown', e => { if (e.key === 'Escape' && document.body.classList.contains('ask-open')) close(); });
  addEventListener('tawhed:leave', close);
  document.addEventListener('click', e => { const a = e.target.closest('[data-ask], a[href="#ask"]'); if (a) { e.preventDefault(); open(); } });
  if (location.hash === '#ask') addEventListener('DOMContentLoaded', open);
})();
