<?php
// Exit if accessed directly
if (! defined('ABSPATH')) exit;

/**
 * Renders a checkbox field.
 *
 * @since 1.0.0
 *
 * @param array $args {
 *     Optional. Field arguments.
 *
 *     @type string $name  Field name attribute.
 *     @type int    $value Current value (1 = checked).
 *     @type string $text  Label text displayed next to the checkbox.
 * }
 * @return void
 */
function wpmt_checkbox(array $args = [])
{
    $args = wp_parse_args($args, ['name'  => '', 'value' => 0, 'text'  => '',]);
    if (!$args['name']) return;
    printf('<label><input type="checkbox" name="%s" value="1"%s>%s</label>', esc_attr($args['name']), checked($args['value'], 1, false), $args['text'] ? esc_html($args['text']) : '');
}

/**
 * Renders a text (or other type) input field with an optional label.
 *
 * @since 1.0.0
 *
 * @param array $args {
 *     Optional. Field arguments.
 *
 *     @type string $type  Input type attribute. Default 'text'.
 *     @type string $name  Field name attribute.
 *     @type string $value Current field value.
 *     @type string $text  Label text displayed next to the input.
 * }
 * @return void
 */
function wpmt_input_field(array $args = [])
{
    $args = wp_parse_args($args, ['type' => 'text', 'name'  => '', 'value' => '', 'text'  => '',]);
    if (!$args['name']) return;
    printf('<label><input type="%s" name="%s" value="%s">%s</label>', esc_attr($args['type']), esc_attr($args['name']), esc_attr($args['value']), $args['text'] ? esc_html($args['text']) : '');
}

/**
 * Renders a textarea field wrapped in a div.
 *
 * @since 1.0.0
 *
 * @param array $args {
 *     Field arguments.
 *
 *     @type string $name        Field name attribute.
 *     @type string $id          Field id attribute.
 *     @type int    $rows        Number of visible rows. Default 10.
 *     @type string $placeholder Placeholder text.
 *     @type string $content     Current textarea content.
 * }
 * @return void
 */
function wpmt_textarea_field($args)
{
    $args = wp_parse_args($args, ['name'  => '', 'id' => '', 'rows' => 10, 'placeholder' => 0, 'content'  => '',]);
    if (!$args['name']) return;
    printf('<div class="textarea-wrap"><textarea name="%s" id="%s" cols="100" rows="%s" placeholder="%s">%s</textarea></div>', esc_attr($args['name']), esc_attr($args['id']), esc_attr($args['rows']), esc_attr($args['placeholder']), esc_html($args['content']));
}

/**
 * Renders a styled select (dropdown) field with an optional label.
 *
 * Buffers output internally and either echoes or returns the HTML
 * depending on the $echo parameter.
 *
 * @since 1.0.0
 *
 * @param array $args {
 *     Optional. Field arguments.
 *
 *     @type string $name    Field name attribute.
 *     @type string $value   Currently selected value.
 *     @type string $text    Label text. Empty string hides the label.
 *     @type string $style   Inline CSS for the wrapper div.
 *     @type array  $options Array of options, each with 'val' and 'text' keys.
 * }
 * @param bool  $echo Whether to echo the output. Default true.
 * @return string The rendered HTML.
 */
function wpmt_select_field(array $args = [], $echo = true)
{
    $args = wp_parse_args($args, ['name'  => '', 'value' => '', 'text'  => '', 'style' => '', 'options' => array()]);
    if (!$args['name']) return;
    $id = uniqid('select_');
    ob_start();
?>

    <div class="select-html" <?php echo $args['style'] ? 'style="' . esc_attr($args['style']) . '"' : ''; ?>>
        <?php if ($args['text']): ?><label style="margin-bottom: 5px;" for="<?php echo esc_attr($id); ?>" title="<?php echo esc_attr($args['text']); ?>"><?php echo esc_html($args['text']); ?></label><?php endif; ?>
        <select name="<?php echo esc_attr($args['name']); ?>" value="" id="<?php echo esc_attr($id); ?>" required>
            <?php foreach ($args['options'] as $option): ?>
                <option value="<?php echo esc_attr($option['val']); ?>" <?php selected($option['val'], $args['value']); ?>><?php echo esc_html($option['text']); ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <?php
    $html = ob_get_clean();
    if ($echo) {
        echo $html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- HTML is built internally with escaped values.
    }
    return $html;
}

