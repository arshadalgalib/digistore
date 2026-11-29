<?php
/**
 * DigiStore Support Desk — Staff admin UI
 *
 * @package DigiStore
 */

if (!defined('ABSPATH')) {
    exit;
}

add_action('admin_menu', function() {
    add_menu_page(
        __('Support Desk', 'digistore'),
        __('Tickets', 'digistore'),
        apply_filters('dsp_admin_capability', 'manage_woocommerce'),
        'digistore-support',
        'dsp_admin_page',
        'dashicons-tickets',
        56
    );
});

add_action('admin_enqueue_scripts', function($hook) {
    if ($hook !== 'toplevel_page_digistore-support') return;

    wp_enqueue_style('dsp-admin', DSP_URI . '/admin.css', [], DSP_VERSION);
    wp_enqueue_script('dsp-admin', DSP_URI . '/admin.js', ['jquery'], DSP_VERSION, true);
    wp_localize_script('dsp-admin', 'dspAdmin', [
        'ajaxUrl' => admin_url('admin-ajax.php'),
        'nonce'   => wp_create_nonce(DSP_NONCE),
        'confirmCleanup' => __('Delete ALL legacy ticket data (old posts + tables)? This cannot be undone.', 'digistore'),
    ]);
});

function dsp_admin_page() {
    if (!dsp_is_staff()) {
        wp_die(esc_html__('Insufficient permissions.', 'digistore'));
    }

    $viewer_id = get_current_user_id();
    $status_filter = sanitize_key($_GET['status'] ?? '');
    $search = sanitize_text_field(wp_unslash($_GET['s'] ?? ''));
    $page = max(1, (int)($_GET['paged'] ?? 1));

    $result = dsp_list([
        'viewer_id' => $viewer_id,
        'page'      => $page,
        'per_page'  => 25,
        'status'    => $status_filter,
        'search'    => $search,
    ]);

    $ticket = null;
    if (!empty($_GET['ticket'])) {
        $ticket = dsp_get_ticket((int)$_GET['ticket'], $viewer_id);
    }

    $statuses = dsp_statuses();
    $nonce = wp_create_nonce(DSP_NONCE);
    ?>
    <div class="wrap dsp-admin">
        <h1 class="wp-heading-inline"><?php esc_html_e('Support Desk', 'digistore'); ?></h1>

        <div class="dsp-toolbar">
            <form method="get" class="dsp-search">
                <input type="hidden" name="page" value="digistore-support">
                <input type="search" name="s" value="<?php echo esc_attr($search); ?>" placeholder="<?php esc_attr_e('Search tickets...', 'digistore'); ?>">
                <select name="status" aria-label="<?php esc_attr_e('Status', 'digistore'); ?>">
                    <option value=""><?php esc_html_e('All Statuses', 'digistore'); ?></option>
                    <?php foreach ($statuses as $key => $label): ?>
                        <option value="<?php echo esc_attr($key); ?>" <?php selected($status_filter, $key); ?>>
                            <?php echo esc_html($label); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <button type="submit" class="button"><?php esc_html_e('Filter', 'digistore'); ?></button>
                <?php if ($status_filter || $search): ?>
                    <a href="<?php echo esc_url(admin_url('admin.php?page=digistore-support')); ?>" class="button"><?php esc_html_e('Clear', 'digistore'); ?></a>
                <?php endif; ?>
            </form>
        </div>

        <div class="dsp-grid">
            <div class="dsp-list-pane">
                <table class="wp-list-table widefat fixed striped">
                    <thead>
                        <tr>
                            <th scope="col"><?php esc_html_e('Ticket', 'digistore'); ?></th>
                            <th scope="col"><?php esc_html_e('Customer', 'digistore'); ?></th>
                            <th scope="col"><?php esc_html_e('Status', 'digistore'); ?></th>
                            <th scope="col"><?php esc_html_e('Updated', 'digistore'); ?></th>
                            <th scope="col"><?php esc_html_e('Actions', 'digistore'); ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($result['tickets'])): ?>
                            <tr><td colspan="5" style="text-align:center;padding:40px"><?php esc_html_e('No tickets found.', 'digistore'); ?></td></tr>
                        <?php else: foreach ($result['tickets'] as $t): ?>
                            <tr class="<?php echo $ticket && (int)$ticket['id'] === (int)$t['id'] ? 'dsp-selected' : ''; ?>">
                                <td>
                                    <strong>#<?php echo esc_html($t['number']); ?></strong><br>
                                    <a href="<?php echo esc_url(add_query_arg('ticket', (int)$t['id'])); ?>">
                                        <?php echo esc_html(wp_trim_words($t['subject'], 10)); ?>
                                    </a>
                                    <div class="dsp-meta">
                                        <span class="dsp-badge dsp-priority-<?php echo esc_attr($t['priority']); ?>"><?php echo esc_html(dsp_priorities()[$t['priority']] ?? $t['priority']); ?></span>
                                        <span class="dsp-badge dsp-category-<?php echo esc_attr($t['category']); ?>"><?php echo esc_html(dsp_categories()[$t['category']] ?? $t['category']); ?></span>
                                        <?php if ((int)$t['order_id']): ?><span class="dsp-order-ref"><?php echo esc_html(sprintf(__('Order #%d', 'digistore'), (int)$t['order_id'])); ?></span><?php endif; ?>
                                    </div>
                                </td>
                                <td>
                                    <?php
                                    $customer = (int)$t['user_id'] ? get_userdata((int)$t['user_id']) : false;
                                    if ($customer) {
                                        echo esc_html($customer->display_name) . '<br><small>' . esc_html($customer->user_email) . '</small>';
                                    } elseif (!empty($t['guest_email'])) {
                                        echo esc_html($t['guest_name'] ?: __('Guest', 'digistore')) . '<br><small>' . esc_html($t['guest_email']) . '</small>';
                                    } else {
                                        echo esc_html(sprintf(__('User #%d', 'digistore'), (int)$t['user_id']));
                                    }
                                    ?>
                                </td>
                                <td>
                                    <span class="dsp-badge dsp-status-<?php echo esc_attr($t['status']); ?>">
                                        <?php echo esc_html($statuses[$t['status']] ?? $t['status']); ?>
                                    </span>
                                </td>
                                <td><?php echo esc_html(mysql2date(get_option('date_format'), $t['updated_at'])); ?></td>
                                <td>
                                    <a href="<?php echo esc_url(add_query_arg('ticket', (int)$t['id'])); ?>" class="button button-small">
                                        <?php esc_html_e('View', 'digistore'); ?>
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; endif; ?>
                    </tbody>
                </table>

                <?php if ($result['pages'] > 1): ?>
                    <nav class="dsp-pagination" aria-label="<?php esc_attr_e('Tickets pages', 'digistore'); ?>">
                        <?php
                        echo paginate_links([
                            'base'      => add_query_arg(['paged' => '%#%'], remove_query_arg('ticket')),
                            'format'    => '',
                            'current'   => $page,
                            'total'     => $result['pages'],
                            'prev_text' => '&laquo;',
                            'next_text' => '&raquo;',
                        ]);
                        ?>
                    </nav>
                <?php endif; ?>
            </div>

            <div class="dsp-detail-pane">
                <?php if ($ticket): ?>
                    <div class="dsp-ticket-detail" data-ticket-id="<?php echo esc_attr($ticket['id']); ?>">
                        <div class="dsp-ticket-header">
                            <h2><?php echo esc_html($ticket['subject']); ?></h2>
                            <p class="dsp-ticket-sub">
                                #<?php echo esc_html($ticket['number']); ?> ·
                                <?php echo esc_html(mysql2date(get_option('date_format') . ' ' . get_option('time_format'), $ticket['created_at'])); ?>
                                <?php if ((int)$ticket['assigned_to']): ?>
                                    · <?php echo esc_html(sprintf(__('Agent: %s', 'digistore'), dsp_display_name((int)$ticket['assigned_to']))); ?>
                                <?php endif; ?>
                            </p>
                            <div class="dsp-badges">
                                <span class="dsp-badge dsp-status-<?php echo esc_attr($ticket['status']); ?>"><?php echo esc_html($statuses[$ticket['status']] ?? $ticket['status']); ?></span>
                                <span class="dsp-badge dsp-priority-<?php echo esc_attr($ticket['priority']); ?>"><?php echo esc_html(dsp_priorities()[$ticket['priority']] ?? $ticket['priority']); ?></span>
                                <span class="dsp-badge dsp-category-<?php echo esc_attr($ticket['category']); ?>"><?php echo esc_html(dsp_categories()[$ticket['category']] ?? $ticket['category']); ?></span>
                            </div>
                            <?php
                            $env = function_exists('dsa_get_all_meta') ? dsa_get_all_meta((int)$ticket['id']) : [];
                            $env_rows = [];
                            if (!empty($env['product_version'])) $env_rows[__('Product version', 'digistore')] = $env['product_version'];
                            if (!empty($env['order_number'])) $env_rows[__('Order', 'digistore')] = '#' . $env['order_number'];
                            if (!empty($env['wp_version'])) $env_rows['WordPress'] = $env['wp_version'];
                            if (!empty($env['wc_version'])) $env_rows['WooCommerce'] = $env['wc_version'];
                            if (!empty($env['php_version'])) $env_rows['PHP'] = $env['php_version'];
                            if ($env_rows || !empty($env['env_info'])) :
                                ?>
                                <div class="dsp-env">
                                    <strong><?php esc_html_e('Auto-captured context', 'digistore'); ?></strong>
                                    <?php foreach ($env_rows as $k => $v) : ?>
                                        <span class="dsp-env-item"><?php echo esc_html($k); ?>: <b><?php echo esc_html($v); ?></b></span>
                                    <?php endforeach; ?>
                                    <?php if (!empty($env['env_info'])) : ?>
                                        <p class="dsp-env-note"><?php echo esc_html($env['env_info']); ?></p>
                                    <?php endif; ?>
                                </div>
                            <?php endif; ?>
                        </div>

                        <div class="dsp-messages">
                            <?php foreach ($ticket['messages'] as $msg): ?>
                                <div class="dsp-message <?php echo (int)$msg['is_customer'] ? 'dsp-customer' : 'dsp-staff'; ?>">
                                    <div class="dsp-message-head">
                                        <strong><?php echo esc_html($msg['display_name'] ?? dsp_display_name((int)$msg['user_id'])); ?></strong>
                                        <time><?php echo esc_html(mysql2date(get_option('date_format') . ' ' . get_option('time_format'), $msg['created_at'])); ?></time>
                                    </div>
                                    <div class="dsp-message-body"><?php echo wp_kses_post(wpautop($msg['message'])); ?></div>
                                    <?php if (!empty($msg['attachments'])): ?>
                                        <div class="dsp-attachments">
                                            <?php foreach ($msg['attachments'] as $att): ?>
                                                <a class="dsp-attachment" href="<?php echo esc_url(add_query_arg([
                                                    'action' => 'dsp_download',
                                                    'attachment_id' => (int)$att['id'],
                                                    'nonce' => $nonce,
                                                ], admin_url('admin-ajax.php'))); ?>">
                                                    <span class="dashicons dashicons-media-document"></span>
                                                    <?php echo esc_html($att['file_name']); ?>
                                                    <span class="dsp-file-size"><?php echo esc_html(size_format((int)$att['file_size'])); ?></span>
                                                </a>
                                            <?php endforeach; ?>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            <?php endforeach; ?>
                        </div>

                        <form method="post" enctype="multipart/form-data" class="dsp-reply-form" data-ticket-id="<?php echo esc_attr($ticket['id']); ?>">
                            <?php wp_nonce_field(DSP_NONCE, 'nonce'); ?>
                            <input type="hidden" name="action" value="dsp_reply">
                            <input type="hidden" name="ticket_id" value="<?php echo esc_attr($ticket['id']); ?>">

                            <h3><?php esc_html_e('Add Reply', 'digistore'); ?></h3>
                            <div class="dsp-canned-row">
                                <select class="dsp-canned-select" data-ticket-id="<?php echo esc_attr($ticket['id']); ?>" aria-label="<?php esc_attr_e('Saved replies', 'digistore'); ?>">
                                    <option value=""><?php esc_html_e('— Insert saved reply —', 'digistore'); ?></option>
                                </select>
                                <button type="button" class="button dsp-canned-insert"><?php esc_html_e('Insert', 'digistore'); ?></button>
                            </div>
                            <?php do_action('dsp_agent_reply_toolbar', $ticket); ?>
                            <textarea name="message" rows="4" placeholder="<?php esc_attr_e('Write your reply...', 'digistore'); ?>" required></textarea>

                            <div class="dsp-file-row">
                                <input type="file" name="files[]" multiple accept="image/*,.pdf,.txt,.zip">
                                <span class="dsp-hint"><?php esc_html_e('Max 10MB per file. Images, PDF, TXT, ZIP.', 'digistore'); ?></span>
                            </div>

                            <div class="dsp-status-row">
                                <label for="dsp-status-select"><?php esc_html_e('Change status:', 'digistore'); ?></label>
                                <select name="status" id="dsp-status-select">
                                    <?php foreach ($statuses as $key => $label): ?>
                                        <option value="<?php echo esc_attr($key); ?>" <?php selected($ticket['status'], $key); ?>>
                                            <?php echo esc_html($label); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                <input type="text" name="note" placeholder="<?php esc_attr_e('Optional note...', 'digistore'); ?>">
                                <button type="submit" class="button button-primary dsp-btn-reply"><?php esc_html_e('Send Reply', 'digistore'); ?></button>
                                <button type="button" class="button dsp-btn-status"><?php esc_html_e('Update Status Only', 'digistore'); ?></button>
                            </div>
                        </form>
                    </div>
                <?php else: ?>
                    <div class="dsp-empty">
                        <span class="dashicons dashicons-tickets"></span>
                        <p><?php esc_html_e('Select a ticket from the list to view the conversation.', 'digistore'); ?></p>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <div class="dsp-legacy card">
            <h2><?php esc_html_e('Saved replies', 'digistore'); ?></h2>
            <p><?php esc_html_e('Variables: {{customer_name}} {{ticket_id}} {{product_name}} {{product_version}} {{order_number}}', 'digistore'); ?></p>
            <?php if ( function_exists( 'dsa_canned_all' ) ) : $canned = dsa_canned_all(); ?>
                <table class="wp-list-table widefat striped">
                    <thead><tr><th><?php esc_html_e( 'Title', 'digistore' ); ?></th><th><?php esc_html_e( 'Category', 'digistore' ); ?></th><th><?php esc_html_e( 'Actions', 'digistore' ); ?></th></tr></thead>
                    <tbody>
                        <?php foreach ( $canned as $cid => $c ) : ?>
                            <tr>
                                <td><strong><?php echo esc_html( $c['title'] ); ?></strong><br><small><?php echo esc_html( wp_trim_words( $c['body'], 14 ) ); ?></small></td>
                                <td><?php echo esc_html( $c['category'] ); ?></td>
                                <td>
                                    <button type="button" class="button button-small dsp-canned-edit" data-id="<?php echo esc_attr( $cid ); ?>" data-title="<?php echo esc_attr( $c['title'] ); ?>" data-category="<?php echo esc_attr( $c['category'] ); ?>" data-body="<?php echo esc_attr( $c['body'] ); ?>"><?php esc_html_e( 'Edit', 'digistore' ); ?></button>
                                    <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="display:inline">
                                        <input type="hidden" name="action" value="dsp_canned">
                                        <input type="hidden" name="canned_action" value="delete">
                                        <input type="hidden" name="canned_id" value="<?php echo esc_attr( $cid ); ?>">
                                        <?php wp_nonce_field( DSP_NONCE ); ?>
                                        <button type="submit" class="button button-small button-link-delete" onclick="return confirm('<?php echo esc_js( __( 'Delete this reply?', 'digistore' ) ); ?>')"><?php esc_html_e( 'Delete', 'digistore' ); ?></button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" id="dspCannedForm" style="margin-top:12px;display:grid;gap:8px;max-width:640px">
                    <input type="hidden" name="action" value="dsp_canned">
                    <input type="hidden" name="canned_action" id="dspCannedAction" value="create">
                    <input type="hidden" name="canned_id" id="dspCannedId" value="">
                    <?php wp_nonce_field( DSP_NONCE ); ?>
                    <h3 id="dspCannedHeading"><?php esc_html_e( 'New saved reply', 'digistore' ); ?></h3>
                    <input type="text" name="canned_title" id="dspCannedTitle" placeholder="<?php esc_attr_e( 'Title', 'digistore' ); ?>" required maxlength="120">
                    <input type="text" name="canned_category" id="dspCannedCat" placeholder="<?php esc_attr_e( 'Category (general, technical, billing)', 'digistore' ); ?>">
                    <textarea name="canned_body" id="dspCannedBody" rows="5" placeholder="<?php esc_attr_e( 'Reply body with {{variables}}…', 'digistore' ); ?>" required></textarea>
                    <p><button type="submit" class="button button-primary"><?php esc_html_e( 'Save reply', 'digistore' ); ?></button></p>
                </form>
                <script>
                document.querySelectorAll('.dsp-canned-edit').forEach(function(btn) {
                    btn.addEventListener('click', function() {
                        document.getElementById('dspCannedAction').value = 'create';
                        document.getElementById('dspCannedId').value = btn.dataset.id;
                        document.getElementById('dspCannedTitle').value = btn.dataset.title;
                        document.getElementById('dspCannedCat').value = btn.dataset.category;
                        document.getElementById('dspCannedBody').value = btn.dataset.body;
                        document.getElementById('dspCannedHeading').textContent = btn.dataset.title;
                        document.getElementById('dspCannedForm').scrollIntoView({behavior: 'smooth'});
                    });
                });
                </script>
            <?php endif; ?>
        </div>

        <div class="dsp-legacy card">
            <h2><?php esc_html_e('Legacy ticket data', 'digistore'); ?></h2>
            <?php $inv = dsp_legacy_inventory(); ?>
            <p>
                <?php echo esc_html(sprintf(
                    __('Old ticket posts: %d. Old tables: %s.', 'digistore'),
                    $inv['cpt_posts'],
                    $inv['tables'] ? implode(', ', array_map(
                        function($t, $c) { return "$t ($c rows)"; },
                        array_keys($inv['tables']), $inv['tables']
                    )) : __('none', 'digistore')
                )); ?>
            </p>
            <?php if ($inv['cpt_posts'] || $inv['tables']): ?>
                <button type="button" class="button button-link-delete" id="dsp-cleanup-legacy">
                    <?php esc_html_e('Delete all legacy ticket data', 'digistore'); ?>
                </button>
            <?php endif; ?>
        </div>
    </div>
    <?php
}
