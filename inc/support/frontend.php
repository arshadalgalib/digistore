<?php
/**
 * DigiStore Support Desk — Customer frontend (account panel / shortcode)
 *
 * @package DigiStore
 */

if (!defined('ABSPATH')) {
    exit;
}

$user_id = get_current_user_id();

// Guest token view (shared ticket link): read-only thread, no login needed.
$guest_ticket = null;
if (!$user_id && isset($_GET['dsp_ticket'], $_GET['key'])) {
    $guest_ticket = dsp_get_ticket((int)$_GET['dsp_ticket']);
    $token = sanitize_text_field(wp_unslash($_GET['key']));
    if (!$guest_ticket || empty($guest_ticket['access_token'])
        || !hash_equals((string)$guest_ticket['access_token'], $token)) {
        $guest_ticket = false; // invalid link
    }
}
if ($guest_ticket === false) {
    echo '<div class="dsp"><p class="dsp-error">' . esc_html__('This ticket link is invalid or has expired.', 'digistore') . '</p></div>';
    return;
}
if ($guest_ticket) {
    $statuses = dsp_statuses();
    ?>
    <div class="dsp" data-nonce="">
        <div class="dsp-thread dsp-thread--guest">
            <h2><?php echo esc_html($guest_ticket['subject']); ?></h2>
            <p class="dsp-thread-sub">
                #<?php echo esc_html($guest_ticket['number']); ?> ·
                <span class="dsp-badge dsp-status-<?php echo esc_attr($guest_ticket['status']); ?>"><?php echo esc_html($statuses[$guest_ticket['status']] ?? $guest_ticket['status']); ?></span>
            </p>
            <div class="dsp-messages">
                <?php foreach ($guest_ticket['messages'] as $msg): ?>
                    <div class="dsp-message <?php echo (int)$msg['is_customer'] ? 'dsp-customer' : 'dsp-staff'; ?>">
                        <div class="dsp-message-head">
                            <strong><?php echo (int)$msg['is_customer'] ? esc_html__('You', 'digistore') : esc_html__('Support', 'digistore'); ?></strong>
                            <time><?php echo esc_html(mysql2date(get_option('date_format') . ' ' . get_option('time_format'), $msg['created_at'])); ?></time>
                        </div>
                        <div class="dsp-message-body"><?php echo wp_kses_post(wpautop($msg['message'])); ?></div>
                    </div>
                <?php endforeach; ?>
            </div>
            <p class="dsp-guest-note"><?php esc_html_e('Please log in to your account to reply to this conversation.', 'digistore'); ?></p>
        </div>
    </div>
    <?php
    return;
}

if (!$user_id) {
    echo '<div class="dsp"><p class="dsp-error">' . esc_html__('Please log in to view your tickets.', 'digistore') . '</p></div>';
    return;
}

$status_filter = sanitize_key($_GET['ticket_status'] ?? '');
$search = sanitize_text_field(wp_unslash($_GET['ticket_search'] ?? ''));
$filter_order = (int)($_GET['filter_order'] ?? 0);
$page = max(1, (int)($_GET['ticket_page'] ?? 1));

$result = dsp_list([
    'viewer_id' => $user_id,
    'user_id'   => $user_id,
    'page'      => $page,
    'per_page'  => 15,
    'status'    => $status_filter,
    'search'    => $search,
    'order_id'  => $filter_order,
]);

$selected = null;
if (!empty($_GET['ticket'])) {
    $selected = dsp_get_ticket((int)$_GET['ticket'], $user_id);
}

