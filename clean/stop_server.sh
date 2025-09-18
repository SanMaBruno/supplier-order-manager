#!/usr/bin/env bash
set -euo pipefail
PORT=${PORT:-8110}
# Intentar matar PHP embebido en ese puerto
pids=$(lsof -t -iTCP:${PORT} -sTCP:LISTEN || true)
if [ -n "${pids}" ]; then
  echo "Matando procesos en puerto ${PORT}: ${pids}"
  kill ${pids} || true
else
  echo "No hay procesos escuchando en ${PORT}"
fi
