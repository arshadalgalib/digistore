<?php
/**
 * DigiStore Support Desk — Automation (environment capture + canned responses)
 *
 * - Technical tickets auto-capture product/order/environment context.
 * - Staff saved replies with {{variables}}, managed from the support admin.
 *
 * @package DigiStore
 */

if (!defined('ABSPATH')) {
    exit;
}

/* ------------------------------------------------------------------ */
/* Ticket meta                                                          */
/* ------------------------------------------------------------------ */

function dsa_update_meta($ticket_id, $key, $value) {
    global $wpdb;
    $ticket_id = (int)$ticket_id;
    $key = substr(sanitize_key($key), 0, 64);
    if (!$ticket_id || $key === '') return false;
    $table = dsp_table('meta');
    $exists = $wpdb->get_var($wpdb->prepare("SELECT id FROM $table WHERE ticket_id = %d AND meta_key = %s", $ticket_id, $key));
    $value = is_scalar($value) ? (string)$value : wp_json_encode($value);
    if ($exists) {
        return false !== $wpdb->update($table, ['meta_value' => $value], ['id' => (int)$exists]);
    }
    return false !== $wpdb->insert($table, ['ticket_id' => $ticket_id, 'meta_key' => $key, 'meta_value' => $value]);
}

function dsa_get_meta($ticket_id, $key, $default = '') {
    global $wpdb;
    $val = $wpdb->get_var($wpdb->prepare(
        'SELECT meta_value FROM ' . dsp_table('meta') . ' WHERE ticket_id = %d AND meta_key = %s',
        (int)$ticket_id, substr(sanitize_key($key), 0, 64)
    ));
    return $val === null ? $default : $val;
}

function dsa_get_all_meta($ticket_id) {
    global $wpdb;
    $rows = $wpdb->get_results($wpdb->prepare(
        'SELECT meta_key, meta_value FROM ' . dsp_table('meta') . ' WHERE ticket_id = %d',
        (int)$ticket_id
    ), ARRAY_A);
    $out = [];
    foreach ((array)$rows as $row) {
        $out[$row['meta_key']] = $row['meta_value'];
    }
    return $out;
}

/* ------------------------------------------------------------------ */
/* Ownership-verified order lookup                                      */
/* ------------------------------------------------------------------ */

/**
 * Find the customer's order item for a product (hint order first).
 * Returns ['order'=>WC_Order,'item_id'=>int,'item'=>object] or false.
 */
function dsa_find_order_item($user_id, $product_id, $order_hint = 0) {
    $user_id = (int)$user_id;
    $product_id = (int)$product_id;
    if (!$user_id || !$product_id || !function_exists('wc_get_order') || !function_exists('wc_get_orders')) {
        return false;
    }
    $product = function_exists('wc_get_product') ? wc_get_product($product_id) : false;
    $search = [$product_id];
    if ($product && $product->is_type('variation')) {
        $search[] = $product->get_parent_id();
    }
    $order_ids = [];
    if ($order_hint) {
        $order_ids[] = (int)$order_hint;
    }
    $recent = wc_get_orders(['customer' => $user_id, 'limit' => 25, 'status' => ['completed', 'processing', 'on-hold'], 'return' => 'ids']);
    foreach ((array)$recent as $oid) {
        if (!in_array((int)$oid, $order_ids, true)) {
            $order_ids[] = (int)$oid;
        }
    }
    foreach ($order_ids as $oid) {
        $order = wc_get_order($oid);
        if (!$order || (int)$order->get_user_id() !== $user_id) {
            continue; // Never attach another customer's order.
        }
        foreach ($order->get_items() as $item_id => $item) {
            if (!is_a($item, 'WC_Order_Item_Product')) continue;
            if (in_array((int)$item->get_product_id(), $search, true) || in_array((int)$item->get_variation_id(), $search, true)) {
                return ['order' => $order, 'item_id' => (int)$item_id, 'item' => $item];
            }
        }
    }
    return false;
}


/* ------------------------------------------------------------------ */
/* Environment auto-capture                                             */
/* ------------------------------------------------------------------ */

