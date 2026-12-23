<?php
defined( 'ABSPATH' ) || exit;

define( 'TP_GCR_REPOSITORY', 'https://github.com/AQQry/Google-Customer-Reviews' );
define( 'TP_GCR_BASENAME', 'tp-google-customer-reviews/tp-google-customer-reviews.php' );

// Plugin files are shared on multisite. Only the main site's setting applies.
function tp_gcr_updates_enabled() {
    return is_multisite()
        ? (bool) get_blog_option( get_main_site_id(), 'tp_gcr_github_updates', 0 )
        : (bool) get_option( 'tp_gcr_github_updates', 0 );
}

// Accept only the named installation ZIP of a stable release from this repository.
function tp_gcr_release_asset( $release ) {
    if ( ! is_array( $release ) || false !== ( $release['draft'] ?? null ) || false !== ( $release['prerelease'] ?? null )
        || ! is_string( $release['tag_name'] ?? null ) || ! preg_match( '/^v([0-9]+\.[0-9]+\.[0-9]+)$/D', $release['tag_name'], $matches )
        || ! is_array( $release['assets'] ?? null ) ) {
        return false;
    }
    $version = $matches[1];
    $name    = "tp-google-customer-reviews-$version.zip";
    $url     = TP_GCR_REPOSITORY . "/releases/download/v$version/$name";
    foreach ( $release['assets'] as $asset ) {
        if ( ( $asset['name'] ?? '' ) === $name && ( $asset['browser_download_url'] ?? '' ) === $url
            && 'uploaded' === ( $asset['state'] ?? '' ) && is_string( $asset['digest'] ?? null )
            && preg_match( '/^sha256:([a-f0-9]{64})$/D', $asset['digest'], $digest ) ) {
            return [ 'version' => $version, 'package' => $url, 'tp_gcr_sha256' => $digest[1] ];
        }
    }
    return false;
}

function tp_gcr_check_updates( $update, $data, $file ) {
    if ( TP_GCR_BASENAME !== $file || $file !== plugin_basename( TP_GCR_FILE )
        || TP_GCR_REPOSITORY !== ( $data['UpdateURI'] ?? '' ) || ! tp_gcr_updates_enabled() ) {
        return $update;
    }

    $asset = get_site_transient( 'tp_gcr_latest_release' );
    if ( false === $asset ) {
        $response = wp_safe_remote_get( 'https://api.github.com/repos/AQQry/Google-Customer-Reviews/releases/latest', [
            'timeout'             => 5,
            'redirection'         => 0,
            'limit_response_size' => 262144,
            'user-agent'          => 'TP-Google-Customer-Reviews',
            'headers'             => [ 'Accept' => 'application/vnd.github+json' ],
        ] );
        $asset = 200 === wp_remote_retrieve_response_code( $response )
            ? tp_gcr_release_asset( json_decode( wp_remote_retrieve_body( $response ), true ) )
            : false;
        set_site_transient( 'tp_gcr_latest_release', $asset ?: 'unavailable', $asset ? 3 * HOUR_IN_SECONDS : 15 * MINUTE_IN_SECONDS );
    }

    // Returning the current version also enables WordPress's native auto-update control.
    $result = [
        'slug'    => 'tp-google-customer-reviews',
        'version' => $data['Version'],
        'url'     => TP_GCR_REPOSITORY . '/releases',
    ];
    if ( is_array( $asset ) && version_compare( $asset['version'], $data['Version'], '>' ) ) {
        $result = array_merge( $result, $asset );
        $result['url'] .= '/tag/v' . $asset['version'];
    }
    return $result;
}
add_filter( 'update_plugins_github.com', 'tp_gcr_check_updates', 10, 3 );

function tp_gcr_verify_download( $reply, $url, $upgrader, $extra = [] ) {
    if ( ( $extra['plugin'] ?? '' ) !== plugin_basename( TP_GCR_FILE ) || is_wp_error( $reply ) ) {
        return $reply;
    }
    $updates = get_site_transient( 'update_plugins' );
    $details = $updates->response[ TP_GCR_BASENAME ] ?? null;
    $version = $details->new_version ?? '';
    $digest  = $details->tp_gcr_sha256 ?? '';
    if ( ! tp_gcr_updates_enabled() || ! preg_match( '/^[0-9]+\.[0-9]+\.[0-9]+$/D', $version )
        || ! version_compare( $version, TP_GCR_VERSION, '>' ) || ! preg_match( '/^[a-f0-9]{64}$/D', $digest )
        || TP_GCR_REPOSITORY . "/releases/download/v$version/tp-google-customer-reviews-$version.zip" !== $url ) {
        return new WP_Error( 'tp_gcr_update_invalid', __( 'Check for updates again to verify the GitHub release.', 'tp-gcr' ) );
    }
    $path = false === $reply ? download_url( $url ) : $reply;
    if ( is_wp_error( $path ) ) {
        return $path;
    }
    if ( ! is_string( $path ) || ! is_readable( $path ) || ! hash_equals( $digest, (string) hash_file( 'sha256', $path ) ) ) {
        if ( false === $reply && is_string( $path ) ) {
            wp_delete_file( $path );
        }
        return new WP_Error( 'tp_gcr_update_checksum', __( 'The installation ZIP failed the SHA-256 check. The update was stopped.', 'tp-gcr' ) );
    }
    return $path;
}
add_filter( 'upgrader_pre_download', 'tp_gcr_verify_download', 99, 4 );

function tp_gcr_refresh_updates() {
    delete_site_transient( 'tp_gcr_latest_release' );
    delete_site_transient( 'update_plugins' );
}
add_action( 'update_option_tp_gcr_github_updates', 'tp_gcr_refresh_updates' );
add_action( 'add_option_tp_gcr_github_updates', 'tp_gcr_refresh_updates' );
