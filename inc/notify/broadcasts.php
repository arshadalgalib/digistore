<?php
/**
 * DigiStore — Notification Center: admin custom notifications (broadcasts)
 *
 * Staff compose targeted notifications that are delivered through the SAME
 * dsn_* pipeline: same table rows, same bell, same center, same email path.
 * Analytics are derived from the notification rows themselves.
 *
 * @package DigiStore
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'DSC_VERSION', '1.0.0' );
define( 'DSC_DB_OPTION', 'dsc_db_version' );
define( 'DSC_MAX_RECIPIENTS', 2000 );
define( 'DSC_BATCH', 200 );

function dsc_table() {
	global $wpdb;
	return $wpdb->prefix . 'dsn_broadcasts';
}

function dsc_install_schema() {
	global $wpdb;
	$charset = $wpdb->get_charset_collate();
	$table   = dsc_table();
	$sql     = "CREATE TABLE $table (
		id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
		title VARCHAR(200) NOT NULL DEFAULT '',
		message TEXT NULL,
		type VARCHAR(32) NOT NULL DEFAULT 'announcement',
		icon VARCHAR(64) NOT NULL DEFAULT '',
		cta VARCHAR(120) NOT NULL DEFAULT '',
		action_url VARCHAR(512) NOT NULL DEFAULT '',
		object_type VARCHAR(32) NOT NULL DEFAULT '',
		object_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
		email TINYINT(1) NOT NULL DEFAULT 0,
		priority VARCHAR(16) NOT NULL DEFAULT 'normal',
		expires_at DATETIME DEFAULT NULL,
		target LONGTEXT NULL,
		status VARCHAR(16) NOT NULL DEFAULT 'draft',
		scheduled_at DATETIME DEFAULT NULL,
		recipients_total INT UNSIGNED NOT NULL DEFAULT 0,
		sent_total INT UNSIGNED NOT NULL DEFAULT 0,
		email_ok INT UNSIGNED NOT NULL DEFAULT 0,
		email_fail INT UNSIGNED NOT NULL DEFAULT 0,
		created_by BIGINT UNSIGNED NOT NULL DEFAULT 0,
		created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
		sent_at DATETIME DEFAULT NULL,
		PRIMARY KEY (id),
		KEY status (status),
		KEY created_at (created_at)
	) $charset;";
	require_once ABSPATH . 'wp-admin/includes/upgrade.php';
	dbDelta( $sql );
	update_option( DSC_DB_OPTION, DSC_VERSION );
}

function dsc_maybe_install() {
	if ( get_option( DSC_DB_OPTION ) !== DSC_VERSION ) {
		dsc_install_schema();
	}
	dsc_ensure_columns();
}
add_action( 'init', 'dsc_maybe_install', 8 );

/**
 * Same self-healing as dsn_notes: verify every column, ALTER when missing.
 */
