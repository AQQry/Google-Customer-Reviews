# Regression tests

Run `node --test tests/widgets.test.js` with Node.js 18+ to check widget rendering against a simulated Google API. No network connection is needed.

Run `php tests/integration.php /path/to/wp-load.php` on a disposable WordPress site with WooCommerce, this plugin, guest checkout and the order confirmation blocks enabled. Set `WP_ENVIRONMENT_TYPE` to `local` and disable outbound integrations. The test creates a product, a variation and an order, suppresses WordPress email, then deletes the fixtures. Order hooks can trigger other plugins. Repeat with HPOS enabled and disabled.

Append `--disabled` to the PHP command to verify that switching off the integration also disables an enabled badge. This check creates no fixtures.
