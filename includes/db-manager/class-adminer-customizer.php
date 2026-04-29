<?php
// phpcs:ignore PluginCheck.CodeAnalysis.DirectFileAccessDetection.missing_direct_file_access_protection -- included only via db-manager.php which performs its own access control.
class AdminerCustomizer extends Adminer\Adminer
{
    public function credentials()
    {
        // Host, username and password for connecting to database
        $DB_HOST = DB_HOST === 'localhost:3306' ? 'localhost' : DB_HOST;
        return array($DB_HOST, DB_USER, DB_PASSWORD);
    }

    public function login($login, $password)
    {
        return true; // Login even if password is empty string
    }

    public function database()
    {
        return DB_NAME; // Select default database
    }

    public function databases($flush = true)
    {
        return array($this->database());
    }

    public function permanentLogin($i = false)
    {
        // Key used for permanent login
        return md5(DB_PASSWORD);
    }

    public function loginForm()
    {
        ob_start();
        parent::loginForm();
        $form_html = ob_get_clean();
        $form_html = str_replace(
            "<table class='layout'>",
            "<table class='layout db_adminer_loginForm'>",
            $form_html
        );
        echo $form_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
    }

    public function css()
    {
        // Override Adminer's default css() which looks for adminer.css relative to adminer.php.
        // We return the absolute URL from ADMINER_CSS so the file can live in /src/.
        // Empty string as value means the stylesheet applies to both light and dark modes.
        if (defined('ADMINER_CSS')) {
            // 'light' as the value tells Adminer this stylesheet covers the light scheme only,
            // which sets $Mb = false internally and suppresses the automatic dark.css <link> tag.
            return [ADMINER_CSS => 'light'];
        }
        return [];
    }

    public function head($Jb = null)
    {
        // Required scripts & styles
        $this->print_adminer_js_scripts();
        $this->print_adminer_login_styles();
        $this->print_adminer_ui_styles();

        return true;
    }

    public function navigation($missing)
    {
        if (defined('WPMT_TOOL_ACCESS_GRANTED')) {
            $this->print_sticky_urls();
        }
        parent::navigation($missing);
    }

    public function get_wp_locale()
    {
        if (defined('WPMT_USER_LOCALE')) {
            $wp_user_locale = WPMT_USER_LOCALE;
        } else {
            $wp_user_locale = get_user_locale();
        }
        $expl = explode('_', $wp_user_locale);
        $adminer_locale = $expl[0];

        /**
         * Filter the locale of Adminer UI.
         *
         * @since 3.1.0
         *
         * @param string $adminer_locale
         */
        return defined('WPMT_USER_LOCALE') ? $adminer_locale : apply_filters('wpmt_db_adminer_locale', $adminer_locale);
    }

    public function print_sticky_urls()
    {
        $sticky_links = [
            [
                'label' => WPMT_ADMIN_LABEL,
                'url'   => WPMT_ADMIN_URL,
            ],
        ];

        $sticky_links = defined('WPMT_TOOL_ACCESS_GRANTED') ? $sticky_links : apply_filters('wpmt_db_adminer_sticky_links', $sticky_links);

        if (!$sticky_links || !defined('WPMT_TOOL_ACCESS_GRANTED')) {
            return;
        }

        $sticky_links_html = array_map(function ($sticky_link) {
            $target = !empty($sticky_link['target']) ? ' target="' . $this->adminer_esc_attr($sticky_link['target']) . '"' : '';
            return '<a href="' . $this->adminer_esc_url($sticky_link['url']) . '"' . $target . '>' . $this->adminer_esc_html($sticky_link['label']) . '</a>';
        }, $sticky_links);

        echo '<p style="position: sticky; top: 0; background: var(--dim); height: 2em; line-height: 1.8em; padding: 0 1em;">';
        echo implode(' | ', $sticky_links_html); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
        echo '</p>';
    }


