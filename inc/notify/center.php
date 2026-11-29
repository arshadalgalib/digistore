<?php
/**
 * DigiStore — Customer Notification Center: storage, API, event wiring
 *
 * Central hub. Other systems (orders, tickets, refunds, downloads,
 * products) emit events here via dsn_notify().
 *
 * @package DigiStore
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'DSN_VERSION', '1.1.0' );
define( 'DSN_DB_OPTION', 'dsn_db_version' );
define( 'DSN_NONCE', 'digistore_notify' );

function dsn_table() {
	global $wpdb;
	return $wpdb->prefix . 'dsn_notes';
}

function dsn_install_schema() {
	global $wpdb;
	$charset = $wpdb->get_charset_collate();
	$table   = dsn_table();
	$sql     = "CREATE TABLE $table (
		id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
		customer_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
		type VARCHAR(32) NOT NULL DEFAULT 'general',
		title VARCHAR(200) NOT NULL DEFAULT '',
		message TEXT NULL,
		object_type VARCHAR(32) NOT NULL DEFAULT '',
		object_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
		action_url VARCHAR(512) NOT NULL DEFAULT '',
		icon VARCHAR(64) NOT NULL DEFAULT '',
		cta VARCHAR(120) NOT NULL DEFAULT '',
		broadcast_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
		expires_at DATETIME DEFAULT NULL,
		is_read TINYINT(1) NOT NULL DEFAULT 0,
		email_sent TINYINT(1) NOT NULL DEFAULT 0,
		created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
		PRIMARY KEY (id),
		KEY customer_id (customer_id),
		KEY type (type),
		KEY is_read (is_read),
		KEY broadcast_id (broadcast_id),
		KEY created_at (created_at)
	) $charset;";
	require_once ABSPATH . 'wp-admin/includes/upgrade.php';
	dbDelta( $sql );
	update_option( DSN_DB_OPTION, DSN_VERSION );
}

function dsn_maybe_install() {
	if ( get_option( DSN_DB_OPTION ) !== DSN_VERSION ) {
		dsn_install_schema();
	}
	dsn_ensure_columns();
}
add_action( 'init', 'dsn_maybe_install', 7 );

/**
 * Belt-and-braces schema check: dbDelta sometimes skips new columns on
 * existing tables, which would silently break every dsn_notify() insert.
 * Verifies each required column and adds it explicitly when missing.
 */
function dsn_required_columns() {
	return array(
		'id'           => 'BIGINT UNSIGNED NOT NULL AUTO_INCREMENT',
		'customer_id'  => 'BIGINT UNSIGNED NOT NULL DEFAULT 0',
		'type'         => 'VARCHAR(32) NOT NULL DEFAULT \'general\'',
		'title'        => 'VARCHAR(200) NOT NULL DEFAULT \'\'',
		'message'      => 'TEXT NULL',
		'object_type'  => 'VARCHAR(32) NOT NULL DEFAULT \'\'',
		'object_id'    => 'BIGINT UNSIGNED NOT NULL DEFAULT 0',
		'action_url'   => 'VARCHAR(512) NOT NULL DEFAULT \'\'',
		'icon'         => 'VARCHAR(64) NOT NULL DEFAULT \'\'',
		'cta'          => 'VARCHAR(120) NOT NULL DEFAULT \'\'',
		'broadcast_id' => 'BIGINT UNSIGNED NOT NULL DEFAULT 0',
		'expires_at'   => 'DATETIME DEFAULT NULL',
		'is_read'      => 'TINYINT(1) NOT NULL DEFAULT 0',
		'email_sent'   => 'TINYINT(1) NOT NULL DEFAULT 0',
		'created_at'   => 'DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP',
	);
}

