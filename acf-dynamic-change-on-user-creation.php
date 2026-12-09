<?php
/**
 * Plugin Name:       ACF: Dynamic User Role
 * Plugin URI:        https://mike.co.ke/wordpress-category/acf-dynamic-user-role/
 * Description:       Dynamically updates role-based ACF and SCF field groups on WordPress Add New User and Edit User screens without reloading the page or mutating user roles before saving.
 * Version:           2.0.0
 * Requires at least: 6.3
 * Tested up to:      7.2
 * Requires PHP:      7.4
 * Author:            Mike Kipruto
 * Author URI:        https://mike.co.ke/
 * License:           GPLv2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       change-default-role-dynamically-acf-role-based-conditions-on-user-new-edit-form
 *
 * @package ACFDynamicUserRole
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

if ( ! defined( 'ACFDUR_VERSION' ) ) {
	define( 'ACFDUR_VERSION', '2.0.0' );
}
if ( ! defined( 'ACFDUR_MIN_PHP' ) ) {
	define( 'ACFDUR_MIN_PHP', '7.4' );
}
if ( ! defined( 'ACFDUR_MIN_WP' ) ) {
	define( 'ACFDUR_MIN_WP', '6.3' );
}
if ( ! defined( 'ACFDUR_PLUGIN_FILE' ) ) {
	define( 'ACFDUR_PLUGIN_FILE', __FILE__ );
}
if ( ! defined( 'ACFDUR_PLUGIN_DIR' ) ) {
	define( 'ACFDUR_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
}
if ( ! defined( 'ACFDUR_PLUGIN_URL' ) ) {
	define( 'ACFDUR_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
}

/**
 * Display an admin notice when the server PHP or WordPress version is below minimum requirements.
 *
 * @return void
 */
function acfdur_render_env_notice() {
	if ( ! current_user_can( 'activate_plugins' ) ) {
		return;
	}

	global $wp_version;
	$messages = array();

	if ( version_compare( PHP_VERSION, ACFDUR_MIN_PHP, '<' ) ) {
		$messages[] = sprintf(
			/* translators: 1: Required PHP version, 2: Current PHP version. */
			__( 'ACF: Dynamic User Role requires PHP %1$s or higher (current: %2$s).', 'change-default-role-dynamically-acf-role-based-conditions-on-user-new-edit-form' ),
			ACFDUR_MIN_PHP,
			PHP_VERSION
		);
	}

	if ( isset( $wp_version ) && version_compare( (string) $wp_version, ACFDUR_MIN_WP, '<' ) ) {
		$messages[] = sprintf(
			/* translators: 1: Required WordPress version, 2: Current WordPress version. */
			__( 'ACF: Dynamic User Role requires WordPress %1$s or higher (current: %2$s).', 'change-default-role-dynamically-acf-role-based-conditions-on-user-new-edit-form' ),
			ACFDUR_MIN_WP,
			(string) $wp_version
		);
	}

	if ( empty( $messages ) ) {
		return;
	}

	printf(
		'<div class="notice notice-error"><p>%s</p></div>',
		esc_html( implode( ' ', $messages ) )
	);
}

/**
 * Verify minimum PHP and WordPress versions before loading plugin classes.
 *
 * @return bool
 */
function acfdur_environment_supported() {
	global $wp_version;

	$php_ok = version_compare( PHP_VERSION, ACFDUR_MIN_PHP, '>=' );
	$wp_ok  = ! isset( $wp_version ) || version_compare( (string) $wp_version, ACFDUR_MIN_WP, '>=' );

	if ( ! $php_ok || ! $wp_ok ) {
		add_action( 'admin_notices', 'acfdur_render_env_notice' );
		add_action( 'network_admin_notices', 'acfdur_render_env_notice' );
		return false;
	}

	return true;
}

if ( acfdur_environment_supported() ) {
	require_once ACFDUR_PLUGIN_DIR . 'includes/class-acfdur-plugin.php';

	add_action(
		'plugins_loaded',
		static function () {
			ACFDUR_Plugin::get_instance();
		},
		20
	);
}
