<?php
defined( 'ABSPATH' ) || exit;

function tp_gcr_add_admin_menu() {
    $page = add_options_page(
        __( 'TP Google Customer Reviews', 'tp-gcr' ),
        __( 'TP Google Customer Reviews', 'tp-gcr' ),
        'manage_options',
        'tp-google-customer-reviews',
        'tp_gcr_options_page'
    );
    if ( $page ) {
        add_action( 'load-' . $page, function () {
            wp_enqueue_style( 'tp-gcr-admin', plugins_url( 'assets/css/admin.css', TP_GCR_FILE ), [], TP_GCR_VERSION );
        } );
    }
}
add_action( 'admin_menu', 'tp_gcr_add_admin_menu' );

function tp_gcr_fields() {
    $fields = [
        'enabled' => [
            'section' => 'general',
            'type'    => 'checkbox',
            'label'   => __( 'Enable Google Customer Reviews', 'tp-gcr' ),
            'help'    => __( 'Turn this off to stop both the survey and the badge from loading.', 'tp-gcr' ),
        ],
        'consent_mode' => [
            'section' => 'general',
            'type'    => 'select',
            'label'   => __( 'Marketing consent', 'tp-gcr' ),
            'help'    => __( 'Automatic mode checks detected plugins. Select the banner explicitly if installed outside WordPress. After changing consent, reload the page.', 'tp-gcr' ),
            'choices' => [
                'auto'      => __( 'Automatic', 'tp-gcr' ),
                'wp'        => 'WP Consent API',
                'cookieyes' => 'CookieYes',
                'complianz' => 'Complianz',
            ],
        ],
        'debug' => [
            'section' => 'general',
            'type'    => 'checkbox',
            'label'   => __( 'Browser diagnostics', 'tp-gcr' ),
            'help'    => __( 'Log widget errors and conflicts in the browser console without email addresses or order numbers.', 'tp-gcr' ),
        ],
        'merchant_id' => [
            'section' => 'general',
            'type'    => 'text',
            'label'   => __( 'Google Merchant ID', 'tp-gcr' ),
            'help'    => __( 'Enter the numeric account ID from Merchant Center. Activate Google Customer Reviews for this account first.', 'tp-gcr' ),
        ],
        'language' => [
            'section' => 'general',
            'type'    => 'text',
            'label'   => __( 'Language', 'tp-gcr' ),
            'help'    => __( 'Use a Google survey language code such as pl or en. Leave blank for automatic language selection.', 'tp-gcr' ),
        ],
        'delivery_days' => [
            'section' => 'delivery',
            'type'    => 'number',
            'label'   => __( 'Estimated delivery time (days)', 'tp-gcr' ),
            'help'    => __( 'Default time from purchase to delivery, including preparation. Use at least one day. Google uses the estimate to schedule the survey.', 'tp-gcr' ),
        ],
        'business_days' => [
            'section' => 'delivery',
            'type'    => 'checkbox',
            'label'   => __( 'Skip weekends', 'tp-gcr' ),
            'help'    => __( 'Count Monday to Friday only. Orders placed on closed days start on the next open day.', 'tp-gcr' ),
        ],
        'cutoff' => [
            'section' => 'delivery',
            'type'    => 'time',
            'label'   => __( 'Order cutoff', 'tp-gcr' ),
            'help'    => __( 'Orders at or after this time start on the next open day in the store time zone. Leave blank for no cutoff.', 'tp-gcr' ),
        ],
        'holidays' => [
            'section' => 'delivery',
            'type'    => 'textarea',
            'label'   => __( 'Holidays and closures', 'tp-gcr' ),
            'help'    => __( 'Enter one closed date per line, for example 2027-01-01. Update the list each year.', 'tp-gcr' ),
        ],
        'country_days' => [
            'section' => 'delivery',
            'type'    => 'textarea',
            'label'   => __( 'Days by destination', 'tp-gcr' ),
            'help'    => __( 'Enter one country code and duration per line, for example PL=2. Matching rules replace the default.', 'tp-gcr' ),
        ],
        'method_days' => [
            'section' => 'delivery',
            'type'    => 'textarea',
            'label'   => __( 'Days by shipping method', 'tp-gcr' ),
            'help'    => __( 'One rule per line, for example flat_rate=3 or flat_rate:12=2 for instance 12. The longer of the shipping and country estimates applies.', 'tp-gcr' ),
        ],
        'product_days' => [
            'section' => 'delivery',
            'type'    => 'textarea',
            'label'   => __( 'Minimum days by product', 'tp-gcr' ),
            'help'    => __( 'One product or variation ID per line, for example 123=5. Variation rules override parent rules. The longest minimum in the order applies.', 'tp-gcr' ),
        ],
        'include_unpaid' => [
            'section' => 'survey',
            'key'     => 'unpaid',
            'type'    => 'checkbox',
            'label'   => __( 'Orders awaiting payment', 'tp-gcr' ),
            'help'    => __( 'Also send details of pending and on-hold orders to Google to show the opt-in. Leave off to include only processing and completed orders.', 'tp-gcr' ),
        ],
        'opt_in_style' => [
            'section' => 'survey',
            'type'    => 'select',
            'label'   => __( 'Popup Position', 'tp-gcr' ),
            'help'    => __( 'Choose where the survey prompt appears on the order confirmation page. Keep it clear of chat and cookie banners.', 'tp-gcr' ),
            'choices' => [
                'CENTER_DIALOG'       => __( 'Center', 'tp-gcr' ),
                'BOTTOM_LEFT_DIALOG'  => __( 'Bottom Left', 'tp-gcr' ),
                'BOTTOM_RIGHT_DIALOG' => __( 'Bottom Right', 'tp-gcr' ),
            ],
        ],
        'badge_enabled' => [
            'section' => 'badge',
            'type'    => 'checkbox',
            'label'   => __( 'Enable Rating Badge', 'tp-gcr' ),
            'help'    => __( 'Load the Google store widget to display your rating. Choose a corner below to make it visible.', 'tp-gcr' ),
        ],
        'badge_shop_only' => [
            'section' => 'badge',
            'key'     => 'badge_shop',
            'type'    => 'checkbox',
            'label'   => __( 'Only Show Badge in Shop', 'tp-gcr' ),
            'help'    => __( 'Limit the badge to the catalog, product pages and product archives. This excludes the cart and checkout.', 'tp-gcr' ),
        ],
        'badge_position' => [
            'section' => 'badge',
            'type'    => 'select',
            'label'   => __( 'Rating Badge Position', 'tp-gcr' ),
            'help'    => __( 'Select a bottom corner. None hides the badge even when it is enabled.', 'tp-gcr' ),
            'choices' => [
                'none'         => __( 'None', 'tp-gcr' ),
                'bottom_left'  => __( 'Bottom Left', 'tp-gcr' ),
                'bottom_right' => __( 'Bottom Right', 'tp-gcr' ),
            ],
        ],
    ];
    if ( ( ! is_multisite() || is_main_site() ) && current_user_can( 'update_plugins' ) ) {
        $fields['github_updates'] = [
            'section' => 'general',
            'type'    => 'checkbox',
            'label'   => __( 'Updates from GitHub', 'tp-gcr' ),
            'help'    => __( 'Allow WordPress to check GitHub for stable releases. Enable automatic installation separately on the Plugins screen.', 'tp-gcr' ),
        ];
    }
    return $fields;
}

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
    $message = sprintf( __( 'Invalid value for “%s”. The previous value was kept.', 'tp-gcr' ), $field['label'] );
    add_settings_error( 'tp_gcr_settings', 'tp_gcr_invalid_' . $name, esc_html( $message ) );
    return tp_gcr_get_options()[ $field['key'] ?? $name ];
}

