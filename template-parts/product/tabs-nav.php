<?php
/**
 * Template part: Sticky product tab nav (built from visible sections).
 *
 * @package DigiStore
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$post_id = get_the_ID();
$product = function_exists( 'wc_get_product' ) ? wc_get_product( $post_id ) : null;

// Only link tabs whose sections will actually render (mirror block conditions).
$has_features = ! empty( array_filter( (array) digistore_ppo( 'features', array(), $post_id ), function( $f ) {
	return ! empty( $f['title'] ) || ! empty( $f['desc'] );
} ) );
$has_changelog = ! empty( array_filter( (array) digistore_ppo( 'changelog', array(), $post_id ), function( $l ) {
	return ! empty( $l['version'] );
} ) );
$tabs = array(
	'overview'  => __( 'Overview', 'digistore' ),
	'features'  => $has_features ? __( 'Features', 'digistore' ) : false,
	'specs'     => __( 'Specifications', 'digistore' ),
	'changelog' => $has_changelog ? __( 'Changelog', 'digistore' ) : false,
	'reviews'   => __( 'Reviews', 'digistore' ),
	'faq'       => __( 'FAQ', 'digistore' ),
	'support'   => __( 'Support', 'digistore' ),
	'health'    => ( function_exists( 'dsh_is_enabled' ) && ! dsh_is_enabled() ) ? false : __( 'Health', 'digistore' ),
);
$tabs = array_filter( $tabs );
$tabs = array_filter( $tabs, function( $label, $id ) use ( $post_id ) {
	return digistore_ppo_visible( $id, $post_id );
}, ARRAY_FILTER_USE_BOTH );
if ( empty( $tabs ) || ! digistore_ppo_visible( 'tabsnav', $post_id ) ) {
	return;
}

$social = function_exists( 'digistore_product_social' ) ? digistore_product_social( $post_id ) : array( 'rcount' => 0 );
$rcount = (int) $social['rcount'];
$price_now = '';
if ( $product ) {
	if ( $product->is_type( 'variable' ) ) {
		$prices = $product->get_variation_prices( true );
		$min = ! empty( $prices['price'] ) ? (float) min( $prices['price'] ) : 0;
		$price_now = $min ? wc_price( $min ) : '';
	} else {
		$price_now = $product->get_price_html();
	}
}
if ( '' === $price_now ) {
	$legacy_price = get_post_meta( $post_id, '_product_price', true );
	$price_now = $product ? wp_strip_all_tags( $product->get_price_html() ) : ( '' !== (string) $legacy_price ? digistore_format_price( $legacy_price ) : '' );
}
?>
<nav class="tabbar" aria-label="<?php esc_attr_e( 'Product sections', 'digistore' ); ?>">
	<div class="wrap tabbar__in" id="tabbar">
		<?php $first = true; foreach ( $tabs as $id => $label ) : ?>
			<a href="#<?php echo esc_attr( $id ); ?>" class="tlink<?php echo $first ? ' active' : ''; ?>"><?php echo esc_html( $label ); ?><?php if ( 'reviews' === $id && $rcount ) : ?> <span class="muted">(<?php echo esc_html( number_format_i18n( $rcount ) ); ?>)</span><?php endif; ?></a>
		<?php $first = false; endforeach; ?>
		<div class="tabbar__buy">
			<b><?php echo wp_kses_post( $price_now ); ?></b>
			<a href="#buy" class="btn btn--brand btn--sm"><i class="fa-solid fa-cart-plus"></i> <?php esc_html_e( 'Add to cart', 'digistore' ); ?></a>
		</div>
	</div>
</nav>
