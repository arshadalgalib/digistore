<?php
/**
 * DigiStore — Product Health & Status
 *
 * Per-product health data (version, compatibility, support, security),
 * owner notifications on version changes, admin columns and frontend display.
 *
 * Storage: `_product_version` (canonical version, shared) + `_dsp_health_*`.
 *
 * @package DigiStore
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function dsh_is_enabled() {
	return (bool) apply_filters( 'dsh_enabled', (bool) get_theme_mod( 'dsh_enabled', true ) );
}

function dsh_fields() {
	return apply_filters(
		'dsh_fields',
		array(
			'version'         => array( 'label' => 'Current version', 'type' => 'text', 'meta' => '_product_version' ),
			'last_updated'    => array( 'label' => 'Last updated', 'type' => 'date', 'meta' => '_dsp_health_last_updated' ),
			'compatibility'   => array( 'label' => 'Compatibility', 'type' => 'select', 'meta' => '_dsp_health_compatibility', 'options' => array( 'tested' => 'Tested', 'partial' => 'Partially tested', 'untested' => 'Untested' ) ),
			'known_issues'    => array( 'label' => 'Known issues', 'type' => 'number', 'meta' => '_dsp_health_known_issues' ),
			'support_status'  => array( 'label' => 'Support status', 'type' => 'select', 'meta' => '_dsp_health_support_status', 'options' => array( 'active' => 'Active', 'limited' => 'Limited', 'ended' => 'Ended' ) ),
			'wp_min'          => array( 'label' => 'Minimum WordPress version', 'type' => 'text', 'meta' => '_dsp_health_wp_min' ),
			'wp_tested'       => array( 'label' => 'Tested up to WordPress', 'type' => 'text', 'meta' => '_dsp_health_wp_tested' ),
			'php_min'         => array( 'label' => 'Minimum PHP version', 'type' => 'text', 'meta' => '_dsp_health_php_min' ),
			'php_tested'      => array( 'label' => 'Tested PHP version', 'type' => 'text', 'meta' => '_dsp_health_php_tested' ),
			'wc_compat'       => array( 'label' => 'WooCommerce compatibility', 'type' => 'text', 'meta' => '_dsp_health_wc_compat' ),
			'elementor_compat' => array( 'label' => 'Elementor compatibility', 'type' => 'text', 'meta' => '_dsp_health_elementor' ),
			'changelog_url'   => array( 'label' => 'Changelog URL', 'type' => 'url', 'meta' => '_dsp_health_changelog_url' ),
			'support_expiry'  => array( 'label' => 'Support expiry', 'type' => 'date', 'meta' => '_dsp_health_support_expiry' ),
			'security_status' => array( 'label' => 'Security status', 'type' => 'select', 'meta' => '_dsp_health_security', 'options' => array( 'secure' => 'Secure', 'attention' => 'Needs attention', 'critical' => 'Critical' ) ),
			'dev_status'      => array( 'label' => 'Development status', 'type' => 'select', 'meta' => '_dsp_health_dev', 'options' => array( 'active' => 'Actively developed', 'maintenance' => 'Maintenance mode', 'deprecated' => 'Deprecated' ) ),
		)
	);
}

/**
 * All health values for a product (with sensible fallbacks).
 */
function dsh_get( $product_id ) {
	$product_id = absint( $product_id );
	$out        = array();
	foreach ( dsh_fields() as $key => $def ) {
		$val = get_post_meta( $product_id, $def['meta'], true );
		if ( '' === $val ) {
			if ( 'last_updated' === $key ) {
				$mod = get_post_modified_time( 'Y-m-d', false, $product_id );
				$val = $mod ? $mod : '';
			} elseif ( 'known_issues' === $key ) {
				$val = '0';
			} elseif ( 'compatibility' === $key ) {
				$val = 'tested';
			} elseif ( 'support_status' === $key ) {
				$val = 'active';
			} elseif ( 'security_status' === $key ) {
				$val = 'secure';
			} elseif ( 'dev_status' === $key ) {
				$val = 'active';
			}
		}
		$out[ $key ] = $val;
	}
	// Documentation URL reuses the product page option when health empty.
	if ( '' === ( $out['docs_url'] ?? '' ) && function_exists( 'digistore_ppo' ) ) {
		$out['docs_url'] = digistore_ppo( 'docs_url', '', $product_id );
	}
	return apply_filters( 'dsh_get', $out, $product_id );
}

