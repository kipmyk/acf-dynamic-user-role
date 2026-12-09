=== ACF: Dynamic User Role ===
Contributors: mikekipruto, nathanbowen
Donate link: https://www.buymeacoffee.com/kipmyk
Tags: acf, advanced-custom-fields, user-role, conditional-logic, users
Requires at least: 6.3
Tested up to: 7.2
Stable tag: 2.0.0
Requires PHP: 7.4
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Dynamically update role-based ACF and SCF field groups on Add New User and Edit User screens—zero page reloads and zero database mutations before saving.

== Description ==

By default, WordPress and Advanced Custom Fields (ACF) only evaluate **User Role** location rules when the **Add New User** (`user-new.php`) or **Edit User** (`user-edit.php`) screen first loads. Changing the **Role** dropdown does not reveal or hide role-specific custom fields until after the user is created or saved.

**ACF: Dynamic User Role** solves this cleanly and safely. Whenever you switch a user's role on the Add New User, Edit User, or Profile screen, matching ACF or Secure Custom Fields (SCF) field groups update instantly in place—with **no page reload** and **no premature database changes**.

= Key Features =

* **Zero-Reload Field Switching:** Updates role-based custom fields smoothly in place while preserving everything you have already typed (username, email, password, bio, and persistent ACF fields).
* **Zero Side Effects Before Saving:** Never modifies your site's `default_role` option or changes the target user's stored role until you actually click **Add New User** or **Update User**.
* **ACF Free, ACF Pro & Secure Custom Fields (SCF) Ready:** Automatically detects ACF or SCF and re-initializes complex field types (Repeaters, Date Pickers, Select2, Conditional Logic) when fields load.
* **Multi-Role Plugin Compatible:** Works with WordPress core's Role dropdown as well as multi-role checkboxes from popular plugins like **Members** and **User Role Editor**.
* **Lightweight & Scoped:** Pure vanilla JavaScript and CSS that loads **only** on `user-new.php`, `user-edit.php`, and `profile.php`—zero frontend footprint.
* **Developer Friendly:** Includes `acfdur_field_groups` and `acfdur_enabled_screens` filters for custom workflows.

= How to Set Up ACF Location Rules =

1. Open **ACF → Field Groups** and create or edit a field group.
2. Under **Settings → Location Rules**, set **User Role** `is equal to` your target role (e.g., *Editor*, *Author*, or a custom role).
3. Visit **Users → Add New** or edit any existing user and change the **Role** dropdown—your matching field groups appear or hide immediately.

= Support & Documentation =

* Documentation: [mike.co.ke](https://mike.co.ke/wordpress-category/acf-dynamic-user-role/)
* Support Forum: [WordPress.org Support](https://wordpress.org/support/plugin/change-default-role-dynamically-acf-role-based-conditions-on-user-new-edit-form/)

== Installation ==

1. Upload the plugin folder to `/wp-content/plugins/` or install **ACF: Dynamic User Role** directly from **Plugins → Add New** in your WordPress dashboard.
2. Activate the plugin through the **Plugins** menu in WordPress.
3. Ensure **Advanced Custom Fields (Free or Pro)** or **Secure Custom Fields (SCF)** is active and at least one field group uses a **User Role** location rule.
4. Go to **Users → Add New** or edit an existing user and change the **Role** dropdown to see matching field groups update dynamically.

== Frequently Asked Questions ==

= Why would I use this plugin? =

WordPress and ACF do not refresh role-conditional custom fields when you change the Role selector on Add New User or Edit User screens. This plugin evaluates the selected role dynamically so administrators can fill in role-specific fields immediately before saving the user.

= Does changing the Role dropdown change the user's role immediately? =

No. As of version 2.0.0, changing the Role dropdown only previews and loads the matching ACF/SCF field groups in place. The user's role (and your site's default role setting) is never modified until you submit the WordPress form.

= Does it work with ACF Free, ACF Pro, and Secure Custom Fields (SCF)? =

Yes. It uses the standard `acf_get_field_groups()` and `acf_render_fields()` APIs supported by ACF Free, ACF Pro, and Secure Custom Fields (SCF).

= I installed the plugin, why don't my fields update when I change roles? =

Make sure that:
1. ACF or SCF is active.
2. Your field group's Location Rules use **User Role** (and optionally **User Form** set to *Add* or *Add / Edit*).
3. Your account has permission to create users (`create_users`) or change user roles (`edit_user` and `promote_user`).

= Does this affect my website's frontend performance? =

No. The plugin's small vanilla JS and CSS files are enqueued strictly on the WordPress admin user screens (`user-new.php`, `user-edit.php`, and `profile.php`).

== Screenshots ==

1. Dynamically switching the Role dropdown on Add New User loads matching ACF field groups in place without reloading the page.
2. Changing a user's role on Edit User updates role-based custom fields immediately while keeping unsaved inputs intact.

== Changelog ==

= 2.0.0 =
* **Security & Architecture Rewrite:** Completely removed `update_option('default_role')` and premature `$user->set_role()` mutations on dropdown change, eliminating privilege-escalation risks and accidental role changes before saving.
* **Zero-Reload Dynamic Rendering:** Replaced full-page `window.location.reload()` with a scoped, authorized AJAX endpoint (`wp_ajax_acfdur_get_user_fields`) that evaluates `acf_get_field_groups()` natively for the selected role(s) and updates fields in place.
* **Preserved Form Inputs:** Keeps all typed user fields and persistent ACF inputs intact when switching roles, and re-initializes ACF JavaScript fields automatically.
* **Strict Authorization & Validation:** Added `check_ajax_referer()`, explicit `create_users` / `edit_user` + `promote_user` capability checks, and strict role validation against `get_editable_roles()`.
* **Multi-Role Compatibility:** Added support for multi-role checkboxes from Members and User Role Editor.
* **ACF & SCF Support:** Added clean dependency detection with a dismissible admin notice if neither ACF nor SCF is active.
* **Vanilla Core & Accessibility:** Rewrote frontend script in pure vanilla ES6+ with `aria-live="polite"` status announcements, `prefers-reduced-motion` support, and scoped asset loading only on user screens.
* **Developer Hooks:** Added `acfdur_field_groups` and `acfdur_enabled_screens` filters.
* **Compatibility:** Tested with WordPress 7.2 and PHP 7.4 through PHP 8.6.

= 1.0.8 =
* Fixed minor bugs and tested on ACF 6.3.0.1.

= 1.0.7 =
* Fixed typo and tested on ACF 6.0.7.

= 1.0.6 =
* Refactored code and tested on WordPress 6.1.1 and ACF 6.0.1.

= 1.0.5 =
* Tested on WordPress 6.0.3.

= 1.0.4 =
* Refactored code and fixed minor bug.

= 1.0.3 =
* Tested on WordPress 5.9.3 and latest ACF version.

= 1.0.2 =
* Minor plugin changes.

= 1.0.1 =
* Updated plugin name and synchronized short description.

= 1.0 =
* Initial release.

== Upgrade Notice ==

= 2.0.0 =
Major security and UX upgrade: zero-reload dynamic field switching, no premature role or default_role database changes, multi-role plugin support, and full PHP 7.4–8.6 & WordPress 7.2 compatibility.
