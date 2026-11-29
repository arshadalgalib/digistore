<?php
/**
 * DigiStore — Secure Digital Downloads bootstrap
 *
 * @package DigiStore
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'WooCommerce' ) ) {
	return;
}

require_once __DIR__ . '/downloads.php';
require_once __DIR__ . '/admin.php';
require_once __DIR__ . '/center.php';

add_action( 'wp_enqueue_scripts', function() {
	if ( ! is_user_logged_in() ) {
		return;
	}
	$is_account = ( function_exists( 'is_account_page' ) && is_account_page() ) || ( isset( $_GET['acc'] ) && 'downloads' === sanitize_key( $_GET['acc'] ) );
	if ( ! $is_account ) {
		return;
	}
	wp_enqueue_style( 'dsd-center', get_template_directory_uri() . '/inc/downloads/center.css', array(), DSD_VERSION );
}, 26 );
