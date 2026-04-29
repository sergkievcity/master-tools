<?php
// Exit if accessed directly
if (! defined('ABSPATH')) exit;

/**
 * Redirect row template (partial).
 *
 * Renders a single redirect rule row inside the redirect manager UI.
 *
 * Expected variables injected via include scope:
 *
 * @var int|string $wpmt_row_num  Row index, or '__NUM__' for the JS clone template.
 * @var array      $wpmt_redirect_fields   Saved redirect rules passed from RedirectsHandler::redirect_field_template().
 */

// Sanitise row index once — it is either a positive integer or the JS placeholder '__NUM__'.
$wpmt_row_num = esc_attr($wpmt_row_num);

// Shorthand for the current row's saved values.
$wpmt_row = isset($wpmt_redirect_fields[$wpmt_row_num]) ? $wpmt_redirect_fields[$wpmt_row_num] : [];

// phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped -- $wpmt_row_num is pre-escaped via esc_attr() above.
?>
<div class="redirect-field-wrap" data-num="<?php echo $wpmt_row_num; ?>" data-name="redirect_fields">
    <div class="redirect-field">
        <div class="redirect-row">
            <div class="redirect-checkbox">
                <input type="checkbox"
                    id="redirect_fields[<?php echo $wpmt_row_num; ?>][to_lowercase]"
                    name="redirect_fields[<?php echo $wpmt_row_num; ?>][to_lowercase]"
                    value="1"
                    <?php checked($wpmt_row['to_lowercase'] ?? 0, 1); ?>>
                <label class="description" style="margin-left: 5px;" for="redirect_fields[<?php echo $wpmt_row_num; ?>][to_lowercase]">
                    <?php echo esc_html(__('Convert to lowercase', 'master-tools')); ?>
                    <span style="cursor:pointer; margin-left: 5px;" class="dashicons dashicons-editor-spellcheck"
                        title="<?php echo esc_attr(__('Sometimes required to avoid redirect loops — when enabled, the destination URL is immediately lowercased.', 'master-tools')); ?>"></span>
                </label>
            </div>
            <div class="redirect-checkbox">
                <input type="checkbox"
                    id="redirect_fields[<?php echo $wpmt_row_num; ?>][reg_exp]"
                    name="redirect_fields[<?php echo $wpmt_row_num; ?>][reg_exp]"
                    value="1"
                    <?php checked($wpmt_row['reg_exp'] ?? 0, 1); ?>>
                <label class="description" style="margin-left: 5px;" for="redirect_fields[<?php echo $wpmt_row_num; ?>][reg_exp]">
                    <?php echo esc_html(__('Use regex with', 'master-tools')); ?> <code>preg_match()</code>
                    <span style="cursor:pointer; margin-left: 5px;" class="dashicons dashicons-code-standards"
                        title="<?php echo esc_attr(__('Enter only the pattern string in the From field, e.g. #^page/(.+)$#', 'master-tools')); ?>"></span>
                </label>
            </div>
            <div class="redirect-checkbox">
                <input type="checkbox"
                    id="redirect_fields[<?php echo $wpmt_row_num; ?>][target_var]"
                    name="redirect_fields[<?php echo $wpmt_row_num; ?>][target_var]"
                    value="1"
                    <?php checked($wpmt_row['target_var'] ?? 0, 1); ?>>
                <label class="description" style="margin-left: 5px;" for="redirect_fields[<?php echo $wpmt_row_num; ?>][target_var]">
                    <?php echo esc_html(__('Use regex capture groups {1}, {2}', 'master-tools')); ?> &hellip;
                    <span style="cursor:pointer; margin-left: 5px;" class="dashicons dashicons-editor-code"
                        title="<?php echo esc_attr(__('In the To field, wrap capture group numbers in curly braces, e.g. {1}', 'master-tools')); ?>"></span>
                </label>
            </div>
        </div>
        <div class="redirect-row">
            <div class="redirect-input" style="flex-grow: 1">
                <label style="margin-bottom: 5px;" for="redirect_fields[<?php echo $wpmt_row_num; ?>][from_url]">
                    <?php echo esc_html(__('From URL (relative path, no domain)', 'master-tools')); ?>
                </label>
                <input required type="text"
                    name="redirect_fields[<?php echo $wpmt_row_num; ?>][from_url]"
                    id="redirect_fields[<?php echo $wpmt_row_num; ?>][from_url]"
                    value="<?php echo esc_attr($wpmt_row['from_url'] ?? ''); ?>">
            </div>
            <div class="redirect-input" style="flex-grow: 1">
                <label style="margin-bottom: 5px;" for="redirect_fields[<?php echo $wpmt_row_num; ?>][to_url]"
                    title="<?php echo esc_attr(__('For the same domain a relative path is sufficient; for external domains provide the full URL.', 'master-tools')); ?>">
                    <?php echo esc_html(__('To URL (full URL for external domains)', 'master-tools')); ?>
                </label>
                <input required type="text"
                    name="redirect_fields[<?php echo $wpmt_row_num; ?>][to_url]"
                    id="redirect_fields[<?php echo $wpmt_row_num; ?>][to_url]"
                    value="<?php echo esc_attr($wpmt_row['to_url'] ?? ''); ?>">
            </div>
            <div class="redirect-input">
                <label style="margin-bottom: 5px;" for="redirect_fields[<?php echo $wpmt_row_num; ?>][http_code]">
                    <?php echo esc_html(__('HTTP code', 'master-tools')); ?>
                </label>
                <select name="redirect_fields[<?php echo $wpmt_row_num; ?>][http_code]"
                    id="redirect_fields[<?php echo $wpmt_row_num; ?>][http_code]"
                    required>
                    <?php foreach ([301, 302, 303, 304, 307, 308] as $wpmt_code) : ?>
                        <option value="<?php echo absint($wpmt_code); ?>" <?php selected($wpmt_row['http_code'] ?? '', (string) $wpmt_code); ?>>
                            <?php echo absint($wpmt_code); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="redirect-input">
                <label style="margin-bottom: 5px;" for="redirect_fields[<?php echo $wpmt_row_num; ?>][priority]"
                    title="<?php echo esc_attr(__('Affects the order rules are applied — lower value means the rule fires earlier.', 'master-tools')); ?>">
                    <?php echo esc_html(__('Priority', 'master-tools')); ?>
                </label>
                <input type="number" required
                    name="redirect_fields[<?php echo $wpmt_row_num; ?>][priority]"
                    id="redirect_fields[<?php echo $wpmt_row_num; ?>][priority]"
                    value="<?php echo esc_attr($wpmt_row['priority'] ?? ''); ?>">
            </div>
        </div>
    </div>
    <div class="redirect-delete">
        <span style="cursor:pointer; margin-left: 5px; font-size: 40px; color: #d63638;"
            class="dashicons dashicons-trash"
            title="<?php echo esc_attr(__('Delete redirect', 'master-tools')); ?>"></span>
    </div>
</div>
<?php // phpcs:enable WordPress.Security.EscapeOutput.OutputNotEscaped ?>
