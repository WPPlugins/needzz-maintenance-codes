<?php
/**
 * View: Codes Tab
 *
 * Variables:
 * @var bool $is_pro Whether PRO license is active
 * @var array $codes List of codes
 */
if (!defined('ABSPATH')) exit;
?>

<!-- Generate Codes -->
<div class="bf-card">
    <div class="bf-card-header"><?php esc_html_e('Generate New Codes', 'needzz-maintenance-codes'); ?></div>
    <div class="bf-card-body">
        <form method="post" action="" data-ajax="generate-codes" style="display:inline-flex;gap:10px;align-items:center;">
            <?php wp_nonce_field('bfcodes_admin_actions'); ?>
            <label><?php esc_html_e('Number of codes:', 'needzz-maintenance-codes'); ?></label>
            <input type="number" name="bfcodes_count" min="1" max="1000" value="10" style="width:100px;">
            <label><?php esc_html_e('Length:', 'needzz-maintenance-codes'); ?></label>
            <input type="number" name="bfcodes_length" min="4" max="20" value="8" style="width:80px;">
            <label><?php esc_html_e('Max uses/code:', 'needzz-maintenance-codes'); ?></label>
            <input type="number" name="bfcodes_max_uses" min="1" max="20000" value="1" style="width:80px;">
            <button type="submit" class="bf-btn bf-btn-success"><?php esc_html_e('Generate', 'needzz-maintenance-codes'); ?></button>
        </form>
        <p class="description" style="margin-top:10px;"><?php esc_html_e('Random alphanumeric codes, without ambiguous characters (0,O,1,I,l).', 'needzz-maintenance-codes'); ?></p>
    </div>
</div>

<!-- Bulk Import -->
<div class="bf-card">
    <div class="bf-card-header"><?php esc_html_e('Import Code List', 'needzz-maintenance-codes'); ?></div>
    <div class="bf-card-body">
        <form method="post" action="">
            <?php wp_nonce_field('bfcodes_admin_actions'); ?>
            <textarea name="bfcodes_import_list" rows="5" style="width:100%;font-family:monospace;" placeholder="code1&#10;code2&#10;code3"></textarea>
            <p class="description"><?php esc_html_e('One code per line. Duplicates will be ignored.', 'needzz-maintenance-codes'); ?></p>
            <button type="submit" class="bf-btn"><?php esc_html_e('Import List', 'needzz-maintenance-codes'); ?></button>
        </form>
    </div>
</div>

<!-- Manual Add -->
<div class="bf-card">
    <div class="bf-card-header"><?php esc_html_e('Add Code Manually', 'needzz-maintenance-codes'); ?></div>
    <div class="bf-card-body">
        <form method="post" action="" data-ajax="add-manual-code" style="display:inline-flex;gap:10px;align-items:center;">
            <?php wp_nonce_field('bfcodes_admin_actions'); ?>
            <input type="text" name="bfcodes_manual_code" placeholder="<?php esc_attr_e('ex: BLACKFRIDAY2024', 'needzz-maintenance-codes'); ?>" style="width:250px;">
            <label><?php esc_html_e('Max uses:', 'needzz-maintenance-codes'); ?></label>
            <input type="number" name="bfcodes_manual_max_uses" min="1" max="20000" value="1" style="width:80px;">
            <button type="submit" class="bf-btn"><?php esc_html_e('Add', 'needzz-maintenance-codes'); ?></button>
        </form>
    </div>
</div>