add_action('dsp_ticket_created', function($ticket_id, $args) {
    $ticket_id = (int)$ticket_id;
    if (!$ticket_id || !function_exists('dsp_get_ticket')) return;

    global $wpdb;
    $ticket = $wpdb->get_row($wpdb->prepare(
        'SELECT * FROM ' . dsp_table('tickets') . ' WHERE id = %d', $ticket_id
    ), ARRAY_A);
    if (!$ticket) return;

    $user_id    = (int)$ticket['user_id'];
    $product_id = (int)$ticket['product_id'];
    $order_hint = (int)$ticket['order_id'];

    // Server-side environment (never taken from the browser).
    dsa_update_meta($ticket_id, 'wp_version', get_bloginfo('version'));
    dsa_update_meta($ticket_id, 'php_version', PHP_VERSION);
    if (defined('WC_VERSION')) {
        dsa_update_meta($ticket_id, 'wc_version', WC_VERSION);
    } elseif (function_exists('WC') && WC()->version) {
        dsa_update_meta($ticket_id, 'wc_version', WC()->version);
    }
    dsa_update_meta($ticket_id, 'issue_type', $ticket['category']);

    // Customer-supplied environment notes (optional textarea).
    $env_info = isset($args['env_info']) ? sanitize_textarea_field($args['env_info']) : '';
    if ($env_info !== '') {
        dsa_update_meta($ticket_id, 'env_info', mb_substr($env_info, 0, 2000));
    }

    // Product context (ownership-verified).
    if ($product_id && $user_id) {
        if (function_exists('dsh_version')) {
            dsa_update_meta($ticket_id, 'product_version', dsh_version($product_id));
        } else {
            dsa_update_meta($ticket_id, 'product_version', get_post_meta($product_id, '_product_version', true));
        }
        $found = dsa_find_order_item($user_id, $product_id, $order_hint);
        if ($found) {
            dsa_update_meta($ticket_id, 'order_id', $found['order']->get_id());
            dsa_update_meta($ticket_id, 'order_number', $found['order']->get_order_number());
            dsa_update_meta($ticket_id, 'order_item_id', $found['item_id']);
            if (!$order_hint) {
                $wpdb->update(dsp_table('tickets'), ['order_id' => $found['order']->get_id()], ['id' => $ticket_id]);
            }
        }
    }
}, 20, 2);

/* ------------------------------------------------------------------ */
/* Canned responses                                                     */
/* ------------------------------------------------------------------ */

function dsa_canned_all() {
    $all = get_option('dsp_canned', []);
    if (!is_array($all)) return [];
    uasort($all, function($a, $b) {
        $c = strcmp($a['category'] ?? '', $b['category'] ?? '');
        return $c !== 0 ? $c : strcmp($a['title'] ?? '', $b['title'] ?? '');
    });
    return $all;
}

function dsa_canned_defaults() {
    return [
        'install' => ['title' => __('Installation help', 'digistore'), 'category' => 'general', 'body' => __("Hi {{customer_name}},\n\nThanks for reaching out about {{product_name}} (ticket {{ticket_id}}).\n\nTo install:\n1. Download the latest files from your account.\n2. Follow the included documentation step by step.\n3. Clear any cache after uploading.\n\nReply here if any step fails and include the exact error message.", 'digistore')],
        'update' => ['title' => __('Update instructions', 'digistore'), 'category' => 'general', 'body' => __("Hi {{customer_name}},\n\nVersion {{product_version}} of {{product_name}} is available.\n\n1. Back up your site.\n2. Download the new version from your account.\n3. Replace the files and clear caches.", 'digistore')],
        'wc_issue' => ['title' => __('Common WooCommerce issue', 'digistore'), 'category' => 'technical', 'body' => __("Hi {{customer_name}},\n\nFor order {{order_number}} please try:\n1. WooCommerce → Status → Tools → clear transients and regenerate lookup tables.\n2. Disable caching/minification plugins temporarily.\n3. Re-test checkout in an incognito window.\n\nSend a screenshot if the problem persists.", 'digistore')],
        'wp_issue' => ['title' => __('Common WordPress issue', 'digistore'), 'category' => 'technical', 'body' => __("Hi {{customer_name}},\n\nPlease try:\n1. Update WordPress, the theme and all plugins.\n2. Switch briefly to a default theme to rule out conflicts.\n3. Check Site Health for critical issues.\n\nShare your environment details from ticket {{ticket_id}} if it still fails.", 'digistore')],
        'refund_info' => ['title' => __('Refund instructions', 'digistore'), 'category' => 'billing', 'body' => __("Hi {{customer_name}},\n\nYou can request a refund for order {{order_number}} from My Account → Refund Requests.\n\nOur policy covers 30 days for broken or misdescribed items. We review every request personally.", 'digistore')],
        'download_info' => ['title' => __('Download instructions', 'digistore'), 'category' => 'general', 'body' => __("Hi {{customer_name}},\n\nDownload {{product_name}} (v{{product_version}}) from My Account → Downloads.\n\nLinks are personal and expire for security — request a fresh one from the same page if needed.", 'digistore')],
        'compat' => ['title' => __('Compatibility troubleshooting', 'digistore'), 'category' => 'technical', 'body' => __("Hi {{customer_name}},\n\n{{product_name}} v{{product_version}} is tested with current WordPress and WooCommerce.\n\n1. Confirm your versions match our product health section.\n2. Update everything, then re-test with only WooCommerce active.\n3. Tell us your exact versions and we will advise.", 'digistore')],
    ];
}

function dsa_canned_ensure() {
    $all = get_option('dsp_canned', null);
    if (!is_array($all)) {
        update_option('dsp_canned', dsa_canned_defaults(), false);
    }
}
add_action('init', 'dsa_canned_ensure', 8);

