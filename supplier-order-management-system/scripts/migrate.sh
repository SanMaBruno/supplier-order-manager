#!/bin/bash
set -e

SCRIPT_DIR="$(cd "$(dirname "$0")" && pwd)"
PROJECT_DIR="$(cd "$SCRIPT_DIR/.." && pwd)"
cd "$PROJECT_DIR"

if [ ! -f .env ]; then
  echo "❌ Falta .env. Copia .env.example a .env y edítalo con tus credenciales."
  exit 1
fi

source <(grep -v '^#' .env | sed -E 's/(.*)=/export \1=/')

MYSQL_BIN="mysql"
if ! command -v $MYSQL_BIN >/dev/null 2>&1; then
  echo "❌ MySQL client no encontrado. Instala con Homebrew: brew install mysql-client"
  exit 1
fi

echo "📦 Creando base de datos si no existe: $DB_DATABASE"
$MYSQL_BIN -h "$DB_HOST" -P "$DB_PORT" -u "$DB_USERNAME" -p"$DB_PASSWORD" -e "CREATE DATABASE IF NOT EXISTS \`$DB_DATABASE\` CHARACTER SET $DB_CHARSET COLLATE $DB_COLLATION;"

echo "📜 Ejecutando schema.sql..."
$MYSQL_BIN -h "$DB_HOST" -P "$DB_PORT" -u "$DB_USERNAME" -p"$DB_PASSWORD" "$DB_DATABASE" < database/schema.sql

echo "✅ Migración completada"
