#!/usr/bin/env bash
set -euo pipefail

# Build a Windows-friendly portable bundle with zero-install (SQLite) and MySQL options.

ROOT_DIR="$(cd "$(dirname "$0")/.." && pwd)"
DIST_DIR="$ROOT_DIR/dist/windows-portable"

echo "📦 Building Windows portable bundle at: $DIST_DIR"
rm -rf "$DIST_DIR"
mkdir -p "$DIST_DIR"

# Copy app files
cp -a "$ROOT_DIR/public" "$DIST_DIR/public"
cp -a "$ROOT_DIR/config" "$DIST_DIR/config"
cp -a "$ROOT_DIR/database" "$DIST_DIR/database"
cp -a "$ROOT_DIR/vendor" "$DIST_DIR/vendor" || true
cp -a "$ROOT_DIR/composer.json" "$DIST_DIR/" || true
cp -a "$ROOT_DIR/composer.lock" "$DIST_DIR/" || true

# Env templates
if [ -f "$ROOT_DIR/.env" ]; then cp -a "$ROOT_DIR/.env" "$DIST_DIR/.env"; fi
if [ -f "$ROOT_DIR/.env.example" ]; then cp -a "$ROOT_DIR/.env.example" "$DIST_DIR/.env.example"; fi

# Add PHP importer (no mysql client required)
cat > "$DIST_DIR/import_via_php.php" <<'EOS'
<?php
error_reporting(E_ALL & ~E_NOTICE & ~E_DEPRECATED);
ini_set('display_errors', '1');

function read_env($path){ if (file_exists($path)) { foreach (file($path, FILE_IGNORE_NEW_LINES|FILE_SKIP_EMPTY_LINES) as $line){ $t=trim($line); if($t===''||$t[0]==='#') continue; $parts=explode('=', $line, 2); $k=trim($parts[0]); $v=isset($parts[1])?trim($parts[1]):''; if($k!==''){ $v=trim($v, " \t\n\r\0\x0B\"'" ); putenv("$k=$v"); $_ENV[$k]=$v; } } } }
read_env(__DIR__.'/.env');

