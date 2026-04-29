<?php

namespace WebmasterTools\Modules;

// Exit if accessed directly
if (! defined('ABSPATH')) exit;

/**
 * Handles URL redirects, trailing slash normalisation, and uppercase-to-lowercase URL conversion.
 *
 * Loads redirect rules from the database, sorts them by priority,
 * and fires on the `template_redirect` hook to perform the actual redirects.
 *
 * @package WebmasterTools\Modules
 * @since   1.0.0
 */
class RedirectsHandler
{
    private $home_url, $redirect_fields, $uppercase_redirect, $normalize_slash;

    /**
     * Constructor.
     *
     * Reads redirect settings from the database, sorts redirect rules by priority,
     * and registers the `template_redirect` hook when any redirect is configured.
     *
     * @since 1.0.0
     */
    public function __construct()
    {
        $this->home_url = home_url();
        $this->uppercase_redirect = get_option('uppercase_redirect');
        $this->normalize_slash = get_option('normalize_slash');
        $this->redirect_fields = get_option('redirect_fields', []);
        if (!is_array($this->redirect_fields)) {
            $this->redirect_fields = [];
        }
        usort($this->redirect_fields, function ($a, $b) {
            $pa = isset($a['priority']) && is_numeric($a['priority']) ? (int)$a['priority'] : PHP_INT_MAX;
            $pb = isset($b['priority']) && is_numeric($b['priority']) ? (int)$b['priority'] : PHP_INT_MAX;
            return $pa <=> $pb;
        });
        if (count($this->redirect_fields) || $this->uppercase_redirect || $this->normalize_slash) add_action('template_redirect', array($this, 'redirect_function_all_redirects'), 1);
    }

    /**
     * Converts a URL path to lowercase using UTF-8–safe encoding.
     *
     * Returns null if the path is already lowercase, so callers can skip
     * an unnecessary redirect.
     *
     * @since 1.0.0
     *
     * @param string $path Raw URL path segment.
     * @return string|null Lowercased, percent-encoded path, or null if no change is needed.
     */
    public function lowercase_path_string($path)
    {
        $decoded = rawurldecode($path);
        $lower   = mb_strtolower($decoded, 'UTF-8');

        if ($decoded === $lower) return null;

        return implode('/', array_map('rawurlencode', explode('/', $lower)));
    }

    /**
     * Applies lowercase and/or trailing-slash normalisation to a full URL.
     *
     * Parses the URL, modifies only the path segment, then reassembles
     * the URL without touching the query string or fragment.
     *
     * @since 1.0.0
     *
     * @param string $url            The URL to modify.
     * @param bool   $lowercase      Whether to convert the path to lowercase.
     * @param bool   $normalize_slash Whether to enforce a trailing slash on the path.
     * @return string Modified URL.
     */
    public function apply_url_modifiers($url, $lowercase, $normalize_slash)
    {
        $parts = wp_parse_url($url);

        if (empty($parts['path'])) {
            return $url;
        }

        $path = $parts['path'];

        // Lowercase path
        if ($lowercase) {
            $decoded = rawurldecode($path);
            $path = implode('/', array_map(
                'rawurlencode',
                explode('/', mb_strtolower($decoded, 'UTF-8'))
            ));
        }

        // Normalise trailing slash
        if ($normalize_slash) {
            if ($path !== '/' && !str_ends_with($path, '/')) {
                $path .= '/';
            }
        }

        $parts['path'] = $path;

        // Reassemble the URL
        $result  = ($parts['scheme'] ?? '') ? $parts['scheme'] . '://' : '';
        $result .= $parts['host'] ?? '';
        $result .= isset($parts['port']) ? ':' . $parts['port'] : '';
        $result .= $parts['path'];
        $result .= isset($parts['query']) ? '?' . $parts['query'] : '';

        return $result;
    }

    /**
     * Checks whether a given URL is absolute (starts with http:// or https://).
     *
     * @since 1.0.0
     *
     * @param string $url URL to check.
     * @return bool True if the URL is absolute, false otherwise.
     */
    public function is_absolute_url($url)
    {
        return (bool) preg_match('#^https?://#i', $url);
    }

    /**
     * Builds and returns the lowercased version of the current request URL.
     *
     * Constructs the full URL from server globals and delegates to lowercase_url().
     *
     * @since 1.0.0
     * @return string|null Lowercased URL, or null if no change is needed.
     */
    public function lowercase_current_request_url()
    {
        $scheme      = is_ssl() ? 'https://' : 'http://';
        $http_host   = isset($_SERVER['HTTP_HOST']) ? sanitize_text_field(wp_unslash($_SERVER['HTTP_HOST'])) : '';
        $request_uri = isset($_SERVER['REQUEST_URI']) ? sanitize_url(wp_unslash($_SERVER['REQUEST_URI'])) : '';
        $url         = $scheme . $http_host . $request_uri;

        return $this->lowercase_url($url);
    }

