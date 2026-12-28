// patience with a bad connection: a failed request is tried again
import fs from 'fs';const F=globalThis.fetch,log=new URL('fetch.log',import.meta.url);
globalThis.fetch=async(u,o)=>{const a=String(u?.url||u);for(let i=0;;i++){try{const r=await F(u,{...o,signal:o?.signal||AbortSignal.timeout(a.includes('api.wordpress')?12000:120000)});fs.appendFileSync(log,`ok ${i} ${a}\n`);return r}catch(e){fs.appendFileSync(log,`fail ${i} ${a} ${e.cause?.code||e.message}\n`);if(i>=14)throw e;await new Promise(r=>setTimeout(r,500))}}};
