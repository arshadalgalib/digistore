<?php
/**
 * DigiStore Support Desk — Core (CRUD, permissions, stats, URLs)
 *
 * @package DigiStore
 */

if (!defined('ABSPATH')) {
    exit;
}

/* --------------------------------------------------------------------------
 * Module state
 * ---------------------------------------------------------------------- */

function dsp_is_enabled() {
    return (bool)apply_filters('dsp_enabled', true);
}

function dsp_table($name) {
    global $wpdb;
    return $wpdb->prefix . 'dsp_' . $name;
}

function dsp_statuses() {
    return apply_filters('dsp_statuses', [
        'open'               => __('Open', 'digistore'),
        'awaiting_support'   => __('Awaiting Support', 'digistore'),
        'in_progress'        => __('In Progress', 'digistore'),
        'awaiting_customer'  => __('Awaiting Your Reply', 'digistore'),
        'resolved'           => __('Resolved', 'digistore'),
        'closed'             => __('Closed', 'digistore'),
    ]);
}

function dsp_priorities() {
    return apply_filters('dsp_priorities', [
        'low'    => __('Low', 'digistore'),
        'normal' => __('Normal', 'digistore'),
        'high'   => __('High', 'digistore'),
        'urgent' => __('Urgent', 'digistore'),
    ]);
}

function dsp_categories() {
    return apply_filters('dsp_categories', [
        'general'   => __('General Support', 'digistore'),
        'technical' => __('Technical Issue', 'digistore'),
        'billing'   => __('Billing / Refund', 'digistore'),
        'order'     => __('Order Issue', 'digistore'),
        'product'   => __('Product Question', 'digistore'),
    ]);
}

function dsp_closed_statuses() {
    return ['resolved', 'closed'];
}

/* --------------------------------------------------------------------------
 * Permissions
 * ---------------------------------------------------------------------- */

function dsp_is_staff($user_id = 0) {
    $user_id = $user_id ?: get_current_user_id();
    if (!$user_id) return false;
    if (user_can($user_id, 'manage_options')
        || user_can($user_id, 'manage_woocommerce')
        || user_can($user_id, 'dsp_manage_tickets')) {
        return true;
    }
    $user = get_userdata($user_id);
    return $user && (bool)array_intersect((array)$user->roles, ['administrator', 'shop_manager']);
}

function dsp_can_view($ticket, $user_id = 0) {
    if (empty($ticket) || !is_array($ticket)) return false;
    $user_id = $user_id ?: get_current_user_id();
    if ($user_id && dsp_is_staff($user_id)) return true;
    if ($user_id && (int)$ticket['user_id'] === $user_id) return true;
    // Guest token access.
    $token = isset($_GET['key']) ? sanitize_text_field(wp_unslash($_GET['key'])) : '';
    if ($token !== '' && !empty($ticket['access_token']) && hash_equals((string)$ticket['access_token'], $token)) {
        return true;
    }
    return false;
}

function dsp_can_reply($ticket, $user_id = 0) {
    if (empty($ticket) || !is_array($ticket)) return false;
    $user_id = $user_id ?: get_current_user_id();
    if (!$user_id) return false;
    if (dsp_is_staff($user_id)) return true;
    if ((int)$ticket['user_id'] !== $user_id) return false;
    return !in_array($ticket['status'], dsp_closed_statuses(), true);
}

/* --------------------------------------------------------------------------
 * Create
 * ---------------------------------------------------------------------- */

function dsp_generate_number() {
    global $wpdb;
    $prefix = apply_filters('dsp_number_prefix', 'DSP');
    $table = dsp_table('tickets');
    for ($i = 0; $i < 20; $i++) {
        $number = $prefix . mt_rand(100000, 999999);
        $exists = $wpdb->get_var($wpdb->prepare("SELECT id FROM $table WHERE number = %s", $number));
        if (!$exists) return $number;
    }
    return $prefix . time();
}

