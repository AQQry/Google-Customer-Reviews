<?php
// Only run against the temporary site created by tests/wordpress.sh.
if ( PHP_SAPI !== 'cli' || ! getenv( 'TP_GCR_TEST_SITE' ) ) {
    exit( 1 );
}
$_SERVER['HTTP_HOST']       = 'example.test';
$_SERVER['REQUEST_URI']     = '/';
$_SERVER['SERVER_PROTOCOL'] = 'HTTP/1.1';
$_SERVER['REQUEST_METHOD']  = 'GET';
if ( 'install' === $argv[1] ) {
    define( 'WP_INSTALLING', true );
}
require getenv( 'TP_GCR_TEST_SITE' ) . '/wp-load.php';
add_filter( 'pre_wp_mail', '__return_true' );
if ( 'local' !== wp_get_environment_type() || ! WP_HTTP_BLOCK_EXTERNAL ) {
    exit( 1 );
}
if ( 'install' === $argv[1] ) {
    require ABSPATH . 'wp-admin/includes/upgrade.php';
    wp_install( 'Test', 'tester', 'tester@example.test', false, '', wp_generate_password( 40 ) );
} elseif ( 'activate' === $argv[1] ) {
    require_once ABSPATH . 'wp-admin/includes/plugin.php';
    wp_set_current_user( 1 );
    foreach ( [ 'woocommerce/woocommerce.php', 'tp-google-customer-reviews/tp-google-customer-reviews.php' ] as $plugin ) {
        $result = activate_plugin( $plugin );
        if ( is_wp_error( $result ) ) {
            throw new RuntimeException( $result->get_error_message() );
        }
    }
} elseif ( 'hpos' === $argv[1] ) {
    $sync = wc_get_container()->get( Automattic\WooCommerce\Internal\DataStores\Orders\DataSynchronizer::class );
    if ( ! $sync->check_orders_table_exists() ) {
        $sync->create_database_tables();
    }
    update_option( 'woocommerce_custom_orders_table_enabled', 'yes' );
    printf( "WordPress %s, WooCommerce %s, PHP %s\n", get_bloginfo( 'version' ), WC_VERSION, PHP_VERSION );
}
