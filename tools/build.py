# Builds <theme>-<version>.zip from the theme folder (run from the repo root).
# Usage: python tools/build.py <theme folder> <out.zip>
import zipfile, os, sys
src, out = sys.argv[1].rstrip('/\\'), sys.argv[2]
with zipfile.ZipFile(out, 'w', zipfile.ZIP_DEFLATED) as z:
    for root, dirs, files in os.walk(src):
        dirs.sort()
        for f in sorted(files):
            p = os.path.join(root, f); z.write(p, p.replace(os.sep, '/'))
print(out, len(zipfile.ZipFile(out).namelist()))
