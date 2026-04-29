<?php
// phpcs:ignore PluginCheck.CodeAnalysis.DirectFileAccessDetection.missing_direct_file_access_protection -- intentional entry point; access is controlled by the two-path check below.
// Start a session if one is not already active (needed for nonce storage).
if (!session_id()) session_start();

// Capture the call stack early — used below to verify the calling file identity.
$wpmt_backtrace = debug_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS, 2); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_debug_backtrace

// Pre-read superglobals before WordPress loads (WP functions not available yet).
$wpmt_script_filename = isset($_SERVER['SCRIPT_FILENAME']) ? $_SERVER['SCRIPT_FILENAME'] : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized,WordPress.Security.ValidatedSanitizedInput.MissingUnslash
$wpmt_db_auth_cookie  = isset($_COOKIE['db_auth_token']) ? $_COOKIE['db_auth_token'] : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized,WordPress.Security.ValidatedSanitizedInput.MissingUnslash

// --- Access control ---
// Two valid entry points:
//   1. Direct browser request via the WordPress admin (WPMT_TOOL_ACCESS_GRANTED not set).
//   2. Internal include from a storage file with a valid auth token (WPMT_TOOL_ACCESS_GRANTED set).

if (!defined('WPMT_TOOL_ACCESS_GRANTED')) {
    // Direct access path: bootstrap WordPress and run a full permission check.
    $wpmt_wp_load_dir = __FILE__;
    $wpmt_depth = 0;

    while (!file_exists($wpmt_wp_load_dir . '/wp-load.php') && dirname($wpmt_wp_load_dir) !== $wpmt_wp_load_dir && $wpmt_depth < 10) {
        $wpmt_wp_load_dir = dirname($wpmt_wp_load_dir);
        $wpmt_depth++;
    }
    require_once $wpmt_wp_load_dir . '/wp-load.php';

    // Now that WP is loaded, sanitize the pre-read superglobals.
    $wpmt_script_filename = sanitize_text_field(wp_unslash($wpmt_script_filename));
    $wpmt_db_auth_cookie  = sanitize_text_field(wp_unslash($wpmt_db_auth_cookie));

    // Remove WordPress's shutdown ob_end_flush handler to prevent conflicts
    // with Adminer's internal output buffering. Must be called after wp-load.php.
    remove_action('shutdown', 'wp_ob_end_flush_all', 1);

    if (
        !defined('ABSPATH') ||
        !is_user_logged_in() || !current_user_can('manage_options') || // User must be an authenticated administrator.
        !isset($_SESSION['db_manager_nonce']) || !wp_verify_nonce($_SESSION['db_manager_nonce'], 'db_manager_nonce') // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
        || basename(__FILE__) !== basename($wpmt_script_filename) // Must be the entry-point file, not an include.
    ) {
        wp_die('Access denied');
    }
    // Direct access granted — Adminer will use its own login form.
    define('ADMINER_JS', WMT_PLUGIN_URL . 'includes/db-manager/src/adminer.js');
    define('ADMINER_CSS', WMT_PLUGIN_URL . 'includes/db-manager/src/adminer.css');
} elseif (
    // Internal include path: verify the caller is a legitimate storage file
    // and that the cookie auth token matches the server-side token.
    defined('WPMT_TOOL_ACCESS_GRANTED')
    && isset($state_data['expired']) && (int) $state_data['expired'] >= time() // Auth token must not be expired.
    && ! empty($wpmt_script_filename) && isset($wpmt_backtrace[0]['file']) && realpath($wpmt_script_filename) === $wpmt_backtrace[0]['file'] // Entry-point file must match the actual script.
    && dirname(realpath($wpmt_script_filename)) === realpath(__DIR__ . '/storage/') // Caller must reside in the storage directory.
    && basename(__FILE__) !== basename($wpmt_script_filename) // Must be an include, not a direct hit on this file.
    && ! empty($wpmt_db_auth_cookie) && isset($state_data['auth_token']) && hash_equals($state_data['auth_token'], $wpmt_db_auth_cookie) // Cookie token must match the server-side token (timing-safe compare).
) {
    // Internal include granted — inject DB credentials and UI config from state data
    // so Adminer connects automatically without showing the login form.
    define('DB_NAME', $state_data['db_name']);
    define('DB_USER', $state_data['db_user']);
    define('DB_PASSWORD', $state_data['db_password']);
    define('DB_HOST', $state_data['db_host']);
    define('WPMT_USER_LOCALE', $state_data['user_locale']);
    define('ADMINER_JS', $state_data['plugin_url'] . 'includes/db-manager/src/adminer.js');
    define('ADMINER_CSS', $state_data['plugin_url'] . 'includes/db-manager/src/adminer.css');
    define('WPMT_ADMIN_LABEL', $state_data['admin_label']);
    define('WPMT_ADMIN_URL', $state_data['admin_url']);
    define('WPMT_LOGIN_TEXT', $state_data['login_text']);
} else {
    // Neither condition met — deny access.
    http_response_code(403);
    exit;
}

// Register the Adminer customizer only once to avoid redeclaration errors.
if (!function_exists('adminer_object')) {
    function adminer_object()
    {
        include_once __DIR__ . '/class-adminer-customizer.php';
        return new AdminerCustomizer();
    }
}

require_once __DIR__ . '/adminer.php';
