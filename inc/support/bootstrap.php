<?php
/**
 * DigiStore Support Desk — Bootstrap
 *
 * Fresh ticket system. Custom tables, direct SQL, no legacy dependencies.
 *
 * @package DigiStore
 */

if (!defined('ABSPATH')) {
    exit;
}

define('DSP_VERSION', '1.1.0');
define('DSP_DB_OPTION', 'dsp_db_version');
define('DSP_NONCE', 'dsp_support');
define('DSP_DIR', __DIR__);
define('DSP_URI', get_template_directory_uri() . '/inc/support');

require_once DSP_DIR . '/schema.php';
require_once DSP_DIR . '/core.php';
require_once DSP_DIR . '/automation.php';
require_once DSP_DIR . '/attachments.php';
require_once DSP_DIR . '/notify.php';
require_once DSP_DIR . '/ajax.php';
require_once DSP_DIR . '/admin.php';
require_once DSP_DIR . '/legacy.php';
require_once DSP_DIR . '/rest.php';

/* --------------------------------------------------------------------------
 * Installation (option value always matches the code version constant)
 * ---------------------------------------------------------------------- */

function dsp_maybe_install() {
    if (get_option(DSP_DB_OPTION) !== DSP_VERSION) {
        dsp_install_schema();
    }
}
add_action('init', 'dsp_maybe_install', 5);

/* --------------------------------------------------------------------------
 * Frontend assets
 * ---------------------------------------------------------------------- */

add_action('wp_enqueue_scripts', function() {
    if (!is_user_logged_in()) {
        // Guests may still view a shared ticket thread (token auth).
        $has_share = isset($_GET['dsp_ticket'], $_GET['key']);
        if (!$has_share) return;
    }

    $is_account = is_page_template('page-my-account.php')
        || (function_exists('is_account_page') && is_account_page());
    $wants_tickets = isset($_GET['acc']) && sanitize_key($_GET['acc']) === 'tickets';
    global $post;
    $has_shortcode = ($post instanceof WP_Post) && has_shortcode($post->post_content ?? '', 'digistore_support');
    $has_share = isset($_GET['dsp_ticket'], $_GET['key']);
    if (!($is_account || $wants_tickets || $has_shortcode || $has_share)) {
        return;
    }

    wp_enqueue_style('dsp-frontend', DSP_URI . '/frontend.css', [], DSP_VERSION);
    wp_enqueue_script('dsp-frontend', DSP_URI . '/frontend.js', [], DSP_VERSION, true);

    wp_localize_script('dsp-frontend', 'dspFrontend', [
        'ajaxUrl' => admin_url('admin-ajax.php'),
        'nonce'   => wp_create_nonce(DSP_NONCE),
        'strings' => [
            'submitting'    => __('Submitting...', 'digistore'),
            'failed'        => __('Failed', 'digistore'),
            'requestFailed' => __('Request failed', 'digistore'),
            'submitTicket'  => __('Submit Ticket', 'digistore'),
            'sending'       => __('Sending...', 'digistore'),
            'sendReply'     => __('Send Reply', 'digistore'),
        ],
    ]);
}, 20);

/* --------------------------------------------------------------------------
 * Render entry points
 * ---------------------------------------------------------------------- */

function digistore_support_render() {
    require DSP_DIR . '/frontend.php';
}
add_action('digistore_support_render', 'digistore_support_render');

add_shortcode('digistore_support', function() {
    ob_start();
    require DSP_DIR . '/frontend.php';
    return ob_get_clean();
});

/* --------------------------------------------------------------------------
 * WooCommerce integration
 * ---------------------------------------------------------------------- */

add_filter('woocommerce_view_order_actions', function($actions, $order) {
    if (!is_user_logged_in() || !($order instanceof WC_Order)) {
        return $actions;
    }
    if ((int)$order->get_user_id() !== get_current_user_id()) {
        return $actions;
    }
    $actions['dsp_create_ticket'] = [
        'url'  => dsp_order_url($order->get_id()),
        'name' => __('Create Support Ticket', 'digistore'),
    ];
    return $actions;
}, 10, 2);

add_action('admin_bar_menu', function($wp_admin_bar) {
    if (!is_user_logged_in()) return;
    if (dsp_is_staff()) {
        $wp_admin_bar->add_menu([
            'id'    => 'dsp-tickets',
            'title' => '<span class="dashicons dashicons-tickets"></span> ' . __('Tickets', 'digistore'),
            'href'  => admin_url('admin.php?page=digistore-support'),
        ]);
    }
}, 80);
