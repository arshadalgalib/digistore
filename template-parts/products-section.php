<?php
/**
 * Template part: Homepage Products Grid Section — dynamic WooCommerce catalog + category filters.
 *
 * @package DigiStore
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$eyebrow   = get_theme_mod( 'digistore_prod_eyebrow', 'Curated catalog' );
$title     = get_theme_mod( 'digistore_prod_title', 'Ready-to-use <span class="grad">digital products</span>' );
$sub       = get_theme_mod( 'digistore_prod_sub', 'Hand-crafted, thoroughly tested and maintained. Lifetime free updates included.' );
$count     = absint( get_theme_mod( 'digistore_prod_count', 12 ) );
$btn_text  = get_theme_mod( 'digistore_prod_btn_text', 'Browse all 180+ digital assets' );
$btn_url   = get_theme_mod( 'digistore_prod_btn_url', '' );

if ( '' !== $btn_url ) {
	$browse_url = digistore_resolve_url( $btn_url, home_url( '/#products' ) );
} else {
	$archive    = get_post_type_archive_link( 'product' );
	$browse_url = $archive ? $archive : home_url( '/#products' );
}

$q_args = array(
	'post_type'      => 'product',
	'posts_per_page' => $count > 0 ? $count : 12,
	'post_status'    => 'publish',
	'no_found_rows'  => true,
);
// Exclude hidden / search-only products when WooCommerce visibility taxonomy exists.
if ( taxonomy_exists( 'product_visibility' ) ) {
	$q_args['tax_query'] = array(
		array(
			'taxonomy' => 'product_visibility',
			'field'    => 'name',
			'terms'    => array( 'exclude-from-catalog' ),
			'operator' => 'NOT IN',
		),
	);
}
$p_query = new WP_Query( $q_args );

// Collect real category filters from the queried products (or demo fallback).
$filter_cats = array();
if ( $p_query->have_posts() ) {
	foreach ( $p_query->posts as $post_obj ) {
		$p_terms = get_the_terms( $post_obj->ID, 'product_cat' );
		if ( ! empty( $p_terms ) && ! is_wp_error( $p_terms ) ) {
			foreach ( $p_terms as $pt ) {
				if ( 'uncategorized' === $pt->slug ) {
					continue;
				}
				$filter_cats[ $pt->slug ] = $pt->name;
			}
		}
	}
	$filter_cats = array_slice( $filter_cats, 0, 6, true );
} else {
	$default_products = digistore_get_default_products();
	foreach ( $default_products as $dp ) {
		if ( ! empty( $dp['cat'] ) && ! empty( $dp['cat_label'] ) ) {
			$filter_cats[ $dp['cat'] ] = $dp['cat_label'];
		}
	}
}
?>
<section class="sec sec--alt" id="products">
	<div class="wrap">
		<div class="sec-head sec-head--split rv">
			<div>
				<?php if ( $eyebrow ) : ?><span class="eyebrow"><i class="fa-solid fa-sparkles"></i> <?php echo esc_html( $eyebrow ); ?></span><?php endif; ?>
				<h2><?php echo wp_kses_post( $title ); ?></h2>
				<?php if ( $sub ) : ?><p><?php echo esc_html( $sub ); ?></p><?php endif; ?>
			</div>

			<?php if ( ! empty( $filter_cats ) ) : ?>
			<div class="p-filters" role="tablist" aria-label="<?php esc_attr_e( 'Filter products by category', 'digistore' ); ?>">
				<button type="button" class="p-filter active" data-cat="all"><?php esc_html_e( 'All', 'digistore' ); ?></button>
				<?php foreach ( $filter_cats as $slug => $name ) : ?>
					<button type="button" class="p-filter" data-cat="<?php echo esc_attr( $slug ); ?>"><?php echo esc_html( $name ); ?></button>
				<?php endforeach; ?>
			</div>
			<?php endif; ?>
		</div>

		<div class="grid-p" id="prodGrid">
			<?php
			if ( $p_query->have_posts() ) {
				$i = 0;
				while ( $p_query->have_posts() ) {
					$p_query->the_post();
					get_template_part(
						'template-parts/product/card',
						null,
						array(
							'is_post' => true,
							'index'   => $i++,
						)
					);
				}
				wp_reset_postdata();
			} else {
				foreach ( $default_products as $index => $prod ) {
					$prod['index'] = $index;
					get_template_part( 'template-parts/product/card', null, $prod );
				}
			}
			?>
		</div>

		<?php if ( $btn_text ) : ?>
		<div style="text-align:center;margin-top:48px" class="rv">
			<a href="<?php echo esc_url( $browse_url ); ?>" class="btn btn--ghost btn--lg">
				<?php echo esc_html( $btn_text ); ?> <i class="fa-solid fa-arrow-right"></i>
			</a>
		</div>
		<?php endif; ?>
	</div>
</section>
