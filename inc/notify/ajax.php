<?php
/**
 * DigiStore — Notification Center: AJAX + assets + bootstrap
 *
 * @package DigiStore
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function dsn_verify_nonce() {
	$nonce = isset( $_REQUEST['nonce'] ) ? wp_unslash( $_REQUEST['nonce'] ) : '';
	if ( '' === $nonce && isset( $_REQUEST['_wpnonce'] ) ) {
		$nonce = wp_unslash( $_REQUEST['_wpnonce'] );
	}
	if ( ! wp_verify_nonce( $nonce, DSN_NONCE ) ) {
		wp_send_json_error( array( 'message' => __( 'Security check failed.', 'digistore' ) ), 403 );
	}
}

add_action( 'wp_ajax_dsn_read', function() {
	dsn_verify_nonce();
	if ( ! is_user_logged_in() ) {
		wp_send_json_error( array( 'message' => __( 'Please log in.', 'digistore' ) ), 401 );
	}
	$ok = dsn_mark_read( absint( $_POST['note_id'] ?? 0 ), get_current_user_id() );
	wp_send_json_success( array( 'read' => $ok, 'unread' => dsn_unread_count( get_current_user_id() ) ) );
} );

add_action( 'wp_ajax_dsn_read_all', function() {
	dsn_verify_nonce();
	if ( ! is_user_logged_in() ) {
		wp_send_json_error( array( 'message' => __( 'Please log in.', 'digistore' ) ), 401 );
	}
	dsn_mark_all_read( get_current_user_id() );
	wp_send_json_success( array( 'unread' => 0 ) );
} );

add_action( 'wp_ajax_dsn_delete', function() {
	dsn_verify_nonce();
	if ( ! is_user_logged_in() ) {
		wp_send_json_error( array( 'message' => __( 'Please log in.', 'digistore' ) ), 401 );
	}
	$ok = dsn_delete( absint( $_POST['note_id'] ?? 0 ), get_current_user_id() );
	wp_send_json_success( array( 'deleted' => $ok, 'unread' => dsn_unread_count( get_current_user_id() ) ) );
} );

add_action( 'wp_ajax_dsn_prefs', function() {
	dsn_verify_nonce();
	if ( ! is_user_logged_in() ) {
		wp_send_json_error( array( 'message' => __( 'Please log in.', 'digistore' ) ), 401 );
	}
	$uid     = get_current_user_id();
	$posted  = isset( $_POST['prefs'] ) && is_array( $_POST['prefs'] ) ? wp_unslash( $_POST['prefs'] ) : array();
	$allowed = array_keys( dsn_default_prefs() );
	$prefs   = dsn_default_prefs();
	foreach ( $allowed as $key ) {
		$prefs[ $key ] = ! empty( $posted[ $key ] ) ? 1 : 0;
	}
	update_user_meta( $uid, 'digistore_ntf_prefs', $prefs );
	wp_send_json_success( array( 'message' => __( 'Preferences saved.', 'digistore' ) ) );
} );

/* Poll unread count (lightweight, cached per minute). */
add_action( 'wp_ajax_dsn_count', function() {
	dsn_verify_nonce();
	if ( ! is_user_logged_in() ) {
		wp_send_json_error( array(), 401 );
	}
	$uid = get_current_user_id();
	$key = 'dsn_count_' . $uid;
	$count = get_transient( $key );
	if ( false === $count ) {
		$count = dsn_unread_count( $uid );
		set_transient( $key, $count, MINUTE_IN_SECONDS );
	}
	wp_send_json_success( array( 'unread' => (int) $count ) );
} );

add_action( 'dsn_created', function( $note_id, $user_id ) {
	delete_transient( 'dsn_count_' . absint( $user_id ) );
}, 10, 2 );
add_action( 'dsn_read', function( $note_id, $user_id ) {
	delete_transient( 'dsn_count_' . absint( $user_id ) );
}, 10, 2 );

/* Assets: bell everywhere for logged-in users, panel JS on account page. */
add_action( 'wp_enqueue_scripts', function() {
	if ( ! dsn_is_enabled() || ! is_user_logged_in() ) {
		return;
	}
	wp_enqueue_style( 'dsn-center', get_template_directory_uri() . '/inc/notify/center.css', array(), DSN_VERSION );
	wp_enqueue_script( 'dsn-center', get_template_directory_uri() . '/inc/notify/center.js', array(), DSN_VERSION, true );
	wp_localize_script(
		'dsn-center',
		'dsnCenter',
		array(
			'ajaxUrl'  => admin_url( 'admin-ajax.php' ),
			'nonce'    => wp_create_nonce( DSN_NONCE ),
			'pollSecs' => max( 60, (int) get_theme_mod( 'dsn_poll_secs', 120 ) ),
		)
	);
}, 26 );

/* My Account integration. */
function digistore_notify_render() {
	require __DIR__ . '/panel.php';
}
add_action( 'digistore_notify_render', 'digistore_notify_render' );
