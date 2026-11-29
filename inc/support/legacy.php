<?php
/**
 * DigiStore Support Desk — Legacy data inventory + cleanup
 *
 * Removes residue from the retired ticket systems (v1 CPT + v2 tables).
 * Only runs on explicit staff request. Never runs automatically.
 *
 * @package DigiStore
 */

if (!defined('ABSPATH')) {
    exit;
}

function dsp_legacy_inventory() {
    global $wpdb;
    $out = [
        'cpt_posts' => 0,
        'tables'    => [],
    ];

    $cpt = $wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->posts} WHERE post_type = 'support_ticket'");
    $out['cpt_posts'] = (int)$cpt;

    foreach (['digistore_tickets', 'digistore_ticket_tickets', 'digistore_ticket_messages', 'digistore_ticket_attachments', 'digistore_ticket_events'] as $name) {
        $table = $wpdb->prefix . $name;
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.SchemaChange -- inventory only.
        $exists = $wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $table)) === $table;
        if ($exists) {
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery -- count only.
            $count = (int)$wpdb->get_var("SELECT COUNT(*) FROM `$table`");
            $out['tables'][$table] = $count;
        }
    }
    return $out;
}

function dsp_cleanup_legacy() {
    global $wpdb;
    $removed = [];

    // v1 CPT posts + their meta.
    $ids = $wpdb->get_col("SELECT ID FROM {$wpdb->posts} WHERE post_type = 'support_ticket'");
    foreach ((array)$ids as $id) {
        wp_delete_post((int)$id, true);
    }
    if ($ids) {
        $removed[] = sprintf(_n('%d ticket post', '%d ticket posts', count($ids), 'digistore'), count($ids));
    }

    foreach (['digistore_tickets', 'digistore_ticket_tickets', 'digistore_ticket_messages', 'digistore_ticket_attachments', 'digistore_ticket_events'] as $name) {
        $table = $wpdb->prefix . $name;
        if ($wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $table)) === $table) {
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.SchemaChange -- explicit staff cleanup.
            $wpdb->query("DROP TABLE IF EXISTS `$table`");
            $removed[] = $table;
        }
    }

    delete_option('digistore_tickets_v2_db_version');
    do_action('dsp_legacy_cleaned', $removed);
    return $removed ? implode(', ', $removed) : __('nothing to remove', 'digistore');
}