function tp_gcr_settings_init() {
    $page = 'tp-google-customer-reviews';
    $sections = [
        'general' => __( 'Google Customer Reviews Settings', 'tp-gcr' ),
        'survey'  => __( 'Survey Opt-in Popup Settings', 'tp-gcr' ),
        'badge'   => __( 'Rating Badge Settings', 'tp-gcr' ),
        'delivery' => __( 'Delivery calendar', 'tp-gcr' ),
    ];
    foreach ( $sections as $section => $title ) {
        add_settings_section( 'tp_gcr_' . $section, $title, null, $page );
    }

    foreach ( tp_gcr_fields() as $name => $field ) {
        $id = 'tp_gcr_' . $name;
        register_setting( 'tp_gcr_settings', $id, [
            'sanitize_callback' => function ( $value ) use ( $name, $field ) {
                return tp_gcr_sanitize_field( $name, $value, $field );
            },
        ] );
        $field['label_for'] = $id;
        $field['key']       = $field['key'] ?? $name;
        add_settings_field( $id, esc_html( $field['label'] ), 'tp_gcr_render_field', $page, 'tp_gcr_' . $field['section'], $field );
    }
}
add_action( 'admin_init', 'tp_gcr_settings_init' );

function tp_gcr_render_field( $field ) {
    $id    = $field['label_for'];
    $value = tp_gcr_get_options()[ $field['key'] ];
    $attrs = sprintf( 'id="%1$s" name="%1$s" aria-describedby="%1$s-help"', esc_attr( $id ) );
    if ( 'select' === $field['type'] ) {
        echo '<select ' . $attrs . '>';
        foreach ( $field['choices'] as $key => $label ) {
            printf( '<option value="%s" %s>%s</option>', esc_attr( $key ), selected( $value, $key, false ), esc_html( $label ) );
        }
        echo '</select>';
    } elseif ( 'checkbox' === $field['type'] ) {
        printf( '<input type="checkbox" %s value="1" %s>', $attrs, checked( $value, true, false ) );
    } elseif ( 'textarea' === $field['type'] ) {
        printf( '<textarea %s rows="3" class="large-text code">%s</textarea>', $attrs, esc_textarea( $value ) );
    } elseif ( 'time' === $field['type'] ) {
        printf( '<input type="time" %s value="%s">', $attrs, esc_attr( $value ) );
    } elseif ( 'number' === $field['type'] ) {
        printf( '<input type="number" %s min="1" required value="%s">', $attrs, esc_attr( $value ) );
    } else {
        printf( '<input type="text" %s value="%s" %s>', $attrs, esc_attr( $value ), 'merchant_id' === $field['key'] ? 'inputmode="numeric"' : '' );
    }
    printf( '<p id="%s-help" class="description">%s</p>', esc_attr( $id ), esc_html( $field['help'] ) );
}

function tp_gcr_options_page() {
    if ( ! current_user_can( 'manage_options' ) ) {
        return;
    }
    require_once __DIR__ . '/diagnostics.php';
    ?>
    <div class="wrap tp-gcr">
        <h1><?php esc_html_e( 'TP Google Customer Reviews for WooCommerce', 'tp-gcr' ); ?></h1>
        <hr class="wp-header-end">
        <div class="tp-gcr-layout">
            <form method="post" action="options.php">
                <?php
                settings_fields( 'tp_gcr_settings' );
                do_settings_sections( 'tp-google-customer-reviews' );
                submit_button();
                ?>
            </form>
            <?php tp_gcr_render_diagnostics(); ?>
        </div>
    </div>
    <?php
}
