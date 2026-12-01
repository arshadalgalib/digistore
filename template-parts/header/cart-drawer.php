<?php
/**
 * Template part: Shopping Cart Flyout Drawer — WooCommerce-synced.
 *
 * @package DigiStore
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$title = get_theme_mod( 'digistore_cart_title', 'Your cart' );
$empty = get_theme_mod( 'digistore_cart_empty', 'Your cart is empty. Explore the marketplace to get started.' );
$note  = get_theme_mod( 'digistore_cart_note', 'Secure checkout · Instant download · 30-day refund' );
$btn   = get_theme_mod( 'digistore_cart_btn', 'Checkout' );

// Find checkout page URL
$checkout_page = get_pages( array( 'meta_key' => '_wp_page_template', 'meta_value' => 'page-checkout.php' ) );
$checkout_url  = ! empty( $checkout_page ) ? get_permalink( $checkout_page[0]->ID ) : home_url( '/checkout/' );
if ( function_exists( 'wc_get_checkout_url' ) ) {
	$wc_url = wc_get_checkout_url();
	if ( $wc_url ) {
		$checkout_url = $wc_url;
	}
}
$browse_url = digistore_resolve_url( get_theme_mod( 'digistore_prod_btn_url', '' ), home_url( '/#products' ) );
if ( '' === get_theme_mod( 'digistore_prod_btn_url', '' ) ) {
	$archive = get_post_type_archive_link( 'product' );
	if ( $archive ) {
		$browse_url = $archive;
	}
}

$wc_active = function_exists( 'WC' ) && WC()->cart;
$wc_count  = 0;
$wc_total  = function_exists( 'digistore_format_price' ) ? digistore_format_price( 0 ) : '$0';
if ( $wc_active ) {
	$wc_count = WC()->cart->get_cart_contents_count();
	$wc_total = WC()->cart->get_cart_total();
}
?>
<aside class="drawer" id="cart" role="dialog" aria-modal="true" aria-hidden="true" tabindex="-1" aria-label="<?php esc_attr_e( 'Shopping cart', 'digistore' ); ?>">
	<div class="drawer__hd">
		<h3>
			<?php echo esc_html( $title ); ?>
			<span class="muted" style="font-weight:500;font-size:.85rem" id="cartQtyTxt">(<?php echo esc_html( $wc_count ); ?> <?php echo esc_html( _n( 'item', 'items', $wc_count, 'digistore' ) ); ?>)</span>
		</h3>
		<button class="icon-btn js-close" aria-label="<?php esc_attr_e( 'Close cart', 'digistore' ); ?>">
			<i class="fa-solid fa-xmark"></i>
		</button>
	</div>

	<div class="drawer__bd" id="cartBody" data-empty="<?php echo esc_attr( $empty ); ?>" data-wc="<?php echo $wc_active ? '1' : '0'; ?>">
		<?php
		if ( $wc_active ) {
			echo digistore_wc_minicart_html( $empty, $browse_url ); // phpcs:ignore
		} else {
			?>
			<div class="empty">
				<i class="fa-solid fa-bag-shopping"></i>
				<p><?php echo esc_html( $empty ); ?><br><a href="<?php echo esc_url( $browse_url ); ?>" style="color:var(--brand-600)"><?php esc_html_e( 'Browse products', 'digistore' ); ?> →</a></p>
			</div>
			<?php
		}
		?>
	</div>

	<div class="drawer__ft">
		<div class="subtotal">
			<span><?php esc_html_e( 'Subtotal', 'digistore' ); ?></span>
			<strong id="cartTotal"><?php echo wp_kses_post( $wc_total ); ?></strong>
		</div>
		<?php if ( $note ) : ?>
		<p style="font-size:.78rem;color:var(--text-3);margin-bottom:14px">
			<i class="fa-solid fa-shield-halved"></i> <?php echo esc_html( $note ); ?>
		</p>
		<?php endif; ?>
		<a href="<?php echo esc_url( $checkout_url ); ?>" class="btn btn--brand btn--block" id="checkout" style="text-decoration:none;justify-content:center">
			<?php echo esc_html( $btn ); ?> <i class="fa-solid fa-arrow-right"></i>
		</a>
	</div>
</aside>
