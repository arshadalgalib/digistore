<?php
/**
 * DigiStore — Admin custom notifications: management UI + handlers
 *
 * @package DigiStore
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'admin_menu', function() {
	add_menu_page(
		__( 'Notifications', 'digistore' ),
		__( 'Notifications', 'digistore' ),
		apply_filters( 'dsn_admin_capability', 'manage_woocommerce' ),
		'digistore-notifications',
		'dsc_admin_page',
		'dashicons-bell',
		58
	);
} );

add_action( 'admin_enqueue_scripts', function( $hook ) {
	if ( false === strpos( (string) $hook, 'digistore-notifications' ) ) {
		return;
	}
	wp_enqueue_style( 'dsc-admin', get_template_directory_uri() . '/inc/notify/admin.css', array(), DSC_VERSION );
	wp_enqueue_script( 'dsc-admin', get_template_directory_uri() . '/inc/notify/admin.js', array( 'jquery' ), DSC_VERSION, true );
	wp_localize_script(
		'dsc-admin',
		'dscAdmin',
		array(
			'ajaxUrl' => admin_url( 'admin-ajax.php' ),
			'nonce'   => wp_create_nonce( 'digistore_notify_admin' ),
			'confirm' => __( 'Are you sure?', 'digistore' ),
		)
	);
} );

/* AJAX (staff only): customer search + recipient count. */
function dsc_ajax_staff() {
	$nonce = isset( $_REQUEST['nonce'] ) ? wp_unslash( $_REQUEST['nonce'] ) : '';
	if ( ! wp_verify_nonce( $nonce, 'digistore_notify_admin' ) ) {
		wp_send_json_error( array( 'message' => __( 'Security check failed.', 'digistore' ) ), 403 );
	}
	if ( ! dsc_can_admin() ) {
		wp_send_json_error( array( 'message' => __( 'Insufficient permissions.', 'digistore' ) ), 403 );
	}
}

add_action( 'wp_ajax_dsc_user_search', function() {
	dsc_ajax_staff();
	$s = sanitize_text_field( wp_unslash( $_GET['s'] ?? '' ) );
	if ( strlen( $s ) < 2 ) {
		wp_send_json_success( array( 'users' => array() ) );
	}
	$users = get_users( array( 'search' => '*' . $s . '*', 'search_columns' => array( 'user_login', 'user_email', 'display_name' ), 'number' => 20, 'fields' => array( 'ID', 'display_name', 'user_email' ) ) );
	$out = array();
	foreach ( $users as $u ) {
		$out[] = array( 'id' => (int) $u->ID, 'label' => $u->display_name . ' (' . $u->user_email . ')' );
	}
	wp_send_json_success( array( 'users' => $out ) );
} );

add_action( 'wp_ajax_dsc_product_search', function() {
	dsc_ajax_staff();
	$s = sanitize_text_field( wp_unslash( $_GET['s'] ?? '' ) );
	$out = array();
	if ( strlen( $s ) >= 2 && function_exists( 'wc_get_products' ) ) {
		$ids = wc_get_products( array( 's' => $s, 'limit' => 20, 'status' => 'publish', 'return' => 'ids' ) );
		foreach ( (array) $ids as $pid ) {
			$p = wc_get_product( $pid );
			if ( ! $p ) {
				continue;
			}
			$price_plain = $p->get_price() !== '' ? html_entity_decode( wp_strip_all_tags( wc_price( $p->get_price() ) ), ENT_QUOTES, 'UTF-8' ) : '';
			$out[] = array(
				'id'    => (int) $pid,
				'label' => $p->get_name() . ' (#' . $pid . ( '' !== $price_plain ? ' · ' . $price_plain : '' ) . ')',
			);
		}
		if ( is_numeric( $s ) ) {
			$p = wc_get_product( absint( $s ) );
			if ( $p && 'product' === get_post_type( $p->get_id() ) ) {
				$found = false;
				foreach ( $out as $existing ) {
					if ( $existing['id'] === (int) $p->get_id() ) {
						$found = true;
						break;
					}
				}
				if ( ! $found ) {
					array_unshift( $out, array( 'id' => (int) $p->get_id(), 'label' => $p->get_name() . ' (#' . $p->get_id() . ')' ) );
				}
			}
		}
	}
	wp_send_json_success( array( 'products' => $out ) );
} );

/**
 * Distinct plan names already stored in digistore_plan user meta.
 */
