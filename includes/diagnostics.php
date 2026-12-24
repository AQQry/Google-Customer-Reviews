<?php
/**
 * Local configuration diagnostics.
 *
 * @package TP_Google_Customer_Reviews
 */

defined( 'ABSPATH' ) || exit;

/**
 * Check saved settings without running customer consent callbacks.
 *
 * @param array $options Saved settings.
 * @return array
 */
function tp_gcr_diagnostics( $options ) {
	$checks                = array();
	$checks['woocommerce'] = function_exists( 'wc_get_order' )
		? array( 'ok', __( 'WooCommerce is active.', 'tp-google-customer-reviews' ) )
		: array( 'warning', __( 'Activate WooCommerce to display either widget.', 'tp-google-customer-reviews' ) );
	$checks['https']       = 'https' === wp_parse_url( get_option( 'home' ), PHP_URL_SCHEME )
		? array( 'ok', __( 'The site address uses HTTPS.', 'tp-google-customer-reviews' ) )
		: array( 'warning', __( 'Configure HTTPS for the storefront and the entire checkout.', 'tp-google-customer-reviews' ) );
	$checks['integration'] = $options['enabled']
		? array( 'ok', __( 'The integration is switched on.', 'tp-google-customer-reviews' ) )
		: array( 'info', __( 'The integration is off. Neither widget will load.', 'tp-google-customer-reviews' ) );
	$checks['merchant']    = tp_gcr_valid_merchant_id( $options['merchant_id'] )
		? array( 'ok', __( 'The Merchant ID has a valid numeric format.', 'tp-google-customer-reviews' ) )
		: array( 'warning', __( 'Enter a positive numeric Merchant ID to load the widgets.', 'tp-google-customer-reviews' ) );
	if ( '' !== $options['language'] && ! tp_gcr_valid_language( $options['language'] ) ) {
		$checks['language'] = array( 'warning', __( 'Check the language code. Use a hyphen for regional variants, for example en-US.', 'tp-google-customer-reviews' ) );
	}
	if ( ! tp_gcr_valid_days( $options['delivery_days'] ) ) {
		$checks['delivery'] = array( 'warning', __( 'Enter a valid delivery time of at least one day.', 'tp-google-customer-reviews' ) );
	}
	if ( ! $options['badge_enabled'] ) {
		$checks['badge'] = array( 'info', __( 'The rating badge is switched off.', 'tp-google-customer-reviews' ) );
	} elseif ( ! in_array( $options['badge_position'], array( 'bottom_left', 'bottom_right' ), true ) ) {
		$checks['badge'] = array( 'warning', __( 'The badge is enabled but hidden. Select a corner to display it.', 'tp-google-customer-reviews' ) );
	} else {
		$checks['badge'] = array(
			'ok',
			$options['badge_shop_only']
							? __( 'Badge scope is limited to shop pages.', 'tp-google-customer-reviews' )
							: __( 'Badge scope includes the entire site.', 'tp-google-customer-reviews' ),
		);
	}
	$sources = tp_gcr_consent_sources( $options['consent_mode'] );
	$names   = array(
		'wp'        => 'WP Consent API',
		'cookieyes' => 'CookieYes',
		'complianz' => 'Complianz',
	);
	if ( 'wp' === $options['consent_mode'] && ! function_exists( 'wp_has_consent' ) ) {
		$checks['consent'] = array( 'warning', __( 'WP Consent API is unavailable. Both widgets are blocked.', 'tp-google-customer-reviews' ) );
	} elseif ( array( 'wp' ) === $sources && function_exists( 'wp_get_consent_type' ) && ! wp_get_consent_type() ) {
		$checks['consent'] = array( 'warning', __( 'WP Consent API has no server-side consent type. Check that the banner defines consent in the browser.', 'tp-google-customer-reviews' ) );
	} elseif ( $sources ) {
		$checks['consent'] = array(
			'info',
			implode( ' + ', array_intersect_key( $names, array_flip( $sources ) ) ) . ' ' .
							__( 'Test acceptance and refusal in a customer session.', 'tp-google-customer-reviews' ),
		);
	} else {
		$checks['consent'] = has_filter( 'tp_gcr_should_load' )
			? array( 'info', __( 'A loading filter is registered. Test consent as a customer.', 'tp-google-customer-reviews' ) )
			: array( 'warning', __( 'No consent integration detected. Automatic mode allows both widgets. Check the banner settings.', 'tp-google-customer-reviews' ) );
	}
	$gla = get_option( 'gla_google_customer_reviews', array() );
	if ( ! empty( $gla['gcr_collect_reviews_after_purchase'] ) || ! empty( $gla['gcr_badge_widget_enabled'] ) ) {
		$checks['conflict'] = array( 'warning', __( 'Google for WooCommerce also has reviews enabled. Keep only one provider for each widget.', 'tp-google-customer-reviews' ) );
	}
	if ( $options['github_updates'] ) {
		if ( plugin_basename( TP_GCR_FILE ) !== TP_GCR_BASENAME ) {
			$checks['updates'] = array( 'warning', __( 'Install the release ZIP in the tp-google-customer-reviews folder to use GitHub updates.', 'tp-google-customer-reviews' ) );
		} elseif ( version_compare( get_bloginfo( 'version' ), '5.8', '<' ) ) {
			$checks['updates'] = array( 'warning', __( 'GitHub updates require WordPress 5.8 or later.', 'tp-google-customer-reviews' ) );
		} elseif ( 'unavailable' === get_site_transient( 'tp_gcr_latest_release' ) ) {
			$checks['updates'] = array( 'warning', __( 'No verified release ZIP was available at the last GitHub check.', 'tp-google-customer-reviews' ) );
		}
	}
	return $checks;
}