    /**
     * Lowercases only the path component of a full URL.
     *
     * Returns null if the path is already lowercase so the caller can
     * avoid an unnecessary redirect.
     *
     * @since 1.0.0
     *
     * @param string $url Full URL to process.
     * @return string|null URL with a lowercased path, or null if no change is needed.
     */
    public function lowercase_url($url)
    {
        $parts = wp_parse_url($url);

        if (!isset($parts['path'])) {
            return null;
        }

        $lower_path = $this->lowercase_path_string($parts['path']);
        if ($lower_path === null) {
            return null;
        }

        $parts['path'] = $lower_path;

        // Reassemble the URL
        $result = '';
        if (!empty($parts['scheme'])) $result .= $parts['scheme'] . '://';
        if (!empty($parts['host']))   $result .= $parts['host'];
        if (!empty($parts['port']))   $result .= ':' . $parts['port'];
        $result .= $parts['path'];
        if (!empty($parts['query']))  $result .= '?' . $parts['query'];

        return $result;
    }

    /**
     * Normalises a relative URL path: trims whitespace, collapses duplicate slashes,
     * and ensures a leading slash.
     *
     * @since 1.0.0
     *
     * @param string $path Relative path to normalise.
     * @return string Normalised path with a leading slash.
     */
    public function normalize_relative_path($path)
    {
        // Remove surrounding whitespace
        $path = trim($path);

        // Collapse consecutive slashes
        $path = preg_replace('#/+#', '/', $path);

        // Ensure a leading slash
        if ($path && $path[0] !== '/') {
            $path = '/' . $path;
        }
        if ($path === '') return '/';

        return $path;
    }

    /**
     * Strips the trailing slash from a URL path and appends the query string
     * to produce a normalised string suitable for equality comparisons.
     *
     * @since 1.0.0
     *
     * @param string $url Full or relative URL.
     * @return string Normalised path (and query string) for comparison.
     */
    public function normalize_url_for_compare($url)
    {
        $parts = wp_parse_url($url);
        $path = isset($parts['path']) ? rtrim($parts['path'], '/') : '/';
        $query = $parts['query'] ?? '';

        return $path . ($query ? '?' . $query : '');
    }

    /**
     * Converts a relative or absolute URL into a full absolute URL.
     *
     * Absolute URLs are returned unchanged. Relative paths are normalised
     * and prepended with the site's home URL.
     *
     * @since 1.0.0
     *
     * @param string $url URL or relative path to resolve.
     * @return string Full absolute URL.
     */
    public function build_full_url($url)
    {
        // Return absolute URLs unchanged
        if ($this->is_absolute_url($url)) {
            return $url;
        }

        // Site home URL (already normalised by WordPress)
        $home = $this->home_url;

        // Normalise the relative path
        $path = $this->normalize_relative_path($url);

        return $home . $path;
    }

