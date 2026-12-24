<?php
/**
 * Google Customer Reviews integration for WooCommerce.
 *
 * @package TP_Google_Customer_Reviews
 *
 * Plugin Name: TP Google Customer Reviews for WooCommerce
 * Description: Integrates Google Customer Reviews with WooCommerce, collecting customer feedback after purchase with configurable Merchant ID, language, and delivery time.
 * Version: 1.7.1
 * Update URI: https://github.com/AQQry/Google-Customer-Reviews
 * WC tested up to: 11.4.1
 * Author: TopPosition.eu
 * Author URI: https://www.topposition.eu/
 * Requires at least: 5.0
 * Requires PHP: 7.0
 * License: GPL v3
 * License URI: https://www.gnu.org/licenses/gpl-3.0
 * Text Domain: tp-google-customer-reviews
 * Domain Path: /languages
 */

defined( 'ABSPATH' ) || exit;

define( 'TP_GCR_VERSION', '1.7.1' );
define( 'TP_GCR_FILE', __FILE__ );

require_once __DIR__ . '/includes/settings.php';
require_once __DIR__ . '/includes/consent.php';
require_once __DIR__ . '/includes/updates.php';
require_once __DIR__ . '/includes/delivery.php';

if ( is_admin() ) {
	require_once __DIR__ . '/includes/admin.php';
}

add_action(
	'before_woocommerce_init',
	function () {
		if ( class_exists( \Automattic\WooCommerce\Utilities\FeaturesUtil::class ) ) {
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', __FILE__, true );
		}
	}
);

/**
 * Register bundled translations for GitHub installations.
 */
function tp_gcr_load_textdomain() {
	load_plugin_textdomain( 'tp-google-customer-reviews', false, dirname( plugin_basename( __FILE__ ) ) . '/languages' );
}
add_action( 'init', 'tp_gcr_load_textdomain' );

/**
 * Read settings in one batch where WordPress supports cache priming.
 *
 * @param bool $badge_only Skip delivery, survey and administration settings.
 * @return array
 */
function tp_gcr_get_options( $badge_only = false ) {
	$defaults = tp_gcr_option_defaults( $badge_only );
	$names    = array();
	foreach ( $defaults as $key => $default ) {
		$names[ $key ] = 'tp_gcr_' . $key;
	}
	if ( function_exists( 'wp_prime_option_caches' ) ) {
		wp_prime_option_caches( array_values( $names ) );
	}
	$options = array();
	foreach ( $names as $key => $name ) {
		$default         = $defaults[ $key ];
		$value           = get_option( $name, $default );
		$options[ $key ] = is_bool( $default ) ? (bool) $value : $value;
	}
	if ( ! $badge_only ) {
		$options['delivery_days'] = max( 1, (int) $options['delivery_days'] );
	}
	return $options;
}

/**
 * Check that the merchant number survives conversion to a JavaScript number.
 *
 * @param mixed $value Merchant account number.
 * @return bool
 */
function tp_gcr_valid_merchant_id( $value ) {
	return ( is_int( $value ) || is_string( $value ) )
		&& preg_match( '/^[1-9][0-9]{0,15}$/D', (string) $value )
		&& $value <= min( PHP_INT_MAX, 9007199254740991 );
}

/**
 * Check that the duration fits a four-digit calendar year.
 *
 * @param mixed $value Proposed delivery duration.
 * @return bool
 */
function tp_gcr_valid_days( $value ) {
	// Limit the estimate to a four-digit calendar year for the Google payload.
	return false !== filter_var(
		$value,
		FILTER_VALIDATE_INT,
		array(
			'options' => array(
				'min_range' => 1,
				'max_range' => 365 * ( 9999 - (int) gmdate( 'Y' ) ),
			),
		)
	);
}

/**
 * Check the language tag format.
 *
 * @param mixed $value Language tag.
 * @return bool
 */
function tp_gcr_valid_language( $value ) {
	return is_string( $value ) && preg_match( '/^[a-z]{2,3}(?:-[a-z0-9]{2,8}){0,2}$/iD', $value );
}

/**
 * Check the GTIN length and check digit without dropping leading zeros.
 *
 * @param string $gtin Filtered identifier.
 * @return bool
 */
function tp_gcr_valid_gtin( $gtin ) {
	if ( ! in_array( strlen( $gtin ), array( 8, 12, 13, 14 ), true )
		|| ! preg_match( '/^[0-9]+$/D', $gtin ) || '' === trim( $gtin, '0' ) ) {
		return false;
	}
	$sum = 0;
	foreach ( str_split( strrev( $gtin ) ) as $index => $digit ) {
		$sum += (int) $digit * ( $index % 2 ? 3 : 1 );
	}
	return 0 === $sum % 10;
}

/**
 * Read identifiers from purchased variations or simple products.
 *
 * @param WC_Order $order Verified order.
 * @return array
 */
function tp_gcr_get_products( $order ) {
	$products = array();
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
			$products[] = array( 'gtin' => $gtin );
		}
	}
	return $products;
}

/**
 * Build the Google payload for an eligible order.
 *
 * @param WC_Order|int $order_id Order or ID.
 * @param array        $options Plugin settings.
 * @return array|null
 */
