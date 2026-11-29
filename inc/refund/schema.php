<?php
/**
 * DigiStore — Refund Request Center: Database schema
 *
 * Three tables:
 * - {prefix}dsr_requests    refund request envelopes (linked to WC order/item/product)
 * - {prefix}dsr_audit       immutable status/amount audit trail
 * - {prefix}dsr_attachments private supporting-file metadata
 *
 * @package DigiStore
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function dsr_table( $name ) {
	global $wpdb;
	return $wpdb->prefix . 'dsr_' . $name;
}

function dsr_install_schema() {
	global $wpdb;
	$charset     = $wpdb->get_charset_collate();
	$requests    = dsr_table( 'requests' );
	$audit       = dsr_table( 'audit' );
	$attachments = dsr_table( 'attachments' );

	$sql = "
	CREATE TABLE $requests (
		id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
		number VARCHAR(32) NOT NULL,
		customer_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
		order_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
		order_item_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
		product_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
		variation_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
		quantity INT UNSIGNED NOT NULL DEFAULT 1,
		paid_amount DECIMAL(19,4) NOT NULL DEFAULT 0,
		requested_amount DECIMAL(19,4) NOT NULL DEFAULT 0,
		approved_amount DECIMAL(19,4) NOT NULL DEFAULT 0,
		refunded_amount DECIMAL(19,4) NOT NULL DEFAULT 0,
		wc_refund_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
		reason VARCHAR(64) NOT NULL DEFAULT '',
		description TEXT NULL,
		status VARCHAR(24) NOT NULL DEFAULT 'pending',
		request_date DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
		processing_date DATETIME DEFAULT NULL,
		completed_date DATETIME DEFAULT NULL,
		staff_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
		staff_response TEXT NULL,
		ticket_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
		is_partial TINYINT(1) NOT NULL DEFAULT 0,
		ip_address VARCHAR(64) NOT NULL DEFAULT '',
		PRIMARY KEY (id),
		UNIQUE KEY number (number),
		KEY customer_id (customer_id),
		KEY order_id (order_id),
		KEY order_item_id (order_item_id),
		KEY product_id (product_id),
		KEY status (status),
		KEY ticket_id (ticket_id),
		KEY wc_refund_id (wc_refund_id)
	) $charset;

	CREATE TABLE $audit (
		id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
		request_id BIGINT UNSIGNED NOT NULL,
		actor_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
		actor_role VARCHAR(24) NOT NULL DEFAULT 'customer',
		action VARCHAR(48) NOT NULL DEFAULT '',
		old_status VARCHAR(24) NOT NULL DEFAULT '',
		new_status VARCHAR(24) NOT NULL DEFAULT '',
		amount DECIMAL(19,4) NOT NULL DEFAULT 0,
		note TEXT NULL,
		created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
		PRIMARY KEY (id),
		KEY request_id (request_id)
	) $charset;

	CREATE TABLE $attachments (
		id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
		request_id BIGINT UNSIGNED NOT NULL,
		file_name VARCHAR(255) NOT NULL,
		file_path VARCHAR(512) NOT NULL,
		mime_type VARCHAR(128) NOT NULL DEFAULT '',
		file_size BIGINT UNSIGNED NOT NULL DEFAULT 0,
		uploaded_by BIGINT UNSIGNED NOT NULL DEFAULT 0,
		created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
		PRIMARY KEY (id),
		KEY request_id (request_id)
	) $charset;
	";

	require_once ABSPATH . 'wp-admin/includes/upgrade.php';
	dbDelta( $sql );

	update_option( DSR_DB_OPTION, DSR_VERSION );
}
