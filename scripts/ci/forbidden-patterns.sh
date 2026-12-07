#!/usr/bin/env bash
# Fails when code contains a pattern forbidden by docs/07-seo-performance-security.md.
#
# Usage: scripts/ci/forbidden-patterns.sh [root]
#   root  directory to scan (default: repository root). The self-test points this at fixtures.
#
# Rules:
#   1. `{!!` in Blade views outside scripts/ci/blade-raw-allowlist.txt
#   2. dangerouslySetInnerHTML in admin code
#   3. $request->all() anywhere in app code
#   4. variable interpolation inside *Raw( / DB::unprepared( calls

set -u

script_dir="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
root="${1:-$(cd "$script_dir/../.." && pwd)}"
allowlist="$script_dir/blade-raw-allowlist.txt"
cd "$root" || exit 2

failures=0

report() {
  # $1 rule name, $2 grep output
  if [ -n "$2" ]; then
    echo "FORBIDDEN: $1"
    echo "$2" | sed 's/^/  /'
    failures=$((failures + 1))
  fi
}

existing() {
  # Print only the directories that exist, so grep never errors on a missing folder.
  for dir in "$@"; do [ -d "$dir" ] && echo "$dir"; done
}

# 1. Raw Blade output. Only paths listed in the allow-list may use {!! !!}.
blade_dirs=$(existing resources/views themes extensions app)
hits=""
if [ -n "$blade_dirs" ]; then
  # shellcheck disable=SC2086
  hits=$(grep -rnF --include='*.blade.php' '{!!' $blade_dirs 2>/dev/null || true)
fi
if [ -n "$hits" ] && [ -f "$allowlist" ]; then
  while IFS= read -r allowed; do
    case "$allowed" in '' | \#*) continue ;; esac
    hits=$(echo "$hits" | grep -vF "$allowed:" || true)
  done <"$allowlist"
fi
report "'{!!' in Blade outside the allow-list (use {{ }} or the sanitiser)" "$hits"

# 2. dangerouslySetInnerHTML (the lint fixture and its test intentionally contain it).
js_dirs=$(existing resources/admin resources/js)
hits=""
if [ -n "$js_dirs" ]; then
  # shellcheck disable=SC2086
  hits=$(grep -rn --include='*.ts' --include='*.tsx' --include='*.js' --include='*.jsx' \
    'dangerouslySetInnerHTML' $js_dirs 2>/dev/null |
    grep -v 'resources/admin/lint-fixtures/' | grep -v 'resources/admin/lint/' || true)
fi
report "dangerouslySetInnerHTML in admin code" "$hits"

# 3. $request->all() (never mass-assign request input).
php_dirs=$(existing app routes themes extensions database)
hits=""
if [ -n "$php_dirs" ]; then
  # shellcheck disable=SC2086
  hits=$(grep -rnE --include='*.php' '\$request->all\(\)' $php_dirs 2>/dev/null || true)
fi
report '$request->all() (use validated(), only() or a Data class)' "$hits"

# 4. Interpolation inside raw SQL calls: first argument is a double-quoted string containing $,
#    starts with a variable, or is a string concatenated with something.
hits=""
if [ -n "$php_dirs" ]; then
  # shellcheck disable=SC2086
  hits=$(grep -rnE --include='*.php' \
    "(Raw|DB::raw|DB::unprepared|DB::statement|DB::select)\(\s*(\"[^\"]*[\$]|[\$]|'[^']*'\s*\.|\"[^\"]*\"\s*\.)" \
    $php_dirs 2>/dev/null || true)
fi
report "variable interpolation or concatenation inside a raw SQL call (use bindings)" "$hits"

if [ "$failures" -gt 0 ]; then
  echo
  echo "$failures forbidden pattern rule(s) violated."
  exit 1
fi

echo "No forbidden patterns found."
