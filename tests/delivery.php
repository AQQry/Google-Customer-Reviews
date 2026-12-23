<?php
require __DIR__ . '/bootstrap.php';

add_filter( 'pre_option_timezone_string', function () { return 'Europe/Warsaw'; } );
$options = tp_gcr_get_options();
$friday = new WC_DateTime( '2027-01-08 13:00:00', new DateTimeZone( 'UTC' ) );
check_gcr( '2027-01-09' === tp_gcr_delivery_date( $friday, 1, $options ), 'Default calendar days unchanged' );
$options['business_days'] = true;
check_gcr( '2027-01-11' === tp_gcr_delivery_date( $friday, 1, $options ), 'Weekend skipped' );
$options['cutoff'] = '14:00';
check_gcr( '2027-01-12' === tp_gcr_delivery_date( $friday, 1, $options ), 'Exact cutoff in store time zone' );
check_gcr( '13:00 UTC' === $friday->format( 'H:i e' ), 'Order timestamp and timezone unchanged' );
$options['holidays'] = "2027-01-13\n2027-01-11\n2027-01-12\n2027-01-09";
check_gcr( '2027-01-15' === tp_gcr_delivery_date( $friday, 1, $options ), 'Closed days delay dispatch' );
$options['cutoff'] = '';
check_gcr( '2027-01-14' === tp_gcr_delivery_date( $friday, 1, $options ), 'Consecutive holidays extend transit only once' );
check_gcr( '2027-03-29' === tp_gcr_delivery_date( new WC_DateTime( '2027-03-26 12:00:00 UTC' ), 1, $options ), 'Daylight saving transition' );
check_gcr( false === tp_gcr_delivery_rules( 'holidays', '2027-02-29' ), 'Invalid calendar date rejected' );
check_gcr( false === tp_gcr_delivery_rules( 'country_days', "PL=2\npl=4" ), 'Duplicate rules rejected' );
check_gcr( false === tp_gcr_delivery_rules( 'method_days', 'flat_rate=-1' ), 'Negative days rejected' );
$order = new WC_Order();
$shipping = new WC_Order_Item_Shipping();
$shipping->set_method_id( 'flat_rate' );
$shipping->set_instance_id( 12 );
$order->add_item( $shipping );
$options['method_days'] = "flat_rate=7\nflat_rate:12=2";
$options['country_days'] = 'DE=4';
check_gcr( 2 === tp_gcr_order_days( $order, 'PL', $options ), 'Instance overrides method' );
check_gcr( 4 === tp_gcr_order_days( $order, 'DE', $options ), 'Longer destination estimate wins' );