    /**
     * Processes all redirect rules and global URL modifiers for the current request.
     *
     * Iterates over saved redirect rules (plain URL and regex), performs matching,
     * substitutes capture groups for regex rules, then applies URL modifiers and
     * issues the redirect. Falls back to global lowercase/trailing-slash normalisation
     * if no rule matches.
     *
     * Bails early in the admin (outside AJAX) and limits re-entrant calls to 5.
     *
     * @since 1.0.0
     * @return void
     */
    public function redirect_function_all_redirects()
    {
        if (is_admin() && !wp_doing_ajax()) return;

        static $redirect_count = 0;
        if (++$redirect_count > 5) return;

        $request_uri = isset($_SERVER['REQUEST_URI']) ? sanitize_url(wp_unslash($_SERVER['REQUEST_URI'])) : '';
        $path_only   = rtrim(wp_parse_url($request_uri, PHP_URL_PATH) ?? '/', '/');
        $current_url = home_url($request_uri);

        foreach ($this->redirect_fields as $redirect_field) {
            $to_lowercase = !empty($redirect_field["to_lowercase"]);
            $reg_exp      = !empty($redirect_field["reg_exp"]);
            $target_var   = !empty($redirect_field["target_var"]);
            $from_url     = isset($redirect_field["from_url"]) ? trim($redirect_field["from_url"]) : '';
            $to_url       = isset($redirect_field["to_url"]) ? trim($redirect_field["to_url"]) : '';
            $http_code    = isset($redirect_field["http_code"]) ? (int)$redirect_field["http_code"] : 301;

            if ($from_url === '' || $to_url === '') continue;

            $redirect_confirm = false;

            if ($reg_exp) {
                $pattern = $from_url;
                if (!preg_match('/^(.).+\1[imsxuADSUXJ]*$/', $pattern)) $pattern = '#' . $pattern . '#'; // Skip malformed patterns
                if (preg_match($pattern, '') === false) continue;

                $matches = [];
                if (preg_match($pattern, $path_only, $matches)) {
                    $redirect_confirm = true;
                }
                if ($redirect_confirm && $target_var) {
                    for ($i = 1; $i < count($matches); $i++) {
                        $to_url = str_replace('{' . $i . '}', $matches[$i], $to_url);
                    }
                }
            } else {
                $expected_from = $this->build_full_url($from_url);

                if ($this->normalize_url_for_compare($expected_from) === $this->normalize_url_for_compare($current_url)) {
                    $redirect_confirm = true;
                }
            }

            if (!$redirect_confirm) continue;

            $to_url = $this->build_full_url($to_url);

            $to_url = $this->apply_url_modifiers($to_url, $to_lowercase, $this->normalize_slash);

            if ($this->normalize_url_for_compare($to_url) === $this->normalize_url_for_compare($current_url)) continue;

            wp_safe_redirect($to_url, $http_code);
            exit;
        }

        $global_target = $this->apply_url_modifiers(
            $current_url,
            $this->uppercase_redirect,
            $this->normalize_slash
        );

        if ($this->normalize_url_for_compare($global_target) !== $this->normalize_url_for_compare($current_url)) {
            wp_safe_redirect($global_target, 301);
            exit;
        }
    }

    /**
     * Outputs the redirect rules UI inside the admin settings page.
     *
     * Renders existing redirect rows, an add-new button, a hidden template
     * for JavaScript cloning, and enqueues the required CSS and JS assets.
     *
     * @since 1.0.0
     * @return void
     */
    public function redirect_field_HTML()
    { ?>
        <p style="margin-bottom: 10px;"><strong><?php echo esc_html(__('To add a redirect click on', 'master-tools')); ?> </strong><span class="dashicons dashicons-plus-alt"></span></p>
        <div class="redirects-container">
            <?php
            for ($redirect_row_num = 0; $redirect_row_num < count($this->redirect_fields); $redirect_row_num++) {
                $this->redirect_field_template($redirect_row_num);
            } ?>
        </div>
        <div class="redirect-add"><span id="add-redirect" style="cursor:pointer; font-size: 40px;" class="dashicons dashicons-plus-alt" title="<?php echo esc_attr(__('Add redirect', 'master-tools')); ?>"></span></div>
        <template id="redirect-template">
            <?php $this->redirect_field_template('__NUM__'); ?>
        </template>
        <link rel="stylesheet" href="<?php echo esc_url(WMT_PLUGIN_URL . 'assets/css/redirects.css'); ?>"> <?php // phpcs:ignore WordPress.WP.EnqueuedResources.NonEnqueuedStylesheet ?>
        <script src="<?php echo esc_url(WMT_PLUGIN_URL . 'assets/js/redirect_fields.js'); ?>"></script> <?php // phpcs:ignore WordPress.WP.EnqueuedResources.NonEnqueuedScript ?>
<?php }

    /**
     * Renders the redirect manager admin page via the shared page template.
     *
     * @since 1.0.0
     * @return void
     */
    public function redirect_manager_page()
    {
        wpmt_managers_page_template('redirect_fields', 'redirects-settings', 'Redirects');
    }

    /**
     * Includes the redirect row template for a given row index.
     *
     * Used both for rendering existing rows and for generating the hidden
     * JavaScript clone template (index `__NUM__`).
     *
     * @since 1.0.0
     *
     * @param int|string $redirect_row_num Row index or `__NUM__` for the JS template.
     * @return void
     */
    public function redirect_field_template($wpmt_row_num)
    {
        $wpmt_redirect_fields = $this->redirect_fields;
        include 'redirect_field_template.php';
    }

    /**
     * Returns whether trailing-slash normalisation is enabled.
     *
     * @since 1.0.0
     * @return mixed Option value (truthy/falsy) for normalize_slash.
     */
    public function get_normalize_slash()
    {
        return $this->normalize_slash;
    }

    /**
     * Returns whether uppercase-to-lowercase URL redirect is enabled.
     *
     * @since 1.0.0
     * @return mixed Option value (truthy/falsy) for uppercase_redirect.
     */
    public function get_uppercase_redirect()
    {
        return $this->uppercase_redirect;
    }
}
