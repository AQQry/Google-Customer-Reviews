<?php
/*
 * Plugin Name: TP Google Customer Reviews for WooCommerce
 * Description: Integrates Google Customer Reviews with WooCommerce, collecting customer feedback after purchase with configurable Merchant ID, language, and delivery time.
 * Version: 1.7.0
 * Update URI: https://github.com/AQQry/Google-Customer-Reviews
 * WC tested up to: 11.4.1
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

define( 'TP_GCR_VERSION', '1.7.0' );
define( 'TP_GCR_FILE', __FILE__ );

require_once __DIR__ . '/includes/consent.php';
require_once __DIR__ . '/includes/updates.php';
require_once __DIR__ . '/includes/delivery.php';

if ( is_admin() ) {
    require_once __DIR__ . '/includes/admin.php';
}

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
            'enabled'        => (bool) get_option( 'tp_gcr_enabled', 1 ),
            'merchant_id'    => get_option( 'tp_gcr_merchant_id', '' ),
            'consent_mode'   => get_option( 'tp_gcr_consent_mode', 'auto' ),
            'github_updates' => (bool) get_option( 'tp_gcr_github_updates', 0 ),
            'debug'          => (bool) get_option( 'tp_gcr_debug', 0 ),
            'language'       => get_option( 'tp_gcr_language', 'en' ),
            'delivery_days'  => max( 1, (int) get_option( 'tp_gcr_delivery_days', 3 ) ),
            'business_days'  => (bool) get_option( 'tp_gcr_business_days', 0 ),
            'cutoff'         => get_option( 'tp_gcr_cutoff', '' ),
            'holidays'       => get_option( 'tp_gcr_holidays', '' ),
            'country_days'   => get_option( 'tp_gcr_country_days', '' ),
            'method_days'    => get_option( 'tp_gcr_method_days', '' ),
            'product_days'   => get_option( 'tp_gcr_product_days', '' ),
            'unpaid'         => (bool) get_option( 'tp_gcr_include_unpaid', 0 ),
            'badge_enabled'  => (bool) get_option( 'tp_gcr_badge_enabled', 0 ),
            'badge_shop'     => (bool) get_option( 'tp_gcr_badge_shop_only', 0 ),
            'badge_position' => get_option( 'tp_gcr_badge_position', 'none' ),
            'opt_in_style'   => get_option( 'tp_gcr_opt_in_style', 'CENTER_DIALOG' ),
        ];
    }
    return $options;
}

// Keep the Merchant Center account number exact when it is converted to a JavaScript number.
function tp_gcr_valid_merchant_id( $value ) {
    return ( is_int( $value ) || is_string( $value ) )
        && preg_match( '/^[1-9][0-9]{0,15}$/D', (string) $value )
        && $value <= min( PHP_INT_MAX, 9007199254740991 );
}

function tp_gcr_valid_days( $value ) {
    // Limit the estimate to a four-digit calendar year for the Google payload.
    return false !== filter_var( $value, FILTER_VALIDATE_INT, [
        'options' => [ 'min_range' => 1, 'max_range' => 365 * ( 9999 - (int) gmdate( 'Y' ) ) ],
    ] );
}

function tp_gcr_valid_language( $value ) {
    return is_string( $value ) && preg_match( '/^[a-z]{2,3}(?:-[a-z0-9]{2,8}){0,2}$/iD', $value );
}

// Validate the check digit after the shop's GTIN filters have run. Preserve leading zeros.
function tp_gcr_valid_gtin( $gtin ) {
    if ( ! in_array( strlen( $gtin ), [ 8, 12, 13, 14 ], true )
        || ! preg_match( '/^[0-9]+$/D', $gtin ) || '' === trim( $gtin, '0' ) ) {
        return false;
    }
    $sum = 0;
    foreach ( str_split( strrev( $gtin ) ) as $index => $digit ) {
        $sum += (int) $digit * ( $index % 2 ? 3 : 1 );
    }
    return 0 === $sum % 10;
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
        if ( tp_gcr_valid_gtin( $gtin ) ) {
            $products[] = [ 'gtin' => $gtin ];
        }
    }
    return $products;
}

function tp_gcr_get_survey( $order_id, $options ) {
    $order = $order_id instanceof WC_Order ? $order_id : wc_get_order( $order_id );
    if ( ! $order instanceof WC_Order || $order->get_meta( '_tp_gcr_rendered' ) || $order->get_meta( '_gla_gcr_opt_in_prompted' ) ) {
        return null;
    }
    $statuses = [ 'completed', 'processing' ];
    if ( $options['unpaid'] ) {
        $statuses[] = 'pending';
        $statuses[] = 'on-hold';
    }
    if ( ! $order->has_status( $statuses ) || ! tp_gcr_valid_days( $options['delivery_days'] ) ) {
        return null;
    }

    $number  = trim( (string) $order->get_order_number() );
    $country = strtoupper( (string) ( $order->get_shipping_country() ?: $order->get_billing_country() ) );
    $email   = (string) $order->get_billing_email();
    $created = $order->get_date_created();
    if ( '' === $number || ! preg_match( '/^[A-Z]{2}$/D', $country ) || ! is_email( $email ) || ! $created ) {
        return null;
    }

    $delivery = tp_gcr_delivery_date( $created, tp_gcr_order_days( $order, $country, $options ), $options );
    if ( ! $delivery ) {
        return null;
    }

    $survey = [
        'order_id'                => $number,
        'email'                   => $email,
        'delivery_country'        => $country,
        'estimated_delivery_date' => $delivery,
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
    if ( ! $options['enabled'] || ! tp_gcr_valid_merchant_id( $options['merchant_id'] ) ) {
        return;
    }

    $positions = [ 'bottom_left' => 'LEFT_BOTTOM', 'bottom_right' => 'RIGHT_BOTTOM' ];
    $badge = $options['badge_enabled'] && is_string( $options['badge_position'] )
        && isset( $positions[ $options['badge_position'] ] )
        && ( ! $options['badge_shop'] || is_woocommerce() );
    if ( ! $order_id && ! $badge ) {
        return;
    }
    $sources = tp_gcr_consent_sources( $options['consent_mode'] );
    if ( ! tp_gcr_has_consent( $sources ) || ! apply_filters( 'tp_gcr_should_load', true ) ) {
        return;
    }

    $order  = $order_id ? wc_get_order( $order_id ) : null;
    $survey = $order ? tp_gcr_get_survey( $order, $options ) : null;
    if ( ! $survey && ! $badge ) {
        return;
    }

    $config = [
        'consent'    => $sources,
        'debug'      => $options['debug'],
        'receipt'    => $survey ? tp_gcr_render_receipt( $order ) : null,
        'merchantId' => (int) $options['merchant_id'],
        'lang'       => tp_gcr_valid_language( $options['language'] ) ? $options['language'] : '',
        'survey'     => $survey,
        'badge'      => $badge ? $positions[ $options['badge_position'] ] : null,
    ];
    $json = wp_json_encode( $config, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT );
    if ( false === $json ) {
        return;
    }
    $deps = in_array( 'wp', $sources, true ) && wp_script_is( 'wp-consent-api', 'registered' ) ? [ 'wp-consent-api' ] : [];
    wp_enqueue_script( 'tp-gcr', plugin_dir_url( __FILE__ ) . 'assets/js/tp-gcr.js', $deps, TP_GCR_VERSION, true );
    wp_add_inline_script( 'tp-gcr', 'window.tpGcrConfig = ' . $json . ';', 'before' );
}
add_action( 'wp_footer', 'tp_gcr_enqueue_widgets' );
