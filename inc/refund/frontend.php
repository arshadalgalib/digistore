<?php
/**
 * DigiStore — Refund Request Center: frontend helpers
 *
 * Shared formatting helpers for the My Account refund panel.
 * The panel markup itself lives in frontend-panel.php and is rendered
 * through the `digistore_refund_render` action (see hooks.php).
 *
 * @package DigiStore
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function dsr_badge( $status ) {
	return sprintf(
		'<span class="dsr-badge dsr-status-%s">%s</span>',
		esc_attr( $status ),
		esc_html( dsr_status_label( $status ) )
	);
}

function dsr_money( $amount ) {
	return function_exists( 'wc_price' ) ? wc_price( (float) $amount ) : esc_html( (string) $amount );
}

/**
 * Link to the support ticket attached to a request (customer context).
 */
function dsr_ticket_link( $request ) {
	$ticket_id = absint( $request['ticket_id'] ?? 0 );
	if ( ! $ticket_id ) {
		return '';
	}
	if ( function_exists( 'dsp_account_url' ) ) {
		$url = dsp_account_url( array( 'ticket' => $ticket_id ) );
	} else {
		$url = dsr_account_url();
	}
	return sprintf(
		'<a class="dsr-ticket-link" href="%s">%s</a>',
		esc_url( $url ),
		esc_html( sprintf( __( 'Support ticket #%d', 'digistore' ), $ticket_id ) )
	);
}

/**
 * Download URL for a refund attachment (nonce-protected).
 */
function dsr_download_url( $attachment_id ) {
	return add_query_arg(
		array(
			'action'        => 'dsr_download',
			'attachment_id' => absint( $attachment_id ),
			'nonce'         => wp_create_nonce( DSR_NONCE ),
		),
		admin_url( 'admin-ajax.php' )
	);
}
