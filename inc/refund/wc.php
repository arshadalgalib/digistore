<?php
/**
 * DigiStore — Refund Request Center: WooCommerce refund processing
 *
 * All money movement goes through WooCommerce's native refund API
 * (wc_create_refund) so payment gateways + order records stay in sync.
 * This module never edits order totals directly.
 *
 * @package DigiStore
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Process the actual WooCommerce refund for an approved request.
 *
 * Flow: validate max refundable against the live order → create refund via
 * wc_create_refund → store wc_refund_id → update status/audit → notify.
 * Idempotent: a request with a wc_refund_id or terminal money state never
 * processes twice.
 *
 * @param int $request_id
 * @param int $actor_id Staff user ID (0 = current user).
 * @return array|WP_Error Refund request row on success.
 */
function dsr_process_refund( $request_id, $actor_id = 0 ) {
	global $wpdb;
	$request_id = absint( $request_id );
	$actor_id   = $actor_id ? absint( $actor_id ) : get_current_user_id();

	if ( ! dsr_is_staff( $actor_id ) ) {
		return new WP_Error( 'forbidden', __( 'Insufficient permissions.', 'digistore' ) );
	}
	if ( ! function_exists( 'wc_create_refund' ) || ! function_exists( 'wc_get_order' ) ) {
		return new WP_Error( 'no_wc', __( 'WooCommerce is unavailable.', 'digistore' ) );
	}

	$row = dsr_get_request( $request_id );
	if ( ! $row ) {
		return new WP_Error( 'not_found', __( 'Refund request not found.', 'digistore' ) );
	}

	// Duplicate-processing guard.
	if ( (int) $row['wc_refund_id'] > 0 ) {
		return new WP_Error( 'duplicate', __( 'A WooCommerce refund already exists for this request.', 'digistore' ) );
	}
	if ( in_array( $row['status'], array( 'refunded', 'partially_refunded' ), true ) ) {
		return new WP_Error( 'duplicate', __( 'This request has already been refunded.', 'digistore' ) );
	}
	if ( 'approved' !== $row['status'] ) {
		return new WP_Error( 'bad_state', __( 'Only approved requests can be refunded. Approve the request first.', 'digistore' ) );
	}
	if ( dsr_setting( 'support_approval', false ) && ! (int) $row['ticket_id'] ) {
		return new WP_Error( 'need_ticket', __( 'A linked support ticket is required before processing (see Refund Settings).', 'digistore' ) );
	}
	$amount = round( (float) $row['approved_amount'], wc_get_price_decimals() );
	if ( $amount <= 0 ) {
		return new WP_Error( 'bad_amount', __( 'Approved amount is missing. Approve the request with a valid amount first.', 'digistore' ) );
	}

	$order = wc_get_order( absint( $row['order_id'] ) );
	if ( ! $order ) {
		return new WP_Error( 'no_order', __( 'The linked order no longer exists.', 'digistore' ) );
	}
	$item = $order->get_item( absint( $row['order_item_id'] ) );
	if ( ! $item || ! is_a( $item, 'WC_Order_Item_Product' ) ) {
		return new WP_Error( 'no_item', __( 'The linked order item no longer exists.', 'digistore' ) );
	}

	// Re-validate against the LIVE order (amounts may have changed since approval).
	$max = dsr_item_max_refundable( $order, $item );
	if ( $max <= 0 ) {
		return new WP_Error( 'nothing_left', __( 'There is no refundable amount left on this item.', 'digistore' ) );
	}
	if ( $amount - $max > 0.0001 ) {
		return new WP_Error(
			'too_much',
			sprintf(
				/* translators: 1: approved, 2: max */
				__( 'Approved amount (%1$s) exceeds the current refundable amount (%2$s). Re-approve with a lower amount.', 'digistore' ),
				dsr_plain_price( $amount ),
				dsr_plain_price( $max )
			)
		);
	}

	$is_full = abs( $amount - $max ) < 0.01;
	$reason  = sprintf(
		/* translators: 1: request number, 2: reason label */
		__( 'Refund %1$s — %2$s', 'digistore' ),
		$row['number'],
		dsr_reason_label( $row['reason'] )
	);
	$reason = apply_filters( 'dsr_wc_refund_reason', mb_substr( $reason, 0, 200 ), $row );

	// Automatically refund via the payment gateway (Stripe/PayPal/etc.) when the gateway supports API refunds.
	$gateway        = function_exists( 'wc_get_payment_gateway_by_order' ) ? wc_get_payment_gateway_by_order( $order ) : false;
	$refund_payment = (bool) apply_filters( 'dsr_refund_payment_gateway', (bool) ( $gateway && $gateway->supports( 'refunds' ) ), $row, $order );

	$refund_args = array(
		'order_id'       => $order->get_id(),
		'amount'         => wc_format_decimal( $amount ),
		'reason'         => $reason,
		'refund_payment' => $refund_payment,
		'restock_items'  => apply_filters( 'dsr_restock_items', false, $row ),
	);

	// Always attach line_items so both full and partial refunds update the item's refunded balance accurately.
	$decimals       = wc_get_price_decimals();
	$qty_total      = max( 1, (int) $item->get_quantity() );
	$qty_refunded   = method_exists( $order, 'get_qty_refunded_for_item' ) ? abs( (int) $order->get_qty_refunded_for_item( $item->get_id() ) ) : 0;
	$qty_remaining  = max( 0, $qty_total - $qty_refunded );
	$line_remaining = round( max( 0, (float) $item->get_total() - abs( (float) $order->get_total_refunded_for_item( $item->get_id() ) ) ), $decimals );
	$tax_remaining  = array();
	$tax_sum        = 0.0;
	if ( method_exists( $order, 'get_tax_refunded_for_item' ) ) {
		$taxes = $item->get_taxes();
		$rates = isset( $taxes['total'] ) && is_array( $taxes['total'] ) ? $taxes['total'] : array();
		foreach ( $rates as $rate_id => $tax_total ) {
			$ref                       = (float) $order->get_tax_refunded_for_item( $item->get_id(), $rate_id );
			$rem                       = round( max( 0, (float) $tax_total - abs( $ref ) ), $decimals );
			$tax_remaining[ $rate_id ] = $rem;
			$tax_sum                  += $rem;
		}
	}

	if ( $is_full ) {
		$refund_args['line_items'] = array(
			$item->get_id() => array(
				'qty'          => $qty_remaining,
				'refund_total' => wc_format_decimal( $line_remaining ),
				'refund_tax'   => array_map( 'wc_format_decimal', $tax_remaining ),
			),
		);
	} elseif ( $max > 0 ) {
		// Proportional split between pre-tax line total and tax rates so subtotal + tax == $amount.
		$ratio          = min( 1.0, $amount / $max );
		$partial_taxes  = array();
		$partial_tax_sum = 0.0;
		foreach ( $tax_remaining as $rate_id => $rem ) {
			$t                         = round( $rem * $ratio, $decimals );
			$partial_taxes[ $rate_id ] = wc_format_decimal( $t );
			$partial_tax_sum          += $t;
		}
		$partial_line = round( max( 0, $amount - $partial_tax_sum ), $decimals );
		$refund_args['line_items'] = array(
			$item->get_id() => array(
				'qty'          => 0,
				'refund_total' => wc_format_decimal( $partial_line ),
				'refund_tax'   => $partial_taxes,
			),
		);
	}

	$refund = wc_create_refund( apply_filters( 'dsr_wc_refund_args', $refund_args, $row ) );
	if ( is_wp_error( $refund ) ) {
		dsr_audit( $request_id, 'refund_failed', $row['status'], $row['status'], $amount, $refund->get_error_message(), $actor_id, 'staff' );
		return new WP_Error( 'wc_error', sprintf( __( 'WooCommerce refund failed: %s', 'digistore' ), $refund->get_error_message() ) );
	}
	if ( ! $refund || ! is_a( $refund, 'WC_Order_Refund' ) ) {
		return new WP_Error( 'wc_error', __( 'WooCommerce could not create the refund.', 'digistore' ) );
	}

	// Cross-check: never record more than the gateway actually refunded.
	$actual = round( abs( (float) $refund->get_amount() ), wc_get_price_decimals() );
	if ( $actual <= 0 ) {
		$actual = $amount;
	}

	$new_status = $is_full ? 'refunded' : 'partially_refunded';
	$now        = current_time( 'mysql' );
	$wpdb->update(
		dsr_table( 'requests' ),
		array(
			'wc_refund_id'    => $refund->get_id(),
			'refunded_amount' => $actual,
			'status'          => $new_status,
			'staff_id'        => $actor_id,
			'processing_date' => $row['processing_date'] ? $row['processing_date'] : $now,
			'completed_date'  => $now,
		),
		array( 'id' => $request_id )
	);

	$order->add_order_note(
		sprintf(
			/* translators: 1: request number, 2: amount, 3: refund id */
			__( 'DigiStore refund %1$s processed: %2$s (WC refund #%3$d).', 'digistore' ),
			$row['number'],
			dsr_plain_price( $actual ),
			$refund->get_id()
		)
	);

	dsr_audit( $request_id, 'refund_processed', 'approved', $new_status, $actual, sprintf( __( 'WC refund #%d', 'digistore' ), $refund->get_id() ), $actor_id, 'staff' );
	dsr_notify( $request_id, 'refunded' );

	do_action( 'dsr_refund_processed', $request_id, $refund->get_id(), $actual, $actor_id );
	return dsr_get_request( $request_id );
}

