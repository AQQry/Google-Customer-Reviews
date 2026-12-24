<?php
require __DIR__ . '/bootstrap.php';
require_once ABSPATH . 'wp-admin/includes/plugin.php';
$plugin = get_plugin_data( TP_GCR_FILE, false, false );
check_gcr( TP_GCR_REPOSITORY === $plugin['UpdateURI'], 'Update URI from plugin header' );
$url = TP_GCR_REPOSITORY . '/releases/download/v9.2.1/tp-google-customer-reviews-9.2.1.zip';
$release = [
    'tag_name' => 'v9.2.1', 'draft' => false, 'prerelease' => false,
    'assets'   => [
        [
            'name'                 => basename( $url ),
            'state'                => 'uploaded',
            'browser_download_url' => $url,
            'digest'               => 'sha256:' . hash_file( 'sha256', __FILE__ ),
        ],
    ],
];
foreach ( [ 'draft' => true, 'prerelease' => true, 'tag_name' => 'v9.2.1-rc.2' ] as $key => $value ) {
    check_gcr( ! tp_gcr_release_asset( [ $key => $value ] + $release ), 'Reject ' . $key );
}
$other = $release;
$other['assets'][0]['browser_download_url'] = 'https://example.test/other.zip';
check_gcr( ! tp_gcr_release_asset( $other ), 'Unexpected download URL rejected' );
$requests = 0;
add_filter( 'pre_http_request', function ( $pre, $args, $endpoint ) use ( $release, &$requests ) {
    if ( 'https://api.github.com/repos/AQQry/Google-Customer-Reviews/releases/latest' === $endpoint ) {
        ++$requests;
        return [ 'response' => [ 'code' => 200 ], 'body' => wp_json_encode( $release ) ];
    }
    return new WP_Error( 'unexpected_request' );
}, 10, 3 );
add_filter( 'pre_option_tp_gcr_github_updates', '__return_zero' );
check_gcr( ! tp_gcr_check_updates( false, $plugin, TP_GCR_BASENAME ) && ! $requests, 'Update requests off by default' );
remove_filter( 'pre_option_tp_gcr_github_updates', '__return_zero' );
add_filter( 'pre_option_tp_gcr_github_updates', '__return_true' );
tp_gcr_refresh_updates();
check_gcr( ! tp_gcr_check_updates( false, $plugin, 'unrelated/plugin.php' ), 'Other GitHub plugins untouched' );
$result = apply_filters( 'update_plugins_github.com', false, $plugin, TP_GCR_BASENAME, [] );
check_gcr( $url === $result['package'], 'Stable GitHub update offered' );
$plugin['Version'] = '9.3.0';
$older = tp_gcr_check_updates( false, $plugin, TP_GCR_BASENAME );
check_gcr( 1 === $requests && ! isset( $older['package'] ), 'Metadata cached, no downgrade' );
$result['new_version'] = $result['version'];
set_site_transient( 'update_plugins', (object) [ 'response' => [ TP_GCR_BASENAME => (object) $result ] ] );
$extra = [ 'plugin' => TP_GCR_BASENAME ];
check_gcr( __FILE__ === tp_gcr_verify_download( __FILE__, $url, null, $extra ), 'Matching file accepted' );
check_gcr( is_wp_error( tp_gcr_verify_download( __DIR__ . '/bootstrap.php', $url, null, $extra ) ), 'Mismatched digest blocks installation' );
check_gcr( is_wp_error( tp_gcr_verify_download( __FILE__, 'https://example.test/file.zip', null, $extra ) ), 'Unexpected source blocked before download' );
tp_gcr_refresh_updates();
check_gcr( false === tp_gcr_verify_download( false, $url, null, [ 'plugin' => 'other/plugin.php' ] ), 'Unrelated plugin downloads ignored' );
check_gcr( false === tp_gcr_verify_download( false, $url, null, [ 'action' => 'install' ] + $extra ), 'Manual upload left to WordPress' );
$plugin['Version'] = TP_GCR_VERSION;
foreach ( [ [], [ 'version' => [] ], [ 'package' => 'https://example.test/other.zip' ] + $result, [ 'tp_gcr_sha256' => [] ] + $result ] as $invalid ) {
    set_site_transient( 'tp_gcr_latest_release', $invalid );
    $offer = tp_gcr_check_updates( false, $plugin, TP_GCR_BASENAME );
    check_gcr( ! isset( $offer['package'] ), 'Invalid cached metadata cannot offer a download' );
}
foreach ( [ 'new_version' => [], 'tp_gcr_sha256' => [], 'package' => 'https://example.test/other.zip' ] as $key => $value ) {
    $changed = (object) ( [ $key => $value ] + $result );
    set_site_transient( 'update_plugins', (object) [ 'response' => [ TP_GCR_BASENAME => $changed ] ] );
    check_gcr( is_wp_error( tp_gcr_verify_download( __FILE__, $url, null, $extra ) ), 'Invalid WordPress cache rejected for ' . $key );
}
tp_gcr_refresh_updates();
add_filter( 'pre_http_request', function () { return new WP_Error( 'offline' ); }, 20 );
$offline = tp_gcr_check_updates( false, $plugin, TP_GCR_BASENAME );
check_gcr( ! isset( $offline['package'] ) && 'unavailable' === get_site_transient( 'tp_gcr_latest_release' ), 'Cached error during GitHub outage' );
tp_gcr_refresh_updates();
