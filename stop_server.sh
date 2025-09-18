#!/bin/bash
set -e

echo "🛑 Deteniendo servidor de gestión de proveedores..."

pkill -f "php -S .*:8091" 2>/dev/null || true

if ! pgrep -f "php -S .*:8091" >/dev/null; then
  echo "✅ Servidor detenido"
else
  echo "❌ Aún corriendo, forzando..."
  pkill -9 -f "php -S .*:8091" || true
  sleep 1
  if ! pgrep -f "php -S .*:8091" >/dev/null; then
    echo "✅ Detenido"
  else
    echo "❌ No se pudo detener"
    exit 1
  fi
fi
