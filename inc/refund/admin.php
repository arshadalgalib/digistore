<?php
/**
 * DigiStore — Refund Request Center: Staff admin UI
 *
 * View/search/filter all requests; approve (full/partial), reject, cancel,
 * internal notes, customer responses, native WooCommerce refund processing,
 * ticket conversion and the full audit history.
 *
 * All writes go through admin-post.php with DSR_NONCE + dsr_is_staff().
 *
 * @package DigiStore
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'admin_menu', function() {
	add_menu_page(
		__( 'Refund Requests', 'digistore' ),
		__( 'Refunds', 'digistore' ),
		apply_filters( 'dsr_admin_capability', 'manage_woocommerce' ),
		'digistore-refunds',
		'dsr_admin_page',
		'dashicons-money-alt',
		57
	);
} );

/* ------------------------------------------------------------------ */
/* Admin writes (admin-post.php)                                       */
/* ------------------------------------------------------------------ */

add_action( 'admin_post_dsr_admin', 'dsr_admin_handle' );

function dsr_admin_handle() {
	if ( ! isset( $_POST['_wpnonce'] ) || ! wp_verify_nonce( wp_unslash( $_POST['_wpnonce'] ), DSR_NONCE ) ) {
		wp_die( esc_html__( 'Security check failed.', 'digistore' ), 403 );
	}
	if ( ! dsr_is_staff() ) {
		wp_die( esc_html__( 'Insufficient permissions.', 'digistore' ), 403 );
	}
	$sub_action = isset( $_POST['dsr_action'] ) ? sanitize_key( $_POST['dsr_action'] ) : '';
	$request_id = absint( $_POST['refund_id'] ?? 0 );
	$redirect   = admin_url( 'admin.php?page=digistore-refunds' . ( $request_id ? '&refund=' . $request_id : '' ) );
	$notice     = '';
	$staff_id   = get_current_user_id();

	switch ( $sub_action ) {
		case 'review':
			$r = dsr_set_status( $request_id, 'under_review', $staff_id );
			$notice = is_wp_error( $r ) ? $r->get_error_message() : __( 'Request marked as under review.', 'digistore' );
			break;
		case 'info':
			$note = sanitize_textarea_field( wp_unslash( $_POST['note'] ?? '' ) );
			$r = dsr_set_status( $request_id, 'info_requested', $staff_id, $note );
			$notice = is_wp_error( $r ) ? $r->get_error_message() : __( 'Additional information requested from the customer.', 'digistore' );
			break;
		case 'approve':
			$amount = isset( $_POST['amount'] ) ? (float) $_POST['amount'] : 0;
			$resp   = sanitize_textarea_field( wp_unslash( $_POST['response'] ?? '' ) );
			$r = dsr_approve( $request_id, $amount, $staff_id, $resp );
			$notice = is_wp_error( $r ) ? $r->get_error_message() : __( 'Request approved. Process the refund to move money.', 'digistore' );
			break;
		case 'reject':
			$note = sanitize_textarea_field( wp_unslash( $_POST['note'] ?? '' ) );
			if ( '' === $note ) {
				$notice = __( 'A rejection reason is required.', 'digistore' );
				break;
			}
			$r = dsr_set_status( $request_id, 'rejected', $staff_id, $note );
			$notice = is_wp_error( $r ) ? $r->get_error_message() : __( 'Request rejected and customer notified.', 'digistore' );
			break;
		case 'cancel':
			$r = dsr_set_status( $request_id, 'cancelled', $staff_id, sanitize_textarea_field( wp_unslash( $_POST['note'] ?? '' ) ) );
			$notice = is_wp_error( $r ) ? $r->get_error_message() : __( 'Request cancelled.', 'digistore' );
			break;
		case 'reopen':
			$r = dsr_set_status( $request_id, 'under_review', $staff_id, sanitize_textarea_field( wp_unslash( $_POST['note'] ?? '' ) ) );
			$notice = is_wp_error( $r ) ? $r->get_error_message() : __( 'Request reopened.', 'digistore' );
			break;
		case 'note':
			$r = dsr_add_note( $request_id, sanitize_textarea_field( wp_unslash( $_POST['note'] ?? '' ) ), $staff_id );
			$notice = is_wp_error( $r ) ? $r->get_error_message() : __( 'Internal note added.', 'digistore' );
			break;
		case 'respond':
			$r = dsr_respond( $request_id, sanitize_textarea_field( wp_unslash( $_POST['response'] ?? '' ) ), $staff_id );
			$notice = is_wp_error( $r ) ? $r->get_error_message() : __( 'Response sent to the customer.', 'digistore' );
			break;
		case 'process':
			check_admin_referer( DSR_NONCE . '_process_' . $request_id, '_wpnonce_process' );
			$r = dsr_process_refund( $request_id, $staff_id );
			$notice = is_wp_error( $r ) ? $r->get_error_message() : __( 'WooCommerce refund processed.', 'digistore' );
			break;
		case 'to_ticket':
			$r = dsr_admin_to_ticket( $request_id, $staff_id, sanitize_textarea_field( wp_unslash( $_POST['note'] ?? '' ) ) );
			$notice = is_wp_error( $r ) ? $r->get_error_message() : sprintf( __( 'Converted to support ticket #%d.', 'digistore' ), (int) $r );
			break;
		default:
			$notice = __( 'Unknown action.', 'digistore' );
	}

	$redirect = add_query_arg( 'dsr_notice', rawurlencode( $notice ), $redirect );
	wp_safe_redirect( $redirect );
	exit;
}

