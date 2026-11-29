<?php
/**
 * DigiStore — Refund Request Center: Customizer settings (Refund Settings)
 *
 * Registers under Appearance → Customize → DigiStore Theme Options.
 * Uses the shared digistore_add() helper from inc/customizer.php.
 *
 * @package DigiStore
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'customize_register', 'dsr_customize_register', 30 );

function dsr_customize_register( $wp_customize ) {

	if ( ! function_exists( 'digistore_add' ) ) {
		return;
	}
	$S = 's_pf_refunds';

	// General.
	digistore_add( $wp_customize, 'dsr_enabled', $S, __( 'Enable Refund Requests', 'digistore' ), 'checkbox', true, 'digistore_sanitize_checkbox' );

	// Eligibility.
	digistore_add( $wp_customize, 'dsr_window_days', $S, __( 'Refund window (days, 0 = unlimited)', 'digistore' ), 'number', 30, 'absint', array( 'requires' => 'dsr_enabled', 'input_attrs' => array( 'min' => 0, 'max' => 365, 'step' => 1 ) ) );
	digistore_add( $wp_customize, 'dsr_eligible_statuses', $S, __( 'Eligible order statuses (comma-separated)', 'digistore' ), 'text', 'completed,processing,on-hold', 'sanitize_text_field', array( 'requires' => 'dsr_enabled' ) );
	digistore_add( $wp_customize, 'dsr_min_amount', $S, __( 'Minimum refund amount (0 = none)', 'digistore' ), 'number', 0, 'absint', array( 'requires' => 'dsr_enabled' ) );
	digistore_add( $wp_customize, 'dsr_max_amount', $S, __( 'Maximum refund amount (0 = none)', 'digistore' ), 'number', 0, 'absint', array( 'requires' => 'dsr_enabled' ) );
	digistore_add( $wp_customize, 'dsr_allowed_types', $S, __( 'Eligible product types (comma-separated, empty = all)', 'digistore' ), 'text', '', 'sanitize_text_field', array( 'requires' => 'dsr_enabled' ) );
	digistore_add( $wp_customize, 'dsr_excluded_cats', $S, __( 'Excluded product category IDs (comma-separated)', 'digistore' ), 'text', '', 'sanitize_text_field', array( 'requires' => 'dsr_enabled' ) );
	digistore_add( $wp_customize, 'dsr_block_after_download', $S, __( 'Block refunds after download (digital products)', 'digistore' ), 'checkbox', false, 'digistore_sanitize_checkbox', array( 'requires' => 'dsr_enabled' ) );
	digistore_add( $wp_customize, 'dsr_max_per_order', $S, __( 'Max requests per order (0 = unlimited)', 'digistore' ), 'number', 0, 'absint', array( 'requires' => 'dsr_enabled' ) );
	digistore_add( $wp_customize, 'dsr_max_per_item', $S, __( 'Max requests per order item', 'digistore' ), 'number', 1, 'absint', array( 'requires' => 'dsr_enabled' ) );
	digistore_add( $wp_customize, 'dsr_allow_rerequest', $S, __( 'Allow new requests for already-refunded items', 'digistore' ), 'checkbox', false, 'digistore_sanitize_checkbox', array( 'requires' => 'dsr_enabled' ) );
	digistore_add( $wp_customize, 'dsr_allow_partial', $S, __( 'Allow partial refunds', 'digistore' ), 'checkbox', true, 'digistore_sanitize_checkbox', array( 'requires' => 'dsr_enabled' ) );
	digistore_add( $wp_customize, 'dsr_allow_cancel', $S, __( 'Customers can cancel pending requests', 'digistore' ), 'checkbox', true, 'digistore_sanitize_checkbox', array( 'requires' => 'dsr_enabled' ) );
	digistore_add( $wp_customize, 'dsr_support_approval', $S, __( 'Require support ticket before refund (advisory flag)', 'digistore' ), 'checkbox', false, 'digistore_sanitize_checkbox', array( 'requires' => 'dsr_enabled' ) );

	// Form.
	digistore_add( $wp_customize, 'dsr_reasons', $S, __( 'Refund reasons (one per line: key:Label)', 'digistore' ), 'textarea', "defective_or_broken:Defective or broken\nnot_as_described:Not as described\ndoes_not_work:Does not work as documented\naccidental_purchase:Accidental purchase\nfound_better:Found a better alternative\nperformance:Performance issues\nsupport_issue:Unresolved support issue\nother:Other", 'digistore_sanitize_textarea', array( 'requires' => 'dsr_enabled' ) );
	digistore_add( $wp_customize, 'dsr_require_description', $S, __( 'Require detailed explanation', 'digistore' ), 'checkbox', true, 'digistore_sanitize_checkbox', array( 'requires' => 'dsr_enabled' ) );
	digistore_add( $wp_customize, 'dsr_attach_limit', $S, __( 'Max attachments per request', 'digistore' ), 'number', 4, 'absint', array( 'requires' => 'dsr_enabled', 'input_attrs' => array( 'min' => 0, 'max' => 10, 'step' => 1 ) ) );
	digistore_add( $wp_customize, 'dsr_attach_max_mb', $S, __( 'Max file size (MB)', 'digistore' ), 'number', 5, 'absint', array( 'requires' => 'dsr_enabled', 'input_attrs' => array( 'min' => 1, 'max' => 50, 'step' => 1 ) ) );

	// Policy text shown to customers.
	digistore_add( $wp_customize, 'dsr_policy_text', $S, __( 'Refund policy text (shown on the refund page)', 'digistore' ), 'textarea', 'Digital products come with a 30-day money-back guarantee if the item is broken, misdescribed or does not work as documented.', 'digistore_sanitize_textarea', array( 'requires' => 'dsr_enabled' ) );
	digistore_add( $wp_customize, 'dsr_new_btn_label', $S, __( '"New request" button label', 'digistore' ), 'text', 'New Refund Request', 'sanitize_text_field', array( 'requires' => 'dsr_enabled' ) );
	digistore_add( $wp_customize, 'dsr_product_btn_label', $S, __( 'Product page button label', 'digistore' ), 'text', 'Request a Refund', 'sanitize_text_field', array( 'requires' => 'dsr_enabled' ) );
	digistore_add( $wp_customize, 'dsr_show_product_btn', $S, __( 'Show refund button on product pages', 'digistore' ), 'checkbox', true, 'digistore_sanitize_checkbox', array( 'requires' => 'dsr_enabled' ) );

	// Status labels (empty = default).
	foreach ( array( 'pending', 'under_review', 'info_requested', 'approved', 'partially_refunded', 'refunded', 'rejected', 'cancelled' ) as $st ) {
		digistore_add( $wp_customize, 'dsr_label_' . $st, $S, sprintf( __( 'Status label: %s (empty = default)', 'digistore' ), $st ), 'text', '', 'sanitize_text_field', array( 'requires' => 'dsr_enabled' ) );
	}

	// Notifications.
	foreach ( array( 'submitted', 'under_review', 'info_requested', 'approved', 'partial_approved', 'refunded', 'rejected', 'cancelled', 'responded' ) as $ev ) {
		digistore_add( $wp_customize, 'dsr_notify_' . $ev, $S, sprintf( __( 'Notify: %s', 'digistore' ), $ev ), 'checkbox', true, 'digistore_sanitize_checkbox', array( 'requires' => 'dsr_enabled' ) );
	}
}