function dsp_create_ticket(array $args) {
    global $wpdb;

    $user_id = (int)($args['user_id'] ?? get_current_user_id());
    $guest_email = sanitize_email($args['guest_email'] ?? '');
    $guest_name = sanitize_text_field($args['guest_name'] ?? '');
    if (!$user_id && !$guest_email) {
        return new WP_Error('no_user', __('A user or guest email is required.', 'digistore'));
    }

    $subject = mb_substr(sanitize_text_field($args['subject'] ?? ''), 0, 200);
    $message = sanitize_textarea_field($args['message'] ?? '');
    if ($subject === '' || $message === '') {
        return new WP_Error('missing_fields', __('Subject and message are required.', 'digistore'));
    }

    $priorities = dsp_priorities();
    $priority = sanitize_key($args['priority'] ?? 'normal');
    if (!isset($priorities[$priority])) $priority = 'normal';

    $categories = dsp_categories();
    $category = sanitize_key($args['category'] ?? 'general');
    if (!isset($categories[$category])) $category = 'general';

    $order_id = (int)($args['order_id'] ?? 0);
    // Verify order ownership for non-staff submissions to prevent attaching another customer's order ID.
    if ($order_id > 0 && !dsp_is_staff($user_id)) {
        if (function_exists('wc_get_order')) {
            $ord = wc_get_order($order_id);
            if (!$ord) {
                $order_id = 0;
            } elseif ($user_id > 0) {
                if ((int)$ord->get_user_id() !== $user_id) {
                    $order_id = 0;
                }
            } elseif ($guest_email !== '') {
                if (0 !== strcasecmp((string)$ord->get_billing_email(), $guest_email)) {
                    $order_id = 0;
                }
            } else {
                $order_id = 0;
            }
        } else {
            $order_id = 0;
        }
    }

    $product_id = (int)($args['product_id'] ?? 0);
    if ($product_id > 0 && 'publish' !== get_post_status($product_id)) {
        $product_id = 0;
    }

    $now = current_time('mysql');
    $data = [
        'number'       => dsp_generate_number(),
        'user_id'      => $user_id,
        'guest_name'   => $guest_name,
        'guest_email'  => $guest_email,
        'access_token' => $guest_email || !$user_id ? wp_generate_password(32, false) : '',
        'subject'      => $subject,
        'status'       => 'open',
        'priority'     => $priority,
        'category'     => $category,
        'product_id'   => $product_id,
        'order_id'     => $order_id,
        'source'       => sanitize_key($args['source'] ?? 'account'),
        'assigned_to'  => 0,
        'created_at'   => $now,
        'updated_at'   => $now,
    ];

    if (!$wpdb->insert(dsp_table('tickets'), $data)) {
        return new WP_Error('db_error', __('Could not create the ticket.', 'digistore'));
    }
    $ticket_id = (int)$wpdb->insert_id;

    if (!$wpdb->insert(dsp_table('messages'), [
        'ticket_id'   => $ticket_id,
        'user_id'     => $user_id,
        'is_customer' => 1,
        'message'     => $message,
        'created_at'  => $now,
    ])) {
        $wpdb->delete(dsp_table('tickets'), ['id' => $ticket_id]);
        return new WP_Error('db_error', __('Could not save the first message.', 'digistore'));
    }
    $message_id = (int)$wpdb->insert_id;

    $files = $args['files'] ?? [];
    if ($files) {
        dsp_attach_files($message_id, $files);
    }

    if (!isset($args['notify']) || $args['notify']) {
        dsp_notify_new_ticket($ticket_id);
    }

    do_action('dsp_ticket_created', $ticket_id, $args);
    return $ticket_id;
}

/* --------------------------------------------------------------------------
 * Read
 * ---------------------------------------------------------------------- */

