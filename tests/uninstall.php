<?php
require __DIR__ . '/bootstrap.php';
if ( ! WP_HTTP_BLOCK_EXTERNAL || realpath( getenv( 'TP_GCR_TEST_SITE' ) . '/wp-content/plugins/' . TP_GCR_BASENAME ) !== TP_GCR_FILE ) {
    exit( 1 );
}
$remove = in_array( '--remove', $argv, true );
update_option( 'tp_gcr_delete_settings', (int) $remove );
update_option( 'tp_gcr_merchant_id', '123456' );
update_option( 'tp_gcr_github_updates', 1 );
set_site_transient( 'tp_gcr_latest_release', 'unavailable' );
$order = new WC_Order();
$order->update_meta_data( '_tp_gcr_rendered', 'yes' );
$order->save();
try {
    define( 'WP_UNINSTALL_PLUGIN', TP_GCR_BASENAME );
    require dirname( TP_GCR_FILE ) . '/uninstall.php';
    check_gcr( false === get_site_transient( 'tp_gcr_latest_release' ), 'Uninstall clears release cache' );
    check_gcr( ( $remove ? false : '123456' ) === get_option( 'tp_gcr_merchant_id' ), 'Site settings follow cleanup preference' );
    check_gcr( $remove !== (bool) get_option( 'tp_gcr_github_updates' ), 'Updates setting follows cleanup preference' );
    check_gcr( 'yes' === wc_get_order( $order->get_id() )->get_meta( '_tp_gcr_rendered' ), 'Cleanup preserves the order and marker' );
} finally {
    $order->delete( true );
}
