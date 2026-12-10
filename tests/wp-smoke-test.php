<?php
/**
 * WordPress core + ACF/SCF integration smoke test executed via `wp eval-file` in CI.
 *
 * Usage:
 *   wp eval-file tests/wp-smoke-test.php no-acf
 *   wp eval-file tests/wp-smoke-test.php with-acf
 *
 * @package ACFDynamicUserRole
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit( 1 );
}

$acfdur_mode   = isset( $args[0] ) ? sanitize_key( (string) $args[0] ) : 'with-acf';
$acfdur_assert = static function ( $condition, $label ) {
	if ( ! $condition ) {
		WP_CLI::error( "Smoke test failed: {$label}" );
	}
	WP_CLI::log( "PASS [{$label}]" );
};

$acfdur_assert( class_exists( 'ACFDUR_Plugin' ), 'ACFDUR_Plugin class loaded' );
wp_set_current_user( 1 );

$acfdur_plugin = ACFDUR_Plugin::get_instance();

if ( 'no-acf' === $acfdur_mode ) {
	$acfdur_assert( false === ACFDUR_Plugin::is_acf_available(), 'Detects missing ACF/SCF cleanly' );
	ob_start();
	$acfdur_plugin->render_missing_acf_notice();
	$acfdur_notice = (string) ob_get_clean();
	$acfdur_assert( false !== strpos( $acfdur_notice, 'notice-warning' ), 'Missing ACF/SCF warning renders cleanly' );
	return;
}

// Running with ACF Free or Secure Custom Fields (SCF) active.
$acfdur_assert( true === ACFDUR_Plugin::is_acf_available(), 'Detects active ACF or SCF runtime' );

if ( function_exists( 'acf_add_local_field_group' ) ) {
	acf_add_local_field_group(
		array(
			'key'      => 'group_acfdur_ci_editor',
			'title'    => 'CI Editor Extra Profile',
			'fields'   => array(
				array(
					'key'   => 'field_acfdur_ci_bio',
					'label' => 'Editorial Bio',
					'name'  => 'ci_editorial_bio',
					'type'  => 'text',
				),
			),
			'location' => array(
				array(
					array(
						'param'    => 'user_role',
						'operator' => '==',
						'value'    => 'editor',
					),
				),
			),
		)
	);
}

$acfdur_editor_groups     = acf_get_field_groups(
	array(
		'user_id'   => 'new',
		'user_form' => 'add',
		'user_role' => 'editor',
	)
);
$acfdur_subscriber_groups = acf_get_field_groups(
	array(
		'user_id'   => 'new',
		'user_form' => 'add',
		'user_role' => 'subscriber',
	)
);

$acfdur_editor_keys     = wp_list_pluck( $acfdur_editor_groups, 'key' );
$acfdur_subscriber_keys = wp_list_pluck( $acfdur_subscriber_groups, 'key' );

$acfdur_assert( in_array( 'group_acfdur_ci_editor', $acfdur_editor_keys, true ), 'ACF/SCF evaluates user_role=editor match dynamically' );
$acfdur_assert( ! in_array( 'group_acfdur_ci_editor', $acfdur_subscriber_keys, true ), 'ACF/SCF excludes editor group when user_role=subscriber' );

// Verify asset scoping and zero DB mutation guarantees.
$acfdur_default_before = get_option( 'default_role' );
$acfdur_plugin->enqueue_admin_assets( 'index.php' );
$acfdur_assert( ! wp_script_is( 'acfdur-admin', 'enqueued' ), 'Script not enqueued on Dashboard' );

$acfdur_plugin->enqueue_admin_assets( 'user-new.php' );
$acfdur_assert( wp_script_is( 'acfdur-admin', 'enqueued' ) && wp_style_is( 'acfdur-admin', 'enqueued' ), 'JS and CSS enqueue cleanly on user-new.php' );

global $pagenow;
$acfdur_prev_pagenow = $pagenow;
$pagenow             = 'user-new.php';
ob_start();
$acfdur_plugin->open_new_user_container();
$acfdur_plugin->close_fields_container();
$acfdur_container_html = (string) ob_get_clean();
$pagenow               = $acfdur_prev_pagenow;

$acfdur_assert(
	false !== strpos( $acfdur_container_html, 'acfdur-fields-container' )
	&& false !== strpos( $acfdur_container_html, 'acfdur-status' ),
	'Form container and status live region render cleanly'
);
$acfdur_assert( get_option( 'default_role' ) === $acfdur_default_before, 'Site default_role remains completely unchanged' );
