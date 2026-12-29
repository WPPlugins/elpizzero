<?php
/**
 * Removes everything this plugin stored. The elpizzero account is not touched.
 *
 * @package elpizzero
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

if ( is_multisite() ) {
	$elpizzero_sites = get_sites(
		array(
			'fields' => 'ids',
			'number' => 0,
		)
	);
	foreach ( $elpizzero_sites as $elpizzero_site ) {
		switch_to_blog( $elpizzero_site );
		delete_option( 'elpizzero_settings' );
		restore_current_blog();
	}
} else {
	delete_option( 'elpizzero_settings' );
}
