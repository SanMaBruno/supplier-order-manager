#!/usr/bin/env bash
# Simple .env reader for bash scripts
ENV_FILE="$(cd "$(dirname "$0")/.." && pwd)/.env"
if [ -f "$ENV_FILE" ]; then
  while IFS='=' read -r key value; do
    [[ "$key" =~ ^#.*$ ]] && continue
    [ -z "$key" ] && continue
    key="${key// /}"
    value="${value%\r}"
    value="${value%\n}"
    value="${value%"\n"}"
    value="${value%"\r"}"
    value="${value%\n}"; value="${value%\r}"
    value="${value#\"}"; value="${value%\"}"
    export "$key"="$value"
  done < "$ENV_FILE"
fi
