<?php
/**
 * DigiStore Support Desk — Minimal REST API
 *
 * @package DigiStore
 */

if (!defined('ABSPATH')) {
    exit;
}

add_action('rest_api_init', function() {
    $perm_cb = function() {
        if (function_exists('dsp_is_enabled') && !dsp_is_enabled()) {
            return new WP_Error('dsp_disabled', __('Support tickets are disabled.', 'digistore'), ['status' => 403]);
        }
        return is_user_logged_in();
    };

    register_rest_route('digistore-support/v1', '/tickets', [
        'methods'             => 'GET',
        'permission_callback' => $perm_cb,
        'callback'            => function($request) {
            $staff = dsp_is_staff();
            return rest_ensure_response(dsp_list([
                'viewer_id'  => get_current_user_id(),
                'user_id'    => $staff ? 0 : get_current_user_id(),
                'page'       => max(1, (int)$request->get_param('page') ?: 1),
                'per_page'   => min(50, max(1, (int)$request->get_param('per_page') ?: 20)),
                'status'     => sanitize_key($request->get_param('status') ?: ''),
                'search'     => sanitize_text_field($request->get_param('search') ?: ''),
                'order_id'   => (int)($request->get_param('order_id') ?: 0),
                'product_id' => (int)($request->get_param('product_id') ?: 0),
            ]));
        },
    ]);

    register_rest_route('digistore-support/v1', '/tickets/(?P<id>\d+)', [
        'methods'             => 'GET',
        'permission_callback' => $perm_cb,
        'callback'            => function($request) {
            $ticket = dsp_get_ticket((int)$request->get_param('id'), get_current_user_id());
            if (!$ticket) {
                return new WP_Error('not_found', __('Ticket not found.', 'digistore'), ['status' => 404]);
            }
            return rest_ensure_response($ticket);
        },
    ]);
});
