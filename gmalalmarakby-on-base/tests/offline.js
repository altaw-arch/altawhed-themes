// node offline.js <port>: opens the site, stops it (stop.mjs), and asks for a page not seen before: the offline page
const c = require('./cap.js'), { execSync } = require('child_process'); c.visitor = true;
c.run(+process.argv[2], async page => {
  const p = await page(390, 844, 1, true); await p.go('/', 4000);
  console.log('worker:', await p.ev(`(async()=>{const r=await navigator.serviceWorker.ready;return r.active.state+' '+r.scope})()`)); await p.go('/', 4000);
  console.log(execSync('node stop.mjs', { cwd: __dirname }).toString().trim()); await c.sleep(1500);
  await p.go('/ask/40/', 3000); await p.shot('offline-390'); console.log(await p.ev('document.title+" | "+document.body.innerText.slice(0,200).replace(/\\n+/g," / ")'));
});