function dsc_plan_values() {
	global $wpdb;
	$vals = $wpdb->get_col( "SELECT DISTINCT meta_value FROM {$wpdb->usermeta} WHERE meta_key = 'digistore_plan' AND meta_value <> '' ORDER BY meta_value ASC LIMIT 50" );
	return array_values( array_filter( array_map( 'sanitize_text_field', (array) $vals ) ) );
}

add_action( 'wp_ajax_dsc_count', function() {
	dsc_ajax_staff();
	$spec = isset( $_POST['spec'] ) && is_array( $_POST['spec'] ) ? wp_unslash( $_POST['spec'] ) : array();
	$spec = dsc_sanitize_spec( $spec );
	wp_send_json_success( array( 'count' => count( dsc_resolve( $spec ) ), 'max' => DSC_MAX_RECIPIENTS ) );
} );

/* ------------------------------------------------------------------ */
/* Save / send handler                                                   */
/* ------------------------------------------------------------------ */

add_action( 'admin_post_dsc_admin', 'dsc_handle' );

function dsc_sanitize_spec( $raw ) {
	$raw  = is_array( $raw ) ? $raw : array();
	$mode = sanitize_key( $raw['mode'] ?? 'all' );
	if ( ! array_key_exists( $mode, dsc_target_modes() ) ) {
		$mode = 'all';
	}
	$spec = array( 'mode' => $mode );
	if ( 'selected' === $mode ) {
		$ids = array();
		foreach ( (array) ( $raw['user_ids'] ?? array() ) as $uid ) {
			$uid = absint( $uid );
			if ( $uid && get_userdata( $uid ) ) {
				$ids[] = $uid;
			}
			if ( count( $ids ) >= 500 ) {
				break;
			}
		}
		$spec['user_ids'] = array_values( array_unique( $ids ) );
	} elseif ( 'role' === $mode ) {
		global $wp_roles;
		$role = sanitize_key( $raw['role'] ?? 'customer' );
		$spec['role'] = ( isset( $wp_roles ) && $wp_roles->is_role( $role ) ) ? $role : 'customer';
	} elseif ( in_array( $mode, array( 'product', 'purchased' ), true ) ) {
		$pid = absint( $raw['product_id'] ?? 0 );
		$spec['product_id'] = ( $pid && 'product' === get_post_type( $pid ) ) ? $pid : 0;
	} elseif ( 'order_status' === $mode ) {
		$st = sanitize_key( $raw['order_status'] ?? 'completed' );
		$spec['order_status'] = function_exists( 'wc_get_order_statuses' ) && ! isset( wc_get_order_statuses()[ 'wc-' . $st ] ) ? 'completed' : $st;
	} elseif ( 'plan' === $mode ) {
		$spec['plan'] = mb_substr( sanitize_text_field( $raw['plan'] ?? '' ), 0, 60 );
	}
	if ( ! empty( $raw['ticket_id'] ) ) {
		$spec['ticket_id'] = absint( $raw['ticket_id'] );
	}
	return $spec;
}

