<?php
/**
 * DigiStore — My Account backend: menu config, customer stats, downloads,
 * orders, wishlist, tickets, avatar, notifications.
 *
 * @package DigiStore
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/* ------------------------------------------------------------------ */
/* Menu builder (Customizer-driven, WC endpoints preserved)            */
/* ------------------------------------------------------------------ */

function digistore_account_menu_items() {
	$defaults = array(
		'dashboard' => array( 'label' => __( 'Dashboard', 'digistore' ), 'icon' => 'fa-solid fa-chart-pie', 'group' => __( 'Overview', 'digistore' ) ),
		'downloads' => array( 'label' => __( 'My Downloads', 'digistore' ), 'icon' => 'fa-solid fa-cloud-arrow-down', 'group' => __( 'Products', 'digistore' ), 'badge' => 'downloads' ),
		'orders'    => array( 'label' => __( 'Order History', 'digistore' ), 'icon' => 'fa-solid fa-receipt', 'group' => __( 'Products', 'digistore' ) ),
		'refunds'   => array( 'label' => __( 'Refund Requests', 'digistore' ), 'icon' => 'fa-solid fa-rotate-left', 'group' => __( 'Products', 'digistore' ), 'badge' => 'refunds' ),
		'docs'      => array( 'label' => __( 'Documentation', 'digistore' ), 'icon' => 'fa-solid fa-book-open', 'group' => __( 'Products', 'digistore' ) ),
		'wishlist'  => array( 'label' => __( 'Wishlist', 'digistore' ), 'icon' => 'fa-regular fa-heart', 'group' => __( 'Products', 'digistore' ), 'badge' => 'wishlist' ),
		'tickets'   => array( 'label' => __( 'Support Tickets', 'digistore' ), 'icon' => 'fa-solid fa-life-ring', 'group' => __( 'Support', 'digistore' ), 'badge' => 'tickets' ),
		'notifications' => array( 'label' => __( 'Notifications', 'digistore' ), 'icon' => 'fa-solid fa-bell', 'group' => __( 'Account', 'digistore' ), 'badge' => 'notifications' ),
		'settings'  => array( 'label' => __( 'Settings', 'digistore' ), 'icon' => 'fa-solid fa-gear', 'group' => __( 'Account', 'digistore' ) ),
	);
	$order = array_filter( array_map( 'trim', explode( ',', (string) get_theme_mod( 'digistore_acc_order', 'dashboard,downloads,orders,refunds,docs,wishlist,tickets,notifications,settings' ) ) ) );
	$ordered = array();
	foreach ( $order as $id ) {
		if ( isset( $defaults[ $id ] ) ) {
			$ordered[ $id ] = $defaults[ $id ];
		}
	}
	foreach ( $defaults as $id => $item ) {
		if ( ! isset( $ordered[ $id ] ) ) {
			$ordered[ $id ] = $item;
		}
	}
	$out = array();
	foreach ( $ordered as $id => $item ) {
		if ( get_theme_mod( 'digistore_acc_show_' . $id, true ) ) {
			$custom = trim( (string) get_theme_mod( 'digistore_acc_label_' . $id, '' ) );
			if ( '' !== $custom ) {
				$item['label'] = $custom;
			}
			$out[ $id ] = $item;
		}
	}
	if ( isset( $out['tickets'] ) && function_exists( 'dsp_is_enabled' ) && ! dsp_is_enabled() ) {
		unset( $out['tickets'] );
	}
	if ( isset( $out['refunds'] ) && function_exists( 'dsr_is_enabled' ) && ! dsr_is_enabled() ) {
		unset( $out['refunds'] );
	}
	if ( isset( $out['notifications'] ) && function_exists( 'dsn_is_enabled' ) && ! dsn_is_enabled() ) {
		unset( $out['notifications'] );
	}
	return $out;
}

/* ------------------------------------------------------------------ */
/* Stats / data helpers                                                */
/* ------------------------------------------------------------------ */

