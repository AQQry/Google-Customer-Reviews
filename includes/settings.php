<?php
/**
 * Persistent plugin options.
 *
 * @package TP_Google_Customer_Reviews
 */

defined( 'ABSPATH' ) || exit;

/**
 * Define persistent setting names and their defaults for reads and opt-in cleanup.
 *
 * @param bool $badge_only Skip survey and administration settings.
 * @return array
 */
function tp_gcr_option_defaults( $badge_only = false ) {
	$common = array(
		'enabled'         => true,
		'merchant_id'     => '',
		'consent_mode'    => 'auto',
		'debug'           => false,
		'badge_enabled'   => false,
		'badge_shop_only' => false,
		'badge_position'  => 'none',
	);
	if ( $badge_only ) {
		return $common;
	}
	return $common + array(
		'language'        => 'en',
		'delivery_days'   => 3,
		'business_days'   => false,
		'cutoff'          => '',
		'holidays'        => '',
		'country_days'    => '',
		'method_days'     => '',
		'product_days'    => '',
		'include_unpaid'  => false,
		'opt_in_style'    => 'CENTER_DIALOG',
		'github_updates'  => false,
		'delete_settings' => false,
	);
}
