// node drive.js <port> <tag> <visitor|admin> <pages.json> [widths]
const c = require('./cap.js'), fs = require('fs');
const [, , port, tag, who, file, ws] = process.argv; c.visitor = who === 'visitor';
const pages = JSON.parse(fs.readFileSync(file, 'utf8')); const W = (ws || '1280,390').split(',').map(Number);
c.run(+port, async page => {
  const res = [];
  for (const w of W) {
    const p = await page(w, w < 600 ? 844 : 900, 1, w < 600);
    for (const [name, url] of Object.entries(pages)) {
      p.logs.length = 0;
      await p.go(url, 500);
      for (let i = 0; i < 90; i++) { const r = await p.ev('document.readyState'); if (r === 'complete') break; await c.sleep(300); }
      await c.sleep(1500); await p.warm(3000);
      const m = JSON.parse(await p.ev(`JSON.stringify({u:location.pathname+location.search,t:document.title,sw:document.documentElement.scrollWidth,iw:innerWidth,h:document.documentElement.scrollHeight,x:[...document.querySelectorAll('body *')].filter(e=>{const r=e.getBoundingClientRect();return r.width&&(r.right>innerWidth+2||r.left<-2)&&getComputedStyle(e).position!=='fixed'}).slice(0,3).map(e=>e.tagName+'.'+e.className)})`));
      await p.shot(`${tag}-${name}-${w}`, m.h > (w < 600 ? 844 : 900) ? Math.min(m.h, 5000) : 0);
      res.push({ name, w, ...m, over: m.sw > m.iw, x: m.sw > m.iw ? m.x : undefined, logs: [...new Set(p.logs)].slice(0, 6) });
      console.log(name, w, m.u, '|', m.t, '| h', m.h, m.sw > m.iw ? 'OVERFLOW ' + m.sw + ' ' + m.x : '', [...new Set(p.logs)].join(' ;; ').slice(0, 500));
    }
  }
  fs.writeFileSync(`out/${tag}.json`, JSON.stringify(res, null, 1));
});