// Orders + products for the create form.
$order_options = [];
if (function_exists('wc_get_orders')) {
    $order_ids = wc_get_orders([
        'customer_id' => $user_id,
        'limit'       => 50,
        'status'      => ['completed', 'processing', 'on-hold'],
        'return'      => 'ids',
    ]);
    foreach ((array)$order_ids as $oid) {
        $order = wc_get_order($oid);
        if ($order) {
            $order_options[(int)$oid] = '#' . $order->get_order_number() . ' — ' . html_entity_decode(wp_strip_all_tags($order->get_formatted_order_total()), ENT_QUOTES, 'UTF-8');
        }
    }
}
$product_options = [];
if (function_exists('wc_get_products')) {
    $product_ids = wc_get_products(['limit' => 50, 'status' => 'publish', 'return' => 'ids']);
    foreach ((array)$product_ids as $pid) {
        $product = wc_get_product($pid);
        if ($product) {
            $product_options[(int)$pid] = $product->get_name();
        }
    }
}

$preselect_order = (int)($_GET['order_id'] ?? 0);
if ($preselect_order && !isset($order_options[$preselect_order])) {
    $preselect_order = 0;
}
$preselect_product = (int)($_GET['product_id'] ?? 0);
if ($preselect_product && !isset($product_options[$preselect_product])) {
    $preselect_product = 0;
}

