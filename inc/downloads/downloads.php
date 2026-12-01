<?php
/**
 * DigiStore — Secure Digital Downloads: versions, signed URLs, logging
 *
 * Files are never linked directly. Every download validates
 * Customer → Order → Order Item → Product → File → Permission, is served
 * through a signed expiring URL, and is written to the download log.
 *
 * @package DigiStore
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'DSD_VERSION', '1.0.0' );
define( 'DSD_DB_OPTION', 'dsd_db_version' );

function dsd_table() {
	global $wpdb;
	return $wpdb->prefix . 'dsd_log';
}

function dsd_install_schema() {
	global $wpdb;
	$charset = $wpdb->get_charset_collate();
	$table   = dsd_table();
	$sql     = "CREATE TABLE $table (
		id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
		customer_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
		product_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
		version VARCHAR(32) NOT NULL DEFAULT '',
		file_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
		order_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
		ip_address VARCHAR(64) NOT NULL DEFAULT '',
		user_agent VARCHAR(255) NOT NULL DEFAULT '',
		created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
		PRIMARY KEY (id),
		KEY customer_id (customer_id),
		KEY product_id (product_id),
		KEY created_at (created_at)
	) $charset;";
	require_once ABSPATH . 'wp-admin/includes/upgrade.php';
	dbDelta( $sql );
	update_option( DSD_DB_OPTION, DSD_VERSION );
}

function dsd_maybe_install() {
	if ( get_option( DSD_DB_OPTION ) !== DSD_VERSION ) {
		dsd_install_schema();
	}
}
add_action( 'init', 'dsd_maybe_install', 7 );

function dsd_is_enabled() {
	return (bool) apply_filters( 'dsd_enabled', (bool) get_theme_mod( 'dsd_enabled', true ) );
}

/* ------------------------------------------------------------------ */
/* Versions (product meta)                                               */
/* ------------------------------------------------------------------ */

/**
 * Version list, newest first: [{version, date, notes, files:[{name,att}]}].
 */
function dsd_versions( $product_id ) {
	$rows = get_post_meta( absint( $product_id ), '_dsd_versions', true );
	if ( ! is_array( $rows ) ) {
		return array();
	}
	$out = array();
	foreach ( $rows as $row ) {
		if ( ! is_array( $row ) || '' === trim( (string) ( $row['version'] ?? '' ) ) ) {
			continue;
		}
		$normalized = function_exists( 'digistore_validate_product_version' )
			? digistore_validate_product_version( $row['version'] )
			: trim( ltrim( sanitize_text_field( $row['version'] ), 'vV' ) );
		if ( '' === $normalized ) {
			continue;
		}
		$files = array();
		foreach ( (array) ( $row['files'] ?? array() ) as $f ) {
			$att = absint( $f['att'] ?? 0 );
			if ( ! $att ) {
				continue;
			}
			$files[] = array( 'name' => '' !== trim( (string) ( $f['name'] ?? '' ) ) ? sanitize_text_field( $f['name'] ) : basename( get_attached_file( $att ) ?: (string) $att ), 'att' => $att );
		}
		$out[] = array(
			'version' => $normalized,
			'date'    => sanitize_text_field( $row['date'] ?? '' ),
			'notes'   => sanitize_textarea_field( $row['notes'] ?? '' ),
			'files'   => $files,
		);
	}
	usort( $out, function( $a, $b ) {
		$av = trim( ltrim( (string) $a['version'], 'vV' ) );
		$bv = trim( ltrim( (string) $b['version'], 'vV' ) );
		return version_compare( $bv, $av );
	} );
	return $out;
}

function dsd_latest( $product_id ) {
	$all = dsd_versions( $product_id );
	return $all ? $all[0] : false;
}

/* ------------------------------------------------------------------ */
/* Ownership                                                             */
/* ------------------------------------------------------------------ */

/**
 * Products a customer owns via completed/processing orders (excluding fully refunded items
 * and revoked/expired WooCommerce download permissions).
 * Returns product_id => order_id (variation IDs map to themselves too).
 */
