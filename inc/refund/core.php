<?php
/**
 * DigiStore — Refund Request Center: Core (settings, statuses, eligibility, CRUD, audit, attachments)
 *
 * @package DigiStore
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/* ------------------------------------------------------------------ */
/* Module state                                                        */
/* ------------------------------------------------------------------ */

function dsr_is_enabled() {
	return (bool) apply_filters( 'dsr_enabled', (bool) get_theme_mod( 'dsr_enabled', true ) );
}

function dsr_is_staff( $user_id = 0 ) {
	$user_id = $user_id ? absint( $user_id ) : get_current_user_id();
	if ( ! $user_id ) {
		return false;
	}
	if ( user_can( $user_id, 'manage_options' ) || user_can( $user_id, 'manage_woocommerce' ) || user_can( $user_id, 'dsr_manage_refunds' ) ) {
		return true;
	}
	$user = get_userdata( $user_id );
	return $user && (bool) array_intersect( (array) $user->roles, array( 'administrator', 'shop_manager' ) );
}

/* ------------------------------------------------------------------ */
/* Statuses + reasons                                                  */
/* ------------------------------------------------------------------ */

function dsr_statuses() {
	$defaults = array(
		'pending'            => __( 'Pending', 'digistore' ),
		'under_review'       => __( 'Under Review', 'digistore' ),
		'info_requested'     => __( 'Info Requested', 'digistore' ),
		'approved'           => __( 'Approved', 'digistore' ),
		'partially_refunded' => __( 'Partially Refunded', 'digistore' ),
		'refunded'           => __( 'Refunded', 'digistore' ),
		'rejected'           => __( 'Rejected', 'digistore' ),
		'cancelled'          => __( 'Cancelled', 'digistore' ),
	);
	$labels = array();
	foreach ( $defaults as $key => $label ) {
		$custom = trim( (string) get_theme_mod( 'dsr_label_' . $key, '' ) );
		$labels[ $key ] = '' !== $custom ? $custom : $label;
	}
	return apply_filters( 'dsr_statuses', $labels );
}

function dsr_status_label( $status ) {
	$statuses = dsr_statuses();
	return isset( $statuses[ $status ] ) ? $statuses[ $status ] : $status;
}

function dsr_terminal_statuses() {
	return apply_filters( 'dsr_terminal_statuses', array( 'refunded', 'rejected', 'cancelled' ) );
}

function dsr_customer_cancellable() {
	return apply_filters( 'dsr_customer_cancellable', array( 'pending', 'under_review', 'info_requested' ) );
}

function dsr_reasons() {
	$raw = (string) get_theme_mod(
		'dsr_reasons',
		"defective_or_broken:Defective or broken\nnot_as_described:Not as described\ndoes_not_work:Does not work as documented\naccidental_purchase:Accidental purchase\nfound_better:Found a better alternative\nperformance:Performance issues\nsupport_issue:Unresolved support issue\nother:Other"
	);
	$out = array();
	foreach ( preg_split( '/\r?\n/', $raw ) as $line ) {
		$line = trim( $line );
		if ( '' === $line ) {
			continue;
		}
		if ( false !== strpos( $line, ':' ) ) {
			list( $key, $label ) = array_map( 'trim', explode( ':', $line, 2 ) );
		} else {
			$key   = sanitize_key( $line );
			$label = $line;
		}
		if ( '' !== $key && '' !== $label ) {
			$out[ sanitize_key( $key ) ] = $label;
		}
	}
	if ( empty( $out ) ) {
		$out = array( 'other' => __( 'Other', 'digistore' ) );
	}
	return apply_filters( 'dsr_reasons', $out );
}

function dsr_reason_label( $reason ) {
	$reasons = dsr_reasons();
	return isset( $reasons[ $reason ] ) ? $reasons[ $reason ] : $reason;
}

/* ------------------------------------------------------------------ */
/* Settings getters                                                    */
/* ------------------------------------------------------------------ */

function dsr_setting( $key, $default = null ) {
	$defaults = array(
		'window_days'          => 30,
		'min_amount'           => 0,
		'max_amount'           => 0,
		'eligible_statuses'    => array( 'completed', 'processing', 'on-hold' ),
		'excluded_cats'        => array(),
		'allowed_types'        => array(),
		'block_after_download' => false,
		'max_per_order'        => 0,
		'max_per_item'         => 1,
		'allow_rerequest'      => false,
		'allow_partial'        => true,
		'allow_cancel'         => true,
		'attach_max_mb'        => 5,
		'attach_limit'         => 4,
		'support_approval'     => false,
	);
	if ( ! array_key_exists( $key, $defaults ) ) {
		return $default;
	}
	$default = $defaults[ $key ];
	$value   = get_theme_mod( 'dsr_' . $key, $default );

	if ( is_array( $default ) ) {
		if ( is_string( $value ) ) {
			$value = '' === trim( $value ) ? array() : array_filter( array_map( 'trim', explode( ',', $value ) ) );
		}
		return apply_filters( 'dsr_setting_' . $key, (array) $value );
	}
	if ( is_bool( $default ) ) {
		return apply_filters( 'dsr_setting_' . $key, ! empty( $value ) );
	}
	if ( is_int( $default ) ) {
		return apply_filters( 'dsr_setting_' . $key, (float) $value );
	}
	return apply_filters( 'dsr_setting_' . $key, $value );
}

function dsr_eligible_statuses() {
	$statuses = dsr_setting( 'eligible_statuses', array() );
	$statuses = array_map( 'sanitize_key', (array) $statuses );
	$statuses = array_values( array_filter( $statuses ) );
	if ( empty( $statuses ) ) {
		$statuses = array( 'completed', 'processing', 'on-hold' );
	}
	return apply_filters( 'dsr_eligible_statuses', $statuses );
}

/* ------------------------------------------------------------------ */
/* Request numbers                                                     */
/* ------------------------------------------------------------------ */

