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
    $checks['consent'] = [ 'info', has_filter( 'tp_gcr_should_load' )
        ? __( 'A loading filter is registered. Test consent as a customer.', 'tp-gcr' )
        : __( 'No tp_gcr_should_load filter is registered. Check your consent setup before going live.', 'tp-gcr' ) ];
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
