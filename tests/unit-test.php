<?php
/**
 * Standalone unit tests for ACF: Dynamic User Role (runs under strict E_ALL on PHP 7.4–8.6).
 *
 * @package ACFDynamicUserRole
 */

declare(strict_types=1);

error_reporting( E_ALL );

define( 'ABSPATH', dirname( __DIR__ ) . '/' );
define( 'ACFDUR_VERSION', '2.0.0' );
define( 'ACFDUR_MIN_PHP', '7.4' );
define( 'ACFDUR_MIN_WP', '6.3' );
define( 'ACFDUR_PLUGIN_FILE', dirname( __DIR__ ) . '/acf-dynamic-change-on-user-creation.php' );
define( 'ACFDUR_PLUGIN_DIR', dirname( __DIR__ ) . '/' );
define( 'ACFDUR_PLUGIN_URL', 'https://example.com/wp-content/plugins/acf-dynamic-user-role/' );

class ACFDUR_Test_JSON_Response extends RuntimeException {
	public $success;
	public $data;
	public $status;

	public function __construct( $success, $data, $status = 200 ) {
		parent::__construct( $success ? 'json_success' : 'json_error' );
		$this->success = (bool) $success;
		$this->data    = $data;
		$this->status  = (int) $status;
	}
}

if ( ! class_exists( 'WP_User' ) ) {
	class WP_User {
		public $ID    = 1;
		public $roles = array( 'administrator' );
		public $caps  = array();

		public function __construct( $id = 1, $roles = array( 'administrator' ), $caps = array() ) {
			$this->ID    = $id;
			$this->roles = $roles;
			$this->caps  = $caps;
		}
	}
}

$GLOBALS['wp_test_is_multisite']  = false;
$GLOBALS['wp_test_current_uid']   = 1;
$GLOBALS['wp_test_options']       = array( 'default_role' => 'subscriber' );
$GLOBALS['wp_test_actions']       = array();
$GLOBALS['wp_test_filters']       = array();
$GLOBALS['wp_test_styles']        = array();
$GLOBALS['wp_test_scripts']       = array();
$GLOBALS['wp_test_localized']     = array();
$GLOBALS['wp_test_role_updates']  = 0;
$GLOBALS['wp_test_option_writes'] = 0;
$GLOBALS['wp_test_acf_enabled']   = true;
$GLOBALS['wp_test_users']         = array(
	1 => new WP_User(
		1,
		array( 'administrator' ),
		array(
			'activate_plugins' => true,
			'create_users'     => true,
			'edit_user'        => true,
			'promote_user'     => true,
		)
	),
	2 => new WP_User(
		2,
		array( 'editor' ),
		array(
			'edit_posts' => true,
		)
	),
);
$GLOBALS['wp_test_field_groups']  = array(
	array(
		'key'                   => 'group_editor',
		'title'                 => 'Editorial Details',
		'style'                 => 'default',
		'instruction_placement' => 'label',
		'roles'                 => array( 'editor' ),
	),
	array(
		'key'                   => 'group_shared',
		'title'                 => 'Staff Directory',
		'style'                 => 'default',
		'instruction_placement' => 'label',
		'roles'                 => array( 'editor', 'author' ),
	),
	array(
		'key'                   => 'group_global',
		'title'                 => 'Global Profile Note',
		'style'                 => 'default',
		'instruction_placement' => 'label',
		'roles'                 => array(),
	),
);