function dsr_generate_number() {
	global $wpdb;
	$table = dsr_table( 'requests' );
	for ( $i = 0; $i < 20; $i++ ) {
		$number = 'DSR-' . wp_rand( 100000, 999999 );
		$exists = $wpdb->get_var( $wpdb->prepare( "SELECT id FROM $table WHERE number = %s", $number ) );
		if ( ! $exists ) {
			return apply_filters( 'dsr_request_number', $number );
		}
	}
	return apply_filters( 'dsr_request_number', 'DSR-' . time() );
}

/* ------------------------------------------------------------------ */
/* Permissions                                                         */
/* ------------------------------------------------------------------ */

function dsr_can_view( $request, $user_id = 0 ) {
	if ( empty( $request ) || ! is_array( $request ) ) {
		return false;
	}
	$user_id = $user_id ? absint( $user_id ) : get_current_user_id();
	if ( ! $user_id ) {
		return false;
	}
	if ( dsr_is_staff( $user_id ) ) {
		return true;
	}
	return absint( $request['customer_id'] ) === absint( $user_id );
}

/* ------------------------------------------------------------------ */
/* Eligibility                                                         */
/* ------------------------------------------------------------------ */

/**
 * Check whether an order item may be the subject of a new refund request.
 *
 * Never trusts browser data: the order is re-loaded, ownership is verified
 * against $user_id, and every rule is evaluated server-side.
 *
 * @return array {eligible, code, message, order, item, product, paid, max_refundable, ...}
 */
function dsr_check_eligibility( $order_id, $item_id, $user_id = 0 ) {
	$user_id  = $user_id ? absint( $user_id ) : get_current_user_id();
	$order_id = absint( $order_id );
	$item_id  = absint( $item_id );

	$fail = function( $code, $message ) {
		return array(
			'eligible' => false,
			'code'     => $code,
			'message'  => $message,
		);
	};

	if ( ! $user_id ) {
		return $fail( 'login', __( 'Please log in to request a refund.', 'digistore' ) );
	}
	if ( ! function_exists( 'wc_get_order' ) ) {
		return $fail( 'no_wc', __( 'Refunds are unavailable right now.', 'digistore' ) );
	}
	$order = wc_get_order( $order_id );
	if ( ! $order ) {
		return $fail( 'no_order', __( 'Order not found.', 'digistore' ) );
	}
	if ( absint( $order->get_user_id() ) !== absint( $user_id ) && ! dsr_is_staff( $user_id ) ) {
		return $fail( 'ownership', __( 'This order does not belong to your account.', 'digistore' ) );
	}
	$item = $order->get_item( $item_id );
	if ( ! $item || ! is_a( $item, 'WC_Order_Item_Product' ) ) {
		return $fail( 'no_item', __( 'Order item not found.', 'digistore' ) );
	}

	// Order status rule.
	$status   = $order->get_status();
	$eligible = dsr_eligible_statuses();
	if ( ! in_array( $status, $eligible, true ) ) {
		return $fail(
			'status',
			sprintf(
				/* translators: 1: order status name, 2: eligible list */
				__( 'Orders with status "%1$s" are not eligible for a refund. Eligible: %2$s.', 'digistore' ),
				wc_get_order_status_name( $status ),
				implode( ', ', array_map( 'wc_get_order_status_name', $eligible ) )
			)
		);
	}

	// Refund window rule.
	$window = (int) dsr_setting( 'window_days', 30 );
	if ( $window > 0 ) {
		$created = $order->get_date_created();
		$ts      = $created ? $created->getTimestamp() : 0;
		if ( $ts && ( time() - $ts ) > $window * DAY_IN_SECONDS ) {
			return $fail(
				'window',
				sprintf(
					/* translators: %d: number of days */
					__( 'The %d-day refund window for this order has expired.', 'digistore' ),
					$window
				)
			);
		}
	}

	// Product rules.
	$product = $item->get_product();
	if ( ! $product ) {
		return $fail( 'no_product', __( 'The product for this item no longer exists.', 'digistore' ) );
	}
	$allowed_types = array_filter( array_map( 'sanitize_key', (array) dsr_setting( 'allowed_types', array() ) ) );
	if ( ! empty( $allowed_types ) ) {
		$types   = $product->is_type( 'variation' ) ? array( 'variation', 'variable' ) : array( $product->get_type() );
		$matched = false;
		foreach ( $types as $t ) {
			if ( in_array( $t, $allowed_types, true ) ) {
				$matched = true;
				break;
			}
		}
		if ( ! $matched ) {
			return $fail( 'type', sprintf( __( 'Products of type "%s" are not eligible for a refund.', 'digistore' ), $product->get_type() ) );
		}
	}
	$excluded = array_filter( array_map( 'absint', (array) dsr_setting( 'excluded_cats', array() ) ) );
	if ( ! empty( $excluded ) ) {
		$pid    = $product->is_type( 'variation' ) ? $product->get_parent_id() : $product->get_id();
		$terms  = wc_get_product_term_ids( $pid, 'product_cat' );
		if ( array_intersect( array_map( 'absint', (array) $terms ), $excluded ) ) {
			return $fail( 'category', __( 'This product belongs to a category excluded from refunds.', 'digistore' ) );
		}
	}

	// Download rule.
	if ( dsr_setting( 'block_after_download', false ) && $product->is_downloadable() && dsr_customer_downloaded( $order, $item, $user_id ) ) {
		return $fail( 'downloaded', __( 'This digital item has already been downloaded, so it can no longer be refunded.', 'digistore' ) );
	}

	// Paid + remaining refundable (from the real WC order, never the browser).
	$paid = dsr_item_paid_amount( $order, $item );
	$max  = dsr_item_max_refundable( $order, $item );
	if ( $max <= 0 ) {
		return $fail( 'already_refunded', __( 'This item has already been fully refunded.', 'digistore' ) );
	}

	// Duplicate / quota rules.
	global $wpdb;
	$table = dsr_table( 'requests' );
	$open_statuses = array( 'pending', 'under_review', 'info_requested', 'approved' );
	$ph            = implode( ',', array_fill( 0, count( $open_statuses ), '%s' ) );
	$open_item     = (int) $wpdb->get_var(
		$wpdb->prepare(
			"SELECT COUNT(*) FROM $table WHERE order_item_id = %d AND status IN ($ph)",
			array_merge( array( $item_id ), $open_statuses )
		)
	);
	if ( $open_item > 0 ) {
		return $fail( 'duplicate', __( 'There is already an open refund request for this item.', 'digistore' ) );
	}
	$max_per_item = (int) dsr_setting( 'max_per_item', 1 );
	if ( $max_per_item > 0 ) {
		$total_item = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM $table WHERE order_item_id = %d AND status != %s", $item_id, 'cancelled' ) );
		if ( $total_item >= $max_per_item ) {
			return $fail( 'quota_item', __( 'The maximum number of refund requests for this item has been reached.', 'digistore' ) );
		}
	}
	$max_per_order = (int) dsr_setting( 'max_per_order', 0 );
	if ( $max_per_order > 0 ) {
		$total_order = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM $table WHERE order_id = %d AND status != %s", $order_id, 'cancelled' ) );
		if ( $total_order >= $max_per_order ) {
			return $fail( 'quota_order', __( 'The maximum number of refund requests for this order has been reached.', 'digistore' ) );
		}
	}
	if ( ! dsr_setting( 'allow_rerequest', false ) ) {
		$refunded_before = (int) $wpdb->get_var(
			$wpdb->prepare( "SELECT COUNT(*) FROM $table WHERE order_item_id = %d AND status IN (%s,%s)", $item_id, 'partially_refunded', 'refunded' )
		);
		if ( $refunded_before > 0 ) {
			return $fail( 'rerequest', __( 'This item was already refunded and cannot be requested again.', 'digistore' ) );
		}
	}

	// Amount floor/ceiling hint.
	$min = (float) dsr_setting( 'min_amount', 0 );
	$max_cfg = (float) dsr_setting( 'max_amount', 0 );
	if ( $min > 0 && $max < $min ) {
		return $fail( 'min_amount', sprintf( __( 'The remaining refundable amount (%s) is below the minimum refund of %s.', 'digistore' ), dsr_plain_price( $max ), dsr_plain_price( $min ) ) );
	}

	return array(
		'eligible'       => true,
		'code'           => 'ok',
		'message'        => __( 'Eligible for a refund.', 'digistore' ),
		'order'          => $order,
		'item'           => $item,
		'product'        => $product,
		'paid'           => $paid,
		'max_refundable' => min( $max, $max_cfg > 0 ? $max_cfg : $max ),
	);
}