/**
 * Keep requests in sync when a refund is created directly on the order
 * (e.g. from WooCommerce → Orders). Approved requests that now have their
 * full amount covered by WC refunds are marked refunded automatically.
 */
function dsr_sync_on_order_refund( $order_id, $refund_id ) {
	global $wpdb;
	$order_id  = absint( $order_id );
	$refund_id = absint( $refund_id );
	if ( ! $order_id || ! $refund_id ) {
		return;
	}
	$rows = $wpdb->get_results(
		$wpdb->prepare( "SELECT * FROM " . dsr_table( 'requests' ) . " WHERE order_id = %d AND status = %s AND wc_refund_id = 0", $order_id, 'approved' ),
		ARRAY_A
	);
	if ( ! $rows || ! function_exists( 'wc_get_order' ) ) {
		return;
	}
	$order = wc_get_order( $order_id );
	if ( ! $order ) {
		return;
	}
	foreach ( $rows as $row ) {
		$item = $order->get_item( absint( $row['order_item_id'] ) );
		if ( ! $item ) {
			continue;
		}
		$remaining = dsr_item_max_refundable( $order, $item );
		if ( $remaining > 0.009 ) {
			continue;
		}
		$refund = wc_get_order( $refund_id );
		$actual = $refund ? round( abs( (float) $refund->get_amount() ), wc_get_price_decimals() ) : (float) $row['approved_amount'];
		$wpdb->update(
			dsr_table( 'requests' ),
			array(
				'wc_refund_id'    => $refund_id,
				'refunded_amount' => $actual,
				'status'          => 'refunded',
				'completed_date'  => current_time( 'mysql' ),
			),
			array( 'id' => absint( $row['id'] ) )
		);
		dsr_audit( absint( $row['id'] ), 'refunded_sync', 'approved', 'refunded', $actual, sprintf( __( 'Synced from WC refund #%d', 'digistore' ), $refund_id ), 0, 'system' );
	}
}
add_action( 'woocommerce_order_refunded', 'dsr_sync_on_order_refund', 20, 2 );

