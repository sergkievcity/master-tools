<?php

namespace WebmasterTools\Admin;

// Exit if accessed directly
if (! defined('ABSPATH')) exit;

/**
 * Registers the plugin's admin menu and submenu pages.
 *
 * Adds a top-level menu entry with subpages for File Manager, DB Manager,
 * Inserts, Redirects, and Security.
 *
 * @package WebmasterTools\Admin
 * @since   1.0.0
 */
class AdminMenu
{
    private $WebToolsInserts, $RedirectsHandler;

    /**
     * Constructor.
     *
     * Stores module references and registers the admin menu.
     *
     * @since 1.0.0
     *
     * @param object $modules Container with instantiated plugin modules.
     */
    public function __construct($modules)
    {
        $this->WebToolsInserts  = $modules->WebToolsInserts;
        $this->RedirectsHandler = $modules->RedirectsHandler;
        $this->admin_menu();
    }

    /**
     * Registers the top-level menu and all submenu pages.
     *
     * File Manager is used as the top-level entry point so its slug
     * doubles as the parent for all submenus.
     *
     * @since 1.0.0
     * @return void
     */
    public function admin_menu()
    {
        // File Manager page: tabbed view with a main iframe tab and a settings tab.
        $fm_callback = function () {
            wpmt_manager_page([
                'main'     => [
                    'title'    => __('Main', 'master-tools'),
                    'callback' => 'wpmt_fm_main_tab',
                ],
                'settings' => [
                    'title'    => __('Settings', 'master-tools'),
                    'callback' => 'wpmt_managers_page_template',
                    'params'   => ['fm_settings_group', 'fm-settings', null, null, null, 'fm-settings-form'],
                ],
            ], __('File Manager', 'master-tools'), 'web-tools-fm');
        };

        // DB Manager page: tabbed view with a main iframe tab and a settings tab.
        $db_callback = function () {
            wpmt_manager_page([
                'main'     => [
                    'title'    => __('Main', 'master-tools'),
                    'callback' => 'wpmt_dbm_main_tab',
                ],
                'settings' => [
                    'title'    => __('Settings', 'master-tools'),
                    'callback' => 'wpmt_managers_page_template',
                    'params'   => ['db_manager_settings', 'db-manager-settings', null, null, null, 'db-settings-form'],
                ],
            ], __('DB Manager', 'master-tools'), 'web-tools-db');
        };

        add_menu_page(
            __('Master Tools', 'master-tools'),
            __('Master Tools', 'master-tools'),
            'manage_options',
            'web-tools-fm',
            $fm_callback,
            WMT_PLUGIN_URL . 'assets/img/webm-tools.svg',
            90
        );

        add_submenu_page('web-tools-fm', __('File Manager', 'master-tools'), __('File Manager', 'master-tools'), 'manage_options', 'web-tools-fm', $fm_callback);
        add_submenu_page('web-tools-fm', __('DB Manager', 'master-tools'),   __('DB Manager', 'master-tools'),   'manage_options', 'web-tools-db', $db_callback);
        add_submenu_page('web-tools-fm', __('Inserts', 'master-tools'),      __('Inserts', 'master-tools'),      'manage_options', 'web-tools-inserts',   array($this->WebToolsInserts, 'inserts_page'));
        add_submenu_page('web-tools-fm', __('Redirects', 'master-tools'),    __('Redirects', 'master-tools'),    'manage_options', 'web-tools-redirects', array($this->RedirectsHandler, 'redirect_manager_page'));
        add_submenu_page('web-tools-fm', __('Security', 'master-tools'),     __('Security', 'master-tools'),     'manage_options', 'web-tools-security',  array($this, 'web_tools_security_page'));
    }

    /**
     * Renders the Security settings page.
     *
     * @since 1.0.0
     * @return void
     */
    public function web_tools_security_page()
    {
        wpmt_managers_page_template('security_settings', 'security-settings', __('Security Settings', 'master-tools'));
    }
}