function digistore_customer_orders_query( $user_id, $page = 1, $per_page = 10 ) {
	if ( ! function_exists( 'wc_get_orders' ) ) {
		return array( array(), 1, 0 );
	}
	$total_ids = wc_get_orders( array( 'customer' => $user_id, 'limit' => -1, 'return' => 'ids' ) );
	$total = is_array( $total_ids ) ? count( $total_ids ) : 0;
	$orders = wc_get_orders( array( 'customer' => $user_id, 'limit' => $per_page, 'paged' => max( 1, (int) $page ) ) );
	$pages = max( 1, (int) ceil( $total / $per_page ) );
	return array( $orders, $pages, $total );
}

function digistore_customer_stats( $user_id ) {
	$user_id = absint( $user_id );
	$current = function_exists( 'get_current_user_id' ) ? absint( get_current_user_id() ) : 0;
	$system_context = ( defined( 'WP_CLI' ) && WP_CLI ) || ( defined( 'DOING_CRON' ) && DOING_CRON ) || ( function_exists( 'wp_doing_cron' ) && wp_doing_cron() );
	if ( ! $user_id || ( ! $current && ! $system_context ) || ( $current && $current !== $user_id && ! current_user_can( 'manage_options' ) && ! current_user_can( 'manage_woocommerce' ) ) ) {
		return array( 'orders' => 0, 'orders_month' => 0, 'spent' => 0, 'downloads' => 0, 'wishlist' => 0, 'tickets' => 0 );
	}
	$orders_month = 0;
	$total_orders = 0;
	$total_spent = 0;
	if ( function_exists( 'wc_get_orders' ) ) {
		$ids = wc_get_orders( array( 'customer' => $user_id, 'limit' => -1, 'return' => 'ids' ) );
		$total_orders = count( $ids );
		$month_ago = strtotime( '-30 days' );
		$paid_statuses = function_exists( 'wc_get_is_paid_statuses' ) ? wc_get_is_paid_statuses() : array( 'completed', 'processing' );
		foreach ( $ids as $oid ) {
			$o = wc_get_order( $oid );
			if ( ! $o ) {
				continue;
			}
			if ( $o->has_status( $paid_statuses ) ) {
				$net = (float) $o->get_total() - (float) $o->get_total_refunded();
				$total_spent += max( 0.0, $net );
			}
			$created = $o->get_date_created();
			if ( $created && $created->getTimestamp() >= $month_ago && ! $o->has_status( array( 'cancelled', 'refunded', 'failed' ) ) ) {
				$orders_month++;
			}
		}
	}
	$downloads = function_exists( 'wc_get_customer_available_downloads' ) ? wc_get_customer_available_downloads( $user_id ) : array();
	$wishlist = digistore_wishlist_ids( $user_id );
	$open_tickets = function_exists( 'dsp_open_count' ) ? dsp_open_count( $user_id ) : 0;
	return array(
		'orders' => $total_orders,
		'orders_month' => $orders_month,
		'spent' => $total_spent,
		'downloads' => count( $downloads ),
		'wishlist' => count( $wishlist ),
		'tickets' => $open_tickets,
	);
}

function digistore_customer_downloads( $user_id ) {
	if ( ! function_exists( 'wc_get_customer_available_downloads' ) ) {
		return array();
	}
	$rows = array();
	foreach ( wc_get_customer_available_downloads( $user_id ) as $dl ) {
		$pid = isset( $dl['product_id'] ) ? absint( $dl['product_id'] ) : 0;
		$order_id = isset( $dl['order_id'] ) ? absint( $dl['order_id'] ) : 0;
		$updated = '';
		if ( $pid ) {
			$mod = get_post_modified_time( 'U', false, $pid );
			if ( $mod ) {
				$updated = date_i18n( get_option( 'date_format' ), $mod );
			}
		}
		$rows[] = array(
			'product' => isset( $dl['product_name'] ) ? $dl['product_name'] : '',
			'file'    => isset( $dl['file']['name'] ) ? $dl['file']['name'] : '',
			'url'     => isset( $dl['download_url'] ) ? $dl['download_url'] : '',
			'remaining' => isset( $dl['downloads_remaining'] ) ? $dl['downloads_remaining'] : '',
			'expires'   => isset( $dl['access_expires'] ) ? $dl['access_expires'] : '',
			'version'   => $pid ? get_post_meta( $pid, '_product_version', true ) : '',
			'image'     => $pid ? get_the_post_thumbnail_url( $pid, 'digistore-thumb' ) : '',
			'product_id' => $pid,
			'order_id'   => $order_id,
			'updated'    => $updated,
		);
	}
	return $rows;
}

