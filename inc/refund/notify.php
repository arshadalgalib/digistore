<?php
/**
 * DigiStore — Refund Request Center: Customer + staff notifications
 *
 * Uses wp_mail() (so WooCommerce mail filters/integrations apply).
 * Every message carries request ID, order, product, status and amount.
 *
 * @package DigiStore
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function dsr_notify_enabled( $event ) {
	$defaults = array(
		'submitted'        => true,
		'under_review'     => true,
		'info_requested'   => true,
		'approved'         => true,
		'partial_approved' => true,
		'refunded'         => true,
		'rejected'         => true,
		'cancelled'        => true,
		'responded'        => true,
	);
	$on = isset( $defaults[ $event ] ) ? $defaults[ $event ] : true;
	if ( get_theme_mod( 'dsr_notify_' . $event, $on ? 1 : 0 ) != 1 ) {
		return false;
	}
	return (bool) apply_filters( 'dsr_notify_' . $event, true );
}

function dsr_staff_emails() {
	$users = get_users(
		array(
			'role__in' => array( 'administrator', 'shop_manager' ),
			'fields'   => array( 'user_email' ),
			'number'   => 50,
		)
	);
	$emails = array();
	foreach ( (array) $users as $u ) {
		if ( ! empty( $u->user_email ) && is_email( $u->user_email ) ) {
			$emails[] = $u->user_email;
		}
	}
	return apply_filters( 'dsr_staff_notification_emails', array_unique( $emails ) );
}

/**
 * Build the shared context block for every notification.
 */
function dsr_mail_context( $request ) {
	$product_name = '';
	if ( ! empty( $request['product_id'] ) ) {
		$product = function_exists( 'wc_get_product' ) ? wc_get_product( absint( $request['product_id'] ) ) : false;
		$product_name = $product ? $product->get_name() : sprintf( __( 'Product #%d', 'digistore' ), absint( $request['product_id'] ) );
	}
	$lines = array(
		sprintf( __( 'Request ID: %s', 'digistore' ), $request['number'] ),
		sprintf( __( 'Order: #%s', 'digistore' ), $request['order_id'] ),
		sprintf( __( 'Product: %s', 'digistore' ), $product_name ),
		sprintf( __( 'Status: %s', 'digistore' ), dsr_status_label( $request['status'] ) ),
		sprintf( __( 'Requested: %s', 'digistore' ), dsr_plain_price( (float) $request['requested_amount'] ) ),
	);
	if ( (float) $request['approved_amount'] > 0 ) {
		$lines[] = sprintf( __( 'Approved: %s', 'digistore' ), dsr_plain_price( (float) $request['approved_amount'] ) );
	}
	if ( (float) $request['refunded_amount'] > 0 ) {
		$lines[] = sprintf( __( 'Refunded: %s', 'digistore' ), dsr_plain_price( (float) $request['refunded_amount'] ) );
	}
	if ( ! empty( $request['staff_response'] ) ) {
		$lines[] = '';
		$lines[] = __( 'Message from our team:', 'digistore' );
		$lines[] = wp_strip_all_tags( $request['staff_response'] );
	}
	$lines[] = '';
	$lines[] = sprintf( __( 'View: %s', 'digistore' ), dsr_account_url( array( 'refund' => absint( $request['id'] ) ) ) );
	return implode( "\n", $lines );
}

/**
 * Central dispatcher. $event is one of the dsr_notify_enabled() keys
 * or a status slug (under_review/info_requested/rejected/cancelled map to mail).
 */
function dsr_notify( $request_id, $event ) {
	$request = dsr_get_request( absint( $request_id ) );
	if ( ! $request ) {
		return;
	}
	$map = array(
		'under_review'   => __( 'Your refund request is under review', 'digistore' ),
		'info_requested' => __( 'We need more information for your refund request', 'digistore' ),
		'approved'       => __( 'Your refund request was approved', 'digistore' ),
		'partial_approved' => __( 'A partial refund was approved', 'digistore' ),
		'refunded'       => __( 'Your refund has been processed', 'digistore' ),
		'rejected'       => __( 'Update on your refund request', 'digistore' ),
		'cancelled'      => __( 'Your refund request was cancelled', 'digistore' ),
		'submitted'      => __( 'We received your refund request', 'digistore' ),
		'responded'      => __( 'New message on your refund request', 'digistore' ),
		'pending'        => __( 'Update on your refund request', 'digistore' ),
		'partially_refunded' => __( 'Your partial refund has been processed', 'digistore' ),
	);
	$toggle = in_array( $event, array( 'pending', 'partially_refunded' ), true ) ? 'refunded' : $event;
	if ( ! dsr_notify_enabled( $toggle ) ) {
		return;
	}
	$subject_suffix = isset( $map[ $event ] ) ? $map[ $event ] : __( 'Update on your refund request', 'digistore' );

	if ( 'submitted' === $event ) {
		// Customer confirmation + staff alert.
		$customer = get_userdata( absint( $request['customer_id'] ) );
		if ( $customer && is_email( $customer->user_email ) ) {
			wp_mail(
				$customer->user_email,
				sprintf( '[%s] %s %s', get_bloginfo( 'name' ), $subject_suffix, $request['number'] ),
				sprintf( "%s %s\n\n%s", __( 'Thanks — we received refund request', 'digistore' ), $request['number'], dsr_mail_context( $request ) )
			);
		}
		foreach ( dsr_staff_emails() as $email ) {
			wp_mail(
				$email,
				sprintf( '[%s] %s %s', get_bloginfo( 'name' ), __( 'New refund request', 'digistore' ), $request['number'] ),
				sprintf( "%s %s\n\n%s\n\n%s: %s", __( 'New refund request', 'digistore' ), $request['number'], dsr_mail_context( $request ), __( 'Review', 'digistore' ), admin_url( 'admin.php?page=digistore-refunds&refund=' . absint( $request['id'] ) ) )
			);
		}
		dsr_audit( absint( $request['id'] ), 'notified', $request['status'], $request['status'], 0, 'submitted', 0, 'system' );
		return;
	}

	// All other events notify the customer.
	$customer = get_userdata( absint( $request['customer_id'] ) );
	$email    = $customer ? $customer->user_email : '';
	if ( ! $email || ! is_email( $email ) ) {
		return;
	}
	wp_mail(
		$email,
		sprintf( '[%s] %s %s', get_bloginfo( 'name' ), $subject_suffix, $request['number'] ),
		sprintf( "%s %s\n\n%s", $subject_suffix, $request['number'], dsr_mail_context( $request ) )
	);
	dsr_audit( absint( $request['id'] ), 'notified', $request['status'], $request['status'], 0, $event, 0, 'system' );

	do_action( 'dsr_notified', absint( $request['id'] ), $event );
}