function dsp_get_ticket($ticket_id, $user_id = 0) {
    global $wpdb;
    $ticket_id = (int)$ticket_id;
    if (!$ticket_id) return false;

    $ticket = $wpdb->get_row($wpdb->prepare(
        'SELECT * FROM ' . dsp_table('tickets') . ' WHERE id = %d',
        $ticket_id
    ), ARRAY_A);
    if (!$ticket) return false;

    if ($user_id && !dsp_can_view($ticket, $user_id)) {
        return false;
    }

    $messages = $wpdb->get_results($wpdb->prepare(
        'SELECT m.*, u.display_name, u.user_email FROM ' . dsp_table('messages') . ' m
         LEFT JOIN ' . $wpdb->users . ' u ON u.ID = m.user_id
         WHERE m.ticket_id = %d ORDER BY m.created_at ASC, m.id ASC',
        $ticket_id
    ), ARRAY_A) ?: [];

    foreach ($messages as &$msg) {
        $msg['attachments'] = $wpdb->get_results($wpdb->prepare(
            'SELECT * FROM ' . dsp_table('attachments') . ' WHERE message_id = %d ORDER BY id ASC',
            (int)$msg['id']
        ), ARRAY_A) ?: [];
    }
    unset($msg);

    $ticket['messages'] = $messages;
    return $ticket;
}

function dsp_list(array $args = []) {
    global $wpdb;
    $viewer_id = (int)($args['viewer_id'] ?? get_current_user_id());
    $is_staff = $viewer_id && dsp_is_staff($viewer_id);

    $page = max(1, (int)($args['page'] ?? 1));
    $per_page = min(100, max(1, (int)($args['per_page'] ?? 20)));
    $offset = ($page - 1) * $per_page;

    $where = ['1=1'];
    $params = [];

    if (!empty($args['user_id'])) {
        $where[] = 't.user_id = %d';
        $params[] = (int)$args['user_id'];
    } elseif (!$is_staff) {
        // Non-staff without an explicit owner filter see only their own.
        $where[] = 't.user_id = %d';
        $params[] = $viewer_id;
    }

    if (!empty($args['status'])) {
        $where[] = 't.status = %s';
        $params[] = sanitize_key($args['status']);
    }
    if (!empty($args['search'])) {
        $where[] = '(t.subject LIKE %s OR t.number LIKE %s)';
        $like = '%' . $wpdb->esc_like(sanitize_text_field($args['search'])) . '%';
        $params[] = $like;
        $params[] = $like;
    }
    if (!empty($args['order_id'])) {
        $where[] = 't.order_id = %d';
        $params[] = (int)$args['order_id'];
    }
    if (!empty($args['product_id'])) {
        $where[] = 't.product_id = %d';
        $params[] = (int)$args['product_id'];
    }

    $where_sql = implode(' AND ', $where);
    $tickets_tbl = dsp_table('tickets');
    $messages_tbl = dsp_table('messages');

    $count_sql = "SELECT COUNT(*) FROM $tickets_tbl t WHERE $where_sql";
    $list_sql = "SELECT t.*, (SELECT COUNT(*) FROM $messages_tbl m WHERE m.ticket_id = t.id) AS message_count
                 FROM $tickets_tbl t WHERE $where_sql
                 ORDER BY t.updated_at DESC, t.id DESC LIMIT %d OFFSET %d";

    if ($params) {
        $total = (int)$wpdb->get_var($wpdb->prepare($count_sql, $params));
        $tickets = $wpdb->get_results($wpdb->prepare($list_sql, array_merge($params, [$per_page, $offset])), ARRAY_A);
    } else {
        $total = (int)$wpdb->get_var($count_sql);
        $tickets = $wpdb->get_results($wpdb->prepare($list_sql, [$per_page, $offset]), ARRAY_A);
    }

    return [
        'tickets'  => $tickets ?: [],
        'total'    => $total,
        'page'     => $page,
        'pages'    => max(1, (int)ceil($total / $per_page)),
        'per_page' => $per_page,
    ];
}

/* --------------------------------------------------------------------------
 * Reply + status
 * ---------------------------------------------------------------------- */

