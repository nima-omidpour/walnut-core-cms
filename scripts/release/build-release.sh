#!/usr/bin/env bash
# Builds the release zip (task 2.2, docs/08 "CI pipeline" steps 5 and 6).
#
#   scripts/release/build-release.sh <version> [output-dir]
#
# Needs: git, tar, composer, php with ext-zip and ext-sodium, and public/build from `npm run build`.
# Signing is done when RELEASE_SIGNING_KEY is set (see sign.php); set REQUIRE_SIGNATURE=1 to
# fail without it (the tag workflow does).
#
# What goes in the zip: the files tracked by git at HEAD, minus tests, dev tooling, docs and
# front-end sources, plus vendor/ (composer install --no-dev) and public/build. .env, node_modules
# and .git are never in it: the zip is made from `git archive`, not from the working folder.

set -euo pipefail

VERSION="${1:-}"
OUT="${2:-dist}"
ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/../.." && pwd)"
HERE="$ROOT/scripts/release"

fail() { echo "error: $*" >&2; exit 1; }

[[ "$VERSION" =~ ^[0-9]+\.[0-9]+\.[0-9]+(-[0-9A-Za-z.]+)?$ ]] \
    || fail "give a version like 1.2.3 or 1.2.3-rc.1 (no leading v); got '${VERSION}'"

cd "$ROOT"

# The version the app reports (config/walnut.php) must be the version being released.
grep -q "'version' => '${VERSION}'," config/walnut.php \
    || fail "config/walnut.php does not say version '${VERSION}'. Bump it before tagging."

[[ -f public/build/manifest.json ]] || fail "public/build/manifest.json is missing. Run 'npm run build' first."
[[ ! -e public/hot ]] || fail "public/hot exists (Vite dev server running). Stop it and run 'npm run build'."

NAME="walnut-${VERSION}"
STAGE="$(mktemp -d)"
trap 'rm -rf "$STAGE"' EXIT
mkdir -p "$OUT"
OUT="$(cd "$OUT" && pwd)"

echo "==> Exporting tracked files"
git archive --format=tar HEAD | tar -x -C "$STAGE"

echo "==> Removing files that do not belong in a release"
cd "$STAGE"
rm -rf \
    .github .husky tests scripts claude-code-docs resources/admin resources/css resources/js \
    database/factories database/seeders/Demo*.php
rm -f \
    .editorconfig .gitattributes .gitleaks.toml .npmrc .prettierignore .prettierrc.json .env.testing \
    CLAUDE.md eslint.config.js package.json package-lock.json phpstan.neon.dist phpunit.xml pint.json \
    tsconfig.json vite.config.js vitest.config.js

echo "==> composer install --no-dev"
# --no-scripts: package discovery needs a booted app; bootstrap/cache is rebuilt on first request.
composer install --no-dev --optimize-autoloader --classmap-authoritative --prefer-dist \
    --no-interaction --no-progress --no-scripts
rm -f bootstrap/cache/*.php

echo "==> Adding public/build"
cp -R "$ROOT/public/build" public/build

# Folders the app writes to must exist in the zip (git keeps only files).
mkdir -p storage/app/private storage/app/public storage/framework/cache/data \
    storage/framework/sessions storage/framework/views storage/logs bootstrap/cache \
    public/media public/themes

echo "==> Checking the package"
for forbidden in .env .git node_modules tests public/hot storage/app/installed.lock \
    storage/app/install-token.txt storage/app/install.key; do
    [[ ! -e "$forbidden" ]] || fail "$forbidden is in the release"
done
for dev in pestphp phpunit larastan fakerphp mockery nunomaduro/collision laravel/pint laravel/pail \
    laravel/pao laravel/telescope barryvdh/laravel-debugbar spatie/laravel-ignition; do
    [[ ! -e "vendor/$dev" ]] || fail "dev package vendor/$dev is in the release"
done
for required in .htaccess .env.example composer.json artisan public/index.php public/.htaccess public/media/.htaccess \
    vendor/autoload.php public/build/manifest.json resources/security/common-passwords.txt \
    themes/default/theme.json lang/fa.json lang/fa/validation.php extensions/modules/.gitkeep extensions/themes/.gitkeep; do
    [[ -e "$required" ]] || fail "$required is missing from the release"
done
# A site's own code never ships with the core (ADR 0018).
if find extensions -mindepth 2 ! -name .gitkeep | grep -q .; then
    fail "extensions/ must ship empty"
fi
# Nothing a visitor must not read may hold secrets: log and storage folders ship empty.
if find storage -type f ! -name .gitignore | grep -q .; then
    fail "storage contains files other than .gitignore placeholders"
fi

echo "==> Zipping"
php "$HERE/zip.php" "$STAGE" "$OUT/${NAME}.zip"

cd "$OUT"
sha256sum "${NAME}.zip" > "${NAME}.zip.sha256"
echo "==> SHA-256: $(cut -d' ' -f1 "${NAME}.zip.sha256")"

if [[ -n "${RELEASE_SIGNING_KEY:-}" ]]; then
    php "$HERE/sign.php" sign "${NAME}.zip" "${NAME}.zip.sig"
    echo "==> Signed: ${NAME}.zip.sig"
elif [[ "${REQUIRE_SIGNATURE:-0}" == "1" ]]; then
    fail "RELEASE_SIGNING_KEY is not set, so the release cannot be signed"
else
    echo "warning: RELEASE_SIGNING_KEY is not set; the zip is NOT signed" >&2
fi

ls -l "$OUT"/"${NAME}".zip*