/**
 * Eligible purchasable items for a customer (for the "new request" picker).
 *
 * @return array Each: order_id, order_number, order_date, item_id, product_id,
 *               variation_id, name, qty, paid, max_refundable, eligible, reason.
 */
function dsr_customer_eligible_items( $user_id, $limit_orders = 30 ) {
	$user_id = absint( $user_id );
	if ( ! $user_id || ! function_exists( 'wc_get_orders' ) ) {
		return array();
	}
	$orders = wc_get_orders(
		array(
			'customer' => $user_id,
			'limit'    => max( 1, (int) $limit_orders ),
			'status'   => array_map( function( $s ) {
				return 'wc-' . $s;
			}, dsr_eligible_statuses() ),
			'orderby'  => 'date',
			'order'    => 'DESC',
		)
	);
	$out = array();
	foreach ( $orders as $order ) {
		if ( ! $order instanceof WC_Order ) {
			continue;
		}
		foreach ( $order->get_items() as $item_id => $item ) {
			if ( ! is_a( $item, 'WC_Order_Item_Product' ) ) {
				continue;
			}
			$check = dsr_check_eligibility( $order->get_id(), $item_id, $user_id );
			$paid  = dsr_item_paid_amount( $order, $item );
			$out[] = array(
				'order_id'       => $order->get_id(),
				'order_number'   => $order->get_order_number(),
				'order_date'     => $order->get_date_created() ? $order->get_date_created()->date_i18n( get_option( 'date_format' ) ) : '',
				'item_id'        => $item_id,
				'product_id'     => $item->get_product_id(),
				'variation_id'   => $item->get_variation_id(),
				'name'           => $item->get_name(),
				'qty'            => $item->get_quantity(),
				'paid'           => $paid,
				'paid_html'      => wc_price( $paid ),
				'max_refundable' => isset( $check['max_refundable'] ) ? (float) $check['max_refundable'] : 0,
				'eligible'       => ! empty( $check['eligible'] ),
				'reason'         => isset( $check['message'] ) ? $check['message'] : '',
			);
		}
	}
	return apply_filters( 'dsr_customer_eligible_items', $out, $user_id );
}

