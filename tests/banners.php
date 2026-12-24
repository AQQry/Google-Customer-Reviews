<?php
$provider = $argv[2];
$plugins = [
    'cookieyes' => 'cookie-law-info/cookie-law-info.php',
    'complianz' => 'complianz-gdpr/complianz-gpdr.php',
    'wp' => 'wp-consent-api/wp-consent-api.php',
];
$GLOBALS['wp_filter']['option_active_plugins'][20][] = [
    'function' => function ( $active ) use ( $plugins, $provider ) {
        $active[] = $plugins[ $provider ];
        return $active;
    },
    'accepted_args' => 1,
];
require __DIR__ . '/bootstrap.php';
$sources = tp_gcr_consent_sources( 'auto' );
check_gcr( in_array( $provider, $sources, true ), 'Auto-detected ' . $provider );
if ( 'wp' === $provider ) {
    check_gcr( consent_api_registered( TP_GCR_BASENAME ), 'Registration with WP Consent API' );
    add_filter( 'wp_get_consent_type', function () { return 'optin'; } );
    $key = WP_Consent_API::$config->consent_cookie_prefix() . '_marketing';
} else {
    $key = 'cookieyes' === $provider ? 'cookieyes-consent' : 'cmplz_marketing';
}
add_filter( 'pre_option_tp_gcr_merchant_id', function () { return '123456'; } );
add_filter( 'pre_option_tp_gcr_badge_enabled', '__return_true' );
add_filter( 'pre_option_tp_gcr_badge_position', function () { return 'bottom_right'; } );
do_action( 'wp_enqueue_scripts' );
tp_gcr_enqueue_widgets();
check_gcr( ! wp_script_is( 'tp-gcr', 'enqueued' ), $provider . ' blocks before choice' );
$_COOKIE[ $key ] = 'cookieyes' === $provider ? 'action:yes,consent:yes,advertisement:no' : 'deny';
tp_gcr_enqueue_widgets();
check_gcr( ! wp_script_is( 'tp-gcr', 'enqueued' ), $provider . ' blocks on refusal' );
$_COOKIE[ $key ] = 'cookieyes' === $provider ? 'action:yes,consent:yes,advertisement:yes' : 'allow';
tp_gcr_enqueue_widgets();
check_gcr( wp_script_is( 'tp-gcr', 'enqueued' ), $provider . ' allows after approval' );
if ( 'wp' === $provider ) {
    ob_start();
    do_action( 'wp_footer' );
    $html = ob_get_clean();
    check_gcr( false !== strpos( $html, 'wp-consent-api-js' ) && strpos( $html, 'wp-consent-api-js' ) < strpos( $html, 'tp-gcr-js' ), 'Consent API script loads before widgets' );
}
