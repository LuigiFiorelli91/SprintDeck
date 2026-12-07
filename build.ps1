param(
    [ValidateSet('production', 'test')]
    [string]$Env = 'production',
    [string]$BasePath = '/app/sprintdeck/'
)

$ErrorActionPreference = 'Stop'

$RootDir = Split-Path -Parent $MyInvocation.MyCommand.Path
$Version = (Get-Content (Join-Path $RootDir 'VERSION') -Raw).Trim()
$DistDir = Join-Path $RootDir 'dist'
$StageDir = Join-Path $DistDir '_stage'
$ArchiveName = "sprintdeck-$Env-v$Version.tar.gz"

Write-Host "==> Building SprintDeck v$Version ($Env)"

# 1. Clean dist/
if (Test-Path $DistDir) {
    Remove-Item -Path $DistDir -Recurse -Force
}
New-Item -ItemType Directory -Force -Path (Join-Path $StageDir 'backend') | Out-Null
New-Item -ItemType Directory -Force -Path (Join-Path $StageDir 'frontend') | Out-Null
New-Item -ItemType Directory -Force -Path (Join-Path $StageDir 'migrations') | Out-Null

# 2. Build Frontend
Write-Host "==> Building Frontend ($Env, base=$BasePath)..."
Push-Location (Join-Path $RootDir 'frontend')
$prevBase = $env:VITE_BASE_PATH
$env:VITE_BASE_PATH = $BasePath
try {
    & npm.cmd run build -- --mode $Env
    if ($LASTEXITCODE -ne 0) { throw "Frontend build failed with exit code $LASTEXITCODE" }
} finally {
    $env:VITE_BASE_PATH = $prevBase
    Pop-Location
}

# 3. Prepare Backend (excluding config.json, tests, logs)
Write-Host "==> Preparing Backend..."
$StageBackend = Join-Path $StageDir 'backend'
Copy-Item -Path (Join-Path $RootDir 'backend\bin') -Destination $StageBackend -Recurse -Force
Copy-Item -Path (Join-Path $RootDir 'backend\public') -Destination $StageBackend -Recurse -Force
Copy-Item -Path (Join-Path $RootDir 'backend\src') -Destination $StageBackend -Recurse -Force
New-Item -ItemType Directory -Force -Path (Join-Path $StageBackend 'config') | Out-Null
New-Item -ItemType Directory -Force -Path (Join-Path $StageBackend 'logs') | Out-Null
Copy-Item -Path (Join-Path $RootDir 'backend\config\config.template.json') -Destination (Join-Path $StageBackend 'config\config.template.json') -Force
Copy-Item -Path (Join-Path $RootDir 'backend\composer.json') -Destination $StageBackend -Force
Copy-Item -Path (Join-Path $RootDir 'backend\composer.lock') -Destination $StageBackend -Force
& composer --working-dir=$StageBackend install --no-dev --optimize-autoloader --no-interaction --prefer-dist
if ($LASTEXITCODE -ne 0) { throw "Composer production install failed with exit code $LASTEXITCODE" }

# 4. Copy Frontend build, migrations, VERSION, changelog.json
Copy-Item -Path (Join-Path $RootDir 'frontend\dist\*') -Destination (Join-Path $StageDir 'frontend') -Recurse -Force
Copy-Item -Path (Join-Path $RootDir 'migrations\*') -Destination (Join-Path $StageDir 'migrations') -Recurse -Force
Copy-Item -Path (Join-Path $RootDir 'VERSION') -Destination $StageDir -Force
Copy-Item -Path (Join-Path $RootDir 'changelog.json') -Destination $StageDir -Force

# 5. Create compressed archive and remove all loose files in dist/
Write-Host "==> Creating archive dist/$ArchiveName..."
$ArchivePath = Join-Path $DistDir $ArchiveName
& tar.exe -czf $ArchivePath -C $StageDir .
if ($LASTEXITCODE -ne 0) { throw "Archive creation failed with exit code $LASTEXITCODE" }
Remove-Item -Path $StageDir -Recurse -Force

# 6. Copy self-contained installer into dist/
Copy-Item -Path (Join-Path $RootDir 'scripts\install.sh') -Destination (Join-Path $DistDir 'install.sh') -Force

Write-Host "==> Build complete! Contents of dist/:"
Get-ChildItem -Path $DistDir | Format-Table Name, Length
