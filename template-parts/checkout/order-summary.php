<?php
/**
 * Template part: Checkout Order Summary (WooCommerce-backed).
 *
 * @package DigiStore
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! function_exists( 'WC' ) || ! WC()->cart ) {
	return;
}
?>
<aside class="checkout__summary" aria-label="<?php esc_attr_e( 'Order summary', 'digistore' ); ?>">
	<div class="summary__card">
		<div class="summary__hd">
			<h3><?php esc_html_e( 'Order summary', 'digistore' ); ?></h3>
		</div>

		<div class="summary__items" id="chkItems">
			<?php foreach ( WC()->cart->get_cart() as $cart_item_key => $cart_item ) :
				$product = apply_filters( 'woocommerce_cart_item_product', $cart_item['data'], $cart_item, $cart_item_key );
				if ( ! $product || ! $product->exists() || (int) $cart_item['quantity'] <= 0 ) {
					continue;
				}
				?>
				<div class="summary__item">
					<?php echo $product->get_image( 'thumbnail' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					<div>
						<h5><?php echo esc_html( $product->get_name() ); ?></h5>
						<span class="muted"><?php echo esc_html( sprintf( __( 'Qty: %d', 'digistore' ), (int) $cart_item['quantity'] ) ); ?></span>
					</div>
					<strong><?php echo wp_kses_post( WC()->cart->get_product_subtotal( $product, $cart_item['quantity'] ) ); ?></strong>
				</div>
			<?php endforeach; ?>
		</div>

		<div class="summary__calc" style="margin-top:20px;padding-top:20px;border-top:1px solid var(--line);display:grid;gap:10px">
			<div class="summary__row">
				<span><?php esc_html_e( 'Subtotal', 'digistore' ); ?></span>
				<strong id="subtotalVal"><?php wc_cart_totals_subtotal_html(); ?></strong>
			</div>
			<div class="summary__row summary__row--total" style="padding-top:12px;border-top:2px solid var(--line);font-size:1.25rem;font-weight:800;color:var(--text)">
				<span><?php esc_html_e( 'Total', 'digistore' ); ?></span>
				<strong id="totalVal" style="color:var(--brand-600)"><?php wc_cart_totals_order_total_html(); ?></strong>
			</div>
		</div>

		<div class="summary__trust" style="margin-top:24px;padding-top:20px;border-top:1px solid var(--line);font-size:.82rem;color:var(--text-3);display:grid;gap:8px">
			<div><i class="fa-solid fa-lock" style="color:var(--brand-600)"></i> <?php esc_html_e( '256-bit encrypted checkout', 'digistore' ); ?></div>
			<div><i class="fa-solid fa-bolt" style="color:var(--mint-500)"></i> <?php esc_html_e( 'Instant digital access after payment', 'digistore' ); ?></div>
			<div><i class="fa-solid fa-shield-halved" style="color:var(--pink-500)"></i> <?php esc_html_e( '30-day money-back satisfaction guarantee', 'digistore' ); ?></div>
		</div>
	</div>
</aside>
