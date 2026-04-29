<?php

namespace WebmasterTools\Admin;

// Exit if accessed directly
if (! defined('ABSPATH')) exit;

/**
 * Registers all plugin settings sections and fields via the WordPress Settings API.
 *
 * @package WebmasterTools\Admin
 * @since   1.0.0
 */
class Settings
{
    private $StorageManager, $SecurityManager;

    /**
     * Constructor.
     *
     * Stores module references and registers all settings.
     *
     * @since 1.0.0
     *
     * @param object $modules Container with instantiated plugin modules.
     */
    public function __construct($modules)
    {
        $this->StorageManager  = $modules->StorageManager;
        $this->SecurityManager = $modules->SecurityManager;
        $this->add_settings();
    }

    /**
     * Registers all settings sections and options for the plugin.
     *
     * Sections are registered per admin page slug and options are bound
     * to their respective option groups. File Manager and DB Manager settings
     * use a closure sanitise callback that delegates to StorageManager to
     * create or delete the gate file when settings are saved.
     *
     * @since 1.0.0
     * @return void
     */
    public function add_settings()
    {
        // --- Settings sections ---

        add_settings_section('insert-section', '', null, 'insert-settings');
        add_settings_section('redirects-section', __('Used to create redirects when needed', 'master-tools'), null, 'redirects-settings');
        add_settings_section('fm-settings-section', __('FM Manager settings', 'master-tools'), null, 'fm-settings');
        add_settings_section('db-manager-section', __('DB Manager Settings', 'master-tools'), null, 'db-manager-settings');

        add_settings_section('login_url_section', __('Change login URL and limit login attempts', 'master-tools'), null, 'security-settings');
        add_settings_section('force_ssl_section', __('Force SSL on admin side', 'master-tools'), null, 'security-settings');
        add_settings_section('limit_login_attempts', __('Limit login attempts', 'master-tools'), null, 'security-settings');
        add_settings_section('disable_auto_updates', __('Disable WordPress core auto updates', 'master-tools'), null, 'security-settings');
        add_settings_section('disable_feeds', __('Disable WordPress feeds', 'master-tools'), null, 'security-settings');
        add_settings_section('disable_xmlrpc', __('Disable XML-RPC', 'master-tools'), null, 'security-settings');
        add_settings_section('disable_wpjson', __('Disable REST API (wp-json)', 'master-tools'), null, 'security-settings');
        add_settings_section('rm_comments_and_editor', __('Remove comments and code editor', 'master-tools'), null, 'security-settings');

        // --- Register options ---

        register_setting('insert_fields', 'insert_fields', [
            'sanitize_callback' => function ($data) {
                if (!is_array($data)) return [];
                return [
                    // Code insert fields intentionally store raw HTML/JS/CSS — admin-only capability.
                    'header_include'   => isset($data['header_include'])   ? wp_unslash($data['header_include'])   : '',
                    'body_include'     => isset($data['body_include'])     ? wp_unslash($data['body_include'])     : '',
                    'footer_include'   => isset($data['footer_include'])   ? wp_unslash($data['footer_include'])   : '',
                    'robots_txt_on'    => isset($data['robots_txt_on'])    ? absint($data['robots_txt_on'])        : 0,
                    'robots_txt_content' => isset($data['robots_txt_content']) ? sanitize_textarea_field(wp_unslash($data['robots_txt_content'])) : '',
                ];
            },
        ]);

        register_setting('redirect_fields', 'uppercase_redirect', ['sanitize_callback' => 'absint']);
        register_setting('redirect_fields', 'normalize_slash',    ['sanitize_callback' => 'absint']);
        register_setting('redirect_fields', 'redirect_fields', [
            'sanitize_callback' => function ($data) {
                if (!is_array($data)) return [];
                $sanitized = [];
                foreach ($data as $key => $row) {
                    if (!is_array($row)) continue;
                    $sanitized[$key] = [
                        'from_url'     => isset($row['from_url'])     ? sanitize_text_field(wp_unslash($row['from_url']))  : '',
                        'to_url'       => isset($row['to_url'])       ? sanitize_text_field(wp_unslash($row['to_url']))    : '',
                        'http_code'    => isset($row['http_code'])    ? absint($row['http_code'])                          : 301,
                        'to_lowercase' => isset($row['to_lowercase']) ? absint($row['to_lowercase'])                       : 0,
                        'reg_exp'      => isset($row['reg_exp'])      ? absint($row['reg_exp'])                            : 0,
                        'target_var'   => isset($row['target_var'])   ? absint($row['target_var'])                         : 0,
                        'priority'     => isset($row['priority'])     ? absint($row['priority'])                           : 0,
                    ];
                }
                return $sanitized;
            },
        ]);

        register_setting('security_settings', 'web_tools_security_option', array($this->SecurityManager, 'sanitize_callback'));

        // File Manager: on save, create or delete the storage gate file via StorageManager.
        register_setting('fm_settings_group', 'fm_settings', function ($data) {
            $args = array(
                'folder'  => 'includes/fm/storage/',
                'entry'   => '/wp-fm.php',
                'session' => array('filename_key' => 'auth_fm_filename'),
            );
            return $this->StorageManager->file_settings_handler($data, $args);
        });

        // DB Manager: on save, create or delete the storage gate file via StorageManager.
        register_setting('db_manager_settings', 'db_manager_settings', function ($data) {
            $args = array(
                'folder'  => 'includes/db-manager/storage/',
                'entry'   => '/db-manager.php',
                'session' => array('filename_key' => 'auth_db_filename'),
            );
            return $this->StorageManager->file_settings_handler($data, $args);
        });
    }
}
