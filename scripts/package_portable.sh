#!/usr/bin/env bash
set -euo pipefail

# Package a portable bundle of the local-simple app plus DB dump.

ROOT_DIR="$(cd "$(dirname "$0")/.." && pwd)"
DIST_DIR="$ROOT_DIR/dist/local-simple-portable"
APP_DIR="$ROOT_DIR/local-simple"
CFG_DIR="$ROOT_DIR/config"
DB_DIR="$ROOT_DIR/database"

echo "📦 Building portable bundle at: $DIST_DIR"
rm -rf "$DIST_DIR"
mkdir -p "$DIST_DIR" "$DIST_DIR/local-simple" "$DIST_DIR/config" "$DIST_DIR/database" "$DIST_DIR/macos"

# Copy app files preserving structure
cp -a "$APP_DIR/index.php" "$DIST_DIR/local-simple/index.php"

# Copy config and provide .env example
cp -a "$CFG_DIR/database.php" "$DIST_DIR/config/database.php"
if [ -f "$ROOT_DIR/.env" ]; then
  cp -a "$ROOT_DIR/.env" "$DIST_DIR/.env"
fi
if [ -f "$ROOT_DIR/.env.example" ]; then
  cp -a "$ROOT_DIR/.env.example" "$DIST_DIR/.env.example"
fi

# Copy schema and create dump
cp -a "$DB_DIR/schema.sql" "$DIST_DIR/database/schema.sql"
DUMP_PATH="$DIST_DIR/database/dump.sql"

echo "🗄️  Creating DB dump to $DUMP_PATH"
source "$ROOT_DIR/scripts/read_env.sh" 2>/dev/null || true
DB_HOST="${DB_HOST:-${DB_HOSTNAME:-127.0.0.1}}"
DB_PORT="${DB_PORT:-3306}"
DB_USER="${DB_USERNAME:-${DB_USER:-root}}"
DB_PASS="${DB_PASSWORD:-}"
DB_NAME="${DB_DATABASE:-}"

if command -v mysqldump >/dev/null 2>&1 && [ -n "$DB_NAME" ]; then
  set +e
  if [ -n "$DB_PASS" ]; then
    mysqldump -h "$DB_HOST" -P "$DB_PORT" -u "$DB_USER" -p"$DB_PASS" "$DB_NAME" > "$DUMP_PATH"
  else
    mysqldump -h "$DB_HOST" -P "$DB_PORT" -u "$DB_USER" "$DB_NAME" > "$DUMP_PATH"
  fi
  DUMP_RC=$?
  set -e
  if [ $DUMP_RC -ne 0 ]; then
    echo "⚠️  Could not create DB dump (mysqldump exit $DUMP_RC). Continue with schema only."
    rm -f "$DUMP_PATH" || true
  else
    echo "✅ DB dump created."
  fi
else
  echo "⚠️  mysqldump not found or DB_DATABASE not set. Skipping dump, only schema.sql will be included."
fi

# Create macOS double-click launchers
cat > "$DIST_DIR/Start Server.command" <<'EOS'
#!/usr/bin/env bash
cd "$(dirname "$0")"
PHP_BIN="$(command -v php || true)"
if [ -z "$PHP_BIN" ]; then
  if [ -x "/opt/homebrew/bin/php" ]; then PHP_BIN="/opt/homebrew/bin/php"; fi
fi
if [ -z "$PHP_BIN" ]; then
  osascript -e 'display alert "PHP no encontrado" message "Instala PHP (brew install php)" as critical'
  exit 1
fi
nohup "$PHP_BIN" -S 0.0.0.0:8091 -t local-simple > server.log 2>&1 &
sleep 1
open "http://localhost:8091/index.php"
EOS
chmod +x "$DIST_DIR/Start Server.command"

# Also provide a zero-install launcher using SQLite
cat > "$DIST_DIR/Start (sin instalar nada).command" <<'EOS'
#!/usr/bin/env bash
set -e
cd "$(dirname "$0")"
if [ ! -f .env ]; then
  cat > .env <<'EOF'
APP_ENV=local
APP_DEBUG=true
DB_DRIVER=sqlite
DB_SQLITE_PATH=${PWD}/data/app.sqlite
EOF
fi
mkdir -p data
PHP_BIN="$(command -v php || true)"
if [ -z "$PHP_BIN" ]; then
  if [ -x "/opt/homebrew/bin/php" ]; then PHP_BIN="/opt/homebrew/bin/php"; fi
  if [ -x "/usr/local/bin/php" ]; then PHP_BIN="/usr/local/bin/php"; fi
