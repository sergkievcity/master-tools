# Master Tools — WordPress Plugin

All-in-one webmaster toolkit: file manager, database manager, code inserts, redirects, robots.txt / .htaccess editor and security hardening.

## Features

### File Manager
Browse, edit, upload and delete files directly from the WordPress admin. Access is protected by WordPress authentication and an optional standalone auth mode with a time-limited secure token — useful when you need file access even if WordPress itself is broken.

### Database Manager
Powered by [Adminer 5.4.1](https://www.adminer.org). Manage your database tables, run queries and export data without leaving the admin panel. Like the File Manager, it supports a standalone auth mode for emergency access.

### Code Inserts
Inject arbitrary code into `<head>`, `<body>` (after the opening tag), or the footer of every page — useful for analytics scripts, tag managers, or custom CSS/JS.

### Redirects
Create URL redirect rules with support for:
- Plain URL matching
- Regular expressions with capture group substitution (`{1}`, `{2}`, …)
- Per-rule HTTP status codes (301, 302, 303, 307, 308)
- Priority ordering
- Global lowercase URL enforcement
- Global trailing slash normalisation

### robots.txt Editor
Override the default WordPress robots.txt with your own custom content.

### .htaccess Editor
Edit your `.htaccess` file directly from the admin without FTP access.

### Security Hardening
- Custom login URL (replaces `wp-login.php`)
- Login attempt limiting with configurable lockout duration
- Force SSL for wp-admin
- Disable automatic core, plugin, theme and translation updates
- Disable XML-RPC
- Disable REST API (unauthenticated access)
- Disable RSS and Atom feeds
- Disable comments site-wide
- Disable the theme and plugin file editor
- Removes the WordPress version generator tag from `<head>`

## Installation

1. Download the latest release zip from the [Releases](../../releases) page.
2. In WordPress admin go to **Plugins → Add New → Upload Plugin**.
3. Upload the zip, then click **Activate**.

Or manually:

1. Extract the zip and upload the `master-tools` folder to `/wp-content/plugins/`.
2. Activate through the **Plugins** menu.
3. Navigate to **Master Tools** in the admin sidebar.

## Requirements

- WordPress 6.0+
- PHP 7.4+

## Security

The File Manager and Database Manager are protected by multiple layers:

1. WordPress authentication — only administrators (`manage_options`) can access these tools.
2. Nonce verification on every request.
3. An optional standalone auth mode that generates a unique, time-limited gate file with a secure token stored in an `HttpOnly`, `SameSite=Strict` cookie. Intended for emergency use only — disable when not needed.

## Third-party libraries

| Library | Version | License |
|---|---|---|
| [Adminer](https://www.adminer.org) | 5.4.1 | Apache 2.0 / GPL 2 |
| [Tiny File Manager](https://github.com/prasathmani/tinyfilemanager) | 2.5.3 | MIT |

## License

GPLv2 or later — see [LICENSE](LICENSE)
