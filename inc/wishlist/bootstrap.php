<?php
/**
 * DigiStore — Advanced Wishlist bootstrap
 *
 * @package DigiStore
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/wishlist.php';

add_action( 'wp_enqueue_scripts', function() {
	if ( ! dsw_is_enabled() ) {
		return;
	}
	$is_shared = ! empty( $_GET['dsw_share'] );
	if ( $is_shared ) {
		wp_enqueue_style( 'digistore-account', get_template_directory_uri() . '/assets/css/account.css', array(), defined( 'DIGISTORE_VERSION' ) ? DIGISTORE_VERSION : DSW_VERSION );
		wp_enqueue_style( 'dsw-list', get_template_directory_uri() . '/inc/wishlist/wishlist.css', array( 'digistore-account' ), DSW_VERSION );
		return;
	}
	if ( ! is_user_logged_in() ) {
		return;
	}
	$is_account = ( function_exists( 'is_account_page' ) && is_account_page() ) || ( isset( $_GET['acc'] ) && 'wishlist' === sanitize_key( $_GET['acc'] ) );
	if ( ! $is_account ) {
		return;
	}
	wp_enqueue_style( 'dsw-list', get_template_directory_uri() . '/inc/wishlist/wishlist.css', array(), DSW_VERSION );
	wp_enqueue_script( 'dsw-list', get_template_directory_uri() . '/inc/wishlist/wishlist.js', array(), DSW_VERSION, true );
	wp_localize_script(
		'dsw-list',
		'dswData',
		array(
			'ajaxUrl' => admin_url( 'admin-ajax.php' ),
			'nonce'   => wp_create_nonce( DSW_NONCE ),
		)
	);
}, 26 );
