# Raises a theme's version by one step (x.y.z -> x.y.z+1), or to a given version, in style.css and
# functions.php, adds the notes to changelog.php, writes release-notes/<theme>-<version>.md and updates README's table.
# Line endings of each file are kept as they are.
#
# Usage (from the repo root):
#   python tools/bump.py <theme folder> -n "سطر للسجل" [-n "سطر آخر"] [--to 0.8.0] [--date 2026-12-16] [--only]
# The themes built over it are raised with it (--only: not them, when the change is in none of their files).
# Example:
#   python tools/bump.py Altawhed_Bilbese -n "صفحة الفيديو: ..."
import argparse, datetime, os, re, sys

THEMES = {
    'Altawhed_Bilbese': r"(define\(\s*'TAWHED_VERSION',\s*')([0-9.]+)(')",
    'sheikh_altawhed': r"(define\(\s*'TAWHED_VERSION',\s*')([0-9.]+)(')",
    'gmalalmarakby': r"(define\(\s*'GM_VERSION',\s*')([0-9.]+)(')",
    'baraem-altawhed': r"(define\(\s*'BARAEM_VER',\s*')([0-9.]+)(')",
}
# Themes built over another one (tools/build.py): a new version of the base is a new version of them too, with its notes.
OVER = {'Altawhed_Bilbese': ['sheikh_altawhed', 'gmalalmarakby'], 'sheikh_altawhed': ['gmalalmarakby']}


def read(p):
    with open(p, 'rb') as f:
        return f.read().decode('utf-8')


def write(p, s):
    with open(p, 'wb') as f:
        f.write(s.encode('utf-8'))


def php_str(s):
    return "'" + s.replace('\\', '\\\\').replace("'", "\\'") + "'"


def main():
    ap = argparse.ArgumentParser()
    ap.add_argument('theme', choices=sorted(THEMES))
    ap.add_argument('-n', '--note', action='append', required=True, help='a changelog line (repeat for more)')
    ap.add_argument('--to', help='exact new version instead of +1')
    ap.add_argument('--date', default=datetime.date.today().isoformat())
    ap.add_argument('--only', action='store_true', help='this theme alone, not the ones built over it')
    a = ap.parse_args()
    bump(a.theme, a.note, a.to, a.date)
    for t in [] if a.only else OVER.get(a.theme, []):
        bump(t, a.note, None, a.date)


def bump(t, notes, to, date):

    css_p, fn_p, cl_p = (os.path.join(t, n) for n in ('style.css', 'functions.php', 'changelog.php'))
    css, fn, cl = read(css_p), read(fn_p), read(cl_p)

    m = re.search(r'^(\s*Version:\s*)([0-9]+\.[0-9]+\.[0-9]+)', css, re.M | re.I)
    if not m:
        sys.exit('style.css: no Version line')
    old = m.group(2)
    fm = re.search(THEMES[t], fn)
    if not fm or fm.group(2) != old:
        sys.exit(f'functions.php version ({fm.group(2) if fm else "none"}) does not match style.css ({old})')

    if to:
        if not re.fullmatch(r'[0-9]+\.[0-9]+\.[0-9]+', to):
            sys.exit('--to must look like 1.2.3')
        if tuple(map(int, to.split('.'))) <= tuple(map(int, old.split('.'))):
            sys.exit(f'--to {to} is not higher than {old}')
        new = to
    else:
        x, y, z = map(int, old.split('.'))
        new = f'{x}.{y}.{z + 1}'

    if re.search(r"^\s*'" + re.escape(new) + r"'\s*=>", cl, re.M):
        sys.exit(f'changelog.php already has {new}')

    css = css[:m.start(2)] + new + css[m.end(2):]
    fn = fn[:fm.start(2)] + new + fn[fm.end(2):]

    rm = re.search(r'return array\((\r?\n)', cl)
    if not rm:
        sys.exit('changelog.php: no "return array(" line')
    nl = rm.group(1)
    lines = ', '.join(php_str(x) for x in notes)
    entry = f"\t'{new}' => array( '{date}', array( {lines} ) ),{nl}"
    cl = cl[:rm.end()] + entry + cl[rm.end():]

    write(css_p, css)
    write(fn_p, fn)
    write(cl_p, cl)
    os.makedirs('release-notes', exist_ok=True)
    write(os.path.join('release-notes', f'{t}-{new}.md'), f'ما الجديد في {t} {new}:\n' + ''.join(f'- {x}\n' for x in notes))
    # The table of current versions in README.md.
    if os.path.exists('README.md'):
        rd = read('README.md')
        write('README.md', re.sub(r'^(\| `' + re.escape(t) + r'` \|.*?\*\*)[0-9]+\.[0-9]+\.[0-9]+(\*\*)', r'\g<1>' + new + r'\g<2>', rd, count=1, flags=re.M))
    print(f'{t}: {old} -> {new}')


if __name__ == '__main__':
    main()
