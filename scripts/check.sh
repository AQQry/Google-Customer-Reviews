#!/usr/bin/env bash
set -euo pipefail
cd "$(dirname "$0")/.."
for file in tp-google-customer-reviews.php uninstall.php includes/*.php tests/*.php; do php -l "$file"; done
node --test tests/widgets.test.js
for po in languages/*.po; do
    msgfmt --check "$po" -o - | cmp - "${po%.po}.mo"
done
package=$(python3 scripts/package.py "$@")
bash tests/wordpress.sh "$package"
