=== Master Tools ===
Contributors: sergiikudelia
Tags: file-manager, database-manager, security, redirects, code-inserts
Requires at least: 6.0
Tested up to: 6.9
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

All-in-one webmaster toolkit: file manager, database manager, code inserts, redirects, robots.txt, .htaccess editor and security hardening.

== Description ==

Master Tools brings together the most essential site management features in a single plugin — no need to install five separate tools.

**File Manager**
Browse, edit, upload and delete files directly from the WordPress admin. Access is protected by WordPress authentication and an optional standalone auth mode with a time-limited secure token — useful when you need file access even if WordPress itself is broken.

**Database Manager**
Powered by Adminer 5.4.1. Manage your database tables, run queries and export data without leaving the admin panel. Like the File Manager, it supports a standalone auth mode for emergency access.

**Code Inserts**
Inject arbitrary code into `<head>`, `<body>` (after the opening tag), or the footer of every page — useful for analytics scripts, tag managers, or custom CSS/JS.

**Redirects**
Create URL redirect rules with support for:
- Plain URL matching
- Regular expressions with capture group substitution (`{1}`, `{2}`, …)
- Per-rule HTTP status codes (301, 302, 303, 307, 308)
- Priority ordering
- Global lowercase URL enforcement
- Global trailing slash normalisation

**robots.txt Editor**
Override the default WordPress robots.txt with your own custom content.

**.htaccess Editor**
Edit your `.htaccess` file directly from the admin without FTP access.

**Security Hardening**
- Custom login URL (replaces `wp-login.php`)
- Login attempt limiting with configurable lockout duration
- Force SSL for wp-admin
- Disable automatic core, plugin, theme and translation updates (hides admin update notifications)
- Disable XML-RPC (blocks access to `xmlrpc.php` and removes discovery links from `<head>`)
- Disable REST API (blocks unauthenticated access to `/wp-json/` and removes discovery links)
- Disable RSS and Atom feeds (redirects feed URLs and removes feed links from `<head>`)
- Disable comments site-wide
- Disable the theme and plugin file editor (`DISALLOW_FILE_EDIT`)
- Always removes the WordPress version generator tag from `<head>`

== Security ==

The File Manager and Database Manager are protected by multiple layers:

1. WordPress authentication — only administrators (`manage_options`) can access these tools.
2. Nonce verification on every request.
3. An optional standalone auth mode that generates a unique, time-limited gate file with a secure token stored in an `HttpOnly`, `SameSite=Strict` cookie. This mode is intended for emergency use only and should be disabled when not needed.

== Third-party libraries ==

This plugin bundles the following open-source libraries:

* **Adminer** 5.4.1 — database management tool.
  License: Apache 2.0 / GPL 2.
  Source: https://www.adminer.org

* **Tiny File Manager** 2.5.3 — web-based file manager.
  License: MIT.
  Source: https://github.com/prasathmani/tinyfilemanager

== Installation ==

1. Upload the `master-tools` folder to `/wp-content/plugins/`.
2. Activate the plugin through the **Plugins** menu in WordPress.
3. Navigate to **Master Tools** in the admin sidebar.

== Frequently Asked Questions ==

= Is it safe to use the File Manager and Database Manager? =

Yes, when used correctly. Both tools require administrator privileges and nonce verification. The optional standalone auth mode adds an additional time-limited token layer but should only be enabled when you specifically need it.

= Can I use this plugin on a multisite installation? =

The plugin is not tested for multisite and is currently intended for single-site use only.

= What happens if I enable the custom login URL and forget it? =

The custom login URL is stored in the database. You can recover it by connecting directly to your database and reading the `web_tools_security_option` option from the `wp_options` table.

== Changelog ==

= 1.0.0 =
* Initial release.

== Upgrade Notice ==

= 1.0.0 =
Initial release.
