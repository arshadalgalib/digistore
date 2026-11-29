<?php
/**
 * Template part: Related products (WooCommerce-native).
 *
 * @package DigiStore
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$post_id = get_the_ID();
if ( ! digistore_ppo_visible( 'related', $post_id ) ) {
	return;
}
$count = absint( get_theme_mod( 'digistore_sp_related_count', 3 ) );
if ( $count < 1 ) {
	$count = 3;
}
$eyebrow = get_theme_mod( 'digistore_sp_related_eyebrow', __( 'You may also like', 'digistore' ) );
$title = get_theme_mod( 'digistore_sp_related_title', __( 'Similar <span class="grad">products</span>', 'digistore' ) );

$terms = get_the_terms( $post_id, 'product_cat' );
$qargs = array(
	'post_type' => 'product',
	'posts_per_page' => $count,
	'post__not_in' => array( $post_id ),
	'post_status' => 'publish',
	'no_found_rows' => true,
);
if ( $terms && ! is_wp_error( $terms ) ) {
	$qargs['tax_query'] = array( array( 'taxonomy' => 'product_cat', 'field' => 'term_id', 'terms' => wp_list_pluck( $terms, 'term_id' ) ) );
}
$rel = new WP_Query( $qargs );
if ( ! $rel->have_posts() ) {
	return;
}
?>
<section class="sec sec--alt" id="related">
	<div class="wrap">
		<div class="sec-head rv">
			<?php if ( $eyebrow ) : ?><span class="eyebrow"><i class="fa-solid fa-thumbs-up"></i> <?php echo esc_html( $eyebrow ); ?></span><?php endif; ?>
			<h2><?php echo wp_kses_post( $title ); ?></h2>
		</div>
		<div class="grid-p" id="relGrid">
			<?php
			$i = 0;
			while ( $rel->have_posts() ) {
				$rel->the_post();
				get_template_part( 'template-parts/product/card', null, array( 'is_post' => true, 'index' => $i++ ) );
			}
			wp_reset_postdata();
			?>
		</div>
	</div>
</section>