fi
if [ -z "$PHP_BIN" ]; then
  osascript -e 'display alert "PHP no encontrado" message "Instala PHP (brew install php)" as critical'
  exit 1
fi
open "http://localhost:8091/index.php" || true
exec "$PHP_BIN" -S 0.0.0.0:8091 -t local-simple
EOS
chmod +x "$DIST_DIR/Start (sin instalar nada).command"

cat > "$DIST_DIR/Stop Server.command" <<'EOS'
#!/usr/bin/env bash
pkill -f "php -S .*:8091" 2>/dev/null || true
exit 0
EOS
chmod +x "$DIST_DIR/Stop Server.command"

cat > "$DIST_DIR/Import DB.command" <<'EOS'
#!/usr/bin/env bash
cd "$(dirname "$0")"
# Locate mysql client (supports Homebrew default locations)
find_mysql() {
  if command -v mysql >/dev/null 2>&1; then echo "$(command -v mysql)"; return; fi
  for p in \
    "/usr/local/opt/mysql-client/bin/mysql" \
    "/opt/homebrew/opt/mysql-client/bin/mysql" \
    "/usr/local/bin/mysql" \
  "/opt/homebrew/bin/mysql" \
  "/Applications/MAMP/Library/bin/mysql" \
  "/Applications/XAMPP/xamppfiles/bin/mysql"; do
    [ -x "$p" ] && { echo "$p"; return; }
  done
  echo ""
}

MYSQL_BIN="$(find_mysql)"
if [ -z "$MYSQL_BIN" ]; then
  MSG="No se encontró el cliente MySQL.\n\nInstalación con Homebrew (elige UNA):\n\nIntel macOS (Catalina):\n  brew install mysql-client\n  echo 'export PATH=\"/usr/local/opt/mysql-client/bin:$PATH\"' >> ~/.zprofile\n  source ~/.zprofile\n\nApple Silicon:\n  brew install mysql-client\n  echo 'export PATH=\"/opt/homebrew/opt/mysql-client/bin:$PATH\"' >> ~/.zprofile\n  source ~/.zprofile\n\nLuego vuelve a ejecutar este script."
  osascript -e "display alert \"MySQL cliente no encontrado\" message \"$MSG\" as critical"
  exit 1
fi

echo "Usando MySQL en: $MYSQL_BIN"
source ./.env 2>/dev/null || true
DB_HOST="${DB_HOST:-127.0.0.1}"
DB_PORT="${DB_PORT:-3306}"
DB_USER="${DB_USERNAME:-root}"
DB_PASS="${DB_PASSWORD:-}"
DB_NAME="${DB_DATABASE:-}"
SQL_FILE="database/dump.sql"

# Prompt helpers (AppleScript dialogs)
prompt_text() {
  /usr/bin/osascript <<AS
set resp to text returned of (display dialog "$1" default answer "$2" buttons {"OK"} default button "OK")
return resp
AS
}
prompt_secret() {
  /usr/bin/osascript <<AS
set resp to text returned of (display dialog "$1" default answer "" with hidden answer buttons {"OK"} default button "OK")
return resp
AS
}

# Ask for missing values
if [ -z "$DB_NAME" ]; then
  DB_NAME="$(prompt_text "Nombre de la base de datos (DB_DATABASE):" "")"
fi
if [ -z "$DB_USER" ]; then
  DB_USER="$(prompt_text "Usuario de la base de datos (DB_USERNAME):" "root")"
fi
if [ -z "$DB_PASS" ]; then
  DB_PASS="$(prompt_secret "Contraseña de $DB_USER (puede estar vacía):")"
fi

if [ ! -f "$SQL_FILE" ]; then
  osascript -e 'display alert "dump.sql no existe" message "Ejecuta el empaquetado nuevamente o ajusta la ruta" as critical'
  exit 1
fi
if [ -z "$DB_NAME" ]; then
  osascript -e 'display alert "DB_DATABASE no definido" message "Edita .env con credenciales" as critical'
  exit 1
