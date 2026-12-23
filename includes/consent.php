<?php
defined( 'ABSPATH' ) || exit;

add_filter( 'wp_consent_api_registered_' . plugin_basename( TP_GCR_FILE ), '__return_true' );

// Explicit selection is useful for consent banners installed outside WordPress.
function tp_gcr_consent_sources( $mode ) {
    $sources = [];
    if ( 'wp' === $mode || function_exists( 'wp_has_consent' ) ) {
        $sources[] = 'wp';
    }
    if ( 'complianz' === $mode || defined( 'CMPLZ_PLUGIN' ) || defined( 'cmplz_free' ) ) {
        $sources[] = 'complianz';
    }
    if ( 'cookieyes' === $mode || defined( 'CKY_APP_URL' ) || defined( 'CLI_PLUGIN_BASENAME' ) ) {
        $sources[] = 'cookieyes';
    }
    return $sources;
}

function tp_gcr_has_consent( $sources ) {
    foreach ( $sources as $source ) {
        if ( 'wp' === $source ) {
            if ( ! function_exists( 'wp_has_consent' ) || ! wp_has_consent( 'marketing' ) ) {
                return false;
            }
            // WP Consent API alone returns true without a configured consent type.
            if ( 1 === count( $sources ) && function_exists( 'wp_get_consent_type' ) && ! wp_get_consent_type()
                && ! apply_filters( 'wp_consent_api_waitfor_consent_hook', false ) ) {
                return false;
            }
        }
        if ( 'complianz' === $source && 'allow' !== ( $_COOKIE['cmplz_marketing'] ?? '' ) ) {
            return false;
        }
        if ( 'cookieyes' === $source ) {
            $cookie = $_COOKIE['cookieyes-consent'] ?? '';
            if ( ! is_string( $cookie ) || ! in_array( 'advertisement:yes', explode( ',', $cookie ), true ) ) {
                return false;
            }
        }
    }
    return true;
}

// The confirmation page issues a one-order nonce. Never send it to Google's render function.
function tp_gcr_render_action( $order ) {
    return 'tp_gcr_rendered_' . $order->get_id() . '_' . $order->get_order_key();
}

function tp_gcr_render_receipt( $order ) {
    return [
        'url'   => admin_url( 'admin-ajax.php', 'relative' ),
        'order' => $order->get_id(),
        'nonce' => wp_create_nonce( tp_gcr_render_action( $order ) ),
    ];
}

function tp_gcr_mark_rendered( $id, $nonce ) {
    if ( ! $id || ! is_string( $nonce ) || ! function_exists( 'wc_get_order' ) ) {
        return false;
    }
    $order = wc_get_order( $id );
    if ( ! $order instanceof WC_Order || ! wp_verify_nonce( $nonce, tp_gcr_render_action( $order ) ) ) {
        return false;
    }
    if ( ! $order->get_meta( '_tp_gcr_rendered' ) ) {
        $order->update_meta_data( '_tp_gcr_rendered', 'yes' );
        $order->save_meta_data();
    }
    return true;
}

function tp_gcr_ajax_rendered() {
    $id = isset( $_POST['order'] ) && is_string( $_POST['order'] ) ? absint( $_POST['order'] ) : 0;
    if ( ! tp_gcr_mark_rendered( $id, $_POST['nonce'] ?? '' ) ) {
        wp_send_json_error( null, 403 );
    }
    wp_send_json_success();
}
add_action( 'wp_ajax_tp_gcr_rendered', 'tp_gcr_ajax_rendered' );
add_action( 'wp_ajax_nopriv_tp_gcr_rendered', 'tp_gcr_ajax_rendered' );
