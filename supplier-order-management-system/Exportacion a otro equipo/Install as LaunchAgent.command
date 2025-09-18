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
