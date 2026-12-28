// node start.mjs <child|parent|old>   a local WordPress (Playground) on 127.0.0.1:9404, a fresh database each time. Stop: node stop.mjs
// Where the themes are (environment, else beside this folder):
//   GM_PARENT   the parent sheikh_altawhed with parent.patch applied   (default ../sheikh_altawhed)
//   GM_CHILD    the child                                              (default ../gmalalmarakby)
//   GM_OLD      the standalone 1.2.0, for «old»                        (no default)
//   GM_ORIGINAL the site's original theme «bawaba», only for the sample of the former content (optional)
//   PLAYGROUND_CLI  @wp-playground/cli's wp-playground.js              (default: searched for in the npx cache)
import { spawn } from 'child_process'; import fs from 'fs'; import os from 'os'; import path from 'path'; import http from 'http'; import { fileURLToPath, pathToFileURL } from 'url';
const here = path.dirname(fileURLToPath(import.meta.url)), E = process.env, set = process.argv[2] || 'child', PORT = 9404, ZIP = 9598, TH = '/wordpress/wp-content/themes';
const at = (v, d) => path.resolve(here, v || d), stop = m => { console.error(m); process.exit(1); };
process.chdir(here); for (const d of ['log', 'out', 'shots']) fs.mkdirSync(d, { recursive: true });
let cli = E.PLAYGROUND_CLI;
for (const root of [path.join(E.LOCALAPPDATA || '', 'npm-cache', '_npx'), path.join(os.homedir(), '.npm', '_npx')]) if (!cli && fs.existsSync(root)) for (const d of fs.readdirSync(root)) { const f = path.join(root, d, 'node_modules/@wp-playground/cli/wp-playground.js'); if (fs.existsSync(f)) cli = f; }
if (!cli) stop('Playground CLI not found: set PLAYGROUND_CLI');
const parent = at(E.GM_PARENT, '../sheikh_altawhed'), child = at(set === 'old' ? E.GM_OLD : E.GM_CHILD, '../gmalalmarakby'), orig = E.GM_ORIGINAL && at(E.GM_ORIGINAL);
if (set === 'old' && !E.GM_OLD) stop('set GM_OLD');
const m = []; if (set !== 'old') m.push([parent, TH + '/sheikh_altawhed']); if (set !== 'parent') m.push([child, TH + '/gmalalmarakby']); if (orig) m.push([orig, TH + '/bawaba']);
for (const [d] of m) if (!fs.existsSync(path.join(d, 'style.css'))) stop('no theme in ' + d);
m.push([path.join(here, 'log'), '/gmlog'], [path.join(here, 'mu'), '/wordpress/wp-content/mu-plugins']);
const bp = { landingPage: '/wp-admin/', login: true, preferredVersions: { php: '8.2', wp: 'latest' }, steps: [{ step: 'defineWpConfigConsts', consts: { WP_DEBUG: true, WP_DEBUG_DISPLAY: false, WP_DEBUG_LOG: false } }, { step: 'setSiteLanguage', language: 'ar' }, { step: 'activateTheme', themeFolderName: set === 'parent' ? 'sheikh_altawhed' : orig ? 'bawaba' : 'gmalalmarakby' }] };
fs.writeFileSync('bp.json', JSON.stringify(bp));
// WordPress from Playground's own cache, when it is there (no download)
const cache = path.join(os.homedir(), '.wordpress-playground'), z = fs.existsSync(cache) && fs.readdirSync(cache).filter(f => /^\d[\d.]*\.zip$/.test(f)).sort().pop(), wp = [];
if (z) { const f = path.join(cache, z); http.createServer((q, r) => { r.writeHead(200, { 'Content-Type': 'application/zip', 'Content-Length': fs.statSync(f).size }); q.method === 'HEAD' ? r.end() : fs.createReadStream(f).pipe(r); }).listen(ZIP, '127.0.0.1'); wp.push(`--wp=http://127.0.0.1:${ZIP}/${z}`); }
let kid, tries = 0;
fs.writeFileSync('pid.txt', String(process.pid));
const go = () => { // Playground at times runs out of its temporary space (errno 28) while starting: tried again in a new folder
  const tmp = fs.mkdtempSync(path.join(os.tmpdir(), 'gmpg-')); fs.appendFileSync('tmp.txt', tmp + '\n');
  let out = ''; const log = fs.createWriteStream('server.log');
  kid = spawn(process.execPath, ['--import', pathToFileURL(path.join(here, 'pre.mjs')).href, cli, 'server', '--port=' + PORT, ...wp, '--blueprint=bp.json', ...m.flatMap(([a, b]) => ['--mount-dir', a, b])], { cwd: here, env: { ...E, TEMP: tmp, TMP: tmp, TMPDIR: tmp }, stdio: ['ignore', 'pipe', 'pipe'] });
  const see = d => { log.write(d); if (/is running on/i.test(d)) console.log('ready: http://127.0.0.1:' + PORT); out = (out + d).slice(-4000); if (/errno: 28|Unhandled rejection/.test(out)) kid.kill(); };
  kid.stdout.on('data', see); kid.stderr.on('data', see);
  kid.on('exit', () => ++tries < 8 ? setTimeout(go, 2000) : process.exit(1));
};
go();
