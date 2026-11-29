<?php
/**
 * Template part: Mobile sticky buy bar (WooCommerce-native price & stock/type aware).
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
$label   = get_theme_mod( 'digistore_sp_mbar_label', __( 'Add to cart', 'digistore' ) );
$product = function_exists( 'wc_get_product' ) ? wc_get_product( $post_id ) : null;
$in_stock    = ! $product || $product->is_in_stock();
$purchasable = ! $product || $product->is_purchasable();
$is_external = $product && $product->is_type( 'external' );
$is_options  = $product && $product->is_type( array( 'variable', 'grouped' ) );

if ( $product && $product->is_type( 'variable' ) ) {
	$prices = $product->get_variation_prices( true );
	$min    = ! empty( $prices['price'] ) ? (float) min( $prices['price'] ) : 0;
	$price  = $min ? wc_price( $min ) : $product->get_price_html();
} else {
	$legacy_price = get_post_meta( $post_id, '_product_price', true );
	$price        = $product ? $product->get_price_html() : ( '' !== (string) $legacy_price ? digistore_format_price( $legacy_price ) : '' );
}
?>
<div class="mbar" id="mbar">
	<div class="mbar__p"><small><?php esc_html_e( 'Total', 'digistore' ); ?></small><b id="mbarPrice"><?php echo wp_kses_post( $price ); ?></b></div>
	<?php if ( $is_external ) : ?>
		<a class="btn btn--brand" href="<?php echo esc_url( $product->get_product_url() ?: get_permalink( $post_id ) ); ?>" target="_blank" rel="noopener noreferrer"><i class="fa-solid fa-arrow-up-right-from-square"></i> <?php echo esc_html( $product->single_add_to_cart_text() ); ?></a>
	<?php elseif ( ! $in_stock || ! $purchasable ) : ?>
		<button type="button" class="btn btn--ghost" disabled><?php esc_html_e( 'Out of stock', 'digistore' ); ?></button>
	<?php else : ?>
		<button type="button" class="btn btn--brand" id="mbarBtn"><i class="fa-solid <?php echo $is_options ? 'fa-list-check' : 'fa-cart-plus'; ?>"></i> <?php echo esc_html( $is_options ? __( 'Select options', 'digistore' ) : $label ); ?></button>
	<?php endif; ?>
</div>
