<?php
/**
 * DigiStore KB — Shortcodes.
 *
 * @package DigiStore
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/* [digistore_kb_search placeholder="..." product_id="0"] */
add_shortcode( 'digistore_kb_search', function( $atts ) {
	$a = shortcode_atts( array( 'placeholder' => __( 'Search documentation…', 'digistore' ), 'product_id' => 0, 'show_filters' => '1' ), $atts, 'digistore_kb_search' );
	ob_start();
	dkb_search_bar( $a['placeholder'], absint( $a['product_id'] ), '1' === $a['show_filters'] );
	return ob_get_clean();
} );

function dkb_search_bar( $placeholder = '', $product_id = 0, $filters = true ) {
	if ( '' === $placeholder ) {
		$placeholder = __( 'Search documentation…', 'digistore' );
	}
	?>
	<div class="dkb-search" data-product="<?php echo esc_attr( $product_id ); ?>">
		<div class="dkb-search__box">
			<i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
			<input type="search" class="dkb-search__input" placeholder="<?php echo esc_attr( $placeholder ); ?>" autocomplete="off" role="combobox" aria-expanded="false" aria-controls="dkb-suggest-list" aria-label="<?php esc_attr_e( 'Search documentation', 'digistore' ); ?>">
			<button type="button" class="dkb-search__btn"><?php esc_html_e( 'Search', 'digistore' ); ?></button>
		</div>
		<ul class="dkb-search__suggest" id="dkb-suggest-list" role="listbox" hidden></ul>
	</div>
	<?php
}

/* [digistore_kb_categories columns="3" show_counts="1"] */
add_shortcode( 'digistore_kb_categories', function( $atts ) {
	$a = shortcode_atts( array( 'columns' => 3, 'show_counts' => '1' ), $atts, 'digistore_kb_categories' );
	$tree = dkb_category_tree();
	ob_start();
	echo '<div class="dkb-cats dkb-cats--' . esc_attr( absint( $a['columns'] ) ) . '">';
	foreach ( $tree as $node ) {
		dkb_cat_card( $node, '1' === $a['show_counts'] );
	}
	echo '</div>';
	return ob_get_clean();
} );

function dkb_cat_card( $node, $show_counts = true ) {
	$t = $node['term'];
	$icon = dkb_term_icon( $t );
	$counts = dkb_article_counts();
	$count = isset( $counts[ (int) $t->term_id ] ) ? $counts[ (int) $t->term_id ] : 0;
	?>
	<a class="dkb-cat-card" href="<?php echo esc_url( dkb_cat_link( $t ) ); ?>">
		<span class="dkb-cat-card__icon"><i class="<?php echo esc_attr( $icon ); ?>"></i></span>
		<span class="dkb-cat-card__body">
			<strong><?php echo esc_html( $t->name ); ?></strong>
			<?php if ( $t->description ) : ?><small><?php echo esc_html( wp_trim_words( $t->description, 12, '…' ) ); ?></small><?php endif; ?>
			<?php if ( $show_counts ) : ?><em><?php printf( esc_html( _n( '%d article', '%d articles', $count, 'digistore' ) ), $count ); ?></em><?php endif; ?>
		</span>
		<i class="fa-solid fa-arrow-right dkb-cat-card__go"></i>
	</a>
	<?php
}

/* [digistore_kb_articles category="" product_id="" doc_type="" limit="6" featured="0"] */
add_shortcode( 'digistore_kb_articles', function( $atts ) {
	$a = shortcode_atts( array( 'category' => '', 'product_id' => 0, 'doc_type' => '', 'limit' => 6, 'featured' => '0' ), $atts, 'digistore_kb_articles' );
	$args = dkb_base_args( array( 'posts_per_page' => absint( $a['limit'] ), 'no_found_rows' => true ) );
	if ( '' !== $a['category'] ) {
		$args['tax_query'][] = array( 'taxonomy' => dkb_cat_tax(), 'field' => 'slug', 'terms' => sanitize_title( $a['category'] ) );
	}
	if ( '' !== $a['doc_type'] ) {
		$args['meta_query'][] = array( 'key' => '_dkb_doc_type', 'value' => sanitize_key( $a['doc_type'] ), 'compare' => '=' );
	}
	if ( absint( $a['product_id'] ) ) {
		$args['meta_query'][] = array( 'key' => '_dkb_products', 'value' => '"' . absint( $a['product_id'] ) . '"', 'compare' => 'LIKE' );
	}
	if ( '1' === $a['featured'] ) {
		$args['meta_query'][] = array( 'key' => '_dkb_featured', 'value' => '1', 'compare' => '=' );
	}
	$q = new WP_Query( $args );
	ob_start();
	echo '<div class="dkb-cards">';
	foreach ( $q->posts as $p ) {
		if ( ! dkb_can_view( $p->ID ) ) {
			continue;
		}
		dkb_article_card( $p->ID );
	}
	echo '</div>';
	return ob_get_clean();
} );