fi
if [ -n "$DB_PASS" ]; then PASS_OPT="-p$DB_PASS"; else PASS_OPT=""; fi
"$MYSQL_BIN" -h "$DB_HOST" -P "$DB_PORT" -u "$DB_USER" $PASS_OPT -e "CREATE DATABASE IF NOT EXISTS \`$DB_NAME\` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;" || true
"$MYSQL_BIN" -h "$DB_HOST" -P "$DB_PORT" -u "$DB_USER" $PASS_OPT "$DB_NAME" < "$SQL_FILE"
if [ $? -eq 0 ]; then osascript -e 'display notification "Importación completa" with title "Base de datos"'; fi
EOS
chmod +x "$DIST_DIR/Import DB.command"

# Pure-PHP importer (no mysql CLI required)
cat > "$DIST_DIR/import_via_php.php" <<'EOS'
<?php
// Simple SQL importer using PDO (no external mysql client). Auto-crea la DB si no existe.
error_reporting(E_ALL & ~E_NOTICE & ~E_DEPRECATED);
ini_set('display_errors', '1');

function read_env($path){ if (file_exists($path)) { foreach (file($path, FILE_IGNORE_NEW_LINES|FILE_SKIP_EMPTY_LINES) as $line){ $t=trim($line); if($t===''||$t[0]==='#') continue; [$k,$v]=array_map('trim', array_pad(explode('=', $line, 2),2,'')); if($k!==''){ $v=trim($v, " \t\n\r\0\x0B\"'" ); putenv("$k=$v"); $_ENV[$k]=$v; } } } }
read_env(__DIR__.'/.env');

$host = getenv('DB_HOST') ?: '127.0.0.1';
$port = getenv('DB_PORT') ?: '3306';
$db   = getenv('DB_DATABASE') ?: '';
$user = getenv('DB_USERNAME') ?: 'root';
$pass = getenv('DB_PASSWORD') ?: '';
$charset = getenv('DB_CHARSET') ?: 'utf8mb4';

function pdo_connect_no_db($host,$port,$user,$pass,$charset){
  $dsn = "mysql:host={$host};port={$port};charset={$charset}";
  return new PDO($dsn, $user, $pass, [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC, PDO::ATTR_EMULATE_PREPARES=>false]);
}
function pdo_connect_db($host,$port,$db,$user,$pass,$charset){
  $dsn = "mysql:host={$host};port={$port};dbname={$db};charset={$charset}";
  return new PDO($dsn, $user, $pass, [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC, PDO::ATTR_EMULATE_PREPARES=>false]);
}

