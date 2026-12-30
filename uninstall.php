<?php
/**
 * Fired when the plugin is uninstalled.
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

delete_option( 'sinxmail_settings' );
delete_option( 'sinxmail_custom_templates' );

delete_transient( 'sinxmail_cached_lists' );
delete_transient( 'sinxmail_cached_status' );
delete_transient( 'sinxmail_cached_popup_config' );
delete_transient( 'sinxmail_brand_css_scan' );

wp_clear_scheduled_hook( 'sinxmail_check_abandoned_cart' );
