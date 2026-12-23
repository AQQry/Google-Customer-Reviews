<?php
/*
 * Plugin Name: TP Google Customer Reviews for WooCommerce
 * Description: Integrates Google Customer Reviews with WooCommerce, collecting customer feedback after purchase with configurable Merchant ID, language, and delivery time.
 * Version: 1.5.0
 * Author: TopPosition.eu
 * Author URI: https://www.topposition.eu/
 * Requires at least: 5.0
 * Requires PHP: 7.0
 * License: GPL v3
 * License URI: https://www.gnu.org/licenses/gpl-3.0
 * Text Domain: tp-gcr
 * Domain Path: /languages
 */

defined( 'ABSPATH' ) || exit;

add_action( 'before_woocommerce_init', function () {
    if ( class_exists( \Automattic\WooCommerce\Utilities\FeaturesUtil::class ) ) {
        \Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', __FILE__, true );
    }
} );

// Load plugin translations
function tp_gcr_load_textdomain() {
    load_plugin_textdomain( 'tp-gcr', false, dirname( plugin_basename( __FILE__ ) ) . '/languages' );
}
add_action( 'init', 'tp_gcr_load_textdomain' );

// Retrieve plugin settings with minimized get_option calls
function tp_gcr_get_options() {
    static $options = null;
    if ( null === $options ) {
        $options = [
            'enabled'       => (bool) get_option( 'tp_gcr_enabled', 1 ),
            'merchant_id'   => get_option( 'tp_gcr_merchant_id', '' ),
            'language'      => get_option( 'tp_gcr_language', 'en' ),
            'delivery_days' => max( 1, (int) get_option( 'tp_gcr_delivery_days', 3 ) ),
            'unpaid'        => (bool) get_option( 'tp_gcr_include_unpaid', 0 ),
            'badge_enabled' => (bool) get_option( 'tp_gcr_badge_enabled', 0 ),
            'badge_shop'    => (bool) get_option( 'tp_gcr_badge_shop_only', 0 ),
            'badge_position'=> get_option( 'tp_gcr_badge_position', 'none' ),
            'opt_in_style'  => get_option( 'tp_gcr_opt_in_style', 'CENTER_DIALOG' ),
        ];
    }
    return $options;
}

// Add plugin settings menu
function tp_gcr_add_admin_menu() {
    add_options_page(
        __( 'TP Google Customer Reviews', 'tp-gcr' ),
        __( 'TP Google Customer Reviews', 'tp-gcr' ),
        'manage_options',
        'tp-google-customer-reviews',
        'tp_gcr_options_page'
    );
}
add_action( 'admin_menu', 'tp_gcr_add_admin_menu' );

// Sanitization functions
function tp_gcr_sanitize_merchant_id( $value ) {
    return absint( $value );
}

function tp_gcr_sanitize_language( $value ) {
    return sanitize_text_field( $value );
}

function tp_gcr_sanitize_delivery_days( $value ) {
    return max( 1, (int) $value );
}

function tp_gcr_sanitize_enabled( $value ) {
    return $value ? 1 : 0;
}

function tp_gcr_sanitize_badge_position( $value ) {
    $allowed = [ 'none', 'bottom_left', 'bottom_right' ];
    return in_array( $value, $allowed, true ) ? $value : 'none';
}

function tp_gcr_sanitize_opt_in_style( $value ) {
    $allowed = [ 'CENTER_DIALOG', 'BOTTOM_LEFT_DIALOG', 'BOTTOM_RIGHT_DIALOG' ];
    return in_array( $value, $allowed, true ) ? $value : 'CENTER_DIALOG';
}

