<?php
/**
 * Settings screen and form validation.
 *
 * @package TP_Google_Customer_Reviews
 */

defined( 'ABSPATH' ) || exit;

/**
 * Register the settings screen and limit styles to that screen.
 */
function tp_gcr_add_admin_menu() {
	$page = add_options_page(
		__( 'TP Google Customer Reviews', 'tp-google-customer-reviews' ),
		__( 'TP Google Customer Reviews', 'tp-google-customer-reviews' ),
		'manage_options',
		'tp-google-customer-reviews',
		'tp_gcr_options_page'
	);
	if ( $page ) {
		add_action(
			'load-' . $page,
			function () {
				wp_enqueue_style( 'tp-gcr-admin', plugins_url( 'assets/css/admin.css', TP_GCR_FILE ), array(), TP_GCR_VERSION );
			}
		);
	}
}
add_action( 'admin_menu', 'tp_gcr_add_admin_menu' );

/**
 * Build form fields available to the current administrator.
 *
 * @return array
 */
function tp_gcr_fields() {
	$fields = array(
		'enabled'         => array(
			'section' => 'general',
			'type'    => 'checkbox',
			'label'   => __( 'Enable Google Customer Reviews', 'tp-google-customer-reviews' ),
			'help'    => __( 'Turn this off to stop both the survey and the badge from loading.', 'tp-google-customer-reviews' ),
		),
		'consent_mode'    => array(
			'section' => 'general',
			'type'    => 'select',
			'label'   => __( 'Marketing consent', 'tp-google-customer-reviews' ),
			'help'    => __( 'Automatic mode checks known plugins and consent cookies. Without either, widgets can load. Select an external banner explicitly to block loading before the first choice. Reload after changing consent.', 'tp-google-customer-reviews' ),
			'choices' => array(
				'auto'      => __( 'Automatic', 'tp-google-customer-reviews' ),
				'wp'        => 'WP Consent API',
				'cookieyes' => 'CookieYes',
				'complianz' => 'Complianz',
			),
		),
		'debug'           => array(
			'section' => 'general',
			'type'    => 'checkbox',
			'label'   => __( 'Browser diagnostics', 'tp-google-customer-reviews' ),
			'help'    => __( 'Log widget errors and conflicts in the browser console without email addresses or order numbers.', 'tp-google-customer-reviews' ),
		),
		'delete_settings' => array(
			'section' => 'general',
			'type'    => 'checkbox',
			'label'   => __( 'Delete settings on uninstall', 'tp-google-customer-reviews' ),
			'help'    => __( 'Remove this site’s settings when the plugin is deleted. Deactivation keeps them. Order history and survey markers are always retained.', 'tp-google-customer-reviews' ),
		),
		'merchant_id'     => array(
			'section' => 'general',
			'type'    => 'text',
			'label'   => __( 'Google Merchant ID', 'tp-google-customer-reviews' ),
			'help'    => __( 'Enter the numeric account ID from Merchant Center. Activate Google Customer Reviews for this account first.', 'tp-google-customer-reviews' ),
		),
		'language'        => array(
			'section' => 'general',
			'type'    => 'text',
			'label'   => __( 'Language', 'tp-google-customer-reviews' ),
			'help'    => __( 'Use a Google survey language code such as pl or en. Leave blank for automatic language selection.', 'tp-google-customer-reviews' ),
		),
		'delivery_days'   => array(
			'section' => 'delivery',
			'type'    => 'number',
			'label'   => __( 'Estimated delivery time (days)', 'tp-google-customer-reviews' ),
			'help'    => __( 'Default time from purchase to delivery, including preparation. Use at least one day. Google uses the estimate to schedule the survey.', 'tp-google-customer-reviews' ),
		),
		'business_days'   => array(
			'section' => 'delivery',
			'type'    => 'checkbox',
			'label'   => __( 'Skip weekends', 'tp-google-customer-reviews' ),
			'help'    => __( 'Count Monday to Friday only. Orders placed on closed days start on the next open day.', 'tp-google-customer-reviews' ),
		),
		'cutoff'          => array(
			'section' => 'delivery',
			'type'    => 'time',
			'label'   => __( 'Order cutoff', 'tp-google-customer-reviews' ),
			'help'    => __( 'Orders at or after this time start on the next open day in the store time zone. Leave blank for no cutoff.', 'tp-google-customer-reviews' ),
		),
		'holidays'        => array(
			'section' => 'delivery',
			'type'    => 'textarea',
			'label'   => __( 'Holidays and closures', 'tp-google-customer-reviews' ),
			'help'    => __( 'Enter one closed date per line, for example 2027-01-01. Update the list each year.', 'tp-google-customer-reviews' ),
		),
		'country_days'    => array(
			'section' => 'delivery',
			'type'    => 'textarea',
			'label'   => __( 'Days by destination', 'tp-google-customer-reviews' ),
			'help'    => __( 'Enter one country code and duration per line, for example PL=2. Matching rules replace the default.', 'tp-google-customer-reviews' ),
		),
		'method_days'     => array(
			'section' => 'delivery',
			'type'    => 'textarea',
			'label'   => __( 'Days by shipping method', 'tp-google-customer-reviews' ),
			'help'    => __( 'One rule per line, for example flat_rate=3 or flat_rate:12=2 for instance 12. The longer of the shipping and country estimates applies.', 'tp-google-customer-reviews' ),
		),
		'product_days'    => array(
			'section' => 'delivery',
			'type'    => 'textarea',
			'label'   => __( 'Minimum days by product', 'tp-google-customer-reviews' ),
			'help'    => __( 'One product or variation ID per line, for example 123=5. Variation rules override parent rules. The longest minimum in the order applies.', 'tp-google-customer-reviews' ),
		),
		'include_unpaid'  => array(
			'section' => 'survey',
			'type'    => 'checkbox',
			'label'   => __( 'Orders awaiting payment', 'tp-google-customer-reviews' ),
			'help'    => __( 'Also send details of pending and on-hold orders to Google to show the opt-in. Leave off to include only processing and completed orders.', 'tp-google-customer-reviews' ),
		),
		'opt_in_style'    => array(
			'section' => 'survey',
			'type'    => 'select',
			'label'   => __( 'Popup Position', 'tp-google-customer-reviews' ),
			'help'    => __( 'Choose where the survey prompt appears on the order confirmation page. Keep it clear of chat and cookie banners.', 'tp-google-customer-reviews' ),
			'choices' => array(
				'CENTER_DIALOG'       => __( 'Center', 'tp-google-customer-reviews' ),
				'BOTTOM_LEFT_DIALOG'  => __( 'Bottom Left', 'tp-google-customer-reviews' ),
				'BOTTOM_RIGHT_DIALOG' => __( 'Bottom Right', 'tp-google-customer-reviews' ),
			),
		),
		'badge_enabled'   => array(
			'section' => 'badge',
			'type'    => 'checkbox',
			'label'   => __( 'Enable Rating Badge', 'tp-google-customer-reviews' ),
			'help'    => __( 'Load the Google store widget to display your rating. Choose a corner below to make it visible.', 'tp-google-customer-reviews' ),
		),
		'badge_shop_only' => array(
			'section' => 'badge',
			'type'    => 'checkbox',
			'label'   => __( 'Only Show Badge in Shop', 'tp-google-customer-reviews' ),
			'help'    => __( 'Limit the badge to the catalog, product pages and product archives. This excludes the cart and checkout.', 'tp-google-customer-reviews' ),
		),
		'badge_position'  => array(
			'section' => 'badge',
			'type'    => 'select',
			'label'   => __( 'Rating Badge Position', 'tp-google-customer-reviews' ),
			'help'    => __( 'Select a bottom corner. None hides the badge even when it is enabled.', 'tp-google-customer-reviews' ),
			'choices' => array(
				'none'         => __( 'None', 'tp-google-customer-reviews' ),
				'bottom_left'  => __( 'Bottom Left', 'tp-google-customer-reviews' ),
				'bottom_right' => __( 'Bottom Right', 'tp-google-customer-reviews' ),
			),
		),
	);
	if ( ( ! is_multisite() || is_main_site() ) && current_user_can( 'update_plugins' ) ) {
		$fields['github_updates'] = array(
			'section' => 'general',
			'type'    => 'checkbox',
			'label'   => __( 'Updates from GitHub', 'tp-google-customer-reviews' ),
			'help'    => __( 'Allow WordPress to check GitHub for stable releases. Enable automatic installation separately on the Plugins screen.', 'tp-google-customer-reviews' ),
		);
	}
	return $fields;
}