function dsc_handle() {
	if ( ! isset( $_POST['_wpnonce'] ) || ! wp_verify_nonce( wp_unslash( $_POST['_wpnonce'] ), 'digistore_notify_admin' ) ) {
		wp_die( esc_html__( 'Security check failed.', 'digistore' ), 403 );
	}
	if ( ! dsc_can_admin() ) {
		wp_die( esc_html__( 'Insufficient permissions.', 'digistore' ), 403 );
	}
	global $wpdb;
	$op  = sanitize_key( $_POST['dsc_op'] ?? '' );
	$id  = absint( $_POST['broadcast_id'] ?? 0 );
	$base = admin_url( 'admin.php?page=digistore-notifications' );
	$back = $base;
	$notice = '';

	$collect = function() {
		$types = function_exists( 'dsn_types' ) ? dsn_types() : array();
		$type  = sanitize_key( $_POST['type'] ?? 'announcement' );
		if ( ! isset( $types[ $type ] ) ) {
			$type = 'announcement';
		}
		$exp = sanitize_text_field( $_POST['expires_at'] ?? '' );
		if ( '' !== $exp && ! preg_match( '/^\d{4}-\d{2}-\d{2}(?:[ T]\d{2}:\d{2}(?::\d{2})?)?$/', $exp ) ) {
			$exp = '';
		}
		if ( '' !== $exp ) {
			if ( strlen( $exp ) === 10 ) {
				$exp .= ' 23:59:59';
			}
			$exp_dt = date_create_immutable( str_replace( 'T', ' ', $exp ), wp_timezone() );
			$exp    = $exp_dt ? gmdate( 'Y-m-d H:i:s', $exp_dt->getTimestamp() ) : '';
		}
		$prio = sanitize_key( $_POST['priority'] ?? 'normal' );
		if ( ! in_array( $prio, array( 'normal', 'important', 'urgent' ), true ) ) {
			$prio = 'normal';
		}
		return array(
			'title'       => mb_substr( sanitize_text_field( wp_unslash( $_POST['title'] ?? '' ) ), 0, 200 ),
			'message'     => sanitize_textarea_field( wp_unslash( $_POST['message'] ?? '' ) ),
			'type'        => $type,
			'icon'        => trim( preg_replace( '/[^a-z0-9\- ]/', '', strtolower( sanitize_text_field( $_POST['icon'] ?? '' ) ) ) ),
			'cta'         => mb_substr( sanitize_text_field( wp_unslash( $_POST['cta'] ?? '' ) ), 0, 120 ),
			'action_url'  => esc_url_raw( $_POST['action_url'] ?? '' ),
			'object_type' => sanitize_key( $_POST['object_type'] ?? '' ),
			'object_id'   => absint( $_POST['object_id'] ?? 0 ),
			'email'       => ! empty( $_POST['email'] ) ? 1 : 0,
			'priority'    => $prio,
			'expires_at'  => '' !== $exp ? $exp : null,
			'target'      => wp_json_encode( dsc_sanitize_spec( isset( $_POST['spec'] ) && is_array( $_POST['spec'] ) ? wp_unslash( $_POST['spec'] ) : array() ) ),
		);
	};

	switch ( $op ) {
		case 'save':
			$data = $collect();
			if ( '' === $data['title'] || '' === $data['message'] ) {
				$notice = __( 'Title and message are required.', 'digistore' );
				break;
			}
			if ( $id ) {
				$bc = dsc_get( $id );
				if ( ! $bc || ! in_array( $bc['status'], array( 'draft', 'scheduled' ), true ) ) {
					$notice = __( 'Only drafts or scheduled broadcasts can be edited.', 'digistore' );
					break;
				}
				$ok = $wpdb->update( dsc_table(), $data, array( 'id' => $id ) );
				$notice = false !== $ok ? __( 'Broadcast updated.', 'digistore' ) : sprintf( __( 'Update failed: %s', 'digistore' ), $wpdb->last_error );
				if ( false !== $ok ) {
					dsc_log( $id, 'updated' );
				}
				$back   = add_query_arg( 'broadcast', $id, $base );
			} else {
				$data['created_by'] = get_current_user_id();
				$data['status']     = 'draft';
				$ok = $wpdb->insert( dsc_table(), $data );
				if ( ! $ok ) {
					$notice = sprintf( __( 'Could not save: %s', 'digistore' ), $wpdb->last_error );
					break;
				}
				$id     = (int) $wpdb->insert_id;
				dsc_log( $id, 'created' );
				$notice = __( 'Draft saved.', 'digistore' );
				$back   = add_query_arg( 'broadcast', $id, $base );
			}
			break;
		case 'send':
			$bc = dsc_get( $id );
			if ( ! $bc || ! in_array( $bc['status'], array( 'draft', 'scheduled' ), true ) ) {
				$notice = __( 'This broadcast cannot be sent.', 'digistore' );
				break;
			}
			check_admin_referer( 'digistore_notify_send_' . $id, '_wpnonce_send' );
			$count = count( dsc_resolve( $bc['target'] ) );
			if ( 0 === $count ) {
				$notice = __( 'No recipients match this targeting.', 'digistore' );
				break;
			}
			if ( $count > DSC_BATCH ) {
				$wpdb->update( dsc_table(), array( 'status' => 'sending' ), array( 'id' => $id ) );
				wp_schedule_single_event( time() + 30, 'dsc_cron_dispatch', array( $id, 0 ) );
				dsc_log( $id, 'send_started', sprintf( __( '%d recipients (background)', 'digistore' ), $count ) );
				$notice = sprintf( __( 'Sending %d notifications in the background.', 'digistore' ), $count );
			} else {
				dsc_dispatch( $id, 0 );
				dsc_log( $id, 'send_started', sprintf( __( '%d recipients', 'digistore' ), $count ) );
				$notice = sprintf( __( 'Sent %d notifications.', 'digistore' ), $count );
			}
			$back = add_query_arg( 'broadcast', $id, $base );
			break;
		case 'schedule':
			$bc = dsc_get( $id );
			$when = sanitize_text_field( wp_unslash( $_POST['scheduled_at'] ?? '' ) );
			$dt   = $when ? date_create_immutable( str_replace( 'T', ' ', $when ), wp_timezone() ) : false;
			$ts   = $dt ? $dt->getTimestamp() : false;
			if ( ! $bc || ! $ts || $ts <= time() + 60 ) {
				$notice = __( 'Choose a future date and time (at least 1 minute ahead).', 'digistore' );
				break;
			}
			$wpdb->update( dsc_table(), array( 'status' => 'scheduled', 'scheduled_at' => gmdate( 'Y-m-d H:i:s', $ts ) ), array( 'id' => $id ) );
			wp_clear_scheduled_hook( 'dsc_cron_dispatch', array( $id, 0 ) );
			wp_schedule_single_event( $ts, 'dsc_cron_dispatch', array( $id, 0 ) );
			dsc_log( $id, 'scheduled', gmdate( 'Y-m-d H:i:s', $ts ) );
			$notice = __( 'Broadcast scheduled.', 'digistore' );
			$back   = add_query_arg( 'broadcast', $id, $base );
			break;
		case 'unschedule':
			$bc = dsc_get( $id );
			if ( $bc && 'scheduled' === $bc['status'] ) {
				wp_clear_scheduled_hook( 'dsc_cron_dispatch', array( $id, 0 ) );
				$wpdb->update( dsc_table(), array( 'status' => 'draft', 'scheduled_at' => null ), array( 'id' => $id ) );
				dsc_log( $id, 'unscheduled' );
				$notice = __( 'Schedule cancelled — back to draft.', 'digistore' );
			}
			$back = add_query_arg( 'broadcast', $id, $base );
			break;
		case 'duplicate':
			$bc = dsc_get( $id );
			if ( ! $bc ) {
				$notice = __( 'Not found.', 'digistore' );
				break;
			}
			unset( $bc['id'] );
			$bc['title'] .= ' ' . __( '(copy)', 'digistore' );
			$bc['status'] = 'draft';
			$bc['scheduled_at'] = null;
			$bc['recipients_total'] = $bc['sent_total'] = $bc['email_ok'] = $bc['email_fail'] = 0;
			$bc['created_by'] = get_current_user_id();
			$bc['created_at'] = current_time( 'mysql' );
			$bc['sent_at'] = null;
			$bc['history'] = null;
			unset( $bc['target'] );
			$orig = dsc_get( $id );
			$bc['target'] = wp_json_encode( $orig['target'] );
			$wpdb->insert( dsc_table(), $bc );
			$new_id = (int) $wpdb->insert_id;
			dsc_log( $new_id, 'created', sprintf( __( 'duplicated from #%d', 'digistore' ), $id ) );
			$notice = __( 'Duplicated as draft.', 'digistore' );
			$back   = add_query_arg( 'broadcast', $new_id, $base );
			break;
		case 'delete':
			$bc = dsc_get( $id );
			if ( $bc ) {
				wp_clear_scheduled_hook( 'dsc_cron_dispatch', array( $id, 0 ) );
				$wpdb->delete( dsc_table(), array( 'id' => $id ) );
				$notice = __( 'Broadcast deleted. Already-delivered customer notifications were kept.', 'digistore' );
			}
			break;
		case 'test':
			$bc = dsc_get( $id );
			if ( ! $bc ) {
				$notice = __( 'Save first, then send a test.', 'digistore' );
				break;
			}
			$uid = get_current_user_id();
			$ctx = dsc_context_for( $uid, $bc['target'] );
			$res = dsn_notify(
				$uid,
				$bc['type'],
				'[TEST] ' . dsc_replace_vars( $bc['title'], $uid, $ctx ),
				dsc_replace_vars( $bc['message'], $uid, $ctx ),
				array(
					'object_type' => $bc['object_type'], 'object_id' => absint( $bc['object_id'] ),
					'action_url' => $bc['action_url'], 'icon' => $bc['icon'], 'cta' => $bc['cta'],
					'broadcast_id' => 0, 'expires_at' => $bc['expires_at'], 'email' => true, 'force' => true,
				)
			);
			$notice = false !== $res ? __( 'Test notification sent to you.', 'digistore' ) : __( 'Test could not be sent (check your notification preferences).', 'digistore' );
			if ( false !== $res ) {
				dsc_log( $id, 'test_sent' );
			}
			$back   = add_query_arg( 'broadcast', $id, $base );
			break;
		default:
			$notice = __( 'Unknown action.', 'digistore' );
	}

	wp_safe_redirect( add_query_arg( 'dsc_notice', rawurlencode( $notice ), $back ) );
	exit;
}
