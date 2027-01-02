# Starts a local WordPress (WordPress Playground) with one theme mounted, for testing.
# Usage (from the repo root):  powershell -File dev\start.ps1 altawhed|sheikh|gamal|baraem|baraem74
# Needs Node.js. Start one site at a time. Admin opens already signed in.
param([Parameter(Mandatory)][ValidateSet('altawhed','sheikh','gamal','baraem','baraem74')][string]$Site)
$map = @{
  altawhed = @{ port = 9400; theme = 'Altawhed_Bilbese'; bp = 'blueprint-altawhed.json' }
  sheikh   = @{ port = 9401; theme = 'sheikh_altawhed';  bp = 'blueprint-sheikh.json' }
  gamal    = @{ port = 9404; theme = 'gmalalmarakby';    bp = 'blueprint-gamal.json' }
  baraem   = @{ port = 9402; theme = 'baraem-altawhed';  bp = 'blueprint-baraem.json' }
  baraem74 = @{ port = 9403; theme = 'baraem-altawhed';  bp = 'blueprint-baraem-php74.json' }
}
$s = $map[$Site]
$root = Split-Path $PSScriptRoot -Parent
Set-Location $root
# A short temp folder avoids "no space"/long-path errors of the Playground CLI on Windows.
$tmp = Join-Path $env:USERPROFILE ("AppData\Local\Temp\pg-" + $s.port)
New-Item -ItemType Directory -Force $tmp | Out-Null
$env:TEMP = $tmp; $env:TMP = $tmp
Write-Host ("http://127.0.0.1:" + $s.port + "/wp-admin/")
# As released: a theme built over the base is joined to it first. After an edit, run the same line again: the open site takes it.
python tools/build.py $s.theme ".build/$($s.theme)"
if ($LASTEXITCODE) { exit 1 }
npx @wp-playground/cli@3.1.68 server --port=$($s.port) --blueprint="./dev/$($s.bp)" --mount="./.build/$($s.theme):/wordpress/wp-content/themes/$($s.theme)"
