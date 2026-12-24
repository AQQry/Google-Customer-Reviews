<?php
// This test replaces the installed files in the disposable site. Run it last.
define( 'WP_ADMIN', true );
define( 'FS_METHOD', 'direct' );
require __DIR__ . '/bootstrap.php';
require ABSPATH . 'wp-admin/includes/admin.php';
require_once ABSPATH . 'wp-admin/includes/class-wp-upgrader.php';
$root = getenv( 'TP_GCR_TEST_SITE' );
if ( ! $root || ! WP_HTTP_BLOCK_EXTERNAL || realpath( TP_GCR_FILE ) !== $root . '/wp-content/plugins/' . TP_GCR_BASENAME ) {
    exit( 1 );
}
wp_set_current_user( 1 );
$zip = dirname( $root ) . '/upgrade.zip';
$name = 'tp-google-customer-reviews-9.9.9.zip';
$url = TP_GCR_REPOSITORY . '/releases/download/v9.9.9/' . $name;
add_filter( 'pre_option_tp_gcr_github_updates', '__return_true' );
add_filter( 'pre_http_request', function ( $pre, $args, $endpoint ) use ( $url, $zip, $name ) {
    $data = [];
    if ( $endpoint === $url && isset( $args['filename'] ) ) {
        copy( $zip, $args['filename'] );
    } elseif ( false !== strpos( $endpoint, 'api.wordpress.org/plugins/update-check/' ) ) {
        $data = [ 'plugins' => [], 'translations' => [], 'no_update' => [] ];
    } elseif ( false !== strpos( $endpoint, 'api.wordpress.org/themes/update-check/' ) ) {
        $data = [ 'themes' => [], 'translations' => [], 'no_update' => [] ];
    } elseif ( false !== strpos( $endpoint, 'api.wordpress.org/core/version-check/' ) ) {
        $data = [ 'offers' => [], 'translations' => [] ];
    } elseif ( 'https://api.github.com/repos/AQQry/Google-Customer-Reviews/releases/latest' === $endpoint ) {
        $data = [
            'draft' => false, 'prerelease' => false, 'tag_name' => 'v9.9.9',
            'assets' => [ [
                'name' => $name, 'state' => 'uploaded', 'browser_download_url' => $url,
                'digest' => 'sha256:' . hash_file( 'sha256', $zip ),
            ] ],
        ];
    } else {
        return new WP_Error( 'unexpected_request' );
    }
    return [ 'response' => [ 'code' => 200, 'message' => 'OK' ], 'headers' => [], 'body' => wp_json_encode( $data ) ];
}, 10, 3 );
tp_gcr_refresh_updates();
wp_update_plugins();
$updates = get_site_transient( 'update_plugins' );
check_gcr( '9.9.9' === ( $updates->response[ TP_GCR_BASENAME ]->new_version ?? '' ), 'Native WordPress update check' );
$upgrader = new Plugin_Upgrader( new Automatic_Upgrader_Skin() );
$result = $upgrader->upgrade( TP_GCR_BASENAME );
check_gcr( true === $result, 'WordPress installs the verified local update' );
$after = get_plugin_data( TP_GCR_FILE, false, false );
check_gcr( '9.9.9' === $after['Version'], 'Installed version matches update' );
