<?php
/**
 * DigiStore Support Desk — AJAX handlers
 *
 * @package DigiStore
 */

if (!defined('ABSPATH')) {
    exit;
}

function dsp_verify_nonce() {
    $nonce = isset($_REQUEST['nonce']) ? wp_unslash($_REQUEST['nonce']) : '';
    if ($nonce === '' && isset($_REQUEST['_wpnonce'])) {
        $nonce = wp_unslash($_REQUEST['_wpnonce']);
    }
    if (!wp_verify_nonce($nonce, DSP_NONCE)) {
        wp_send_json_error(['message' => __('Security check failed.', 'digistore')], 403);
    }
}

function dsp_require_login() {
    if (!is_user_logged_in()) {
        wp_send_json_error(['message' => __('Please log in.', 'digistore')], 401);
    }
    if (function_exists('dsp_is_enabled') && !dsp_is_enabled() && !dsp_is_staff()) {
        wp_send_json_error(['message' => __('Support tickets are currently disabled.', 'digistore')], 403);
    }
}

/* List */
add_action('wp_ajax_dsp_list', function() {
    dsp_verify_nonce();
    dsp_require_login();

    $result = dsp_list([
        'viewer_id'  => get_current_user_id(),
        'user_id'    => dsp_is_staff() ? 0 : get_current_user_id(),
        'page'       => max(1, (int)($_POST['page'] ?? 1)),
        'per_page'   => min(50, max(1, (int)($_POST['per_page'] ?? 20))),
        'status'     => sanitize_key($_POST['status'] ?? ''),
        'search'     => sanitize_text_field(wp_unslash($_POST['search'] ?? '')),
        'order_id'   => (int)($_POST['order_id'] ?? 0),
        'product_id' => (int)($_POST['product_id'] ?? 0),
    ]);
    wp_send_json_success($result);
});

/* Single ticket */
add_action('wp_ajax_dsp_get', function() {
    dsp_verify_nonce();
    dsp_require_login();

    $ticket = dsp_get_ticket((int)($_POST['ticket_id'] ?? 0), get_current_user_id());
    if (!$ticket) {
        wp_send_json_error(['message' => __('Ticket not found.', 'digistore')], 404);
    }
    wp_send_json_success($ticket);
});

/* Create */
add_action('wp_ajax_dsp_create', function() {
    dsp_verify_nonce();
    dsp_require_login();

    $files = dsp_normalize_uploads($_FILES['files'] ?? []);

    $ticket_id = dsp_create_ticket([
        'user_id'    => get_current_user_id(),
        'subject'    => sanitize_text_field(wp_unslash($_POST['subject'] ?? '')),
        'message'    => sanitize_textarea_field(wp_unslash($_POST['message'] ?? '')),
        'category'   => sanitize_key($_POST['category'] ?? 'general'),
        'priority'   => sanitize_key($_POST['priority'] ?? 'normal'),
        'product_id' => (int)($_POST['product_id'] ?? 0),
        'order_id'   => (int)($_POST['order_id'] ?? 0),
        'source'     => 'account',
        'env_info'   => sanitize_textarea_field(wp_unslash($_POST['env_info'] ?? '')),
        'files'      => $files,
    ]);

    if (is_wp_error($ticket_id)) {
        wp_send_json_error(['message' => $ticket_id->get_error_message()], 400);
    }
    wp_send_json_success([
        'ticket'  => dsp_get_ticket($ticket_id, get_current_user_id()),
        'message' => __('Ticket created.', 'digistore'),
    ]);
});

/* Reply */
add_action('wp_ajax_dsp_reply', function() {
    dsp_verify_nonce();
    dsp_require_login();

    $files = dsp_normalize_uploads($_FILES['files'] ?? []);

    $ticket = dsp_add_reply(
        (int)($_POST['ticket_id'] ?? 0),
        sanitize_textarea_field(wp_unslash($_POST['message'] ?? '')),
        get_current_user_id(),
        $files
    );

    if (is_wp_error($ticket)) {
        wp_send_json_error(['message' => $ticket->get_error_message()], 400);
    }
    wp_send_json_success(['ticket' => $ticket, 'message' => __('Reply sent.', 'digistore')]);
});

/* Status */
add_action('wp_ajax_dsp_status', function() {
    dsp_verify_nonce();
    dsp_require_login();

    $ticket = dsp_set_status(
        (int)($_POST['ticket_id'] ?? 0),
        sanitize_key($_POST['status'] ?? ''),
        get_current_user_id(),
        sanitize_textarea_field(wp_unslash($_POST['note'] ?? ''))
    );

    if (is_wp_error($ticket)) {
        wp_send_json_error(['message' => $ticket->get_error_message()], 403);
    }
    wp_send_json_success(['ticket' => $ticket, 'message' => __('Status updated.', 'digistore')]);
});

/* Download (GET link — nonce comes from $_REQUEST) */
add_action('wp_ajax_dsp_download', function() {
    dsp_verify_nonce();

    if (!is_user_logged_in()) {
        wp_die(esc_html__('Please log in.', 'digistore'), 401);
    }

    $attachment = dsp_get_attachment((int)($_GET['attachment_id'] ?? 0), get_current_user_id());
    if (!$attachment || empty($attachment['file_path'])
        || !is_file($attachment['file_path'])) {
        wp_die(esc_html__('File not found.', 'digistore'), 404);
    }

    $safe_name = str_replace(['"', '\\', "\r", "\n"], '', wp_basename($attachment['file_name']));
    if ($safe_name === '') {
        $safe_name = 'attachment';
    }

    if (function_exists('session_status') && PHP_SESSION_ACTIVE === session_status()) {
        session_write_close();
    }
    while (ob_get_level() > 0) {
        ob_end_clean();
    }

    nocache_headers();
    header('Content-Type: ' . ($attachment['mime_type'] ?: 'application/octet-stream'));
    header('Content-Disposition: attachment; filename="' . $safe_name . '"');
    header('Content-Length: ' . (int)filesize($attachment['file_path']));
    header('X-Content-Type-Options: nosniff');
    readfile($attachment['file_path']);
    exit;
});

/* Legacy cleanup (staff only) */
add_action('wp_ajax_dsp_cleanup_legacy', function() {
    dsp_verify_nonce();
    if (!dsp_is_staff()) {
        wp_send_json_error(['message' => __('Insufficient permissions.', 'digistore')], 403);
    }
    $removed = dsp_cleanup_legacy();
    wp_send_json_success([
        'message' => sprintf(__('Legacy data removed: %s.', 'digistore'), $removed),
        'removed' => $removed,
    ]);
});
