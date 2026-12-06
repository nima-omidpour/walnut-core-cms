#!/usr/bin/env bash
# Performance harness wrapper (task 2.4). Uses its own SQLite file and storage folder, so the
# development database, cache and installer state are never touched. See perf.php.
#
#   scripts/perf/run.sh seed | measure [--cold] | dump <uri> | ttfb
#   PAGE_CACHE=true scripts/perf/run.sh measure    with the guest page cache on

set -euo pipefail

ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/../.." && pwd)"
HERE="$ROOT/scripts/perf"
DB="${WALNUT_PERF_DB:-/tmp/walnut-perf.sqlite}"

export DB_CONNECTION=sqlite DB_DATABASE="$DB" CACHE_STORE=database QUEUE_CONNECTION=sync \
    PAGE_CACHE_ENABLED="${PAGE_CACHE:-false}"

cd "$ROOT"

case "${1:-measure}" in
    seed)
        rm -f "$DB" && touch "$DB"
        SESSION_DRIVER=array php "$HERE/perf.php" seed
        ;;
    measure | dump)
        SESSION_DRIVER=array php "$HERE/perf.php" "$@"
        ;;
    ttfb)
        storage=/tmp/walnut-perf-storage
        rm -rf "$storage"
        mkdir -p "$storage/app" "$storage/logs" "$storage/framework/cache/data" "$storage/framework/cache/pages" \
            "$storage/framework/sessions" "$storage/framework/views"
        touch "$storage/app/installed.lock"
        export WALNUT_ROOT="$ROOT" WALNUT_PERF_STORAGE="$storage" SESSION_DRIVER=database APP_ENV=production \
            APP_DEBUG=false APP_URL=http://127.0.0.1:8099 LOG_LEVEL=error
        opcache=""
        php -m | grep -qi opcache && opcache="-d opcache.enable_cli=1 -d opcache.validate_timestamps=0"
        (cd "$ROOT/public" && exec php $opcache -S 127.0.0.1:8099 "$HERE/router.php" >/tmp/walnut-perf-server.log 2>&1) &
        server=$!
        trap 'kill $server 2>/dev/null' EXIT
        sleep 1
        php -r '(new PDO("sqlite:'"$DB"'"))->exec("delete from cache");'
        printf "%-24s %5s %9s %9s\n" URL code first_ms median_ms
        for url in / /blog "/blog?page=50" /blog/post-9991 /page-10005 /category/cat-7 /tag/tag-33 /author/2 \
            /archive/1405 "/search?q=test" /no-such-page; do
            first=$(curl -s -o /dev/null -w '%{time_starttransfer}' "http://127.0.0.1:8099$url")
            code=$(curl -s -o /dev/null -w '%{http_code}' "http://127.0.0.1:8099$url")
            median=$(for _ in 1 2 3 4 5 6 7; do
                curl -s -o /dev/null -w '%{time_starttransfer}\n' "http://127.0.0.1:8099$url"
            done | sort -n | sed -n 4p)
            awk -v u="$url" -v c="$code" -v f="$first" -v m="$median" \
                'BEGIN { printf "%-24s %5s %9.1f %9.1f\n", u, c, f * 1000, m * 1000 }'
        done
        ;;
    *)
        echo "usage: scripts/perf/run.sh seed | measure [--cold] | dump <uri> | ttfb" >&2
        exit 2
        ;;
esac
