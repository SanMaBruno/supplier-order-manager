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