/**
 * Validate a setting and keep its last saved value on error.
 *
 * @param string $name Setting name without prefix.
 * @param mixed  $value Submitted value.
 * @param array  $field Field definition.
 * @return int|string
 */
function tp_gcr_sanitize_field( $name, $value, $field ) {
	if ( 'checkbox' === $field['type'] ) {
		return '1' === (string) ( is_scalar( $value ) ? $value : '' ) ? 1 : 0;
	}
	$value = is_scalar( $value ) ? trim( (string) $value ) : '';
	if ( 'select' === $field['type'] && isset( $field['choices'][ $value ] ) ) {
		return $value;
	}
	if ( 'merchant_id' === $name && ( '' === $value || tp_gcr_valid_merchant_id( $value ) ) ) {
		return $value;
	}
	if ( 'language' === $name && ( '' === $value || tp_gcr_valid_language( $value ) ) ) {
		return $value;
	}
	if ( 'time' === $field['type'] && ( '' === $value || preg_match( '/^(?:[01][0-9]|2[0-3]):[0-5][0-9]$/D', $value ) ) ) {
		return $value;
	}
	if ( 'textarea' === $field['type'] && false !== tp_gcr_delivery_rules( $name, $value ) ) {
		return $value;
	}
	if ( 'delivery_days' === $name && tp_gcr_valid_days( $value ) ) {
		return (int) $value;
	}

	/* translators: %s is the setting label. */
	$message = sprintf( __( 'Invalid value for “%s”. The previous value was kept.', 'tp-google-customer-reviews' ), $field['label'] );
	add_settings_error( 'tp_gcr_settings', 'tp_gcr_invalid_' . $name, esc_html( $message ) );
	return tp_gcr_get_options()[ $name ];
}

