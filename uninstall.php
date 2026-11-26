<?php
/**
 * Remove everything this plugin stored when it is deleted.
 * Social Connection's own data (if any) is left alone.
 *
 * @package AxiomSMT_Connect
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

delete_option( 'axcfs_settings' );
delete_option( 'axcfs_imported_legacy' );
delete_option( 'axcfs_style' );
delete_post_meta_by_key( '_axcfs_tables' );
delete_post_meta_by_key( '_axcfs_current' );
