// node stop.mjs: ends the site started by start.mjs (its process and what it started), nothing else
import os from 'os'; import { execSync } from 'child_process'; import fs from 'fs'; import path from 'path'; import { fileURLToPath } from 'url';
process.chdir(path.dirname(fileURLToPath(import.meta.url)));
const pid = fs.existsSync('pid.txt') ? parseInt(fs.readFileSync('pid.txt', 'utf8'), 10) : 0;
if (!pid) { console.log('nothing started here'); process.exit(0); }
try { process.platform === 'win32' ? execSync(`taskkill /PID ${pid} /T /F`) : process.kill(pid); console.log('stopped', pid); } catch (e) { console.log('already gone'); }
fs.rmSync('pid.txt');
await new Promise(r => setTimeout(r, 1500));
// its own temporary folders (named by start.mjs, inside the system's temporary folder)
if (fs.existsSync('tmp.txt')) { for (const d of fs.readFileSync('tmp.txt', 'utf8').split('\n').filter(Boolean)) if (path.dirname(d) === path.resolve(os.tmpdir()) && path.basename(d).startsWith('gmpg-')) try { fs.rmSync(d, { recursive: true, force: true }); } catch (e) { /* in use: the system clears it */ } fs.rmSync('tmp.txt'); }