function is_multisite() {
	return $GLOBALS['wp_test_is_multisite'];
}
function get_current_user_id() {
	return (int) $GLOBALS['wp_test_current_uid'];
}
function get_userdata( $user_id ) {
	$uid = (int) $user_id;
	return isset( $GLOBALS['wp_test_users'][ $uid ] ) ? $GLOBALS['wp_test_users'][ $uid ] : false;
}
function current_user_can( $cap, ...$args ) {
	$user = get_userdata( get_current_user_id() );
	if ( ! $user ) {
		return false;
	}
	return ! empty( $user->caps[ $cap ] );
}
function get_editable_roles() {
	return array(
		'administrator' => array( 'name' => 'Administrator' ),
		'editor'        => array( 'name' => 'Editor' ),
		'author'        => array( 'name' => 'Author' ),
		'subscriber'    => array( 'name' => 'Subscriber' ),
	);
}
function get_option( $name, $default = false ) {
	return array_key_exists( $name, $GLOBALS['wp_test_options'] ) ? $GLOBALS['wp_test_options'][ $name ] : $default;
}
function update_option( $name, $value ) {
	++$GLOBALS['wp_test_option_writes'];
	$GLOBALS['wp_test_options'][ $name ] = $value;
	return true;
}
function add_action( $hook, $cb, $prio = 10, $args = 1 ) {
	$GLOBALS['wp_test_actions'][ $hook ][ $prio ][] = $cb;
}
function add_filter( $hook, $cb, $prio = 10, $args = 1 ) {
	$GLOBALS['wp_test_filters'][ $hook ][ $prio ][] = $cb;
}
function apply_filters( $hook, $value, ...$args ) {
	if ( empty( $GLOBALS['wp_test_filters'][ $hook ] ) ) {
		return $value;
	}
	ksort( $GLOBALS['wp_test_filters'][ $hook ] );
	foreach ( $GLOBALS['wp_test_filters'][ $hook ] as $callbacks ) {
		foreach ( $callbacks as $cb ) {
			$value = $cb( $value, ...$args );
		}
	}
	return $value;
}
function absint( $maybeint ) {
	return abs( (int) $maybeint );
}
function wp_unslash( $value ) {
	return is_string( $value ) ? stripslashes( $value ) : $value;
}
function sanitize_key( $key ) {
	return preg_replace( '/[^a-z0-9_\-]/', '', strtolower( (string) $key ) );
}
function sanitize_file_name( $filename ) {
	return preg_replace( '/[^a-zA-Z0-9._\-]/', '', (string) $filename );
}
function admin_url( $path = '' ) {
	return 'https://example.com/wp-admin/' . ltrim( (string) $path, '/' );
}
function wp_create_nonce( $action = -1 ) {
	return 'nonce_' . $action;
}
function check_ajax_referer( $action = -1, $query_arg = false, $stop = true ) {
	$key   = $query_arg ? $query_arg : '_ajax_nonce';
	$token = isset( $_POST[ $key ] ) ? (string) $_POST[ $key ] : '';
	if ( wp_create_nonce( $action ) !== $token ) {
		throw new ACFDUR_Test_JSON_Response( false, array( 'message' => 'Bad nonce' ), 403 );
	}
	return 1;
}
function wp_send_json_error( $data = null, $status_code = 400 ) {
	throw new ACFDUR_Test_JSON_Response( false, $data, $status_code );
}
function wp_send_json_success( $data = null, $status_code = 200 ) {
	throw new ACFDUR_Test_JSON_Response( true, $data, $status_code );
}
function wp_enqueue_style( $handle, $src = '', $deps = array(), $ver = false ) {
	$GLOBALS['wp_test_styles'][ $handle ] = $src;
}
function wp_enqueue_script( $handle, $src = '', $deps = array(), $ver = false, $in_footer = false ) {
	$GLOBALS['wp_test_scripts'][ $handle ] = $src;
}
function wp_localize_script( $handle, $object_name, $l10n ) {
	$GLOBALS['wp_test_localized'][ $handle ] = array(
		'object' => $object_name,
		'data'   => $l10n,
	);
}
function __( $text, $domain = 'default' ) {
	return (string) $text;
}
function _n( $single, $plural, $number, $domain = 'default' ) {
	return ( 1 === (int) $number ) ? $single : $plural;
}
function esc_html__( $text, $domain = 'default' ) {
	return htmlspecialchars( (string) $text, ENT_QUOTES, 'UTF-8' );
}
function esc_html( $text ) {
	return htmlspecialchars( (string) $text, ENT_QUOTES, 'UTF-8' );
}

// ACF / SCF API stubs.
function acf_get_field_groups( $filter = array() ) {
	$role = isset( $filter['user_role'] ) ? (string) $filter['user_role'] : '';
	$out  = array();
	foreach ( $GLOBALS['wp_test_field_groups'] as $group ) {
		if ( empty( $group['roles'] ) || ( '' !== $role && in_array( $role, $group['roles'], true ) ) ) {
			$out[] = $group;
		}
	}
	return $out;
}
function acf_get_fields( $field_group ) {
	return array(
		array(
			'key'   => 'field_' . $field_group['key'],
			'label' => $field_group['title'] . ' Field',
			'name'  => 'meta_' . $field_group['key'],
		),
	);
}
function acf_get_field_group_title( $field_group ) {
	return isset( $field_group['title'] ) ? $field_group['title'] : '';
}
function acf_form_data( $args ) {
	echo '<div class="acf-form-data" data-post-id="' . esc_html( $args['post_id'] ) . '"></div>';
}
function acf_render_fields( $fields, $post_id, $el, $placement, $args ) {
	foreach ( $fields as $field ) {
		echo '<tr><th>' . esc_html( $field['label'] ) . '</th><td><input name="acf[' . esc_html( $field['key'] ) . ']" aria-label="' . esc_html( $field['label'] ) . '" value=""></td></tr>';
	}
}

require_once ABSPATH . 'includes/class-acfdur-plugin.php';

$plugin = ACFDUR_Plugin::get_instance();
$passed = 0;
$failed = 0;

