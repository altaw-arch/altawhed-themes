# Instructions for Claude

Read `README.md` first: it describes the three themes, the sites, the release workflow and the latest changes.

## Talking with the owner
- Always reply in **Arabic**.
- **Agree before building:** propose any new feature or design and wait for the owner's OK before writing code.
- **Never publish without the owner's explicit OK.** Pushing a theme change to `main` publishes it to the live sites, so treat that push as publishing.
- Before asking to publish: review the change for bugs and security, then test it locally (`dev/start.ps1`) on Altawhed_Bilbese **and** sheikh_altawhed (and baraem-altawhed when it is touched), including a phone-sized viewport.

## Publishing (Claude does all of it; the owner does not edit version numbers)
1. `git pull` before starting any work.
2. Make and test the change.
3. After the owner says to publish, raise the version **one step** for every theme that changed, with the changelog lines in Arabic:
   ```
   python tools/bump.py Altawhed_Bilbese -n "سطر يشرح التغيير" [-n "سطر آخر"]
   python tools/bump.py sheikh_altawhed -n "..."
   ```
   This updates `style.css`, `functions.php`, `changelog.php` and writes `release-notes/<theme>-<version>.md`. Use `--to x.y.z` only when the owner asks for a bigger jump.
4. Commit (one commit per release is fine) and `git push origin main`. GitHub Actions then builds, signs, publishes and keeps the last 5 releases per theme.
5. Watch the run (`gh run list --repo altaw-arch/altawhed-themes`) and tell the owner the result. Each site installs the update by itself within a few minutes.

## Rules for the code
- Changes in Altawhed_Bilbese usually need the same change in sheikh_altawhed (a one-sheikh fork, same `tawhed_` prefix). baraem-altawhed uses the `baraem_` prefix and must stay compatible with **PHP 7.4**.
- Keep each file's line endings (several are CRLF). The repo uses `.gitattributes` `* -text`, so do not let tools convert them.
- Never put passwords, FTP details, tokens or the signing key in the repo. The signing key lives only on the owner's original machine and in the `TAWHED_SIGNING_KEY` repository secret; never print it, upload it or ask for it.
- `gh` may have more than one account signed in: the repo belongs to `altaw-arch`.
