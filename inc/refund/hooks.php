<?php
/**
 * DigiStore — Refund Request Center: integrations
 *
 * - My Account → Refund Requests entry (rendered via digistore_refund_render)
 * - "Request a Refund" on order details (view-order) + per-item buttons
 * - "Request a Refund" on single product pages (owner + eligible only)
 * - WooCommerce order edit screen: staff links to refunds/tickets
 * - Refund ↔ ticket cross-links
 *
 * @package DigiStore
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/* Render hook used by template-parts/account/panels.php */
function digistore_refund_render() {
	require DSR_DIR . '/frontend-panel.php';
}
add_action( 'digistore_refund_render', 'digistore_refund_render' );

/* WooCommerce My Account → Orders table actions */
add_filter( 'woocommerce_my_account_my_orders_actions', function( $actions, $order ) {
	if ( ! dsr_is_enabled() || ! is_user_logged_in() || ! ( $order instanceof WC_Order ) ) {
		return $actions;
	}
	if ( absint( $order->get_user_id() ) !== get_current_user_id() ) {
		return $actions;
	}
	foreach ( $order->get_items() as $item_id => $item ) {
		if ( ! is_a( $item, 'WC_Order_Item_Product' ) ) {
			continue;
		}
		$check = dsr_check_eligibility( $order->get_id(), $item_id, get_current_user_id() );
		if ( ! empty( $check['eligible'] ) ) {
			$actions['dsr_request_refund'] = array(
				'url'  => dsr_new_request_url( $order->get_id() ),
				'name' => get_theme_mod( 'dsr_new_btn_label', __( 'Request a Refund', 'digistore' ) ),
			);
			break;
		}
	}
	return $actions;
}, 20, 2 );

/* Per-item refund buttons on the customer order-details table */
add_action( 'woocommerce_order_details_after_order_table', function( $order ) {
	if ( ! dsr_is_enabled() || ! is_user_logged_in() || ! ( $order instanceof WC_Order ) ) {
		return;
	}
	if ( absint( $order->get_user_id() ) !== get_current_user_id() ) {
		return;
	}
	$rows = '';
	foreach ( $order->get_items() as $item_id => $item ) {
		if ( ! is_a( $item, 'WC_Order_Item_Product' ) ) {
			continue;
		}
		$check = dsr_check_eligibility( $order->get_id(), $item_id, get_current_user_id() );
		if ( empty( $check['eligible'] ) ) {
			continue;
		}
		$rows .= sprintf(
			'<li><a class="button" href="%s">%s — %s</a></li>',
			esc_url( dsr_new_request_url( $order->get_id(), $item_id ) ),
			esc_html( get_theme_mod( 'dsr_new_btn_label', __( 'Request a Refund', 'digistore' ) ) ),
			esc_html( $item->get_name() )
		);
	}
	if ( '' === $rows ) {
		return;
	}
	echo '<section class="woocommerce-dsr-refunds"><h2>' . esc_html__( 'Refunds', 'digistore' ) . '</h2><ul>' . $rows . '</ul></section>'; // phpcs:ignore
} );

/* Single product page button (owner + eligible purchase only) */
add_action( 'woocommerce_single_product_summary', function() {
	if ( ! dsr_is_enabled() || ! is_user_logged_in() ) {
		return;
	}
	if ( ! get_theme_mod( 'dsr_show_product_btn', true ) ) {
		return;
	}
	global $product;
	if ( ! $product || ! is_a( $product, 'WC_Product' ) ) {
		return;
	}
	$uid = get_current_user_id();
	// Fast lookup-table guard so non-buyers never run wc_get_orders() on product pages.
	if ( function_exists( 'wc_customer_bought_product' ) && ! wc_customer_bought_product( '', $uid, $product->get_id() ) ) {
		return;
	}
	$purchase = dsr_customer_purchase( $product->get_id(), $uid );
	if ( ! $purchase ) {
		return;
	}
	printf(
		'<p class="dsr-product-cta"><a class="button dsr-btn" href="%s">%s</a><br><small>%s #%s</small></p>',
		esc_url( dsr_new_request_url( absint( $purchase['order_id'] ), absint( $purchase['item_id'] ) ) ),
		esc_html( get_theme_mod( 'dsr_product_btn_label', __( 'Request a Refund', 'digistore' ) ) ),
		esc_html__( 'You own this item via order', 'digistore' ),
		esc_html( $purchase['order']->get_order_number() )
	);
}, 35 );

/* Staff: WooCommerce order edit screen meta box */
add_action( 'add_meta_boxes', function() {
	if ( ! dsr_is_staff() ) {
		return;
	}
	add_meta_box(
		'dsr-order-refunds',
		__( 'DigiStore Refunds', 'digistore' ),
		'dsr_order_meta_box',
		'shop_order',
		'side',
		'default'
	);
	add_meta_box(
		'dsr-order-refunds-hpos',
		__( 'DigiStore Refunds', 'digistore' ),
		'dsr_order_meta_box',
		'woocommerce_page_wc-orders',
		'side',
		'default'
	);
} );

function dsr_order_meta_box( $post_or_order ) {
	$order = $post_or_order instanceof WC_Order ? $post_or_order : wc_get_order( is_a( $post_or_order, 'WP_Post' ) ? $post_or_order->ID : absint( $_GET['id'] ?? 0 ) );
	if ( ! $order ) {
		echo '<p>' . esc_html__( 'Order not found.', 'digistore' ) . '</p>';
		return;
	}
	global $wpdb;
	$rows = $wpdb->get_results( $wpdb->prepare( 'SELECT id, number, status, requested_amount FROM ' . dsr_table( 'requests' ) . ' WHERE order_id = %d ORDER BY id DESC LIMIT 20', $order->get_id() ), ARRAY_A );
	if ( ! $rows ) {
		echo '<p>' . esc_html__( 'No refund requests for this order.', 'digistore' ) . '</p>';
	} else {
		echo '<ul>';
		foreach ( $rows as $r ) {
			printf(
				'<li><a href="%s"><strong>%s</strong></a> — %s · %s</li>',
				esc_url( admin_url( 'admin.php?page=digistore-refunds&refund=' . absint( $r['id'] ) ) ),
				esc_html( $r['number'] ),
				esc_html( dsr_status_label( $r['status'] ) ),
				esc_html( dsr_plain_price( (float) $r['requested_amount'] ) )
			);
		}
		echo '</ul>';
	}
	printf(
		'<p><a class="button button-small" href="%s">%s</a></p>',
		esc_url( admin_url( 'admin.php?page=digistore-refunds&s=' . $order->get_id() ) ),
		esc_html__( 'Open in Refunds', 'digistore' )
	);
	if ( function_exists( 'dsp_order_url' ) ) {
		printf(
			'<p><a class="button button-small" href="%s">%s</a></p>',
			esc_url( admin_url( 'admin.php?page=digistore-support' ) ),
			esc_html__( 'Open Support Tickets', 'digistore' )
		);
	}
}

/* Admin bar shortcut for staff */
add_action( 'admin_bar_menu', function( $wp_admin_bar ) {
	if ( ! is_user_logged_in() || ! dsr_is_staff() ) {
		return;
	}
	$wp_admin_bar->add_menu(
		array(
			'id'    => 'dsr-refunds',
			'title' => '<span class="dashicons dashicons-money-alt"></span> ' . __( 'Refunds', 'digistore' ),
			'href'  => admin_url( 'admin.php?page=digistore-refunds' ),
		)
	);
}, 81 );
