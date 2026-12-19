#!/usr/bin/env bash
# build-zip.sh [out-dir]: the plugin zip exactly as it ships to wordpress.org, from the last commit,
# without the files listed in .distignore. Test this zip, not the working copy.
set -euo pipefail
cd "$(dirname "$0")/.."
OUT=${1:-$PWD/dist}; V=$(sed -n 's/^ \* Version: *//p' accessible-restaurant-menus.php)
[ -z "$(git status --porcelain)" ] || { echo "commit first: the zip is built from HEAD" >&2; exit 1; }
T=$(mktemp -d); trap 'rm -rf "$T"' EXIT; mkdir -p "$T/accessible-restaurant-menus" "$OUT"
git archive HEAD | tar -x -C "$T/accessible-restaurant-menus"
( cd "$T/accessible-restaurant-menus" && grep -v '^#' .distignore | grep -v '^$' | while read -r p; do rm -rf $p; done; rm -f .distignore )
( cd "$T" && rm -f "$OUT/accessible-restaurant-menus-$V.zip" && zip -qr "$OUT/accessible-restaurant-menus-$V.zip" accessible-restaurant-menus )
echo "$OUT/accessible-restaurant-menus-$V.zip"
