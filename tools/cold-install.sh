#!/usr/bin/env bash
set -euo pipefail

ROOT="$(cd "$(dirname "$0")/.." && pwd)"
TMP="$(mktemp -d "${TMPDIR:-/tmp}/kaly-admin-cold-XXXXXX")"
DEMO_PORT="${DEMO_PORT:-8095}"
CONSUMER_PORT="${CONSUMER_PORT:-8094}"
DEMO_PID=""
CONSUMER_PID=""

LOGS="$TMP/server-logs"
mkdir -p "$LOGS"

cleanup() {
    [ -n "$DEMO_PID" ] && kill "$DEMO_PID" 2>/dev/null || true
    [ -n "$CONSUMER_PID" ] && kill "$CONSUMER_PID" 2>/dev/null || true
    rm -rf "$TMP"
}
trap cleanup EXIT

# Print the PHP server logs and the application logs before the temporary
# tree is removed, so a CI failure shows its cause.
fail() {
    echo "FAIL: $*" >&2
    for log in "$LOGS"/*.log "$TMP"/examples/*/temp/logs/*; do
        [ -s "$log" ] || continue
        echo "--- $log" >&2
        tail -n 80 "$log" >&2
    done
    exit 1
}

wait_for() {
    local url="$1"
    local status=""
    for _ in $(seq 1 100); do
        status="$(curl -s -o "$LOGS/response.log" -w '%{http_code}' "$url" 2>/dev/null || true)"
        case "$status" in
            2??|3??) return 0 ;;
            000) ;;
            *) fail "server answered $status: $url" ;;
        esac
        sleep 0.2
    done
    fail "server did not answer: $url"
}

echo "Copying the checkout to $TMP"
# Copy what a fresh clone would contain (tracked files plus uncommitted ones),
# not the working directory: an empty or ignored local directory must not make
# the check pass where CI fails.
(cd "$ROOT" && git ls-files --cached --others --exclude-standard -z) \
    | rsync -a --from0 --files-from=- "$ROOT/" "$TMP/"

cd "$TMP"

echo "Installing the demo workspace (the demo is an example and uses its autoload-dev)"
composer update --no-interaction --no-progress --prefer-dist >/dev/null

echo "Publishing production assets"
APP_DEBUG=false APP_ASSETS_VERSION=cold-verify php examples/demo/bin/publish-assets.php >/dev/null
[ -f examples/demo/public/assets/.version ] || fail 'asset publication did not write .version'
VERSION="$(cat examples/demo/public/assets/.version)"
[ -n "$VERSION" ] || fail 'asset publication wrote an empty version'

php -S "127.0.0.1:${DEMO_PORT}" -t examples/demo/public examples/demo/public/index.php >"$LOGS/demo.log" 2>&1 &
DEMO_PID=$!
wait_for "http://127.0.0.1:${DEMO_PORT}/"
[ "$(curl -s -o /dev/null -w '%{http_code}' "http://127.0.0.1:${DEMO_PORT}/admin")" = '303' ] || fail 'demo admin did not redirect anonymous users'
[ "$(curl -s -o /dev/null -w '%{http_code}' "http://127.0.0.1:${DEMO_PORT}/assets/${VERSION}/admin/admin.css")" = '200' ] || fail 'published admin asset is not served'
kill "$DEMO_PID" 2>/dev/null || true
DEMO_PID=""

echo "Installing the external consumer without development dependencies"
cd examples/external-consumer
rm -rf vendor composer.lock
composer install --no-dev --no-interaction --no-progress --prefer-dist >/dev/null
[ -d vendor/lekoala/kaly-admin ] || fail 'external consumer did not install kaly-admin'
[ ! -d vendor/lekoala/kaly-tests ] || fail 'kaly-tests leaked into the consumer install'
[ ! -d vendor/lekoala/kaly-db ] || fail 'kaly-db leaked into the consumer install'
[ ! -d vendor/carthage-software/mago ] || fail 'Mago leaked into the consumer install'

php -S "127.0.0.1:${CONSUMER_PORT}" -t public public/index.php >"$LOGS/consumer.log" 2>&1 &
CONSUMER_PID=$!
wait_for "http://127.0.0.1:${CONSUMER_PORT}/admin/items"
[ "$(curl -s -o /dev/null -w '%{http_code}' "http://127.0.0.1:${CONSUMER_PORT}/admin/items")" = '200' ] || fail 'consumer admin did not render'
curl -fsS "http://127.0.0.1:${CONSUMER_PORT}/admin/items/data" | grep -q 'item-1' || fail 'consumer data endpoint did not return its fixture row'
kill "$CONSUMER_PID" 2>/dev/null || true
CONSUMER_PID=""

echo "Cold install and external consumer checks passed"