/**
 * Replace {{variables}} with ticket-aware values.
 * included when the viewer owns the ticket or is staff.
 */
function dsa_replace_vars($body, $ticket, $viewer_id = 0) {
    $viewer_id = $viewer_id ?: get_current_user_id();
    $is_staff = function_exists('dsp_is_staff') ? dsp_is_staff($viewer_id) : false;
    $is_owner = $viewer_id && (int)($ticket['user_id'] ?? 0) === (int)$viewer_id;
    $meta = !empty($ticket['id']) ? dsa_get_all_meta((int)$ticket['id']) : [];

    $customer = !empty($ticket['user_id']) ? get_userdata((int)$ticket['user_id']) : false;
    $product_name = '';
    if (!empty($ticket['product_id']) && function_exists('wc_get_product')) {
        $p = wc_get_product((int)$ticket['product_id']);
        $product_name = $p ? $p->get_name() : '';
    }
    $vars = [
        'customer_name'   => $customer ? $customer->display_name : ($ticket['guest_name'] ?? __('Customer', 'digistore')),
        'ticket_id'       => $ticket['number'] ?? (string)($ticket['id'] ?? ''),
        'product_name'    => $product_name,
        'product_version' => $meta['product_version'] ?? '',
        'order_number'    => $meta['order_number'] ?? (string)($ticket['order_id'] ?? ''),
    ];
    return str_replace(
        array_map(function($k) { return '{{' . $k . '}}'; }, array_keys($vars)),
        array_values($vars),
        (string)$body
    );
}

/* Staff AJAX: list + rendered canned reply. */
add_action('wp_ajax_dsp_canned_list', function() {
    $nonce = isset($_REQUEST['nonce']) ? wp_unslash($_REQUEST['nonce']) : '';
    if (!wp_verify_nonce($nonce, DSP_NONCE)) wp_send_json_error(['message' => __('Security check failed.', 'digistore')], 403);
    if (!function_exists('dsp_is_staff') || !dsp_is_staff()) wp_send_json_error(['message' => __('Insufficient permissions.', 'digistore')], 403);
    $out = [];
    foreach (dsa_canned_all() as $id => $c) {
        $out[] = ['id' => $id, 'title' => $c['title'], 'category' => $c['category']];
    }
    wp_send_json_success(['canned' => $out]);
});

add_action('wp_ajax_dsp_canned_get', function() {
    $nonce = isset($_REQUEST['nonce']) ? wp_unslash($_REQUEST['nonce']) : '';
    if (!wp_verify_nonce($nonce, DSP_NONCE)) wp_send_json_error(['message' => __('Security check failed.', 'digistore')], 403);
    if (!function_exists('dsp_is_staff') || !dsp_is_staff()) wp_send_json_error(['message' => __('Insufficient permissions.', 'digistore')], 403);
    $id = sanitize_key($_POST['canned_id'] ?? '');
    $all = dsa_canned_all();
    if (!isset($all[$id])) wp_send_json_error(['message' => __('Reply not found.', 'digistore')], 404);
    $ticket = function_exists('dsp_get_ticket') ? dsp_get_ticket((int)($_POST['ticket_id'] ?? 0)) : false;
    $body = $ticket ? dsa_replace_vars($all[$id]['body'], $ticket) : $all[$id]['body'];
    wp_send_json_success(['body' => $body]);
});

/* Staff CRUD via admin-post. */
add_action('admin_post_dsp_canned', function() {
    if (!isset($_POST['_wpnonce']) || !wp_verify_nonce(wp_unslash($_POST['_wpnonce']), DSP_NONCE)) {
        wp_die(esc_html__('Security check failed.', 'digistore'), 403);
    }
    if (!function_exists('dsp_is_staff') || !dsp_is_staff()) {
        wp_die(esc_html__('Insufficient permissions.', 'digistore'), 403);
    }
    $all = dsa_canned_all();
    $action = sanitize_key($_POST['canned_action'] ?? '');
    if ($action === 'delete') {
        unset($all[sanitize_key($_POST['canned_id'] ?? '')]);
    } else {
        $id = sanitize_key($_POST['canned_id'] ?? '');
        if ($id === '' || $action === 'create') {
            $id = 'c' . wp_generate_password(8, false);
        }
        $title = mb_substr(sanitize_text_field(wp_unslash($_POST['canned_title'] ?? '')), 0, 120);
        $body = sanitize_textarea_field(wp_unslash($_POST['canned_body'] ?? ''));
        if ($title !== '' && $body !== '') {
            $all[$id] = ['title' => $title, 'category' => sanitize_key($_POST['canned_category'] ?? 'general'), 'body' => $body];
        }
    }
    update_option('dsp_canned', $all, false);
    wp_safe_redirect(add_query_arg(['page' => 'digistore-support', 'dsp_tab' => 'canned', 'dsp_notice' => rawurlencode(__('Saved replies updated.', 'digistore'))], admin_url('admin.php')));
    exit;
});