$statuses = dsp_statuses();
$priorities = dsp_priorities();
$categories = dsp_categories();
$nonce = wp_create_nonce(DSP_NONCE);
$download_base = admin_url('admin-ajax.php');
?>
<div class="dsp" data-nonce="<?php echo esc_attr($nonce); ?>">
    <div class="dsp-header">
        <div class="dsp-title-wrap">
            <h2><?php esc_html_e('Support Tickets', 'digistore'); ?></h2>
            <p class="dsp-subtitle"><?php esc_html_e('Track conversations and get help from our team.', 'digistore'); ?></p>
        </div>
        <button type="button" class="button button-primary dsp-btn-new js-dsp-open">
            <span class="dashicons dashicons-plus-alt"></span> <?php esc_html_e('New Ticket', 'digistore'); ?>
        </button>
    </div>

    <form method="get" class="dsp-filters">
        <input type="hidden" name="acc" value="tickets">
        <?php if ($filter_order): ?>
            <input type="hidden" name="filter_order" value="<?php echo esc_attr($filter_order); ?>">
        <?php endif; ?>
        <div class="dsp-filter-row">
            <input type="search" name="ticket_search" value="<?php echo esc_attr($search); ?>" placeholder="<?php esc_attr_e('Search...', 'digistore'); ?>" aria-label="<?php esc_attr_e('Search tickets', 'digistore'); ?>">
            <select name="ticket_status" aria-label="<?php esc_attr_e('Status', 'digistore'); ?>">
                <option value=""><?php esc_html_e('All Statuses', 'digistore'); ?></option>
                <?php foreach ($statuses as $key => $label): ?>
                    <option value="<?php echo esc_attr($key); ?>" <?php selected($status_filter, $key); ?>><?php echo esc_html($label); ?></option>
                <?php endforeach; ?>
            </select>
            <button type="submit" class="button"><?php esc_html_e('Filter', 'digistore'); ?></button>
            <?php if ($status_filter || $search || $filter_order): ?>
                <a href="<?php echo esc_url(add_query_arg('acc', 'tickets', remove_query_arg(['ticket_status', 'ticket_search', 'ticket_page', 'filter_order', 'ticket', 'order_id', 'product_id']))); ?>" class="button"><?php esc_html_e('Clear', 'digistore'); ?></a>
            <?php endif; ?>
        </div>
        <?php if ($filter_order): ?>
            <p class="dsp-active-filter"><?php echo esc_html(sprintf(__('Showing tickets for order #%d', 'digistore'), $filter_order)); ?></p>
        <?php endif; ?>
    </form>

    <div class="dsp-grid">
        <div class="dsp-list-pane">
            <?php if (empty($result['tickets'])): ?>
                <div class="dsp-empty">
                    <span class="dashicons dashicons-tickets"></span>
                    <h3><?php esc_html_e('No tickets yet', 'digistore'); ?></h3>
                    <p><?php esc_html_e('Create your first ticket to get help from our support team.', 'digistore'); ?></p>
                    <button type="button" class="button button-primary dsp-btn-new js-dsp-open">
                        <span class="dashicons dashicons-plus-alt"></span> <?php esc_html_e('Create Ticket', 'digistore'); ?>
                    </button>
                </div>
            <?php else: ?>
                <ul class="dsp-ticket-list">
                    <?php foreach ($result['tickets'] as $t): ?>
                        <li class="dsp-ticket-item <?php echo $selected && (int)$selected['id'] === (int)$t['id'] ? 'dsp-selected' : ''; ?>">
                            <a href="<?php echo esc_url(add_query_arg(['acc' => 'tickets', 'ticket' => (int)$t['id']])); ?>">
                                <div class="dsp-ticket-main">
                                    <span class="dsp-ticket-number">#<?php echo esc_html($t['number']); ?></span>
                                    <h4 class="dsp-ticket-subject"><?php echo esc_html($t['subject']); ?></h4>
                                    <div class="dsp-badges">
                                        <span class="dsp-badge dsp-status-<?php echo esc_attr($t['status']); ?>"><?php echo esc_html($statuses[$t['status']] ?? $t['status']); ?></span>
                                        <span class="dsp-badge dsp-priority-<?php echo esc_attr($t['priority']); ?>"><?php echo esc_html($priorities[$t['priority']] ?? $t['priority']); ?></span>
                                    </div>
                                </div>
                                <div class="dsp-ticket-meta">
                                    <time><?php echo esc_html(mysql2date(get_option('date_format'), $t['updated_at'])); ?></time>
                                    <span class="dsp-reply-count"><?php echo esc_html(max(0, (int)($t['message_count'] ?? 0) - 1)); ?> <?php esc_html_e('replies', 'digistore'); ?></span>
                                </div>
                            </a>
                        </li>
                    <?php endforeach; ?>
                </ul>
                <?php if ($result['pages'] > 1): ?>
                    <nav class="dsp-pagination" aria-label="<?php esc_attr_e('Tickets pages', 'digistore'); ?>">
                        <?php
                        echo paginate_links([
                            'base'      => add_query_arg(['acc' => 'tickets', 'ticket_page' => '%#%'], remove_query_arg('ticket')),
                            'format'    => '',
                            'current'   => $page,
                            'total'     => $result['pages'],
                            'prev_text' => '&laquo;',
                            'next_text' => '&raquo;',
                            'type'      => 'list',
                        ]);
                        ?>
                    </nav>
                <?php endif; ?>
            <?php endif; ?>
        </div>

        <div class="dsp-detail-pane">
            <?php if ($selected): ?>
                <div class="dsp-thread" data-ticket-id="<?php echo esc_attr($selected['id']); ?>">
                    <div class="dsp-thread-head">
                        <h3><?php echo esc_html($selected['subject']); ?></h3>
                        <div class="dsp-badges">
                            <span class="dsp-badge dsp-status-<?php echo esc_attr($selected['status']); ?>"><?php echo esc_html($statuses[$selected['status']] ?? $selected['status']); ?></span>
                            <span class="dsp-badge dsp-priority-<?php echo esc_attr($selected['priority']); ?>"><?php echo esc_html($priorities[$selected['priority']] ?? $selected['priority']); ?></span>
                            <span class="dsp-badge dsp-category-<?php echo esc_attr($selected['category']); ?>"><?php echo esc_html($categories[$selected['category']] ?? $selected['category']); ?></span>
                        </div>
                    </div>

                    <div class="dsp-messages">
                        <?php foreach ($selected['messages'] as $msg): ?>
                            <div class="dsp-message <?php echo (int)$msg['is_customer'] ? 'dsp-customer' : 'dsp-staff'; ?>">
                                <div class="dsp-message-head">
                                    <strong><?php echo (int)$msg['is_customer'] ? esc_html__('You', 'digistore') : esc_html($msg['display_name'] ?? __('Support', 'digistore')); ?></strong>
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
                                            ], $download_base)); ?>">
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

                    <?php if (dsp_can_reply($selected, $user_id)): ?>
                        <form method="post" enctype="multipart/form-data" class="dsp-reply-form">
                            <?php wp_nonce_field(DSP_NONCE, 'nonce'); ?>
                            <input type="hidden" name="action" value="dsp_reply">
                            <input type="hidden" name="ticket_id" value="<?php echo esc_attr($selected['id']); ?>">
                            <h4><?php esc_html_e('Add Reply', 'digistore'); ?></h4>
                            <textarea name="message" rows="4" placeholder="<?php esc_attr_e('Write your reply...', 'digistore'); ?>" required></textarea>
                            <label class="dsp-file-upload">
                                <input type="file" name="files[]" multiple accept="image/*,.pdf,.txt,.zip">
                                <span class="dsp-file-box dsp-file-box--inline">
                                    <span class="dashicons dashicons-paperclip"></span>
                                    <span><?php esc_html_e('Attach files', 'digistore'); ?></span>
                                </span>
                                <span class="dsp-hint"><?php esc_html_e('Max 10MB per file. Images, PDF, TXT, ZIP.', 'digistore'); ?></span>
                            </label>
                            <button type="submit" class="button button-primary"><?php esc_html_e('Send Reply', 'digistore'); ?></button>
                        </form>
                    <?php else: ?>
                        <div class="dsp-closed-notice">
                            <span class="dashicons dashicons-lock"></span>
                            <p><?php esc_html_e('This ticket is closed. You cannot reply.', 'digistore'); ?></p>
                        </div>
                    <?php endif; ?>
                </div>
            <?php else: ?>
                <div class="dsp-empty" id="dsp-welcome">
                    <span class="dashicons dashicons-tickets"></span>
                    <h3><?php esc_html_e('Welcome to Support', 'digistore'); ?></h3>
                    <p><?php esc_html_e('Select a ticket from the list or create a new one.', 'digistore'); ?></p>
                    <button type="button" class="button button-primary dsp-btn-new js-dsp-open">
                        <span class="dashicons dashicons-plus-alt"></span> <?php esc_html_e('Create Ticket', 'digistore'); ?>
                    </button>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <div class="dsp-modal" id="dsp-create-modal" aria-hidden="true" role="dialog" aria-modal="true" aria-labelledby="dsp-modal-title">
        <div class="dsp-modal-box" role="document">
            <div class="dsp-modal-head">
                <div>
                    <p class="dsp-eyebrow"><?php esc_html_e('Support', 'digistore'); ?></p>
                    <h3 id="dsp-modal-title"><?php esc_html_e('Create New Ticket', 'digistore'); ?></h3>
                    <p class="dsp-modal-sub"><?php esc_html_e('Tell us what happened and we’ll get back to you shortly.', 'digistore'); ?></p>
                </div>
                <button type="button" class="dsp-close" aria-label="<?php esc_attr_e('Close', 'digistore'); ?>">&times;</button>
            </div>
            <div class="dsp-modal-body">
                <form method="post" enctype="multipart/form-data" class="dsp-create-form">
                    <?php wp_nonce_field(DSP_NONCE, 'nonce'); ?>
                    <input type="hidden" name="action" value="dsp_create">

                    <div class="dsp-form-row">
                        <label for="dsp-subject"><?php esc_html_e('Subject', 'digistore'); ?> <span class="req" aria-hidden="true">*</span></label>
                        <input type="text" name="subject" id="dsp-subject" required maxlength="200" placeholder="<?php esc_attr_e('e.g. Download link is not working', 'digistore'); ?>" autocomplete="off">
                    </div>

                    <div class="dsp-form-grid">
                        <div class="dsp-form-row">
                            <label for="dsp-category"><?php esc_html_e('Category', 'digistore'); ?></label>
                            <select name="category" id="dsp-category">
                                <?php foreach ($categories as $key => $label): ?>
                                    <option value="<?php echo esc_attr($key); ?>"><?php echo esc_html($label); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="dsp-form-row">
                            <label for="dsp-priority"><?php esc_html_e('Priority', 'digistore'); ?></label>
                            <select name="priority" id="dsp-priority">
                                <?php foreach ($priorities as $key => $label): ?>
                                    <option value="<?php echo esc_attr($key); ?>" <?php selected($key, 'normal'); ?>><?php echo esc_html($label); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <div class="dsp-form-grid">
                        <div class="dsp-form-row">
                            <label for="dsp-order"><?php esc_html_e('Related Order', 'digistore'); ?> <span class="opt"><?php esc_html_e('(optional)', 'digistore'); ?></span></label>
                            <select name="order_id" id="dsp-order">
                                <option value=""><?php esc_html_e('— None —', 'digistore'); ?></option>
                                <?php foreach ($order_options as $id => $label): ?>
                                    <option value="<?php echo esc_attr($id); ?>" <?php selected($preselect_order, (int)$id); ?>><?php echo esc_html($label); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="dsp-form-row">
                            <label for="dsp-product"><?php esc_html_e('Related Product', 'digistore'); ?> <span class="opt"><?php esc_html_e('(optional)', 'digistore'); ?></span></label>
                            <select name="product_id" id="dsp-product">
                                <option value=""><?php esc_html_e('— None —', 'digistore'); ?></option>
                                <?php foreach ($product_options as $id => $label): ?>
                                    <option value="<?php echo esc_attr($id); ?>" <?php selected($preselect_product, (int)$id); ?>><?php echo esc_html($label); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <div class="dsp-form-row">
                        <label for="dsp-message"><?php esc_html_e('Message', 'digistore'); ?> <span class="req" aria-hidden="true">*</span></label>
                        <textarea name="message" id="dsp-message" rows="5" required placeholder="<?php esc_attr_e('Describe your issue with as much detail as possible…', 'digistore'); ?>"></textarea>
                    </div>

                    <div class="dsp-form-row">
                        <label for="dsp-env"><?php esc_html_e('Environment details', 'digistore'); ?> <span class="opt"><?php esc_html_e('(optional — WordPress / plugin versions, error text)', 'digistore'); ?></span></label>
                        <textarea name="env_info" id="dsp-env" rows="3" maxlength="2000" placeholder="<?php esc_attr_e('e.g. WordPress 6.7, WooCommerce 9.3, PHP 8.2…', 'digistore'); ?>"></textarea>
                        <span class="dsp-hint"><?php esc_html_e('We already attach your product version and order automatically when available.', 'digistore'); ?></span>
                    </div>

                    <div class="dsp-form-row">
                        <label><?php esc_html_e('Attachments', 'digistore'); ?> <span class="opt"><?php esc_html_e('(optional)', 'digistore'); ?></span></label>
                        <label class="dsp-file-upload">
                            <input type="file" name="files[]" multiple accept="image/*,.pdf,.txt,.zip">
                            <span class="dsp-file-box">
                                <span class="dashicons dashicons-cloud-upload"></span>
                                <span><?php esc_html_e('Choose files or drag them here', 'digistore'); ?></span>
                            </span>
                            <span class="dsp-hint"><?php esc_html_e('Max 10MB per file. Images, PDF, TXT, ZIP.', 'digistore'); ?></span>
                        </label>
                    </div>

                    <div class="dsp-form-actions">
                        <button type="button" class="button dsp-cancel"><?php esc_html_e('Cancel', 'digistore'); ?></button>
                        <button type="submit" class="button button-primary"><?php esc_html_e('Submit Ticket', 'digistore'); ?></button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
