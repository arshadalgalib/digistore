<?php
/**
 * Template part: Product specifications table (WooCommerce-native + custom rows).
 *
 * @package DigiStore
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$post_id = get_the_ID();
if ( ! digistore_ppo_visible( 'specs', $post_id ) ) {
	return;
}
$product = function_exists( 'wc_get_product' ) ? wc_get_product( $post_id ) : null;
$title = get_theme_mod( 'digistore_sp_specs_title', __( 'Specifications', 'digistore' ) );

$rows = array();
$canonical_version = function_exists( 'dsh_version' ) ? dsh_version( $post_id ) : trim( (string) get_post_meta( $post_id, '_product_version', true ) );
$canonical_version = ltrim( (string) $canonical_version, 'vV' );
if ( $product ) {
	if ( '' !== $canonical_version ) {
		$rows[] = array( __( 'Version', 'digistore' ), 'v' . $canonical_version );
	}
	if ( $product->get_sku() ) {
		$rows[] = array( __( 'SKU', 'digistore' ), $product->get_sku() );
	}
	$rows[] = array( __( 'Last updated', 'digistore' ), get_the_modified_date( 'd F Y' ) );
	$rows[] = array( __( 'Released', 'digistore' ), get_the_date( 'd F Y' ) );
	foreach ( $product->get_attributes() as $attr ) {
		if ( $attr->get_visible() ) {
			$rows[] = array( wc_attribute_label( $attr->get_name() ), $product->get_attribute( $attr->get_name() ) );
		}
	}
	if ( $product->has_dimensions() ) {
		$rows[] = array( __( 'Dimensions', 'digistore' ), wc_format_dimensions( $product->get_dimensions( false ) ) );
	}
	if ( $product->has_weight() ) {
		$rows[] = array( __( 'Weight', 'digistore' ), wc_format_weight( $product->get_weight() ) );
	}
	$files_inc = get_post_meta( $post_id, '_product_files_included', true );
	if ( $files_inc ) {
		$rows[] = array( __( 'Files included', 'digistore' ), $files_inc );
	}
} else {
	if ( '' !== $canonical_version ) {
		$rows[] = array( __( 'Latest version', 'digistore' ), 'v' . $canonical_version );
	}
	$rows[] = array( __( 'Released', 'digistore' ), get_the_date( 'd F Y' ) );
	$rows[] = array( __( 'Last updated', 'digistore' ), get_the_modified_date( 'd F Y' ) );
	$files = get_post_meta( $post_id, '_product_files_included', true );
	if ( $files ) {
		$rows[] = array( __( 'Files included', 'digistore' ), $files );
	}
}
foreach ( (array) digistore_ppo( 'specs', array(), $post_id ) as $s ) {
	if ( empty( $s['label'] ) && empty( $s['value'] ) ) {
		continue;
	}
	$rows[] = array( $s['label'], $s['value'] );
}

$cats = get_the_terms( $post_id, 'product_cat' );
$tags = $product ? wc_get_product_tag_list( $post_id ) : get_the_term_list( $post_id, 'product_tag', '', ', ' );
?>
<section class="block rv" id="specs">
	<?php if ( $title ) : ?><div class="block__h"><i class="fa-solid fa-list-check"></i><h2><?php echo esc_html( $title ); ?></h2></div><?php endif; ?>
	<?php if ( ! empty( $rows ) || $cats || $tags ) : ?>
	<dl class="spec">
		<?php foreach ( $rows as $r ) :
			if ( '' === $r[0] && '' === $r[1] ) {
				continue;
			}
			?>
			<div class="spec__row"><dt><?php echo esc_html( $r[0] ); ?></dt><dd><?php echo wp_kses_post( $r[1] ); ?></dd></div>
		<?php endforeach; ?>
		<?php if ( $cats && ! is_wp_error( $cats ) ) : ?>
			<div class="spec__row"><dt><?php esc_html_e( 'Categories', 'digistore' ); ?></dt><dd><div class="tagpills">
				<?php foreach ( $cats as $t ) : ?><a class="tagpill" href="<?php echo esc_url( get_term_link( $t ) ); ?>"><?php echo esc_html( $t->name ); ?></a><?php endforeach; ?>
			</div></dd></div>
		<?php endif; ?>
		<?php if ( $tags ) : ?>
			<div class="spec__row"><dt><?php esc_html_e( 'Tags', 'digistore' ); ?></dt><dd><div class="tagpills tagpills--tags"><?php echo wp_kses_post( $tags ); ?></div></dd></div>
		<?php endif; ?>
	</dl>
	<?php endif; ?>
</section>
