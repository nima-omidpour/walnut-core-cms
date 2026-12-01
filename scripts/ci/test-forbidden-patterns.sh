#!/usr/bin/env bash
# Self-test for forbidden-patterns.sh: builds throwaway fixtures and checks each rule
# fails on a violation and that clean code passes.

set -u
script_dir="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
checker="$script_dir/forbidden-patterns.sh"
tmp="$(mktemp -d)"
trap 'rm -rf "$tmp"' EXIT

pass=0
fail=0

expect() {
  # $1 label, $2 expected exit code (0 clean, 1 violation), $3 fixture dir
  local out rc
  out=$("$checker" "$3" 2>&1)
  rc=$?
  if [ "$rc" -eq "$2" ]; then
    pass=$((pass + 1))
    echo "ok   - $1"
  else
    fail=$((fail + 1))
    echo "FAIL - $1 (expected exit $2, got $rc)"
    echo "$out" | sed 's/^/       /'
  fi
}

new_case() {
  rm -rf "$tmp/case"
  mkdir -p "$tmp/case/app" "$tmp/case/resources/views" "$tmp/case/resources/admin"
  echo "$tmp/case"
}

case_dir=$(new_case)
printf '<?php\n$x = $request->validated();\n' >"$case_dir/app/Ok.php"
printf '<p>{{ $title }}</p>\n' >"$case_dir/resources/views/ok.blade.php"
expect "clean code passes" 0 "$case_dir"

case_dir=$(new_case)
printf '<div>{!! $request->html !!}</div>\n' >"$case_dir/resources/views/bad.blade.php"
expect "{!! in Blade fails" 1 "$case_dir"

case_dir=$(new_case)
printf 'export const A = () => <div dangerouslySetInnerHTML={{ __html: x }} />;\n' >"$case_dir/resources/admin/Bad.tsx"
expect "dangerouslySetInnerHTML fails" 1 "$case_dir"

case_dir=$(new_case)
printf '<?php\nPost::create($request->all());\n' >"$case_dir/app/Bad.php"
expect '$request->all() fails' 1 "$case_dir"

case_dir=$(new_case)
printf '<?php\nPost::whereRaw("title = $title");\n' >"$case_dir/app/Bad.php"
expect "interpolated whereRaw fails" 1 "$case_dir"

case_dir=$(new_case)
printf '<?php\nPost::whereRaw("title = " . $title);\n' >"$case_dir/app/Bad.php"
expect "concatenated whereRaw fails" 1 "$case_dir"

case_dir=$(new_case)
printf '<?php\nPost::whereRaw("title = ?", [$title]);\n' >"$case_dir/app/Ok.php"
expect "whereRaw with bindings passes" 0 "$case_dir"

echo
echo "$pass passed, $fail failed"
[ "$fail" -eq 0 ]
