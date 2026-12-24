<?php
/**
 * Consent checks and local rendering receipts.
 *
 * @package TP_Google_Customer_Reviews
 */

defined( 'ABSPATH' ) || exit;

add_filter( 'wp_consent_api_registered_' . plugin_basename( TP_GCR_FILE ), '__return_true' );

/**
 * Combine explicit selection with all detected consent providers.
 *
 * @param string $mode Configured provider or auto.
 * @return string[]
 */
function tp_gcr_consent_sources( $mode ) {
	$sources = array();
	if ( 'wp' === $mode || function_exists( 'wp_has_consent' ) ) {
		$sources[] = 'wp';
	}
	if ( 'complianz' === $mode || defined( 'CMPLZ_PLUGIN' ) || defined( 'cmplz_free' ) || isset( $_COOKIE['cmplz_marketing'] ) ) {
		$sources[] = 'complianz';
	}
	if ( 'cookieyes' === $mode || defined( 'CKY_APP_URL' ) || defined( 'CLI_PLUGIN_BASENAME' ) || isset( $_COOKIE['cookieyes-consent'] ) ) {
		$sources[] = 'cookieyes';
	}
	return $sources;
}

/**
 * Check for an affirmative choice and reject conflicting cookie fields.
 *
 * @param string $value CookieYes consent record.
 * @return bool
 */
function tp_gcr_cookieyes_allowed( $value ) {
	$choices = array();
	foreach ( explode( ',', $value ) as $entry ) {
		$parts = explode( ':', $entry, 2 );
		if ( in_array( $parts[0], array( 'advertisement', 'consent', 'action' ), true ) ) {
			if ( 'yes' !== ( $parts[1] ?? '' ) || isset( $choices[ $parts[0] ] ) ) {
				return false;
			}
			$choices[ $parts[0] ] = true;
		}
	}
	return isset( $choices['advertisement'], $choices['consent'] );
}

/**
 * Require permission from each detected or selected provider.
 *
 * @param string[] $sources Consent providers.
 * @return bool
 */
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
		if ( 'complianz' === $source ) {
			$validation = array( 'options' => array( 'regexp' => '/^allow$/D' ) );
			if ( ! isset( $_COOKIE['cmplz_marketing'] ) || ! filter_var( wp_unslash( $_COOKIE['cmplz_marketing'] ), FILTER_VALIDATE_REGEXP, $validation ) ) {
				return false;
			}
		}
		if ( 'cookieyes' === $source ) {
			$validation = array( 'options' => array( 'regexp' => '/^[^\s<>\x00]+$/D' ) );
			$cookie     = isset( $_COOKIE['cookieyes-consent'] ) ? filter_var( wp_unslash( $_COOKIE['cookieyes-consent'] ), FILTER_VALIDATE_REGEXP, $validation ) : '';
			if ( ! is_string( $cookie ) || ! tp_gcr_cookieyes_allowed( $cookie ) ) {
				return false;
			}
		}
	}
	return true;
}

/**
 * Bind the receipt nonce to the order and its private key.
 *
 * @param WC_Order $order Verified order.
 * @return string
 */
function tp_gcr_render_action( $order ) {
	return 'tp_gcr_rendered_' . $order->get_id() . '_' . $order->get_order_key();
}

/**
 * Build a local receipt kept separate from the Google payload.
 *
 * @param WC_Order $order Verified order.
 * @return array
 */
function tp_gcr_render_receipt( $order ) {
	return array(
		'url'   => admin_url( 'admin-ajax.php', 'relative' ),
		'order' => $order->get_id(),
		'nonce' => wp_create_nonce( tp_gcr_render_action( $order ) ),
	);
}

/**
 * Validate the posted receipt and record one marker via WooCommerce.
 *
 * @return bool
 */
function tp_gcr_mark_rendered() {
	$raw_id = isset( $_POST['order'] ) && is_string( $_POST['order'] ) ? sanitize_text_field( wp_unslash( $_POST['order'] ) ) : '';
	$nonce  = isset( $_POST['nonce'] ) && is_string( $_POST['nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['nonce'] ) ) : '';
	$id     = absint( $raw_id );
	if ( ! $id || (string) $id !== $raw_id || '' === $nonce || ! function_exists( 'wc_get_order' ) || ! get_option( 'tp_gcr_enabled', 1 ) ) {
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

/**
 * Return the result of the render receipt as JSON.
 */
function tp_gcr_ajax_rendered() {
	if ( ! tp_gcr_mark_rendered() ) {
		wp_send_json_error( null, 403 );
	}
	wp_send_json_success();
}
add_action( 'wp_ajax_tp_gcr_rendered', 'tp_gcr_ajax_rendered' );
add_action( 'wp_ajax_nopriv_tp_gcr_rendered', 'tp_gcr_ajax_rendered' );