function dsd_owned_products( $user_id, $limit_orders = -1 ) {
	global $wpdb;
	$user_id = absint( $user_id );
	$owned   = array();
	if ( ! $user_id || ! function_exists( 'wc_get_orders' ) ) {
		return $owned;
	}
	$limit  = (int) $limit_orders;
	$orders = wc_get_orders(
		array(
			'customer' => $user_id,
			'limit'    => 0 === $limit ? -1 : $limit,
			'status'   => array( 'completed', 'processing' ),
		)
	);

	// Load active WooCommerce download permissions for this customer once (avoids N+1 queries).
	$wc_perm_table   = $wpdb->prefix . 'woocommerce_downloadable_product_permissions';
	$active_wc_perms = null;
	if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wc_perm_table ) ) === $wc_perm_table ) {
		$active_wc_perms = array();
		$perm_rows       = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT order_id, product_id, downloads_remaining, access_expires FROM {$wc_perm_table} WHERE user_id = %d",
				$user_id
			),
			ARRAY_A
		);
		$now_ts = time();
		foreach ( (array) $perm_rows as $pr ) {
			$rem = (string) ( $pr['downloads_remaining'] ?? '' );
			$exp = ! empty( $pr['access_expires'] ) ? strtotime( (string) $pr['access_expires'] ) : 0;
			if ( '0' === $rem || ( $exp > 0 && $exp < $now_ts ) ) {
				continue;
			}
			$active_wc_perms[ absint( $pr['order_id'] ) . ':' . absint( $pr['product_id'] ) ] = true;
		}
	}

	foreach ( (array) $orders as $order ) {
		if ( ! $order instanceof WC_Order ) {
			continue;
		}
		$oid          = $order->get_id();
		$wc_granted   = is_callable( array( $order, 'get_download_permissions_granted' ) ) && $order->get_download_permissions_granted();
		foreach ( $order->get_items() as $item_id => $item ) {
			if ( ! is_a( $item, 'WC_Order_Item_Product' ) ) {
				continue;
			}
			// Exclude line items that have been fully refunded.
			$qty          = max( 1, (int) $item->get_quantity() );
			$qty_refunded = abs( (int) $order->get_qty_refunded_for_item( $item_id ) );
			if ( $qty_refunded >= $qty ) {
				continue;
			}
			$pid        = absint( $item->get_product_id() );
			$vid        = absint( $item->get_variation_id() );
			$check_pid  = $vid ? $vid : $pid;
			$item_prod  = $item->get_product();

			// Respect revoked/expired WooCommerce download permissions when WC manages downloads for this item.
			if ( null !== $active_wc_perms && $wc_granted && $item_prod && $item_prod->is_downloadable() && ! empty( $item_prod->get_downloads() ) ) {
				if ( empty( $active_wc_perms[ $oid . ':' . $check_pid ] ) && empty( $active_wc_perms[ $oid . ':' . $pid ] ) ) {
					continue;
				}
			}

			if ( $pid && ! isset( $owned[ $pid ] ) ) {
				$owned[ $pid ] = $oid;
			}
			if ( $vid && ! isset( $owned[ $vid ] ) ) {
				$owned[ $vid ] = $oid;
			}
			// Parent of a variation is owned too.
			if ( $vid && $pid && function_exists( 'wc_get_product' ) ) {
				$vp = wc_get_product( $vid );
				if ( $vp && $vp->is_type( 'variation' ) && ! isset( $owned[ $vp->get_parent_id() ] ) ) {
					$owned[ $vp->get_parent_id() ] = $oid;
				}
			}
		}
	}
	return apply_filters( 'dsd_owned_products', $owned, $user_id );
}

function dsd_owns( $user_id, $product_id ) {
	$owned = dsd_owned_products( $user_id );
	if ( isset( $owned[ absint( $product_id ) ] ) ) {
		return $owned[ absint( $product_id ) ];
	}
	return false;
}

/* ------------------------------------------------------------------ */
/* Signed URLs                                                           */
/* ------------------------------------------------------------------ */

function dsd_expiry_secs() {
	return (int) apply_filters( 'dsd_url_expiry', 6 * HOUR_IN_SECONDS );
}

function dsd_sign( $att_id, $version, $exp, $user_id ) {
	return hash_hmac( 'sha256', absint( $att_id ) . '|' . $version . '|' . absint( $exp ) . '|' . absint( $user_id ), wp_salt( 'dsd' ) );
}

