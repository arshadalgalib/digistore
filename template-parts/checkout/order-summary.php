<?php
/**
 * Template part: Checkout Sticky Order Summary
 *
 * @package DigiStore
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<aside class="checkout__summary" aria-label="<?php esc_attr_e( 'Order summary', 'digistore' ); ?>">
	<div class="summary__card">
		<div class="summary__hd">
			<h3><?php esc_html_e( 'Order summary', 'digistore' ); ?></h3>
		</div>

		<div class="summary__items" id="chkItems">
			<!-- Rendered dynamically by checkout.js or server -->
			<div class="summary__item">
				<img src="https://images.unsplash.com/photo-1460925895917-afdab827c52f?w=300&q=80&auto=format&fit=crop" alt="">
				<div>
					<h5>BusinessPro — Corporate WordPress Theme</h5>
					<span class="muted">Qty: 1</span>
				</div>
				<strong>৳49</strong>
			</div>
		</div>

		<!-- Coupon Box -->
		<div class="coupon-box" style="margin-top:20px;padding-top:20px;border-top:1px solid var(--line)">
			<div style="display:flex;gap:8px">
				<input type="text" id="couponInput" class="input" placeholder="<?php esc_attr_e( 'Discount code (try: DIGI45)', 'digistore' ); ?>" style="text-transform:uppercase">
				<button type="button" class="btn btn--brand btn--sm" id="btnApplyCoupon"><?php esc_html_e( 'Apply', 'digistore' ); ?></button>
			</div>
			<div id="couponMsg" class="coupon-msg" style="margin-top:8px;font-size:.85rem"></div>
		</div>

		<!-- Price Rows -->
		<div class="summary__calc" style="margin-top:20px;padding-top:20px;border-top:1px solid var(--line);display:grid;gap:10px">
			<div class="summary__row">
				<span><?php esc_html_e( 'Subtotal', 'digistore' ); ?></span>
				<strong id="subtotalVal">৳49</strong>
			</div>
			<div class="summary__row" id="discountRow" style="display:none;color:var(--mint-600)">
				<span><?php esc_html_e( 'Discount', 'digistore' ); ?></span>
				<strong id="discountVal">-৳0</strong>
			</div>
			<div class="summary__row">
				<span><?php esc_html_e( 'Estimated Tax (5%)', 'digistore' ); ?></span>
				<strong id="taxVal">৳2</strong>
			</div>
			<div class="summary__row summary__row--total" style="padding-top:12px;border-top:2px solid var(--line);font-size:1.25rem;font-weight:800;color:var(--text)">
				<span><?php esc_html_e( 'Total', 'digistore' ); ?></span>
				<strong id="totalVal" style="color:var(--brand-600)">৳51</strong>
			</div>
		</div>

		<!-- Trust badges -->
		<div class="summary__trust" style="margin-top:24px;padding-top:20px;border-top:1px solid var(--line);font-size:.82rem;color:var(--text-3);display:grid;gap:8px">
			<div><i class="fa-solid fa-lock" style="color:var(--brand-600)"></i> <?php esc_html_e( '256-bit encrypted checkout', 'digistore' ); ?></div>
			<div><i class="fa-solid fa-bolt" style="color:var(--mint-500)"></i> <?php esc_html_e( 'Instant digital access after payment', 'digistore' ); ?></div>
			<div><i class="fa-solid fa-shield-halved" style="color:var(--pink-500)"></i> <?php esc_html_e( '30-day money-back satisfaction guarantee', 'digistore' ); ?></div>
		</div>
	</div>
</aside>