function dsc_ensure_columns() {
	if ( get_option( 'dsc_schema_ok' ) === DSC_VERSION ) {
		return true;
	}
	global $wpdb;
	$table = dsc_table();
	$have  = $wpdb->get_col( "SHOW COLUMNS FROM $table", 0 );
	if ( ! is_array( $have ) || empty( $have ) ) {
		return false;
	}
	$want = array(
		'id' => 'BIGINT UNSIGNED NOT NULL AUTO_INCREMENT',
		'title' => 'VARCHAR(200) NOT NULL DEFAULT \'\'',
		'message' => 'TEXT NULL',
		'type' => 'VARCHAR(32) NOT NULL DEFAULT \'announcement\'',
		'icon' => 'VARCHAR(64) NOT NULL DEFAULT \'\'',
		'cta' => 'VARCHAR(120) NOT NULL DEFAULT \'\'',
		'action_url' => 'VARCHAR(512) NOT NULL DEFAULT \'\'',
		'object_type' => 'VARCHAR(32) NOT NULL DEFAULT \'\'',
		'object_id' => 'BIGINT UNSIGNED NOT NULL DEFAULT 0',
		'email' => 'TINYINT(1) NOT NULL DEFAULT 0',
		'priority' => 'VARCHAR(16) NOT NULL DEFAULT \'normal\'',
		'expires_at' => 'DATETIME DEFAULT NULL',
		'target' => 'LONGTEXT NULL',
		'status' => 'VARCHAR(16) NOT NULL DEFAULT \'draft\'',
		'scheduled_at' => 'DATETIME DEFAULT NULL',
		'recipients_total' => 'INT UNSIGNED NOT NULL DEFAULT 0',
		'sent_total' => 'INT UNSIGNED NOT NULL DEFAULT 0',
		'email_ok' => 'INT UNSIGNED NOT NULL DEFAULT 0',
		'email_fail' => 'INT UNSIGNED NOT NULL DEFAULT 0',
		'created_by' => 'BIGINT UNSIGNED NOT NULL DEFAULT 0',
		'created_at' => 'DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP',
		'sent_at' => 'DATETIME DEFAULT NULL',
		'history' => 'LONGTEXT NULL',
	);
	$have = array_map( 'strtolower', $have );
	foreach ( $want as $col => $def ) {
		if ( ! in_array( strtolower( $col ), $have, true ) ) {
			$wpdb->query( "ALTER TABLE $table ADD COLUMN $col $def" );
		}
	}
	$have = $wpdb->get_col( "SHOW COLUMNS FROM $table", 0 );
	$have = is_array( $have ) ? array_map( 'strtolower', $have ) : array();
	foreach ( $want as $col => $def ) {
		if ( ! in_array( strtolower( $col ), $have, true ) ) {
			return false;
		}
	}
	update_option( 'dsc_schema_ok', DSC_VERSION, false );
	return true;
}

/**
 * Append an audit entry (actor + time + action) to a broadcast's history.
 */
function dsc_log( $id, $action, $detail = '' ) {
	global $wpdb;
	$id = absint( $id );
	if ( ! $id ) {
		return;
	}
	$bc = dsc_get( $id );
	if ( ! $bc ) {
		return;
	}
	$hist = array();
	if ( ! empty( $bc['history'] ) ) {
		$decoded = json_decode( $bc['history'], true );
		if ( is_array( $decoded ) ) {
			$hist = $decoded;
		}
	}
	$user = get_userdata( get_current_user_id() );
	$actor = $user ? $user->display_name : ( get_current_user_id() ? '#' . get_current_user_id() : 'cron' );
	$hist[] = array(
		't' => current_time( 'mysql' ),
		'by' => $actor,
		'a' => sanitize_key( $action ),
		'd' => mb_substr( sanitize_text_field( (string) $detail ), 0, 200 ),
	);
	$hist = array_slice( $hist, -50 );
	$wpdb->update( dsc_table(), array( 'history' => wp_json_encode( $hist ) ), array( 'id' => $id ) );
}

/* Extra types for custom notifications. */
add_filter( 'dsn_types', function( $types ) {
	$extra = array(
		'announcement' => array( 'label' => __( 'Announcements', 'digistore' ), 'icon' => 'fa-solid fa-bullhorn', 'email' => false ),
		'new_product'  => array( 'label' => __( 'New products', 'digistore' ), 'icon' => 'fa-solid fa-sparkles', 'email' => false ),
		'maintenance'  => array( 'label' => __( 'Maintenance', 'digistore' ), 'icon' => 'fa-solid fa-screwdriver-wrench', 'email' => true ),
		'important'    => array( 'label' => __( 'Important notices', 'digistore' ), 'icon' => 'fa-solid fa-circle-exclamation', 'email' => true ),
		'support'      => array( 'label' => __( 'Support messages', 'digistore' ), 'icon' => 'fa-solid fa-headset', 'email' => true ),
	);
	return array_merge( $types, array_diff_key( $extra, $types ) );
} );

function dsc_can_admin( $user_id = 0 ) {
	$user_id = $user_id ? absint( $user_id ) : get_current_user_id();
	if ( ! $user_id ) {
		return false;
	}
	return user_can( $user_id, apply_filters( 'dsc_admin_capability', 'manage_woocommerce' ) );
}