function dsd_url( $att_id, $product_id, $version, $user_id = 0 ) {
	$user_id = $user_id ? absint( $user_id ) : get_current_user_id();
	$exp     = time() + dsd_expiry_secs();
	return add_query_arg(
		array(
			'dsd'     => 'file',
			'att'     => absint( $att_id ),
			'product' => absint( $product_id ),
			'v'       => sanitize_text_field( $version ),
			'exp'     => $exp,
			'sig'     => dsd_sign( $att_id, $version, $exp, $user_id ),
		),
		home_url( '/' )
	);
}

/**
 * Authorize + serve. Never trusts browser data: signature, expiry, login,
 * ownership, version-file membership and download limits are all re-checked.
 */
function dsd_serve() {
	if ( empty( $_GET['dsd'] ) || 'file' !== $_GET['dsd'] ) {
		return;
	}
	if ( ! dsd_is_enabled() ) {
		wp_die( esc_html__( 'Downloads are disabled.', 'digistore' ), 403 );
	}
	$att     = absint( $_GET['att'] ?? 0 );
	$product = absint( $_GET['product'] ?? 0 );
	$version = sanitize_text_field( $_GET['v'] ?? '' );
	$exp     = absint( $_GET['exp'] ?? 0 );
	$sig     = isset( $_GET['sig'] ) ? sanitize_text_field( wp_unslash( $_GET['sig'] ) ) : '';
	$uid     = get_current_user_id();

	if ( ! $uid ) {
		wp_die( esc_html__( 'Please log in to download.', 'digistore' ), 401 );
	}
	if ( ! $att || ! $product || $exp < time() ) {
		wp_die( esc_html__( 'This download link has expired. Request a fresh one from your account.', 'digistore' ), 403 );
	}
	if ( ! hash_equals( dsd_sign( $att, $version, $exp, $uid ), $sig ) ) {
		wp_die( esc_html__( 'Invalid download link.', 'digistore' ), 403 );
	}
	// The file must belong to a version of the claimed product.
	$belongs = false;
	foreach ( dsd_versions( $product ) as $ver ) {
		foreach ( $ver['files'] as $f ) {
			if ( absint( $f['att'] ) === $att && ( '' === $version || $ver['version'] === $version ) ) {
				$belongs = true;
				break 2;
			}
		}
	}
	if ( ! $belongs ) {
		wp_die( esc_html__( 'File not found.', 'digistore' ), 404 );
	}
	// Ownership: Customer → Order → Item → Product.
	$order_id = dsd_owns( $uid, $product );
	if ( ! $order_id && ! current_user_can( 'manage_woocommerce' ) ) {
		wp_die( esc_html__( 'You do not own this product.', 'digistore' ), 403 );
	}
	// Download limit.
	$limit = max( 0, (int) get_theme_mod( 'dsd_limit', 0 ) );
	if ( $limit > 0 ) {
		global $wpdb;
		$count = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM ' . dsd_table() . ' WHERE customer_id = %d AND product_id = %d', $uid, $product ) );
		if ( $count >= $limit ) {
			wp_die( esc_html__( 'You have reached the download limit for this product. Contact support for help.', 'digistore' ), 403 );
		}
	}
	// Rate limit: 60 served downloads/hour per user.
	$rk = 'dsd_rl_' . $uid;
	$hits = (int) get_transient( $rk );
	if ( $hits > 60 ) {
		wp_die( esc_html__( 'Too many downloads. Please try again later.', 'digistore' ), 429 );
	}
	set_transient( $rk, $hits + 1, HOUR_IN_SECONDS );

	$path = get_attached_file( $att );
	if ( ! $path || ! is_file( $path ) || ! is_readable( $path ) ) {
		wp_die( esc_html__( 'File not found.', 'digistore' ), 404 );
	}

	// Log before serving.
	global $wpdb;
	$wpdb->insert(
		dsd_table(),
		array(
			'customer_id' => $uid,
			'product_id'  => $product,
			'version'     => $version,
			'file_id'     => $att,
			'order_id'    => $order_id ? $order_id : 0,
			'ip_address'  => isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( (string) $_SERVER['REMOTE_ADDR'] ) ) : '',
			'user_agent'  => isset( $_SERVER['HTTP_USER_AGENT'] ) ? mb_substr( sanitize_text_field( wp_unslash( (string) $_SERVER['HTTP_USER_AGENT'] ) ), 0, 255 ) : '',
			'created_at'  => current_time( 'mysql' ),
		)
	);
	do_action( 'dsd_downloaded', $uid, $product, $version, $att, $order_id );

	$mime = get_post_mime_type( $att ) ?: 'application/octet-stream';
	$name = str_replace( array( '"', '\\', "\r", "\n" ), '', wp_basename( $path ) );
	if ( '' === $name ) {
		$name = 'download';
	}
	if ( function_exists( 'session_status' ) && PHP_SESSION_ACTIVE === session_status() ) {
		session_write_close();
	}
	while ( ob_get_level() > 0 ) {
		ob_end_clean();
	}
	if ( function_exists( 'set_time_limit' ) && ! ini_get( 'safe_mode' ) ) {
		@set_time_limit( 0 );
	}
	nocache_headers();
	header( 'Content-Type: ' . $mime );
	header( 'Content-Disposition: attachment; filename="' . $name . '"' );
	header( 'Content-Length: ' . filesize( $path ) );
	header( 'X-Content-Type-Options: nosniff' );
	header( 'X-Robots-Tag: noindex, nofollow' );
	$chunk = 1024 * 1024;
	$fh    = fopen( $path, 'rb' );
	if ( $fh ) {
		while ( ! feof( $fh ) ) {
			echo fread( $fh, $chunk ); // phpcs:ignore
			flush();
		}
		fclose( $fh );
	}
	exit;
}
add_action( 'init', 'dsd_serve', 5 );

