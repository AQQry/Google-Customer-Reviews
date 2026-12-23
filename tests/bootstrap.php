<?php
if ( PHP_SAPI !== 'cli' || empty( $argv[1] ) ) {
    exit( 1 );
}
if ( in_array( '--legacy', $argv, true ) ) {
    $GLOBALS['wp_filter']['pre_option_woocommerce_custom_orders_table_enabled'][10][] = [
        'function' => function () { return 'no'; },
        'accepted_args' => 0,
    ];
}
$_SERVER['HTTP_HOST']       = 'example.test';
$_SERVER['REQUEST_URI']     = '/';
$_SERVER['SERVER_PROTOCOL'] = 'HTTP/1.1';
$_SERVER['REQUEST_METHOD']  = 'GET';
require $argv[1];

function check_gcr( $condition, $message ) {
    if ( ! $condition ) {
        throw new RuntimeException( $message );
    }
    echo "PASS: $message\n";
}

check_gcr( 'local' === wp_get_environment_type(), 'Local test site' );
check_gcr( function_exists( 'wc_create_order' ) && function_exists( 'tp_gcr_enqueue_widgets' ), 'Both plugins are active' );
add_filter( 'pre_wp_mail', '__return_true' );
