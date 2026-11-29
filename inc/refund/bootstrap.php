<?php
/**
 * DigiStore — Refund Request Center: Bootstrap
 *
 * Loads the refund module and wires it into WooCommerce + My Account + Support Desk.
 *
 * @package DigiStore
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'WooCommerce' ) ) {
	return;
}

define( 'DSR_VERSION', '1.0.0' );
define( 'DSR_DB_OPTION', 'dsr_db_version' );
define( 'DSR_NONCE', 'digistore_refund' );
define( 'DSR_DIR', __DIR__ );
define( 'DSR_URI', get_template_directory_uri() . '/inc/refund' );

require_once DSR_DIR . '/schema.php';
require_once DSR_DIR . '/core.php';
require_once DSR_DIR . '/wc.php';
require_once DSR_DIR . '/notify.php';
require_once DSR_DIR . '/ajax.php';
require_once DSR_DIR . '/settings.php';
require_once DSR_DIR . '/admin.php';
require_once DSR_DIR . '/hooks.php';
require_once DSR_DIR . '/frontend.php';

/**
 * Install / upgrade the refund module schema when the version changes.
 */
function dsr_maybe_install() {
	if ( get_option( DSR_DB_OPTION ) !== DSR_VERSION ) {
		dsr_install_schema();
	}
}
add_action( 'init', 'dsr_maybe_install', 6 );

/**
 * Enqueue frontend assets on My Account / shop pages that need them.
 */
function dsr_frontend_assets() {
	$is_account = is_page_template( 'page-my-account.php' ) || ( function_exists( 'is_account_page' ) && is_account_page() );
	$wants_refund = isset( $_GET['acc'] ) && 'refunds' === sanitize_key( $_GET['acc'] );
	if ( ! ( $is_account || $wants_refund || is_singular( 'product' ) ) ) {
		return;
	}
	if ( ! is_user_logged_in() ) {
		return;
	}
	wp_enqueue_style( 'dsr-frontend', DSR_URI . '/frontend.css', array(), DSR_VERSION );
	wp_enqueue_script( 'dsr-frontend', DSR_URI . '/frontend.js', array( 'jquery' ), DSR_VERSION, true );
	wp_localize_script( 'dsr-frontend', 'dsrFrontend', array(
		'ajaxUrl' => admin_url( 'admin-ajax.php' ),
		'nonce'   => wp_create_nonce( DSR_NONCE ),
		'strings' => array(
			'confirmCancel' => esc_html__( 'Cancel this refund request?', 'digistore' ),
			'processing'    => esc_html__( 'Processing…', 'digistore' ),
			'submit'        => esc_html__( 'Submit Request', 'digistore' ),
			'error'         => esc_html__( 'Something went wrong. Please try again.', 'digistore' ),
			'noAmount'      => esc_html__( 'Enter a valid refund amount.', 'digistore' ),
		),
	) );
}
add_action( 'wp_enqueue_scripts', 'dsr_frontend_assets', 25 );

/**
 * Enqueue admin assets on the refund admin screens.
 */
function dsr_admin_assets( $hook ) {
	if ( false === strpos( $hook, 'digistore-refunds' ) ) {
		return;
	}
	wp_enqueue_style( 'dsr-admin', DSR_URI . '/admin.css', array(), DSR_VERSION );
	wp_enqueue_script( 'dsr-admin', DSR_URI . '/admin.js', array( 'jquery' ), DSR_VERSION, true );
	wp_localize_script( 'dsr-admin', 'dsrAdmin', array(
		'ajaxUrl' => admin_url( 'admin-ajax.php' ),
		'nonce'   => wp_create_nonce( DSR_NONCE ),
		'i18n'    => array(
			'processing' => esc_html__( 'Processing…', 'digistore' ),
			'confirm'    => esc_html__( 'Are you sure?', 'digistore' ),
			'error'      => esc_html__( 'Request failed.', 'digistore' ),
		),
	) );
}
add_action( 'admin_enqueue_scripts', 'dsr_admin_assets', 25 );