$driver = getenv('DB_DRIVER') ?: 'mysql';
if ($driver === 'sqlite') {
  $path = getenv('DB_SQLITE_PATH');
  if (!$path) { $path = __DIR__ . DIRECTORY_SEPARATOR . 'data' . DIRECTORY_SEPARATOR . 'app.sqlite'; }
  $dir = dirname($path); if (!is_dir($dir)) { @mkdir($dir, 0777, true); }
  $pdo = new PDO('sqlite:'.$path, null, null, [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
} else {
  $host = getenv('DB_HOST') ?: '127.0.0.1';
  $port = getenv('DB_PORT') ?: '3306';
  $db   = getenv('DB_DATABASE') ?: '';
  $user = getenv('DB_USERNAME') ?: 'root';
  $pass = getenv('DB_PASSWORD') ?: '';
  $charset = getenv('DB_CHARSET') ?: 'utf8mb4';
  $dsn0 = "mysql:host={$host};port={$port};charset={$charset}";
  $dsn  = "mysql:host={$host};port={$port};dbname={$db};charset={$charset}";
  try { $pdo = new PDO($dsn, $user, $pass, [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]); }
  catch (PDOException $e) {
    if (strpos($e->getMessage(),'Unknown database')!==false || $e->getCode()==='1049') {
      $pdo0 = new PDO($dsn0, $user, $pass, [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
      $dbq = str_replace('`','',$db);
      $pdo0->exec("CREATE DATABASE IF NOT EXISTS `{$dbq}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
      $pdo = new PDO($dsn, $user, $pass, [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
    } else { throw $e; }
  }
}

$sqlFile = __DIR__ . '/database/dump.sql';
if (!file_exists($sqlFile)) { $sqlFile = __DIR__ . '/database/schema.sql'; }
if (!file_exists($sqlFile)) { fwrite(STDERR, "No se encontró dump.sql ni schema.sql\n"); exit(3); }

echo "Importando: $sqlFile\n";
$fh = fopen($sqlFile, 'r'); $buffer = '';
while (!feof($fh)) {
  $line = fgets($fh); if ($line === false) break; $trim = trim($line);
  if ($trim==='' || strpos($trim,'--')===0) continue;
  if (strpos($trim,'/*')===0) { if (substr($trim,-2)==='*/') continue; while (!feof($fh)) { $l=fgets($fh); if ($l!==false && strpos(trim($l),'*/')!==false) break; } continue; }
  if (stripos($trim,'DELIMITER ')===0) continue; if (preg_match('/^\s*!\d+.*$/',$trim)) continue;
  $buffer .= $line; if (substr(rtrim($line), -1) === ';') { $stmt = trim($buffer); $buffer=''; if ($stmt!=='') { try { $pdo->exec($stmt); } catch (Throwable $e) { fwrite(STDERR, "WARN: ".$e->getMessage()."\n"); } } }
}
$stmt = trim($buffer); if ($stmt!=='') { try { $pdo->exec($stmt); } catch (Throwable $e) { fwrite(STDERR, "WARN: ".$e->getMessage()."\n"); } }
echo "Importación finalizada.\n";
EOS

# Windows launcher (MySQL env expected)
cat > "$DIST_DIR/Start-Server-Windows.bat" <<'EOS'
@echo off
setlocal enableextensions enabledelayedexpansion
cd /d "%~dp0"

REM Find PHP: local portable, or system PATH
set "PHP_BIN=%~dp0php\php.exe"
if not exist "%PHP_BIN%" (
  for %%I in (php.exe) do set "PHP_BIN=%%~$PATH:I"
)
if not exist "%PHP_BIN%" (
  echo PHP no encontrado. Descargando PHP portable...
  powershell -NoProfile -ExecutionPolicy Bypass -File "%~dp0download-php.ps1" || goto :phpfail
  if not exist "%~dp0php\php.exe" goto :phpfail
  set "PHP_BIN=%~dp0php\php.exe"
)

start "" http://localhost:8091/index.php
"%PHP_BIN%" -S 127.0.0.1:8091 -t public
exit /b 0

:phpfail
echo No se pudo preparar PHP. Instala PHP manualmente y vuelve a intentar.
pause
exit /b 1
EOS

# Windows launcher (zero install, SQLite by default)
cat > "$DIST_DIR/Start-Windows-(sin-instalar-nada).bat" <<'EOS'
@echo off
setlocal enableextensions enabledelayedexpansion
cd /d "%~dp0"

if not exist ".env" (
  > ".env" echo APP_ENV=local
  >>".env" echo APP_DEBUG=true
  >>".env" echo DB_DRIVER=sqlite
)
if not exist "data" mkdir "data"

set "PHP_BIN=%~dp0php\php.exe"
if not exist "%PHP_BIN%" (
  for %%I in (php.exe) do set "PHP_BIN=%%~$PATH:I"
)
if not exist "%PHP_BIN%" (
  echo PHP no encontrado. Descargando PHP portable...
  powershell -NoProfile -ExecutionPolicy Bypass -File "%~dp0download-php.ps1" || goto :phpfail
  if not exist "%~dp0php\php.exe" goto :phpfail
  set "PHP_BIN=%~dp0php\php.exe"
)

start "" http://localhost:8091/index.php
"%PHP_BIN%" -S 127.0.0.1:8091 -t public
exit /b 0

:phpfail
echo No se pudo preparar PHP. Descarga manual desde https://windows.php.net/ y extrae en la carpeta 'php'.
pause
exit /b 1
EOS

# Windows importer using PHP (works for SQLite or MySQL)
cat > "$DIST_DIR/Import-DB-Windows.bat" <<'EOS'
@echo off
setlocal enableextensions enabledelayedexpansion
cd /d "%~dp0"

set "PHP_BIN=%~dp0php\php.exe"
if not exist "%PHP_BIN%" (
  for %%I in (php.exe) do set "PHP_BIN=%%~$PATH:I"
)
if not exist "%PHP_BIN%" (
  echo PHP no encontrado. Ejecuta "Start-Windows-(sin-instalar-nada).bat" primero para descargarlo.
  pause
  exit /b 1
)
"%PHP_BIN%" import_via_php.php
if %ERRORLEVEL% EQU 0 (
  echo Importacion completada.
) else (
  echo Hubo errores durante la importacion.
)
pause
EOS

# PowerShell helper to download portable PHP x64 zip
cat > "$DIST_DIR/download-php.ps1" <<'EOS'
Param()
$ErrorActionPreference = 'Stop'
Set-StrictMode -Version Latest

$destDir = Join-Path $PSScriptRoot 'php'
if (-not (Test-Path $destDir)) { New-Item -ItemType Directory -Path $destDir | Out-Null }

# Try a couple of stable versions (update if needed)
$candidates = @(
  'https://windows.php.net/downloads/releases/php-8.3.9-nts-Win32-vs16-x64.zip',
  'https://windows.php.net/downloads/releases/php-8.2.21-nts-Win32-vs16-x64.zip'
)

$zipPath = Join-Path $destDir 'php.zip'
foreach ($url in $candidates) {
  try {
    Write-Host "Descargando PHP desde $url ..."
    Invoke-WebRequest -Uri $url -OutFile $zipPath -UseBasicParsing
    break
  } catch {
    Remove-Item -Force -ErrorAction SilentlyContinue $zipPath
  }
}
if (-not (Test-Path $zipPath)) {
  Write-Host 'No se pudo descargar PHP automáticamente. Descarga manual desde https://windows.php.net/'
  exit 1
}

Add-Type -AssemblyName System.IO.Compression.FileSystem
[System.IO.Compression.ZipFile]::ExtractToDirectory($zipPath, $destDir)
Remove-Item $zipPath

# Move into a flat php\ structure if a versioned folder was created
$subdirs = Get-ChildItem -Directory $destDir | Where-Object { $_.Name -match '^php-' }
if ($subdirs.Count -gt 0) {
  $src = $subdirs[0].FullName
  Get-ChildItem -Path $src -Recurse | Move-Item -Destination $destDir -Force
  Remove-Item -Recurse -Force $src
}

Write-Host 'Configurando php.ini ...'
$ini = Join-Path $destDir 'php.ini'
@(
  'extension_dir="ext"',
  'extension=pdo_sqlite',
  'extension=sqlite3',
  'date.timezone=UTC',
  'error_reporting=E_ALL & ~E_DEPRECATED & ~E_NOTICE',
  'display_errors=On'
) | Set-Content -Encoding ASCII $ini

Write-Host 'PHP portable listo.'
EOS

# README for Windows users
cat > "$DIST_DIR/README_WINDOWS.md" <<'EOS'
# Paquete portable (Windows)

Contenido principal:
- public/, config/, database/, vendor/
- Start-Windows-(sin-instalar-nada).bat → crea .env (SQLite) y arranca el servidor
- Start-Server-Windows.bat → arranca usando tu .env (MySQL o SQLite)
- Import-DB-Windows.bat → importa database/dump.sql (o schema.sql) usando PHP
- download-php.ps1 → descarga PHP portable si no está instalado

Uso recomendado (cero instalación):
1. Doble click: Start-Windows-(sin-instalar-nada).bat
2. Se abrirá el navegador en http://localhost:8091/index.php

Importar datos:
- Si tienes dump.sql en database/, ejecuta Import-DB-Windows.bat
- Si usas SQLite, no necesitas MySQL. El archivo se crea en data\app.sqlite

Para usar MySQL/MariaDB:
1. Edita .env (ver .env.example) y coloca DB_DRIVER=mysql y tus credenciales.
2. Ejecuta Start-Server-Windows.bat
3. (Opcional) Ejecuta Import-DB-Windows.bat para cargar dump.sql
EOS

echo "✅ Windows portable bundle ready at: $DIST_DIR"

# Also create a zip archive for easy transfer
ZIP_PATH="$ROOT_DIR/dist/windows-portable.zip"
rm -f "$ZIP_PATH" 2>/dev/null || true
( cd "$DIST_DIR/.." && zip -r -q "$(basename "$ZIP_PATH")" "$(basename "$DIST_DIR")" ) && echo "🗜️  Zipped at: $ZIP_PATH"

# Optionally bundle a local PHP if present for offline use
if [ -d "$ROOT_DIR/tools/php" ]; then
  echo "➕ Adding local PHP portable from tools/php" 
  rm -rf "$DIST_DIR/php" || true
  cp -a "$ROOT_DIR/tools/php" "$DIST_DIR/php"
  if [ ! -f "$DIST_DIR/php/php.ini" ]; then
    cat > "$DIST_DIR/php/php.ini" <<'EOPHP'
extension_dir="ext"
extension=pdo_sqlite
extension=sqlite3
date.timezone=UTC
error_reporting=E_ALL & ~E_DEPRECATED & ~E_NOTICE
display_errors=On
EOPHP
  fi
  ( cd "$DIST_DIR/.." && zip -r -q "$(basename "$ZIP_PATH")" "$(basename "$DIST_DIR")" ) && echo "🗜️  Updated zip with bundled PHP."
fi
