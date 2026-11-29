<?php
/**
 * DigiStore — Refund Request Center: Customer AJAX handlers
 *
 * @package DigiStore
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function dsr_verify_nonce() {
	$nonce = isset( $_REQUEST['nonce'] ) ? wp_unslash( $_REQUEST['nonce'] ) : '';
	if ( '' === $nonce && isset( $_REQUEST['_wpnonce'] ) ) {
		$nonce = wp_unslash( $_REQUEST['_wpnonce'] );
	}
	if ( ! wp_verify_nonce( $nonce, DSR_NONCE ) ) {
		wp_send_json_error( array( 'message' => __( 'Security check failed.', 'digistore' ) ), 403 );
	}
}

function dsr_require_login() {
	if ( ! is_user_logged_in() ) {
		wp_send_json_error( array( 'message' => __( 'Please log in.', 'digistore' ) ), 401 );
	}
}

/* List own requests */
add_action( 'wp_ajax_dsr_list', function() {
	dsr_verify_nonce();
	dsr_require_login();

	$result = dsr_list(
		array(
			'viewer_id'   => get_current_user_id(),
			'customer_id' => get_current_user_id(),
			'page'        => max( 1, (int) ( $_POST['page'] ?? 1 ) ),
			'per_page'    => min( 50, max( 1, (int) ( $_POST['per_page'] ?? 15 ) ) ),
			'status'      => sanitize_key( $_POST['status'] ?? '' ),
			'search'      => sanitize_text_field( wp_unslash( $_POST['search'] ?? '' ) ),
		)
	);
	wp_send_json_success( $result );
} );

/* Single request */
add_action( 'wp_ajax_dsr_get', function() {
	dsr_verify_nonce();
	dsr_require_login();

	$request = dsr_get_request( (int) ( $_POST['refund_id'] ?? 0 ), get_current_user_id() );
	if ( ! $request ) {
		wp_send_json_error( array( 'message' => __( 'Refund request not found.', 'digistore' ) ), 404 );
	}
	wp_send_json_success( array( 'request' => dsr_serialize_request( $request ) ) );
} );

/* Eligible items picker */
add_action( 'wp_ajax_dsr_items', function() {
	dsr_verify_nonce();
	dsr_require_login();

	wp_send_json_success( array( 'items' => dsr_customer_eligible_items( get_current_user_id() ) ) );
} );

/* Create */
add_action( 'wp_ajax_dsr_create', function() {
	dsr_verify_nonce();
	dsr_require_login();

	if ( ! dsr_is_enabled() ) {
		wp_send_json_error( array( 'message' => __( 'Refund requests are currently disabled.', 'digistore' ) ), 403 );
	}

	$files = dsr_normalize_uploads( $_FILES['files'] ?? array() );

	$request_id = dsr_create_request(
		array(
			'customer_id'      => get_current_user_id(),
			'order_id'         => absint( $_POST['order_id'] ?? 0 ),
			'order_item_id'    => absint( $_POST['item_id'] ?? $_POST['order_item_id'] ?? 0 ),
			'reason'           => sanitize_key( $_POST['reason'] ?? '' ),
			'description'      => sanitize_textarea_field( wp_unslash( $_POST['description'] ?? '' ) ),
			'requested_amount' => isset( $_POST['amount'] ) ? (float) $_POST['amount'] : null,
			'ticket_id'        => absint( $_POST['ticket_id'] ?? 0 ),
			'files'            => $files,
		)
	);

	if ( is_wp_error( $request_id ) ) {
		wp_send_json_error( array( 'message' => $request_id->get_error_message() ), 400 );
	}
	wp_send_json_success(
		array(
			'request' => dsr_serialize_request( dsr_get_request( $request_id, get_current_user_id() ) ),
			'url'     => dsr_account_url( array( 'refund' => $request_id ) ),
			'message' => __( 'Refund request submitted.', 'digistore' ),
		)
	);
} );

/* Cancel own request */
add_action( 'wp_ajax_dsr_cancel', function() {
	dsr_verify_nonce();
	dsr_require_login();

	$request = dsr_set_status( (int) ( $_POST['refund_id'] ?? 0 ), 'cancelled', get_current_user_id() );
	if ( is_wp_error( $request ) ) {
		wp_send_json_error( array( 'message' => $request->get_error_message() ), 400 );
	}
	wp_send_json_success(
		array(
			'request' => dsr_serialize_request( $request ),
			'message' => __( 'Refund request cancelled.', 'digistore' ),
		)
	);
} );