/**
 * Plain-text formatted price safe for emails, WP_Error messages, confirm dialogs and esc_html().
 */
function dsr_plain_price( $amount ) {
	if ( function_exists( 'wc_price' ) ) {
		return html_entity_decode( wp_strip_all_tags( wc_price( (float) $amount ) ), ENT_QUOTES, 'UTF-8' );
	}
	return function_exists( 'digistore_format_price' ) ? digistore_format_price( $amount ) : number_format( (float) $amount, 2 );
}

/**
 * Line total incl. tax for an order item.
 */
function dsr_item_paid_amount( $order, $item ) {
	$total = (float) $item->get_total() + (float) $item->get_total_tax();
	return apply_filters( 'dsr_item_paid_amount', round( $total, wc_get_price_decimals() ), $order, $item );
}

/**
 * Remaining refundable amount for an order item (paid minus already refunded).
 *
 * WC stores line-total refunds and tax refunds separately, so both are
 * subtracted. The result is additionally capped by the order-level
 * remaining balance (protects against amount-only refunds made elsewhere).
 */
function dsr_item_max_refundable( $order, $item ) {
	$paid = dsr_item_paid_amount( $order, $item );
	$line_refunded = 0;
	$tax_refunded  = 0;
	if ( method_exists( $order, 'get_total_refunded_for_item' ) ) {
		$line_refunded = abs( (float) $order->get_total_refunded_for_item( $item->get_id() ) );
	}
	if ( method_exists( $order, 'get_tax_refunded_for_item' ) ) {
		$taxes = $item->get_taxes();
		$rates = isset( $taxes['total'] ) && is_array( $taxes['total'] ) ? $taxes['total'] : array();
		foreach ( $rates as $rate_id => $tax_total ) {
			$tax_refunded += abs( (float) $order->get_tax_refunded_for_item( $item->get_id(), $rate_id ) );
		}
	}
	$remaining = round( $paid - $line_refunded - $tax_refunded, wc_get_price_decimals() );
	if ( method_exists( $order, 'get_total' ) && method_exists( $order, 'get_total_refunded' ) ) {
		$order_remaining = round( (float) $order->get_total() - abs( (float) $order->get_total_refunded() ), wc_get_price_decimals() );
		$remaining       = min( $remaining, max( 0, $order_remaining ) );
	}
	return apply_filters( 'dsr_item_max_refundable', max( 0, $remaining ), $order, $item );
}

/**
 * Has the customer actually downloaded this item? (real wc_download_log rows)
 */
function dsr_customer_downloaded( $order, $item, $user_id ) {
	global $wpdb;
	$log = $wpdb->prefix . 'wc_download_log';
	$table_exists = $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $log ) );
	if ( $log !== $table_exists && $table_exists !== $log ) {
		return false;
	}
	$count = (int) $wpdb->get_var(
		$wpdb->prepare(
			"SELECT COUNT(*) FROM $log WHERE order_id = %d AND product_id = %d",
			$order->get_id(),
			$item->get_product_id()
		)
	);
	return apply_filters( 'dsr_customer_downloaded', $count > 0, $order, $item, $user_id );
}