/**
 * Find the customer's most recent eligible purchase of a product
 * (used by the single-product "Request a Refund" button).
 */
function dsr_customer_purchase( $product_id, $user_id = 0 ) {
	$user_id    = $user_id ? absint( $user_id ) : get_current_user_id();
	$product_id = absint( $product_id );
	if ( ! $user_id || ! $product_id || ! function_exists( 'wc_get_orders' ) ) {
		return false;
	}
	$product = function_exists( 'wc_get_product' ) ? wc_get_product( $product_id ) : false;
	$search_ids = array( $product_id );
	if ( $product && $product->is_type( 'variation' ) ) {
		$search_ids[] = $product->get_parent_id();
	}
	$order_ids = wc_get_orders(
		array(
			'customer' => $user_id,
			'limit'    => 20,
			'status'   => array_map( function( $s ) {
				return 'wc-' . $s;
			}, dsr_eligible_statuses() ),
			'return'   => 'ids',
		)
	);
	foreach ( (array) $order_ids as $oid ) {
		$order = wc_get_order( $oid );
		if ( ! $order ) {
			continue;
		}
		foreach ( $order->get_items() as $item_id => $item ) {
			if ( ! is_a( $item, 'WC_Order_Item_Product' ) ) {
				continue;
			}
			$pid = (int) $item->get_product_id();
			$vid = (int) $item->get_variation_id();
			if ( in_array( $pid, $search_ids, true ) || in_array( $vid, $search_ids, true ) ) {
				$check = dsr_check_eligibility( $order->get_id(), $item_id, $user_id );
				if ( ! empty( $check['eligible'] ) ) {
					return array(
						'order_id' => $order->get_id(),
						'item_id'  => $item_id,
						'order'    => $order,
						'item'     => $item,
					);
				}
			}
		}
	}
	return false;
}