// Register settings
function tp_gcr_settings_init() {
    register_setting( 'tp_gcr_settings', 'tp_gcr_enabled', 'tp_gcr_sanitize_enabled' );
    register_setting( 'tp_gcr_settings', 'tp_gcr_merchant_id', 'tp_gcr_sanitize_merchant_id' );
    register_setting( 'tp_gcr_settings', 'tp_gcr_language', 'tp_gcr_sanitize_language' );
    register_setting( 'tp_gcr_settings', 'tp_gcr_delivery_days', 'tp_gcr_sanitize_delivery_days' );
    register_setting( 'tp_gcr_settings', 'tp_gcr_include_unpaid', 'tp_gcr_sanitize_enabled' );
    register_setting( 'tp_gcr_settings', 'tp_gcr_badge_enabled', 'tp_gcr_sanitize_enabled' );
    register_setting( 'tp_gcr_settings', 'tp_gcr_badge_shop_only', 'tp_gcr_sanitize_enabled' );
    register_setting( 'tp_gcr_settings', 'tp_gcr_badge_position', 'tp_gcr_sanitize_badge_position' );
    register_setting( 'tp_gcr_settings', 'tp_gcr_opt_in_style', 'tp_gcr_sanitize_opt_in_style' );

    add_settings_section(
        'tp_gcr_section',
        __( 'Google Customer Reviews Settings', 'tp-gcr' ),
        null,
        'tp-google-customer-reviews'
    );

    add_settings_field(
        'tp_gcr_enabled',
        __( 'Enable Google Customer Reviews', 'tp-gcr' ),
        'tp_gcr_enabled_render',
        'tp-google-customer-reviews',
        'tp_gcr_section'
    );

    add_settings_field(
        'tp_gcr_merchant_id',
        __( 'Google Merchant ID', 'tp-gcr' ),
        'tp_gcr_merchant_id_render',
        'tp-google-customer-reviews',
        'tp_gcr_section'
    );

    add_settings_field(
        'tp_gcr_language',
        __( 'Language', 'tp-gcr' ),
        'tp_gcr_language_render',
        'tp-google-customer-reviews',
        'tp_gcr_section'
    );

    add_settings_field(
        'tp_gcr_delivery_days',
        __( 'Estimated delivery time (days)', 'tp-gcr' ),
        'tp_gcr_delivery_days_render',
        'tp-google-customer-reviews',
        'tp_gcr_section'
    );

    add_settings_section(
        'tp_gcr_badge_section',
        __( 'Rating Badge Settings', 'tp-gcr' ),
        null,
        'tp-google-customer-reviews'
    );

    add_settings_field(
        'tp_gcr_badge_enabled',
        __( 'Enable Rating Badge', 'tp-gcr' ),
        'tp_gcr_badge_enabled_render',
        'tp-google-customer-reviews',
        'tp_gcr_badge_section'
    );

    add_settings_field(
        'tp_gcr_badge_shop_only',
        __( 'Only Show Badge in Shop', 'tp-gcr' ),
        'tp_gcr_badge_shop_only_render',
        'tp-google-customer-reviews',
        'tp_gcr_badge_section'
    );

    add_settings_field(
        'tp_gcr_badge_position',
        __( 'Rating Badge Position', 'tp-gcr' ),
        'tp_gcr_badge_position_render',
        'tp-google-customer-reviews',
        'tp_gcr_badge_section'
    );

    add_settings_section(
        'tp_gcr_popup_section',
        __( 'Survey Opt-in Popup Settings', 'tp-gcr' ),
        null,
        'tp-google-customer-reviews'
    );

    add_settings_field(
        'tp_gcr_include_unpaid',
        __( 'Orders awaiting payment', 'tp-gcr' ),
        'tp_gcr_include_unpaid_render',
        'tp-google-customer-reviews',
        'tp_gcr_popup_section'
    );

    add_settings_field(
        'tp_gcr_opt_in_style',
        __( 'Popup Position', 'tp-gcr' ),
        'tp_gcr_opt_in_style_render',
        'tp-google-customer-reviews',
        'tp_gcr_popup_section'
    );
}
add_action( 'admin_init', 'tp_gcr_settings_init' );

