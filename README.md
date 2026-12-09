# ACF: Dynamic User Role

![ACF: Dynamic User Role Banner](.wordpress-org/banner-1544x500.png)

Dynamically update role-based **Advanced Custom Fields (ACF)** and **Secure Custom Fields (SCF)** field groups on WordPress **Add New User** (`user-new.php`), **Edit User** (`user-edit.php`), and **Profile** (`profile.php`) screens—with **zero page reloads** and **zero premature database changes**.

[![WordPress.org](https://img.shields.io/badge/WordPress.org-Plugin%20Directory-21759b)](https://wordpress.org/plugins/change-default-role-dynamically-acf-role-based-conditions-on-user-new-edit-form/)
[![License: GPLv2+](https://img.shields.io/badge/License-GPLv2%2B-blue.svg)](https://www.gnu.org/licenses/gpl-2.0.html)
[![PHP 7.4–8.6](https://img.shields.io/badge/PHP-7.4%20--%208.6-777bb4)](https://www.php.net/)

## Why Use ACF: Dynamic User Role?

By default, WordPress and ACF only evaluate **User Role** location rules when the user form first loads. Changing the **Role** dropdown does not reveal or hide role-specific custom fields until after the user is created or saved.

**ACF: Dynamic User Role** evaluates matching ACF/SCF field groups in real time whenever you change the selected role, rendering them smoothly in place while preserving everything you have already typed.

## Key Features

- **Zero-Reload Field Switching:** Updates matching ACF/SCF field groups in place without reloading the page.
- **Zero Side Effects Before Saving:** Never modifies `wp_options.default_role` or alters the user's stored role until you submit the WordPress form.
- **Preserves Unsaved Inputs:** Keeps username, email, password, bio, and persistent ACF inputs intact when switching roles, and re-initializes ACF JavaScript fields automatically (`acf.doAction('append', ...)`).
- **ACF Free, ACF Pro & SCF Ready:** Automatically detects ACF or Secure Custom Fields (SCF) and shows a clean dismissible notice if neither is active.
- **Multi-Role Plugin Compatible:** Works with WordPress core's `select#role` dropdown as well as multi-role checkboxes from **Members** and **User Role Editor**.
- **Strict Security & Scoped Assets:** Nonce-verified, capability-gated (`create_users`, `edit_user`, `promote_user`), allow-listed against `get_editable_roles()`, with pure vanilla ES6+ JS and CSS loaded **only** on user screens.

## Installation

1. Install **ACF: Dynamic User Role** from the [WordPress.org Plugin Directory](https://wordpress.org/plugins/change-default-role-dynamically-acf-role-based-conditions-on-user-new-edit-form/) or upload this folder to `/wp-content/plugins/`.
2. Activate the plugin in **Plugins → Installed Plugins**.
3. Create or edit an ACF/SCF field group with a **User Role** location rule (e.g. `User Role is equal to Editor`).
4. Visit **Users → Add New** or edit any user and change the **Role** dropdown.

## Developer Hooks

| Filter | Description |
| :--- | :--- |
| `acfdur_field_groups` | Filter the matched ACF/SCF field groups (`$field_groups, $valid_roles, $user_id, $view`) before rendering. |
| `acfdur_enabled_screens` | Filter the admin `$pagenow` screens where the plugin loads its assets (default: `user-new.php`, `user-edit.php`, `profile.php`). |

## Links & Support

- **Documentation:** [mike.co.ke](https://mike.co.ke/wordpress-category/acf-dynamic-user-role/)
- **WordPress.org Listing:** [ACF: Dynamic User Role](https://wordpress.org/plugins/change-default-role-dynamically-acf-role-based-conditions-on-user-new-edit-form/)
- **Bug Reports & Feature Requests:** [Open an Issue](https://github.com/kipmyk/acf-dynamic-user-role/issues/new)

## License

Licensed under the [GPLv2 or later](https://www.gnu.org/licenses/gpl-2.0.html).
