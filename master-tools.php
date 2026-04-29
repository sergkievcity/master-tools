<?php
/*
Plugin Name: Master Tools
Description: Master Tools provides file editing, database management, header/body/footer code inserts, robots.txt/htaccess editor, custom redirects and WordPress security hardening features — all in one place.
Author: Serhii Kudelia
Version: 1.0.0
Requires at least: 6.0
Requires PHP: 7.4
Tested up to: 6.9
Text Domain: master-tools
Domain Path: /languages/
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html
*/

// Exit if accessed directly
if (! defined('ABSPATH')) exit;

/** Current plugin version. */
define('WMT_VERSION', '1.0.0');

/** Absolute path to the plugin directory, with trailing slash. */
define('WMT_PLUGIN_DIR', plugin_dir_path(__FILE__));

/** URL to the plugin directory, with trailing slash. */
define('WMT_PLUGIN_URL', plugin_dir_url(__FILE__));


require_once WMT_PLUGIN_DIR . 'includes/class-main.php';

/**
 * Initialises the plugin by instantiating the main class.
 *
 * Hooked to `plugins_loaded` so all active plugins are available
 * before the plugin bootstraps.
 *
 * @since 1.0.0
 * @return void
 */
function wpmt_init()
{
    new WebmasterTools\WebmasterTools();
}
add_action('plugins_loaded', 'wpmt_init');