    public function print_adminer_ui_styles()
    {
?>
        <style>
            #tables a.select {
                font-size: 0;
                padding: 12px 13px 5px 13px;
                background-size: 16px;
                background-repeat: no-repeat;
                background-position: center 0;
                background-image: url('data:image/svg+xml;utf-8,<svg xmlns="http://www.w3.org/2000/svg" class="icon icon-tabler icon-tabler-article" width="24" height="24" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" fill="none" stroke-linecap="round" stroke-linejoin="round"><path stroke="none" d="M0 0h24v24H0z" fill="none"></path><path d="M3 4m0 2a2 2 0 0 1 2 -2h14a2 2 0 0 1 2 2v12a2 2 0 0 1 -2 2h-14a2 2 0 0 1 -2 -2z"></path><path d="M7 8h10"></path><path d="M7 12h10"></path><path d="M7 16h10"></path></svg>');
                margin-left: -8px;
            }

            html[data-dark-mode="1"] #tables a.select {
                background-image: url('data:image/svg+xml;utf-8,<svg xmlns="http://www.w3.org/2000/svg" class="icon icon-tabler icon-tabler-article" width="24" height="24" viewBox="0 0 24 24" stroke-width="2" stroke="black" fill="none" stroke-linecap="round" stroke-linejoin="round"><path stroke="none" d="M0 0h24v24H0z" fill="none"></path><path d="M3 4m0 2a2 2 0 0 1 2 -2h14a2 2 0 0 1 2 2v12a2 2 0 0 1 -2 2h-14a2 2 0 0 1 -2 -2z"></path><path d="M7 8h10"></path><path d="M7 12h10"></path><path d="M7 16h10"></path></svg>');
            }

            #table thead tr td a[href$="&modify=1"] {
                font-size: 0;
                padding: 12px 13px 5px 13px;
                margin-left: -6px;
                background-size: 16px;
                background-repeat: no-repeat;
                background-position: center 0;
                background-image: url('data:image/svg+xml;utf-8,<svg xmlns="http://www.w3.org/2000/svg" class="icon icon-tabler icon-tabler-edit" width="24" height="24" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" fill="none" stroke-linecap="round" stroke-linejoin="round"><path stroke="none" d="M0 0h24v24H0z" fill="none"></path><path d="M7 7h-1a2 2 0 0 0 -2 2v9a2 2 0 0 0 2 2h9a2 2 0 0 0 2 -2v-1"></path><path d="M20.385 6.585a2.1 2.1 0 0 0 -2.97 -2.97l-8.415 8.385v3h3l8.385 -8.415z"></path><path d="M16 5l3 3"></path></svg>');
            }

            html[data-dark-mode="1"] #table thead tr td a[href$="&modify=1"] {
                background-image: url('data:image/svg+xml;utf-8,<svg xmlns="http://www.w3.org/2000/svg" class="icon icon-tabler icon-tabler-edit" width="24" height="24" viewBox="0 0 24 24" stroke-width="2" stroke="black" fill="none" stroke-linecap="round" stroke-linejoin="round"><path stroke="none" d="M0 0h24v24H0z" fill="none"></path><path d="M7 7h-1a2 2 0 0 0 -2 2v9a2 2 0 0 0 2 2h9a2 2 0 0 0 2 -2v-1"></path><path d="M20.385 6.585a2.1 2.1 0 0 0 -2.97 -2.97l-8.415 8.385v3h3l8.385 -8.415z"></path><path d="M16 5l3 3"></path></svg>');
            }

            #table tbody tr td a.edit {
                font-size: 0;
                padding: 12px 11px 5px 11px;
                background-size: 16px;
                background-repeat: no-repeat;
                background-position: center 0;
                background-image: url('data:image/svg+xml;utf-8,<svg xmlns="http://www.w3.org/2000/svg" class="icon icon-tabler icon-tabler-pencil" width="24" height="24" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" fill="none" stroke-linecap="round" stroke-linejoin="round"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><path d="M4 20h4l10.5 -10.5a2.828 2.828 0 1 0 -4 -4l-10.5 10.5v4"/><path d="M13.5 6.5l4 4"/></svg>');
            }

            html[data-dark-mode="1"] #table tbody tr td a.edit {
                background-image: url('data:image/svg+xml;utf-8,<svg xmlns="http://www.w3.org/2000/svg" class="icon icon-tabler icon-tabler-pencil" width="24" height="24" viewBox="0 0 24 24" stroke-width="2" stroke="black" fill="none" stroke-linecap="round" stroke-linejoin="round"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><path d="M4 20h4l10.5 -10.5a2.828 2.828 0 1 0 -4 -4l-10.5 10.5v4"/><path d="M13.5 6.5l4 4"/></svg>');
            }

            #tables a.active+a {
                font-weight: bold;
            }
        </style>
    <?php
    }

    private function adminer_esc_attr($text)
    {
        return htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
    }
    private function adminer_esc_html($text)
    {
        return htmlspecialchars($text ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
    private function adminer_esc_url($url)
    {
        $url = trim($url ?? '');

        if ($url === '') {
            return '';
        }

        $allowed_schemes = ['http', 'https'];

        $parsed = parse_url($url); // phpcs:ignore WordPress.WP.AlternativeFunctions.parse_url_parse_url -- wp_parse_url() unavailable when WP is not loaded (storage gate path).

        if ($parsed === false) {
            return '';
        }

        if (isset($parsed['scheme']) && !in_array(strtolower($parsed['scheme']), $allowed_schemes, true)) {
            return '';
        }

        return htmlspecialchars($url, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }


    /**
     * This private method contains required scripts for auto login.
     *
     * @since 4.1.0
     * @since 4.1.1 make permanent checkbox checked.
     * @return void
     */
    private function print_adminer_js_scripts()
    {
    ?>
        <script nonce="<?php echo $this->adminer_esc_attr(Adminer\get_nonce()) // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped 
                        ?>">
            // auto login
            window.addEventListener('load', function() {
                function selectDatabase() {
                    // Let's try to find a link to our database and click

                    var dbName = '<?php echo $this->database(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped 
                                    ?>';
                    var dbLink = document.querySelector('#Db-' + dbName);
                    if (dbLink && window.location.href.indexOf('db=') === -1) {
                        window.location.href = dbLink.href;
                    }

                }
                selectDatabase();

                function setCookie(e, t, n) {
                    var i = "";
                    if (n) {
                        var o = new Date;
                        o.setTime(o.getTime() + 1e3 * n), i = "; expires=" + o.toUTCString()
                    }
                    document.cookie = e + "=" + (t || "") + i + "; path=/"
                }

                function getCookie(e, t = null) {
                    for (var n = e + "=", i = document.cookie.split(";"), o = 0; o < i.length; o++) {
                        for (var r = i[o];
                            " " == r.charAt(0);) r = r.substring(1, r.length);
                        if (0 == r.indexOf(n)) return r.substring(n.length, r.length)
                    }
                    return t
                }

                if (null === document.querySelector('.db_adminer_loginForm')) return;

                // Do following only in login screen

                var wpLocale = '<?php echo $this->get_wp_locale(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped 
                                ?>';

                var langExists = !!document.querySelector('#lang option[value="' + wpLocale + '"]');
                var selectElement = document.querySelector('#lang select');

                if (langExists && selectElement.value != wpLocale) {
                    selectElement.value = wpLocale;
                    var event = new Event('change', {
                        bubbles: true
                    });
                    selectElement.dispatchEvent(event);

                } else if (document.querySelector('.error') && getCookie('adminer_login_tries', 0) >= 3) {
                    document.querySelector('.db_adminer_loginForm').classList.add('db_adminer_hide_form');

                } else {
                    // Permanent login
                    const checkbox = document.querySelector('input[name="auth[permanent]"]');
                    if (!checkbox.checked) {
                        checkbox.checked = true;
                    }

                    // Auto login
                    setCookie('adminer_login_tries', parseInt(getCookie('adminer_login_tries', 0)) + 1, 15)
                    document.querySelector('.db_adminer_loginForm + p > input').click();
                }

            });
        </script>

    <?php
    }

    /**
     * This private method contains login css rules.
     *
     * @since 4.1.0
     * @return void
     */
    private function print_adminer_login_styles()
    {
        $content = defined('WPMT_TOOL_ACCESS_GRANTED') ? WPMT_LOGIN_TEXT : esc_html(__('You are connecting to the database...', 'master-tools'));
    ?>
        <style>
            #lang,
            .db_adminer_loginForm *,
            .db_adminer_loginForm+p,
            #version,
            p.logout {
                display: none;
            }

            .db_adminer_loginForm:not(.db_adminer_hide_form)::before {
                content: "<?php echo $content; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped 
                            ?>";
            }

            .db_adminer_loginForm {
                border: unset;
            }

            #menu {
                margin-top: 0;
                top: 0
            }

            #menu>h1 {
                border-top: 0;
            }
        </style>
<?php
    }
}
