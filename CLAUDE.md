# Instructions for Claude

Read `README.md` first: it describes the three themes, the sites, the release workflow and the latest changes.

## Talking with the owner
- Always reply in **Arabic**.
- **Agree before building:** propose any new feature or design and wait for the owner's OK before writing code.
- **Never publish without the owner's explicit OK.** Pushing a theme change to `main` publishes it to the live sites, so treat that push as publishing.
- Before asking to publish: review the change for bugs and security, then test it locally (`dev/start.ps1` on Windows, `bash dev/start.sh` elsewhere) on Altawhed_Bilbese **and** sheikh_altawhed (and baraem-altawhed when it is touched), including a phone-sized viewport.

## Publishing (Claude does all of it; the owner does not edit version numbers)
1. `git pull` before starting any work.
2. Make and test the change.
3. After the owner says to publish, raise the version **one step** for every theme that changed, with the changelog lines in Arabic:
   ```
   python tools/bump.py Altawhed_Bilbese -n "سطر يشرح التغيير" [-n "سطر آخر"]
   ```
   Raising `Altawhed_Bilbese` raises `sheikh_altawhed` and `gmalalmarakby` with it, since they are built over it. `--only` raises the named theme alone: for a change in its own files, or to publish on one site first.
   ```
   python tools/bump.py sheikh_altawhed -n "..."
   ```
   This updates `style.css`, `functions.php`, `changelog.php` and writes `release-notes/<theme>-<version>.md`. Use `--to x.y.z` only when the owner asks for a bigger jump.
4. Commit (one commit per release is fine) and `git push origin main`. GitHub Actions then builds, signs, publishes and keeps the last 5 releases per theme.
5. Watch the run (`gh run list --repo altaw-arch/altawhed-themes`) and tell the owner the result. Each site installs the update by itself within a few minutes.

## Claude Code on the web or in the mobile app (claude.ai/code)
The owner also works from other devices this way and expects the same result: after their OK, the change is live without any step on GitHub.
- The session starts on a branch of its own (`claude/...`). After the owner says to publish, follow the steps above and push that work to `main` itself: `git fetch origin main && git rebase origin/main`, then `git push origin HEAD:main`. Do not stop at a branch or a pull request.
- Only if that push is refused: push the branch, open a pull request to `main`, and tell the owner that pressing **Merge** publishes it.
- Never force-push `main`, and never create the release or its tag by hand: GitHub Actions does both.
- `gh pr`, `gh run` and other GraphQL commands may be refused there. Watch the release with REST: `gh api "repos/altaw-arch/altawhed-themes/actions/runs?per_page=1" --jq '.workflow_runs[0]|.status,.conclusion'` and `gh api "repos/altaw-arch/altawhed-themes/releases?per_page=3" --jq '.[].tag_name'`.
- Test with `bash dev/start.sh sheikh` (or `altawhed`, `baraem`, `baraem74`). It downloads WordPress; if the network rules of the environment block that, or the sites cannot be reached to check the update, say so to the owner **before** asking to publish.
- Work in one place at a time: start from the latest `main`, because the other device may have published since.

## Rules for the code
- **One base.** `Altawhed_Bilbese/` is the base of the three sites' themes; `sheikh_altawhed/` holds only what is its own (its identity, palette, «عن الشيخ», counters, «بقلم المشرف», importer…), and `gmalalmarakby/` only what is Sheikh Gamal's. `tools/build.py` joins the layers (`OVER`) and releases each as ONE complete theme. Never run a theme folder of these two directly: build it (`dev/start.*` does).
- A change in a file of the base reaches all three sites: make it once, test it on all three. What must differ on one sheikh's site is asked in the file itself: `tawhed_one()` in PHP, `window.TAWHED_ONE` in the site's scripts, `window.TAWHED_W.one` in the dashboard's, `body.tw-one` in CSS (`inc/site-kind.php`). Each site keeps its own tools, settings and items: nothing moves from one to another unless the owner asks.
- Do not copy a base file into `sheikh_altawhed/` to change a few lines (it would stop following the base). A file there replaces the base's file of the same name; the build refuses an identical copy. Files only موقع التوحيد has are listed in `WITHOUT` in `tools/build.py`.
- Colours in shared files: `var(--name, #tawhed's colour)`; for sand, line, cream and burgundy-d use `--p-sand`, `--p-line`, `--p-cream`, `--p-burgundy-d` (`sheikh_altawhed/inc/palette.php` explains). Dark-mode rules go in `assets/site/theme-dark.css` (موقع التوحيد only).
- baraem-altawhed uses the `baraem_` prefix and must stay compatible with **PHP 7.4**.
- Keep each file's line endings (several are CRLF). The repo uses `.gitattributes` `* -text`, so do not let tools convert them.
- Never put passwords, FTP details, tokens or the signing key in the repo. The signing key lives only on the owner's original machine and in the `TAWHED_SIGNING_KEY` repository secret; never print it, upload it or ask for it.
- `gh` may have more than one account signed in: the repo belongs to `altaw-arch`.