/* ------------------------------------------------------------------ */
/* Recipient targeting                                                   */
/* ------------------------------------------------------------------ */

function dsc_target_modes() {
	return array(
		'all'          => __( 'All customers', 'digistore' ),
		'selected'     => __( 'Selected customers', 'digistore' ),
		'role'         => __( 'Customers with a role', 'digistore' ),
		'product'      => __( 'Own a specific product', 'digistore' ),
		'purchased'    => __( 'Purchased a specific product', 'digistore' ),
		'order_status' => __( 'Orders with a status', 'digistore' ),
		'plan'         => __( 'Membership / plan', 'digistore' ),
	);
}

/**
 * Resolve a target spec to recipient user IDs (+ per-user context).
 * Never returns other customers' private data — only IDs + own context.
 */
function dsc_resolve( $spec ) {
	$spec = is_array( $spec ) ? $spec : array();
	$mode = sanitize_key( $spec['mode'] ?? 'all' );
	$ids  = array();

	switch ( $mode ) {
		case 'selected':
			foreach ( (array) ( $spec['user_ids'] ?? array() ) as $uid ) {
				$uid = absint( $uid );
				if ( $uid && get_userdata( $uid ) ) {
					$ids[] = $uid;
				}
				if ( count( $ids ) >= 500 ) {
					break;
				}
			}
			break;
		case 'role':
			$role = sanitize_key( $spec['role'] ?? 'customer' );
			$users = get_users( array( 'role' => $role, 'fields' => 'ID', 'number' => DSC_MAX_RECIPIENTS ) );
			$ids = array_map( 'absint', (array) $users );
			break;
		case 'product':
		case 'purchased':
			$pid = absint( $spec['product_id'] ?? 0 );
			if ( $pid && function_exists( 'dsh_product_owners' ) ) {
				$ids = dsh_product_owners( $pid, DSC_MAX_RECIPIENTS );
			}
			break;
		case 'order_status':
			$ids = dsc_users_by_order_status( sanitize_key( $spec['order_status'] ?? 'completed' ) );
			break;
		case 'license': // Removed targeting; licenses no longer exist.
			$ids = array();
			break;
		case 'plan':
			$plan = sanitize_text_field( $spec['plan'] ?? '' );
			if ( '' !== $plan ) {
				$users = get_users( array( 'meta_key' => 'digistore_plan', 'meta_value' => $plan, 'fields' => 'ID', 'number' => DSC_MAX_RECIPIENTS ) );
				$ids = array_map( 'absint', (array) $users );
			}
			break;
		default: // all customers
			$users = get_users( array( 'role__in' => array( 'customer', 'subscriber' ), 'fields' => 'ID', 'number' => DSC_MAX_RECIPIENTS ) );
			$ids = array_map( 'absint', (array) $users );
			break;
	}

	$ids = array_values( array_unique( array_map( 'absint', array_filter( $ids ) ) ) );
	$ids = array_slice( $ids, 0, DSC_MAX_RECIPIENTS );
	return apply_filters( 'dsc_recipients', $ids, $spec );
}

/**
 * Resolve customers who have at least one order in the given status.
 *
 * Uses WC_Order_Query / WC_Order CRUD exclusively, so it works with both
 * legacy post storage and HPOS. Guest orders (customer_id 0) are skipped
 * because they cannot receive an in-app notification.
 *
 * @param string $status Order status without the `wc-` prefix.
 * @return int[]
 */
function dsc_users_by_order_status( $status ) {
	$status = sanitize_key( $status );
	if ( '' === $status || ! function_exists( 'wc_get_orders' ) ) {
		return array();
	}

	$orders = wc_get_orders(
		array(
			'status'  => $status,
			'limit'   => DSC_MAX_RECIPIENTS,
			'return'  => 'ids',
			'orderby' => 'date',
			'order'   => 'DESC',
		)
	);

	$ids = array();
	foreach ( (array) $orders as $order_id ) {
		$order = wc_get_order( absint( $order_id ) );
		if ( ! $order ) {
			continue;
		}
		$user_id = absint( $order->get_user_id() );
		if ( $user_id ) {
			$ids[ $user_id ] = $user_id;
		}
	}

	return array_values( $ids );
}


