<?php

namespace WebmasterTools\Admin;

// Exit if accessed directly
if (! defined('ABSPATH')) exit;

/**
 * Registers all admin settings fields for the plugin's option pages.
 *
 * Each field is tied to a settings section and page slug registered in Settings.
 * Field rendering is delegated to the shared template helpers in plugin-settings-templates.php.
 *
 * @package WebmasterTools\Admin
 * @since   1.0.0
 */
class SettingsFields
{
    private $WebToolsInserts, $RedirectsHandler, $SecurityManager, $fm_settings, $db_manager_settings, $security_settings;

    /**
     * Constructor.
     *
     * Stores module references, loads saved option values, and registers all fields.
     *
     * @since 1.0.0
     *
     * @param object $modules Container with instantiated plugin modules.
     */
    public function __construct($modules)
    {
        $this->WebToolsInserts    = $modules->WebToolsInserts;
        $this->RedirectsHandler   = $modules->RedirectsHandler;
        $this->security_settings  = $modules->SecurityManager->get_settings();
        $this->fm_settings        = get_option('fm_settings', []);
        $this->db_manager_settings = get_option('db_manager_settings', []);
        $this->add_fields();
    }

    /**
     * Registers all settings fields via the WordPress Settings API.
     *
     * Fields are grouped by feature area: Inserts, Redirects, File Manager,
     * DB Manager, and Security. Conditional fields (FM/DB credentials) are
     * only registered when the corresponding auth option is enabled.
     *
     * @since 1.0.0
     * @return void
     */
    private function add_fields()
    {
        // --- Inserts ---

        add_settings_field('header_include', __('Header insert', 'master-tools'), 'wpmt_textarea_field', 'insert-settings', 'insert-section', [
            'name'        => 'insert_fields[header_include]',
            'id'          => 'header_include',
            'placeholder' => __('Paste any code here', 'master-tools'),
            'content'     => $this->WebToolsInserts->get_header_insert(),
        ]);

        add_settings_field('body_include', __('Body insert (after opening &lt;body&gt; tag)', 'master-tools'), 'wpmt_textarea_field', 'insert-settings', 'insert-section', [
            'name'        => 'insert_fields[body_include]',
            'id'          => 'body_include',
            'placeholder' => __('Paste any code here', 'master-tools'),
            'content'     => $this->WebToolsInserts->get_body_insert(),
        ]);

        add_settings_field('footer_include', __('Footer insert', 'master-tools'), 'wpmt_textarea_field', 'insert-settings', 'insert-section', [
            'name'        => 'insert_fields[footer_include]',
            'id'          => 'footer_include',
            'placeholder' => __('Paste any code here', 'master-tools'),
            'content'     => $this->WebToolsInserts->get_footer_insert(),
        ]);

        add_settings_field('robots_txt_on', __('Enable custom robots.txt', 'master-tools'), 'wpmt_checkbox', 'insert-settings', 'insert-section', [
            'name'  => 'insert_fields[robots_txt_on]',
            'value' => $this->WebToolsInserts->get_robots_state(),
            'text'  => '',
        ]);

        add_settings_field('robots_txt_content', 'robots.txt', 'wpmt_textarea_field', 'insert-settings', 'insert-section', [
            'name'        => 'insert_fields[robots_txt_content]',
            'id'          => 'robots_txt_content',
            'placeholder' => __('Paste your robots.txt content here', 'master-tools'),
            'rows'        => 30,
            'content'     => $this->WebToolsInserts->get_robots_content(),
        ]);

        add_settings_field('htaccess_content', '.htaccess', array($this->WebToolsInserts, 'get_htaccess_code'), 'insert-settings', 'insert-section', [
            'name'        => 'htaccess_content_field',
            'id'          => 'htaccess_content',
            'placeholder' => __('Paste your .htaccess content here', 'master-tools'),
            'rows'        => 30,
        ]);

        // --- Redirects ---

        add_settings_field('uppercase_redirect', __('Redirect uppercase URLs to lowercase', 'master-tools'), 'wpmt_checkbox', 'redirects-settings', 'redirects-section', [
            'name'  => 'uppercase_redirect',
            'value' => $this->RedirectsHandler->get_uppercase_redirect(),
            'text'  => __('When enabled, any URL containing uppercase letters will be redirected to its lowercase equivalent.', 'master-tools'),
        ]);

        add_settings_field('normalize_slash', __('Normalise trailing slash', 'master-tools'), 'wpmt_checkbox', 'redirects-settings', 'redirects-section', [
            'name'  => 'normalize_slash',
            'value' => $this->RedirectsHandler->get_normalize_slash(),
            'text'  => __('When enabled, a trailing slash is enforced on all redirect destination URLs.', 'master-tools'),
        ]);

        add_settings_field('redirect_field', __('Redirect rules', 'master-tools'), array($this->RedirectsHandler, 'redirect_field_HTML'), 'redirects-settings', 'redirects-section');

        // --- File Manager ---

        add_settings_field('auth_form_on', __('Enable standalone auth for File Manager', 'master-tools'), 'wpmt_checkbox', 'fm-settings', 'fm-settings-section', array(
            'value' => $this->fm_settings['auth_form_on'] ?? '',
            'name'  => 'fm_settings[auth_form_on]',
            'text'  => __('Allows access to the File Manager independently of WordPress. Use this before making risky code edits that could break the site. Creates a separate login and password for FM.', 'master-tools'),
        ));

        // Show credentials tab only when standalone auth is enabled.
        if (isset($this->fm_settings['auth_form_on']) && $this->fm_settings['auth_form_on']) {
            add_settings_field('auth_login', __('Login credentials', 'master-tools'), function () {
                wpmt_credentials_tab($this->fm_settings, array(
                    'file_prefix'   => 'fm',
                    'settings_group' => 'fm_settings',
                    'link_title'    => 'File Manager',
                    'storage'       => 'fm',
                ));
            }, 'fm-settings', 'fm-settings-section');
        }

        // --- DB Manager ---

        add_settings_field('db_manager_auth', __('Enable standalone auth for DB Manager', 'master-tools'), 'wpmt_checkbox', 'db-manager-settings', 'db-manager-section', array(
            'value' => $this->db_manager_settings['db_manager_auth'] ?? '',
            'name'  => 'db_manager_settings[db_manager_auth]',
            'text'  => __('Allows access to the DB Manager independently of WordPress. Use this before making risky database edits that could break the site. Creates a separate login and password for DB Manager.', 'master-tools'),
        ));

        // Show credentials tab only when standalone auth is enabled.
        if (isset($this->db_manager_settings['db_manager_auth']) && $this->db_manager_settings['db_manager_auth']) {
            add_settings_field('db_manager_credentials', __('Login credentials', 'master-tools'), function () {
                wpmt_credentials_tab($this->db_manager_settings, array(
                    'file_prefix'    => 'db',
                    'settings_group' => 'db_manager_settings',
                    'link_title'     => 'DB Manager',
                    'storage'        => 'db-manager',
                ));
            }, 'db-manager-settings', 'db-manager-section');
        }

        // --- Security ---

        add_settings_field('web_tools_enable_custom_login_url', __('Enable custom login URL', 'master-tools'), 'wpmt_checkbox', 'security-settings', 'login_url_section', array(
            'value' => $this->security_settings['web_tools_enable_custom_login_url'] ?? '',
            'name'  => 'web_tools_security_option[web_tools_enable_custom_login_url]',
            'text'  => __('Replaces the default wp-login.php URL with a custom one.', 'master-tools'),
        ));

        add_settings_field('web_tools_custom_login_url', __('Custom login URL slug', 'master-tools'), 'wpmt_input_field', 'security-settings', 'login_url_section', array(
            'value' => $this->security_settings['web_tools_custom_login_url'] ?? '',
            'name'  => 'web_tools_security_option[web_tools_custom_login_url]',
        ));

        add_settings_field('web_tools_force_ssl_admin', __('Force SSL on admin side', 'master-tools'), 'wpmt_checkbox', 'security-settings', 'force_ssl_section', array(
            'value' => $this->security_settings['web_tools_force_ssl_admin'] ?? '',
            'name'  => 'web_tools_security_option[web_tools_force_ssl_admin]',
            'text'  => __('Forces HTTPS for all wp-admin requests.', 'master-tools'),
        ));

        add_settings_field('web_tools_limited_login_attempts', __('Enable login attempt limiting', 'master-tools'), 'wpmt_checkbox', 'security-settings', 'limit_login_attempts', array(
            'value' => $this->security_settings['web_tools_limited_login_attempts'] ?? '',
            'name'  => 'web_tools_security_option[web_tools_limited_login_attempts]',
            'text'  => __('Enables the login limitation settings below.', 'master-tools'),
        ));

        add_settings_field('web_tools_login_attempts_num', __('Max login attempts (default: 3)', 'master-tools'), 'wpmt_input_field', 'security-settings', 'limit_login_attempts', array(
            'type'  => 'number',
            'value' => $this->security_settings['web_tools_login_attempts_num'] ?? '3',
            'name'  => 'web_tools_security_option[web_tools_login_attempts_num]',
        ));

        add_settings_field('web_tools_login_timeout', __('Lockout duration in seconds (default: 300)', 'master-tools'), 'wpmt_input_field', 'security-settings', 'limit_login_attempts', array(
            'type'  => 'number',
            'value' => $this->security_settings['web_tools_login_timeout'] ?? '300',
            'name'  => 'web_tools_security_option[web_tools_login_timeout]',
        ));

        add_settings_field('web_tools_disable_auto_updates', __('Disable WordPress auto updates', 'master-tools'), 'wpmt_checkbox', 'security-settings', 'disable_auto_updates', array(
            'value' => $this->security_settings['web_tools_disable_auto_updates'] ?? '',
            'name'  => 'web_tools_security_option[web_tools_disable_auto_updates]',
            'text'  => __('Disables automatic core and plugin updates.', 'master-tools'),
        ));

        add_settings_field('web_tools_disable_feeds', __('Disable WordPress feeds', 'master-tools'), 'wpmt_checkbox', 'security-settings', 'disable_feeds', array(
            'value' => $this->security_settings['web_tools_disable_feeds'] ?? '',
            'name'  => 'web_tools_security_option[web_tools_disable_feeds]',
            'text'  => __('Disables all RSS and Atom feeds.', 'master-tools'),
        ));

        add_settings_field('web_tools_disable_xmlrpc', __('Disable XML-RPC', 'master-tools'), 'wpmt_checkbox', 'security-settings', 'disable_xmlrpc', array(
            'value' => $this->security_settings['web_tools_disable_xmlrpc'] ?? '',
            'name'  => 'web_tools_security_option[web_tools_disable_xmlrpc]',
            'text'  => __('Disables the XML-RPC interface and removes its discovery link from &lt;head&gt;.', 'master-tools'),
        ));

        add_settings_field('web_tools_disable_wpjson', __('Disable REST API', 'master-tools'), 'wpmt_checkbox', 'security-settings', 'disable_wpjson', array(
            'value' => $this->security_settings['web_tools_disable_wpjson'] ?? '',
            'name'  => 'web_tools_security_option[web_tools_disable_wpjson]',
            'text'  => __('Disables the WordPress REST API (wp-json) and removes related &lt;head&gt; links.', 'master-tools'),
        ));

        add_settings_field('web_tools_remove_comments', __('Disable comments', 'master-tools'), 'wpmt_checkbox', 'security-settings', 'rm_comments_and_editor', array(
            'value' => $this->security_settings['web_tools_remove_comments'] ?? '',
            'name'  => 'web_tools_security_option[web_tools_remove_comments]',
            'text'  => __('Disables comments on all post types and removes the Comments menu from wp-admin.', 'master-tools'),
        ));

        add_settings_field('web_tools_remove_editor', __('Disable theme and plugin file editor', 'master-tools'), 'wpmt_checkbox', 'security-settings', 'rm_comments_and_editor', array(
            'value' => $this->security_settings['web_tools_remove_editor'] ?? '',
            'name'  => 'web_tools_security_option[web_tools_remove_editor]',
            'text'  => __('Removes the built-in code editor from wp-admin (sets DISALLOW_FILE_EDIT).', 'master-tools'),
        ));
    }
}
