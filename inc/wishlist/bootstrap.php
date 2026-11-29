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
	if ( ! dsw_is_enabled() || ! is_user_logged_in() ) {
		return;
	}
	$is_account = ( function_exists( 'is_account_page' ) && is_account_page() ) || ( isset( $_GET['acc'] ) && 'wishlist' === sanitize_key( $_GET['acc'] ) );
	if ( ! $is_account ) {
		return;
	}
	wp_enqueue_style( 'dsw-list', get_template_directory_uri() . '/inc/wishlist/wishlist.css', array(), DSW_VERSION );
	wp_enqueue_script( 'dsw-list', get_template_directory_uri() . '/inc/wishlist/wishlist.js', array(), DSW_VERSION, true );
}, 26 );