/**
 * Staff: convert a refund request into a support ticket for discussion.
 */
function dsr_admin_to_ticket( $request_id, $staff_id, $note = '' ) {
	global $wpdb;
	$row = dsr_get_request( absint( $request_id ) );
	if ( ! $row ) {
		return new WP_Error( 'not_found', __( 'Refund request not found.', 'digistore' ) );
	}
	if ( ! function_exists( 'dsp_create_ticket' ) ) {
		return new WP_Error( 'no_tickets', __( 'Support ticket system is unavailable.', 'digistore' ) );
	}
	if ( (int) $row['ticket_id'] > 0 ) {
		return new WP_Error( 'exists', __( 'This request already has a linked ticket.', 'digistore' ) );
	}
	$customer = get_userdata( absint( $row['customer_id'] ) );
	$body     = sprintf(
		"Refund %s — %s\nOrder #%d · Requested %s\n\n%s",
		$row['number'],
		dsr_reason_label( $row['reason'] ),
		absint( $row['order_id'] ),
		dsr_plain_price( (float) $row['requested_amount'] ),
		$row['description']
	);
	if ( '' !== $note ) {
		$body .= "\n\nStaff: " . $note;
	}
	$ticket_id = dsp_create_ticket(
		array(
			'user_id'    => absint( $row['customer_id'] ),
			'subject'    => sprintf( __( 'Refund %s needs discussion', 'digistore' ), $row['number'] ),
			'message'    => $body,
			'category'   => 'billing',
			'priority'   => 'high',
			'product_id' => absint( $row['product_id'] ),
			'order_id'   => absint( $row['order_id'] ),
			'source'     => 'refund',
			'notify'     => false,
		)
	);
	if ( is_wp_error( $ticket_id ) ) {
		return $ticket_id;
	}
	$wpdb->update( dsr_table( 'requests' ), array( 'ticket_id' => absint( $ticket_id ) ), array( 'id' => absint( $row['id'] ) ) );
	$email_note = $customer ? $customer->user_email : '';
	dsr_audit( absint( $row['id'] ), 'ticket_linked', $row['status'], $row['status'], 0, sprintf( __( 'Ticket created by staff (%s)', 'digistore' ), $email_note ), $staff_id, 'staff' );
	do_action( 'dsr_ticket_created', absint( $row['id'] ), absint( $ticket_id ), $staff_id );
	return absint( $ticket_id );
}

