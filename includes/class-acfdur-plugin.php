<?php
/**
 * Class ACFDUR_Plugin
 *
 * Handles zero-reload, zero-side-effect dynamic evaluation and rendering of
 * role-based ACF / SCF field groups on WordPress user creation and edit screens.
 *
 * @package ACFDynamicUserRole
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

if ( ! class_exists( 'ACFDUR_Plugin' ) ) {

	/**
	 * Main plugin controller for ACF: Dynamic User Role.
	 */
	class ACFDUR_Plugin {

		/**
		 * Nonce action name for AJAX field-group fetches.
		 *
		 * @var string
		 */
		const NONCE_ACTION = 'acfdur_get_user_fields';

		/**
		 * Singleton instance.
		 *
		 * @var ACFDUR_Plugin|null
		 */
		private static $instance = null;

		/**
		 * Retrieve or instantiate the singleton instance.
		 *
		 * @return ACFDUR_Plugin
		 */
		public static function get_instance() {
			if ( null === self::$instance ) {
				self::$instance = new self();
			}
			return self::$instance;
		}

		/**
		 * Constructor: wire up hooks or dependency notice.
		 */
		private function __construct() {
			if ( ! self::is_acf_available() ) {
				add_action( 'admin_notices', array( $this, 'render_missing_acf_notice' ) );
				add_action( 'network_admin_notices', array( $this, 'render_missing_acf_notice' ) );
				return;
			}

			// Wrap ACF's user form output (ACF_Form_User renders at priority 10).
			add_action( 'user_new_form', array( $this, 'open_new_user_container' ), 9 );
			add_action( 'user_new_form', array( $this, 'close_fields_container' ), 11 );

			add_action( 'edit_user_profile', array( $this, 'open_edit_user_container' ), 9 );
			add_action( 'edit_user_profile', array( $this, 'close_fields_container' ), 11 );

			add_action( 'show_user_profile', array( $this, 'open_edit_user_container' ), 9 );
			add_action( 'show_user_profile', array( $this, 'close_fields_container' ), 11 );

			// Scoped assets & AJAX endpoint.
			add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_assets' ) );
			add_action( 'wp_ajax_acfdur_get_user_fields', array( $this, 'ajax_get_user_fields' ) );
		}

		/**
		 * Check whether ACF Free, ACF Pro, or Secure Custom Fields (SCF) is active.
		 *
		 * @return bool
		 */
		public static function is_acf_available() {
			return function_exists( 'acf_get_field_groups' )
				&& function_exists( 'acf_get_fields' )
				&& function_exists( 'acf_render_fields' );
		}

		/**
		 * Display a dismissible notice when neither ACF nor SCF is active.
		 *
		 * @return void
		 */
		public function render_missing_acf_notice() {
			if ( ! current_user_can( 'activate_plugins' ) ) {
				return;
			}

			printf(
				'<div class="notice notice-warning is-dismissible"><p>%s</p></div>',
				esc_html__( 'ACF: Dynamic User Role requires Advanced Custom Fields (Free or Pro) or Secure Custom Fields (SCF) to be installed and active.', 'change-default-role-dynamically-acf-role-based-conditions-on-user-new-edit-form' )
			);
		}

		/**
		 * Return the list of admin screens where dynamic role field switching is enabled.
		 *
		 * @return string[]
		 */
		public static function get_enabled_screens() {
			$screens = array( 'user-new.php', 'user-edit.php', 'profile.php' );

			/**
			 * Filter the admin screens where ACF: Dynamic User Role loads its assets.
			 *
			 * @since 2.0.0
			 *
			 * @param string[] $screens Array of admin $pagenow filenames.
			 */
			$filtered = apply_filters( 'acfdur_enabled_screens', $screens );

			if ( ! is_array( $filtered ) ) {
				return $screens;
			}

			$clean = array();
			foreach ( $filtered as $screen ) {
				if ( is_scalar( $screen ) ) {
					$screen_str = sanitize_file_name( (string) $screen );
					if ( '' !== $screen_str ) {
						$clean[] = $screen_str;
					}
				}
			}

			return array_values( array_unique( $clean ) );
		}

		/**
		 * Open the dynamic fields container on user-new.php.
		 *
		 * @return void
		 */
		public function open_new_user_container() {
			if ( is_multisite() || ! current_user_can( 'create_users' ) ) {
				return;
			}

			echo '<div id="acfdur-fields-container" class="acfdur-fields-container" data-acfdur-view="add" data-acfdur-user-id="0">';
		}

		/**
		 * Open the dynamic fields container on user-edit.php and profile.php.
		 *
		 * @param WP_User $user The user being edited.
		 * @return void
		 */
		public function open_edit_user_container( $user ) {
			if ( ! is_object( $user ) || empty( $user->ID ) ) {
				return;
			}

			$user_id = absint( $user->ID );
			if ( ! current_user_can( 'edit_user', $user_id ) || ! current_user_can( 'promote_user', $user_id ) ) {
				return;
			}

			printf(
				'<div id="acfdur-fields-container" class="acfdur-fields-container" data-acfdur-view="edit" data-acfdur-user-id="%d">',
				$user_id // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Cast via absint().
			);
		}

		/**
		 * Close the dynamic fields container and render an accessible live status region.
		 *
		 * @param mixed $user Optional WP_User object on edit/profile hooks.
		 * @return void
		 */
		public function close_fields_container( $user = null ) {
			global $pagenow;

			if ( 'user-new.php' === $pagenow ) {
				if ( is_multisite() || ! current_user_can( 'create_users' ) ) {
					return;
				}
			} else {
				if ( ! is_object( $user ) || empty( $user->ID ) ) {
					return;
				}
				$user_id = absint( $user->ID );
				if ( ! current_user_can( 'edit_user', $user_id ) || ! current_user_can( 'promote_user', $user_id ) ) {
					return;
				}
			}

			echo '</div>';
			echo '<div id="acfdur-status" class="acfdur-status" role="status" aria-live="polite" aria-atomic="true"></div>';
		}

		/**
		 * Enqueue scoped vanilla CSS and ES6+ JS only on enabled user screens.
		 *
		 * @param string $hook_suffix Current admin page hook suffix.
		 * @return void
		 */
		public function enqueue_admin_assets( $hook_suffix ) {
			$enabled_screens = self::get_enabled_screens();
			if ( ! in_array( (string) $hook_suffix, $enabled_screens, true ) ) {
				return;
			}

			// Multisite user-new.php does not render ACF user fields.
			if ( 'user-new.php' === $hook_suffix && is_multisite() ) {
				return;
			}

			$view    = ( 'user-new.php' === $hook_suffix ) ? 'add' : 'edit';
			$user_id = 0;

			if ( 'add' === $view ) {
				if ( ! current_user_can( 'create_users' ) ) {
					return;
				}
			} else {
				$user_id = $this->resolve_edited_user_id( (string) $hook_suffix );
				if ( $user_id <= 0 || ! current_user_can( 'edit_user', $user_id ) || ! current_user_can( 'promote_user', $user_id ) ) {
					return;
				}
			}

			wp_enqueue_style(
				'acfdur-admin',
				ACFDUR_PLUGIN_URL . 'assets/css/acfdur-admin.css',
				array(),
				ACFDUR_VERSION
			);

			wp_enqueue_script(
				'acfdur-admin',
				ACFDUR_PLUGIN_URL . 'assets/js/acfdur-admin.js',
				array(),
				ACFDUR_VERSION,
				true
			);

			wp_localize_script(
				'acfdur-admin',
				'acfdurConfig',
				array(
					'ajaxUrl' => admin_url( 'admin-ajax.php' ),
					'nonce'   => wp_create_nonce( self::NONCE_ACTION ),
					'action'  => 'acfdur_get_user_fields',
					'view'    => $view,
					'userId'  => $user_id,
					'i18n'    => array(
						'loading' => __( 'Updating custom fields for selected role…', 'change-default-role-dynamically-acf-role-based-conditions-on-user-new-edit-form' ),
						'error'   => __( 'Could not update custom fields. Please try selecting the role again.', 'change-default-role-dynamically-acf-role-based-conditions-on-user-new-edit-form' ),
					),
				)
			);
		}

		/**
		 * Resolve the user ID being edited on user-edit.php or profile.php.
		 *
		 * @param string $hook_suffix Current admin page filename.
		 * @return int
		 */
		private function resolve_edited_user_id( $hook_suffix ) {
			if ( 'profile.php' === $hook_suffix ) {
				return get_current_user_id();
			}

			// phpcs:ignore WordPress.Security.NonceVerification.Recommended
			if ( isset( $_GET['user_id'] ) && is_scalar( $_GET['user_id'] ) ) {
				// phpcs:ignore WordPress.Security.NonceVerification.Recommended
				return absint( $_GET['user_id'] );
			}

			return 0;
		}

		/**
		 * AJAX handler: evaluate and render matching ACF/SCF field groups for the selected role(s)
		 * without mutating wp_options.default_role or the user's stored role.
		 *
		 * @return void
		 */
		public function ajax_get_user_fields() {
			check_ajax_referer( self::NONCE_ACTION, 'nonce' );

			$raw_view = isset( $_POST['view'] ) && is_scalar( $_POST['view'] )
				? sanitize_key( wp_unslash( (string) $_POST['view'] ) )
				: 'add';
			$view     = in_array( $raw_view, array( 'add', 'edit' ), true ) ? $raw_view : 'add';

			$user_id = isset( $_POST['user_id'] ) && is_scalar( $_POST['user_id'] )
				? absint( $_POST['user_id'] )
				: 0;

			// Enforce explicit WordPress capability checks per screen context.
			if ( 'add' === $view ) {
				if ( is_multisite() || ! current_user_can( 'create_users' ) ) {
					wp_send_json_error(
						array( 'message' => __( 'You do not have permission to create users.', 'change-default-role-dynamically-acf-role-based-conditions-on-user-new-edit-form' ) ),
						403
					);
				}
				$user_id = 0;
			} else {
				if ( $user_id <= 0 || ! get_userdata( $user_id ) ) {
					wp_send_json_error(
						array( 'message' => __( 'Invalid user specified.', 'change-default-role-dynamically-acf-role-based-conditions-on-user-new-edit-form' ) ),
						400
					);
				}
				if ( ! current_user_can( 'edit_user', $user_id ) || ! current_user_can( 'promote_user', $user_id ) ) {
					wp_send_json_error(
						array( 'message' => __( 'You do not have permission to change roles for this user.', 'change-default-role-dynamically-acf-role-based-conditions-on-user-new-edit-form' ) ),
						403
					);
				}
			}

			// Validate submitted role(s) strictly against editable roles.
			if ( ! function_exists( 'get_editable_roles' ) ) {
				require_once ABSPATH . 'wp-admin/includes/user.php';
			}

			$editable_roles = array_keys( get_editable_roles() );
			$raw_roles      = array();

			if ( isset( $_POST['roles'] ) && is_array( $_POST['roles'] ) ) {
				// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Each element is scalar-checked and sanitized below.
				$raw_roles = array_slice( wp_unslash( $_POST['roles'] ), 0, 50 );
			} elseif ( isset( $_POST['role'] ) && is_scalar( $_POST['role'] ) ) {
				$raw_roles = array( sanitize_key( wp_unslash( (string) $_POST['role'] ) ) );
			}

			$valid_roles = array();
			foreach ( $raw_roles as $role_item ) {
				if ( ! is_scalar( $role_item ) ) {
					continue;
				}
				$role_slug = sanitize_key( (string) $role_item );
				if ( in_array( $role_slug, $editable_roles, true ) ) {
					$valid_roles[] = $role_slug;
				}
			}
			$valid_roles = array_values( array_unique( $valid_roles ) );

			// Evaluate matching field groups across all selected roles (deduplicated by key).
			$matched_groups = array();
			if ( ! empty( $valid_roles ) ) {
				foreach ( $valid_roles as $role_slug ) {
					$groups = acf_get_field_groups(
						array(
							'user_id'   => $user_id > 0 ? $user_id : 'new',
							'user_form' => $view,
							'user_role' => $role_slug,
						)
					);

					if ( is_array( $groups ) ) {
						foreach ( $groups as $group ) {
							if ( is_array( $group ) && ! empty( $group['key'] ) ) {
								$matched_groups[ $group['key'] ] = $group;
							}
						}
					}
				}
			} else {
				// No role selected (e.g. "-- No role for this site --"): match only non-role-restricted groups.
				$groups = acf_get_field_groups(
					array(
						'user_id'   => $user_id > 0 ? $user_id : 'new',
						'user_form' => $view,
						'user_role' => '',
					)
				);

				if ( is_array( $groups ) ) {
					foreach ( $groups as $group ) {
						if ( is_array( $group ) && ! empty( $group['key'] ) ) {
							$matched_groups[ $group['key'] ] = $group;
						}
					}
				}
			}

			$field_groups = array_values( $matched_groups );

			/**
			 * Filter the resolved ACF/SCF field groups before rendering them for the selected role(s).
			 *
			 * @since 2.0.0
			 *
			 * @param array    $field_groups Matched field group arrays.
			 * @param string[] $valid_roles  Validated role slugs currently selected.
			 * @param int      $user_id      Edited user ID (0 on Add New User).
			 * @param string   $view         Form view ('add' or 'edit').
			 */
			$field_groups = apply_filters( 'acfdur_field_groups', $field_groups, $valid_roles, $user_id, $view );
			if ( ! is_array( $field_groups ) ) {
				$field_groups = array();
			}

			$post_id   = 'user_' . $user_id;
			$render_id = $user_id > 0 ? $post_id : 'user_0/' . $view;

			ob_start();

			if ( ! empty( $field_groups ) ) {
				if ( function_exists( 'acf_form_data' ) ) {
					acf_form_data(
						array(
							'screen'     => 'user',
							'post_id'    => $post_id,
							'validation' => 1,
						)
					);
				}

				foreach ( $field_groups as $field_group ) {
					$fields = acf_get_fields( $field_group );
					if ( empty( $fields ) ) {
						continue;
					}

					$style = isset( $field_group['style'] ) ? (string) $field_group['style'] : 'default';
					if ( 'default' === $style ) {
						$title = function_exists( 'acf_get_field_group_title' )
							? acf_get_field_group_title( $field_group )
							: ( isset( $field_group['title'] ) ? (string) $field_group['title'] : '' );
						if ( '' !== $title ) {
							echo '<h2>' . esc_html( $title ) . '</h2>';
						}
					}

					$instruction_placement = isset( $field_group['instruction_placement'] )
						? (string) $field_group['instruction_placement']
						: 'label';

					echo '<div class="table-container acfdur-table-wrap"><table class="form-table"><tbody>';
					acf_render_fields( $fields, $post_id, 'tr', $instruction_placement, array( 'render_id' => $render_id ) );
					echo '</tbody></table></div>';
				}
			}

			$html  = (string) ob_get_clean();
			$count = count( $field_groups );

			$message = $count > 0
				? sprintf(
					/* translators: %d: number of matching custom field groups. */
					_n( 'Loaded %d custom field group for the selected role.', 'Loaded %d custom field groups for the selected role.', $count, 'change-default-role-dynamically-acf-role-based-conditions-on-user-new-edit-form' ),
					$count
				)
				: __( 'No custom field groups apply to the selected role.', 'change-default-role-dynamically-acf-role-based-conditions-on-user-new-edit-form' );

			wp_send_json_success(
				array(
					'html'    => $html,
					'count'   => $count,
					'message' => $message,
				)
			);
		}
	}
}
