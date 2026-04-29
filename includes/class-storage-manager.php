<?php

namespace WebmasterTools\Modules;

// Exit if accessed directly
if (! defined('ABSPATH')) exit;

/**
 * Manages the lifecycle of storage gate files for File Manager and Database Manager.
 *
 * Storage gate files are dynamically generated PHP files placed in the tool's
 * storage/ directory. They embed the auth token, expiry timestamp, and (for DB Manager)
 * database credentials, then include the real tool entry point. This allows the tool
 * to be accessed without exposing credentials in the URL or the admin UI.
 *
 * @package WebmasterTools\Modules
 * @since   1.0.0
 */
class StorageManager
{
    /**
     * Sanitise settings input and create or delete the storage gate file accordingly.
     *
     * Called as a sanitise_callback for the settings field registration.
     * If auth is disabled, deletes any existing gate file and clears related fields.
     * If auth is enabled and a filename + token are present, creates the gate file.
     *
     * @since 1.0.0
     *
     * @param array $input Raw settings input from the options form.
     * @param array $args  Tool-specific arguments (folder path, entry point, etc.).
     * @return array Sanitised settings array.
     */
    public function file_settings_handler($input, $args)
    {
        $auth_enabled = isset($input['auth_form_on']) && $input['auth_form_on'] == '1' || isset($input['db_manager_auth']) && $input['db_manager_auth'] == '1';
        if (!$auth_enabled) {
            $this->delete_auth_file($input['auth_form_filename'], $args);
            $fields_to_clear = ['token', 'expiry', 'access_level', 'file_path'];
            foreach ($fields_to_clear as $field) {
                $input[$field] = '';
            }
        } else {
            if (!empty($input['auth_form_filename']) && !empty($input['auth_token'])) {
                $this->create_auth_file($input, $args);
            }
        }

        return $input;
    }

    /**
     * Deletes the storage gate file for a given filename.
     *
     * Performs a path traversal check before deletion to ensure the resolved
     * file path stays within the expected storage directory.
     *
     * @since 1.0.0
     *
     * @param string $filename Base filename of the gate file to delete.
     * @param array  $args     Tool args; must contain 'folder' (relative path from WMT_PLUGIN_DIR).
     * @return bool True on success or if the file does not exist, false on failure.
     */
    public function delete_auth_file($filename, $args)
    {
        if (empty($filename)) {
            return false;
        }

        $file_path = WMT_PLUGIN_DIR . $args['folder'] . $filename;
        if (file_exists($file_path)) {
            $real_path   = realpath($file_path);
            $allowed_dir = realpath(WMT_PLUGIN_DIR . $args['folder']);

            // Prevent path traversal: only delete files inside the allowed directory.
            if ($real_path && strpos($real_path, $allowed_dir) === 0) {
                return wp_delete_file($file_path);
            }
        }

        return true;
    }