/* ------------------------------------------------------------------ */
/* Admin page                                                          */
/* ------------------------------------------------------------------ */

function dsr_admin_page() {
	if ( ! dsr_is_staff() ) {
		wp_die( esc_html__( 'Insufficient permissions.', 'digistore' ) );
	}

	$notice = isset( $_GET['dsr_notice'] ) ? sanitize_text_field( wp_unslash( $_GET['dsr_notice'] ) ) : '';
	$status_filter   = sanitize_key( $_GET['status'] ?? '' );
	$search          = sanitize_text_field( wp_unslash( $_GET['s'] ?? '' ) );
	$customer_filter = absint( $_GET['customer'] ?? 0 );
	$product_filter  = absint( $_GET['product'] ?? 0 );
	$date_from       = sanitize_text_field( $_GET['date_from'] ?? '' );
	$date_to         = sanitize_text_field( $_GET['date_to'] ?? '' );
	$page            = max( 1, (int) ( $_GET['paged'] ?? 1 ) );

	$result = dsr_list(
		array(
			'viewer_id'   => get_current_user_id(),
			'page'        => $page,
			'per_page'    => 25,
			'status'      => $status_filter,
			'search'      => $search,
			'customer_id' => $customer_filter,
			'product_id'  => $product_filter,
			'date_from'   => $date_from,
			'date_to'     => $date_to,
		)
	);

	$selected = null;
	if ( ! empty( $_GET['refund'] ) ) {
		$selected = dsr_get_request( absint( $_GET['refund'] ) );
	}

	$statuses = dsr_statuses();
	$stats    = dsr_stats();
	$nonce    = wp_create_nonce( DSR_NONCE );
	?>
	<div class="wrap dsr-admin">
		<h1 class="wp-heading-inline"><?php esc_html_e( 'Refund Requests', 'digistore' ); ?></h1>
		<?php if ( $notice ) : ?>
			<div class="notice notice-info is-dismissible"><p><?php echo esc_html( $notice ); ?></p></div>
		<?php endif; ?>

		<div class="dsr-stat-row">
			<div class="dsr-stat"><strong><?php echo esc_html( $stats['total'] ); ?></strong><span><?php esc_html_e( 'Total', 'digistore' ); ?></span></div>
			<div class="dsr-stat"><strong><?php echo esc_html( $stats['open'] ); ?></strong><span><?php esc_html_e( 'Open', 'digistore' ); ?></span></div>
			<div class="dsr-stat"><strong><?php echo wp_kses_post( wc_price( (float) $stats['refunded_total'] ) ); ?></strong><span><?php esc_html_e( 'Refunded', 'digistore' ); ?></span></div>
		</div>

		<form method="get" class="dsr-filters">
			<input type="hidden" name="page" value="digistore-refunds">
			<input type="search" name="s" value="<?php echo esc_attr( $search ); ?>" placeholder="<?php esc_attr_e( 'Request # / order…', 'digistore' ); ?>" aria-label="<?php esc_attr_e( 'Search', 'digistore' ); ?>">
			<select name="status" aria-label="<?php esc_attr_e( 'Status', 'digistore' ); ?>">
				<option value=""><?php esc_html_e( 'All statuses', 'digistore' ); ?></option>
				<?php foreach ( $statuses as $key => $label ) : ?>
					<option value="<?php echo esc_attr( $key ); ?>" <?php selected( $status_filter, $key ); ?>><?php echo esc_html( $label ); ?></option>
				<?php endforeach; ?>
			</select>
			<input type="number" name="customer" min="0" value="<?php echo $customer_filter ? esc_attr( $customer_filter ) : ''; ?>" placeholder="<?php esc_attr_e( 'Customer ID', 'digistore' ); ?>" aria-label="<?php esc_attr_e( 'Customer', 'digistore' ); ?>">
			<input type="number" name="product" min="0" value="<?php echo $product_filter ? esc_attr( $product_filter ) : ''; ?>" placeholder="<?php esc_attr_e( 'Product ID', 'digistore' ); ?>" aria-label="<?php esc_attr_e( 'Product', 'digistore' ); ?>">
			<input type="date" name="date_from" value="<?php echo esc_attr( $date_from ); ?>" aria-label="<?php esc_attr_e( 'From date', 'digistore' ); ?>">
			<input type="date" name="date_to" value="<?php echo esc_attr( $date_to ); ?>" aria-label="<?php esc_attr_e( 'To date', 'digistore' ); ?>">
			<button type="submit" class="button"><?php esc_html_e( 'Filter', 'digistore' ); ?></button>
			<a href="<?php echo esc_url( admin_url( 'admin.php?page=digistore-refunds' ) ); ?>" class="button"><?php esc_html_e( 'Clear', 'digistore' ); ?></a>
		</form>

		<div class="dsr-grid">
			<div class="dsr-list-pane">
				<table class="wp-list-table widefat fixed striped">
					<thead><tr>
						<th><?php esc_html_e( 'Request', 'digistore' ); ?></th>
						<th><?php esc_html_e( 'Customer', 'digistore' ); ?></th>
						<th><?php esc_html_e( 'Amount', 'digistore' ); ?></th>
						<th><?php esc_html_e( 'Status', 'digistore' ); ?></th>
						<th><?php esc_html_e( 'Date', 'digistore' ); ?></th>
					</tr></thead>
					<tbody>
					<?php if ( empty( $result['requests'] ) ) : ?>
						<tr><td colspan="5" style="text-align:center;padding:40px"><?php esc_html_e( 'No refund requests found.', 'digistore' ); ?></td></tr>
					<?php else : foreach ( $result['requests'] as $t ) : ?>
						<tr class="<?php echo $selected && (int) $selected['id'] === (int) $t['id'] ? 'dsr-selected' : ''; ?>">
							<td>
								<strong><?php echo esc_html( $t['number'] ); ?></strong><br>
								<a href="<?php echo esc_url( add_query_arg( 'refund', (int) $t['id'] ) ); ?>"><?php echo esc_html( sprintf( __( 'Order #%d', 'digistore' ), absint( $t['order_id'] ) ) ); ?></a>
								<div class="dsr-meta"><?php echo esc_html( dsr_reason_label( $t['reason'] ) ); ?><?php if ( (int) $t['wc_refund_id'] ) : ?> · <?php echo esc_html( sprintf( __( 'WC #%d', 'digistore' ), absint( $t['wc_refund_id'] ) ) ); ?><?php endif; ?></div>
							</td>
							<td>
								<?php
								$customer = (int) $t['customer_id'] ? get_userdata( (int) $t['customer_id'] ) : false;
								echo $customer ? esc_html( $customer->display_name ) . '<br><small>' . esc_html( $customer->user_email ) . '</small>' : esc_html( sprintf( __( 'User #%d', 'digistore' ), absint( $t['customer_id'] ) ) );
								?>
							</td>
							<td><strong><?php echo wp_kses_post( wc_price( (float) $t['requested_amount'] ) ); ?></strong><br><small><?php echo esc_html( sprintf( __( 'Paid %s', 'digistore' ), dsr_plain_price( (float) $t['paid_amount'] ) ) ); ?></small></td>
							<td><span class="dsr-badge dsr-status-<?php echo esc_attr( $t['status'] ); ?>"><?php echo esc_html( $statuses[ $t['status'] ] ?? $t['status'] ); ?></span></td>
							<td><?php echo esc_html( mysql2date( get_option( 'date_format' ), $t['request_date'] ) ); ?><br><a class="button button-small" href="<?php echo esc_url( add_query_arg( 'refund', (int) $t['id'] ) ); ?>"><?php esc_html_e( 'View', 'digistore' ); ?></a></td>
						</tr>
					<?php endforeach; endif; ?>
					</tbody>
				</table>
				<?php
				if ( $result['pages'] > 1 ) {
					echo paginate_links(
						array(
							'base'      => add_query_arg( array( 'paged' => '%#%' ), remove_query_arg( 'refund' ) ),
							'format'    => '',
							'current'   => $page,
							'total'     => $result['pages'],
							'prev_text' => '&laquo;',
							'next_text' => '&raquo;',
						)
					);
				}
				?>
			</div>

			<div class="dsr-detail-pane">
				<?php if ( $selected ) : dsr_admin_detail( $selected, $statuses, $nonce ); else : ?>
					<div class="dsr-empty"><p><?php esc_html_e( 'Select a request from the list to review it.', 'digistore' ); ?></p></div>
				<?php endif; ?>
			</div>
		</div>
	</div>
	<?php
}

