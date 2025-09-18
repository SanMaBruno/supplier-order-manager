#!/usr/bin/env bash
set -euo pipefail
cd "$(dirname "$0")"
PORT=${PORT:-8110}
php -S localhost:${PORT} -t .
