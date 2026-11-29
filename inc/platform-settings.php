<?php
/**
 * DigiStore — Customer Platform Customizer settings
 *
 * Appearance → Customize → DigiStore Theme Options → Customer Platform.
 * Uses the shared digistore_add() helper.
 *
 * @package DigiStore
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'customize_register', 'digistore_platform_customize', 30 );

function digistore_platform_customize( $wp_customize ) {
	if ( ! function_exists( 'digistore_add' ) ) {
		return;
	}

	/* Notifications. */
	digistore_add( $wp_customize, 'dsn_enabled', 's_pf_notify', __( 'Enable Notification Center', 'digistore' ), 'checkbox', true, 'digistore_sanitize_checkbox' );
	digistore_add( $wp_customize, 'dsn_show_bell', 's_pf_notify', __( 'Show header notification bell', 'digistore' ), 'checkbox', true, 'digistore_sanitize_checkbox', array( 'requires' => 'dsn_enabled' ) );
	digistore_add( $wp_customize, 'dsn_dropdown_limit', 's_pf_notify', __( 'Dropdown preview items (3–10)', 'digistore' ), 'number', 5, 'absint', array( 'requires' => 'dsn_enabled', 'input_attrs' => array( 'min' => 3, 'max' => 10, 'step' => 1 ) ) );
	digistore_add( $wp_customize, 'dsn_poll_secs', 's_pf_notify', __( 'Badge refresh interval (seconds, min 60)', 'digistore' ), 'number', 120, 'absint', array( 'requires' => 'dsn_enabled', 'input_attrs' => array( 'min' => 60, 'max' => 900, 'step' => 30 ) ) );

	/* Wishlist. */
	digistore_add( $wp_customize, 'dsw_enabled', 's_pf_wishlist', __( 'Enable advanced wishlist', 'digistore' ), 'checkbox', true, 'digistore_sanitize_checkbox' );
	digistore_add( $wp_customize, 'dsw_show_header_icon', 's_pf_wishlist', __( 'Show header wishlist icon', 'digistore' ), 'checkbox', true, 'digistore_sanitize_checkbox', array( 'requires' => 'dsw_enabled' ) );
	digistore_add( $wp_customize, 'dsw_allow_share', 's_pf_wishlist', __( 'Allow public wishlist sharing', 'digistore' ), 'checkbox', true, 'digistore_sanitize_checkbox', array( 'requires' => 'dsw_enabled' ) );
	digistore_add( $wp_customize, 'dsw_drop_threshold', 's_pf_wishlist', __( 'Price-drop alert minimum amount (0 = any drop)', 'digistore' ), 'number', 0, 'absint', array( 'requires' => 'dsw_enabled' ) );

	/* Downloads. */
	digistore_add( $wp_customize, 'dsd_enabled', 's_pf_downloads', __( 'Enable secure downloads', 'digistore' ), 'checkbox', true, 'digistore_sanitize_checkbox' );
	digistore_add( $wp_customize, 'dsd_limit', 's_pf_downloads', __( 'Max downloads per product per customer (0 = unlimited)', 'digistore' ), 'number', 0, 'absint', array( 'requires' => 'dsd_enabled' ) );

	/* Product health. */
	digistore_add( $wp_customize, 'dsh_enabled', 's_woo_health', __( 'Enable product health section', 'digistore' ), 'checkbox', true, 'digistore_sanitize_checkbox' );
	digistore_add( $wp_customize, 'dsh_section_title', 's_woo_health', __( 'Health section title', 'digistore' ), 'text', 'Product health & status', 'sanitize_text_field', array( 'requires' => 'dsh_enabled' ) );
	digistore_add( $wp_customize, 'dsh_show_fields', 's_woo_health', __( 'Health fields (comma-separated)', 'digistore' ), 'text', 'version,updated,compatibility,issues,support', 'sanitize_text_field', array( 'requires' => 'dsh_enabled' ) );
	digistore_add( $wp_customize, 'dsh_label_version', 's_woo_health', __( 'Label: version', 'digistore' ), 'text', 'Current version', 'sanitize_text_field', array( 'requires' => 'dsh_enabled' ) );
	digistore_add( $wp_customize, 'dsh_label_updated', 's_woo_health', __( 'Label: last updated', 'digistore' ), 'text', 'Last updated', 'sanitize_text_field', array( 'requires' => 'dsh_enabled' ) );
	digistore_add( $wp_customize, 'dsh_label_compat', 's_woo_health', __( 'Label: compatibility', 'digistore' ), 'text', 'Compatibility', 'sanitize_text_field', array( 'requires' => 'dsh_enabled' ) );
	digistore_add( $wp_customize, 'dsh_label_issues', 's_woo_health', __( 'Label: known issues', 'digistore' ), 'text', 'Known issues', 'sanitize_text_field', array( 'requires' => 'dsh_enabled' ) );
	digistore_add( $wp_customize, 'dsh_label_support', 's_woo_health', __( 'Label: support status', 'digistore' ), 'text', 'Support status', 'sanitize_text_field', array( 'requires' => 'dsh_enabled' ) );
	digistore_add( $wp_customize, 'dsh_label_security', 's_woo_health', __( 'Label: security', 'digistore' ), 'text', 'Security status', 'sanitize_text_field', array( 'requires' => 'dsh_enabled' ) );
	digistore_add( $wp_customize, 'dsh_label_wp', 's_woo_health', __( 'Label: WordPress', 'digistore' ), 'text', 'WordPress', 'sanitize_text_field', array( 'requires' => 'dsh_enabled' ) );
	digistore_add( $wp_customize, 'dsh_label_php', 's_woo_health', __( 'Label: PHP', 'digistore' ), 'text', 'PHP', 'sanitize_text_field', array( 'requires' => 'dsh_enabled' ) );
	digistore_add( $wp_customize, 'dsh_label_docs', 's_woo_health', __( 'Label: documentation', 'digistore' ), 'text', 'Documentation', 'sanitize_text_field', array( 'requires' => 'dsh_enabled' ) );
}