function dsr_admin_detail( $r, $statuses, $nonce ) {
	$id       = absint( $r['id'] );
	$customer = (int) $r['customer_id'] ? get_userdata( (int) $r['customer_id'] ) : false;
	$order    = function_exists( 'wc_get_order' ) ? wc_get_order( absint( $r['order_id'] ) ) : false;
	$item     = $order ? $order->get_item( absint( $r['order_item_id'] ) ) : false;
	$max      = ( $order && $item ) ? dsr_item_max_refundable( $order, $item ) : 0;
	$terminal = in_array( $r['status'], dsr_terminal_statuses(), true );
	$money    = in_array( $r['status'], array( 'refunded', 'partially_refunded' ), true );
	$base     = admin_url( 'admin-post.php' );

	$form_open = function( $action ) use ( $base, $nonce, $id ) {
		printf(
			'<form method="post" action="%s" class="dsr-form"><input type="hidden" name="action" value="dsr_admin"><input type="hidden" name="dsr_action" value="%s"><input type="hidden" name="refund_id" value="%d">',
			esc_url( $base ),
			esc_attr( $action ),
			$id
		);
		wp_nonce_field( DSR_NONCE );
	};
	?>
	<div class="dsr-detail" data-refund-id="<?php echo esc_attr( $id ); ?>">
		<h2><?php echo esc_html( $r['number'] ); ?></h2>
		<p class="dsr-sub">
			<span class="dsr-badge dsr-status-<?php echo esc_attr( $r['status'] ); ?>"><?php echo esc_html( $statuses[ $r['status'] ] ?? $r['status'] ); ?></span>
			<?php echo esc_html( mysql2date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $r['request_date'] ) ); ?>
		</p>

		<table class="widefat striped dsr-kv">
			<tbody>
				<tr><th><?php esc_html_e( 'Customer', 'digistore' ); ?></th><td><?php echo $customer ? esc_html( $customer->display_name . ' (' . $customer->user_email . ')' ) : esc_html( '#' . $r['customer_id'] ); ?></td></tr>
				<tr><th><?php esc_html_e( 'Order', 'digistore' ); ?></th><td><?php if ( $order ) : ?><a href="<?php echo esc_url( $order->get_edit_order_url() ); ?>"><?php echo esc_html( '#' . $order->get_order_number() . ' — ' . html_entity_decode( wp_strip_all_tags( (string) $order->get_formatted_order_total() ), ENT_QUOTES, 'UTF-8' ) ); ?></a><?php else : ?><?php echo esc_html( '#' . $r['order_id'] ); ?><?php endif; ?></td></tr>
				<tr><th><?php esc_html_e( 'Product', 'digistore' ); ?></th><td><?php echo esc_html( $item ? $item->get_name() : sprintf( __( 'Product #%d', 'digistore' ), absint( $r['product_id'] ) ) ); ?> <?php if ( (int) $r['variation_id'] ) : ?><small>(<?php echo esc_html( sprintf( __( 'Variation #%d', 'digistore' ), absint( $r['variation_id'] ) ) ); ?>)</small><?php endif; ?><br><small><?php echo esc_html( sprintf( __( 'Qty %d · Paid %s', 'digistore' ), absint( $r['quantity'] ), dsr_plain_price( (float) $r['paid_amount'] ) ) ); ?></small></td></tr>
				<tr><th><?php esc_html_e( 'Requested', 'digistore' ); ?></th><td><strong><?php echo wp_kses_post( wc_price( (float) $r['requested_amount'] ) ); ?></strong> <?php if ( (int) $r['is_partial'] ) : ?><small>(<?php esc_html_e( 'partial', 'digistore' ); ?>)</small><?php endif; ?></td></tr>
				<tr><th><?php esc_html_e( 'Approved', 'digistore' ); ?></th><td><?php echo wp_kses_post( wc_price( (float) $r['approved_amount'] ) ); ?></td></tr>
				<tr><th><?php esc_html_e( 'Refunded', 'digistore' ); ?></th><td><?php echo wp_kses_post( wc_price( (float) $r['refunded_amount'] ) ); ?><?php if ( (int) $r['wc_refund_id'] ) : ?> <small>(<?php echo esc_html( sprintf( __( 'WC refund #%d', 'digistore' ), absint( $r['wc_refund_id'] ) ) ); ?>)</small><?php endif; ?></td></tr>
				<tr><th><?php esc_html_e( 'Max refundable now', 'digistore' ); ?></th><td><strong><?php echo wp_kses_post( wc_price( (float) $max ) ); ?></strong> <small>(<?php esc_html_e( 'live order balance', 'digistore' ); ?>)</small></td></tr>
				<tr><th><?php esc_html_e( 'Reason', 'digistore' ); ?></th><td><?php echo esc_html( dsr_reason_label( $r['reason'] ) ); ?></td></tr>
				<tr><th><?php esc_html_e( 'Description', 'digistore' ); ?></th><td><?php echo wp_kses_post( wpautop( $r['description'] ) ); ?></td></tr>
				<?php if ( ! empty( $r['staff_response'] ) ) : ?>
				<tr><th><?php esc_html_e( 'Staff response', 'digistore' ); ?></th><td><?php echo wp_kses_post( wpautop( $r['staff_response'] ) ); ?></td></tr>
				<?php endif; ?>
				<?php if ( (int) $r['ticket_id'] && function_exists( 'dsp_account_url' ) ) : ?>
				<tr><th><?php esc_html_e( 'Support ticket', 'digistore' ); ?></th><td><a href="<?php echo esc_url( admin_url( 'admin.php?page=digistore-support&ticket=' . absint( $r['ticket_id'] ) ) ); ?>"><?php echo esc_html( sprintf( __( 'Ticket #%d', 'digistore' ), absint( $r['ticket_id'] ) ) ); ?></a></td></tr>
				<?php endif; ?>
			</tbody>
		</table>

		<?php if ( ! empty( $r['attachments'] ) ) : ?>
			<h3><?php esc_html_e( 'Attachments', 'digistore' ); ?></h3>
			<ul class="dsr-atts">
			<?php foreach ( $r['attachments'] as $att ) : ?>
				<li><a href="<?php echo esc_url( add_query_arg( array( 'action' => 'dsr_download', 'attachment_id' => (int) $att['id'], 'nonce' => $nonce ), admin_url( 'admin-ajax.php' ) ) ); ?>"><?php echo esc_html( $att['file_name'] ); ?></a> <small>(<?php echo esc_html( size_format( (int) $att['file_size'] ) ); ?>)</small></li>
			<?php endforeach; ?>
			</ul>
		<?php endif; ?>

		<?php if ( function_exists( 'dsr_setting' ) && dsr_setting( 'support_approval', false ) && ! (int) $r['ticket_id'] ) : ?>
			<div class="notice notice-warning inline"><p><?php esc_html_e( 'Support approval is required: link or convert to a support ticket before processing a refund.', 'digistore' ); ?></p></div>
		<?php endif; ?>

		<?php
		$others = dsr_list( array( 'viewer_id' => get_current_user_id(), 'customer_id' => absint( $r['customer_id'] ), 'page' => 1, 'per_page' => 6 ) );
		$others = array_values( array_filter( $others['requests'], function( $o ) use ( $id ) { return absint( $o['id'] ) !== $id; } ) );
		if ( $others ) :
			?>
			<h3><?php esc_html_e( 'Other requests by this customer', 'digistore' ); ?></h3>
			<ul class="dsr-atts">
			<?php foreach ( $others as $o ) : ?>
				<li><a href="<?php echo esc_url( add_query_arg( 'refund', absint( $o['id'] ) ) ); ?>"><strong><?php echo esc_html( $o['number'] ); ?></strong></a> — <?php echo esc_html( dsr_status_label( $o['status'] ) ); ?> · <?php echo esc_html( dsr_plain_price( (float) $o['requested_amount'] ) ); ?></li>
			<?php endforeach; ?>
			</ul>
		<?php endif; ?>

		<?php if ( ! $terminal && ! $money ) : ?>
		<h3><?php esc_html_e( 'Review', 'digistore' ); ?></h3>
		<div class="dsr-actions">
			<?php if ( 'pending' === $r['status'] ) : $form_open( 'review' ); ?>
				<button type="submit" class="button"><?php esc_html_e( 'Mark Under Review', 'digistore' ); ?></button></form>
			<?php endif; ?>

			<?php $form_open( 'approve' ); ?>
				<label><?php esc_html_e( 'Approve amount', 'digistore' ); ?> <input type="number" name="amount" step="0.01" min="0.01" max="<?php echo esc_attr( $max ); ?>" value="<?php echo esc_attr( min( (float) $r['requested_amount'], (float) $max ) ); ?>" required></label>
				<input type="text" name="response" placeholder="<?php esc_attr_e( 'Customer message (optional)…', 'digistore' ); ?>" style="min-width:220px">
				<button type="submit" class="button button-primary" data-confirm="<?php esc_attr_e( 'Approve this refund amount? No money moves yet.', 'digistore' ); ?>"><?php esc_html_e( 'Approve (Full / Partial)', 'digistore' ); ?></button>
			</form>

			<?php if ( 'approved' === $r['status'] ) : ?>
			<form method="post" action="<?php echo esc_url( $base ); ?>" class="dsr-form dsr-process">
				<input type="hidden" name="action" value="dsr_admin">
				<input type="hidden" name="dsr_action" value="process">
				<input type="hidden" name="refund_id" value="<?php echo esc_attr( $id ); ?>">
				<?php wp_nonce_field( DSR_NONCE ); ?>
				<?php wp_nonce_field( DSR_NONCE . '_process_' . $id, '_wpnonce_process' ); ?>
				<button type="submit" class="button button-primary" data-confirm="<?php echo esc_attr( sprintf( __( 'Process a %s WooCommerce refund now? This moves real money.', 'digistore' ), dsr_plain_price( (float) $r['approved_amount'] ) ) ); ?>"><?php echo esc_html( sprintf( __( 'Process WooCommerce Refund (%s)', 'digistore' ), dsr_plain_price( (float) $r['approved_amount'] ) ) ); ?></button>
			</form>
			<?php endif; ?>

			<?php $form_open( 'info' ); ?>
				<input type="text" name="note" placeholder="<?php esc_attr_e( 'What do you need from the customer?…', 'digistore' ); ?>" required style="min-width:220px">
				<button type="submit" class="button"><?php esc_html_e( 'Request Info', 'digistore' ); ?></button>
			</form>

			<?php $form_open( 'reject' ); ?>
				<input type="text" name="note" placeholder="<?php esc_attr_e( 'Rejection reason (required)…', 'digistore' ); ?>" required style="min-width:220px">
				<button type="submit" class="button button-link-delete" data-confirm="<?php esc_attr_e( 'Reject this request?', 'digistore' ); ?>"><?php esc_html_e( 'Reject', 'digistore' ); ?></button>
			</form>

			<?php $form_open( 'cancel' ); ?>
				<input type="text" name="note" placeholder="<?php esc_attr_e( 'Cancellation note (optional)…', 'digistore' ); ?>" style="min-width:220px">
				<button type="submit" class="button" data-confirm="<?php esc_attr_e( 'Cancel this request?', 'digistore' ); ?>"><?php esc_html_e( 'Cancel', 'digistore' ); ?></button>
			</form>
		</div>
		<?php elseif ( $terminal && ! $money ) : ?>
		<div class="dsr-actions">
			<?php $form_open( 'reopen' ); ?>
				<input type="text" name="note" placeholder="<?php esc_attr_e( 'Reopen note (optional)…', 'digistore' ); ?>" style="min-width:220px">
				<button type="submit" class="button"><?php esc_html_e( 'Reopen (Under Review)', 'digistore' ); ?></button>
			</form>
		</div>
		<?php endif; ?>

		<h3><?php esc_html_e( 'Customer response', 'digistore' ); ?></h3>
		<?php $form_open( 'respond' ); ?>
			<textarea name="response" rows="3" style="width:100%" placeholder="<?php esc_attr_e( 'Write a message to the customer…', 'digistore' ); ?>" required><?php echo esc_textarea( (string) $r['staff_response'] ); ?></textarea>
			<p><button type="submit" class="button"><?php esc_html_e( 'Send Response', 'digistore' ); ?></button></p>
		</form>

		<h3><?php esc_html_e( 'Internal note (private)', 'digistore' ); ?></h3>
		<?php $form_open( 'note' ); ?>
			<textarea name="note" rows="2" style="width:100%" placeholder="<?php esc_attr_e( 'Only staff can see this…', 'digistore' ); ?>" required></textarea>
			<p><button type="submit" class="button"><?php esc_html_e( 'Add Note', 'digistore' ); ?></button></p>
		</form>

		<?php if ( ! (int) $r['ticket_id'] && function_exists( 'dsp_create_ticket' ) ) : ?>
		<h3><?php esc_html_e( 'Support ticket', 'digistore' ); ?></h3>
		<?php $form_open( 'to_ticket' ); ?>
			<input type="text" name="note" placeholder="<?php esc_attr_e( 'Context for the agent (optional)…', 'digistore' ); ?>" style="min-width:220px">
			<button type="submit" class="button"><?php esc_html_e( 'Convert to Support Ticket', 'digistore' ); ?></button>
		</form>
		<?php endif; ?>

		<h3><?php esc_html_e( 'Audit history', 'digistore' ); ?></h3>
		<table class="widefat striped">
			<thead><tr><th><?php esc_html_e( 'Date', 'digistore' ); ?></th><th><?php esc_html_e( 'Actor', 'digistore' ); ?></th><th><?php esc_html_e( 'Event', 'digistore' ); ?></th><th><?php esc_html_e( 'Detail', 'digistore' ); ?></th></tr></thead>
			<tbody>
			<?php foreach ( (array) $r['timeline'] as $ev ) :
				$actor = (int) $ev['actor_id'] ? get_userdata( (int) $ev['actor_id'] ) : false;
				?>
				<tr>
					<td><?php echo esc_html( mysql2date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $ev['created_at'] ) ); ?></td>
					<td><?php echo $actor ? esc_html( $actor->display_name . ' (' . $ev['actor_role'] . ')' ) : esc_html( $ev['actor_role'] ); ?></td>
					<td><?php echo esc_html( dsr_audit_label( $ev['action'] ) ); ?><?php if ( $ev['old_status'] !== $ev['new_status'] && '' !== $ev['new_status'] ) : ?><br><small><?php echo esc_html( $ev['old_status'] . ' → ' . $ev['new_status'] ); ?></small><?php endif; ?><?php if ( (float) $ev['amount'] > 0 ) : ?><br><small><?php echo esc_html( dsr_plain_price( (float) $ev['amount'] ) ); ?></small><?php endif; ?></td>
					<td><?php echo 'internal_note' === $ev['action'] ? esc_html( $ev['note'] ) : esc_html( wp_trim_words( (string) $ev['note'], 30 ) ); ?></td>
				</tr>
			<?php endforeach; ?>
			</tbody>
		</table>
	</div>
	<?php
}
