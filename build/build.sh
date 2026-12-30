#!/usr/bin/env bash
# Site Manager. (C) 2026 Abo Arken. GNU General Public License version 2 or later; see LICENSE.txt
# Builds dist/pkg_sitemanager.zip from src/. Usage: build/build.sh
set -euo pipefail
ROOT="$(cd "$(dirname "$0")/.." && pwd)"
OUT="$ROOT/dist"
TMP="$(mktemp -d)"
trap 'rm -rf "$TMP"' EXIT
mkdir -p "$OUT" "$TMP/pkg/packages"
for ext in com_sitemanager plg_webservices_sitemanager plg_system_sitemanager plg_privacy_sitemanager; do
  (cd "$ROOT/src/packages/$ext" && zip -qrX "$TMP/pkg/packages/$ext.zip" . -x '*.DS_Store')
done
cp "$ROOT/src/pkg_sitemanager.xml" "$ROOT/src/script.php" "$TMP/pkg/"
cp -r "$ROOT/src/language" "$TMP/pkg/"
cp "$ROOT/LICENSE" "$TMP/pkg/LICENSE.txt"
rm -f "$OUT/pkg_sitemanager.zip"
(cd "$TMP/pkg" && zip -qrX "$OUT/pkg_sitemanager.zip" .)
echo "Built $OUT/pkg_sitemanager.zip ($(du -h "$OUT/pkg_sitemanager.zip" | cut -f1))"