/* ------------------------------------------------------------------ */
/* CRUD                                                                */
/* ------------------------------------------------------------------ */

function dsr_create_request( array $args ) {
	global $wpdb;

	$user_id = absint( $args['customer_id'] ?? get_current_user_id() );
	$order_id = absint( $args['order_id'] ?? 0 );
	$item_id = absint( $args['order_item_id'] ?? 0 );

	$check = dsr_check_eligibility( $order_id, $item_id, $user_id );
	if ( ! $check['eligible'] ) {
		return new WP_Error( 'not_eligible', $check['message'] );
	}

	$order   = $check['order'];
	$item    = $check['item'];
	$product = $check['product'];

	$reasons = dsr_reasons();
	$reason  = sanitize_key( $args['reason'] ?? '' );
	if ( ! isset( $reasons[ $reason ] ) ) {
		return new WP_Error( 'bad_reason', __( 'Please select a valid refund reason.', 'digistore' ) );
	}
	$description = sanitize_textarea_field( $args['description'] ?? '' );
	if ( '' === trim( $description ) && get_theme_mod( 'dsr_require_description', true ) ) {
		return new WP_Error( 'bad_description', __( 'Please describe the reason for your refund request.', 'digistore' ) );
	}
	if ( mb_strlen( $description ) > 5000 ) {
		return new WP_Error( 'bad_description', __( 'Description is too long (max 5000 characters).', 'digistore' ) );
	}

	$max = (float) $check['max_refundable'];
	$requested = isset( $args['requested_amount'] ) ? round( (float) $args['requested_amount'], wc_get_price_decimals() ) : $max;
	if ( $requested <= 0 || $requested - $max > 0.0001 ) {
		return new WP_Error( 'bad_amount', sprintf( __( 'Requested amount must be between %s and %s.', 'digistore' ), dsr_plain_price( 0.01 ), dsr_plain_price( $max ) ) );
	}
	$min = (float) dsr_setting( 'min_amount', 0 );
	if ( $min > 0 && $requested < $min ) {
		return new WP_Error( 'bad_amount', sprintf( __( 'The minimum refund amount is %s.', 'digistore' ), dsr_plain_price( $min ) ) );
	}

	$product_id   = $item->get_product_id();
	$variation_id = $item->get_variation_id();
	$qty          = $item->get_quantity();
	$paid         = (float) $check['paid'];

	$now = current_time( 'mysql' );
	$data = array(
		'number'           => dsr_generate_number(),
		'customer_id'      => $user_id,
		'order_id'         => $order->get_id(),
		'order_item_id'    => $item->get_id(),
		'product_id'       => $product_id,
		'variation_id'     => $variation_id,
		'quantity'         => $qty ? absint( $qty ) : 1,
		'paid_amount'      => $paid,
		'requested_amount' => $requested,
		'approved_amount'  => 0,
		'refunded_amount'  => 0,
		'wc_refund_id'     => 0,
		'reason'           => $reason,
		'description'      => $description,
		'status'           => 'pending',
		'request_date'     => $now,
		'processing_date'  => null,
		'completed_date'   => null,
		'staff_id'         => 0,
		'staff_response'   => '',
		'ticket_id'        => absint( $args['ticket_id'] ?? 0 ),
		'is_partial'       => $requested < ( $paid - 0.0001 ) ? 1 : 0,
		'ip_address'       => isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( (string) $_SERVER['REMOTE_ADDR'] ) ) : '',
	);
	unset( $product ); // silence unused-var; product validated via $check.

	if ( ! $wpdb->insert( dsr_table( 'requests' ), $data ) ) {
		return new WP_Error( 'db_error', __( 'Could not save the refund request.', 'digistore' ) );
	}
	$request_id = (int) $wpdb->insert_id;

	$files = $args['files'] ?? array();
	if ( $files ) {
		dsr_attach_files( $request_id, $files, $user_id );
	}

	dsr_audit( $request_id, 'created', '', 'pending', 0, '', $user_id, 'customer' );

	if ( ! isset( $args['notify'] ) || $args['notify'] ) {
		dsr_notify( $request_id, 'submitted' );
	}

	do_action( 'dsr_request_created', $request_id, $args );
	return $request_id;
}

function dsr_get_request( $request_id, $user_id = 0 ) {
	global $wpdb;
	$request_id = absint( $request_id );
	if ( ! $request_id ) {
		return false;
	}
	$row = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . dsr_table( 'requests' ) . ' WHERE id = %d', $request_id ), ARRAY_A );
	if ( ! $row ) {
		return false;
	}
	if ( $user_id && ! dsr_can_view( $row, $user_id ) ) {
		return false;
	}
	$row['attachments'] = dsr_get_attachments( $request_id );
	$row['timeline']    = dsr_get_timeline( $request_id );
	return $row;
}

function dsr_get_by_number( $number, $user_id = 0 ) {
	global $wpdb;
	$row = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . dsr_table( 'requests' ) . ' WHERE number = %s', sanitize_text_field( $number ) ), ARRAY_A );
	if ( ! $row ) {
		return false;
	}
	if ( $user_id && ! dsr_can_view( $row, $user_id ) ) {
		return false;
	}
	$row['attachments'] = dsr_get_attachments( absint( $row['id'] ) );
	$row['timeline']    = dsr_get_timeline( absint( $row['id'] ) );
	return $row;
}

