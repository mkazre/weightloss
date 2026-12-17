# Builds an upload-ready zip for hosts without Git/SSH (DirectAdmin, shared hosting).
#
#   powershell -ExecutionPolicy Bypass -File build-release.ps1
#
# Output: release\weightloss-release-<date>.zip containing
#   weightloss\      -> the application (app, vendor, writable skeleton) — NOT web-accessible
#   public_html\    -> the public web files (index.php points at ..\weightloss)
# Upload the zip to /domains/<your-domain>/ and extract it there.
# Never contains: .env, the local SQLite database, logs, sessions, uploaded photos, tests.

$ErrorActionPreference = 'Stop'
$root  = $PSScriptRoot
$stamp = Get-Date -Format 'yyyy-MM-dd-HHmm'
$stage = Join-Path $env:TEMP "weightloss-build-$stamp"
$app   = Join-Path $stage 'weightloss'
$web   = Join-Path $stage 'public_html'
$out   = Join-Path $root "release\weightloss-release-$stamp.zip"

Write-Host "Staging in $stage"
New-Item -ItemType Directory -Force $app, $web, (Join-Path $root 'release') | Out-Null

# 1. Application code
foreach ($item in 'app', 'composer.json', 'composer.lock', 'preload.php', 'spark', 'LICENSE', 'env.production.example') {
    Copy-Item (Join-Path $root $item) $app -Recurse -Force
}

# 2. Production dependencies only (no phpunit/faker)
Push-Location $app
composer install --no-dev --optimize-autoloader --no-interaction --quiet
if ($LASTEXITCODE -ne 0) { Pop-Location; throw 'composer install failed' }
Pop-Location

# 3. Empty writable/ skeleton (server keeps its own sessions, logs and cache)
foreach ($d in 'cache', 'logs', 'session', 'uploads', 'debugbar') {
    $p = Join-Path $app "writable\$d"
    New-Item -ItemType Directory -Force $p | Out-Null
    Set-Content (Join-Path $p 'index.html') '<!DOCTYPE html><html><head><title>403 Forbidden</title></head><body><p>Directory access is forbidden.</p></body></html>' -Encoding ascii
}
Copy-Item (Join-Path $root 'writable\index.html') (Join-Path $app 'writable') -Force
Set-Content (Join-Path $app '.htaccess') "Require all denied" -Encoding ascii

# 4. Fresh encryption key in the template (only used on first install)
$bytes = New-Object byte[] 32
[System.Security.Cryptography.RandomNumberGenerator]::Create().GetBytes($bytes)
$key  = 'hex2bin:' + (($bytes | ForEach-Object { $_.ToString('x2') }) -join '')
$tpl  = Join-Path $app 'env.production.example'
$noBom = New-Object System.Text.UTF8Encoding($false)   # BOMs before <?php break headers/sessions
[IO.File]::WriteAllText($tpl, ([IO.File]::ReadAllText($tpl) -replace '(?m)^encryption\.key =.*$', "encryption.key = $key"), $noBom)

# 5. Public web files (skip uploaded photos/SDS — only the folder placeholders ship)
Get-ChildItem (Join-Path $root 'public') -Force | Where-Object { $_.Name -ne 'uploads' } |
    ForEach-Object { Copy-Item $_.FullName $web -Recurse -Force }
foreach ($d in 'products', 'sds') {
    $p = Join-Path $web "uploads\$d"
    New-Item -ItemType Directory -Force $p | Out-Null
    Copy-Item (Join-Path $root "public\uploads\$d\index.html") $p -Force
}

# index.php: the app lives one level up in ..\weightloss
$idx = Join-Path $web 'index.php'
$src = [IO.File]::ReadAllText($idx)
if ($src -notmatch "FCPATH \. '\.\./app/Config/Paths\.php'") { throw 'Unexpected public/index.php — path patch not applied' }
[IO.File]::WriteAllText($idx, $src.Replace("FCPATH . '../app/Config/Paths.php'", "FCPATH . '../weightloss/app/Config/Paths.php'"), $noBom)

# 6. Zip (Windows tar writes standard zip with forward slashes, keeps .htaccess)
# (built in TEMP first: OneDrive can flag project folders read-only for tar)
$tmpZip = "$stage.zip"
& "$env:WINDIR\System32\tar.exe" -a -c -f $tmpZip -C $stage weightloss public_html
if ($LASTEXITCODE -ne 0) { throw 'zip failed' }

Copy-Item $tmpZip $out -Force
Remove-Item $stage, $tmpZip -Recurse -Force

$mb = [math]::Round((Get-Item $out).Length / 1MB, 1)
Write-Host "Built $out ($mb MB)" -ForegroundColor Green
