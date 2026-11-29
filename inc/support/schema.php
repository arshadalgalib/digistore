<?php
/**
 * DigiStore Support Desk — Database schema
 *
 * @package DigiStore
 */

if (!defined('ABSPATH')) {
    exit;
}

function dsp_install_schema() {
    global $wpdb;
    $charset = $wpdb->get_charset_collate();

    $tickets     = dsp_table('tickets');
    $messages    = dsp_table('messages');
    $attachments = dsp_table('attachments');
    $meta        = dsp_table('meta');

    $sql = "
    CREATE TABLE $tickets (
        id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
        number VARCHAR(32) NOT NULL,
        user_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
        guest_name VARCHAR(120) NOT NULL DEFAULT '',
        guest_email VARCHAR(120) NOT NULL DEFAULT '',
        access_token VARCHAR(64) NOT NULL DEFAULT '',
        subject VARCHAR(200) NOT NULL,
        status VARCHAR(32) NOT NULL DEFAULT 'open',
        priority VARCHAR(16) NOT NULL DEFAULT 'normal',
        category VARCHAR(32) NOT NULL DEFAULT 'general',
        product_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
        order_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
        source VARCHAR(32) NOT NULL DEFAULT 'account',
        assigned_to BIGINT UNSIGNED NOT NULL DEFAULT 0,
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        closed_at DATETIME DEFAULT NULL,
        PRIMARY KEY (id),
        UNIQUE KEY number (number),
        KEY user_id (user_id),
        KEY status (status),
        KEY order_id (order_id),
        KEY product_id (product_id),
        KEY access_token (access_token)
    ) $charset;

    CREATE TABLE $messages (
        id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
        ticket_id BIGINT UNSIGNED NOT NULL,
        user_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
        is_customer TINYINT(1) NOT NULL DEFAULT 1,
        message LONGTEXT NOT NULL,
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (id),
        KEY ticket_id (ticket_id),
        KEY user_id (user_id)
    ) $charset;

    CREATE TABLE $attachments (
        id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
        message_id BIGINT UNSIGNED NOT NULL,
        file_name VARCHAR(255) NOT NULL,
        file_path VARCHAR(512) NOT NULL,
        mime_type VARCHAR(128) NOT NULL DEFAULT '',
        file_size BIGINT UNSIGNED NOT NULL DEFAULT 0,
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (id),
        KEY message_id (message_id)
    ) $charset;

    CREATE TABLE $meta (
        id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
        ticket_id BIGINT UNSIGNED NOT NULL,
        meta_key VARCHAR(64) NOT NULL,
        meta_value LONGTEXT NULL,
        PRIMARY KEY (id),
        UNIQUE KEY ticket_key (ticket_id, meta_key),
        KEY ticket_id (ticket_id)
    ) $charset;
    ";

    require_once ABSPATH . 'wp-admin/includes/upgrade.php';
    dbDelta($sql);

    update_option(DSP_DB_OPTION, DSP_VERSION);
}
