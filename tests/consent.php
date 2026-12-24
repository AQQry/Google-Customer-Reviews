<?php
require __DIR__ . '/bootstrap.php';
check_gcr( [] === tp_gcr_consent_sources( 'auto' ), 'No banner on this test site' );
check_gcr( ! tp_gcr_has_consent( tp_gcr_consent_sources( 'wp' ) ), 'Missing selected consent API blocks loading' );
check_gcr( ! tp_gcr_has_consent( [ 'complianz' ] ), 'Complianz default deny' );
$_COOKIE['cmplz_marketing'] = 'allow';
check_gcr( tp_gcr_has_consent( [ 'complianz' ] ), 'Complianz marketing allowed' );
$_COOKIE['cookieyes-consent'] = 'consent:yes,advertisement:no';
check_gcr( ! tp_gcr_has_consent( tp_gcr_consent_sources( 'auto' ) ), 'External banner refusal also applies in automatic mode' );
check_gcr( ! tp_gcr_has_consent( [ 'cookieyes' ] ), 'CookieYes advertising denied' );
$_COOKIE['cookieyes-consent'] = 'consent:yes,advertisement:yes';
check_gcr( tp_gcr_has_consent( [ 'cookieyes' ] ), 'CookieYes advertising allowed' );
if ( ! function_exists( 'wp_has_consent' ) ) {
    function wp_has_consent( $category ) {
        return 'marketing' === $category && ! empty( $GLOBALS['allow_marketing'] );
    }
}
check_gcr( ! tp_gcr_has_consent( tp_gcr_consent_sources( 'auto' ) ), 'Detected WP Consent API denial' );
add_filter( 'pre_option_tp_gcr_badge_enabled', '__return_true' );
add_filter( 'pre_option_tp_gcr_badge_position', function () { return 'bottom_left'; } );
add_filter( 'pre_option_tp_gcr_merchant_id', function () { return '123456'; } );
do_action( 'wp_enqueue_scripts' );
tp_gcr_enqueue_widgets();
check_gcr( ! wp_script_is( 'tp-gcr', 'enqueued' ), 'Server refuses to enqueue on denial' );
$GLOBALS['allow_marketing'] = true;
check_gcr( tp_gcr_has_consent( tp_gcr_consent_sources( 'auto' ) ), 'Detected WP Consent API approval' );
tp_gcr_enqueue_widgets();
check_gcr( wp_script_is( 'tp-gcr', 'enqueued' ), 'Enqueued on approval' );

if ( ! function_exists( 'wp_get_consent_type' ) ) {
    function wp_get_consent_type() {
        return '';
    }
}
check_gcr( ! tp_gcr_has_consent( [ 'wp' ] ), 'A standalone consent API is not proof of permission' );
define( 'CLI_PLUGIN_BASENAME', 'cookie-law-info/cookie-law-info.php' );
define( 'CMPLZ_PLUGIN', 'complianz-gdpr/complianz-gpdr.php' );
check_gcr( [ 'wp', 'complianz', 'cookieyes' ] === tp_gcr_consent_sources( 'auto' ), 'Detect both installed banner plugins' );
$_COOKIE['cmplz_marketing'] = 'deny';
check_gcr( ! tp_gcr_has_consent( tp_gcr_consent_sources( 'auto' ) ), 'One refusal overrides other consent sources' );
foreach ( [ 'advertisement:yes', 'consent:no,advertisement:yes', 'consent:yes,advertisement:no,advertisement:yes', 'action:no,consent:yes,advertisement:yes' ] as $invalid ) {
    check_gcr( ! tp_gcr_cookieyes_allowed( $invalid ), 'Refuse incomplete or contradictory CookieYes values' );
}
