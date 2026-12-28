# par-run.sh <tag>: the parent alone, its pages and dashboard screens as text into out/<tag> (then: diff -r out/a out/b)
cd "$(dirname "$0")"; tag=$1
G(){ curl -s -m 170 -L -b playground_auto_login_already_happened=1 "http://127.0.0.1:9404/?gmcmd=php&f=$1"; echo; }
G seed2 | tail -2; G urls > out/$tag-urls.json
python - "$tag" <<'E'
import json,sys
d=json.load(open('out/%s-urls.json'%sys.argv[1],encoding='utf-8'))
open('urls2.txt','w',newline='\n').write(''.join('u-%s %s\n'%(k,v) for k,v in d.items() if v))
E
cat urls.txt urls2.txt > urls3.txt; sed "s/urls.txt/urls3.txt/" urls.sh > urls3.sh; bash urls3.sh $tag
curl -s -L -c out/jar -b out/jar -o /dev/null http://127.0.0.1:9404/wp-admin/
for s in dashboard identity home contact numbers seasons media slider relink versions about mirror audio-editor video-editor book-library; do curl -s -m 100 -L -b out/jar -c out/jar "http://127.0.0.1:9404/wp-admin/admin.php?page=tawhed-$s" | sed -E 's/"nonce":"[a-f0-9]+"/NONCE/g; s/[a-f0-9]{10}/H/g; s/ver=[0-9a-z.]+/ver=/g; s/[0-9]{10,13}/MS/g; s/[0-9]{1,2}:[0-9]{2}/TT/g' > out/$tag/adm-$s.html; done
curl -s -m 100 -L -b out/jar "http://127.0.0.1:9404/wp-admin/tools.php?page=tawhed-import" | sed -E 's/[a-f0-9]{10}/H/g; s/ver=[0-9a-z.]+/ver=/g; s/[0-9]{10,13}/MS/g; s/[0-9]{1,2}:[0-9]{2}/TT/g' > out/$tag/adm-import.html
rm -f out/$tag/*.h; ls out/$tag | wc -l; wc -c out/$tag/* | tail -1
