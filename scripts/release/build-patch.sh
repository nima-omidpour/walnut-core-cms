#!/usr/bin/env bash
# Builds a patch zip: only the files that changed since the version a server runs, laid out
# like the release, to extract over the installed site (docs/13, "Updating to a new version",
# way C). It stands in for the in-app updater (task 3.9) until that exists.
#
#   bash scripts/release/build-patch.sh [from-ref] [output-dir]
#
# from-ref: the commit the server runs; default is the git tag `live`. After the patch is on the
# server, move the tag:  git tag -f live HEAD && git push -f origin live
#
# What goes in the zip: changed files tracked by git (minus what a release never ships), the
# whole public/build when the admin's or the site's front-end sources changed (built here with
# `npm run build`), vendor/composer always (the class map) and the whole vendor/ when
# composer.json or composer.lock changed. A note
# with the file list and the one cron command to run goes to storage/app/patches/ in the zip and
# next to it in the output folder. Deleted files cannot travel in a zip: the cron command
# removes them.

set -euo pipefail

FROM="${1:-live}"
OUT="${2:-dist}"
ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/../.." && pwd)"
HERE="$ROOT/scripts/release"

# The host that runs the cron command (see claude-code-docs/docs/goldencg-oneoff-commands.md).
APP_DIR="${APP_DIR:-/home/goldecf/walnut}"
PHP_BIN="${PHP_BIN:-/opt/alt/php83/usr/bin/php}"

fail() { echo "error: $*" >&2; exit 1; }

cd "$ROOT"

git rev-parse --verify --quiet "${FROM}^{commit}" >/dev/null \
    || fail "'${FROM}' is not a commit or tag. Give the commit the server runs, or create the tag: git tag live <commit>"
[[ -z "$(git status --porcelain --untracked-files=no)" ]] \
    || fail "there are uncommitted changes. Commit them first: the patch is made from HEAD."

FROM_SHA="$(git rev-parse --short "${FROM}^{commit}")"
TO_SHA="$(git rev-parse --short HEAD)"
[[ "$FROM_SHA" != "$TO_SHA" ]] || fail "nothing to do: ${FROM} is HEAD"

