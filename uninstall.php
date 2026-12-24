<?php
/**
 * Cleanup on plugin deletion.
 *
 * @package TP_Google_Customer_Reviews
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

require_once __DIR__ . '/includes/settings.php';

/**
 * Delete settings only on sites whose administrator opted in.
 */
function tp_gcr_delete_settings() {
	if ( '1' !== (string) get_option( 'tp_gcr_delete_settings', 0 ) ) {
		return;
	}
	foreach ( array_keys( tp_gcr_option_defaults() ) as $name ) {
		delete_option( 'tp_gcr_' . $name );
	}
}

delete_site_transient( 'tp_gcr_latest_release' );
if ( is_multisite() ) {
	$tp_gcr_offset = 0;
	do {
		$tp_gcr_ids = get_sites(
			array(
				'fields'  => 'ids',
				'number'  => 100,
				'offset'  => $tp_gcr_offset,
				'orderby' => 'id',
				'order'   => 'ASC',
			)
		);
		foreach ( $tp_gcr_ids as $tp_gcr_id ) {
			switch_to_blog( $tp_gcr_id );
			tp_gcr_delete_settings();
			restore_current_blog();
		}
		$tp_gcr_count   = count( $tp_gcr_ids );
		$tp_gcr_offset += $tp_gcr_count;
	} while ( 100 === $tp_gcr_count );
} else {
	tp_gcr_delete_settings();
}
