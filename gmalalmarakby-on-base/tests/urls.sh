# fetch pages of the parent into out/<tag>/ with what changes at each request taken out
tag=$1; shift; mkdir -p "out/$tag"
while read -r n u; do curl -s -m 100 -L -b playground_auto_login_already_happened=1 -D "out/$tag/$n.h" "http://127.0.0.1:9404$u" | sed -E 's/"nonce":"[a-f0-9]+"/NONCE/g; s/(_wpnonce=)[a-f0-9]+/\1/g; s/\?ver=[0-9a-z.]+/?ver=/g; s/[0-9]{13}/MS/g; s/\.[0-9]{10}/T/g' > "out/$tag/$n.html"; done < urls.txt