function dsh_version( $product_id ) {
	$v = get_post_meta( absint( $product_id ), '_product_version', true );
	return is_string( $v ) ? trim( $v ) : '';
}

/* ------------------------------------------------------------------ */
/* Owners + version-change notifications                               */
/* ------------------------------------------------------------------ */

/**
 * Customer user IDs owning a product via paid orders (newest first).
 *
 * HPOS-safe: candidate orders come from WooCommerce's own product lookup
 * table (maintained for both legacy posts and HPOS storage), then each
 * order is resolved through the WC_Order CRUD API so the customer ID is
 * read from the order object (`get_user_id()`), never from `post_author`.
 * Guest orders (customer_id 0) are skipped by design.
 *
 * @param int $product_id Product or variation ID.
 * @param int $limit      Maximum number of distinct customers to return.
 * @return int[]
 */
function dsh_product_owners( $product_id, $limit = 500 ) {
	global $wpdb;
	$product_id = absint( $product_id );
	$limit      = max( 1, (int) $limit );
	if ( ! $product_id || ! function_exists( 'wc_get_order' ) ) {
		return array();
	}

	$statuses = function_exists( 'wc_get_is_paid_statuses' ) ? array_map( 'esc_sql', wc_get_is_paid_statuses() ) : array( 'completed', 'processing' );
	if ( empty( $statuses ) ) {
		$statuses = array( 'completed', 'processing' );
	}

	/*
	 * The lookup table stores one row per order line and carries both
	 * product_id and variation_id, so a single query finds parent-product
	 * and variation purchases. It exists in both storage modes; if a store
	 * has lookup tables disabled we fall back to the order item tables.
	 */
	$lookup = $wpdb->prefix . 'wc_order_product_lookup';
	$has_lookup = (bool) $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $lookup ) );

	$hpos = class_exists( '\Automattic\WooCommerce\Utilities\OrderUtil' )
		&& \Automattic\WooCommerce\Utilities\OrderUtil::custom_orders_table_usage_is_enabled();

	if ( $has_lookup && $hpos ) {
		$placeholders = implode( ',', array_fill( 0, count( $statuses ), '%s' ) );
		$sql = "SELECT DISTINCT lookup.order_id
			FROM {$lookup} AS lookup
			INNER JOIN {$wpdb->prefix}wc_orders AS orders ON orders.id = lookup.order_id
			WHERE orders.status IN ( {$placeholders} )
			  AND ( lookup.product_id = %d OR lookup.variation_id = %d )
			ORDER BY lookup.order_id DESC
			LIMIT %d";
		$params    = array_merge( array_map( function( $status ) { return 'wc-' . $status; }, $statuses ), array( $product_id, $product_id, $limit * 4 ) );
		$order_ids = $wpdb->get_col( $wpdb->prepare( $sql, $params ) );
	} elseif ( $has_lookup ) {
		$post_statuses = array_map( function( $status ) { return 'wc-' . $status; }, $statuses );
		$placeholders  = implode( ',', array_fill( 0, count( $post_statuses ), '%s' ) );
		$sql = "SELECT DISTINCT lookup.order_id
			FROM {$lookup} AS lookup
			INNER JOIN {$wpdb->posts} AS posts ON posts.ID = lookup.order_id
			WHERE posts.post_type = 'shop_order'
			  AND posts.post_status IN ( {$placeholders} )
			  AND ( lookup.product_id = %d OR lookup.variation_id = %d )
			ORDER BY lookup.order_id DESC
			LIMIT %d";
		$params    = array_merge( $post_statuses, array( $product_id, $product_id, $limit * 4 ) );
		$order_ids = $wpdb->get_col( $wpdb->prepare( $sql, $params ) );
	} elseif ( function_exists( 'wc_get_orders' ) ) {
		// No lookup table: resolve a bounded batch of recent paid orders via WC_Order_Query.
		$order_ids = wc_get_orders(
			array(
				'status'  => $statuses,
				'limit'   => min( 2000, $limit * 4 ),
				'return'  => 'ids',
				'orderby' => 'date',
				'order'   => 'DESC',
			)
		);
	} else {
		$order_ids = array();
	}

	$ids = array();
	foreach ( (array) $order_ids as $order_id ) {
		$order = wc_get_order( absint( $order_id ) );
		if ( ! $order ) {
			continue;
		}
		$user_id = absint( $order->get_user_id() );
		if ( ! $user_id ) {
			continue; // Guest order.
		}
		// Confirm the order actually contains this product/variation.
		$owns = false;
		foreach ( $order->get_items() as $item ) {
			if ( ! is_a( $item, 'WC_Order_Item_Product' ) ) {
				continue;
			}
			if ( absint( $item->get_product_id() ) === $product_id || absint( $item->get_variation_id() ) === $product_id ) {
				$owns = true;
				break;
			}
		}
		if ( ! $owns ) {
			continue;
		}
		$ids[] = $user_id;
		$ids   = array_values( array_unique( $ids ) );
		if ( count( $ids ) >= $limit ) {
			break;
		}
	}

	return $ids;
}

