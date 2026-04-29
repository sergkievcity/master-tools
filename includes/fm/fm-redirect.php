<?php
// phpcs:ignore PluginCheck.CodeAnalysis.DirectFileAccessDetection.missing_direct_file_access_protection -- intentional entry point; access is controlled by current_user_can() check below.
// Intermediary script that forwards authentication fields to Tiny File Manager.
// wp_redirect() cannot carry a POST body, so we render a hidden form pre-filled
// with the incoming POST fields (login, password, nonces, etc.) and auto-submit
// it via JavaScript — this hands the credentials to the file manager in one request.

$wpmt_wp_load_dir = __FILE__;
$wpmt_depth = 0;

while (!file_exists($wpmt_wp_load_dir . '/wp-load.php') && dirname($wpmt_wp_load_dir) !== $wpmt_wp_load_dir && $wpmt_depth < 10) {
    $wpmt_wp_load_dir = dirname($wpmt_wp_load_dir);
    $wpmt_depth++;
}
require_once $wpmt_wp_load_dir . '/wp-load.php';

if (!defined('ABSPATH') || !current_user_can('manage_options')) {
    wp_die('Access denied: insufficient permissions');
}
// phpcs:ignore WordPress.Security.NonceVerification.Missing -- file is protected by current_user_can() check above.
$wpmt_post_data = $_POST;

$wpmt_redirect_url = esc_url_raw(wp_unslash($_POST['redirect_url'] ?? '')); // phpcs:ignore WordPress.Security.NonceVerification.Missing

if (
    !wp_http_validate_url($wpmt_redirect_url) ||
    wp_parse_url($wpmt_redirect_url, PHP_URL_HOST) !== wp_parse_url(home_url(), PHP_URL_HOST)
) {
    wp_die('Invalid redirect URL');
}

echo '<form id="redirectForm" method="POST" action="' . esc_url($wpmt_redirect_url) . '">';

foreach ($wpmt_post_data as $wpmt_key => $wpmt_value) {
    echo '<input type="hidden" name="' . esc_attr($wpmt_key) . '" value="' . esc_attr($wpmt_value) . '">';
}

echo '</form>';
echo '<script>document.getElementById("redirectForm").submit();</script>';
exit;