try {
  try { $pdo = pdo_connect_db($host,$port,$db,$user,$pass,$charset); }
  catch (PDOException $e) {
    if (strpos($e->getMessage(), 'Unknown database') !== false || $e->getCode() == '1049') {
      $pdo0 = pdo_connect_no_db($host,$port,$user,$pass,$charset);
      $dbq = str_replace('`','',$db);
      $pdo0->exec("CREATE DATABASE IF NOT EXISTS `{$dbq}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
      $pdo = pdo_connect_db($host,$port,$db,$user,$pass,$charset);
    } else { throw $e; }
  }
} catch (Throwable $e) {
  fwrite(STDERR, "DB error: ".$e->getMessage()."\n");
  exit(2);
}

$sqlFile = __DIR__ . '/database/dump.sql';
if (!file_exists($sqlFile)) { $sqlFile = __DIR__ . '/database/schema.sql'; }
if (!file_exists($sqlFile)) { fwrite(STDERR, "No se encontró dump.sql ni schema.sql\n"); exit(3); }

echo "Importando: $sqlFile\n";
$fh = fopen($sqlFile, 'r');
$buffer = '';
while (!feof($fh)) {
  $line = fgets($fh);
  if ($line === false) break;
  $trim = trim($line);
  if ($trim === '' || strpos($trim, '--') === 0) continue;
  if (strpos($trim, '/*') === 0) {
    if (substr($trim, -2) === '*/') continue;
    while (!feof($fh)) { $l = fgets($fh); if ($l !== false && strpos(trim($l), '*/') !== false) break; }
    continue;
  }
  if (stripos($trim, 'DELIMITER ') === 0) continue;
  if (preg_match('/^\\s*!\\d+.*$/', $trim)) continue;

  $buffer .= $line;
  if (substr(rtrim($line), -1) === ';') {
    $stmt = trim($buffer);
    $buffer = '';
    if ($stmt !== '') {
      try { $pdo->exec($stmt); }
      catch (Throwable $e) { fwrite(STDERR, "WARN: ".$e->getMessage()."\n"); }
    }
  }
}
$stmt = trim($buffer);
if ($stmt !== '') { try { $pdo->exec($stmt); } catch (Throwable $e) { fwrite(STDERR, "WARN: ".$e->getMessage()."\n"); } }

echo "Importación finalizada.\n";
EOS

cat > "$DIST_DIR/Import via PHP.command" <<'EOS'
#!/usr/bin/env bash
cd "$(dirname "$0")"
PHP_BIN="$(command -v php || true)"
if [ -z "$PHP_BIN" ]; then
  if [ -x "/opt/homebrew/bin/php" ]; then PHP_BIN="/opt/homebrew/bin/php"; fi
  if [ -x "/usr/local/bin/php" ]; then PHP_BIN="/usr/local/bin/php"; fi
fi
if [ -z "$PHP_BIN" ]; then
  osascript -e 'display alert "PHP no encontrado" message "Instala PHP (brew install php)" as critical'
  exit 1
fi
"$PHP_BIN" import_via_php.php && osascript -e 'display notification "Importación completada (PHP)" with title "Base de datos"'
EOS
chmod +x "$DIST_DIR/Import via PHP.command"

# LaunchAgent for keep-alive on login
cat > "$DIST_DIR/macos/com.local-simple.phpserver.plist" <<'EOS'
<?xml version="1.0" encoding="UTF-8"?>
<!DOCTYPE plist PUBLIC "-//Apple//DTD PLIST 1.0//EN" "http://www.apple.com/DTDs/PropertyList-1.0.dtd">
<plist version="1.0">
<dict>
  <key>Label</key><string>com.local-simple.phpserver</string>
  <key>ProgramArguments</key>
  <array>
    <string>/bin/bash</string>
    <string>-lc</string>
  <string>php -S 0.0.0.0:8091 -t "$HOME/Library/Application Support/local-simple/local-simple"</string>
  </array>
  <key>RunAtLoad</key><true/>
  <key>KeepAlive</key><true/>
  <key>StandardOutPath</key><string>$HOME/Library/Logs/local-simple-phpserver.log</string>
  <key>StandardErrorPath</key><string>$HOME/Library/Logs/local-simple-phpserver.log</string>
</dict>
</plist>
EOS

cat > "$DIST_DIR/Install as LaunchAgent.command" <<'EOS'
#!/usr/bin/env bash
set -e
cd "$(dirname "$0")"
TARGET_DIR="$HOME/Library/Application Support/local-simple"
mkdir -p "$TARGET_DIR"
cp -a local-simple "$TARGET_DIR/"
cp -a config "$TARGET_DIR/"
cp -a database "$TARGET_DIR/"
mkdir -p "$HOME/Library/LaunchAgents"
cp -a macos/com.local-simple.phpserver.plist "$HOME/Library/LaunchAgents/"
launchctl unload "$HOME/Library/LaunchAgents/com.local-simple.phpserver.plist" 2>/dev/null || true
launchctl load -w "$HOME/Library/LaunchAgents/com.local-simple.phpserver.plist"
open "http://localhost:8091/index.php"
EOS
chmod +x "$DIST_DIR/Install as LaunchAgent.command"

# README
cat > "$DIST_DIR/README_PORTABLE.md" <<'EOS'
# Local Simple - Portable

Contenido:
- index.php (app)
- database.php (config DB mediante .env)
- .env.example (plantilla)
- database/schema.sql y database/dump.sql (si se pudo generar)
- Start Server.command / Stop Server.command (doble click en macOS)
- Start (sin instalar nada).command (usa SQLite en archivo, sin instalar MySQL)
- Import DB.command (importar dump.sql con MySQL CLI)
- macos/com.local-simple.phpserver.plist + Install as LaunchAgent.command (auto-arranque en login)

Uso rápido (macOS):
1) Edita .env (copia de .env.example) con tus credenciales MySQL.
2) Doble click a "Start Server.command" y abre http://localhost:8091/index.php
3) (Opcional) Doble click a "Import DB.command" para importar database/dump.sql en tu MySQL.

Sin instalar nada (recomendado para probar):
- Doble click a "Start (sin instalar nada).command". Esto crea un archivo SQLite local y arranca el servidor. No requiere MySQL.

Mantener siempre levantado:
- Doble click a "Install as LaunchAgent.command" para instalar un servicio de usuario que inicia el servidor al iniciar sesión y lo mantiene activo (launchd).
EOS

echo "✅ Portable bundle ready at: $DIST_DIR"