/**
 * Per-recipient context for {{variables}} (recipient's own data only).
 */
function dsc_context_for( $user_id, $spec ) {
	$user_id = absint( $user_id );
	$ctx     = array( 'product_id' => absint( $spec['product_id'] ?? 0 ), 'order_id' => 0, 'ticket_id' => 0 );
	if ( function_exists( 'wc_get_orders' ) ) {
		$args = array( 'customer' => $user_id, 'limit' => 1, 'orderby' => 'date', 'order' => 'DESC', 'return' => 'ids' );
		if ( ! empty( $spec['order_status'] ) && in_array( $spec['mode'] ?? '', array( 'order_status' ), true ) ) {
			$args['status'] = sanitize_key( $spec['order_status'] );
		}
		$orders = wc_get_orders( $args );
		if ( ! empty( $orders[0] ) ) {
			$ctx['order_id'] = absint( $orders[0] );
		}
	}
	if ( ! empty( $spec['ticket_id'] ) ) {
		$ctx['ticket_id'] = absint( $spec['ticket_id'] );
	}
	return $ctx;
}

function dsc_replace_vars( $text, $user_id, $ctx = array() ) {
	$user    = get_userdata( absint( $user_id ) );
	$product = ! empty( $ctx['product_id'] ) && function_exists( 'wc_get_product' ) ? wc_get_product( absint( $ctx['product_id'] ) ) : null;
	$order   = ! empty( $ctx['order_id'] ) && function_exists( 'wc_get_order' ) ? wc_get_order( absint( $ctx['order_id'] ) ) : null;
	$ticket_number = '';
	if ( ! empty( $ctx['ticket_id'] ) ) {
		global $wpdb;
		$ticket_number = function_exists( 'dsp_table' ) ? (string) $wpdb->get_var( $wpdb->prepare( 'SELECT number FROM ' . dsp_table( 'tickets' ) . ' WHERE id = %d', absint( $ctx['ticket_id'] ) ) ) : (string) absint( $ctx['ticket_id'] );
	}
	$vars = array(
		'customer_name'   => $user ? $user->display_name : __( 'Customer', 'digistore' ),
		'product_name'    => $product ? $product->get_name() : '',
		'product_version' => ( $product && function_exists( 'dsh_version' ) ) ? dsh_version( $product->get_id() ) : '',
		'order_number'    => $order ? $order->get_order_number() : '',
		'ticket_id'       => $ticket_number,
		'site_name'       => get_bloginfo( 'name' ),
	);
	return str_replace(
		array_map( function( $k ) { return '{{' . $k . '}}'; }, array_keys( $vars ) ),
		array_values( $vars ),
		(string) $text
	);
}

/* ------------------------------------------------------------------ */
/* Broadcast CRUD + dispatch                                             */
/* ------------------------------------------------------------------ */

function dsc_get( $id ) {
	global $wpdb;
	$row = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . dsc_table() . ' WHERE id = %d', absint( $id ) ), ARRAY_A );
	if ( $row ) {
		$row['target'] = $row['target'] ? json_decode( $row['target'], true ) : array();
		if ( ! is_array( $row['target'] ) ) {
			$row['target'] = array();
		}
	}
	return $row;
}

function dsc_stats( $id ) {
	global $wpdb;
	$id    = absint( $id );
	$table = function_exists( 'dsn_table' ) ? dsn_table() : $wpdb->prefix . 'dsn_notes';
	$sent  = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM $table WHERE broadcast_id = %d", $id ) );
	$read  = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM $table WHERE broadcast_id = %d AND is_read = 1", $id ) );
	$email = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM $table WHERE broadcast_id = %d AND email_sent = 1", $id ) );
	$bc    = dsc_get( $id );
	return array(
		'recipients' => $bc ? (int) $bc['recipients_total'] : 0,
		'sent'       => $sent,
		'delivered'  => $sent,
		'read'       => $read,
		'unread'     => max( 0, $sent - $read ),
		'email_ok'   => $bc ? (int) $bc['email_ok'] : $email,
		'email_fail' => $bc ? (int) $bc['email_fail'] : 0,
	);
}