/**
 * Register the settings sections and sanitizers.
 */
function tp_gcr_settings_init() {
	$page     = 'tp-google-customer-reviews';
	$sections = array(
		'general'  => __( 'Google Customer Reviews Settings', 'tp-google-customer-reviews' ),
		'survey'   => __( 'Survey Opt-in Popup Settings', 'tp-google-customer-reviews' ),
		'badge'    => __( 'Rating Badge Settings', 'tp-google-customer-reviews' ),
		'delivery' => __( 'Delivery calendar', 'tp-google-customer-reviews' ),
	);
	foreach ( $sections as $section => $title ) {
		add_settings_section( 'tp_gcr_' . $section, $title, null, $page );
	}

	foreach ( tp_gcr_fields() as $name => $field ) {
		$id = 'tp_gcr_' . $name;
		register_setting(
			'tp_gcr_settings',
			$id,
			array(
				'sanitize_callback' => function ( $value ) use ( $name, $field ) {
					return tp_gcr_sanitize_field( $name, $value, $field );
				},
			)
		);
		$field['label_for'] = $id;
		$field['key']       = $name;
		add_settings_field( $id, esc_html( $field['label'] ), 'tp_gcr_render_field', $page, 'tp_gcr_' . $field['section'], $field );
	}
}
add_action( 'admin_init', 'tp_gcr_settings_init' );

/**
 * Render a control linked to its help text.
 *
 * @param array $field Field definition.
 */
function tp_gcr_render_field( $field ) {
	$id    = $field['label_for'];
	$value = get_option( $id, tp_gcr_option_defaults()[ $field['key'] ] );
	if ( 'select' === $field['type'] ) {
		printf( '<select id="%1$s" name="%1$s" aria-describedby="%1$s-help">', esc_attr( $id ) );
		foreach ( $field['choices'] as $key => $label ) {
			printf( '<option value="%s" %s>%s</option>', esc_attr( $key ), selected( $value, $key, false ), esc_html( $label ) );
		}
		echo '</select>';
	} elseif ( 'checkbox' === $field['type'] ) {
		printf( '<input type="checkbox" id="%1$s" name="%1$s" aria-describedby="%1$s-help" value="1" %2$s>', esc_attr( $id ), checked( $value, true, false ) );
	} elseif ( 'textarea' === $field['type'] ) {
		printf( '<textarea id="%1$s" name="%1$s" aria-describedby="%1$s-help" rows="3" class="large-text code">%2$s</textarea>', esc_attr( $id ), esc_textarea( $value ) );
	} elseif ( 'time' === $field['type'] ) {
		printf( '<input type="time" id="%1$s" name="%1$s" aria-describedby="%1$s-help" value="%2$s">', esc_attr( $id ), esc_attr( $value ) );
	} elseif ( 'number' === $field['type'] ) {
		printf( '<input type="number" id="%1$s" name="%1$s" aria-describedby="%1$s-help" min="1" required value="%2$s">', esc_attr( $id ), esc_attr( $value ) );
	} else {
		printf( '<input type="text" id="%1$s" name="%1$s" aria-describedby="%1$s-help" value="%2$s" %3$s>', esc_attr( $id ), esc_attr( $value ), 'merchant_id' === $field['key'] ? 'inputmode="numeric"' : '' );
	}
	printf( '<p id="%s-help" class="description">%s</p>', esc_attr( $id ), esc_html( $field['help'] ) );
}

/**
 * Render the settings page for administrators.
 */
function tp_gcr_options_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	require_once __DIR__ . '/diagnostics.php';
	$options = tp_gcr_get_options();
	?>
	<div class="wrap tp-gcr">
		<h1><?php esc_html_e( 'TP Google Customer Reviews for WooCommerce', 'tp-google-customer-reviews' ); ?></h1>
		<hr class="wp-header-end">
		<div class="tp-gcr-layout">
			<form method="post" action="options.php">
				<?php
				/**
				 * Settings screen and form validation.
				 *
				 * @package TP_Google_Customer_Reviews
				 */

				settings_fields( 'tp_gcr_settings' );
				do_settings_sections( 'tp-google-customer-reviews' );
				submit_button();
				?>
			</form>
			<?php tp_gcr_render_diagnostics( $options ); ?>
		</div>
	</div>
	<?php
	/**
	 * Settings screen and form validation.
	 *
	 * @package TP_Google_Customer_Reviews
	 */
}