function dkb_article_card( $post_id ) {
	$cats = get_the_terms( $post_id, dkb_cat_tax() );
	$icon = get_post_meta( $post_id, '_dkb_icon', true ) ?: 'fa-solid fa-file-lines';
	$rt = (int) get_post_meta( $post_id, '_dkb_reading_time', true );
	$prods = dkb_article_products( $post_id );
	$prod_name = $prods ? get_the_title( $prods[0] ) : '';
	?>
	<a class="dkb-card" href="<?php echo esc_url( get_permalink( $post_id ) ); ?>">
		<span class="dkb-card__icon"><i class="<?php echo esc_attr( $icon ); ?>"></i></span>
		<span class="dkb-card__body">
			<strong><?php echo esc_html( get_the_title( $post_id ) ); ?></strong>
			<small><?php echo esc_html( wp_trim_words( has_excerpt( $post_id ) ? get_the_excerpt( $post_id ) : wp_strip_all_tags( get_post_field( 'post_content', $post_id ) ), 14, '…' ) ); ?></small>
			<span class="dkb-card__meta">
				<?php if ( $cats && ! is_wp_error( $cats ) ) : ?><em><?php echo esc_html( $cats[0]->name ); ?></em><?php endif; ?>
				<?php if ( $prod_name ) : ?><em>· <?php echo esc_html( $prod_name ); ?></em><?php endif; ?>
				<?php if ( $rt ) : ?><em>· <?php printf( esc_html__( '%d min read', 'digistore' ), $rt ); ?></em><?php endif; ?>
			</span>
		</span>
	</a>
	<?php
}

/* [digistore_kb] — full help-center landing (search + categories + featured + latest). */
add_shortcode( 'digistore_kb', function() {
	ob_start();
	?>
	<div class="dkb-landing">
		<?php dkb_search_bar(); ?>
		<h2 class="dkb-h2"><?php esc_html_e( 'Browse by category', 'digistore' ); ?></h2>
		<?php echo do_shortcode( '[digistore_kb_categories]' ); ?>
		<h2 class="dkb-h2"><?php esc_html_e( 'Featured articles', 'digistore' ); ?></h2>
		<?php echo do_shortcode( '[digistore_kb_articles limit="6" featured="1"]' ); ?>
		<h2 class="dkb-h2"><?php esc_html_e( 'Latest updates', 'digistore' ); ?></h2>
		<?php echo do_shortcode( '[digistore_kb_articles limit="6"]' ); ?>
	</div>
	<?php
	return ob_get_clean();
} );

/* [digistore_kb_product_docs product_id="123"] */
add_shortcode( 'digistore_kb_product_docs', function( $atts ) {
	$a = shortcode_atts( array( 'product_id' => 0 ), $atts, 'digistore_kb_product_docs' );
	$pid = absint( $a['product_id'] ) ?: get_the_ID();
	return dkb_render_product_docs( $pid );
} );

/* [digistore_kb_my_docs] — logged-in customer: docs for owned products. */
add_shortcode( 'digistore_kb_my_docs', function() {
	if ( ! is_user_logged_in() ) {
		return '<p>' . esc_html__( 'Please log in to see documentation for your products.', 'digistore' ) . '</p>';
	}
	$items = dkb_my_products_docs( get_current_user_id() );
	if ( ! $items ) {
		return '<p>' . esc_html__( 'No product documentation yet. Documentation appears here once you own a product.', 'digistore' ) . '</p>';
	}
	ob_start();
	echo '<div class="dkb-mydocs">';
	foreach ( $items as $it ) {
		echo '<div class="dkb-mydocs__row"><div><strong>' . esc_html( $it['title'] ) . '</strong><br><small>' . esc_html( sprintf( _n( '%d article', '%d articles', $it['count'], 'digistore' ), $it['count'] ) ) . '</small></div>';
		echo '<a class="dkb-btn dkb-btn--ghost" href="' . esc_url( $it['docs_url'] ) . '">' . esc_html__( 'View Documentation', 'digistore' ) . '</a></div>';
	}
	echo '</div>';
	return ob_get_clean();
} );