    /**
     * Generates and writes the storage gate file for a tool.
     *
     * The generated file:
     *   1. Defines WPMT_TOOL_ACCESS_GRANTED to signal the entry point that this is a trusted include.
     *   2. Embeds $state_data (tokens, expiry, credentials) as a PHP export.
     *   3. Resolves and includes the real tool entry point (e.g. db-manager.php or wp-fm.php).
     *
     * For DB Manager, injects database credentials and UI strings into $state_data
     * so Adminer can connect automatically without displaying the login form.
     *
     * Also sets a secure, HttpOnly, SameSite=Strict cookie containing the auth token
     * so the entry point can verify the request came from a valid gate file.
     *
     * Skips creation if the file already exists to avoid overwriting a live session.
     *
     * @since 1.0.0
     *
     * @param array $data Settings data including auth_form_filename, auth_token, expired, etc.
     * @param array $args Tool args; must contain 'folder' (storage dir) and 'entry' (entry point path).
     * @return bool True on success, false if the file exists, the path is invalid, or write fails.
     */
    public function create_auth_file(array $data, array $args): bool
    {
        if (empty($data['auth_form_filename'])) {
            return false;
        }

        $filename  = $data['auth_form_filename'];
        $dir_path  = WMT_PLUGIN_DIR . $args['folder'];
        $file_path = $dir_path . $filename;
        $real_path = realpath($dir_path) ?: $dir_path;
        $real_file = $real_path . DIRECTORY_SEPARATOR . basename($filename);

        // Prevent path traversal: abort if the resolved file path escapes the storage directory.
        if (strpos($real_file, $real_path) !== 0) {
            return false;
        }

        if (!is_dir($dir_path)) {
            if (!wp_mkdir_p($dir_path)) {
                return false;
            }
        }

        // Do not overwrite an existing gate file — it may belong to an active session.
        if (file_exists($file_path)) {
            return false;
        }

        if (isset($data['expired']) && isset($data['auth_token'])) {
            // Cookie name differs per tool so each tool has its own independent token.
            $auth_token_name = isset($data['db_manager_auth']) ? 'db_auth_token' : 'fm_auth_token';
            setcookie(
                $auth_token_name,
                $data['auth_token'],
                [
                    'expires'  => $data['expired'],
                    'path'     => '/',
                    'httponly' => true,     // Not accessible via JavaScript — prevents XSS token theft.
                    'samesite' => 'Strict', // Sent only on same-site requests — prevents CSRF.
                ]
            );
        }

        // For DB Manager: inject database credentials and UI config so Adminer
        // can auto-connect without displaying its own login form.
        if (isset($data['db_manager_auth'])) {
            $data['db_name']     = DB_NAME;
            $data['db_user']     = DB_USER;
            $data['db_password'] = DB_PASSWORD;
            $data['db_host']     = DB_HOST;
            $data['plugin_url']  = WMT_PLUGIN_URL;
            $data['user_locale'] = get_user_locale();
            $data['admin_label'] = esc_html(__('WP Admin', 'master-tools'));
            $data['admin_url']   = esc_url(admin_url());
            $data['login_text']  = esc_html(__('You are connecting to the database...', 'master-tools'));
        }

        // Strip control fields that must not be embedded in the gate file.
        unset($data['auth_form_filename']);
        unset($data['auth_form_on']);
        unset($data['db_manager_auth']);

        // Create .htaccess to protect the storage directory on first use.
        $htaccess_path = $real_path . DIRECTORY_SEPARATOR . '.htaccess';
        if (!file_exists($htaccess_path)) {
            $htaccess_content  = "Options -Indexes\n\n";
            $htaccess_content .= "RewriteEngine On\n";
            $htaccess_content .= "RewriteCond %{REQUEST_FILENAME} !-f\n";
            $htaccess_content .= "RewriteCond %{REQUEST_FILENAME} !-d\n\n";
            $htaccess_content .= "RewriteCond %{REQUEST_URI} !\.(jpg|jpeg|png|gif|css|js)$ [NC]\n";
            $htaccess_content .= "RewriteRule . index.php [L]\n";
            file_put_contents($htaccess_path, $htaccess_content, LOCK_EX);
        }

        // Build the gate file: define the access flag, embed state, then include the tool.
        $php  = "<?php\n";
        $php .= "define('WPMT_TOOL_ACCESS_GRANTED', true);\n";
        $php .= '$state_data = ' . var_export($data, true) . ";\n"; // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_var_export
        $php .= "\$file_path = dirname(__DIR__) . '{$args['entry']}';\n";
        $php .= "if (file_exists(\$file_path)) {\n";
        $php .= "require_once(\$file_path);\n";
        $php .= "} else {\n";
        $php .= "die('File not found: ' . htmlspecialchars(\$file_path));\n";
        $php .= "}\n";

        return (bool) file_put_contents($file_path, $php, LOCK_EX);
    }
}
