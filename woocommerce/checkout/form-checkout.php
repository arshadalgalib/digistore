<?php
/**
 * DigiStore — WooCommerce checkout form override.
 *
 * Layout is split into Information → Payment → Review steps, but the DOM
 * stays WooCommerce-native:
 *  - All checkout fields live inside the single <form name="checkout">.
 *  - The coupon form is rendered OUTSIDE that form (in the order summary),
 *    so it is never a nested <form> (which browsers reject and which broke
 *    coupon submission).
 *  - Core hooks (billing, shipping, order review, payment) are fired via
 *    do_action() so extensions keep working.
 *
 * @package DigiStore
 * @version 9.4.0
 */

defined( 'ABSPATH' ) || exit;

/*
 * Move the coupon form out of `woocommerce_before_checkout_form` so we can
 * render it in the summary column, outside the main checkout form. The
 * login form (also on this hook) stays where WooCommerce puts it.
 */
remove_action( 'woocommerce_before_checkout_form', 'woocommerce_checkout_coupon_form', 10 );
do_action( 'woocommerce_before_checkout_form', $checkout );

// If checkout registration is disabled and not logged in, the customer must log in.
if ( ! $checkout->is_registration_enabled() && $checkout->is_registration_required() && ! is_user_logged_in() ) {
	echo esc_html( apply_filters( 'woocommerce_checkout_must_be_logged_in_message', __( 'You must be logged in to checkout.', 'digistore' ) ) );
	return;
}

$step1 = get_theme_mod( 'digistore_co_step1', __( 'Information', 'digistore' ) );
$step2 = get_theme_mod( 'digistore_co_step2', __( 'Payment', 'digistore' ) );
$step3 = get_theme_mod( 'digistore_co_step3', __( 'Review', 'digistore' ) );
$show_indicator = get_theme_mod( 'digistore_co_indicator', true );

$needs_shipping  = WC()->cart && WC()->cart->needs_shipping_address();
$order_fields    = $checkout->get_checkout_fields( 'order' );
$show_ship_block = $needs_shipping || ! empty( $order_fields );
?>
<?php if ( $show_indicator ) : ?>
<div class="ds-steps-ind" id="dsStepsInd" aria-hidden="true">
	<div class="hdr__step active" data-step="0"><span class="num">1</span> <?php echo esc_html( $step1 ); ?></div>
	<i class="fa-solid fa-chevron-right hdr__chev"></i>
	<div class="hdr__step" data-step="1"><span class="num">2</span> <?php echo esc_html( $step2 ); ?></div>
	<i class="fa-solid fa-chevron-right hdr__chev"></i>
	<div class="hdr__step" data-step="2"><span class="num">3</span> <?php echo esc_html( $step3 ); ?></div>
</div>
<?php endif; ?>

