<?php
defined( 'ABSPATH' ) || exit;

// Read configuration only. Never invoke consent callbacks in an administrator's session.
function tp_gcr_diagnostics( $options ) {
    $checks = [];
    $checks['woocommerce'] = function_exists( 'wc_get_order' )
        ? [ 'ok', __( 'WooCommerce is active.', 'tp-gcr' ) ]
        : [ 'warning', __( 'Activate WooCommerce to display either widget.', 'tp-gcr' ) ];
    $checks['https'] = 'https' === wp_parse_url( get_option( 'home' ), PHP_URL_SCHEME )
        ? [ 'ok', __( 'The site address uses HTTPS.', 'tp-gcr' ) ]
        : [ 'warning', __( 'Configure HTTPS for the storefront and the entire checkout.', 'tp-gcr' ) ];
    $checks['integration'] = $options['enabled']
        ? [ 'ok', __( 'The integration is switched on.', 'tp-gcr' ) ]
        : [ 'info', __( 'The integration is off. Neither widget will load.', 'tp-gcr' ) ];
    $checks['merchant'] = tp_gcr_valid_merchant_id( $options['merchant_id'] )
        ? [ 'ok', __( 'The Merchant ID has a valid numeric format.', 'tp-gcr' ) ]
        : [ 'warning', __( 'Enter a positive numeric Merchant ID to load the widgets.', 'tp-gcr' ) ];
    if ( '' !== $options['language'] && ! tp_gcr_valid_language( $options['language'] ) ) {
        $checks['language'] = [ 'warning', __( 'Check the language code. Use a hyphen for regional variants, for example en-US.', 'tp-gcr' ) ];
    }
    if ( ! tp_gcr_valid_days( $options['delivery_days'] ) ) {
        $checks['delivery'] = [ 'warning', __( 'Enter a valid delivery time of at least one day.', 'tp-gcr' ) ];
    }
    if ( ! $options['badge_enabled'] ) {
        $checks['badge'] = [ 'info', __( 'The rating badge is switched off.', 'tp-gcr' ) ];
    } elseif ( ! in_array( $options['badge_position'], [ 'bottom_left', 'bottom_right' ], true ) ) {
        $checks['badge'] = [ 'warning', __( 'The badge is enabled but hidden. Select a corner to display it.', 'tp-gcr' ) ];
    } else {
        $checks['badge'] = [ 'ok', $options['badge_shop']
            ? __( 'Badge scope is limited to shop pages.', 'tp-gcr' )
            : __( 'Badge scope includes the entire site.', 'tp-gcr' ) ];
    }
    $sources = tp_gcr_consent_sources( $options['consent_mode'] );
    $names = [ 'wp' => 'WP Consent API', 'cookieyes' => 'CookieYes', 'complianz' => 'Complianz' ];
    if ( 'wp' === $options['consent_mode'] && ! function_exists( 'wp_has_consent' ) ) {
        $checks['consent'] = [ 'warning', __( 'WP Consent API is unavailable. Both widgets are blocked.', 'tp-gcr' ) ];
    } elseif ( [ 'wp' ] === $sources && function_exists( 'wp_get_consent_type' ) && ! wp_get_consent_type() ) {
        $checks['consent'] = [ 'warning', __( 'WP Consent API has no server-side consent type. Check that the banner defines consent in the browser.', 'tp-gcr' ) ];
    } elseif ( $sources ) {
        $checks['consent'] = [ 'info', implode( ' + ', array_intersect_key( $names, array_flip( $sources ) ) ) . ' ' .
            __( 'Test acceptance and refusal in a customer session.', 'tp-gcr' ) ];
    } else {
        $checks['consent'] = has_filter( 'tp_gcr_should_load' )
            ? [ 'info', __( 'A loading filter is registered. Test consent as a customer.', 'tp-gcr' ) ]
            : [ 'warning', __( 'No consent integration detected. Automatic mode allows both widgets. Check the banner settings.', 'tp-gcr' ) ];
    }
    $gla = get_option( 'gla_google_customer_reviews', [] );
    if ( ! empty( $gla['gcr_collect_reviews_after_purchase'] ) || ! empty( $gla['gcr_badge_widget_enabled'] ) ) {
        $checks['conflict'] = [ 'warning', __( 'Google for WooCommerce also has reviews enabled. Keep only one provider for each widget.', 'tp-gcr' ) ];
    }
    if ( $options['github_updates'] ) {
        if ( plugin_basename( TP_GCR_FILE ) !== TP_GCR_BASENAME ) {
            $checks['updates'] = [ 'warning', __( 'Install the release ZIP in the tp-google-customer-reviews folder to use GitHub updates.', 'tp-gcr' ) ];
        } elseif ( version_compare( get_bloginfo( 'version' ), '5.8', '<' ) ) {
            $checks['updates'] = [ 'warning', __( 'GitHub updates require WordPress 5.8 or later.', 'tp-gcr' ) ];
        } elseif ( 'unavailable' === get_site_transient( 'tp_gcr_latest_release' ) ) {
            $checks['updates'] = [ 'warning', __( 'No verified release ZIP was available at the last GitHub check.', 'tp-gcr' ) ];
        }
    }
    return $checks;
}