function dsn_ensure_columns() {
	if ( get_option( 'dsn_schema_ok' ) === DSN_VERSION ) {
		return true;
	}
	global $wpdb;
	$table = dsn_table();
	$have  = $wpdb->get_col( "SHOW COLUMNS FROM $table", 0 );
	if ( ! is_array( $have ) || empty( $have ) ) {
		return false; // Table missing entirely; install handles it.
	}
	$have = array_map( 'strtolower', $have );
	foreach ( dsn_required_columns() as $col => $def ) {
		if ( ! in_array( strtolower( $col ), $have, true ) ) {
			$wpdb->query( "ALTER TABLE $table ADD COLUMN $col $def" );
		}
	}
	// Re-check before trusting the schema.
	$have = $wpdb->get_col( "SHOW COLUMNS FROM $table", 0 );
	$have = is_array( $have ) ? array_map( 'strtolower', $have ) : array();
	foreach ( dsn_required_columns() as $col => $def ) {
		if ( ! in_array( strtolower( $col ), $have, true ) ) {
			return false;
		}
	}
	update_option( 'dsn_schema_ok', DSN_VERSION, false );
	return true;
}

function dsn_is_enabled() {
	return (bool) apply_filters( 'dsn_enabled', (bool) get_theme_mod( 'dsn_enabled', true ) );
}

/* ------------------------------------------------------------------ */
/* Types                                                               */
/* ------------------------------------------------------------------ */

function dsn_types() {
	return apply_filters(
		'dsn_types',
		array(
			'product_update' => array( 'label' => __( 'Product updates', 'digistore' ), 'icon' => 'fa-solid fa-box-open', 'email' => true ),
			'ticket_reply'   => array( 'label' => __( 'Support replies', 'digistore' ), 'icon' => 'fa-solid fa-life-ring', 'email' => true ),
			'download'       => array( 'label' => __( 'Downloads', 'digistore' ), 'icon' => 'fa-solid fa-cloud-arrow-down', 'email' => true ),
			'order'          => array( 'label' => __( 'Orders', 'digistore' ), 'icon' => 'fa-solid fa-receipt', 'email' => true ),
			'refund'         => array( 'label' => __( 'Refunds', 'digistore' ), 'icon' => 'fa-solid fa-rotate-left', 'email' => true ),
			'promo'          => array( 'label' => __( 'Offers & promotions', 'digistore' ), 'icon' => 'fa-solid fa-gift', 'email' => false ),
			'membership'     => array( 'label' => __( 'Membership', 'digistore' ), 'icon' => 'fa-solid fa-gem', 'email' => true ),
			'security'       => array( 'label' => __( 'Security', 'digistore' ), 'icon' => 'fa-solid fa-shield-halved', 'email' => true ),
			'wishlist'       => array( 'label' => __( 'Wishlist alerts', 'digistore' ), 'icon' => 'fa-solid fa-heart', 'email' => false ),
			'general'        => array( 'label' => __( 'General', 'digistore' ), 'icon' => 'fa-solid fa-bell', 'email' => false ),
		)
	);
}

function dsn_type_label( $type ) {
	$types = dsn_types();
	return isset( $types[ $type ] ) ? $types[ $type ]['label'] : $type;
}

function dsn_type_icon( $type ) {
	$types = dsn_types();
	return isset( $types[ $type ] ) ? $types[ $type ]['icon'] : 'fa-solid fa-bell';
}

/**
 * Icon for a notification row (per-notification override or type default).
 * Class names are allowlisted to FontAwesome tokens.
 */
function dsn_icon_for( $note ) {
	if ( ! empty( $note['icon'] ) ) {
		$icon = trim( preg_replace( '/[^a-z0-9\- ]/', '', strtolower( (string) $note['icon'] ) ) );
		if ( '' !== $icon ) {
			return $icon;
		}
	}
	return dsn_type_icon( $note['type'] ?? 'general' );
}

function dsn_cta_for( $note ) {
	$cta = trim( (string) ( $note['cta'] ?? '' ) );
	return '' !== $cta ? $cta : __( 'View', 'digistore' );
}

/* ------------------------------------------------------------------ */
/* Preferences (per-type on/off + email for important events)          */
/* ------------------------------------------------------------------ */