/**
 * Render local diagnostics and links to Merchant Center.
 *
 * @param array $options Saved settings.
 */
function tp_gcr_render_diagnostics( $options ) {
	$labels   = array(
		'ok'      => __( 'OK', 'tp-google-customer-reviews' ),
		'warning' => __( 'Check', 'tp-google-customer-reviews' ),
		'info'    => __( 'Info', 'tp-google-customer-reviews' ),
	);
	$versions = array( 'WordPress ' . get_bloginfo( 'version' ), 'PHP ' . PHP_VERSION );
	if ( defined( 'WC_VERSION' ) ) {
		$versions[] = 'WooCommerce ' . WC_VERSION;
	}
	if ( is_callable( array( \Automattic\WooCommerce\Utilities\OrderUtil::class, 'custom_orders_table_usage_is_enabled' ) ) ) {
		$versions[] = \Automattic\WooCommerce\Utilities\OrderUtil::custom_orders_table_usage_is_enabled()
			? __( 'HPOS enabled', 'tp-google-customer-reviews' )
			: __( 'Legacy order storage', 'tp-google-customer-reviews' );
	}
	?>
	<aside class="tp-gcr-diagnostics" aria-labelledby="tp-gcr-heading">
		<h2 id="tp-gcr-heading"><?php esc_html_e( 'Diagnostics', 'tp-google-customer-reviews' ); ?></h2>
		<p><?php esc_html_e( 'Local checks use saved settings. Save changes to refresh the results.', 'tp-google-customer-reviews' ); ?></p>
		<ul>
			<?php foreach ( tp_gcr_diagnostics( $options ) as $check ) : ?>
				<li>
					<strong class="tp-gcr-<?php echo esc_attr( $check[0] ); ?>"><?php echo esc_html( $labels[ $check[0] ] ); ?></strong>
					<span><?php echo esc_html( $check[1] ); ?></span>
				</li>
			<?php endforeach; ?>
		</ul>
		<p><?php echo esc_html( implode( ' · ', $versions ) ); ?></p>
		<h3><?php esc_html_e( 'Verify in Merchant Center', 'tp-google-customer-reviews' ); ?></h3>
		<p><?php esc_html_e( 'These checks cannot confirm enrollment or delivery of surveys. Check your account and place a test order. Keep the Additional Information block on block-based confirmation pages.', 'tp-google-customer-reviews' ); ?></p>
		<a href="https://support.google.com/merchants/answer/14629205"><?php esc_html_e( 'Survey instructions', 'tp-google-customer-reviews' ); ?></a>
		· <a href="https://support.google.com/merchants/answer/14632921"><?php esc_html_e( 'Badge instructions', 'tp-google-customer-reviews' ); ?></a>
	</aside>
	<?php
	/**
	 * Local configuration diagnostics.
	 *
	 * @package TP_Google_Customer_Reviews
	 */
}