// Field rendering functions
function tp_gcr_enabled_render() {
    $options = tp_gcr_get_options();
    echo "<input type='checkbox' name='tp_gcr_enabled' value='1' " . checked( $options['enabled'], 1, false ) . " />";
}

function tp_gcr_merchant_id_render() {
    $options = tp_gcr_get_options();
    echo "<input type='text' name='tp_gcr_merchant_id' value='" . esc_attr( $options['merchant_id'] ) . "' />";
}

function tp_gcr_language_render() {
    $options = tp_gcr_get_options();
    echo "<input type='text' name='tp_gcr_language' value='" . esc_attr( $options['language'] ) . "' />";
}

function tp_gcr_delivery_days_render() {
    $options = tp_gcr_get_options();
    echo "<input type='number' name='tp_gcr_delivery_days' value='" . esc_attr( $options['delivery_days'] ) . "' min='1' />";
}

function tp_gcr_badge_enabled_render() {
    $options = tp_gcr_get_options();
    echo "<input type='checkbox' name='tp_gcr_badge_enabled' value='1' " . checked( $options['badge_enabled'], 1, false ) . " />";
}

function tp_gcr_badge_shop_only_render() {
    $options = tp_gcr_get_options();
    echo "<input type='checkbox' name='tp_gcr_badge_shop_only' value='1' " . checked( $options['badge_shop'], 1, false ) . " />";
}

function tp_gcr_badge_position_render() {
    $options   = tp_gcr_get_options();
    $positions = [
        'none'        => __( 'None', 'tp-gcr' ),
        'bottom_left' => __( 'Bottom Left', 'tp-gcr' ),
        'bottom_right'=> __( 'Bottom Right', 'tp-gcr' ),
    ];
    echo "<select name='tp_gcr_badge_position'>";
    foreach ( $positions as $value => $label ) {
        echo "<option value='" . esc_attr( $value ) . "' " . selected( $options['badge_position'], $value, false ) . ">" . esc_html( $label ) . "</option>";
    }
    echo '</select>';
}

function tp_gcr_include_unpaid_render() {
    $options = tp_gcr_get_options();
    echo "<label><input type='checkbox' name='tp_gcr_include_unpaid' value='1' " . checked( $options['unpaid'], 1, false ) . " /> ";
    esc_html_e( 'Also send order details to Google to show the survey opt-in for pending and on-hold orders.', 'tp-gcr' );
    echo '</label>';
}

function tp_gcr_opt_in_style_render() {
    $options   = tp_gcr_get_options();
    $positions = [
        'CENTER_DIALOG'       => __( 'Center', 'tp-gcr' ),
        'BOTTOM_LEFT_DIALOG'  => __( 'Bottom Left', 'tp-gcr' ),
        'BOTTOM_RIGHT_DIALOG' => __( 'Bottom Right', 'tp-gcr' ),
    ];
    echo "<select name='tp_gcr_opt_in_style'>";
    foreach ( $positions as $value => $label ) {
        echo "<option value='" . esc_attr( $value ) . "' " . selected( $options['opt_in_style'], $value, false ) . ">" . esc_html( $label ) . "</option>";
    }
    echo '</select>';
}

// Settings page
function tp_gcr_options_page() {
    ?>
    <form action='options.php' method='post'>
        <h2><?php esc_html_e( 'TP Google Customer Reviews for WooCommerce', 'tp-gcr' ); ?></h2>
        <?php
        settings_fields( 'tp_gcr_settings' );
        do_settings_sections( 'tp-google-customer-reviews' );
        submit_button();
        ?>
    </form>
    <?php
}