# Paths a release never ships (build-release.sh removes the same).
never_ships() {
    case "$1" in
        .claude/*|.codex/*|.cursor/*|.vscode/*|.idea/*) return 0 ;;
        .github/*|.husky/*|tests/*|scripts/*|claude-code-docs/*|resources/admin/*|resources/css/*|resources/js/*) return 0 ;;
        database/factories/*|database/seeders/Demo*.php) return 0 ;;
        .editorconfig|.gitattributes|.gitignore|.gitleaks.toml|.npmrc|.prettierignore|.prettierrc.json|.env.testing) return 0 ;;
        CLAUDE.md|README.md|eslint.config.js|package.json|package-lock.json|phpstan.neon.dist|phpunit.xml|pint.json) return 0 ;;
        tsconfig.json|vite.config.js|vitest.config.js|composer.lock) return 0 ;;
        extensions/*) return 0 ;;
    esac
    return 1
}

CHANGED=()
while IFS= read -r path; do
    never_ships "$path" || CHANGED+=("$path")
done < <(git diff --name-only --diff-filter=ACMRT "$FROM" HEAD)

DELETED=()
while IFS= read -r path; do
    never_ships "$path" || DELETED+=("$path")
done < <(git diff --name-only --diff-filter=D "$FROM" HEAD; git diff --name-status --diff-filter=R "$FROM" HEAD | cut -f2)

NEEDS_BUILD=0
git diff --quiet "$FROM" HEAD -- resources/admin resources/css resources/js package.json package-lock.json vite.config.js || NEEDS_BUILD=1
NEEDS_VENDOR=0
git diff --quiet "$FROM" HEAD -- composer.json composer.lock || NEEDS_VENDOR=1
HAS_MIGRATIONS=0
git diff --quiet --diff-filter=A "$FROM" HEAD -- database/migrations || HAS_MIGRATIONS=1

[[ ${#CHANGED[@]} -gt 0 || ${#DELETED[@]} -gt 0 || $NEEDS_BUILD -eq 1 || $NEEDS_VENDOR -eq 1 ]] \
    || fail "nothing a server needs changed since ${FROM} (only docs, tests or tooling)"

NAME="walnut-patch-${FROM_SHA}-${TO_SHA}"
STAGE="$(mktemp -d)"
FULL="$(mktemp -d)"
trap 'rm -rf "$STAGE" "$FULL"' EXIT
mkdir -p "$OUT"
OUT="$(cd "$OUT" && pwd)"

# The whole release is staged first, as build-release.sh does: the release's class map is
# authoritative (composer --classmap-authoritative), so a new or removed PHP class only loads
# with a fresh vendor/composer, and that is made from every file.
echo "==> Staging HEAD like a release"
git archive --format=tar HEAD | tar -x -C "$FULL"
(
    cd "$FULL"
    rm -rf .github .husky tests scripts claude-code-docs resources/admin resources/css resources/js \
        database/factories database/seeders/Demo*.php
    composer install --no-dev --optimize-autoloader --classmap-authoritative --prefer-dist \
        --no-interaction --no-progress --no-scripts >/dev/null 2>&1
)
[[ -f "$FULL/vendor/composer/autoload_classmap.php" ]] || fail "composer install failed"

echo "==> ${#CHANGED[@]} changed file(s), ${#DELETED[@]} deleted, since ${FROM} (${FROM_SHA})"
for path in "${CHANGED[@]}"; do
    mkdir -p "$STAGE/$(dirname "$path")"
    cp -p "$FULL/$path" "$STAGE/$path"
done

mkdir -p "$STAGE/vendor"
if [[ $NEEDS_VENDOR -eq 1 ]]; then
    echo "==> Dependencies changed: the whole vendor/"
    cp -R "$FULL/vendor/." "$STAGE/vendor/"
else
    cp -R "$FULL/vendor/composer" "$STAGE/vendor/composer"
    cp -p "$FULL/vendor/autoload.php" "$STAGE/vendor/autoload.php"
fi

if [[ $NEEDS_BUILD -eq 1 ]]; then
    [[ ! -e public/hot ]] || fail "public/hot exists (Vite dev server running). Move it aside, then run this again."
    command -v npm >/dev/null || fail "the front end changed and npm is not available (source ~/.nvm/nvm.sh)"
    echo "==> Front end changed: npm run build"
    npm run build >/dev/null
    mkdir -p "$STAGE/public"
    cp -R public/build "$STAGE/public/build"
fi

# A patch must never carry these.
for forbidden in .env .git node_modules tests public/hot storage/app/installed.lock; do
    [[ ! -e "$STAGE/$forbidden" ]] || fail "$forbidden is in the patch"
done

# One cron command does the rest: remove deleted files, migrate, clear the caches.
CMD="cd ${APP_DIR} && ("
if [[ ${#DELETED[@]} -gt 0 ]]; then
    CMD+="rm -f"
    for path in "${DELETED[@]}"; do CMD+=" '${path}'"; done
    CMD+=" && "
fi
CMD+="${PHP_BIN} artisan migrate --force && ${PHP_BIN} artisan cache:clear && ${PHP_BIN} artisan view:clear && ${PHP_BIN} artisan config:clear && ${PHP_BIN} artisan route:clear && ${PHP_BIN} artisan page-cache:clear) >> storage/logs/oneoff.log 2>&1"

NOTE="$OUT/${NAME}.txt"
{
    echo "Walnut patch ${FROM_SHA} -> ${TO_SHA}"
    echo "Made $(date -u +%Y-%m-%dT%H:%MZ) from $(git log -1 --format=%s HEAD)"
    echo
    echo "1. Backups -> Back up now (and download it)."
    echo "2. Upload ${NAME}.zip into walnut/ and extract it there with \"Merge and overwrite\"."
    echo "3. Run this once as a one-off cron job, read storage/logs/oneoff.log, then delete the job and the log:"
    echo
    echo "${CMD}"
    echo
    echo "4. Delete the uploaded zip. Sign in as a lower role once to check."
    echo "5. On the computer: git tag -f live ${TO_SHA} && git push -f origin live"
    echo
    [[ $HAS_MIGRATIONS -eq 1 ]] && echo "This patch adds database migrations." && echo
    [[ $NEEDS_BUILD -eq 1 ]] && echo "Includes the whole public/build (front end changed)." && echo
    [[ $NEEDS_VENDOR -eq 1 ]] && echo "Includes the whole vendor/ (dependencies changed)." && echo
    echo "Changed files (${#CHANGED[@]}):"
    printf '  %s\n' "${CHANGED[@]}"
    if [[ ${#DELETED[@]} -gt 0 ]]; then
        echo
        echo "Deleted files, removed by the cron command (${#DELETED[@]}):"
        printf '  %s\n' "${DELETED[@]}"
    fi
} > "$NOTE"

mkdir -p "$STAGE/storage/app/patches"
cp "$NOTE" "$STAGE/storage/app/patches/${NAME}.txt"

echo "==> Zipping"
php "$HERE/zip.php" "$STAGE" "$OUT/${NAME}.zip"

echo
cat "$NOTE"
echo
ls -l "$OUT/${NAME}.zip"
