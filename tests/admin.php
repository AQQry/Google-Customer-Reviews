<?php
define( 'WP_ADMIN', true );
require __DIR__ . '/bootstrap.php';
require_once ABSPATH . 'wp-admin/includes/admin.php';

add_filter( 'locale', function () { return 'pl_PL'; } );
unload_textdomain( 'tp-google-customer-reviews', true );
tp_gcr_load_textdomain();
add_filter( 'pre_option_tp_gcr_merchant_id', function () { return '123456'; } );
add_filter( 'pre_option_tp_gcr_badge_enabled', '__return_true' );
add_filter( 'pre_option_tp_gcr_badge_position', function () { return 'none'; } );
add_filter( 'tp_gcr_should_load', function () { throw new RuntimeException( 'Unexpected consent check' ); } );

wp_set_current_user( 0 );
ob_start();
tp_gcr_options_page();
check_gcr( '' === ob_get_clean(), 'Anonymous request cannot view diagnostics' );
wp_set_current_user( 1 );
tp_gcr_settings_init();
ob_start();
tp_gcr_options_page();
$html = ob_get_clean();
check_gcr( false !== strpos( $html, 'Diagnostyka' ), 'Polish diagnostics rendered' );
check_gcr( false !== strpos( $html, '_wpnonce' ), 'WordPress settings nonce present' );
check_gcr( false === strpos( $html, '<script' ), 'No Google scripts in the settings form' );
check_gcr( ! tp_gcr_get_options()['delete_settings'], 'Cleanup is off by default' );
check_gcr( ! array_diff_key( tp_gcr_fields(), tp_gcr_option_defaults() ), 'Every form field has a persistent default' );
foreach ( tp_gcr_fields() as $name => $field ) {
    $id = 'tp_gcr_' . $name;
    check_gcr( false !== strpos( $html, 'for="' . $id . '"' )
        && false !== strpos( $html, 'aria-describedby="' . $id . '-help"' )
        && false !== strpos( $html, 'id="' . $id . '-help"' )
        && false !== strpos( $html, esc_html( $field['help'] ) ), 'Label and help for ' . $id );
}
$options = tp_gcr_get_options();
$checks = tp_gcr_diagnostics( $options );
check_gcr( 'warning' === $checks['badge'][0] && 'ok' === $checks['merchant'][0], 'Badge position warning and ID format' );
$options['merchant_id'] = '123abc';
$options['badge_position'] = 'bottom_left';
$checks = tp_gcr_diagnostics( $options );
check_gcr( 'warning' === $checks['merchant'][0] && 'ok' === $checks['badge'][0], 'Invalid ID and valid corner' );
check_gcr( '123456' === sanitize_option( 'tp_gcr_merchant_id', '123junk' ), 'Invalid merchant ID preserves previous value' );
check_gcr( ! tp_gcr_valid_merchant_id( '9007199254740992' ) && ! tp_gcr_valid_merchant_id( '0' ), 'Merchant ID is an exact positive integer' );
check_gcr( tp_gcr_valid_language( 'pt-BR' ) && ! tp_gcr_valid_language( 'pl_PL' ), 'Language code format' );
check_gcr( ! tp_gcr_valid_days( -3 ) && ! tp_gcr_valid_days( PHP_INT_MAX ) && tp_gcr_valid_days( 3 ), 'Delivery days validated' );
check_gcr( 0 === sanitize_option( 'tp_gcr_enabled', null ) && 1 === sanitize_option( 'tp_gcr_enabled', '1' ), 'Checkbox saving' );