function digistore_activity_feed( $user_id, $limit = 6 ) {
	$feed      = array();
	$now_utc   = time();
	$now_local = (int) current_time( 'timestamp' );
	if ( function_exists( 'wc_get_orders' ) ) {
		$orders = wc_get_orders( array( 'customer' => $user_id, 'limit' => 5 ) );
		foreach ( $orders as $o ) {
			$created   = $o->get_date_created();
			$ts_utc    = $created ? $created->getTimestamp() : 0;
			$plain_tot = html_entity_decode( wp_strip_all_tags( (string) $o->get_formatted_order_total() ), ENT_QUOTES, 'UTF-8' );
			$feed[]    = array(
				'icon'       => 'fa-solid fa-credit-card',
				'bg'         => 'var(--brand-50);color:var(--brand-600)',
				'title'      => sprintf( __( 'Order #%s placed — %s', 'digistore' ), $o->get_order_number(), $plain_tot ),
				'time'       => $ts_utc ? human_time_diff( $ts_utc, $now_utc ) . ' ' . __( 'ago', 'digistore' ) : '',
				'timestamp'  => $ts_utc,
				'link'       => $o->get_view_order_url(),
				'link_label' => __( 'Receipt', 'digistore' ),
			);
		}
	}
	if ( function_exists( 'dsp_recent' ) ) {
		foreach ( dsp_recent( $user_id, 5 ) as $t ) {
			$ref        = ! empty( $t['number'] ) ? $t['number'] : (string) $t['id'];
			$ticket_url = function_exists( 'dsp_account_url' )
				? dsp_account_url( array( 'ticket' => isset( $t['id'] ) ? $t['id'] : 0 ) )
				: '#pg-tickets';
			$t_local    = strtotime( (string) $t['date'] ) ?: 0;
			$t_utc      = $t_local ? ( $t_local - ( $now_local - $now_utc ) ) : 0;
			$feed[] = array(
				'icon'       => 'fa-solid fa-message',
				'bg'         => 'var(--sky-50);color:var(--sky-500)',
				'title'      => sprintf( __( 'Ticket %s — %s', 'digistore' ), $ref, $t['subject'] ),
				'time'       => $t_local ? human_time_diff( $t_local, $now_local ) . ' ' . __( 'ago', 'digistore' ) : '',
				'timestamp'  => $t_utc,
				'link'       => $ticket_url,
				'link_label' => __( 'View', 'digistore' ),
			);
		}
	}
	if ( function_exists( 'dsr_list' ) && function_exists( 'dsr_is_enabled' ) && dsr_is_enabled() ) {
		$refunds = dsr_list( array( 'viewer_id' => $user_id, 'customer_id' => $user_id, 'page' => 1, 'per_page' => 5 ) );
		foreach ( $refunds['requests'] as $r ) {
			$r_local = strtotime( (string) $r['request_date'] ) ?: 0;
			$r_utc   = $r_local ? ( $r_local - ( $now_local - $now_utc ) ) : 0;
			$feed[] = array(
				'icon'       => 'fa-solid fa-rotate-left',
				'bg'         => 'var(--mint-50);color:var(--mint-500)',
				'title'      => sprintf( __( 'Refund %s — %s', 'digistore' ), $r['number'], function_exists( 'dsr_status_label' ) ? dsr_status_label( $r['status'] ) : $r['status'] ),
				'time'       => $r_local ? human_time_diff( $r_local, $now_local ) . ' ' . __( 'ago', 'digistore' ) : '',
				'timestamp'  => $r_utc,
				'link'       => function_exists( 'dsr_account_url' ) ? dsr_account_url( array( 'refund' => (int) $r['id'] ) ) : '#pg-refunds',
				'link_label' => __( 'View', 'digistore' ),
			);
		}
	}
	usort( $feed, function( $a, $b ) {
		return $b['timestamp'] - $a['timestamp'];
	} );
	return array_slice( $feed, 0, (int) $limit );
}

