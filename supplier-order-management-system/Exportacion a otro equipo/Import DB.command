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
