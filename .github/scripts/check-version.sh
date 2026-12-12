#!/usr/bin/env bash
# Run from the repo root.
# Confirms the plugin header, FPT_VERSION, readme.txt Stable tag and the newest CHANGELOG entry agree.
# Optional first argument: an expected version (e.g. the release tag without "v").
set -euo pipefail
header=$(grep -m1 -E '^\s*\*\s*Version:' five-point-tools.php | sed -E 's/.*Version:\s*//; s/\s*$//')
const=$(grep -m1 -E "define\(\s*'FPT_VERSION'" five-point-tools.php | sed -E "s/.*'FPT_VERSION',\s*'([^']+)'.*/\1/")
stable=$(grep -m1 -E '^Stable tag:' readme.txt | sed -E 's/^Stable tag:\s*//; s/\s*$//')
changelog=$(grep -m1 -E '^## [0-9]+\.[0-9]+\.[0-9]+' CHANGELOG.md | sed -E 's/^## ([0-9.]+).*/\1/')
echo "Header: $header  FPT_VERSION: $const  readme Stable tag: $stable  CHANGELOG: $changelog${1:+  Expected: $1}"
fail=0
[ "$header" = "$const" ] || { echo "::error file=five-point-tools.php::Version header ($header) and FPT_VERSION ($const) differ"; fail=1; }
[ "$header" = "$stable" ] || { echo "::error file=readme.txt::Stable tag ($stable) doesn't match the plugin version ($header)"; fail=1; }
[ "$header" = "$changelog" ] || { echo "::error file=CHANGELOG.md::Newest CHANGELOG entry ($changelog) doesn't match the plugin version ($header)"; fail=1; }
if [ -n "${1:-}" ] && [ "$header" != "$1" ]; then echo "::error::Plugin version ($header) doesn't match the release tag ($1)"; fail=1; fi
[ $fail -eq 0 ] && echo "Versions match."
exit $fail
