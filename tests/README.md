# Tests and packaging

Run `bash scripts/check.sh --tag v1.7.1` from the repository root with PHP 8.5 or 8.6, Node.js 24, Python 3, GNU gettext, curl, unzip and sha256sum. PHP needs the standard WordPress extensions plus SQLite and PDO SQLite. The optional tag must match the plugin version.

The script checks PHP syntax, runs JavaScript tests against simulated Google APIs, verifies the translation binaries, then builds an installable ZIP. It downloads pinned, checksum-verified copies of WordPress 7.2, WooCommerce 11.4.1 and the WordPress SQLite integration. The isolated site in the temporary directory uses synthetic orders, disables outbound WordPress HTTP requests and suppresses email. The test suite checks the packaged plugin with HPOS and legacy storage. It includes checks for permissions, Polish diagnostics, form descriptions, invalid settings, badge configuration and checkout rendering.

To run only JavaScript tests use `node --test tests/widgets.test.js`. For packaging alone use `python3 scripts/package.py`. The output under `dist/` contains a ZIP with a stable `tp-google-customer-reviews/` directory and a SHA-256 file. Only plugin runtime files, translations, the readme files and the changelog are included.

The packaged PHP files must pass the full WordPress ruleset shipped with Plugin Check 2.2.0. Tests load pinned copies of CookieYes 3.5.10, Complianz 7.5.9 and WP Consent API 2.1.0 separately. They set synthetic consent cookies to check the default, refusal and approval paths. JavaScript tests simulate cached pages, consent withdrawal during loading, browser script errors and order-specific rendering receipts.

The final tests exercise both uninstall preferences and WordPress's native updater. An offline HTTP fixture provides GitHub metadata, the ZIP and WordPress update responses. The upgrader replaces the plugin in the disposable site only. The test ZIP stays outside the release directory. Calendar scenarios cover weekends, consecutive holidays, daylight saving time, cutoff boundaries and rule precedence. Test the actual banner configuration in the destination shop before enabling widgets.

## Release automation

The GitHub Actions workflow runs tests for pull requests, pushes to `main` or `release/**`, manual runs and version tags. Branch builds upload an artifact without publishing a release. To release, update the plugin header, version constant, translation files and changelog, then push a matching tag such as `v1.7.1` on the approved commit. Only a tag push can run the publishing job. Both PHP versions must pass. The job downloads the tested artifact, verifies its checksum and attaches the ZIP and checksum to a GitHub Release.

## Google integration checks

Compare the checkout payload with [Google Customer Reviews](https://support.google.com/merchants/answer/14629205) and the [store widget](https://support.google.com/merchants/answer/14632921) before publishing. The corresponding Google for WooCommerce 3.14.0 implementations are [ReviewsOptIn.php](https://github.com/woocommerce/google-listings-and-ads/blob/3.14.0/src/Google/ReviewsOptIn.php) and [BadgeWidget.php](https://github.com/woocommerce/google-listings-and-ads/blob/3.14.0/src/Google/BadgeWidget.php).

1. Confirm that the account is enrolled and the checkout uses HTTPS on the verified domain. Check that the page uses the HTML5 doctype and is excluded from shared caching.
2. On the confirmation page verify a numeric `merchant_id`, a unique `order_id`, a valid `email`, a two-letter `delivery_country` and an accurate `estimated_delivery_date` in YYYY-MM-DD format. Check any optional product GTINs and dialog position separately.
3. Check both badge positions and confirm that the store widget receives only the Merchant ID and position. Avoid enabling a second implementation for either widget.
4. Check the consent flow in a customer session. Verify actual prompt display and account reporting separately. The automated tests do not contact Google.
