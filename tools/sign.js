// Signs a theme release file: writes «<file>.sig» next to it. Usage: node tools/sign.js <Theme-x.y.z.zip>
// The signed text is the one the themes check (inc/admin/updater.php): folder name, version and the file's SHA-256.
// The private key comes from the file named in TAWHED_SIGNING_KEY_FILE and is never printed.
const crypto = require('crypto');
const fs = require('fs');
const path = require('path');
const file = process.argv[2];
const m = /^(.+)-(\d+\.\d+\.\d+)\.zip$/.exec(path.basename(file || ''));
if (!m) { console.error('usage: node tools/sign.js <Theme-x.y.z.zip>'); process.exit(1); }
const keyFile = process.env.TAWHED_SIGNING_KEY_FILE;
if (!keyFile || !fs.existsSync(keyFile)) { console.error('TAWHED_SIGNING_KEY_FILE is not set'); process.exit(1); }
const sha = crypto.createHash('sha256').update(fs.readFileSync(file)).digest('hex');
const key = crypto.createPrivateKey(fs.readFileSync(keyFile));
const sig = crypto.sign(null, Buffer.from(`tawhed-release\n${m[1]}\n${m[2]}\n${sha}`), key);
fs.writeFileSync(file + '.sig', sig.toString('base64') + '\n');
console.log(`signed ${m[1]} ${m[2]} sha256=${sha}`);