/* Open a support ticket from a refund request */
add_action( 'wp_ajax_dsr_to_ticket', function() {
	dsr_verify_nonce();
	dsr_require_login();

	$user_id = get_current_user_id();
	$request = dsr_get_request( (int) ( $_POST['refund_id'] ?? 0 ), $user_id );
	if ( ! $request ) {
		wp_send_json_error( array( 'message' => __( 'Refund request not found.', 'digistore' ) ), 404 );
	}
	if ( ! function_exists( 'dsp_create_ticket' ) ) {
		wp_send_json_error( array( 'message' => __( 'Support tickets are unavailable.', 'digistore' ) ), 400 );
	}
	$message = sanitize_textarea_field( wp_unslash( $_POST['message'] ?? '' ) );
	if ( '' === $message ) {
		$message = sprintf( __( 'I need help with refund request %s.', 'digistore' ), $request['number'] );
	}
	$ticket_id = dsp_create_ticket(
		array(
			'user_id'    => $user_id,
			'subject'    => sprintf( __( 'Refund %s — %s', 'digistore' ), $request['number'], dsr_reason_label( $request['reason'] ) ),
			'message'    => $message . "\n\n—\n" . sprintf( __( 'Refund: %s | Order #%s | Requested %s', 'digistore' ), $request['number'], $request['order_id'], dsr_plain_price( (float) $request['requested_amount'] ) ),
			'category'   => 'billing',
			'priority'   => 'normal',
			'product_id' => absint( $request['product_id'] ),
			'order_id'   => absint( $request['order_id'] ),
			'source'     => 'refund',
		)
	);
	if ( is_wp_error( $ticket_id ) ) {
		wp_send_json_error( array( 'message' => $ticket_id->get_error_message() ), 400 );
	}
	global $wpdb;
	$wpdb->update( dsr_table( 'requests' ), array( 'ticket_id' => absint( $ticket_id ) ), array( 'id' => absint( $request['id'] ) ) );
	dsr_audit( absint( $request['id'] ), 'ticket_linked', $request['status'], $request['status'], 0, sprintf( __( 'Ticket #%d', 'digistore' ), absint( $ticket_id ) ), $user_id, 'customer' );

	$ticket_url = function_exists( 'dsp_account_url' ) ? dsp_account_url( array( 'ticket' => absint( $ticket_id ) ) ) : dsr_account_url();
	wp_send_json_success( array( 'ticket_url' => $ticket_url, 'message' => __( 'Support ticket created.', 'digistore' ) ) );
} );

/* Secure download (GET link — nonce comes from $_REQUEST) */
add_action( 'wp_ajax_dsr_download', function() {
	dsr_verify_nonce();
	if ( ! is_user_logged_in() ) {
		wp_die( esc_html__( 'Please log in.', 'digistore' ), 401 );
	}
	$file = dsr_get_attachment_file( (int) ( $_GET['attachment_id'] ?? 0 ), get_current_user_id() );
	if ( ! $file || empty( $file['file_path'] ) || ! is_file( $file['file_path'] ) ) {
		wp_die( esc_html__( 'File not found.', 'digistore' ), 404 );
	}
	$safe_name = str_replace( array( '"', '\\', "\r", "\n" ), '', wp_basename( $file['file_name'] ) );
	if ( '' === $safe_name ) {
		$safe_name = 'attachment';
	}
	if ( function_exists( 'session_status' ) && PHP_SESSION_ACTIVE === session_status() ) {
		session_write_close();
	}
	while ( ob_get_level() > 0 ) {
		ob_end_clean();
	}
	nocache_headers();
	header( 'Content-Type: ' . ( $file['mime_type'] ? $file['mime_type'] : 'application/octet-stream' ) );
	header( 'Content-Disposition: attachment; filename="' . $safe_name . '"' );
	header( 'Content-Length: ' . (int) filesize( $file['file_path'] ) );
	header( 'X-Content-Type-Options: nosniff' );
	readfile( $file['file_path'] );
	exit;
} );

/**
 * Serialize a request for JSON (amounts formatted, labels resolved).
 */
function dsr_serialize_request( $request ) {
	if ( ! $request ) {
		return false;
	}
	$request['status_label'] = dsr_status_label( $request['status'] );
	$request['reason_label'] = dsr_reason_label( $request['reason'] );
	foreach ( array( 'paid_amount', 'requested_amount', 'approved_amount', 'refunded_amount' ) as $k ) {
		$request[ $k . '_html' ] = function_exists( 'wc_price' ) ? wc_price( (float) $request[ $k ] ) : (string) $request[ $k ];
	}
	$request['url'] = dsr_account_url( array( 'refund' => absint( $request['id'] ) ) );
	return $request;
}
