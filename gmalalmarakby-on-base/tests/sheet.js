// node sheet.js <port> <list.json>   list: [[out.jpg, height, colWidth, [ [label, png], ... ]], ...]: captures beside each other, one jpg under 300 KB
const c = require('./cap.js'), fs = require('fs'), path = require('path');
c.run(+process.argv[2], async page => {
  for (const [out, H, W, ims] of JSON.parse(fs.readFileSync(process.argv[3], 'utf8'))) {
    const w = ims.length * (W + 12) + 12, p = await page(w, H + 40, 1, false);
    const h = `<meta charset=utf-8><body style="margin:0;background:#777;display:flex;gap:12px;padding:0 12px;font:16px Tahoma;color:#fff">` + ims.map(([l, f]) => `<div style="width:${W}px;height:${H + 40}px;overflow:hidden"><div style="height:34px;line-height:34px">${l}</div><img style="width:${W}px;display:block" src="data:image/png;base64,${fs.readFileSync(path.join('shots', f)).toString('base64')}"></div>`).join('');
    const t = path.join(__dirname, 'shots', '_s.html'); fs.writeFileSync(t, h); await p.go('file:///' + t.replace(/\\/g, '/'), 1200);
    for (let q = 80; q > 15; q -= 10) { const r = await p.send('Page.captureScreenshot', { format: 'jpeg', quality: q }), b = Buffer.from(r.data, 'base64'); if (b.length < 290000 || q === 20) { fs.writeFileSync(out, b); console.log(out, b.length); break; } }
  }
});