/**
 * Fire owner notifications when the published version changes.
 */
function dsh_version_watch( $post_id ) {
	if ( wp_is_post_autosave( $post_id ) || wp_is_post_revision( $post_id ) ) {
		return;
	}
	if ( ! dsh_is_enabled() || 'product' !== get_post_type( $post_id ) || 'publish' !== get_post_status( $post_id ) ) {
		return;
	}
	$new = dsh_version( $post_id );
	if ( '' === $new ) {
		return;
	}
	$last = get_post_meta( $post_id, '_dsp_last_notified_version', true );
	if ( $last === $new ) {
		return;
	}
	update_post_meta( $post_id, '_dsp_last_notified_version', $new );
	if ( '' === (string) $last ) {
		return; // First set — no change to announce.
	}
	do_action( 'dsh_version_changed', $post_id, $last, $new );
}
add_action( 'save_post', 'dsh_version_watch', 30 );
add_action( 'woocommerce_update_product', 'dsh_version_watch', 40 );

/* ------------------------------------------------------------------ */
/* Admin: product list columns                                         */
/* ------------------------------------------------------------------ */

add_filter( 'manage_edit-product_columns', function( $cols ) {
	if ( ! dsh_is_enabled() ) {
		return $cols;
	}
	$cols['dsh_version'] = __( 'Version', 'digistore' );
	$cols['dsh_health']  = __( 'Health', 'digistore' );
	return $cols;
}, 20 );

add_action( 'manage_product_posts_custom_column', function( $col, $post_id ) {
	if ( 'dsh_version' === $col ) {
		echo esc_html( dsh_version( $post_id ) ?: '—' );
	} elseif ( 'dsh_health' === $col ) {
		$h = dsh_get( $post_id );
		$sup_labels = array(
			'active'  => __( 'Support active', 'digistore' ),
			'limited' => __( 'Support limited', 'digistore' ),
			'ended'   => __( 'Support ended', 'digistore' ),
		);
		$sup_key = (string) ( $h['support_status'] ?? 'active' );
		$bits = array(
			isset( $sup_labels[ $sup_key ] ) ? $sup_labels[ $sup_key ] : $sup_labels['limited'],
			sprintf( __( '%s issues', 'digistore' ), absint( $h['known_issues'] ?? 0 ) ),
		);
		echo esc_html( implode( ' · ', $bits ) );
	}
}, 10, 2 );

/* ------------------------------------------------------------------ */
/* Frontend helpers                                                    */
/* ------------------------------------------------------------------ */

function dsh_badge_class( $key, $value ) {
	$good = array(
		'compatibility'  => array( 'tested' ),
		'support_status' => array( 'active' ),
		'security_status' => array( 'secure' ),
		'dev_status'     => array( 'active' ),
	);
	if ( isset( $good[ $key ] ) ) {
		return in_array( $value, $good[ $key ], true ) ? 'ok' : ( ( 'support_status' === $key && 'limited' === $value ) || 'attention' === $value || 'maintenance' === $value ? 'warn' : 'bad' );
	}
	return '';
}

function dsh_display_value( $key, $value ) {
	$fields = dsh_fields();
	if ( isset( $fields[ $key ]['options'][ $value ] ) ) {
		return $fields[ $key ]['options'][ $value ];
	}
	return $value;
}
