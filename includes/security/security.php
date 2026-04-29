<?php

namespace WebmasterTools\Modules;

// Exit if accessed directly
if (! defined('ABSPATH')) exit;

/**
 * Handles WordPress security hardening features.
 *
 * Provides custom login URL, limited login attempts, auto-update control,
 * feed/XML-RPC/REST API disabling, and comment system removal.
 *
 * @package WebmasterTools\Modules
 * @since   1.0.0
 */
class WebToolsSecurity
{
    private $wp_login_php;
    private $settings;
    private int $login_attempts = 3;
    private int $login_timeout = 300;
    private bool $disable_auto_updates = true;

    /**
     * Constructor.
     *
     * Loads security settings, configures the custom login URL hooks,
     * applies login attempt limits, and initialises all security features.
     *
     * @since 1.0.0
     */
    public function __construct()
    {
        $this->settings = get_option('web_tools_security_option');

        // Custom login URL rewrite
        if (isset($this->settings['web_tools_custom_login_url']) && isset($this->settings['web_tools_enable_custom_login_url']) && $this->settings['web_tools_enable_custom_login_url']) {

            if (is_multisite() && ! function_exists('is_plugin_active_for_network')) {
                require_once(ABSPATH . '/wp-admin/includes/plugin.php');
            }

            $this->plugins_loaded();
            add_action('wp_loaded', array($this, 'wp_loaded'));

            add_filter('site_url', array($this, 'site_url'), 10, 4);
            add_filter('network_site_url', array($this, 'network_site_url'), 10, 3);
            add_filter('wp_redirect', array($this, 'wp_redirect'), 10, 2);

            add_filter('site_option_welcome_email', array($this, 'welcome_email'));

            remove_action('template_redirect', 'wp_redirect_admin_locations', 1000);
        }

        if ((int) ($this->settings['web_tools_login_attempts_num'] ?? 0) > 0) $this->login_attempts = $this->settings['web_tools_login_attempts_num'];
        if ((int) ($this->settings['web_tools_login_timeout'] ?? 0) > 0) $this->login_timeout = $this->settings['web_tools_login_timeout'];

        $this->init();
        if (isset($_REQUEST['settings-updated'])) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
            add_action('admin_init', array($this, 'web_tools_settings_saved'), 1000);
        }
    }

    /**
     * Registers all conditional security hooks based on saved settings.
     *
     * Handles: file editor lockdown, forced SSL for admin, login attempt limiting,
     * auto-update disabling, feed disabling, XML-RPC disabling, REST API disabling,
     * and comment system removal.
     *
     * @since 1.0.0
     * @return void
     */
    public function init()
    {
        // Disable the theme/plugin file editor in wp-admin
        if (!defined('DISALLOW_FILE_EDIT') && isset($this->settings['web_tools_remove_editor']) && $this->settings['web_tools_remove_editor']) {
            define('DISALLOW_FILE_EDIT', true); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedConstantFound
        }

        // Force HTTPS for wp-admin
        if (!defined('FORCE_SSL_ADMIN') && isset($this->settings['web_tools_force_ssl_admin']) && $this->settings['web_tools_force_ssl_admin']) {
            define('FORCE_SSL_ADMIN', true);
        }

        if (isset($this->settings['web_tools_limited_login_attempts']) && $this->settings['web_tools_limited_login_attempts']) {
            add_action('init', array($this, 'block_login_attempts'));
            add_action('wp_login_failed', array($this, 'set_login_attempts'));
            add_action('wp_login', array($this, 'reset_login_attempts'));
            add_action('init', array($this, 'set_login_attempts_val'));
            add_action('init', array($this, 'set_login_timeout_val'));
        }

        // Disable automatic core, plugin, theme, and translation updates.
        if (isset($this->settings['web_tools_disable_auto_updates']) && $this->settings['web_tools_disable_auto_updates']) {
            add_action('init', array($this, 'disable_auto_updates'));
            add_filter('automatic_updater_disabled', '__return_true');
        }

        // Disable all RSS/Atom feeds by redirecting feed URLs to the homepage
        // and removing feed discovery links from <head>.
        if (isset($this->settings['web_tools_disable_feeds']) && $this->settings['web_tools_disable_feeds']) {
            add_action('template_redirect', function () {
                if (is_feed()) {
                    wp_safe_redirect(home_url(), 301);
                    exit;
                }
            });
            remove_action('wp_head', 'feed_links', 2);
            remove_action('wp_head', 'feed_links_extra', 3);
        }

        // Always remove the WordPress version generator tag from <head>.
        add_filter('the_generator', '__return_empty_string');

        // Disable XML-RPC and remove its discovery links from <head>
        if (isset($this->settings['web_tools_disable_xmlrpc']) && $this->settings['web_tools_disable_xmlrpc']) {
            add_action('init', function () {
                $uri = sanitize_url(wp_unslash($_SERVER['REQUEST_URI'] ?? ''));
                if (str_contains($uri, '/xmlrpc.php') || (defined('XMLRPC_REQUEST') && XMLRPC_REQUEST)) {
                    wp_die(esc_html__('XML-RPC is disabled.', 'master-tools'), '', ['response' => 403]);
                }
            });
            remove_action('wp_head', 'rsd_link');
            remove_action('wp_head', 'wlwmanifest_link');
            // pingback_link may be hardcoded in the theme template rather than registered
            // as a hook, so remove_action is not reliable. Buffer wp_head output instead
            // and strip any <link rel="pingback"> tag and the X-Pingback response header.
            add_action('wp_head', function () {
                ob_start();
            }, 0);
            add_action('wp_head', function () {
                $output = ob_get_clean();
                echo preg_replace('/<link[^>]+rel=["\']pingback["\'][^>]*>\s*/i', '', $output); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
            }, PHP_INT_MAX);
            add_filter('wp_headers', function ($headers) {
                unset($headers['X-Pingback']);
                return $headers;
            });
        }

        // Disable the REST API and remove related <head> links
        if (isset($this->settings['web_tools_disable_wpjson']) && $this->settings['web_tools_disable_wpjson']) {
            add_filter('rest_authentication_errors', function ($result) {
                if (! empty($result)) {
                    return $result;
                }
                if (! is_user_logged_in()) {
                    return new \WP_Error('rest_disabled', __('The REST API is disabled.', 'master-tools'), ['status' => 403]);
                }
                return $result;
            });
            remove_action('rest_api_init', 'wp_oembed_register_route');
            remove_action('wp_head', 'wp_oembed_add_discovery_links');
            remove_action('wp_head', 'rest_output_link_wp_head', 10);
        }

        // Disable the comment system site-wide
        if (isset($this->settings['web_tools_remove_comments']) && $this->settings['web_tools_remove_comments']) {
            add_action('admin_init', array($this, 'disable_comments_post_types_support'));
            add_filter('comments_array', array($this, 'disable_comments_hide_existing_comments'), 10, 2);
            add_filter('comments_open', array($this, 'disable_comments_status'), 20, 2);
            add_filter('pings_open', array($this, 'disable_comments_status'), 20, 2);
            add_action('admin_menu', array($this, 'disable_comments_admin_menu'));
            add_action('admin_init', array($this, 'disable_comments_admin_menu_redirect'));
        }
    }

    /**
     * Returns the raw security settings array from the database.
     *
     * @since 1.0.0
     * @return mixed Saved settings array, or false if not set.
     */
    public function get_settings()
    {
        return $this->settings;
    }

    /**
     * Allows overriding the login attempts limit via the `wpmt_set_login_attempts` filter.
     *
     * @since 1.0.0
     * @return void
     */
    public function set_login_attempts_val()
    {
        $this->login_attempts = apply_filters('wpmt_set_login_attempts', $this->login_attempts);
    }

    /**
     * Allows overriding the login lockout timeout via the `wpmt_set_login_timeout` filter.
     *
     * @since 1.0.0
     * @return void
     */
    public function set_login_timeout_val()
    {
        $this->login_timeout = apply_filters('wpmt_set_login_timeout', $this->login_timeout);
    }

    /**
     * Disables automatic WordPress core and plugin updates.
     *
     * Respects the `wpmt_disable_auto_updates` filter, allowing third-party code
     * to override the behaviour.
     *
     * @since 1.0.0
     * @return void
     */
    public function disable_auto_updates()
    {
        $disable = apply_filters('wpmt_disable_auto_updates', $this->disable_auto_updates);

        if ($disable) {
            if (! defined('WP_AUTO_UPDATE_CORE')) {
                define('WP_AUTO_UPDATE_CORE', false); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedConstantFound
            }
            add_filter('auto_update_plugin',      '__return_false');
            add_filter('auto_update_theme',       '__return_false');
            add_filter('auto_update_translation', '__return_false');

            // Hide "A new version of WordPress is available" nag banners.
            add_action('admin_init', function () {
                remove_action('admin_notices', 'update_nag', 3);
                remove_action('network_admin_notices', 'update_nag', 3);
                remove_action('admin_notices', 'maintenance_nag', 3);
                remove_action('network_admin_notices', 'maintenance_nag', 3);
            });

        }
    }

    /**
     * Terminates feed requests with a "No feeds available" message.
     *
     * Callback for all `do_feed_*` actions when feeds are disabled.
     *
     * @since 1.0.0
     * @return void
     */
    public function wp_disable_feeds()
    {
        wp_die(esc_html__('No feeds available!', 'master-tools'));
    }

    /**
     * Removes comment and trackback support from all public post types.
     *
     * @since 1.0.0
     * @return void
     */
    public function disable_comments_post_types_support()
    {
        $types = get_post_types();
        foreach ($types as $type) {
            if (post_type_supports($type, 'comments')) {
                remove_post_type_support($type, 'comments');
                remove_post_type_support($type, 'trackbacks');
            }
        }
    }

    /**
     * Returns an empty array to suppress all existing comments from display.
     *
     * Callback for the `comments_array` filter.
     *
     * @since 1.0.0
     * @return array Empty array.
     */
    public function disable_comments_hide_existing_comments()
    {
        return array();
    }

    /**
     * Returns false to close comments and pingbacks on all posts.
     *
     * Callback for the `comments_open` and `pings_open` filters.
     *
     * @since 1.0.0
     * @return bool Always false.
     */
    public function disable_comments_status()
    {
        return false;
    }

    /**
     * Removes the Comments menu item from the wp-admin sidebar.
     *
     * @since 1.0.0
     * @return void
     */
    public function disable_comments_admin_menu()
    {
        remove_menu_page('edit-comments.php');
    }

    /**
     * Redirects any direct visit to the Comments admin page to the dashboard.
     *
     * @since 1.0.0
     * @return void
     */
    public function disable_comments_admin_menu_redirect()
    {
        global $pagenow;
        if ($pagenow === 'edit-comments.php') {
            wp_safe_redirect(admin_url());
            exit;
        }
    }

    /**
     * Blocks the login page when the visitor has exceeded the allowed login attempts.
     *
     * Checks the `wp_login_attempts` cookie against the configured limit and
     * returns a 403 if the custom login URL is being accessed.
     *
     * @since 1.0.0
     * @return void
     */
    public function block_login_attempts()
    {
        $request_uri   = sanitize_url(wp_unslash($_SERVER['REQUEST_URI'] ?? ''));
        $login_attempts = isset($_COOKIE['wp_login_attempts']) ? absint(wp_unslash($_COOKIE['wp_login_attempts'])) : 0;
        if (
            $login_attempts >= $this->login_attempts &&
            str_contains($request_uri, $this->settings['web_tools_custom_login_url'])
        ) {
            header('HTTP/1.1 403 Forbidden');
            die('Forbidden');
        }
    }

    /**
     * Increments the failed login attempts counter stored in a cookie.
     *
     * Callback for the `wp_login_failed` action.
     *
     * @since 1.0.0
     * @return void
     */
    public function set_login_attempts()
    {
        $attempts = isset($_COOKIE['wp_login_attempts']) ? absint(wp_unslash($_COOKIE['wp_login_attempts'])) + 1 : 1;
        setcookie('wp_login_attempts', $attempts, time() + $this->login_timeout, '/');
    }

    /**
     * Clears the failed login attempts cookie on a successful login.
     *
     * Callback for the `wp_login` action.
     *
     * @since 1.0.0
     * @return void
     */
    public function reset_login_attempts()
    {
        setcookie('wp_login_attempts', 0, time() - 3600, '/');
    }

    /**
     * Returns whether the site's permalink structure uses trailing slashes.
     *
     * @since 1.0.0
     * @return bool True if trailing slashes are used, false otherwise.
     */
    private function use_trailing_slashes()
    {
        return '/' === substr(get_option('permalink_structure'), -1, 1);
    }

    /**
     * Applies or removes the trailing slash from a string based on permalink settings.
     *
     * @since 1.0.0
     *
     * @param string $string URL or path to process.
     * @return string String with or without trailing slash.
     */
    private function user_trailingslashit($string)
    {
        return $this->use_trailing_slashes() ? trailingslashit($string) : untrailingslashit($string);
    }

    /**
     * Loads the WordPress template loader to serve a 404 in place of wp-login.php.
     *
     * Intercepts requests to the real login URL and routes them through the
     * normal theme template system so the page looks like a standard 404.
     *
     * @since 1.0.0
     * @return void
     */
    private function wp_template_loader()
    {
        global $pagenow;

        $pagenow = 'index.php';

        if (! defined('WP_USE_THEMES')) {
            define('WP_USE_THEMES', true); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedConstantFound
        }

        wp();

        $request_uri = sanitize_url(wp_unslash($_SERVER['REQUEST_URI'] ?? ''));
        if ($request_uri === $this->user_trailingslashit(str_repeat('-/', 10))) {
            $_SERVER['REQUEST_URI'] = $this->user_trailingslashit('/wp-login-php/'); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
        }

        require_once(ABSPATH . WPINC . '/template-loader.php');

        die;
    }

    /**
     * Intercepts early requests to remap wp-login.php to the custom login slug.
     *
     * Runs on `plugins_loaded`. Blocks wp-signup and wp-activate on non-multisite,
     * redirects direct wp-login.php hits to a fake path, and sets `$pagenow`
     * to `wp-login.php` when the custom login URL is matched.
     *
     * @since 1.0.0
     * @return void
     */
    public function plugins_loaded()
    {
        global $pagenow;

        $request_uri = sanitize_url(wp_unslash($_SERVER['REQUEST_URI'] ?? ''));
        $decoded_uri = rawurldecode($request_uri);

        if (
            ! is_multisite()
            && (str_contains($decoded_uri, 'wp-signup')
                || str_contains($decoded_uri, 'wp-activate'))
        ) {
            wp_die(esc_html__('This feature is not enabled.', 'master-tools'));
        }

        $request = wp_parse_url($decoded_uri);

        if ((str_contains($decoded_uri, 'wp-login.php')
                || (isset($request['path']) && untrailingslashit($request['path']) === site_url('wp-login', 'relative')))
            && ! is_admin()
        ) {
            $this->wp_login_php = true;
            $_SERVER['REQUEST_URI'] = $this->user_trailingslashit('/' . str_repeat('-/', 10)); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
            $pagenow = 'index.php';
        } elseif ((isset($request['path']) && untrailingslashit($request['path']) === home_url($this->new_login_slug(), 'relative'))
            || (! get_option('permalink_structure')
                && isset($_GET[$this->new_login_slug()]) // phpcs:ignore WordPress.Security.NonceVerification.Recommended
                && empty($_GET[$this->new_login_slug()])) // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        ) {
            $pagenow = 'wp-login.php';
        } elseif ((str_contains($decoded_uri, 'wp-register.php')
                || (isset($request['path']) && untrailingslashit($request['path']) === site_url('wp-register', 'relative')))
            && ! is_admin()
        ) {
            $this->wp_login_php = true;
            $_SERVER['REQUEST_URI'] = $this->user_trailingslashit('/' . str_repeat('-/', 10)); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
            $pagenow = 'index.php';
        }
    }

    /**
     * Returns the sanitised custom login slug (without leading/trailing slashes).
     *
     * @since 1.0.0
     * @return string Sanitised login slug.
     */
    private function new_login_slug()
    {
        $slug = $this->settings['web_tools_custom_login_url'];
        $slug = trim($slug);
        $slug = trim($slug, '/');
        $slug = preg_replace('#/+#', '/', $slug);

        return $slug;
    }

    /**
     * Returns the full URL of the custom login page.
     *
     * Uses pretty permalinks when available, otherwise appends the slug as a query arg.
     *
     * @since 1.0.0
     *
     * @param string|null $scheme URL scheme ('http', 'https', or null to inherit).
     * @return string Full URL to the custom login page.
     */
    public function new_login_url($scheme = null)
    {
        if (get_option('permalink_structure')) {
            return $this->user_trailingslashit(home_url('/', $scheme) . $this->new_login_slug());
        } else {
            return home_url('/', $scheme) . '?' . $this->new_login_slug();
        }
    }

    /**
     * Finalises the custom login URL routing after all plugins are loaded.
     *
     * Redirects unauthenticated admin requests to the home page, enforces
     * trailing-slash canonicalisation on the custom login URL, serves a 404
     * for direct wp-login.php hits, and loads the real login form for valid requests.
     *
     * @since 1.0.0
     * @return void
     */
    public function wp_loaded()
    {
        global $pagenow;

        if (is_admin() && ! is_user_logged_in() && ! defined('DOING_AJAX')) {
            wp_safe_redirect('/');
            die();
        }

        $request_uri  = sanitize_url(wp_unslash($_SERVER['REQUEST_URI'] ?? ''));
        $query_string = sanitize_text_field(wp_unslash($_SERVER['QUERY_STRING'] ?? ''));
        $request      = wp_parse_url(rawurldecode($request_uri));

        if (
            $pagenow === 'wp-login.php' &&
            $request['path'] !== $this->user_trailingslashit($request['path']) &&
            get_option('permalink_structure')
        ) {
            wp_safe_redirect($this->user_trailingslashit($this->new_login_url()) . (! empty($query_string) ? '?' . $query_string : ''));
            die;
        } elseif ($this->wp_login_php) {
            if (
                ($referer = wp_get_referer()) &&
                str_contains($referer, 'wp-activate.php') &&
                ($referer = wp_parse_url($referer)) &&
                ! empty($referer['query'])
            ) {
                parse_str($referer['query'], $referer);

                if (
                    ! empty($referer['key']) &&
                    ($result = wpmu_activate_signup($referer['key'])) &&
                    is_wp_error($result) && (
                        $result->get_error_code() === 'already_active' ||
                        $result->get_error_code() === 'blog_taken'
                    )
                ) {
                    wp_safe_redirect($this->new_login_url() . (! empty($query_string) ? '?' . $query_string : ''));
                    die;
                }
            }

            $this->wp_template_loader();
        } elseif ($pagenow === 'wp-login.php') {
            global $error, $interim_login, $action, $user_login;

            @require_once ABSPATH . 'wp-login.php';

            die;
        }
    }

    /**
     * Filter callback for the `site_url` filter.
     *
     * Rewrites any wp-login.php reference in site URLs to the custom login URL.
     *
     * @since 1.0.0
     *
     * @param string      $url     The filtered URL.
     * @param string      $path    Path relative to the site URL.
     * @param string|null $scheme  URL scheme.
     * @param int|null    $blog_id Blog ID (multisite).
     * @return string Filtered URL.
     */
    public function site_url($url, $path, $scheme, $blog_id)
    {
        return $this->filter_wp_login_php($url, $scheme);
    }

    /**
     * Filter callback for the `network_site_url` filter.
     *
     * Rewrites wp-login.php references in network site URLs.
     *
     * @since 1.0.0
     *
     * @param string      $url    The filtered URL.
     * @param string      $path   Path relative to the network site URL.
     * @param string|null $scheme URL scheme.
     * @return string Filtered URL.
     */
    public function network_site_url($url, $path, $scheme)
    {
        return $this->filter_wp_login_php($url, $scheme);
    }

    /**
     * Filter callback for the `wp_redirect` filter.
     *
     * Rewrites wp-login.php redirect targets to the custom login URL.
     *
     * @since 1.0.0
     *
     * @param string $location Redirect destination URL.
     * @param int    $status   HTTP status code.
     * @return string Filtered redirect URL.
     */
    public function wp_redirect($location, $status)
    {
        return $this->filter_wp_login_php($location);
    }

    /**
     * Rewrites any wp-login.php URL to the custom login URL.
     *
     * Also ensures unauthenticated requests that reach wp-admin pages
     * (outside AJAX) are redirected to the home page.
     *
     * @since 1.0.0
     *
     * @param string      $url    URL to inspect and potentially rewrite.
     * @param string|null $scheme URL scheme to use for the new login URL.
     * @return string Rewritten URL, or '/' for unauthenticated admin access.
     */
    public function filter_wp_login_php($url, $scheme = null)
    {
        $current_url = isset($_SERVER['PHP_SELF']) ? sanitize_text_field(wp_unslash($_SERVER['PHP_SELF'])) : '';
        if (is_int(strpos($url, 'wp-login.php')) || is_int(strpos($url, 'wp-login'))) {
            if (is_ssl()) {
                $scheme = 'https';
            }
            $args = explode('?', $url);
            if (isset($args[1])) {
                wp_parse_str($args[1], $args);
                $url = add_query_arg($args, $this->new_login_url($scheme));
            } else {
                $url = $this->new_login_url($scheme);
            }
        }

        if (! is_int(strpos($current_url, 'wp-admin'))) {
            return $url;
        }

        if (defined('DOING_AJAX') && DOING_AJAX) {
            return $url;
        }

        if (! function_exists('is_user_logged_in')) {
            return $url;
        }

        if (! is_user_logged_in()) {
            return '/';
        }

        return $url;
    }

    /**
     * Sanitises all values in the security settings input array.
     *
     * Used as a `sanitize_callback` for the settings field registration.
     *
     * @since 1.0.0
     *
     * @param array $input Raw input array from the settings form.
     * @return array Sanitised settings array.
     */
    public function sanitize_callback($input)
    {
        foreach ($input as $key => $value) {
            $input[$key] = sanitize_text_field($value);
        }

        return $input;
    }

    /**
     * Flushes rewrite rules after security settings are saved.
     *
     * Ensures the custom login slug is recognised immediately without
     * requiring a manual "Save Permalinks" step.
     *
     * @since 1.0.0
     * @return void
     */
    public function web_tools_settings_saved()
    {
        flush_rewrite_rules();
    }
}