/**
 * Renders the standard plugin settings page wrapper with a WordPress options form.
 *
 * Outputs the settings form using the WordPress Settings API helpers:
 * settings_fields(), do_settings_sections(), and submit_button().
 *
 * @since 1.0.0
 *
 * @param string $fields_slug      Option group slug passed to settings_fields().
 * @param string $settings_section Settings section slug passed to do_settings_sections().
 * @param string $title            Page heading (h1). Empty string hides it.
 * @param string $subtitle         Page sub-heading (h2). Empty string hides it.
 * @param string $button_text      Submit button label. Empty string uses the WP default.
 * @param string $form_id          Optional id attribute for the <form> element.
 * @param string $inserts          Optional raw HTML to inject at the top of the form.
 * @return void
 */
function wpmt_managers_page_template($fields_slug, $settings_section, $title = '', $subtitle = '', $button_text = '', $form_id = '', $inserts = '')
{ ?>
    <div class="wrap">
        <?php if ($title) : ?><h1><?php echo esc_html($title); ?></h1><?php endif ?>
        <?php if ($subtitle) : ?><h2><?php echo esc_html($subtitle); ?></h2><?php endif ?>
        <form method="post" action="options.php" <?php if ($form_id) echo ' id="' . esc_attr($form_id) . '"'; ?>>
            <?php
            if ($inserts) echo $inserts; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- intentional raw HTML passed by internal callers.
            settings_errors();
            settings_fields($fields_slug);
            do_settings_sections($settings_section);
            submit_button($button_text);
            ?>
        </form>
    </div>
<?php }


/**
 * Renders a tabbed admin page with navigation and tab content.
 *
 * Reads the active tab from the `tab` query parameter and fires
 * the matching tab's callback with optional parameters.
 *
 * @since 1.0.0
 *
 * @param array  $tabs  Associative array of tabs. Each key is the tab ID; each value is an array with:
 *                      - 'title'    (string)   Tab label.
 *                      - 'callback' (callable) Function to render the tab content.
 *                      - 'params'   (array)    Optional. Arguments spread into the callback.
 * @param string $title Page heading displayed above the tab navigation.
 * @param string $slug  The admin menu page slug used to build tab URLs.
 * @return void
 */
function wpmt_manager_page($tabs, $title, $slug)
{
    $current = sanitize_text_field(wp_unslash($_GET['tab'] ?? 'main')); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
?>
    <div class="wrap">
        <h1><?php echo esc_html($title); ?></h1>
        <h2 class="nav-tab-wrapper">
            <?php foreach ($tabs as $id => $tab): ?>
                <a href="?page=<?php echo esc_attr($slug); ?>&tab=<?php echo esc_attr($id); ?>"
                    class="nav-tab <?php echo $current == $id ? 'nav-tab-active' : ''; ?>">
                    <?php echo esc_html($tab['title']); ?>
                </a>
            <?php endforeach; ?>
        </h2>

        <div class="tab-content">
            <?php
            if (isset($tabs[$current]['callback'])) {
                if (isset($tabs[$current]['params'])) {
                    $args = $tabs[$current]['params'];
                    $tabs[$current]['callback'](...$args);
                } else {
                    call_user_func($tabs[$current]['callback']);
                }
            }
            ?>
        </div>
    </div>
    <link rel="stylesheet" href="<?php echo esc_url(WMT_PLUGIN_URL . 'assets/css/iframe.css'); ?>"> <?php // phpcs:ignore WordPress.WP.EnqueuedResources.NonEnqueuedStylesheet ?>
    <?php
}