// Read the purchased variation itself. A parent can have a different GTIN.
function tp_gcr_get_products( $order ) {
    $products = [];
    foreach ( $order->get_items() as $item ) {
        $product = $item->get_product();
        if ( ! $product ) {
            continue;
        }

        $key  = apply_filters( 'tpgcr_gtin_meta_key', '_gtin', $product );
        $gtin = $product->get_meta( $key );
        if ( '_gtin' === $key && '' === $gtin && method_exists( $product, 'get_global_unique_id' ) ) {
            $gtin = $product->get_global_unique_id();
        }
        $gtin = apply_filters( 'tpgcr_gtin_value', $gtin, $product );
        $gtin = is_scalar( $gtin ) ? trim( (string) $gtin ) : '';
        if ( '' !== $gtin ) {
            $products[] = [ 'gtin' => $gtin ];
        }
    }
    return $products;
}

function tp_gcr_get_survey( $order_id, $options ) {
    $order    = wc_get_order( $order_id );
    $statuses = [ 'completed', 'processing' ];
    if ( $options['unpaid'] ) {
        $statuses[] = 'pending';
        $statuses[] = 'on-hold';
    }
    if ( ! $order || ! $order->has_status( $statuses ) ) {
        return null;
    }

    $country = $order->get_shipping_country() ?: $order->get_billing_country();
    $email   = $order->get_billing_email();
    if ( ! $country || ! is_email( $email ) ) {
        return null;
    }

    // WC_Order can share its date object with other callbacks on this request.
    $created  = $order->get_date_created();
    $delivery = $created ? clone $created : new WC_DateTime( 'now', new DateTimeZone( wc_timezone_string() ) );
    $delivery->modify( '+' . $options['delivery_days'] . ' days' );

    $survey = [
        'order_id'                => (string) $order->get_order_number(),
        'email'                   => $email,
        'delivery_country'        => $country,
        'estimated_delivery_date' => $delivery->format( 'Y-m-d' ),
        'opt_in_style'            => $options['opt_in_style'],
    ];
    $products = tp_gcr_get_products( $order );
    if ( $products ) {
        $survey['products'] = $products;
    }
    return $survey;
}

// An empty WooCommerce confirmation block can cause WordPress to dequeue its scripts.
// Remember only the order passed by WooCommerce and enqueue once in the footer.
function tp_gcr_survey_order_id( $order_id = null ) {
    static $id = 0;
    if ( null !== $order_id ) {
        $id = absint( $order_id );
    }
    return $id;
}
add_action( 'woocommerce_thankyou', 'tp_gcr_survey_order_id' );

function tp_gcr_enqueue_widgets() {
    $order_id = tp_gcr_survey_order_id();
    if ( ! function_exists( 'wc_get_order' ) || ( ! $order_id && ! get_option( 'tp_gcr_badge_enabled', 0 ) ) ) {
        return;
    }
    if ( wp_script_is( 'tp-gcr', 'enqueued' ) ) {
        return;
    }
    $options = tp_gcr_get_options();
    if ( ! $options['enabled'] || empty( $options['merchant_id'] ) ) {
        return;
    }

    $badge = $options['badge_enabled'] && 'none' !== $options['badge_position']
        && ( ! $options['badge_shop'] || is_woocommerce() );
    if ( ! $order_id && ! $badge ) {
        return;
    }
    if ( ! apply_filters( 'tp_gcr_should_load', true ) ) {
        return;
    }

    $survey = $order_id ? tp_gcr_get_survey( $order_id, $options ) : null;
    if ( ! $survey && ! $badge ) {
        return;
    }

    $config = [
        'merchantId' => (int) $options['merchant_id'],
        'lang'       => $options['language'],
        'survey'     => $survey,
        'badge'      => $badge ? strtoupper( $options['badge_position'] ) : null,
    ];
    $json = wp_json_encode( $config, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT );
    if ( false === $json ) {
        return;
    }
    wp_enqueue_script( 'tp-gcr', plugin_dir_url( __FILE__ ) . 'assets/js/tp-gcr.js', [], '1.5.0', true );
    wp_add_inline_script( 'tp-gcr', 'window.tpGcrConfig = ' . $json . ';', 'before' );
}
add_action( 'wp_footer', 'tp_gcr_enqueue_widgets' );