function dsr_list( array $args = array() ) {
	global $wpdb;
	$viewer_id = absint( $args['viewer_id'] ?? get_current_user_id() );
	$is_staff  = $viewer_id && dsr_is_staff( $viewer_id );

	$page     = max( 1, (int) ( $args['page'] ?? 1 ) );
	$per_page = min( 100, max( 1, (int) ( $args['per_page'] ?? 20 ) ) );
	$offset   = ( $page - 1 ) * $per_page;

	$where  = array( '1=1' );
	$params = array();

	if ( ! empty( $args['customer_id'] ) ) {
		$where[]  = 'customer_id = %d';
		$params[] = absint( $args['customer_id'] );
	} elseif ( ! $is_staff ) {
		$where[]  = 'customer_id = %d';
		$params[] = $viewer_id;
	}
	if ( ! empty( $args['status'] ) ) {
		$where[]  = 'status = %s';
		$params[] = sanitize_key( $args['status'] );
	}
	if ( ! empty( $args['order_id'] ) ) {
		$where[]  = 'order_id = %d';
		$params[] = absint( $args['order_id'] );
	}
	if ( ! empty( $args['product_id'] ) ) {
		$where[]  = '(product_id = %d OR variation_id = %d)';
		$params[] = absint( $args['product_id'] );
		$params[] = absint( $args['product_id'] );
	}
	if ( ! empty( $args['search'] ) ) {
		$where[]  = '(number LIKE %s OR CAST(order_id AS CHAR) LIKE %s)';
		$like     = '%' . $wpdb->esc_like( sanitize_text_field( $args['search'] ) ) . '%';
		$params[] = $like;
		$params[] = $like;
	}
	if ( ! empty( $args['date_from'] ) ) {
		$where[]  = 'request_date >= %s';
		$params[] = sanitize_text_field( $args['date_from'] ) . ' 00:00:00';
	}
	if ( ! empty( $args['date_to'] ) ) {
		$where[]  = 'request_date <= %s';
		$params[] = sanitize_text_field( $args['date_to'] ) . ' 23:59:59';
	}

	$where_sql = implode( ' AND ', $where );
	$table     = dsr_table( 'requests' );
	$count_sql = "SELECT COUNT(*) FROM $table WHERE $where_sql";
	$list_sql  = "SELECT * FROM $table WHERE $where_sql ORDER BY request_date DESC, id DESC LIMIT %d OFFSET %d";

	if ( $params ) {
		$total = (int) $wpdb->get_var( $wpdb->prepare( $count_sql, $params ) );
		$rows  = $wpdb->get_results( $wpdb->prepare( $list_sql, array_merge( $params, array( $per_page, $offset ) ) ), ARRAY_A );
	} else {
		$total = (int) $wpdb->get_var( $count_sql );
		$rows  = $wpdb->get_results( $wpdb->prepare( $list_sql, array( $per_page, $offset ) ), ARRAY_A );
	}

	return array(
		'requests' => $rows ? $rows : array(),
		'total'    => $total,
		'page'     => $page,
		'pages'    => max( 1, (int) ceil( $total / $per_page ) ),
		'per_page' => $per_page,
	);
}

/**
 * Change status (staff-only, except customer cancel).
 */
function dsr_set_status( $request_id, $new_status, $actor_id = 0, $note = '' ) {
	global $wpdb;
	$request_id = absint( $request_id );
	$actor_id   = $actor_id ? absint( $actor_id ) : get_current_user_id();
	$new_status = sanitize_key( $new_status );

	$row = dsr_get_request( $request_id );
	if ( ! $row ) {
		return new WP_Error( 'not_found', __( 'Refund request not found.', 'digistore' ) );
	}
	$statuses = dsr_statuses();
	if ( ! isset( $statuses[ $new_status ] ) ) {
		return new WP_Error( 'bad_status', __( 'Invalid status.', 'digistore' ) );
	}
	$is_staff = dsr_is_staff( $actor_id );
	if ( ! $is_staff ) {
		if ( absint( $row['customer_id'] ) !== absint( $actor_id ) ) {
			return new WP_Error( 'forbidden', __( 'You cannot update this request.', 'digistore' ) );
		}
		if ( 'cancelled' !== $new_status || ! in_array( $row['status'], dsr_customer_cancellable(), true ) || ! dsr_setting( 'allow_cancel', true ) ) {
			return new WP_Error( 'forbidden', __( 'This request can no longer be cancelled.', 'digistore' ) );
		}
	}
	$old = $row['status'];
	if ( $old === $new_status ) {
		return dsr_get_request( $request_id );
	}
	// Guard: terminal states are final (except staff reopening to under_review).
	if ( in_array( $old, dsr_terminal_statuses(), true ) && ! ( $is_staff && 'under_review' === $new_status ) ) {
		return new WP_Error( 'locked', __( 'This request is closed and cannot be changed.', 'digistore' ) );
	}
	// Guard: already-refunded money states cannot move backwards into editable states.
	if ( in_array( $old, array( 'refunded', 'partially_refunded' ), true ) && in_array( $new_status, array( 'pending', 'under_review', 'approved', 'info_requested' ), true ) ) {
		return new WP_Error( 'locked', __( 'Money has already been refunded for this request.', 'digistore' ) );
	}

	$update = array( 'status' => $new_status );
	if ( $is_staff ) {
		$update['staff_id'] = $actor_id;
	}
	$now = current_time( 'mysql' );
	if ( in_array( $new_status, array( 'under_review', 'info_requested', 'approved' ), true ) && empty( $row['processing_date'] ) ) {
		$update['processing_date'] = $now;
	}
	if ( in_array( $new_status, dsr_terminal_statuses(), true ) ) {
		$update['completed_date'] = $now;
	}
	$note = sanitize_textarea_field( $note );
	if ( $is_staff && '' !== $note && in_array( $new_status, array( 'rejected', 'cancelled', 'info_requested' ), true ) ) {
		$update['staff_response'] = $note;
	}
	$wpdb->update( dsr_table( 'requests' ), $update, array( 'id' => $request_id ) );

	dsr_audit( $request_id, 'status_changed', $old, $new_status, (float) $row['approved_amount'], $note, $actor_id, $is_staff ? 'staff' : 'customer' );

	dsr_notify( $request_id, $new_status );

	do_action( 'dsr_status_changed', $request_id, $old, $new_status, $actor_id );
	return dsr_get_request( $request_id );
}

