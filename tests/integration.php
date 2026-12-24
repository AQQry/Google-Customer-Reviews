<?php
// Run only on a disposable WooCommerce installation. Creates and removes test data.
require __DIR__ . '/bootstrap.php';

if ( in_array( '--legacy', $argv, true ) || in_array( '--hpos', $argv, true ) ) {
    $hpos = \Automattic\WooCommerce\Utilities\OrderUtil::custom_orders_table_usage_is_enabled();
    check_gcr( $hpos === in_array( '--hpos', $argv, true ), 'Expected order storage in use' );
}
add_filter( 'pre_option_tp_gcr_merchant_id', function () { return '123456'; } );
if ( in_array( '--disabled', $argv, true ) ) {
    add_filter( 'pre_option_tp_gcr_enabled', '__return_zero' );
    add_filter( 'pre_option_tp_gcr_badge_enabled', '__return_true' );
    add_filter( 'pre_option_tp_gcr_badge_position', function () { return 'bottom_left'; } );
    add_filter( 'pre_option_tp_gcr_badge_shop_only', '__return_zero' );
    ob_start();
    do_action( 'wp_enqueue_scripts' );
    do_action( 'wp_footer' );
    $html = ob_get_clean();
    check_gcr( false === strpos( $html, '/assets/js/tp-gcr.js' ), 'Master switch disables the widget script' );
    check_gcr( false === strpos( $html, 'apis.google.com/js/platform.js' ), 'Disabled badge cannot load Google' );
    exit;
}
add_filter( 'pre_option_tp_gcr_enabled', '__return_true' );
if ( in_array( '--badge', $argv, true ) ) {
    add_filter( 'pre_option_tp_gcr_badge_enabled', '__return_true' );
    add_filter( 'pre_option_tp_gcr_badge_position', function () { return 'bottom_right'; } );
    add_filter( 'pre_option_tp_gcr_badge_shop_only', '__return_zero' );
    ob_start();
    do_action( 'wp_enqueue_scripts' );
    do_action( 'wp_footer' );
    $html = ob_get_clean();
    check_gcr( 1 === substr_count( $html, '/assets/js/tp-gcr.js' ), 'Single badge script' );
    check_gcr( false !== strpos( $html, '"badge":"RIGHT_BOTTOM"' ), 'Google store widget position' );
    check_gcr( false !== strpos( $html, '"survey":null' ), 'Badge has no order data' );
    exit;
}
add_filter( 'pre_option_tp_gcr_badge_enabled', '__return_zero' );
add_filter( 'pre_option_tp_gcr_include_unpaid', '__return_zero' );
add_filter( 'pre_option_tp_gcr_delivery_days', function () { return 3; } );

