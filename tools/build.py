# Builds a theme as it is released (run from the repo root).
# Usage: python tools/build.py <theme folder> <out.zip>      the release
#        python tools/build.py <theme folder> <out folder>   the same files in a folder, for the local site (dev/start)
#
# One base: Altawhed_Bilbese. A theme in OVER holds only what is its own; its zip is ONE theme, made of the base's files
# with its own over them: sheikh_altawhed over Altawhed_Bilbese, and gmalalmarakby over that. A base file that is not for
# the theme is named in WITHOUT. A file of the theme that is the same as the base's is refused: it would stay behind when
# the base's is changed.
# gmalalmarakby keeps the functions.php and index.php under it too (JOIN): as functions-base.php, loaded by its own
# functions.php, with the theme's version in it, and index-base.php: updates, «نسخ القالب» and the browsers' copies go by it.
import os, re, sys, zipfile

OVER = {'sheikh_altawhed': 'Altawhed_Bilbese', 'gmalalmarakby': 'sheikh_altawhed'}
JOIN = {'gmalalmarakby'}
WITHOUT = {
    'sheikh_altawhed': [
        'archive-tawhed_magazine.php', 'single-tawhed_magazine.php',  # مجلة التوحيد
        'assets/admin/manage-sheikhs.js', 'assets/admin/manage-sites.js', 'inc/admin/fix-sheikhs.php',  # many sheikhs
        'assets/site/scheme.js', 'assets/site/theme-dark.css',  # the dark mode
        'inc/brand.php',  # its own: inc/identity.php, inc/palette.php
    ],
}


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


def theme_files(src):
    name = os.path.basename(src)
    own = files(src)
    if name not in OVER:
        return own
    # The base: beside it, or the whole theme in the folder named in BASE_DIR (tests).
    base = files(os.environ['BASE_DIR']) if os.environ.get('BASE_DIR') else theme_files(os.path.join(os.path.dirname(src), OVER[name]))
    for f in WITHOUT.get(name, []):
        if f not in base:
            sys.exit(f'{name}: WITHOUT names {f}, which is not in the base')
        del base[f]
    same = sorted(f for f in own if f in base and own[f] == base[f])
    if same:
        sys.exit(f'{name}: the same as in the base, delete them here: ' + ', '.join(same))
    return merged(name, own, base) if name in JOIN else {**base, **own}


def to_folder(out, todo):
    # Only what changed is written, and what is no longer in the theme is taken out: the local site stays open meanwhile.
    mark = os.path.join(out, '.built')
    if os.path.isdir(out) and os.listdir(out) and not os.path.exists(mark):
        sys.exit(out + ': a folder that was not made by this tool')
    os.makedirs(out, exist_ok=True)
    open(mark, 'w').close()
    have = files(out)
    for f in set(have) - set(todo) - {'.built'}:
        os.remove(os.path.join(out, f))
    for f, b in todo.items():
        if have.get(f) != b:
            p = os.path.join(out, f)
            os.makedirs(os.path.dirname(p), exist_ok=True)
            with open(p, 'wb') as h:
                h.write(b)


def main():
    src, out = sys.argv[1].rstrip('/\\'), sys.argv[2]
    name = os.path.basename(src)
    todo = theme_files(src)
    if out.endswith('.zip'):
        with zipfile.ZipFile(out, 'w', zipfile.ZIP_DEFLATED) as z:
            for f in sorted(todo):
                z.writestr(name + '/' + f, todo[f])
    else:
        to_folder(out, todo)
    print(out, len(todo))


main()