$assert = static function ( $condition, $label ) use ( &$passed, &$failed ) {
	if ( $condition ) {
		++$passed;
		echo "PASS: {$label}\n";
	} else {
		++$failed;
		fwrite( STDERR, "FAIL: {$label}\n" );
	}
};

// 1. ACF/SCF detection & screen allow-list sanitization.
$assert( true === ACFDUR_Plugin::is_acf_available(), 'is_acf_available returns true when ACF/SCF API functions exist' );

add_filter(
	'acfdur_enabled_screens',
	static function ( $screens ) {
		$screens[] = array( 'bad-non-scalar' );
		$screens[] = 'users-custom.php';
		return $screens;
	}
);
$screens = ACFDUR_Plugin::get_enabled_screens();
$assert(
	in_array( 'user-new.php', $screens, true ) && in_array( 'users-custom.php', $screens, true ) && 4 === count( $screens ),
	'get_enabled_screens sanitizes filtered screens and ignores non-scalar items'
);

// 2. Scoped asset enqueueing (only on user screens, never elsewhere).
$GLOBALS['wp_test_styles']  = array();
$GLOBALS['wp_test_scripts'] = array();
$plugin->enqueue_admin_assets( 'edit.php' );
$assert( empty( $GLOBALS['wp_test_scripts'] ) && empty( $GLOBALS['wp_test_styles'] ), 'Assets are NOT enqueued on unrelated admin screens' );

$plugin->enqueue_admin_assets( 'user-new.php' );
$assert(
	isset( $GLOBALS['wp_test_scripts']['acfdur-admin'], $GLOBALS['wp_test_styles']['acfdur-admin'], $GLOBALS['wp_test_localized']['acfdur-admin'] )
	&& 'add' === $GLOBALS['wp_test_localized']['acfdur-admin']['data']['view'],
	'Assets and localized config enqueue cleanly on user-new.php'
);

// 3. Container rendering + aria-live status region.
$GLOBALS['pagenow'] = 'user-new.php';
ob_start();
$plugin->open_new_user_container();
$plugin->close_fields_container();
$container_html = (string) ob_get_clean();
$assert(
	false !== strpos( $container_html, 'id="acfdur-fields-container"' )
	&& false !== strpos( $container_html, 'aria-live="polite"' ),
	'Container and accessible aria-live status region render cleanly'
);

// 4. AJAX endpoint: zero side effects & multi-role deduplication.
$_POST = array(
	'nonce'   => wp_create_nonce( ACFDUR_Plugin::NONCE_ACTION ),
	'view'    => 'add',
	'user_id' => '0',
	'roles'   => array( 'editor', 'author', 'hacker_role', array( 'bad' ) ),
);
try {
	$plugin->ajax_get_user_fields();
	$assert( false, 'AJAX should emit JSON response' );
} catch ( ACFDUR_Test_JSON_Response $res ) {
	$assert(
		$res->success
		&& 3 === $res->data['count']
		&& false !== strpos( $res->data['html'], 'Editorial Details' )
		&& false !== strpos( $res->data['html'], 'Staff Directory' )
		&& 0 === $GLOBALS['wp_test_option_writes'],
		'AJAX returns deduplicated multi-role ACF fields without mutating wp_options'
	);
}

// 5. Strict authorization boundaries: unprivileged Editor rejected (403).
$GLOBALS['wp_test_current_uid'] = 2;
try {
	$plugin->ajax_get_user_fields();
	$assert( false, 'Unprivileged user must be blocked' );
} catch ( ACFDUR_Test_JSON_Response $res ) {
	$assert( ! $res->success && 403 === $res->status, 'Users without create_users receive 403 error' );
}

// 6. Edit view requires edit_user + promote_user and valid user_id.
$GLOBALS['wp_test_current_uid'] = 1;
$_POST['view']                  = 'edit';
$_POST['user_id']               = '9999';
try {
	$plugin->ajax_get_user_fields();
	$assert( false, 'Invalid user_id must fail' );
} catch ( ACFDUR_Test_JSON_Response $res ) {
	$assert( ! $res->success && 400 === $res->status, 'Edit view rejects nonexistent user_id with 400' );
}

// 7. Multisite blocks view=add on AJAX just like UI container.
$GLOBALS['wp_test_is_multisite'] = true;
$_POST['view']                   = 'add';
try {
	$plugin->ajax_get_user_fields();
	$assert( false, 'Multisite add-view must be rejected' );
} catch ( ACFDUR_Test_JSON_Response $res ) {
	$assert( ! $res->success && 403 === $res->status, 'Multisite rejects add view with 403' );
}
$GLOBALS['wp_test_is_multisite'] = false;

echo "\nTotal passed: {$passed}, failed: {$failed}\n";
exit( $failed > 0 ? 1 : 0 );
