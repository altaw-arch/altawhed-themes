// node rest.js <port> : the dashboard's calls as admin, then what a visitor may do
const c = require('./cap.js');
c.visitor = false;
c.run(+process.argv[2], async page => {
  const p = await page(1280, 900, 1, false); await p.go('/wp-admin/admin.php?page=tawhed-look', 3500);
  const call = (path, method, data) => p.ev(`wp.apiFetch({path:${JSON.stringify(path)},method:'${method}'${data ? ',data:' + JSON.stringify(data) : ''}}).then(r=>JSON.stringify(r).slice(0,420),e=>'E '+JSON.stringify(e).slice(0,220))`);
  const say = async (n, path, m, d) => console.log(n, '=>', await call(path, m, d));
  await say('look save', '/tawhed/v1/look', 'POST', { cta_title: 'تابعنا <b>هنا</b>', hero_bg: 'javascript:alert(1)' });
  await say('look back', '/tawhed/v1/look', 'POST', { cta_title: 'تابع الجديد' });
  const id = { name: 'موقع الشيخ جمال المراكبي', sub: 'دروس ومحاضرات ومقالات', desc: '', logo_id: 0, logo: '', icon_id: 0, copy: '', about_label: '', msh_label: '', sheikh: { name: 'جمال المراكبي', kind: 'dr', late: false, photo: '' } };
  await say('identity no colour', '/tawhed/v1/identity', 'POST', { ...id, accent: 'red' });
  await say('identity pale', '/tawhed/v1/identity', 'POST', { ...id, accent: '#88CCEE' });
  await say('identity blue', '/tawhed/v1/identity', 'POST', { ...id, accent: '#1F3F7A' });
  await say('settings get', '/tawhed/v1/settings/site', 'GET');
  await say('import own', '/tawhed/v1/importer/source', 'POST', { url: 'http://127.0.0.1:9404/' });
  await say('import other', '/tawhed/v1/importer/source', 'POST', { url: 'https://www.127.0.0.1:9404' });
  await say('old-content', '/tawhed/v1/old-content', 'GET');
  await say('revert', '/tawhed/v1/revert/status', 'GET');
  await p.go('/wp-admin/admin.php?page=tawhed-video-editor', 4000);
  console.log('vimeo badge', await p.ev(`(async()=>{const i=[...document.querySelectorAll('#tawhed-screen input')].find(x=>/youtube/.test(x.placeholder||''));if(!i)return 'no input';i.value='https://vimeo.com/76979871';i.dispatchEvent(new Event('input',{bubbles:true}));await new Promise(r=>setTimeout(r,1500));return (document.querySelector('.tve-link,.tve-badge,[id*=Badge],[id*=Det]')||i.closest('.tve-card')).innerText.slice(0,300)})()`));
  await p.go('/', 2500); await p.shot('blue-home', 1400); await p.go('/ask/', 3000); await p.shot('blue-ask', 1400);
  await p.go('/wp-admin/admin.php?page=tawhed-dashboard', 3500); await p.shot('dash2', 1000); console.log(await p.ev('document.title'), p.logs.join(';'));
  await p.go('/wp-admin/admin.php?page=tawhed-look', 3500);
  await say('identity green', '/tawhed/v1/identity', 'POST', { ...id, accent: '#1B4D3E' });
});
