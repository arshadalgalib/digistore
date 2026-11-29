<?php
/**
 * DigiStore — WooCommerce thank-you (order received) override.
 *
 * Status-aware: only paid statuses are presented as a successful payment.
 * Failed / pending / on-hold orders get an accurate message and, where the
 * order still needs payment, a retry link. Downloads are shown only when
 * WooCommerce says downloads are permitted for this order.
 *
 * @package DigiStore
 * @version 8.1.0
 *
 * @var WC_Order|false $order
 */

defined( 'ABSPATH' ) || exit;

/*
 * WooCommerce's checkout shortcode validates the order key (hash_equals) and
 * passes the result into this template as $order (false when invalid).
 * Fallback below re-checks the key and user ownership if the arg is absent.
 */
if ( ! ( isset( $order ) && $order instanceof WC_Order ) ) {
	$order = false;
	global $wp;
	if ( isset( $wp->query_vars['order-received'] ) ) {
		$order_id  = absint( $wp->query_vars['order-received'] );
		$order_key = isset( $_GET['key'] ) ? wc_clean( wp_unslash( $_GET['key'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$candidate = $order_id ? wc_get_order( $order_id ) : false;
		if ( $candidate instanceof WC_Order && '' !== $order_key && hash_equals( (string) $candidate->get_order_key(), (string) $order_key ) ) {
			$owner_id = (int) $candidate->get_user_id();
			if ( 0 === $owner_id || $owner_id === get_current_user_id() || current_user_can( 'manage_woocommerce' ) ) {
				$order = $candidate;
			}
		}
	}
}

if ( ! $order ) {
	wc_print_notice( __( 'Invalid order. Please check your email for confirmation or contact support.', 'digistore' ), 'error' );
	return;
}

// Guard guest/cross-user PII disclosure on orders owned by a registered user.
$owner_id        = (int) $order->get_user_id();
$can_see_details = ( 0 === $owner_id ) || ( $owner_id === get_current_user_id() ) || current_user_can( 'manage_woocommerce' );
if ( ! $can_see_details ) {
	wc_print_notice( __( 'Please log in to the account that placed this order to view order details and downloads.', 'digistore' ), 'notice' );
	return;
}

do_action( 'woocommerce_before_thankyou', $order->get_id() );

$status      = $order->get_status();
$is_failed   = $order->has_status( 'failed' );
$is_pending  = $order->has_status( 'pending' );
$is_on_hold  = $order->has_status( 'on-hold' );
$is_cancelled = $order->has_status( 'cancelled' );
$is_refunded = $order->has_status( 'refunded' );
$is_paid     = $order->is_paid();
$needs_pay   = $order->needs_payment();

$email     = $order->get_billing_email();
$items     = $order->get_items();
$downloads = $order->is_download_permitted() ? $order->get_downloadable_items() : array();

/*
 * Status presentation. Paid orders use the Customizer success copy; other
 * statuses use accurate, non-success messaging so a failed or pending
 * payment is never announced as completed.
 */
$success_title = get_theme_mod( 'digistore_co_ok_title', __( 'Thank you for your order!', 'digistore' ) );
$success_sub   = get_theme_mod( 'digistore_co_ok_sub', __( 'Your payment has been processed successfully. A confirmation email with your download links has been sent to', 'digistore' ) );

if ( $is_failed ) {
	$title = __( 'Payment failed', 'digistore' );
	$sub   = __( 'Your payment could not be processed. No money has been taken. You can try again with a different payment method.', 'digistore' );
	$icon  = 'fa-circle-xmark';
	$tone  = 'fail';
} elseif ( $is_pending ) {
	$title = __( 'Order received — payment pending', 'digistore' );
	$sub   = __( 'We have received your order, but payment has not been confirmed yet. Your downloads unlock as soon as payment completes.', 'digistore' );
	$icon  = 'fa-clock';
	$tone  = 'pending';
} elseif ( $is_on_hold ) {
	$title = __( 'Order on hold', 'digistore' );
	$sub   = __( 'Your order is on hold while the payment is verified. We will email you as soon as it is released.', 'digistore' );
	$icon  = 'fa-clock';
	$tone  = 'pending';
} elseif ( $is_cancelled ) {
	$title = __( 'Order cancelled', 'digistore' );
	$sub   = __( 'This order was cancelled and no payment was taken. You can place a new order at any time.', 'digistore' );
	$icon  = 'fa-ban';
	$tone  = 'fail';
} elseif ( $is_refunded ) {
	$title = __( 'Order refunded', 'digistore' );
	$sub   = __( 'This order has been refunded. The refunded amount should appear on your statement shortly.', 'digistore' );
	$icon  = 'fa-rotate-left';
	$tone  = 'pending';
} elseif ( $order->has_status( 'processing' ) ) {
	$title = $success_title;
	$sub   = __( 'Your payment has been received and your order is now being processed. A confirmation email has been sent to', 'digistore' );
	$icon  = 'fa-check';
	$tone  = 'ok';
} else {
	$title = $success_title;
	$sub   = $success_sub;
	$icon  = 'fa-check';
	$tone  = 'ok';
}
?>
<div class="woocommerce-order">
	<div class="success success--<?php echo esc_attr( $tone ); ?>">
		<div class="success__icon"><i class="fa-solid <?php echo esc_attr( $icon ); ?>"></i></div>
		<h1><?php echo esc_html( $title ); ?></h1>
		<p>
			<?php echo esc_html( $sub ); ?>
			<?php if ( 'ok' === $tone && $email ) : ?>
				<strong><?php echo esc_html( $email ); ?></strong>.
			<?php endif; ?>
		</p>

		<div class="success__id">
			<?php esc_html_e( 'Order ID:', 'digistore' ); ?> <code id="dsOrderId"><?php echo esc_html( $order->get_order_number() ); ?></code>
			<button type="button" class="btn btn--xs btn--ghost" id="dsCopyOrder" aria-label="<?php esc_attr_e( 'Copy order ID', 'digistore' ); ?>"><i class="fa-solid fa-copy"></i></button>
		</div>

		<div class="success__actions">
			<?php if ( $needs_pay ) : ?>
				<a href="<?php echo esc_url( $order->get_checkout_payment_url() ); ?>" class="btn btn--brand"><i class="fa-solid fa-credit-card"></i> <?php esc_html_e( 'Pay now', 'digistore' ); ?></a>
			<?php endif; ?>
			<?php if ( ! empty( $downloads ) ) : ?>
				<a href="#dsDownloads" class="btn btn--brand"><i class="fa-solid fa-download"></i> <?php echo esc_html( get_theme_mod( 'digistore_co_ok_dl', __( 'Download files', 'digistore' ) ) ); ?></a>
			<?php endif; ?>
			<a href="<?php echo esc_url( home_url( '/' ) ); ?>" class="btn btn--ghost"><i class="fa-solid fa-house"></i> <?php echo esc_html( get_theme_mod( 'digistore_co_ok_store', __( 'Back to store', 'digistore' ) ) ); ?></a>
			<?php if ( is_user_logged_in() ) : ?>
				<a href="<?php echo esc_url( wc_get_page_permalink( 'myaccount' ) ); ?>" class="btn btn--ghost"><i class="fa-solid fa-user"></i> <?php esc_html_e( 'My account', 'digistore' ); ?></a>
			<?php endif; ?>
		</div>

		<dl class="success__details">
			<div class="success__row"><dt><?php esc_html_e( 'Order number', 'digistore' ); ?></dt><dd><?php echo esc_html( $order->get_order_number() ); ?></dd></div>
			<div class="success__row"><dt><?php esc_html_e( 'Date', 'digistore' ); ?></dt><dd><?php echo esc_html( wc_format_datetime( $order->get_date_created() ) ); ?></dd></div>
			<div class="success__row"><dt><?php esc_html_e( 'Status', 'digistore' ); ?></dt><dd><?php echo esc_html( wc_get_order_status_name( $status ) ); ?></dd></div>
			<div class="success__row"><dt><?php esc_html_e( 'Email', 'digistore' ); ?></dt><dd><?php echo esc_html( $email ); ?></dd></div>
			<div class="success__row"><dt><?php echo $is_paid ? esc_html__( 'Total paid', 'digistore' ) : esc_html__( 'Order total', 'digistore' ); ?></dt><dd><?php echo wp_kses_post( $order->get_formatted_order_total() ); ?></dd></div>
			<?php if ( $order->get_payment_method_title() ) : ?>
				<div class="success__row"><dt><?php esc_html_e( 'Payment method', 'digistore' ); ?></dt><dd><?php echo wp_kses_post( $order->get_payment_method_title() ); ?></dd></div>
			<?php endif; ?>
			<div class="success__row"><dt><?php esc_html_e( 'Items', 'digistore' ); ?></dt><dd>
				<?php
				$names = array();
				foreach ( $items as $item ) {
					$names[] = $item->get_quantity() > 1 ? sprintf( '%s × %d', $item->get_name(), $item->get_quantity() ) : $item->get_name();
				}
				echo esc_html( implode( ', ', $names ) );
				?>
			</dd></div>
			<?php if ( $order->get_formatted_billing_address() ) : ?>
				<div class="success__row"><dt><?php esc_html_e( 'Billing address', 'digistore' ); ?></dt><dd><?php echo wp_kses_post( $order->get_formatted_billing_address() ); ?></dd></div>
			<?php endif; ?>
		</dl>

		<?php if ( ! empty( $downloads ) ) : ?>
		<div class="success__next" id="dsDownloads">
			<h3><i class="fa-solid fa-cloud-arrow-down" style="color:var(--brand-600)"></i> <?php esc_html_e( 'Your downloads', 'digistore' ); ?></h3>
			<ul>
				<?php foreach ( $downloads as $dl ) : ?>
					<li>
						<i class="fa-solid fa-file-arrow-down"></i>
						<span><strong><?php echo esc_html( $dl['product_name'] ); ?><?php echo ! empty( $dl['file']['name'] ) ? ' — ' . esc_html( $dl['file']['name'] ) : ''; ?></strong><br>
						<a href="<?php echo esc_url( $dl['download_url'] ); ?>" class="btn btn--xs btn--brand" style="margin-top:6px"><i class="fa-solid fa-download"></i> <?php esc_html_e( 'Download', 'digistore' ); ?><?php echo ! empty( $dl['downloads_remaining'] ) && is_numeric( $dl['downloads_remaining'] ) ? ' (' . esc_html( $dl['downloads_remaining'] ) . ' left)' : ''; ?></a></span>
					</li>
				<?php endforeach; ?>
			</ul>
		</div>
		<?php elseif ( $needs_pay ) : ?>
		<div class="success__next">
			<h3><i class="fa-solid fa-lock" style="color:var(--brand-600)"></i> <?php esc_html_e( 'Downloads locked until payment', 'digistore' ); ?></h3>
			<p><?php esc_html_e( 'Complete the payment above and your download links will appear here and in your account.', 'digistore' ); ?></p>
		</div>
		<?php endif; ?>

		<div class="success__next">
			<h3><i class="fa-solid fa-rocket" style="color:var(--brand-600)"></i> <?php echo esc_html( get_theme_mod( 'digistore_co_ok_next_title', __( 'What happens next?', 'digistore' ) ) ); ?></h3>
			<ul>
				<?php foreach ( preg_split( '/\r?\n/', (string) get_theme_mod( 'digistore_co_ok_next', "Check your email for the receipt and direct download link.\nDownload your files from above or from your account dashboard.\nFollow the included documentation to install and configure your product.\nNeed help? Our support team replies within 2 hours." ) ) as $line ) :
					$line = trim( $line );
					if ( '' === $line ) {
						continue;
					}
					?>
					<li><i class="fa-solid fa-circle-check"></i> <span><?php echo esc_html( $line ); ?></span></li>
				<?php endforeach; ?>
			</ul>
		</div>
	</div>
</div>

<?php
// Gateway / extension thank-you output (3DS instructions, subscriptions, etc.).
do_action( 'woocommerce_thankyou_' . $order->get_payment_method(), $order->get_id() );
do_action( 'woocommerce_thankyou', $order->get_id() );
