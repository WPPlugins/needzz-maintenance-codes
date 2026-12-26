<?php
/**
 * View: Maintenance Tab
 *
 * Variables:
 * @var string $mode
 * @var string $html
 * @var bool   $is_pro
 * @var bool   $has_elementor
 * @var string $content_source
 * @var int    $template_id
 */
if (!defined('ABSPATH')) exit;

$is_pro          = !empty($is_pro);
$has_elementor   = !empty($has_elementor);
$content_source  = ($content_source === 'elementor') ? 'elementor' : 'editor';
$template_id     = (int) $template_id;
$using_elementor = $content_source === 'elementor' && $template_id > 0;
?>
<div class="bf-card">
    <div class="bf-card-header">Maintenance Mode</div>
    <div class="bf-card-body">
        <form method="post" action="" data-ajax="save-maintenance-mode">
            <?php wp_nonce_field('bfcodes_admin_actions'); ?>
            <p><strong>Current status:</strong> <span class="bf-badge <?php echo $mode === 'on' ? 'bf-badge-danger' : 'bf-badge-success'; ?>"><?php echo esc_html(strtoupper($mode)); ?></span></p>
            <label>
                <select name="bfcodes_toggle_maintenance" style="width:200px;">
                    <option value="on" <?php selected($mode, 'on'); ?>>Enabled (site locked)</option>
                    <option value="off" <?php selected($mode, 'off'); ?>>Disabled (site accessible)</option>
                </select>
            </label>
            <p class="description">When enabled, only users with a valid code can access the site (logged-in admins have automatic access).</p>
            <p><button type="submit" class="button button-primary">Save Mode</button></p>
        </form>
    </div>
</div>

<div class="bf-card">
    <div class="bf-card-header">Maintenance Page Content</div>
    <div class="bf-card-body">
        <div class="bf-editor-toolbar">
            <button type="button" class="button" id="bf-insert-form" <?php echo $using_elementor ? 'disabled' : ''; ?>>
                Insert access form <code>[bfcodes_form]</code>
            </button>
                <?php if ($has_elementor): ?>
                    <button type="button" class="button bf-btn-elementor" id="bf-edit-elementor">
                        <span class="dashicons dashicons-layout"></span>
                        <?php echo $using_elementor ? esc_html__('Edit with Elementor', 'needzz-maintenance-codes') : esc_html__('Design with Elementor', 'needzz-maintenance-codes'); ?>
                    </button>
                    <?php if ($using_elementor): ?>
                        <button type="button" class="button" id="bf-use-wp-editor">
                            <?php esc_html_e('Use WordPress editor', 'needzz-maintenance-codes'); ?>
                        </button>
                    <?php endif; ?>
                <?php else: ?>
                    <a class="button" href="<?php echo esc_url(admin_url('plugin-install.php?s=elementor&tab=search&type=term')); ?>">
                        <?php esc_html_e('Install Elementor (free) to design this page', 'needzz-maintenance-codes'); ?>
                    </a>
                <?php endif; ?>
        </div>

        <?php if ($using_elementor): ?>
            <p class="description">
                <?php esc_html_e('This maintenance page is designed in Elementor. Use the button above to open the builder. The access form can be added in Elementor with a Shortcode widget: [bfcodes_form]', 'needzz-maintenance-codes'); ?>
            </p>
        <?php else: ?>
            <p class="description">
                <?php esc_html_e('Use the visual editor (free) for headings, images, and layout. Switch to Text for raw HTML. Shortcode for the access form:', 'needzz-maintenance-codes'); ?>
                <code>[bfcodes_form]</code>
            </p>
            <form method="post" action="" data-ajax="save-maintenance-html">
                <?php wp_nonce_field('bfcodes_admin_actions'); ?>
                <?php
                wp_editor($html, 'bfcodes_maintenance_html', [
                    'textarea_name' => 'bfcodes_maintenance_html',
                    'textarea_rows' => 16,
                    'teeny' => false,
                    'media_buttons' => true,
                    'wpautop' => true,
                    'default_editor' => 'tinymce',
                    'quicktags' => true,
                    'tinymce' => [
                        'wpautop' => true,
                        'toolbar1' => 'formatselect,bold,italic,underline,bullist,numlist,blockquote,alignleft,aligncenter,alignright,link,unlink,wp_more,fullscreen,wp_adv',
                        'toolbar2' => 'strikethrough,hr,forecolor,pastetext,removeformat,charmap,outdent,indent,undo,redo,wp_help',
                    ],
                ]);
                ?>
                <p style="margin-top:15px;"><button type="submit" class="button button-primary">Save Content</button></p>
            </form>
        <?php endif; ?>

        <div class="bf-preview-wrap" id="bf-preview">
            <strong>Live Preview:</strong>
            <div style="margin-top:10px;">
                <iframe
                    id="bf-preview-iframe"
                    src="<?php echo esc_url(admin_url('admin-ajax.php?action=bfcodes_maintenance_preview&_wpnonce=' . wp_create_nonce('bfcodes_preview_nonce'))); ?>"
                    style="width:100%;min-height:600px;border:1px solid #ddd;border-radius:4px;background:#fff;"
                    frameborder="0"
                ></iframe>
            </div>
        </div>
    </div>
</div>
