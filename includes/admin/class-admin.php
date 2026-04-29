<?php

namespace WebmasterTools\Admin;

// Exit if accessed directly
if (! defined('ABSPATH')) exit;

require_once 'class-admin-menu.php';
require_once 'class-settings.php';
require_once 'class-settings-fields.php';

/**
 * Admin layer bootstrap class.
 *
 * Wires up the WordPress admin hooks needed to register the plugin's
 * menu pages, settings, and minor UI tweaks.
 *
 * @package WebmasterTools\Admin
 * @since   1.0.0
 */
class Admin
{
    /**
     * Container with all instantiated plugin modules.
     *
     * @since 1.0.0
     * @var object
     */
    private $modules;

    /**
     * Constructor.
     *
     * Stores the modules container and registers admin hooks.
     *
     * @since 1.0.0
     *
     * @param object $modules Container with instantiated plugin modules.
     */
    public function __construct($modules)
    {
        $this->modules = $modules;
        $this->init_hooks();
    }

    /**
     * Registers all WordPress admin hooks.
     *
     * @since 1.0.0
     * @return void
     */
    private function init_hooks()
    {
        add_action('admin_menu', [$this, 'register_menu']);
        add_action('admin_init', [$this, 'register_settings']);
        // Remove the WP footer text only on the tool pages that render full-page iframes
        // (File Manager and DB Manager), where the footer would overlap the iframe content.
        $page = sanitize_text_field(wp_unslash($_GET['page'] ?? '')); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        if (in_array($page, ['web-tools-fm', 'web-tools-db'], true)) {
            add_filter('admin_footer_text', [$this, 'remove_wp_footer_admin']);
            add_filter('update_footer', [$this, 'remove_wp_footer_admin'], 11);
        }
    }

    /**
     * Instantiates the admin menu class to register all plugin menu pages.
     *
     * Callback for the `admin_menu` action.
     *
     * @since 1.0.0
     * @return void
     */
    public function register_menu()
    {
        new AdminMenu($this->modules);
    }

    /**
     * Instantiates the settings and settings fields classes.
     *
     * Callback for the `admin_init` action. Registers all option groups,
     * sections, and fields via the WordPress Settings API.
     *
     * @since 1.0.0
     * @return void
     */
    public function register_settings()
    {
        new Settings($this->modules);
        new SettingsFields($this->modules);
    }

    /**
     * Clears the default WordPress admin footer text.
     *
     * Callback for the `admin_footer_text` filter.
     *
     * @since 1.0.0
     * @return void
     */
    public function remove_wp_footer_admin()
    {
        echo '';
    }
}
