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
# Plugin Check ships PHP_CodeSniffer and the complete WordPress ruleset.
fetch https://github.com/WordPress/plugin-check/releases/download/2.2.0/plugin-check.zip plugin-check.zip 2d50af35b0d49411286dd348339bf6151eb08a388e8ecc4c951f2bc315463d07
unzip -q "$temp/plugin-check.zip" -d "$temp"
php "$temp/plugin-check/vendor/bin/phpcs" --standard=WordPress --extensions=php "$plugins/tp-google-customer-reviews"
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
# Run the three integrations separately with pinned plugins and synthetic decisions.
cookieyes=451e50130fe4201b0777592d8106bf85f76577ee
complianz=4b401f6ed9e13e293c8f566054130cabe9b455af
consent=635255b08407f439d4107daac6d2ff360dc03ff3
fetch "https://codeload.github.com/WPPlugins/cookie-law-info/zip/$cookieyes" cookieyes.zip 6e1eec66a44ebe79f1d8248cd5982f8db9cd7d2ce3e63b82d39174a283d91b35
fetch "https://codeload.github.com/WPPlugins/complianz-gdpr/zip/$complianz" complianz.zip 2df7f93937d3857fb6e3115bb962d7af3da2bc18d30c30970c3eedfcb1c2b1c2
fetch "https://codeload.github.com/WordPress/wp-consent-level-api/zip/$consent" consent.zip 785a33b15ebc40f480439917cd8694c1c625b2bbafd11aea94fed904b5b9a1eb
for package in cookieyes complianz consent; do unzip -q "$temp/$package.zip" -d "$plugins"; done
mv "$plugins/cookie-law-info-$cookieyes" "$plugins/cookie-law-info"
mv "$plugins/complianz-gdpr-$complianz" "$plugins/complianz-gdpr"
mv "$plugins/wp-consent-level-api-$consent" "$plugins/wp-consent-api"
for banner in cookieyes complianz wp; do php tests/banners.php "$TP_GCR_TEST_SITE/wp-load.php" "$banner"; done
php tests/uninstall.php "$TP_GCR_TEST_SITE/wp-load.php"
php tests/uninstall.php "$TP_GCR_TEST_SITE/wp-load.php" --remove
# Create an offline update fixture outside the distribution directory.
python3 - "$temp/upgrade.zip" <<'PY'
import sys, zipfile
with zipfile.ZipFile(sys.argv[1], 'w') as archive:
    archive.writestr('tp-google-customer-reviews/tp-google-customer-reviews.php',
                     '<?php\n/*\n * Plugin Name: TP GCR local upgrade fixture\n * Version: 9.9.9\n */\n')
PY
php tests/upgrade.php "$TP_GCR_TEST_SITE/wp-load.php"
if [[ -f "$log" ]] && grep -E 'PHP (Fatal|Parse) error|tp-google-customer-reviews/.* on line' "$log"; then
    exit 1
fi