/**
 * Renders an iframe wrapped in a styled container div.
 *
 * @since 1.0.0
 *
 * @param string $src URL to load inside the iframe.
 * @return void
 */
function wpmt_iframe($src)
{
    echo '<div class="iframe-wrap"><iframe src="' . esc_url($src) . '" frameborder="0"></iframe></div>';
}


/**
 * Renders the Database Manager main tab.
 *
 * Generates a fresh nonce for the current admin session and stores it in
 * $_SESSION so db-manager.php can verify the request origin, then embeds
 * Adminer inside an iframe.
 *
 * @since 1.0.0
 * @return void
 */
function wpmt_dbm_main_tab()
{
    $_SESSION['db_manager_nonce'] = wp_create_nonce('db_manager_nonce');
    wpmt_iframe(WMT_PLUGIN_URL . 'includes/db-manager/db-manager.php');
}

/**
 * Renders the File Manager main tab.
 *
 * Generates two nonces: one stored in $_SESSION for session-based verification
 * and one passed as a GET parameter so wp-fm.php can authenticate the request,
 * then embeds the file manager inside an iframe.
 *
 * @since 1.0.0
 * @return void
 */
function wpmt_fm_main_tab()
{
    $_SESSION['fm_token'] = wp_create_nonce('fm_auth');
    $fm_get_auth = wp_create_nonce('fm_get_auth');
    wpmt_iframe(WMT_PLUGIN_URL . 'includes/fm/wp-fm.php?fm_get_auth=' . $fm_get_auth);
}


/**
 * Renders the credentials/access tab for File Manager or Database Manager.
 *
 * On first save (no filename yet):
 *   - Generates a unique storage filename, fresh auth tokens, and (for FM) login credentials.
 *   - Stores the session token in $_SESSION so the redirect script can verify it.
 *   - For FM only: injects a JS snippet that intercepts the form submit, builds a
 *     secondary POST form with plain-text credentials, and forwards it to fm-redirect.php
 *     which then auto-submits to the storage file — this is the only moment the
 *     plain-text password is transmitted, it is never saved to the database.
 *
 * On subsequent loads (filename already saved):
 *   - Re-emits the filename and tokens as hidden fields to preserve them across saves.
 *   - Shows the direct link to the storage file.
 *
 * @since 1.0.0
 *
 * @param array $settings Saved option values for this tool (from get_option()).
 * @param array $params {
 *     Configuration parameters for the tool being rendered.
 *
 *     @type string $file_prefix    'fm' for File Manager, 'db' for Database Manager.
 *     @type string $settings_group Option group name used as the form field prefix.
 *     @type string $storage        Subdirectory name under includes/ where storage files live.
 *     @type string $link_title     Anchor text for the storage file link.
 * }
 * @return void
 */
