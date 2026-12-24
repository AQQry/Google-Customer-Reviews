<?php
/**
 * Order delivery estimates.
 *
 * @package TP_Google_Customer_Reviews
 */

defined( 'ABSPATH' ) || exit;

/**
 * Parse one rule per line and reject malformed configuration.
 *
 * @param string $type Setting name.
 * @param string $text Raw rules.
 * @return array|false
 */
function tp_gcr_delivery_rules( $type, $text ) {
	$patterns = array(
		'country_days' => '/^[A-Z]{2}$/D',
		'method_days'  => '/^[a-zA-Z0-9_-]+(?::[0-9]+)?$/D',
		'product_days' => '/^[1-9][0-9]*$/D',
	);
	if ( ! is_string( $text ) || false !== strpos( $text, "\0" ) || ( 'holidays' !== $type && ! isset( $patterns[ $type ] ) ) ) {
		return false;
	}
	$rules = array();
	foreach ( preg_split( '/\R/', $text ) as $line ) {
		$line = trim( $line );
		if ( '' === $line ) {
			continue;
		}
		if ( 'holidays' === $type ) {
			$date = DateTimeImmutable::createFromFormat( '!Y-m-d', $line );
			if ( ! $date || $date->format( 'Y-m-d' ) !== $line || isset( $rules[ $line ] ) ) {
				return false;
			}
			$rules[ $line ] = true;
			continue;
		}
		$parts = array_map( 'trim', explode( '=', $line ) );
		$key   = 'country_days' === $type ? strtoupper( $parts[0] ) : $parts[0];
		if ( 2 !== count( $parts ) || ! preg_match( $patterns[ $type ], $key )
			|| isset( $rules[ $key ] ) || ! tp_gcr_valid_days( $parts[1] ) ) {
			return false;
		}
		$rules[ $key ] = (int) $parts[1];
	}
	return $rules;
}

/**
 * Apply destination and shipping estimates followed by product minimums.
 *
 * @param WC_Order $order Verified order.
 * @param string   $country Destination country code.
 * @param array    $options Plugin settings.
 * @return int
 */
function tp_gcr_order_days( $order, $country, $options ) {
	$countries = tp_gcr_delivery_rules( 'country_days', $options['country_days'] );
	$methods   = tp_gcr_delivery_rules( 'method_days', $options['method_days'] );
	$products  = tp_gcr_delivery_rules( 'product_days', $options['product_days'] );
	$estimates = array();
	if ( isset( $countries[ $country ] ) ) {
		$estimates[] = $countries[ $country ];
	}
	if ( $methods ) {
		foreach ( $order->get_shipping_methods() as $item ) {
			$method   = $item->get_method_id();
			$instance = $method . ':' . $item->get_instance_id();
			if ( isset( $methods[ $instance ] ) || isset( $methods[ $method ] ) ) {
				$estimates[] = $methods[ $instance ] ?? $methods[ $method ];
			}
		}
	}
	$days = $estimates ? max( $estimates ) : $options['delivery_days'];
	if ( $products ) {
		foreach ( $order->get_items() as $item ) {
			$minimum = $products[ $item->get_variation_id() ] ?? $products[ $item->get_product_id() ] ?? 0;
			$days    = max( $days, $minimum );
		}
	}
	return $days;
}

/**
 * Calculate dispatch and transit in the shop time zone.
 *
 * @param WC_DateTime $created Original order timestamp.
 * @param int         $days Transit days.
 * @param array       $options Plugin settings.
 * @return string|null
 */
function tp_gcr_delivery_date( $created, $days, $options ) {
	$start = clone $created;
	if ( function_exists( 'wp_timezone' ) ) {
		$start->setTimezone( wp_timezone() );
	}
	$cutoff   = $options['cutoff'];
	$weekdays = $options['business_days'];
	$holidays = tp_gcr_delivery_rules( 'holidays', $options['holidays'] );
	if ( false === $holidays || ! tp_gcr_valid_days( $days ) ) {
		return null;
	}
	// Move dispatch to the next open date, then count full delivery days.
	$late = '' !== $cutoff && $start->format( 'H:i' ) >= $cutoff;
	$start->setTime( 12, 0 );
	if ( $late ) {
		$start->modify( '+1 day' );
	}
	while ( ( $weekdays && $start->format( 'N' ) > 5 ) || isset( $holidays[ $start->format( 'Y-m-d' ) ] ) ) {
		$start->modify( '+1 day' );
	}

	$unit = $weekdays ? 'weekdays' : 'days';
	$end  = clone $start;
	$end->modify( '+' . (int) $days . ' ' . $unit );
	ksort( $holidays );
	foreach ( array_keys( $holidays ) as $holiday ) {
		if ( $holiday <= $start->format( 'Y-m-d' ) || $holiday > $end->format( 'Y-m-d' ) ) {
			continue;
		}
		if ( ! $weekdays || ( new DateTimeImmutable( $holiday ) )->format( 'N' ) <= 5 ) {
			$end->modify( '+1 ' . $unit );
		}
	}
	return $end->format( 'Y' ) > 9999 ? null : $end->format( 'Y-m-d' );
}