/* ------------------------------------------------------------------ */
/* Protect downloadable version attachments from REST / direct pages   */
/* ------------------------------------------------------------------ */

add_filter( 'rest_attachment_query', function( $args ) {
	if ( current_user_can( 'manage_woocommerce' ) || current_user_can( 'edit_products' ) ) {
		return $args;
	}
	$mq = isset( $args['meta_query'] ) && is_array( $args['meta_query'] ) ? $args['meta_query'] : array();
	$mq[] = array(
		'key'     => '_dsd_protected',
		'compare' => 'NOT EXISTS',
	);
	$args['meta_query'] = $mq;
	return $args;
} );

add_filter( 'rest_prepare_attachment', function( $response, $post ) {
	if ( get_post_meta( $post->ID, '_dsd_protected', true ) && ! current_user_can( 'manage_woocommerce' ) && ! current_user_can( 'edit_products' ) ) {
		return new WP_Error( 'rest_forbidden', __( 'This file is protected.', 'digistore' ), array( 'status' => 403 ) );
	}
	return $response;
}, 10, 2 );

add_action( 'template_redirect', function() {
	if ( is_attachment() && get_post_meta( get_queried_object_id(), '_dsd_protected', true ) && ! current_user_can( 'manage_woocommerce' ) ) {
		wp_die( esc_html__( 'This file is only available to verified buyers via the Downloads center.', 'digistore' ), 403 );
	}
} );

/* ------------------------------------------------------------------ */
/* History                                                               */
/* ------------------------------------------------------------------ */

function dsd_history( $user_id, $product_id = 0, $limit = 50 ) {
	global $wpdb;
	$where  = 'customer_id = %d';
	$params = array( absint( $user_id ) );
	if ( $product_id ) {
		$where   .= ' AND product_id = %d';
		$params[] = absint( $product_id );
	}
	$params[] = max( 1, (int) $limit );
	return $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM ' . dsd_table() . " WHERE $where ORDER BY created_at DESC, id DESC LIMIT %d", $params ), ARRAY_A );
}

function dsd_download_count( $user_id, $product_id = 0 ) {
	global $wpdb;
	$where  = 'customer_id = %d';
	$params = array( absint( $user_id ) );
	if ( $product_id ) {
		$where   .= ' AND product_id = %d';
		$params[] = absint( $product_id );
	}
	return (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM ' . dsd_table() . " WHERE $where", $params ) );
}
