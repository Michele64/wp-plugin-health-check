<?php
/**
 * Räumt beim Löschen des Plugins alle gespeicherten Daten auf.
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

foreach ( array( 'pzp_settings', 'pzp_report_data', 'pzp_state' ) as $option ) {
	delete_option( $option );
}

foreach ( array( 'pzp_report', 'pzp_scan_partial', 'pzp_scan_lock' ) as $transient ) {
	delete_transient( $transient );
}

wp_clear_scheduled_hook( 'pzp_weekly_scan' );
wp_clear_scheduled_hook( 'pzp_initial_scan' );
