// Shared: open a headless browser and give pages. The browser says it is automated: no visit is counted.
const { spawn } = require('child_process'), fs = require('fs'), os = require('os'), path = require('path'), sleep = ms => new Promise(r => setTimeout(r, ms));
exports.sleep = sleep;
exports.run = async (port, fn) => {
  const prof = fs.mkdtempSync(path.join(os.tmpdir(), 'vid-'));
  const p = spawn(process.env.CHROME || 'C:/Program Files/Google/Chrome/Application/chrome.exe', ['--headless=new', '--mute-audio', '--hide-scrollbars', '--autoplay-policy=no-user-gesture-required', '--remote-debugging-port=' + port, '--user-data-dir=' + prof, '--no-first-run', 'about:blank'], { stdio: 'ignore' });
  let v; for (let i = 0; i < 40 && !v; i++) { await sleep(300); v = await fetch(`http://127.0.0.1:${port}/json/version`).then(r => r.json()).catch(() => 0); }
  const ws = new WebSocket(v.webSocketDebuggerUrl); await new Promise(r => ws.onopen = r); let id = 0; const wait = {}, logs = {};
  ws.onmessage = m => { const d = JSON.parse(m.data); if (d.sessionId && logs[d.sessionId]) { const L = logs[d.sessionId], q = d.params; if (d.method === 'Runtime.exceptionThrown') L.push('EXC ' + (q.exceptionDetails.exception?.description || q.exceptionDetails.text).slice(0, 300)); if (d.method === 'Runtime.consoleAPICalled' && q.type === 'error') L.push('ERR ' + q.args.map(a => a.value || a.description || '').join(' ').slice(0, 300)); if (d.method === 'Log.entryAdded' && q.entry.level === 'error') L.push('LOG ' + q.entry.text.slice(0, 200) + ' ' + (q.entry.url || '')); } if (d.id) { const w = wait[d.id]; delete wait[d.id]; d.error ? w[1](new Error(d.error.message)) : w[0](d.result); } };
  const send = (method, params = {}, sessionId) => new Promise((r, j) => { wait[++id] = [r, j]; ws.send(JSON.stringify({ id, method, params, sessionId })); });
  const page = async (w = 1440, h = 810, dsf = 2, mobile = false, ua) => {
    const t = await send('Target.createTarget', { url: 'about:blank', newWindow: true }), s = (await send('Target.attachToTarget', { targetId: t.targetId, flatten: true })).sessionId;
    await send('Emulation.setDeviceMetricsOverride', { width: w, height: h, deviceScaleFactor: dsf, mobile }, s); await send('Page.enable', {}, s); logs[s] = []; await send('Runtime.enable', {}, s); await send('Log.enable', {}, s); await send('Network.enable', {}, s); if (exports.visitor) await send('Network.setCookie', { name: 'playground_auto_login_already_happened', value: '1', url: 'http://127.0.0.1:9404/' }, s);
    const ev = async e => { const r = await send('Runtime.evaluate', { expression: e, awaitPromise: true, returnByValue: true }, s); return r.exceptionDetails ? 'ERR ' + (r.exceptionDetails.exception?.description || '').slice(0, 200) : r.result.value; };
    const shot = async (f, H) => { const r = await send('Page.captureScreenshot', { format: 'png', ...(H ? { clip: { x: 0, y: 0, width: w, height: H, scale: 1 }, captureBeyondViewport: true } : {}) }, s); fs.writeFileSync(path.join(__dirname, 'shots', f + '.png'), Buffer.from(r.data, 'base64')); };
    const go = async (u, ms = 5000) => { await send('Page.navigate', { url: /^(http|file)/.test(u) ? u : 'http://127.0.0.1:9404' + u }, s); await sleep(ms); await ev(`(()=>{const c=document.createElement('style');c.textContent='.tw-inst{display:none!important}';document.head.append(c);return 1})()`); };
    const warm = async (n = 2400) => { for (let y = 0; y < n; y += 600) { await ev(`scrollTo(0,${y})`); await sleep(250); } await ev('scrollTo(0,0)'); await sleep(600); };
    return { logs: logs[s], ev, shot, go, warm, send: (m, q) => send(m, q, s) };
  };
  try { await fn(page); } catch (e) { console.log('FAILED', e.message); }
  ws.close(); spawn('taskkill', ['/PID', String(p.pid), '/T', '/F'], { stdio: 'ignore' }); await sleep(900); try { fs.rmSync(prof, { recursive: true, force: true }); } catch {} process.exit(0);
};
