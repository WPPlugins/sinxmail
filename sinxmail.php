<?php
/**
 * Plugin Name:       SinxMail Email Marketing
 * Plugin URI:        https://www.getdispatchy.com/
 * Description:       Connect your WordPress or WooCommerce site to SinxMail for high-deliverability newsletters, subscription forms, exit-intent popups, WooCommerce abandoned cart recovery, and transactional wp_mail() delivery.
 * Version:           1.3.1
 * Requires at least: 6.0
 * Requires PHP:      7.2
 * Author:            SYNTAX-ENCODE Kft.
 * Author URI:        https://www.sinxstudio.com/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       sinxmail
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'SINXMAIL_VERSION', '1.3.1' );
define( 'SINXMAIL_PLUGIN_FILE', __FILE__ );
define( 'SINXMAIL_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'SINXMAIL_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'SINXMAIL_DEFAULT_API_URL', 'https://www.getdispatchy.com' );

require_once SINXMAIL_PLUGIN_DIR . 'includes/class-sinxmail-api.php';
require_once SINXMAIL_PLUGIN_DIR . 'includes/class-sinxmail-admin.php';
require_once SINXMAIL_PLUGIN_DIR . 'includes/class-sinxmail-campaigns.php';
require_once SINXMAIL_PLUGIN_DIR . 'includes/class-sinxmail-guide.php';
require_once SINXMAIL_PLUGIN_DIR . 'includes/class-sinxmail-forms.php';
require_once SINXMAIL_PLUGIN_DIR . 'includes/class-sinxmail-woocommerce.php';
require_once SINXMAIL_PLUGIN_DIR . 'includes/class-sinxmail-mailer.php';

/**
 * Initialize default plugin options on activation.
 */
function sinxmail_activate_plugin() {
	if ( false === get_option( 'sinxmail_settings' ) ) {
		add_option(
			'sinxmail_settings',
			array(
				'api_url'                => SINXMAIL_DEFAULT_API_URL,
				'api_key'                => '',
				'workspace_id'           => 0,
				'default_list_id'        => 0,
				'enable_popup'           => 0,
				'enable_wp_mail'         => 0,
				'enable_cf7_sync'            => 1,
				'enable_other_forms_sync'    => 1,
				'require_cf7_consent_field'  => 0,
				'enable_user_reg_sync'       => 0,
				'enable_woo_sync'        => 1,
				'enable_woo_abandoned'   => 1,
				'enable_woo_checkout'    => 1,
			),
			'',
			'no'
		);
	}
}
register_activation_hook( __FILE__, 'sinxmail_activate_plugin' );

/**
 * Safely retrieve merged plugin settings.
 *
 * @return array<string, mixed>
 */
function sinxmail_get_settings() {
	$defaults = array(
		'api_url'              => SINXMAIL_DEFAULT_API_URL,
		'api_key'              => '',
		'workspace_id'         => 0,
		'default_list_id'      => 0,
		'enable_popup'         => 0,
		'enable_wp_mail'       => 0,
		'enable_cf7_sync'            => 1,
		'enable_other_forms_sync'    => 1,
		'require_cf7_consent_field'  => 0,
		'enable_user_reg_sync'       => 0,
		'enable_woo_sync'      => 1,
		'enable_woo_abandoned' => 1,
		'enable_woo_checkout'  => 1,
	);
	$saved = get_option( 'sinxmail_settings', array() );
	if ( ! is_array( $saved ) ) {
		$saved = array();
	}
	$merged = wp_parse_args( $saved, $defaults );
	if ( empty( $merged['api_url'] ) || 'https://getdispatchy.com' === untrailingslashit( (string) $merged['api_url'] ) ) {
		$merged['api_url'] = SINXMAIL_DEFAULT_API_URL;
	}
	return $merged;
}

/**
 * Bootstrap plugin components once plugins are loaded.
 */
function sinxmail_bootstrap() {
	$api = new SinxMail_API();
	new SinxMail_Admin( $api );
	new SinxMail_Campaigns( $api );
	new SinxMail_Guide();
	new SinxMail_Forms( $api );
	new SinxMail_WooCommerce( $api );
	new SinxMail_Mailer( $api );
}
add_action( 'plugins_loaded', 'sinxmail_bootstrap' );