function dsp_add_reply($ticket_id, $message, $user_id = 0, $files = []) {
    global $wpdb;
    $ticket_id = (int)$ticket_id;
    $user_id = $user_id ?: get_current_user_id();
    $message = sanitize_textarea_field($message ?? '');

    if (!$user_id) return new WP_Error('no_user', __('Please log in.', 'digistore'));
    if ($message === '' && !$files) {
        return new WP_Error('empty', __('Write a message or attach a file.', 'digistore'));
    }

    // Fetch without viewer check, then authorize explicitly (clearer errors).
    $ticket = dsp_get_ticket($ticket_id);
    if (!$ticket) return new WP_Error('not_found', __('Ticket not found.', 'digistore'));
    if (!dsp_can_reply($ticket, $user_id)) {
        return new WP_Error('forbidden', __('You cannot reply to this ticket.', 'digistore'));
    }

    $is_customer = !dsp_is_staff($user_id);

    if (!$wpdb->insert(dsp_table('messages'), [
        'ticket_id'   => $ticket_id,
        'user_id'     => $user_id,
        'is_customer' => $is_customer ? 1 : 0,
        'message'     => $message,
        'created_at'  => current_time('mysql'),
    ])) {
        return new WP_Error('db_error', __('Could not save the reply.', 'digistore'));
    }
    $message_id = (int)$wpdb->insert_id;

    if ($files) {
        dsp_attach_files($message_id, $files);
    }

    $wpdb->update(dsp_table('tickets'), [
        'status'     => $is_customer ? 'awaiting_support' : 'awaiting_customer',
        'updated_at' => current_time('mysql'),
        'closed_at'  => null,
    ], ['id' => $ticket_id]);

    dsp_notify_new_reply($ticket_id, $message_id);

    do_action('dsp_ticket_replied', $ticket_id, $message_id, $user_id);
    return dsp_get_ticket($ticket_id);
}

function dsp_set_status($ticket_id, $status, $user_id = 0, $note = '') {
    global $wpdb;
    $ticket_id = (int)$ticket_id;
    $user_id = $user_id ?: get_current_user_id();
    $status = sanitize_key($status);

    if (!$user_id) return new WP_Error('no_user', __('Please log in.', 'digistore'));

    $ticket = dsp_get_ticket($ticket_id);
    if (!$ticket) return new WP_Error('not_found', __('Ticket not found.', 'digistore'));

    $staff = dsp_is_staff($user_id);
    if (!$staff) {
        // Owner may only close / reopen; everything else is staff-only.
        if ((int)$ticket['user_id'] !== $user_id
            || !in_array($status, ['open', 'closed'], true)) {
            return new WP_Error('forbidden', __('You cannot change the status.', 'digistore'));
        }
        if (get_option('dsp_allow_customer_close', '1') !== '1' && $status === 'closed') {
            return new WP_Error('forbidden', __('Closing tickets is disabled.', 'digistore'));
        }
    }

    $statuses = dsp_statuses();
    if (!isset($statuses[$status])) {
        return new WP_Error('invalid_status', __('Invalid status.', 'digistore'));
    }

    $closing = in_array($status, dsp_closed_statuses(), true);
    $update = ['status' => $status, 'updated_at' => current_time('mysql')];
    if ($closing && empty($ticket['closed_at'])) {
        $update['closed_at'] = current_time('mysql');
    } elseif (!$closing) {
        $update['closed_at'] = null;
    }
    $wpdb->update(dsp_table('tickets'), $update, ['id' => $ticket_id]);

    $note = sanitize_textarea_field($note);
    if ($note !== '') {
        $wpdb->insert(dsp_table('messages'), [
            'ticket_id'   => $ticket_id,
            'user_id'     => $user_id,
            'is_customer' => $staff ? 0 : 1,
            'message'     => $note,
            'created_at'  => current_time('mysql'),
        ]);
    }

    if ($staff) {
        dsp_notify_status_change($ticket_id, $status);
    }

    do_action('dsp_ticket_status_changed', $ticket_id, $status, $user_id);
    return dsp_get_ticket($ticket_id);
}

/* --------------------------------------------------------------------------
 * Delete
 * ---------------------------------------------------------------------- */

