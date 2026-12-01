<?php
/**
 * DigiStore — WooCommerce single-page checkout form override.
 *
 * Customer details, order review and payment are shown together in one
 * continuous checkout page. WooCommerce owns validation, order updates,
 * payment gateway markup and submission; the theme only supplies the layout.
 *
 * The coupon form is rendered outside the main checkout form to avoid
 * invalid nested forms, while all standard checkout hooks remain available.
 *
 * @package DigiStore
 * @version 9.4.0
 */

defined( 'ABSPATH' ) || exit;

/*
 * Move the coupon form out of `woocommerce_before_checkout_form` so it can
 * render just above the checkout form. The login form stays in its core hook.
 */
remove_action( 'woocommerce_before_checkout_form', 'woocommerce_checkout_coupon_form', 10 );
do_action( 'woocommerce_before_checkout_form', $checkout );

// If checkout registration is disabled and not logged in, the customer must log in.
if ( ! $checkout->is_registration_enabled() && $checkout->is_registration_required() && ! is_user_logged_in() ) {
	echo esc_html( apply_filters( 'woocommerce_checkout_must_be_logged_in_message', __( 'You must be logged in to checkout.', 'digistore' ) ) );
	return;
}

$needs_shipping  = WC()->cart && WC()->cart->needs_shipping_address();
$order_fields    = $checkout->get_checkout_fields( 'order' );
$show_ship_block = $needs_shipping || ! empty( $order_fields );
?>