/**
 * Staff: set approved amount + approved/partial decision (no money moved yet).
 */
function dsr_approve( $request_id, $amount, $actor_id = 0, $response = '' ) {
	global $wpdb;
	$request_id = absint( $request_id );
	$actor_id   = $actor_id ? absint( $actor_id ) : get_current_user_id();
	if ( ! dsr_is_staff( $actor_id ) ) {
		return new WP_Error( 'forbidden', __( 'Insufficient permissions.', 'digistore' ) );
	}
	$row = dsr_get_request( $request_id );
	if ( ! $row ) {
		return new WP_Error( 'not_found', __( 'Refund request not found.', 'digistore' ) );
	}
	if ( in_array( $row['status'], dsr_terminal_statuses(), true ) || in_array( $row['status'], array( 'refunded', 'partially_refunded' ), true ) ) {
		return new WP_Error( 'locked', __( 'This request is already closed.', 'digistore' ) );
	}
	if ( (int) $row['wc_refund_id'] > 0 ) {
		return new WP_Error( 'locked', __( 'A WooCommerce refund already exists for this request.', 'digistore' ) );
	}
	if ( ! function_exists( 'wc_get_order' ) ) {
		return new WP_Error( 'no_wc', __( 'WooCommerce is unavailable.', 'digistore' ) );
	}
	$order = wc_get_order( absint( $row['order_id'] ) );
	if ( ! $order ) {
		return new WP_Error( 'no_order', __( 'The linked order no longer exists.', 'digistore' ) );
	}
	$item = $order->get_item( absint( $row['order_item_id'] ) );
	if ( ! $item ) {
		return new WP_Error( 'no_item', __( 'The linked order item no longer exists.', 'digistore' ) );
	}
	$max = dsr_item_max_refundable( $order, $item );
	$amount = round( (float) $amount, wc_get_price_decimals() );
	if ( $amount <= 0 || $amount - $max > 0.0001 ) {
		return new WP_Error( 'bad_amount', sprintf( __( 'Amount must be between %s and %s (max refundable).', 'digistore' ), dsr_plain_price( 0.01 ), dsr_plain_price( $max ) ) );
	}
	if ( ! dsr_setting( 'allow_partial', true ) && $amount < ( (float) $row['requested_amount'] - 0.0001 ) ) {
		return new WP_Error( 'no_partial', __( 'Partial refunds are disabled. Approve the full requested amount or reject.', 'digistore' ) );
	}

	$is_partial = $amount < ( $max - 0.0001 ) || $amount < ( (float) $row['requested_amount'] - 0.0001 ) ? 1 : 0;
	$old = $row['status'];
	$wpdb->update(
		dsr_table( 'requests' ),
		array(
			'approved_amount' => $amount,
			'is_partial'      => $is_partial,
			'status'          => 'approved',
			'staff_id'        => $actor_id,
			'staff_response'  => sanitize_textarea_field( $response ),
			'processing_date' => $row['processing_date'] ? $row['processing_date'] : current_time( 'mysql' ),
		),
		array( 'id' => $request_id )
	);
	dsr_audit( $request_id, $is_partial ? 'partial_approved' : 'approved', $old, 'approved', $amount, $response, $actor_id, 'staff' );
	dsr_notify( $request_id, $is_partial ? 'partial_approved' : 'approved' );
	do_action( 'dsr_request_approved', $request_id, $amount, $actor_id );
	return dsr_get_request( $request_id );
}

/**
 * Staff: add an internal note (stored in audit, hidden from customers).
 */
function dsr_add_note( $request_id, $note, $actor_id = 0 ) {
	$actor_id = $actor_id ? absint( $actor_id ) : get_current_user_id();
	if ( ! dsr_is_staff( $actor_id ) ) {
		return new WP_Error( 'forbidden', __( 'Insufficient permissions.', 'digistore' ) );
	}
	$row = dsr_get_request( $request_id );
	if ( ! $row ) {
		return new WP_Error( 'not_found', __( 'Refund request not found.', 'digistore' ) );
	}
	$note = sanitize_textarea_field( $note );
	if ( '' === $note ) {
		return new WP_Error( 'empty', __( 'Note is empty.', 'digistore' ) );
	}
	dsr_audit( absint( $request_id ), 'internal_note', $row['status'], $row['status'], 0, $note, $actor_id, 'staff' );
	do_action( 'dsr_note_added', $request_id, $actor_id );
	return true;
}

/**
 * Staff: customer-facing response without changing status.
 */
function dsr_respond( $request_id, $response, $actor_id = 0 ) {
	global $wpdb;
	$actor_id = $actor_id ? absint( $actor_id ) : get_current_user_id();
	if ( ! dsr_is_staff( $actor_id ) ) {
		return new WP_Error( 'forbidden', __( 'Insufficient permissions.', 'digistore' ) );
	}
	$row = dsr_get_request( $request_id );
	if ( ! $row ) {
		return new WP_Error( 'not_found', __( 'Refund request not found.', 'digistore' ) );
	}
	$response = sanitize_textarea_field( $response );
	if ( '' === $response ) {
		return new WP_Error( 'empty', __( 'Response is empty.', 'digistore' ) );
	}
	$wpdb->update( dsr_table( 'requests' ), array( 'staff_response' => $response, 'staff_id' => $actor_id ), array( 'id' => absint( $request_id ) ) );
	dsr_audit( absint( $request_id ), 'responded', $row['status'], $row['status'], 0, $response, $actor_id, 'staff' );
	dsr_notify( absint( $request_id ), 'responded' );
	return dsr_get_request( $request_id );
}

/* ------------------------------------------------------------------ */
/* Audit trail (append-only)                                           */
/* ------------------------------------------------------------------ */