<div class="checkout__grid ds-checkout-grid">

	<form name="checkout" method="post" class="checkout woocommerce-checkout ds-checkout" action="<?php echo esc_url( wc_get_checkout_url() ); ?>" enctype="multipart/form-data" aria-label="<?php echo esc_attr__( 'Checkout', 'digistore' ); ?>">

		<div id="formArea">

			<!-- STEP 1 — INFORMATION -->
			<div class="step-panel active" id="dsStep0">
				<div class="block">
					<div class="block__hd">
						<i class="bi fa-solid fa-user" style="background:var(--brand-50);color:var(--brand-600)"></i>
						<div><h2><?php echo esc_html( get_theme_mod( 'digistore_co_contact_title', __( 'Contact information', 'digistore' ) ) ); ?></h2><p><?php echo esc_html( get_theme_mod( 'digistore_co_contact_sub', __( "We'll send your receipt and download link here", 'digistore' ) ) ); ?></p></div>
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
						<i class="bi fa-solid fa-location-dot" style="background:var(--sky-50);color:var(--sky-500)"></i>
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
				<?php endif; ?>

				<div class="step-nav">
					<a href="<?php echo esc_url( wc_get_cart_url() ); ?>" class="btn btn--ghost"><i class="fa-solid fa-arrow-left"></i> <?php esc_html_e( 'Back to cart', 'digistore' ); ?></a>
					<button type="button" class="btn btn--brand btn--lg" data-next="1"><?php esc_html_e( 'Continue to payment', 'digistore' ); ?> <i class="fa-solid fa-arrow-right"></i></button>
				</div>
			</div>

			<!-- STEP 2 — PAYMENT -->
			<div class="step-panel" id="dsStep1">
				<div class="block">
					<div class="block__hd">
						<i class="bi fa-solid fa-credit-card" style="background:var(--brand-50);color:var(--brand-600)"></i>
						<div><h2><?php echo esc_html( get_theme_mod( 'digistore_co_pay_title', __( 'Payment method', 'digistore' ) ) ); ?></h2><p><?php echo esc_html( get_theme_mod( 'digistore_co_pay_sub', __( 'All transactions are encrypted and secure', 'digistore' ) ) ); ?></p></div>
					</div>
					<div class="block__body">
						<div id="dsPaySlot"><p class="muted"><?php esc_html_e( 'Loading payment methods…', 'digistore' ); ?></p></div>
					</div>
				</div>

				<?php if ( get_theme_mod( 'digistore_co_coupon', true ) && wc_coupons_enabled() ) : ?>
				<div class="block">
					<div class="block__hd">
						<i class="bi fa-solid fa-tag" style="background:var(--mint-50);color:var(--mint-500)"></i>
						<div><h2><?php echo esc_html( get_theme_mod( 'digistore_co_coupon_title', __( 'Discount code', 'digistore' ) ) ); ?></h2></div>
					</div>
					<div class="block__body">
						<p class="muted" style="margin:0 0 10px"><?php esc_html_e( 'Have a coupon? Open the coupon box in your order summary.', 'digistore' ); ?></p>
						<button type="button" class="btn btn--ghost btn--sm" data-ds-coupon><i class="fa-solid fa-tag"></i> <?php esc_html_e( 'Enter a coupon code', 'digistore' ); ?></button>
					</div>
				</div>
				<?php endif; ?>

				<div class="step-nav">
					<button type="button" class="btn btn--ghost" data-prev="0"><i class="fa-solid fa-arrow-left"></i> <?php esc_html_e( 'Back', 'digistore' ); ?></button>
					<button type="button" class="btn btn--brand btn--lg" data-next="2"><?php esc_html_e( 'Review order', 'digistore' ); ?> <i class="fa-solid fa-arrow-right"></i></button>
				</div>
			</div>

			<!-- STEP 3 — REVIEW -->
			<div class="step-panel" id="dsStep2">
				<div class="block">
					<div class="block__hd">
						<i class="bi fa-solid fa-list-check" style="background:var(--brand-50);color:var(--brand-600)"></i>
						<div><h2><?php echo esc_html( get_theme_mod( 'digistore_co_review_title', __( 'Review your order', 'digistore' ) ) ); ?></h2><p><?php echo esc_html( get_theme_mod( 'digistore_co_review_sub', __( 'Please double-check everything before placing your order', 'digistore' ) ) ); ?></p></div>
					</div>
					<div class="block__body" style="display:grid;gap:18px">
						<div id="dsReviewCards" style="display:grid;grid-template-columns:1fr 1fr;gap:14px"></div>
						<div id="dsTermsSlot"></div>
						<div id="dsPlaceSlot"></div>
					</div>
				</div>

				<div class="block" id="dsOrderTableBlock">
					<div class="block__hd">
						<i class="bi fa-solid fa-receipt" style="background:var(--amber-50);color:var(--amber-500)"></i>
						<div><h2><?php esc_html_e( 'Order details', 'digistore' ); ?></h2></div>
					</div>
					<div class="block__body">
						<?php do_action( 'woocommerce_checkout_before_order_review_heading' ); ?>
						<h3 id="order_review_heading" class="screen-reader-text"><?php esc_html_e( 'Your order', 'digistore' ); ?></h3>
						<?php do_action( 'woocommerce_checkout_before_order_review' ); ?>
						<div id="order_review" class="woocommerce-checkout-review-order">
							<?php do_action( 'woocommerce_checkout_order_review' ); ?>
						</div>
						<?php do_action( 'woocommerce_checkout_after_order_review' ); ?>
					</div>
				</div>

				<div class="step-nav">
					<button type="button" class="btn btn--ghost" data-prev="1"><i class="fa-solid fa-arrow-left"></i> <?php esc_html_e( 'Back', 'digistore' ); ?></button>
				</div>
			</div>

		</div>
	</form>

	<!-- RIGHT — LIVE ORDER SUMMARY (outside the checkout form) -->
	<aside class="summary" id="dsSummary" aria-label="<?php esc_attr_e( 'Order summary', 'digistore' ); ?>">
		<div class="summary__hd">
			<h3><?php echo esc_html( get_theme_mod( 'digistore_co_sum_title', __( 'Order summary', 'digistore' ) ) ); ?></h3>
			<a href="<?php echo esc_url( wc_get_cart_url() ); ?>"><?php esc_html_e( 'Edit cart', 'digistore' ); ?></a>
		</div>
		<div id="dsSumItems"></div>
		<div id="dsSumLines"></div>
		<div class="stotal"><span><?php esc_html_e( 'Total', 'digistore' ); ?></span><strong id="dsSumTotal">…</strong></div>

		<?php if ( get_theme_mod( 'digistore_co_coupon', true ) && wc_coupons_enabled() ) : ?>
		<div class="ds-summary-coupon" id="dsCouponSlot">
			<?php woocommerce_checkout_coupon_form(); ?>
		</div>
		<?php endif; ?>

		<ul class="trust-list" id="dsTrustList">
			<?php foreach ( preg_split( '/\r?\n/', (string) get_theme_mod( 'digistore_co_trust', "Instant download after payment\nLifetime free updates included\n30-day money-back guarantee\nSecure 256-bit SSL encryption\n24/7 human support" ) ) as $t ) :
				$t = trim( $t );
				if ( '' === $t ) {
					continue;
				}
				?>
				<li><i class="fa-solid fa-check"></i> <?php echo esc_html( $t ); ?></li>
			<?php endforeach; ?>
		</ul>
		<?php if ( get_theme_mod( 'digistore_co_powered', true ) ) : ?>
		<div class="powered"><?php esc_html_e( 'Payments secured by', 'digistore' ); ?> <i class="fa-brands fa-stripe"></i> Stripe &amp; <i class="fa-brands fa-paypal"></i> PayPal</div>
		<?php endif; ?>
	</aside>
</div>

<?php do_action( 'woocommerce_after_checkout_form', $checkout ); ?>