<div class="checkout__grid ds-checkout-grid">
	<div class="checkout__main">
		<a class="ds-checkout__mobile-cart-link" href="<?php echo esc_url( wc_get_cart_url() ); ?>"><i class="fa-solid fa-arrow-left" aria-hidden="true"></i> <?php esc_html_e( 'Edit cart', 'digistore' ); ?></a>
		<?php if ( get_theme_mod( 'digistore_co_coupon', true ) && wc_coupons_enabled() ) : ?>
			<section class="ds-checkout-coupon" aria-labelledby="dsCheckoutCouponTitle">
				<h2 id="dsCheckoutCouponTitle" class="screen-reader-text"><?php echo esc_html( get_theme_mod( 'digistore_co_coupon_title', __( 'Discount code', 'digistore' ) ) ); ?></h2>
				<?php woocommerce_checkout_coupon_form(); ?>
			</section>
		<?php endif; ?>

		<form name="checkout" method="post" class="checkout woocommerce-checkout ds-checkout" action="<?php echo esc_url( wc_get_checkout_url() ); ?>" enctype="multipart/form-data" aria-label="<?php echo esc_attr__( 'Checkout', 'digistore' ); ?>">
			<div id="formArea">
				<div id="customer_details" class="ds-customer-details">
					<div class="block" id="dsBillingBlock">
						<div class="block__hd">
							<i class="bi fa-solid fa-user" style="background:var(--brand-50);color:var(--brand-600)" aria-hidden="true"></i>
							<div>
								<h2><?php echo esc_html( get_theme_mod( 'digistore_co_contact_title', __( 'Contact and billing details', 'digistore' ) ) ); ?></h2>
								<p><?php echo esc_html( get_theme_mod( 'digistore_co_contact_sub', __( "We'll send your receipt and download link here", 'digistore' ) ) ); ?></p>
							</div>
						</div>
						<div class="block__body" id="dsBillingSlot">
							<?php do_action( 'woocommerce_checkout_before_customer_details' ); ?>
							<?php
							if ( $checkout->get_checkout_fields() ) {
								do_action( 'woocommerce_checkout_billing' );
							}
							?>
						</div>
					</div>

					<?php if ( $show_ship_block ) : ?>
						<div class="block" id="dsShipBlock">
							<div class="block__hd">
								<i class="bi fa-solid fa-location-dot" style="background:var(--sky-50);color:var(--sky-500)" aria-hidden="true"></i>
								<div>
									<h2><?php echo esc_html( $needs_shipping ? get_theme_mod( 'digistore_co_ship_title', __( 'Shipping address', 'digistore' ) ) : get_theme_mod( 'digistore_co_notes_title', __( 'Additional information', 'digistore' ) ) ); ?></h2>
									<p><?php echo esc_html( $needs_shipping ? get_theme_mod( 'digistore_co_ship_sub', __( 'Where should we send physical items?', 'digistore' ) ) : get_theme_mod( 'digistore_co_notes_sub', __( 'Anything we should know about your order?', 'digistore' ) ) ); ?></p>
								</div>
							</div>
							<div class="block__body" id="dsShipSlot">
								<?php do_action( 'woocommerce_checkout_shipping' ); ?>
								<?php do_action( 'woocommerce_checkout_after_customer_details' ); ?>
							</div>
						</div>
					<?php else : ?>
						<div class="ds-ship-hooks" id="dsShipSlot">
							<?php do_action( 'woocommerce_checkout_shipping' ); ?>
							<?php do_action( 'woocommerce_checkout_after_customer_details' ); ?>
						</div>
					<?php endif; ?>
				</div>

				<div class="block" id="dsOrderTableBlock">
					<div class="block__hd">
						<i class="bi fa-solid fa-credit-card" style="background:var(--brand-50);color:var(--brand-600)" aria-hidden="true"></i>
						<div>
							<h2><?php echo esc_html( get_theme_mod( 'digistore_co_pay_title', __( 'Review and payment', 'digistore' ) ) ); ?></h2>
							<p><?php echo esc_html( get_theme_mod( 'digistore_co_pay_sub', __( 'Review your order, choose a payment method, and place your order securely.', 'digistore' ) ) ); ?></p>
						</div>
					</div>
					<div class="block__body">
						<?php do_action( 'woocommerce_checkout_before_order_review_heading' ); ?>
						<h3 id="order_review_heading" class="ds-order-review__title"><?php echo esc_html( get_theme_mod( 'digistore_co_review_title', __( 'Your order', 'digistore' ) ) ); ?></h3>
						<p class="ds-order-review__hint"><?php echo esc_html( get_theme_mod( 'digistore_co_review_sub', __( 'Your total updates automatically if you change your details or apply a coupon.', 'digistore' ) ) ); ?></p>
						<?php do_action( 'woocommerce_checkout_before_order_review' ); ?>
						<div id="order_review" class="woocommerce-checkout-review-order">
							<?php do_action( 'woocommerce_checkout_order_review' ); ?>
						</div>
						<?php do_action( 'woocommerce_checkout_after_order_review' ); ?>
					</div>
				</div>
			</div>
		</form>
	</div>

	<!-- Live order summary is a sibling of (not nested within) the checkout form. -->
	<aside class="summary" id="dsSummary" aria-label="<?php esc_attr_e( 'Order summary', 'digistore' ); ?>">
		<div class="summary__hd">
			<h3><?php echo esc_html( get_theme_mod( 'digistore_co_sum_title', __( 'Order summary', 'digistore' ) ) ); ?></h3>
			<a href="<?php echo esc_url( wc_get_cart_url() ); ?>"><?php esc_html_e( 'Edit cart', 'digistore' ); ?></a>
		</div>
		<div id="dsSumItems"></div>
		<div id="dsSumLines"></div>
		<div class="stotal"><span><?php esc_html_e( 'Total', 'digistore' ); ?></span><strong id="dsSumTotal" aria-live="polite">…</strong></div>

		<ul class="trust-list" id="dsTrustList">
			<?php foreach ( preg_split( '/\r?\n/', (string) get_theme_mod( 'digistore_co_trust', "Instant download after payment\nLifetime free updates included\n30-day money-back guarantee\nSecure 256-bit SSL encryption\n24/7 human support" ) ) as $t ) :
				$t = trim( $t );
				if ( '' === $t ) {
					continue;
				}
				?>
				<li><i class="fa-solid fa-check" aria-hidden="true"></i> <?php echo esc_html( $t ); ?></li>
			<?php endforeach; ?>
		</ul>
		<?php if ( get_theme_mod( 'digistore_co_powered', true ) ) : ?>
			<div class="powered"><?php esc_html_e( 'Payments secured by', 'digistore' ); ?> <i class="fa-brands fa-stripe" aria-hidden="true"></i> Stripe &amp; <i class="fa-brands fa-paypal" aria-hidden="true"></i> PayPal</div>
		<?php endif; ?>
	</aside>
</div>

<?php do_action( 'woocommerce_after_checkout_form', $checkout ); ?>
