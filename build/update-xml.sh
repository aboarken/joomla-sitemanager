#!/usr/bin/env bash
# Site Manager. (C) 2026 Abo Arken. GNU General Public License version 2 or later; see LICENSE.txt
# Writes dist/update.xml, the Joomla update server file of a release: Joomla reads it from
# https://github.com/<repository>/releases/latest/download/update.xml (see <updateservers> in src/pkg_sitemanager.xml)
# and offers the update in System > Update > Extensions.
# Usage: build/update-xml.sh <version> <package zip> [repository, default aboarken/joomla-sitemanager]
set -euo pipefail
VERSION="$1"
ZIP="$2"
REPO="${3:-aboarken/joomla-sitemanager}"
ROOT="$(cd "$(dirname "$0")/.." && pwd)"
PHP_MIN="$(sed -n "s/.*minimumPhp *= *'\([0-9.]*\)'.*/\1/p" "$ROOT/src/script.php")"
JOOMLA_MAJOR="$(sed -n "s/.*minimumJoomla *= *'\([0-9]*\)\..*/\1/p" "$ROOT/src/script.php")"
mkdir -p "$ROOT/dist"
cat > "$ROOT/dist/update.xml" <<XML
<?xml version="1.0" encoding="UTF-8"?>
<updates>
	<update>
		<name>Site Manager</name>
		<description>Site Manager $VERSION</description>
		<element>pkg_sitemanager</element>
		<type>package</type>
		<client>site</client>
		<version>$VERSION</version>
		<infourl title="Site Manager $VERSION">https://github.com/$REPO/releases/tag/v$VERSION</infourl>
		<downloads>
			<downloadurl type="full" format="zip">https://github.com/$REPO/releases/download/v$VERSION/pkg_sitemanager-$VERSION.zip</downloadurl>
		</downloads>
		<sha256>$(sha256sum "$ZIP" | cut -d' ' -f1)</sha256>
		<sha512>$(sha512sum "$ZIP" | cut -d' ' -f1)</sha512>
		<tags>
			<tag>stable</tag>
		</tags>
		<maintainer>Abo Arken</maintainer>
		<maintainerurl>https://github.com/$REPO</maintainerurl>
		<targetplatform name="joomla" version="(4\.4\.(1[3-9]|[2-9][0-9])|5\.(1\.([4-9]|[1-9][0-9])|[2-9]|[1-9][0-9])|6\.[0-9]+)" />
		<php_minimum>$PHP_MIN</php_minimum>
	</update>
</updates>
XML
echo "Wrote $ROOT/dist/update.xml for $VERSION"