/**
 * Send one batch; chain via cron when recipients remain.
 */
function dsc_dispatch( $id, $offset = 0 ) {
	global $wpdb;
	$bc = dsc_get( $id );
	if ( ! $bc || ! function_exists( 'dsn_notify' ) ) {
		return false;
	}
	if ( ! in_array( $bc['status'], array( 'sending', 'scheduled', 'draft' ), true ) ) {
		return false;
	}
	$recipients = dsc_resolve( $bc['target'] );
	if ( 0 === $offset ) {
		$wpdb->update( dsc_table(), array( 'recipients_total' => count( $recipients ), 'status' => 'sending', 'sent_at' => current_time( 'mysql' ) ), array( 'id' => $id ) );
		$bc['recipients_total'] = count( $recipients );
	}
	$batch = array_slice( $recipients, $offset, DSC_BATCH );
	$sent  = 0;
	foreach ( $batch as $uid ) {
		$ctx   = dsc_context_for( $uid, $bc['target'] );
		$title = dsc_replace_vars( $bc['title'], $uid, $ctx );
		$msg   = dsc_replace_vars( $bc['message'], $uid, $ctx );
		$res   = dsn_notify(
			$uid,
			$bc['type'],
			$title,
			$msg,
			array(
				'object_type'  => $bc['object_type'],
				'object_id'    => absint( $bc['object_id'] ),
				'action_url'   => $bc['action_url'],
				'icon'         => $bc['icon'],
				'cta'          => $bc['cta'],
				'broadcast_id' => $id,
				'expires_at'   => $bc['expires_at'],
				'email'        => ! empty( $bc['email'] ),
			)
		);
		if ( false !== $res ) {
			$sent++;
		}
	}
	// Accurate email counters for this batch.
	$table = dsn_table();
	$batch_ids = array_slice( $recipients, $offset, DSC_BATCH );
	if ( $batch_ids ) {
		$ph   = implode( ',', array_fill( 0, count( $batch_ids ), '%d' ) );
		$params = array_merge( array( $id ), $batch_ids );
		$ok = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM $table WHERE broadcast_id = %d AND customer_id IN ($ph) AND email_sent = 1", $params ) );
		$tried = 0;
		if ( ! empty( $bc['email'] ) ) {
			foreach ( $batch_ids as $uid ) {
				if ( function_exists( 'dsn_wants' ) && dsn_wants( $uid, $bc['type'], 'email' ) ) {
					$tried++;
				}
			}
		}
		$wpdb->query( $wpdb->prepare( 'UPDATE ' . dsc_table() . ' SET sent_total = sent_total + %d, email_ok = email_ok + %d, email_fail = email_fail + %d WHERE id = %d', $sent, $ok, max( 0, $tried - $ok ), $id ) );
	}
	$done = $offset + DSC_BATCH >= count( $recipients );
	if ( $done ) {
		$wpdb->update( dsc_table(), array( 'status' => 'sent' ), array( 'id' => $id ) );
		wp_clear_scheduled_hook( 'dsc_cron_dispatch', array( $id, 0 ) );
		if ( $offset > 0 ) {
			wp_clear_scheduled_hook( 'dsc_cron_dispatch', array( $id, $offset ) );
		}
		if ( function_exists( 'dsc_log' ) ) {
			dsc_log( $id, 'sent', sprintf( __( '%d delivered', 'digistore' ), count( $recipients ) ) );
		}
		do_action( 'dsc_broadcast_sent', $id );
	} else {
		wp_schedule_single_event( time() + 60, 'dsc_cron_dispatch', array( $id, $offset + DSC_BATCH ) );
	}
	return true;
}
add_action( 'dsc_cron_dispatch', function( $id, $offset = 0 ) {
	dsc_dispatch( absint( $id ), absint( $offset ) );
}, 10, 2 );