$parent    = new WC_Product_Variable();
$variation = new WC_Product_Variation();
$order     = new WC_Order();
try {
    $parent->set_name( 'Test product' );
    $parent->update_meta_data( '_gtin', '4006381333931' );
    $parent->save();
    $variation->set_parent_id( $parent->get_id() );
    $variation->set_regular_price( '10' );
    $variation->update_meta_data( '_gtin', '0012345678905' );
    $variation->save();

    $order->set_billing_country( 'PL' );
    $order->set_billing_email( 'customer@example.test' );
    $order->set_status( 'on-hold' );
    $order->save();
    $order->add_product( $variation );
    $id      = $order->get_id();
    $rules = tp_gcr_get_options();
    $rules['product_days'] = $parent->get_id() . "=9\n" . $variation->get_id() . '=5';
    check_gcr( 5 === tp_gcr_order_days( $order, 'PL', $rules ), 'Variation minimum overrides parent' );
    $options = tp_gcr_get_options();
    check_gcr( null === tp_gcr_get_survey( $id, $options ), 'Unconfirmed payments excluded by default' );
    $options['include_unpaid'] = true;
    $survey = tp_gcr_get_survey( $id, $options );
    check_gcr( 'PL' === $survey['delivery_country'], 'Billing country fallback with optional on-hold orders' );

    $order->set_status( 'processing' );
    $order->set_shipping_country( 'DE' );
    $order->save();
    $survey = tp_gcr_get_survey( $id, tp_gcr_get_options() );
    check_gcr( 'DE' === $survey['delivery_country'], 'Shipping country takes priority' );
    check_gcr( [ [ 'gtin' => '0012345678905' ] ] === $survey['products'], 'Variation GTIN preserves leading zeros' );
    check_gcr( ! tp_gcr_valid_gtin( '0012345678906' ) && ! tp_gcr_valid_gtin( '00000000' ), 'Invalid GTIN checksums and placeholders excluded' );
    add_filter( 'tpgcr_gtin_value', '__return_empty_string' );
    $without_gtin = tp_gcr_get_survey( $id, tp_gcr_get_options() );
    check_gcr( $without_gtin && ! isset( $without_gtin['products'] ), 'Optional products omitted when GTIN is missing' );
    remove_filter( 'tpgcr_gtin_value', '__return_empty_string' );
    $invalid_country = function () { return 'DEU'; };
    add_filter( 'woocommerce_order_get_shipping_country', $invalid_country );
    check_gcr( null === tp_gcr_get_survey( $id, $options ), 'Malformed delivery country rejected' );
    remove_filter( 'woocommerce_order_get_shipping_country', $invalid_country );
    $order->update_meta_data( '_gla_gcr_opt_in_prompted', 'yes' );
    check_gcr( null === tp_gcr_get_survey( $order, $options ), 'Google for WooCommerce marker prevents a second survey' );
    $order->delete_meta_data( '_gla_gcr_opt_in_prompted' );
    $created = clone $order->get_date_created();
    check_gcr( $created->modify( '+3 days' )->format( 'Y-m-d' ) === $survey['estimated_delivery_date'], 'Delivery date' );

    do_action( 'wp_enqueue_scripts' );
    if ( in_array( '--classic', $argv, true ) ) {
        $_GET['key'] = $order->get_order_key();
        ob_start();
        wc_get_template( 'checkout/thankyou.php', [ 'order' => $order ] );
        do_action( 'wp_footer' );
        $classic = ob_get_clean();
        check_gcr( 1 === substr_count( $classic, '/assets/js/tp-gcr.js' ), 'Single script on classic confirmation' );
        check_gcr( false !== strpos( $classic, '"delivery_country":"DE"' ), 'Survey on classic confirmation' );
        return;
    }
    tp_gcr_enqueue_widgets();
    check_gcr( ! wp_script_is( 'tp-gcr', 'enqueued' ), 'No assets on unrelated pages' );

    set_query_var( 'order-received', $id );
    $_GET['key'] = 'invalid';
    $block = '<!-- wp:woocommerce/order-confirmation-additional-information /-->';
    do_blocks( $block );
    check_gcr( ! tp_gcr_survey_order_id(), 'Invalid order key gives no survey' );
    ob_start();
    do_action( 'woocommerce_thankyou', $id );
    ob_end_clean();
    tp_gcr_enqueue_widgets();
    check_gcr( ! wp_script_is( 'tp-gcr', 'enqueued' ), 'A third-party thank-you hook cannot expose data with an incorrect key' );
    tp_gcr_survey_order_id( 0 );
    $_GET['key'] = $order->get_order_key();
    wp_set_current_user( 1 );
    check_gcr( null === tp_gcr_confirmation_order( $id ), 'Unrelated signed-in visitor does not receive guest data' );
    wp_set_current_user( 0 );
    $order->set_customer_id( 1 );
    $order->save();
    check_gcr( null === tp_gcr_confirmation_order( $id ), 'Logged-out visitor excluded from customer order' );
    wp_set_current_user( 1 );
    check_gcr( tp_gcr_confirmation_order( $id ) instanceof WC_Order, 'Customer with the matching key accepted' );
    wp_set_current_user( 0 );
    $order->set_customer_id( 0 );
    $order->save();
    do_blocks( $block );
    check_gcr( $id === tp_gcr_survey_order_id(), 'Confirmation block passes the verified order' );

    add_filter( 'tp_gcr_should_load', '__return_false' );
    tp_gcr_enqueue_widgets();
    check_gcr( ! wp_script_is( 'tp-gcr', 'enqueued' ), 'Consent filter blocks both widgets' );
    remove_filter( 'tp_gcr_should_load', '__return_false' );

    ob_start();
    do_action( 'wp_footer' );
    $html = ob_get_clean();
    check_gcr( 1 === substr_count( $html, '/assets/js/tp-gcr.js' ), 'One script after block rendering' );
    check_gcr( false !== strpos( $html, '"delivery_country":"DE"' ), 'Survey configuration reaches the footer' );
    $receipt = tp_gcr_render_receipt( $order );
    $_POST = [ 'order' => (string) $id, 'nonce' => 'invalid' ];
    check_gcr( ! tp_gcr_mark_rendered(), 'Invalid receipt cannot suppress the survey' );
    $_POST['nonce'] = $receipt['nonce'];
    $_POST['order'] = '-' . $id;
    check_gcr( ! tp_gcr_mark_rendered(), 'Malformed order ID is rejected' );
    $_POST['order'] = (string) $id;
    check_gcr( tp_gcr_mark_rendered(), 'Confirmed render stored on the order' );
    check_gcr( null === tp_gcr_get_survey( $id, $options ), 'Reload cannot prompt again' );
} finally {
    foreach ( [ $order, $variation, $parent ] as $fixture ) {
        if ( $fixture->get_id() ) {
            $fixture->delete( true );
        }
    }
}
