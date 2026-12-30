#!/usr/bin/env bash
# Site Manager. (C) 2026 Abo Arken. GNU General Public License version 2 or later; see LICENSE.txt
# Prints the package version and checks that every manifest, the MCP server and the changelog agree.
# Usage: build/version.sh [expected-version]
set -euo pipefail
ROOT="$(cd "$(dirname "$0")/.." && pwd)"
v() { sed -n 's#.*<version>\(.*\)</version>.*#\1#p' "$1" | head -1; }
VERSION="$(v "$ROOT/src/pkg_sitemanager.xml")"
fail=0
check() { if [ "$2" != "$VERSION" ]; then echo "Version mismatch: $1 has '$2', package has '$VERSION'" >&2; fail=1; fi; }
for f in src/packages/com_sitemanager/sitemanager.xml src/packages/plg_webservices_sitemanager/sitemanager.xml src/packages/plg_system_sitemanager/sitemanager.xml src/packages/plg_privacy_sitemanager/sitemanager.xml; do
  check "$f" "$(v "$ROOT/$f")"
done
check "McpServer::SERVER_VERSION" "$(sed -n "s/.*SERVER_VERSION = '\(.*\)';.*/\1/p" "$ROOT/src/packages/com_sitemanager/administrator/src/Service/Mcp/McpServer.php")"
check "joomla.asset.json" "$(sed -n 's/.*"version": "\(.*\)".*/\1/p' "$ROOT/src/packages/com_sitemanager/media/joomla.asset.json" | head -1)"
grep -q "^## \[$VERSION\]" "$ROOT/CHANGELOG.md" || { echo "CHANGELOG.md has no section for $VERSION" >&2; fail=1; }
for d in mysql postgresql; do
  [ -f "$ROOT/src/packages/com_sitemanager/administrator/sql/$d/updates/$VERSION.sql" ] || { echo "Missing sql/$d/updates/$VERSION.sql" >&2; fail=1; }
done
if [ $# -ge 1 ] && [ "$1" != "$VERSION" ]; then echo "Expected version '$1', package has '$VERSION'" >&2; fail=1; fi
[ $fail -eq 0 ] || exit 1
echo "$VERSION"