function dsr_audit( $request_id, $action, $old_status, $new_status, $amount = 0, $note = '', $actor_id = 0, $actor_role = '' ) {
	global $wpdb;
	$actor_id = $actor_id ? absint( $actor_id ) : get_current_user_id();
	if ( '' === $actor_role ) {
		$actor_role = dsr_is_staff( $actor_id ) ? 'staff' : 'customer';
	}
	if ( 'system' !== $actor_role && ! in_array( $actor_role, array( 'staff', 'customer' ), true ) ) {
		$actor_role = 'customer';
	}
	$wpdb->insert(
		dsr_table( 'audit' ),
		array(
			'request_id' => absint( $request_id ),
			'actor_id'   => $actor_id,
			'actor_role' => $actor_role,
			'action'     => sanitize_key( $action ),
			'old_status' => sanitize_key( (string) $old_status ),
			'new_status' => sanitize_key( (string) $new_status ),
			'amount'     => round( (float) $amount, 4 ),
			'note'       => sanitize_textarea_field( (string) $note ),
			'created_at' => current_time( 'mysql' ),
		)
	);
	return (int) $wpdb->insert_id;
}

function dsr_get_timeline( $request_id ) {
	global $wpdb;
	$rows = $wpdb->get_results(
		$wpdb->prepare( 'SELECT * FROM ' . dsr_table( 'audit' ) . ' WHERE request_id = %d ORDER BY created_at ASC, id ASC', absint( $request_id ) ),
		ARRAY_A
	);
	return $rows ? $rows : array();
}

function dsr_audit_label( $action ) {
	$labels = array(
		'created'        => __( 'Request created', 'digistore' ),
		'status_changed' => __( 'Status changed', 'digistore' ),
		'approved'       => __( 'Full refund approved', 'digistore' ),
		'partial_approved' => __( 'Partial refund approved', 'digistore' ),
		'refund_processed' => __( 'Refund processed', 'digistore' ),
		'internal_note'  => __( 'Internal note', 'digistore' ),
		'responded'      => __( 'Staff responded', 'digistore' ),
		'notified'       => __( 'Customer notified', 'digistore' ),
		'ticket_linked'  => __( 'Support ticket linked', 'digistore' ),
		'refunded_sync'  => __( 'Refund synced from order', 'digistore' ),
	);
	return $labels[ $action ] ?? ucwords( str_replace( '_', ' ', $action ) );
}

/* ------------------------------------------------------------------ */
/* Attachments (private storage, validated)                            */
/* ------------------------------------------------------------------ */

function dsr_attach_max_bytes() {
	return (int) apply_filters( 'dsr_attach_max_bytes', max( 1, (int) dsr_setting( 'attach_max_mb', 5 ) ) * MB_IN_BYTES );
}

function dsr_attach_allowed_ext() {
	return apply_filters( 'dsr_attach_allowed_ext', array( 'jpg', 'jpeg', 'png', 'gif', 'webp', 'pdf', 'txt', 'zip' ) );
}

function dsr_upload_dir() {
	$uploads = wp_upload_dir();
	$dir     = trailingslashit( $uploads['basedir'] ) . 'digistore-refunds';
	if ( ! file_exists( $dir ) ) {
		wp_mkdir_p( $dir );
	}
	$htaccess = $dir . '/.htaccess';
	$ht_rules = "<IfModule mod_authz_core.c>\nRequire all denied\n</IfModule>\n<IfModule !mod_authz_core.c>\nOrder allow,deny\nDeny from all\n</IfModule>\n";
	if ( ! file_exists( $htaccess ) || false === strpos( (string) @file_get_contents( $htaccess ), 'Require all denied' ) ) {
		@file_put_contents( $htaccess, $ht_rules );
	}
	$index = $dir . '/index.php';
	if ( ! file_exists( $index ) ) {
		@file_put_contents( $index, "<?php\n// Silence is golden.\n" );
	}
	return $dir;
}

function dsr_normalize_uploads( $group ) {
	$files = array();
	if ( ! is_array( $group ) || empty( $group['name'] ) ) {
		return $files;
	}
	if ( is_array( $group['name'] ) ) {
		foreach ( $group['name'] as $i => $name ) {
			$files[] = array(
				'name'     => $name,
				'type'     => $group['type'][ $i ] ?? '',
				'tmp_name' => $group['tmp_name'][ $i ] ?? '',
				'size'     => (int) ( $group['size'][ $i ] ?? 0 ),
				'error'    => (int) ( $group['error'][ $i ] ?? UPLOAD_ERR_NO_FILE ),
			);
		}
	} elseif ( ! empty( $group['tmp_name'] ) ) {
		$files[] = array(
			'name'     => $group['name'] ?? '',
			'type'     => $group['type'] ?? '',
			'tmp_name' => $group['tmp_name'],
			'size'     => (int) ( $group['size'] ?? 0 ),
			'error'    => (int) ( $group['error'] ?? UPLOAD_ERR_OK ),
		);
	}
	return $files;
}