function tp_gcr_render_diagnostics() {
    $labels = [
        'ok'      => __( 'OK', 'tp-gcr' ),
        'warning' => __( 'Check', 'tp-gcr' ),
        'info'    => __( 'Info', 'tp-gcr' ),
    ];
    $versions = [ 'WordPress ' . get_bloginfo( 'version' ), 'PHP ' . PHP_VERSION ];
    if ( defined( 'WC_VERSION' ) ) {
        $versions[] = 'WooCommerce ' . WC_VERSION;
    }
    if ( is_callable( [ \Automattic\WooCommerce\Utilities\OrderUtil::class, 'custom_orders_table_usage_is_enabled' ] ) ) {
        $versions[] = \Automattic\WooCommerce\Utilities\OrderUtil::custom_orders_table_usage_is_enabled()
            ? __( 'HPOS enabled', 'tp-gcr' )
            : __( 'Legacy order storage', 'tp-gcr' );
    }
    ?>
    <aside class="tp-gcr-diagnostics" aria-labelledby="tp-gcr-heading">
        <h2 id="tp-gcr-heading"><?php esc_html_e( 'Diagnostics', 'tp-gcr' ); ?></h2>
        <p><?php esc_html_e( 'Local checks use saved settings. Save changes to refresh the results.', 'tp-gcr' ); ?></p>
        <ul>
            <?php foreach ( tp_gcr_diagnostics( tp_gcr_get_options() ) as $check ) : ?>
                <li>
                    <strong class="tp-gcr-<?php echo esc_attr( $check[0] ); ?>"><?php echo esc_html( $labels[ $check[0] ] ); ?></strong>
                    <span><?php echo esc_html( $check[1] ); ?></span>
                </li>
            <?php endforeach; ?>
        </ul>
        <p><?php echo esc_html( implode( ' · ', $versions ) ); ?></p>
        <h3><?php esc_html_e( 'Verify in Merchant Center', 'tp-gcr' ); ?></h3>
        <p><?php esc_html_e( 'These checks cannot confirm enrollment or delivery of surveys. Check your account and place a test order. Keep the Additional Information block on block-based confirmation pages.', 'tp-gcr' ); ?></p>
        <a href="https://support.google.com/merchants/answer/14629205"><?php esc_html_e( 'Survey instructions', 'tp-gcr' ); ?></a>
        · <a href="https://support.google.com/merchants/answer/14632921"><?php esc_html_e( 'Badge instructions', 'tp-gcr' ); ?></a>
    </aside>
    <?php
}
