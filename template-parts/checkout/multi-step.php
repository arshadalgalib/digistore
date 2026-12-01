<?php
/**
 * Template part: Checkout wrapper (delegates exclusively to WooCommerce).
 *
 * Legacy non-WC demo card inputs have been removed; payment fields are
 * always rendered by active WooCommerce payment gateways.
 *
 * @package DigiStore
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( class_exists( 'WooCommerce' ) ) {
	echo do_shortcode( '[woocommerce_checkout]' );
} else {
	?>
	<div class="woocommerce-info">
		<?php esc_html_e( 'Checkout is currently unavailable because WooCommerce is not active.', 'digistore' ); ?>
	</div>
	<?php
}