function dsr_attach_files( $request_id, array $files, $uploader_id = 0 ) {
	global $wpdb;
	$request_id = absint( $request_id );
	if ( ! $request_id ) {
		return 0;
	}
	$limit = max( 1, (int) dsr_setting( 'attach_limit', 4 ) );
	$existing = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM ' . dsr_table( 'attachments' ) . ' WHERE request_id = %d', $request_id ) );
	$max     = dsr_attach_max_bytes();
	$allowed = dsr_attach_allowed_ext();
	$dir     = dsr_upload_dir();
	$attached = 0;

	$all_mimes     = wp_get_mime_types();
	$allowed_mimes = array();
	foreach ( $all_mimes as $exts => $mime ) {
		foreach ( explode( '|', $exts ) as $e ) {
			if ( in_array( strtolower( $e ), $allowed, true ) ) {
				$allowed_mimes[ $exts ] = $mime;
				break;
			}
		}
	}

	foreach ( $files as $file ) {
		if ( $existing + $attached >= $limit ) {
			break;
		}
		if ( ! is_array( $file ) || empty( $file['tmp_name'] ) || ! is_uploaded_file( $file['tmp_name'] ) ) {
			continue;
		}
		if ( isset( $file['error'] ) && UPLOAD_ERR_OK !== (int) $file['error'] ) {
			continue;
		}
		$size = (int) ( $file['size'] ?? 0 );
		if ( $size <= 0 || $size > $max ) {
			continue;
		}
		$original = sanitize_file_name( $file['name'] ?? '' );
		// Reject double extensions / executables.
		if ( '' === $original || preg_match( '/\.(php\d*|phtml|phar|exe|sh|bat|cmd|js|mjs|html?|svg|xml|htaccess)\b/i', $original ) ) {
			continue;
		}
		$check = wp_check_filetype_and_ext( $file['tmp_name'], $original, $allowed_mimes );
		$ext   = strtolower( (string) ( $check['ext'] ?? '' ) );
		$mime  = (string) ( $check['type'] ?? '' );
		if ( '' === $ext || '' === $mime || ! in_array( $ext, $allowed, true ) ) {
			continue;
		}
		try {
			$rand = bin2hex( random_bytes( 10 ) );
		} catch ( Exception $e ) {
			$rand = wp_generate_password( 20, false, false );
		}
		$stored = sprintf( 'dsr-%d-%s.%s', $request_id, $rand, $ext );
		$dest   = $dir . '/' . $stored;
		if ( ! move_uploaded_file( $file['tmp_name'], $dest ) ) {
			continue;
		}
		@chmod( $dest, 0600 );
		$ok = $wpdb->insert(
			dsr_table( 'attachments' ),
			array(
				'request_id'  => $request_id,
				'file_name'   => $original,
				'file_path'   => $dest,
				'mime_type'   => $mime,
				'file_size'   => $size,
				'uploaded_by' => absint( $uploader_id ),
				'created_at'  => current_time( 'mysql' ),
			)
		);
		if ( $ok ) {
			$attached++;
		} else {
			@unlink( $dest );
		}
	}
	return $attached;
}

function dsr_get_attachments( $request_id ) {
	global $wpdb;
	$rows = $wpdb->get_results(
		$wpdb->prepare( 'SELECT id, request_id, file_name, mime_type, file_size, uploaded_by, created_at FROM ' . dsr_table( 'attachments' ) . ' WHERE request_id = %d ORDER BY id ASC', absint( $request_id ) ),
		ARRAY_A
	);
	return $rows ? $rows : array();
}

function dsr_get_attachment_file( $attachment_id, $user_id = 0 ) {
	global $wpdb;
	$row = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . dsr_table( 'attachments' ) . ' WHERE id = %d', absint( $attachment_id ) ), ARRAY_A );
	if ( ! $row ) {
		return false;
	}
	$request = dsr_get_request( absint( $row['request_id'] ) );
	if ( ! $request || ! dsr_can_view( $request, $user_id ? absint( $user_id ) : get_current_user_id() ) ) {
		return false;
	}
	if ( empty( $row['file_path'] ) || ! is_file( $row['file_path'] ) ) {
		return false;
	}
	return $row;
}

/* ------------------------------------------------------------------ */
/* URLs + stats                                                        */
/* ------------------------------------------------------------------ */

function dsr_myaccount_base() {
	if ( function_exists( 'wc_get_page_permalink' ) ) {
		return wc_get_page_permalink( 'myaccount' );
	}
	return home_url( '/my-account/' );
}

function dsr_account_url( array $args = array() ) {
	return add_query_arg( array_merge( array( 'acc' => 'refunds' ), $args ), dsr_myaccount_base() );
}

function dsr_new_request_url( $order_id = 0, $item_id = 0 ) {
	$args = array( 'new' => 1 );
	if ( $order_id ) {
		$args['order_id'] = absint( $order_id );
	}
	if ( $item_id ) {
		$args['item_id'] = absint( $item_id );
	}
	return dsr_account_url( $args );
}

function dsr_open_count( $user_id ) {
	global $wpdb;
	$user_id = absint( $user_id );
	if ( ! $user_id ) {
		return 0;
	}
	return (int) $wpdb->get_var(
		$wpdb->prepare(
			'SELECT COUNT(*) FROM ' . dsr_table( 'requests' ) . ' WHERE customer_id = %d AND status IN (%s,%s,%s)',
			$user_id,
			'pending',
			'under_review',
			'info_requested'
		)
	);
}

function dsr_stats() {
	global $wpdb;
	$table = dsr_table( 'requests' );
	$rows  = $wpdb->get_results( "SELECT status, COUNT(*) c, COALESCE(SUM(refunded_amount),0) s FROM $table GROUP BY status", ARRAY_A );
	$stats = array( 'total' => 0, 'open' => 0, 'refunded_total' => 0, 'by_status' => array() );
	foreach ( (array) $rows as $r ) {
		$stats['by_status'][ $r['status'] ] = (int) $r['c'];
		$stats['total'] += (int) $r['c'];
		if ( in_array( $r['status'], array( 'refunded', 'partially_refunded' ), true ) ) {
			$stats['refunded_total'] += (float) $r['s'];
		}
	}
	$stats['open'] = ( $stats['by_status']['pending'] ?? 0 ) + ( $stats['by_status']['under_review'] ?? 0 ) + ( $stats['by_status']['info_requested'] ?? 0 ) + ( $stats['by_status']['approved'] ?? 0 );
	return $stats;
}

/**
 * All refund requests for an order (owner-checked by caller context).
 */
function dsr_for_order( $order_id, $user_id = 0 ) {
	$result = dsr_list(
		array(
			'viewer_id'  => $user_id ? absint( $user_id ) : get_current_user_id(),
			'customer_id' => 0,
			'order_id'   => absint( $order_id ),
			'page'       => 1,
			'per_page'   => 50,
		)
	);
	return $result['requests'];
}
