<?php
/**
 * Template part: Mobile sticky buy bar (WooCommerce-native price).
 *
 * @package DigiStore
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$post_id = get_the_ID();
if ( ! digistore_ppo_visible( 'mobilebar', $post_id ) ) {
	return;
}
$label = get_theme_mod( 'digistore_sp_mbar_label', __( 'Add to cart', 'digistore' ) );
$product = function_exists( 'wc_get_product' ) ? wc_get_product( $post_id ) : null;
if ( $product && $product->is_type( 'variable' ) ) {
	$prices = $product->get_variation_prices( true );
	$min = ! empty( $prices['price'] ) ? (float) min( $prices['price'] ) : 0;
	$price = $min ? wc_price( $min ) : '';
} else {
	$legacy_price = get_post_meta( $post_id, '_product_price', true );
	$price = $product ? $product->get_price_html() : ( '' !== (string) $legacy_price ? digistore_format_price( $legacy_price ) : '' );
}
?>
<div class="mbar" id="mbar">
	<div class="mbar__p"><small><?php esc_html_e( 'Total', 'digistore' ); ?></small><b id="mbarPrice"><?php echo wp_kses_post( $price ); ?></b></div>
	<button type="button" class="btn btn--brand" id="mbarBtn"><i class="fa-solid fa-cart-plus"></i> <?php echo esc_html( $label ); ?></button>
</div>
