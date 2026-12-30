#!/usr/bin/env bash
# Site Manager. (C) 2026 Abo Arken. GNU General Public License version 2 or later; see LICENSE.txt
# Installs a Joomla test site with Site Manager and starts it on PHP's built-in server.
#
#   tests/Integration/setup.sh <joomla version> <work folder>
#
# Database (MySQL or MariaDB) from the environment:
#   SM_DB_HOST (default 127.0.0.1; a socket path also works), SM_DB_USER (root), SM_DB_PASS (root), SM_DB_NAME (sm_test)
# Other settings: SM_PORT (8080), SM_JOOMLA_ZIP (a package already downloaded; skips the download)
#
# Writes <work folder>/env with what the tests need (address, tokens, database).
set -euo pipefail

VERSION="$1"; WORK="$(mkdir -p "$2" && cd "$2" && pwd)"
HERE="$(cd "$(dirname "$0")" && pwd)"; REPO="$(cd "$HERE/../.." && pwd)"
DB_HOST="${SM_DB_HOST:-127.0.0.1}"; DB_USER="${SM_DB_USER:-root}"; DB_PASS="${SM_DB_PASS:-root}"; DB_NAME="${SM_DB_NAME:-sm_test}"; PORT="${SM_PORT:-8080}"
SITE="$WORK/site/public_html"

if [[ "$DB_HOST" == /* ]]; then MYSQL=(mysql --socket="$DB_HOST" -u"$DB_USER"); else MYSQL=(mysql -h"${DB_HOST%%:*}" -P"$( [[ "$DB_HOST" == *:* ]] && echo "${DB_HOST##*:}" || echo 3306)" -u"$DB_USER"); fi
[[ -n "$DB_PASS" ]] && MYSQL+=(-p"$DB_PASS")

ZIP="${SM_JOOMLA_ZIP:-$WORK/joomla-$VERSION.zip}"
[[ -f "$ZIP" ]] || curl -fsSL -o "$ZIP" "https://github.com/joomla/joomla-cms/releases/download/$VERSION/Joomla_$VERSION-Stable-Full_Package.zip"

rm -rf "$WORK/site"; mkdir -p "$SITE"; (cd "$SITE" && unzip -q "$ZIP")
"${MYSQL[@]}" -e "DROP DATABASE IF EXISTS \`$DB_NAME\`; CREATE DATABASE \`$DB_NAME\` CHARACTER SET utf8mb4"

(cd "$SITE" && php installation/joomla.php install --site-name="Site Manager test" --admin-user="Admin" --admin-username=admin \
    --admin-password='Admin-Pass-12345' --admin-email=admin@example.com --db-type=mysqli --db-host="$DB_HOST" --db-user="$DB_USER" \
    --db-pass="$DB_PASS" --db-name="$DB_NAME" --db-prefix=jos_ --db-encryption=0 -n)
rm -rf "$SITE/installation"

[[ -f "$REPO/dist/pkg_sitemanager.zip" ]] || (cd "$REPO" && bash build/build.sh)
(cd "$SITE" && php cli/joomla.php extension:install --path="$REPO/dist/pkg_sitemanager.zip" -n)

# Test settings: plain HTTP on this machine, a high rate limit, confirmation by code (the tests confirm themselves)
"${MYSQL[@]}" "$DB_NAME" -e "UPDATE jos_extensions SET params = '{\"allow_http_localhost\":1,\"rate_limit\":100000,\"confirm_mode\":\"code\"}' WHERE element = 'com_sitemanager' AND type = 'component'"

# A second account without any Joomla rights of its own, as the assistant has
(cd "$SITE" && php cli/joomla.php user:add --username=assistant --name="Assistant" --password='Assistant-Pass-12345' --email=assistant@example.com --usergroup=Registered -n) >/dev/null

# PHP's built-in server gives Joomla no usable script path: tell it its own address. After the command-line steps:
# with an address set, Joomla 5.1's command-line tool fails on its own.
sed -i "s#public \$live_site = '';#public \$live_site = 'http://127.0.0.1:$PORT';#" "$SITE/configuration.php"

ADMIN_ID="$("${MYSQL[@]}" "$DB_NAME" -N -e "SELECT id FROM jos_users WHERE username = 'admin'")"
ASSISTANT_ID="$("${MYSQL[@]}" "$DB_NAME" -N -e "SELECT id FROM jos_users WHERE username = 'assistant'")"

{
    echo "SM_URL=http://127.0.0.1:$PORT"
    echo "SM_ROOT=$SITE"
    echo "SM_DB_HOST=$DB_HOST"; echo "SM_DB_USER=$DB_USER"; echo "SM_DB_PASS=$DB_PASS"; echo "SM_DB_NAME=$DB_NAME"
    echo "SM_ADMIN_TOKEN=$(php "$HERE/token.php" "$SITE" "$ADMIN_ID")"
    echo "SM_ASSISTANT_TOKEN=$(php "$HERE/token.php" "$SITE" "$ASSISTANT_ID")"
    echo "SM_ASSISTANT_ID=$ASSISTANT_ID"
    echo "SM_JOOMLA=$VERSION"
} > "$WORK/env"

SM_ROOT="$SITE" PHP_CLI_SERVER_WORKERS=4 nohup php -S "127.0.0.1:$PORT" -t "$SITE" "$HERE/router.php" > "$WORK/server.log" 2>&1 < /dev/null &
echo $! > "$WORK/server.pid"

for _ in $(seq 30); do curl -fs -o /dev/null "http://127.0.0.1:$PORT/administrator/index.php" && break; sleep 1; done
echo "Joomla $VERSION with Site Manager is running on http://127.0.0.1:$PORT (settings in $WORK/env)"
