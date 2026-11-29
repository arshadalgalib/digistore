<?php
/**
 * DigiStore — Refund Request Center: customer panel (My Account → Refund Requests)
 *
 * Three views: list, detail (?refund=ID), new request (?new=1).
 *
 * @package DigiStore
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$user_id = get_current_user_id();
if ( ! $user_id ) {
	echo '<div class="dsr"><p class="dsr-error">' . esc_html__( 'Please log in to view your refund requests.', 'digistore' ) . '</p></div>';
	return;
}
if ( ! dsr_is_enabled() ) {
	echo '<div class="dsr"><p class="dsr-error">' . esc_html__( 'Refund requests are currently disabled.', 'digistore' ) . '</p></div>';
	return;
}

$view_id      = absint( $_GET['refund'] ?? 0 );
$is_new       = isset( $_GET['new'] );
$pre_order    = absint( $_GET['order_id'] ?? 0 );
$pre_item     = absint( $_GET['item_id'] ?? 0 );
$pre_ticket   = absint( $_GET['ticket_id'] ?? $_GET['ticket'] ?? 0 );
$status_f     = sanitize_key( $_GET['refund_status'] ?? '' );
$search       = sanitize_text_field( wp_unslash( $_GET['refund_search'] ?? '' ) );
$page         = max( 1, (int) ( $_GET['refund_page'] ?? 1 ) );
$statuses     = dsr_statuses();
$reasons      = dsr_reasons();
$nonce        = wp_create_nonce( DSR_NONCE );
$policy       = trim( (string) get_theme_mod( 'dsr_policy_text', '' ) );
$new_label    = get_theme_mod( 'dsr_new_btn_label', __( 'New Refund Request', 'digistore' ) );
$attach_limit = max( 0, (int) dsr_setting( 'attach_limit', 4 ) );
$attach_mb    = max( 1, (int) dsr_setting( 'attach_max_mb', 5 ) );

$selected = $view_id ? dsr_get_request( $view_id, $user_id ) : null;
if ( $view_id && ! $selected ) {
	echo '<div class="dsr"><p class="dsr-error">' . esc_html__( 'Refund request not found.', 'digistore' ) . '</p><p><a class="button" href="' . esc_url( dsr_account_url() ) . '">' . esc_html__( 'Back to refund requests', 'digistore' ) . '</a></p></div>';
	return;
}

$items = dsr_customer_eligible_items( $user_id );
?>
<div class="dsr" data-nonce="<?php echo esc_attr( $nonce ); ?>">

	<?php if ( $selected ) : ?>
		<?php
		$can_cancel = in_array( $selected['status'], dsr_customer_cancellable(), true ) && dsr_setting( 'allow_cancel', true );
		$order      = function_exists( 'wc_get_order' ) ? wc_get_order( absint( $selected['order_id'] ) ) : false;
		$product    = function_exists( 'wc_get_product' ) ? wc_get_product( absint( $selected['product_id'] ) ) : false;
		$variation  = (int) $selected['variation_id'] && function_exists( 'wc_get_product' ) ? wc_get_product( (int) $selected['variation_id'] ) : false;
		?>
		<p><a class="button dsr-back" href="<?php echo esc_url( dsr_account_url() ); ?>">&larr; <?php esc_html_e( 'All refund requests', 'digistore' ); ?></a></p>
		<div class="dsr-detail-card">
			<div class="dsr-detail-head">
				<div>
					<p class="dsr-eyebrow"><?php esc_html_e( 'Refund request', 'digistore' ); ?></p>
					<h2><?php echo esc_html( $selected['number'] ); ?></h2>
					<p class="dsr-sub"><?php echo esc_html( mysql2date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $selected['request_date'] ) ); ?></p>
				</div>
				<?php echo dsr_badge( $selected['status'] ); // phpcs:ignore ?>
			</div>

			<dl class="dsr-kv">
				<div><dt><?php esc_html_e( 'Order', 'digistore' ); ?></dt><dd><?php if ( $order ) : ?><a href="<?php echo esc_url( $order->get_view_order_url() ); ?>"><?php echo esc_html( '#' . $order->get_order_number() ); ?></a><?php else : ?><?php echo esc_html( '#' . $selected['order_id'] ); ?><?php endif; ?></dd></div>
				<div><dt><?php esc_html_e( 'Product', 'digistore' ); ?></dt><dd><?php echo esc_html( $product ? $product->get_name() : sprintf( __( 'Product #%d', 'digistore' ), absint( $selected['product_id'] ) ) ); ?><?php if ( $variation ) : ?> <small>(<?php echo esc_html( strip_tags( wc_get_formatted_variation( $variation, true ) ) ); ?>)</small><?php endif; ?></dd></div>
				<div><dt><?php esc_html_e( 'Paid', 'digistore' ); ?></dt><dd><?php echo dsr_money( $selected['paid_amount'] ); // phpcs:ignore ?></dd></div>
				<div><dt><?php esc_html_e( 'Requested', 'digistore' ); ?></dt><dd><strong><?php echo dsr_money( $selected['requested_amount'] ); // phpcs:ignore ?></strong></dd></div>
				<?php if ( (float) $selected['approved_amount'] > 0 ) : ?>
				<div><dt><?php esc_html_e( 'Approved', 'digistore' ); ?></dt><dd><?php echo dsr_money( $selected['approved_amount'] ); // phpcs:ignore ?></dd></div>
				<?php endif; ?>
				<?php if ( (float) $selected['refunded_amount'] > 0 ) : ?>
				<div><dt><?php esc_html_e( 'Refunded', 'digistore' ); ?></dt><dd><strong><?php echo dsr_money( $selected['refunded_amount'] ); // phpcs:ignore ?></strong><?php if ( (int) $selected['wc_refund_id'] ) : ?> <small>(<?php echo esc_html( sprintf( __( 'Refund #%d', 'digistore' ), absint( $selected['wc_refund_id'] ) ) ); ?>)</small><?php endif; ?></dd></div>
				<?php endif; ?>
				<div><dt><?php esc_html_e( 'Reason', 'digistore' ); ?></dt><dd><?php echo esc_html( dsr_reason_label( $selected['reason'] ) ); ?></dd></div>
				<?php if ( ! empty( $selected['description'] ) ) : ?>
				<div class="dsr-full"><dt><?php esc_html_e( 'Your description', 'digistore' ); ?></dt><dd><?php echo wp_kses_post( wpautop( $selected['description'] ) ); ?></dd></div>
				<?php endif; ?>
				<?php if ( ! empty( $selected['staff_response'] ) ) : ?>
				<div class="dsr-full"><dt><?php esc_html_e( 'Staff response', 'digistore' ); ?></dt><dd class="dsr-staff-response"><?php echo wp_kses_post( wpautop( $selected['staff_response'] ) ); ?></dd></div>
				<?php endif; ?>
				<?php if ( (int) $selected['ticket_id'] ) : ?>
				<div><dt><?php esc_html_e( 'Related ticket', 'digistore' ); ?></dt><dd><?php echo dsr_ticket_link( $selected ); // phpcs:ignore ?></dd></div>
				<?php endif; ?>
			</dl>

			<?php if ( ! empty( $selected['attachments'] ) ) : ?>
				<h3><?php esc_html_e( 'Attachments', 'digistore' ); ?></h3>
				<ul class="dsr-atts">
					<?php foreach ( $selected['attachments'] as $att ) : ?>
						<li><a href="<?php echo esc_url( dsr_download_url( (int) $att['id'] ) ); ?>"><?php echo esc_html( $att['file_name'] ); ?></a> <small>(<?php echo esc_html( size_format( (int) $att['file_size'] ) ); ?>)</small></li>
					<?php endforeach; ?>
				</ul>
			<?php endif; ?>

			<h3><?php esc_html_e( 'Timeline', 'digistore' ); ?></h3>
			<ol class="dsr-timeline">
				<li><strong><?php esc_html_e( 'Request created', 'digistore' ); ?></strong><span><?php echo esc_html( mysql2date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $selected['request_date'] ) ); ?></span></li>
				<?php foreach ( (array) $selected['timeline'] as $ev ) : ?>
					<?php if ( 'created' === $ev['action'] || 'notified' === $ev['action'] ) { continue; } ?>
					<li>
						<strong><?php echo esc_html( dsr_audit_label( $ev['action'] ) ); ?></strong>
						<?php if ( $ev['old_status'] !== $ev['new_status'] && '' !== $ev['new_status'] ) : ?><span class="dsr-ev-status"><?php echo esc_html( dsr_status_label( $ev['old_status'] ) . ' → ' . dsr_status_label( $ev['new_status'] ) ); ?></span><?php endif; ?>
						<?php if ( 'internal_note' !== $ev['action'] && '' !== trim( (string) $ev['note'] ) ) : ?><span class="dsr-ev-note"><?php echo esc_html( wp_trim_words( (string) $ev['note'], 25 ) ); ?></span><?php endif; ?>
						<span><?php echo esc_html( mysql2date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $ev['created_at'] ) ); ?></span>
					</li>
				<?php endforeach; ?>
			</ol>

			<div class="dsr-detail-actions">
				<?php if ( $can_cancel ) : ?>
					<button type="button" class="button dsr-btn-cancel" data-refund-id="<?php echo esc_attr( $selected['id'] ); ?>"><?php esc_html_e( 'Cancel Request', 'digistore' ); ?></button>
				<?php endif; ?>
				<?php if ( ! (int) $selected['ticket_id'] && function_exists( 'dsp_create_ticket' ) && ! in_array( $selected['status'], dsr_terminal_statuses(), true ) ) : ?>
					<button type="button" class="button dsr-btn-ticket" data-refund-id="<?php echo esc_attr( $selected['id'] ); ?>"><?php esc_html_e( 'Open Support Ticket', 'digistore' ); ?></button>
				<?php endif; ?>
			</div>
		</div>

	<?php elseif ( $is_new ) : ?>
		<p><a class="button dsr-back" href="<?php echo esc_url( dsr_account_url() ); ?>">&larr; <?php esc_html_e( 'All refund requests', 'digistore' ); ?></a></p>
		<div class="dsr-detail-card">
			<p class="dsr-eyebrow"><?php esc_html_e( 'Refunds', 'digistore' ); ?></p>
			<h2><?php echo esc_html( $new_label ); ?></h2>
			<?php if ( '' !== $policy ) : ?><p class="dsr-policy"><?php echo wp_kses_post( wpautop( $policy ) ); ?></p><?php endif; ?>

			<form method="post" enctype="multipart/form-data" class="dsr-create-form" id="dsrCreateForm">
				<?php wp_nonce_field( DSR_NONCE, 'nonce' ); ?>
				<input type="hidden" name="action" value="dsr_create">
				<?php if ( $pre_ticket ) : ?><input type="hidden" name="ticket_id" value="<?php echo esc_attr( $pre_ticket ); ?>"><?php endif; ?>

				<div class="dsr-form-row">
					<label for="dsrItem"><?php esc_html_e( 'Order item', 'digistore' ); ?> <span class="req" aria-hidden="true">*</span></label>
					<select name="item_id" id="dsrItem" required>
						<option value=""><?php esc_html_e( '— Select an order item —', 'digistore' ); ?></option>
						<?php foreach ( $items as $it ) : ?>
							<?php
							$sel = ( $pre_order && $pre_item ) ? ( (int) $it['order_id'] === $pre_order && (int) $it['item_id'] === $pre_item ) : false;
							$label = sprintf( '#%s · %s × %d · %s', $it['order_number'], $it['name'], $it['qty'], strip_tags( $it['paid_html'] ) );
							if ( ! $it['eligible'] ) {
								$label .= ' — ' . $it['reason'];
							}
							?>
							<option value="<?php echo esc_attr( $it['item_id'] ); ?>" data-order="<?php echo esc_attr( $it['order_id'] ); ?>" data-max="<?php echo esc_attr( $it['max_refundable'] ); ?>" <?php disabled( ! $it['eligible'] ); ?> <?php selected( $sel ); ?>>
								<?php echo esc_html( $label ); ?>
							</option>
						<?php endforeach; ?>
					</select>
					<input type="hidden" name="order_id" id="dsrOrderId" value="<?php echo esc_attr( $pre_order ); ?>">
					<p class="dsr-hint" id="dsrEligHint"></p>
				</div>

				<div class="dsr-form-row">
					<label for="dsrReason"><?php esc_html_e( 'Reason', 'digistore' ); ?> <span class="req" aria-hidden="true">*</span></label>
					<select name="reason" id="dsrReason" required>
						<option value=""><?php esc_html_e( '— Select a reason —', 'digistore' ); ?></option>
						<?php foreach ( $reasons as $key => $label ) : ?>
							<option value="<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $label ); ?></option>
						<?php endforeach; ?>
					</select>
				</div>

				<div class="dsr-form-row">
					<label for="dsrAmount"><?php esc_html_e( 'Requested amount', 'digistore' ); ?> <span class="req" aria-hidden="true">*</span></label>
					<input type="number" name="amount" id="dsrAmount" step="0.01" min="0.01" required placeholder="0.00">
					<p class="dsr-hint" id="dsrMaxHint"></p>
				</div>

				<div class="dsr-form-row">
					<label for="dsrDesc"><?php esc_html_e( 'Detailed explanation', 'digistore' ); ?> <span class="req" aria-hidden="true">*</span></label>
					<textarea name="description" id="dsrDesc" rows="5" required maxlength="5000" placeholder="<?php esc_attr_e( 'Describe what went wrong with as much detail as possible…', 'digistore' ); ?>"></textarea>
				</div>

				<?php if ( $attach_limit > 0 ) : ?>
				<div class="dsr-form-row">
					<label><?php esc_html_e( 'Supporting files', 'digistore' ); ?> <span class="opt"><?php esc_html_e( '(optional)', 'digistore' ); ?></span></label>
					<input type="file" name="files[]" multiple accept="image/*,.pdf,.txt,.zip">
					<p class="dsr-hint"><?php echo esc_html( sprintf( __( 'Up to %d files, %dMB each. Images, PDF, TXT, ZIP.', 'digistore' ), $attach_limit, $attach_mb ) ); ?></p>
				</div>
				<?php endif; ?>

				<div class="dsr-form-actions">
					<a class="button" href="<?php echo esc_url( dsr_account_url() ); ?>"><?php esc_html_e( 'Cancel', 'digistore' ); ?></a>
					<button type="submit" class="button button-primary"><?php esc_html_e( 'Submit Request', 'digistore' ); ?></button>
				</div>
			</form>
		</div>

	<?php else : ?>
		<?php
		$result = dsr_list(
			array(
				'viewer_id'   => $user_id,
				'customer_id' => $user_id,
				'page'        => $page,
				'per_page'    => 15,
				'status'      => $status_f,
				'search'      => $search,
			)
		);
		?>
		<div class="dsr-header">
			<div>
				<p class="dsr-eyebrow"><?php esc_html_e( 'My Account', 'digistore' ); ?></p>
				<h2><?php esc_html_e( 'Refund Requests', 'digistore' ); ?></h2>
				<p class="dsr-subtitle"><?php esc_html_e( 'Track refund requests and ask for a refund on eligible purchases.', 'digistore' ); ?></p>
			</div>
			<a class="button button-primary" href="<?php echo esc_url( dsr_new_request_url() ); ?>"><?php echo esc_html( $new_label ); ?></a>
		</div>
		<?php if ( '' !== $policy ) : ?><p class="dsr-policy"><?php echo esc_html( $policy ); ?></p><?php endif; ?>

		<form method="get" class="dsr-filters">
			<input type="hidden" name="acc" value="refunds">
			<input type="search" name="refund_search" value="<?php echo esc_attr( $search ); ?>" placeholder="<?php esc_attr_e( 'Search by request # or order…', 'digistore' ); ?>" aria-label="<?php esc_attr_e( 'Search refund requests', 'digistore' ); ?>">
			<select name="refund_status" aria-label="<?php esc_attr_e( 'Status', 'digistore' ); ?>">
				<option value=""><?php esc_html_e( 'All statuses', 'digistore' ); ?></option>
				<?php foreach ( $statuses as $key => $label ) : ?>
					<option value="<?php echo esc_attr( $key ); ?>" <?php selected( $status_f, $key ); ?>><?php echo esc_html( $label ); ?></option>
				<?php endforeach; ?>
			</select>
			<button type="submit" class="button"><?php esc_html_e( 'Filter', 'digistore' ); ?></button>
			<?php if ( $status_f || $search ) : ?>
				<a href="<?php echo esc_url( dsr_account_url() ); ?>" class="button"><?php esc_html_e( 'Clear', 'digistore' ); ?></a>
			<?php endif; ?>
		</form>

		<?php if ( empty( $result['requests'] ) ) : ?>
			<div class="dsr-empty">
				<h3><?php esc_html_e( 'No refund requests yet', 'digistore' ); ?></h3>
				<p><?php esc_html_e( 'Eligible purchases can be refunded from here, from your orders, or from the product page.', 'digistore' ); ?></p>
				<a class="button button-primary" href="<?php echo esc_url( dsr_new_request_url() ); ?>"><?php echo esc_html( $new_label ); ?></a>
			</div>
		<?php else : ?>
			<ul class="dsr-list">
				<?php foreach ( $result['requests'] as $t ) : ?>
					<li class="dsr-item">
						<a href="<?php echo esc_url( dsr_account_url( array( 'refund' => (int) $t['id'] ) ) ); ?>">
							<div class="dsr-item-main">
								<span class="dsr-num"><?php echo esc_html( $t['number'] ); ?></span>
								<span class="dsr-item-sub"><?php echo esc_html( sprintf( __( 'Order #%d', 'digistore' ), absint( $t['order_id'] ) ) ); ?> · <?php echo esc_html( dsr_reason_label( $t['reason'] ) ); ?></span>
								<?php echo dsr_badge( $t['status'] ); // phpcs:ignore ?>
							</div>
							<div class="dsr-item-meta">
								<strong><?php echo dsr_money( $t['requested_amount'] ); // phpcs:ignore ?></strong>
								<?php if ( (float) $t['refunded_amount'] > 0 ) : ?><span><?php echo esc_html( sprintf( __( 'Refunded %s', 'digistore' ), strip_tags( dsr_money( $t['refunded_amount'] ) ) ) ); ?></span><?php endif; ?>
								<time><?php echo esc_html( mysql2date( get_option( 'date_format' ), $t['request_date'] ) ); ?></time>
							</div>
						</a>
					</li>
				<?php endforeach; ?>
			</ul>
			<?php if ( $result['pages'] > 1 ) : ?>
				<nav class="dsr-pagination" aria-label="<?php esc_attr_e( 'Refund request pages', 'digistore' ); ?>">
					<?php
					echo paginate_links(
						array(
							'base'      => add_query_arg( array( 'acc' => 'refunds', 'refund_page' => '%#%' ) ),
							'format'    => '',
							'current'   => $page,
							'total'     => $result['pages'],
							'prev_text' => '&laquo;',
							'next_text' => '&raquo;',
							'type'      => 'list',
						)
					);
					?>
				</nav>
			<?php endif; ?>
		<?php endif; ?>
	<?php endif; ?>

	<div class="dsr-modal" id="dsrTicketModal" aria-hidden="true" role="dialog" aria-modal="true">
		<div class="dsr-modal-box" role="document">
			<h3><?php esc_html_e( 'Open a support ticket', 'digistore' ); ?></h3>
			<p><?php esc_html_e( 'Tell the team what you need help with regarding this refund request.', 'digistore' ); ?></p>
			<textarea id="dsrTicketMsg" rows="4" placeholder="<?php esc_attr_e( 'Your message…', 'digistore' ); ?>"></textarea>
			<div class="dsr-form-actions">
				<button type="button" class="button dsr-modal-cancel"><?php esc_html_e( 'Cancel', 'digistore' ); ?></button>
				<button type="button" class="button button-primary" id="dsrTicketSend"><?php esc_html_e( 'Create Ticket', 'digistore' ); ?></button>
			</div>
		</div>
	</div>
</div>