function tp_gcr_get_survey( $order_id, $options ) {
	$order = $order_id instanceof WC_Order ? $order_id : wc_get_order( $order_id );
	if ( ! $order instanceof WC_Order || $order->get_meta( '_tp_gcr_rendered' ) || $order->get_meta( '_gla_gcr_opt_in_prompted' ) ) {
		return null;
	}
	$statuses = array( 'completed', 'processing' );
	if ( $options['include_unpaid'] ) {
		$statuses[] = 'pending';
		$statuses[] = 'on-hold';
	}
	if ( ! $order->has_status( $statuses ) || ! tp_gcr_valid_days( $options['delivery_days'] ) ) {
		return null;
	}

	$number   = trim( (string) $order->get_order_number() );
	$shipping = $order->get_shipping_country();
	$country  = strtoupper( (string) ( $shipping ? $shipping : $order->get_billing_country() ) );
	$email    = (string) $order->get_billing_email();
	$created  = $order->get_date_created();
	if ( '' === $number || ! preg_match( '/^[A-Z]{2}$/D', $country ) || ! is_email( $email ) || ! $created ) {
		return null;
	}

	$delivery = tp_gcr_delivery_date( $created, tp_gcr_order_days( $order, $country, $options ), $options );
	if ( ! $delivery ) {
		return null;
	}

	$survey   = array(
		'order_id'                => $number,
		'email'                   => $email,
		'delivery_country'        => $country,
		'estimated_delivery_date' => $delivery,
		'opt_in_style'            => $options['opt_in_style'],
	);
	$products = tp_gcr_get_products( $order );
	if ( $products ) {
		$survey['products'] = $products;
	}
	return $survey;
}

/**
 * Remember the confirmation order until the footer, even if WooCommerce discards an empty block.
 *
 * @param int|null $order_id Order ID from WooCommerce, or null to read it.
 * @return int
 */
function tp_gcr_survey_order_id( $order_id = null ) {
	static $id = 0;
	if ( null !== $order_id ) {
		$id = absint( $order_id );
	}
	return $id;
}
add_action( 'woocommerce_thankyou', 'tp_gcr_survey_order_id' );

/**
 * Check the order key and customer before including personal data in HTML.
 *
 * @param int $order_id Order passed to the thank-you hook.
 * @return WC_Order|null
 */
function tp_gcr_confirmation_order( $order_id ) {
	// A third-party template can fire woocommerce_thankyou outside the checkout.
	// The order key authorizes this read, including for logged-out customers.
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only WooCommerce order key.
	$key = isset( $_GET['key'] ) && is_string( $_GET['key'] ) ? sanitize_text_field( wp_unslash( $_GET['key'] ) ) : '';
	if ( '' === $key ) {
		return null;
	}
	$order = wc_get_order( $order_id );
	if ( ! $order instanceof WC_Order || ! $order->key_is_valid( $key ) || (int) $order->get_customer_id() !== get_current_user_id() ) {
		return null;
	}
	return $order;
}

/**
 * Load the script only for an eligible survey or visible badge.
 */
function tp_gcr_enqueue_widgets() {
	$order_id = tp_gcr_survey_order_id();
	if ( ! function_exists( 'wc_get_order' ) || ( ! $order_id && ! get_option( 'tp_gcr_badge_enabled', 0 ) ) ) {
		return;
	}
	if ( wp_script_is( 'tp-gcr', 'enqueued' ) || ! get_option( 'tp_gcr_enabled', 1 ) ) {
		return;
	}
	$options = tp_gcr_get_options( ! $order_id );
	if ( ! $options['enabled'] || ! tp_gcr_valid_merchant_id( $options['merchant_id'] ) ) {
		return;
	}

	$positions = array(
		'bottom_left'  => 'LEFT_BOTTOM',
		'bottom_right' => 'RIGHT_BOTTOM',
	);
	$badge     = $options['badge_enabled'] && is_string( $options['badge_position'] )
		&& isset( $positions[ $options['badge_position'] ] )
		&& ( ! $options['badge_shop_only'] || is_woocommerce() );
	if ( ! $order_id && ! $badge ) {
		return;
	}
	$sources = tp_gcr_consent_sources( $options['consent_mode'] );
	if ( ! tp_gcr_has_consent( $sources ) || ! apply_filters( 'tp_gcr_should_load', true ) ) {
		return;
	}

	$order  = $order_id ? tp_gcr_confirmation_order( $order_id ) : null;
	$survey = $order ? tp_gcr_get_survey( $order, $options ) : null;
	if ( ! $survey && ! $badge ) {
		return;
	}

	$config = array(
		'consent'    => $sources,
		'debug'      => $options['debug'],
		'receipt'    => $survey ? tp_gcr_render_receipt( $order ) : null,
		'merchantId' => (int) $options['merchant_id'],
		'lang'       => $survey && tp_gcr_valid_language( $options['language'] ) ? $options['language'] : '',
		'survey'     => $survey,
		'badge'      => $badge ? $positions[ $options['badge_position'] ] : null,
	);
	$json   = wp_json_encode( $config, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT );
	if ( false === $json ) {
		return;
	}
	$deps = in_array( 'wp', $sources, true ) && wp_script_is( 'wp-consent-api', 'registered' ) ? array( 'wp-consent-api' ) : array();
	wp_enqueue_script( 'tp-gcr', plugin_dir_url( __FILE__ ) . 'assets/js/tp-gcr.js', $deps, TP_GCR_VERSION, true );
	wp_add_inline_script( 'tp-gcr', 'window.tpGcrConfig = ' . $json . ';', 'before' );
}
add_action( 'wp_footer', 'tp_gcr_enqueue_widgets' );
