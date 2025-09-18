#!/usr/bin/env bash
pkill -f "php -S .*:8091" 2>/dev/null || true
exit 0