function dsn_default_prefs() {
	$prefs = array();
	foreach ( dsn_types() as $type => $def ) {
		$prefs[ $type ]        = 1;
		$prefs[ $type . '_email' ] = ! empty( $def['email'] ) ? 1 : 0;
	}
	return apply_filters( 'dsn_default_prefs', $prefs );
}

function dsn_prefs( $user_id ) {
	$saved = get_user_meta( absint( $user_id ), 'digistore_ntf_prefs', true );
	return wp_parse_args( is_array( $saved ) ? $saved : array(), dsn_default_prefs() );
}

function dsn_wants( $user_id, $type, $channel = '' ) {
	$prefs = dsn_prefs( $user_id );
	$key   = '' === $channel ? $type : $type . '_' . $channel;
	if ( ! array_key_exists( $key, $prefs ) ) {
		$defaults = dsn_default_prefs();
		return ! empty( $defaults[ $key ] );
	}
	return ! empty( $prefs[ $key ] );
}

/* ------------------------------------------------------------------ */
/* Create                                                              */
/* ------------------------------------------------------------------ */

/**
 * Emit a notification. Respects per-type preferences; optionally emails.
 *
 * @return int|false Notification ID or false when suppressed.
 */
function dsn_notify( $customer_id, $type, $title, $message = '', array $args = array() ) {
	$customer_id = absint( $customer_id );
	if ( ! $customer_id || ! dsn_is_enabled() ) {
		return false;
	}
	$types = dsn_types();
	if ( ! isset( $types[ $type ] ) ) {
		$type = 'general';
	}
	if ( ! dsn_wants( $customer_id, $type ) && empty( $args['force'] ) ) {
		return false;
	}
	global $wpdb;
	$now = current_time( 'mysql', true );
	$ok = $wpdb->insert(
		dsn_table(),
		array(
			'customer_id'  => $customer_id,
			'type'         => sanitize_key( $type ),
			'title'        => mb_substr( sanitize_text_field( $title ), 0, 200 ),
			'message'      => sanitize_textarea_field( $message ),
			'object_type'  => sanitize_key( $args['object_type'] ?? '' ),
			'object_id'    => absint( $args['object_id'] ?? 0 ),
			'action_url'   => esc_url_raw( $args['action_url'] ?? '' ),
			'icon'         => sanitize_text_field( $args['icon'] ?? '' ),
			'cta'          => mb_substr( sanitize_text_field( $args['cta'] ?? '' ), 0, 120 ),
			'broadcast_id' => absint( $args['broadcast_id'] ?? 0 ),
			'expires_at'   => ! empty( $args['expires_at'] ) ? sanitize_text_field( $args['expires_at'] ) : null,
			'is_read'      => 0,
			'email_sent'   => 0,
			'created_at'   => $now,
		)
	);
	if ( ! $ok ) {
		return false;
	}
	$note_id = (int) $wpdb->insert_id;

	// Optional email for important events. Always respects the customer's
	// email preference; a per-notification 'email' => false suppresses it.
	$email_arg  = $args['email'] ?? null;
	$send_email = ( null === $email_arg ) ? dsn_wants( $customer_id, $type, 'email' ) : ( (bool) $email_arg && dsn_wants( $customer_id, $type, 'email' ) );
	if ( $send_email ) {
		$user = get_userdata( $customer_id );
		if ( $user && is_email( $user->user_email ) ) {
			$body = wp_strip_all_tags( $message );
			if ( ! empty( $args['action_url'] ) ) {
				$body .= "\n\n" . __( 'View:', 'digistore' ) . ' ' . $args['action_url'];
			}
			if ( wp_mail( $user->user_email, sprintf( '[%s] %s', get_bloginfo( 'name' ), wp_strip_all_tags( $title ) ), $body ) ) {
				$wpdb->update( dsn_table(), array( 'email_sent' => 1 ), array( 'id' => $note_id ) );
			}
		}
	}

	do_action( 'dsn_created', $note_id, $customer_id, $type );
	return $note_id;
}

/* ------------------------------------------------------------------ */
/* Read / update                                                       */
/* ------------------------------------------------------------------ */