/* ------------------------------------------------------------------ */
/* Wishlist (user meta + localStorage merge)                           */
/* ------------------------------------------------------------------ */

function digistore_wishlist_ids( $user_id = 0 ) {
	if ( ! $user_id ) {
		$user_id = get_current_user_id();
	}
	if ( ! $user_id ) {
		return array();
	}
	$ids = get_user_meta( $user_id, 'digistore_wishlist', true );
	if ( ! is_array( $ids ) ) {
		return array();
	}
	return array_values( array_unique( array_map( 'absint', array_filter( $ids ) ) ) );
}

function digistore_wishlist_save( $user_id, $ids ) {
	$ids = array_values( array_unique( array_map( 'absint', array_filter( (array) $ids, 'is_numeric' ) ) ) );
	update_user_meta( $user_id, 'digistore_wishlist', $ids );
	return $ids;
}

/* ------------------------------------------------------------------ */
/* Support tickets (custom-table storage, see inc/support/)               */
/* ------------------------------------------------------------------ */

function digistore_tickets( $user_id, $limit = 20 ) {
	$limit = max( 1, absint( $limit ) );
	if ( function_exists( 'dsp_recent' ) ) {
		return dsp_recent( absint( $user_id ), $limit );
	}
	return array();
}

function digistore_ticket_count( $user_id, $status = '' ) {
	if ( function_exists( 'dsp_open_count' ) && '' === sanitize_key( $status ) ) {
		return dsp_open_count( absint( $user_id ) );
	}
	$count = 0;
	foreach ( digistore_tickets( $user_id, 250 ) as $t ) {
		if ( '' === $status || ( isset( $t['status'] ) && $t['status'] === $status ) ) {
			$count++;
		}
	}
	return $count;
}

/* ------------------------------------------------------------------ */
/* Avatar override + notifications                                     */
/* ------------------------------------------------------------------ */

function digistore_avatar_data( $args, $id_or_email ) {
	$user_id = 0;
	if ( is_numeric( $id_or_email ) ) {
		$user_id = (int) $id_or_email;
	} elseif ( $id_or_email instanceof WP_User ) {
		$user_id = $id_or_email->ID;
	} elseif ( $id_or_email instanceof WP_Comment ) {
		$user_id = (int) $id_or_email->user_id;
	}
	if ( $user_id ) {
		$att = (int) get_user_meta( $user_id, 'digistore_avatar', true );
		if ( $att ) {
			$url = wp_get_attachment_image_url( $att, 'thumbnail' );
			if ( $url ) {
				$args['url'] = $url;
			}
		}
	}
	return $args;
}
add_filter( 'pre_get_avatar_data', 'digistore_avatar_data', 10, 2 );

function digistore_notif_defaults() {
	return array(
		'order'   => 1,
		'updates' => 1,
		'replies' => 1,
		'promo'   => 0,
		'news'    => 0,
		'drops'   => 1,
	);
}

function digistore_notifs( $user_id ) {
	$saved = get_user_meta( $user_id, 'digistore_notifs', true );
	return wp_parse_args( is_array( $saved ) ? $saved : array(), digistore_notif_defaults() );
}

/**
 * Force the dashboard template on the account page when a generic
 * page template is assigned (so the dashboard never renders blank).
 */
function digistore_account_template( $template ) {
	if ( function_exists( 'is_account_page' ) && is_account_page() ) {
		$base = basename( (string) $template );
		if ( in_array( $base, array( 'page.php', 'singular.php', 'single.php', 'index.php' ), true ) ) {
			$ours = locate_template( 'page-my-account.php' );
			if ( $ours ) {
				return $ours;
			}
		}
	}
	return $template;
}
add_filter( 'template_include', 'digistore_account_template', 99 );
