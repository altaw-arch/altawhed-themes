#!/usr/bin/env bash
# Starts a local WordPress (WordPress Playground) with one theme mounted, for testing. For Linux and macOS, and for
# Claude Code on the web; on Windows use dev\start.ps1. The same blueprints and ports as there.
# Usage (from anywhere):  bash dev/start.sh altawhed|sheikh|gamal|baraem|baraem74
set -euo pipefail
case "${1:-}" in
  altawhed) port=9400; theme=Altawhed_Bilbese; bp=blueprint-altawhed.json ;;
  sheikh)   port=9401; theme=sheikh_altawhed;  bp=blueprint-sheikh.json ;;
  gamal)    port=9404; theme=gmalalmarakby;    bp=blueprint-gamal.json ;;
  baraem)   port=9402; theme=baraem-altawhed;  bp=blueprint-baraem.json ;;
  baraem74) port=9403; theme=baraem-altawhed;  bp=blueprint-baraem-php74.json ;;
  *) echo "usage: bash dev/start.sh altawhed|sheikh|gamal|baraem|baraem74" >&2; exit 2 ;;
esac
cd "$(dirname "$0")/.."
echo "http://127.0.0.1:$port/wp-admin/"
# As released: a theme built over the base is joined to it first. After an edit, run this line again: the open site takes it.
"$(command -v python3 || command -v python)" tools/build.py "$theme" ".build/$theme"
exec npx --yes @wp-playground/cli@3.1.68 server --port="$port" --blueprint="./dev/$bp" --mount="./.build/$theme:/wordpress/wp-content/themes/$theme"