<!-- Codes Table -->
<div class="bf-card">
    <div class="bf-card-header">
        <?php
        /* translators: %d: number of codes in the table */
        printf(esc_html__('All Codes (%d displayed)', 'needzz-maintenance-codes'), (int) count($codes));
        ?>
        <form method="post" action="" style="float:right;">
            <?php wp_nonce_field('bfcodes_admin_actions'); ?>
            <button type="submit" name="bfcodes_export_csv" value="1" class="bf-btn bf-btn-success">📊 <?php esc_html_e('Export CSV', 'needzz-maintenance-codes'); ?></button>
        </form>
    </div>
    <div class="bf-card-body" style="overflow-x:auto;">
        <?php if (empty($codes)): ?>
            <p style="text-align:center;color:#999;"><?php esc_html_e('No codes generated yet.', 'needzz-maintenance-codes'); ?></p>
        <?php else: ?>
        <table class="bf-table">
            <thead>
                <tr>
                    <th><?php esc_html_e('ID', 'needzz-maintenance-codes'); ?></th>
                    <th><?php esc_html_e('Code', 'needzz-maintenance-codes'); ?></th>
                    <th><?php esc_html_e('Uses', 'needzz-maintenance-codes'); ?></th>
                    <th><?php esc_html_e('Max', 'needzz-maintenance-codes'); ?></th>
                    <th><?php esc_html_e('Status', 'needzz-maintenance-codes'); ?></th>
                    <th><?php esc_html_e('Used By IPs', 'needzz-maintenance-codes'); ?></th>
                    <th><?php esc_html_e('Created', 'needzz-maintenance-codes'); ?></th>
                    <th><?php esc_html_e('Actions', 'needzz-maintenance-codes'); ?></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($codes as $c):
                    $is_exhausted = $c->used >= $c->max_uses;
                    $status_class = $is_exhausted ? 'bf-badge-danger' : 'bf-badge-success';
                    $status_text = $is_exhausted ? __('Expired', 'needzz-maintenance-codes') : __('Active', 'needzz-maintenance-codes');
                    
                    // Parse used_by field (JSON array of IPs)
                    $used_by_ips = [];
                    if (!empty($c->used_by)) {
                        $decoded = json_decode($c->used_by, true);
                        if (is_array($decoded)) {
                            $used_by_ips = $decoded;
                        } else {
                            // Legacy: single IP string
                            $used_by_ips = [$c->used_by];
                        }
                    }
                    $more_ips = max(0, count($used_by_ips) - 3);
                ?>
                <tr>
                    <td><?php echo (int) $c->id; ?></td>
                    <td><code class="bf-code"><?php echo esc_html($c->code); ?></code></td>
                    <td><?php echo (int) $c->used; ?></td>
                    <td><?php echo (int) $c->max_uses; ?></td>
                    <td><span class="bf-badge <?php echo esc_attr($status_class); ?>"><?php echo esc_html($status_text); ?></span></td>
                    <td>
                        <?php if (!empty($used_by_ips)): ?>
                            <span title="<?php echo esc_attr(implode(', ', $used_by_ips)); ?>" style="cursor:help;">
                                <?php echo esc_html(implode(', ', array_slice($used_by_ips, 0, 3))); ?>
                                <?php if ($more_ips) : ?>
                                    <span style="color:#999;">
                                        <?php
                                        /* translators: %d: number of further IP addresses not shown */
                                        echo esc_html(sprintf(__('+%d more', 'needzz-maintenance-codes'), $more_ips));
                                        ?>
                                    </span>
                                <?php endif; ?>
                            </span>
                        <?php else: ?>
                            <span style="color:#999;">—</span>
                        <?php endif; ?>
                    </td>
                    <td><?php echo esc_html(wp_date('Y-m-d H:i', strtotime($c->created_at))); ?></td>
                    <td>
                        <button class="bf-btn bf-btn-small bf-share-code" data-code="<?php echo esc_url(home_url('/?access_code=' . rawurlencode($c->code))); ?>" title="<?php esc_attr_e('Copy full URL to clipboard', 'needzz-maintenance-codes'); ?>">📋</button>
                        <button class="bf-btn bf-btn-small bf-toggle-code" data-id="<?php echo (int) $c->id; ?>" title="<?php esc_attr_e('Toggle used', 'needzz-maintenance-codes'); ?>">
                            <?php echo $is_exhausted ? '✓' : '✗'; ?>
                        </button>
                        <button class="bf-btn bf-btn-danger bf-btn-small bf-delete-code" data-id="<?php echo (int) $c->id; ?>" title="<?php esc_attr_e('Delete', 'needzz-maintenance-codes'); ?>">🗑️</button>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <?php endif; ?>
    </div>
</div>