function dsn_unread_count( $user_id ) {
	global $wpdb;
	$user_id = absint( $user_id );
	if ( ! $user_id ) {
		return 0;
	}
	$now_utc = current_time( 'mysql', true );
	return (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM ' . dsn_table() . ' WHERE customer_id = %d AND is_read = 0 AND (expires_at IS NULL OR expires_at > %s)', $user_id, $now_utc ) );
}

function dsn_list( $user_id, $page = 1, $per_page = 15, $filter = '' ) {
	global $wpdb;
	$user_id  = absint( $user_id );
	$page     = max( 1, (int) $page );
	$per_page = min( 50, max( 1, (int) $per_page ) );
	$offset   = ( $page - 1 ) * $per_page;
	$now_utc  = current_time( 'mysql', true );

	$where  = 'customer_id = %d AND (expires_at IS NULL OR expires_at > %s)';
	$params = array( $user_id, $now_utc );
	if ( 'unread' === $filter ) {
		$where .= ' AND is_read = 0';
	} elseif ( '' !== $filter ) {
		$where .= ' AND type = %s';
		$params[] = sanitize_key( $filter );
	}
	$table = dsn_table();
	$total = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM $table WHERE $where", $params ) );
	$rows  = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM $table WHERE $where ORDER BY created_at DESC, id DESC LIMIT %d OFFSET %d", array_merge( $params, array( $per_page, $offset ) ) ), ARRAY_A );
	return array(
		'notes'    => $rows ? $rows : array(),
		'total'    => $total,
		'page'     => $page,
		'pages'    => max( 1, (int) ceil( $total / $per_page ) ),
		'per_page' => $per_page,
		'unread'   => dsn_unread_count( $user_id ),
	);
}

function dsn_mark_read( $note_id, $user_id ) {
	global $wpdb;
	$done = $wpdb->update( dsn_table(), array( 'is_read' => 1 ), array( 'id' => absint( $note_id ), 'customer_id' => absint( $user_id ) ) );
	if ( $done ) {
		do_action( 'dsn_read', absint( $note_id ), absint( $user_id ) );
	}
	return (bool) $done;
}

function dsn_mark_all_read( $user_id ) {
	global $wpdb;
	$user_id = absint( $user_id );
	$done = false !== $wpdb->update( dsn_table(), array( 'is_read' => 1 ), array( 'customer_id' => $user_id, 'is_read' => 0 ) );
	if ( $done ) {
		delete_transient( 'dsn_count_' . $user_id );
	}
	return $done;
}

function dsn_delete( $note_id, $user_id ) {
	global $wpdb;
	$user_id = absint( $user_id );
	$done = (bool) $wpdb->delete( dsn_table(), array( 'id' => absint( $note_id ), 'customer_id' => $user_id ) );
	if ( $done ) {
		delete_transient( 'dsn_count_' . $user_id );
	}
	return $done;
}

function dsn_delete_user_data( $user_id ) {
	global $wpdb;
	$wpdb->delete( dsn_table(), array( 'customer_id' => absint( $user_id ) ) );
	delete_user_meta( absint( $user_id ), 'digistore_ntf_prefs' );
}

function dsn_time_ago( $mysql_date ) {
	$ts = strtotime( $mysql_date . ' UTC' );
	if ( ! $ts ) {
		return '';
	}
	$diff = max( 0, time() - $ts );
	if ( $diff < 60 ) {
		return __( 'just now', 'digistore' );
	}
	if ( $diff < 3600 ) {
		return sprintf( __( '%s ago', 'digistore' ), sprintf( _n( '%d minute', '%d minutes', (int) ( $diff / 60 ), 'digistore' ), (int) ( $diff / 60 ) ) );
	}
	if ( $diff < 86400 ) {
		return sprintf( __( '%s ago', 'digistore' ), sprintf( _n( '%d hour', '%d hours', (int) ( $diff / 3600 ), 'digistore' ), (int) ( $diff / 3600 ) ) );
	}
	if ( $diff < 86400 * 7 ) {
		return sprintf( __( '%s ago', 'digistore' ), sprintf( _n( '%d day', '%d days', (int) ( $diff / 86400 ), 'digistore' ), (int) ( $diff / 86400 ) ) );
	}
	return wp_date( get_option( 'date_format' ), $ts );
}

/* ------------------------------------------------------------------ */
/* Event wiring (real WooCommerce / module events)                     */
/* ------------------------------------------------------------------ */

// Order completed.
add_action( 'woocommerce_order_status_completed', function( $order_id ) {
	if ( ! function_exists( 'wc_get_order' ) ) {
		return;
	}
	$order = wc_get_order( $order_id );
	if ( ! $order || ! absint( $order->get_user_id() ) ) {
		return;
	}
	$total_plain = html_entity_decode( wp_strip_all_tags( $order->get_formatted_order_total() ), ENT_QUOTES, 'UTF-8' );
	dsn_notify(
		absint( $order->get_user_id() ),
		'order',
		sprintf( __( 'Order #%s completed', 'digistore' ), $order->get_order_number() ),
		sprintf( __( 'Your files are ready. Total: %s.', 'digistore' ), $total_plain ),
		array( 'object_type' => 'order', 'object_id' => $order->get_id(), 'action_url' => $order->get_view_order_url() )
	);
}, 20 );

// Support ticket reply → notify customer (staff replies only).
add_action( 'dsp_ticket_replied', function( $ticket_id, $message_id, $user_id ) {
	if ( ! function_exists( 'dsp_get_ticket' ) || ! function_exists( 'dsp_is_staff' ) ) {
		return;
	}
	if ( ! dsp_is_staff( $user_id ) ) {
		return;
	}
	global $wpdb;
	$ticket = dsp_get_ticket( (int) $ticket_id );
	if ( ! $ticket || empty( $ticket['user_id'] ) ) {
		return;
	}
	$account = function_exists( 'dsp_account_url' ) ? dsp_account_url( array( 'ticket' => (int) $ticket_id ) ) : home_url( '/my-account/' );
	dsn_notify(
		(int) $ticket['user_id'],
		'ticket_reply',
		sprintf( __( 'New reply on ticket #%s', 'digistore' ), $ticket['number'] ),
		wp_trim_words( wp_strip_all_tags( $ticket['subject'] ), 15 ),
		array( 'object_type' => 'ticket', 'object_id' => (int) $ticket_id, 'action_url' => $account )
	);
}, 20, 3 );

// Refund processed.
add_action( 'dsr_refund_processed', function( $request_id, $refund_id, $amount, $actor_id ) {
	if ( ! function_exists( 'dsr_get_request' ) ) {
		return;
	}
	$row = dsr_get_request( absint( $request_id ) );
	if ( ! $row || empty( $row['customer_id'] ) ) {
		return;
	}
	$account = function_exists( 'dsr_account_url' ) ? dsr_account_url( array( 'refund' => absint( $request_id ) ) ) : home_url( '/my-account/' );
	$amt_plain = function_exists( 'wc_price' ) ? html_entity_decode( wp_strip_all_tags( wc_price( (float) $amount ) ), ENT_QUOTES, 'UTF-8' ) : (string) $amount;
	dsn_notify(
		absint( $row['customer_id'] ),
		'refund',
		sprintf( __( 'Refund %s processed', 'digistore' ), $row['number'] ),
		sprintf( __( 'Amount refunded: %s.', 'digistore' ), $amt_plain ),
		array( 'object_type' => 'refund', 'object_id' => absint( $request_id ), 'action_url' => $account )
	);
}, 20, 4 );

// Security: password changed / new login session → security note.
add_action( 'after_password_reset', function( $user ) {
	if ( $user instanceof WP_User ) {
		dsn_notify( $user->ID, 'security', __( 'Your password was changed', 'digistore' ), __( 'If this was not you, reset your password immediately and contact support.', 'digistore' ), array( 'force' => true ) );
	}
}, 20 );