function wpmt_credentials_tab(array $settings, array $params)
{
    // Reuse the existing filename or generate a unique one for the storage gate file.
    $filename = $settings['auth_form_filename'] ?? $params['file_prefix'] . '_gate_' . bin2hex(random_bytes(16)) . '.php';
    $fm = $params['file_prefix'] === 'fm' ? true : false;

    if ($fm) {
        // Reuse existing login or generate a new one.
        $login = $settings['auth_login'] ?? $params['file_prefix'] . '_' . wp_generate_password(6, false);
        $generated_password = wp_generate_password(24);
        // Plain-text password for one-time JS transmission; falls back to the stored hash
        // (which is only used as a truthy check — it will never match the FM login).
        $password = $settings['auth_password'] ?? $generated_password;
        // Hashed password persisted in the database.
        $password_to_save = $settings['auth_password'] ?? password_hash($generated_password, PASSWORD_DEFAULT);
    }

    $expired_options = array(
        array('val' => time() + 86400, 'text' => '1 day'),
        array('val' => time() + 172800, 'text' => '2 days'),
        array('val' => time() + 259200, 'text' => '3 days'),
        array('val' => time() + 604800, 'text' => '7 days')
    );

    // Prefer random_bytes (PHP 7+) for CSPRNG; fall back to openssl on older environments.
    if (function_exists('random_bytes')) {
        $session_token = bin2hex(random_bytes(32));
        $auth_token = bin2hex(random_bytes(32));
    } else {
        $auth_token = bin2hex(openssl_random_pseudo_bytes(32));
        $session_token = bin2hex(openssl_random_pseudo_bytes(32));
    }

    // Persist the filename and auth token across form saves via hidden fields.
    echo '<input type="hidden" name="' . esc_attr($params['settings_group']) . '[auth_form_filename]" value="' . esc_attr($filename) . '">';
    echo '<input type="hidden" name="' . esc_attr($params['settings_group']) . '[auth_token]" value="' . esc_attr($auth_token) . '">';
    if ($fm) {
        echo '<input type="hidden" name="' . esc_attr($params['settings_group']) . '[auth_login]" value="' . esc_attr($login) . '">';
        echo '<input type="hidden" name="' . esc_attr($params['settings_group']) . '[auth_password]" value="' . esc_attr($password_to_save) . '">';
    }
    // Preserve the existing expiry timestamp to prevent it being reset on every save.
    echo isset($settings['expired']) ? '<input type="hidden" name="' . esc_attr($params['settings_group']) . '[expired]" value="' . esc_attr($settings['expired']) . '">' : '';

    if (isset($settings['auth_form_filename'])) {
        echo '<p>' . esc_html__('Make critical changes only in this url directly', 'master-tools') . '</p><br>';
        echo 'Link: <a href="' . esc_url(WMT_PLUGIN_URL . 'includes/' . $params['storage'] . '/storage/' . $filename) . '" target="_blank">' . esc_html($params['link_title']) . '</a><br><br>';
    }

    // Show the stored expiry date or a dropdown to pick one on first setup.
    $expired_html = isset($settings['expired']) ?
        ((int)$settings['expired'] !== 0 ? wp_date('d.m.Y H:i', (int) $settings['expired']) : 'No limit') :
        wpmt_select_field(['name' => $params['settings_group'] . '[expired]', 'value' => '', 'text'  => '', 'style' => 'display: inline-block;', 'options' => $expired_options], false);

    if (!isset($settings['auth_form_filename'])) {
        echo '<p style="margin-bottom: 15px;">' . esc_html__('Please select time period and press the button to save settings', 'master-tools') . '</p>';
        // Store the session token so fm-redirect.php can verify the form origin.
        if ($fm) $_SESSION['token'] = $session_token;
    }

    echo 'Expired: ' . $expired_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- $expired_html is either a date string from wp_date() or HTML from wpmt_select_field() which escapes internally.

    // On first setup only: inject JS that intercepts the form submit and forwards
    // the plain-text FM credentials to fm-redirect.php via a secondary POST form.
    // This is the only moment the plain-text password leaves the server.
    if ($fm && !isset($settings['auth_form_filename'])) { ?>
        <script>
            jQuery(document).ready(function($) {
                $('#fm-settings-form').on('submit', function() {
                    const form = $('<form>', {
                        method: 'POST',
                        action: '<?php echo esc_js(WMT_PLUGIN_URL . 'includes/fm/fm-redirect.php'); ?>',
                        target: '_blank'
                    });

                    form.append($('<input>', {
                        type: 'hidden',
                        name: 'fm_usr',
                        value: '<?php echo esc_js($login); ?>'
                    }));
                    form.append($('<input>', {
                        type: 'hidden',
                        name: 'fm_pwd',
                        value: '<?php echo esc_js($password); ?>'
                    }));
                    form.append($('<input>', {
                        type: 'hidden',
                        name: 'token',
                        value: '<?php echo esc_js($session_token); ?>'
                    }));
                    form.append($('<input>', {
                        type: 'hidden',
                        name: 'redirect_url',
                        value: '<?php echo esc_js(WMT_PLUGIN_URL . 'includes/fm/storage/' . $filename); ?>'
                    }));
                    $('body').append(form);
                    form.submit()
                })
            });
        </script>
<?php }
}
