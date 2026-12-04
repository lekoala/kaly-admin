#!/usr/bin/env bash
set -euo pipefail

ROOT="$(cd "$(dirname "$0")/../.." && pwd)"
PORT="${PORT:-8096}"
LOG="${TMPDIR:-/tmp}/kaly-admin-browser-server.log"

php -S "127.0.0.1:${PORT}" -t "$ROOT/examples/demo/public" "$ROOT/examples/demo/public/router.php" >"$LOG" 2>&1 &
SERVER_PID=$!
trap 'kill "$SERVER_PID" 2>/dev/null || true' EXIT

for _ in $(seq 1 50); do
    if curl -fsS "http://127.0.0.1:${PORT}/login" >/dev/null 2>&1; then
        break
    fi
    sleep 0.2
done

BASE_URL="http://127.0.0.1:${PORT}" node "$ROOT/tools/browser/check.mjs"