function dsp_delete_ticket($ticket_id) {
    global $wpdb;
    $ticket_id = (int)$ticket_id;
    if (!$ticket_id) return false;

    $message_ids = $wpdb->get_col($wpdb->prepare(
        'SELECT id FROM ' . dsp_table('messages') . ' WHERE ticket_id = %d',
        $ticket_id
    ));
    foreach ((array)$message_ids as $mid) {
        dsp_delete_attachments((int)$mid);
    }
    $wpdb->delete(dsp_table('messages'), ['ticket_id' => $ticket_id]);
    $wpdb->delete(dsp_table('tickets'), ['id' => $ticket_id]);
    do_action('dsp_ticket_deleted', $ticket_id);
    return true;
}

function dsp_delete_user_data($user_id) {
    global $wpdb;
    $user_id = (int)$user_id;
    if (!$user_id) return;
    $ids = $wpdb->get_col($wpdb->prepare(
        'SELECT id FROM ' . dsp_table('tickets') . ' WHERE user_id = %d',
        $user_id
    ));
    foreach ((array)$ids as $id) {
        dsp_delete_ticket((int)$id);
    }
}

/* --------------------------------------------------------------------------
 * Stats + theme helpers
 * ---------------------------------------------------------------------- */

function dsp_open_count($user_id) {
    global $wpdb;
    $user_id = (int)$user_id;
    if (!$user_id) return 0;
    return (int)$wpdb->get_var($wpdb->prepare(
        'SELECT COUNT(*) FROM ' . dsp_table('tickets') . ' WHERE user_id = %d AND status NOT IN (' . implode(',', array_fill(0, count(dsp_closed_statuses()), '%s')) . ')',
        array_merge([$user_id], dsp_closed_statuses())
    ));
}

function dsp_recent($user_id, $limit = 5) {
    $result = dsp_list([
        'viewer_id' => (int)$user_id,
        'user_id'   => (int)$user_id,
        'page'      => 1,
        'per_page'  => max(1, min(50, (int)$limit)),
    ]);
    $out = [];
    foreach ($result['tickets'] as $t) {
        $out[] = [
            'id'       => (int)$t['id'],
            'number'   => $t['number'],
            'subject'  => $t['subject'],
            'status'   => $t['status'],
            'priority' => $t['priority'],
            'date'     => $t['updated_at'],
            'replies'  => max(0, (int)($t['message_count'] ?? 0) - 1),
        ];
    }
    return $out;
}

function dsp_for_order($order_id, $user_id) {
    $result = dsp_list([
        'viewer_id' => (int)$user_id,
        'user_id'   => (int)$user_id,
        'order_id'  => (int)$order_id,
        'page'      => 1,
        'per_page'  => 50,
    ]);
    return $result['tickets'];
}

/* --------------------------------------------------------------------------
 * URLs
 * ---------------------------------------------------------------------- */

function dsp_myaccount_base() {
    if (function_exists('wc_get_page_permalink')) {
        return wc_get_page_permalink('myaccount');
    }
    return home_url('/my-account/');
}

function dsp_account_url(array $args = []) {
    return add_query_arg(array_merge(['acc' => 'tickets'], $args), dsp_myaccount_base());
}

function dsp_order_url($order_id, $view = false) {
    $order_id = (int)$order_id;
    if (!$view) {
        return add_query_arg(['acc' => 'tickets', 'order_id' => $order_id], dsp_myaccount_base());
    }
    return add_query_arg(['acc' => 'tickets', 'filter_order' => $order_id], dsp_myaccount_base());
}

function dsp_product_url($product_id) {
    return add_query_arg(['acc' => 'tickets', 'product_id' => (int)$product_id], dsp_myaccount_base());
}

function dsp_share_url($ticket_id) {
    global $wpdb;
    $token = $wpdb->get_var($wpdb->prepare(
        'SELECT access_token FROM ' . dsp_table('tickets') . ' WHERE id = %d',
        (int)$ticket_id
    ));
    if (!$token) {
        // Logged-in customers use the account URL; guests need a token.
        return dsp_account_url(['ticket' => (int)$ticket_id]);
    }
    return add_query_arg(['dsp_ticket' => (int)$ticket_id, 'key' => $token], dsp_myaccount_base());
}
