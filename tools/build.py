# Builds <theme>-<version>.zip from the theme folder (run from the repo root).
# Usage: python tools/build.py <theme folder> <out.zip>
#
# A theme in OVER is only what is its own (its look, its screens): the zip is ONE theme, made of the base theme's files with
# its own over them. The base's functions.php goes in as functions-base.php (loaded by the theme's own functions.php), with
# the theme's version in it, and its index.php as index-base.php: updates, «نسخ القالب» and the browsers' copies go by that one.
import os, re, sys, zipfile

OVER = {'gmalalmarakby': 'sheikh_altawhed'}


def files(src):
    out = {}
    for root, dirs, names in os.walk(src):
        dirs.sort()
        for f in sorted(names):
            p = os.path.join(root, f)
            with open(p, 'rb') as h:
                out[os.path.relpath(p, src).replace(os.sep, '/')] = h.read()
    return out


def merged(theme, own, base):
    css = own['style.css'].decode('utf-8')
    ver = re.search(r'^\s*Version:\s*([0-9]+\.[0-9]+\.[0-9]+)', css, re.M).group(1)
    css, n = re.subn(r'^Template:.*\r?\n', '', css, count=1, flags=re.M)
    fn, k = re.subn(r"(define\(\s*'TAWHED_VERSION',\s*')[0-9.]+(')", r'\g<1>' + ver + r'\g<2>', base['functions.php'].decode('utf-8'))
    if n != 1 or k != 1 or b'functions-base.php' not in own['functions.php'] or b'index-base.php' not in own['index.php'] or {'functions-base.php', 'index-base.php'} & {*base, *own}:
        sys.exit(theme + ': cannot be joined to its base')
    out = {**base, **own}
    out['style.css'] = css.encode('utf-8')
    out['functions-base.php'] = fn.encode('utf-8')
    out['index-base.php'] = base['index.php']  # the base's home page, which the theme's own index.php calls
    return out


src, out = sys.argv[1].rstrip('/\\'), sys.argv[2]
name = os.path.basename(src)
todo = files(src)
if name in OVER:
    # The base: beside it, or the folder named in BASE_DIR (tests).
    todo = merged(name, todo, files(os.environ.get('BASE_DIR') or os.path.join(os.path.dirname(src), OVER[name])))
with zipfile.ZipFile(out, 'w', zipfile.ZIP_DEFLATED) as z:
    for f in sorted(todo):
        z.writestr(name + '/' + f, todo[f])
print(out, len(todo))
