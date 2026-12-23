#!/usr/bin/env bash
# Run against the packaged plugin in an isolated SQLite WordPress site.
set -euo pipefail
cd "$(dirname "$0")/.."
temp=$(mktemp -d)
export TP_GCR_TEST_SITE="$temp/WordPress-7.2"
plugins="$TP_GCR_TEST_SITE/wp-content/plugins"
sqlite=d2082798c7371934a3565d692bf7aeb6a20376da
fetch() {
    curl -fsSL --retry 3 "$1" -o "$temp/$2"
    echo "$3  $temp/$2" | sha256sum --check
}
fetch https://codeload.github.com/WordPress/WordPress/zip/refs/tags/7.2 wp.zip 19d91ddf38e04064dbb363a1a525e83ec70ea356c0c5a9fc1f9111a4c5b1dae3
fetch https://github.com/woocommerce/woocommerce/releases/download/11.4.1/woocommerce.zip wc.zip 33059bd2dec09c0574a876d29f2a03f990ab01a778d95acd086d45ff6cad298b
fetch "https://codeload.github.com/WordPress/sqlite-database-integration/zip/$sqlite" sqlite.zip 80ba97789c17353f2079554fbece7dc4c3cd81b092f5192981e08175df0ddcef
unzip -q "$temp/wp.zip" -d "$temp"
unzip -q "$temp/wc.zip" -d "$plugins"
unzip -q "$temp/sqlite.zip" -d "$plugins"
mv "$plugins/sqlite-database-integration-$sqlite" "$plugins/sqlite-database-integration"
cp "$plugins/sqlite-database-integration/db.copy" "$TP_GCR_TEST_SITE/wp-content/db.php"
unzip -q "$1" -d "$plugins"
cat > "$TP_GCR_TEST_SITE/wp-config.php" <<'PHP'
<?php
define( 'DB_NAME', 'tp_gcr' );
define( 'DB_USER', '' );
define( 'DB_PASSWORD', '' );
define( 'DB_HOST', 'localhost' );
define( 'DB_CHARSET', 'utf8mb4' );
define( 'DB_COLLATE', '' );
define( 'WP_HTTP_BLOCK_EXTERNAL', true );
define( 'DISABLE_WP_CRON', true );
define( 'WP_ENVIRONMENT_TYPE', 'local' );
define( 'WP_DEBUG', true );
define( 'WP_DEBUG_DISPLAY', false );
define( 'WP_DEBUG_LOG', true );
define( 'WP_HOME', 'http://example.test' );
define( 'WP_SITEURL', 'http://example.test' );
$table_prefix = 'wp_';
require_once ABSPATH . 'wp-settings.php';
PHP
log="$TP_GCR_TEST_SITE/wp-content/debug.log"
trap 'if [[ -f "$log" ]]; then tail -n 25 "$log"; fi' ERR
for phase in install activate hpos; do php tests/setup.php "$phase"; done
for flag in --disabled --badge --hpos --legacy --classic; do
    php tests/integration.php "$TP_GCR_TEST_SITE/wp-load.php" "$flag"
done
for suite in admin consent updates delivery; do
    php "tests/$suite.php" "$TP_GCR_TEST_SITE/wp-load.php"
done
if [[ -f "$log" ]] && grep -E 'PHP (Fatal|Parse) error|tp-google-customer-reviews/.* on line' "$log"; then
    exit 1
fi
