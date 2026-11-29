<?php
/**
 * DigiStore KB — Archive / category / search-results template.
 *
 * @package DigiStore
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();

$term = dkb_current_cat_term();
$search_q = isset( $_GET['dkb_s'] ) ? sanitize_text_field( wp_unslash( $_GET['dkb_s'] ) ) : '';
$filter_product = isset( $_GET['dkb_product'] ) ? absint( $_GET['dkb_product'] ) : 0;
$uid = get_current_user_id();
$my_docs = array();
if ( $uid && function_exists( 'dkb_my_products_docs' ) ) {
	$my_docs = dkb_my_products_docs( $uid );
}
$layout = function_exists( 'dkb_layout' ) ? dkb_layout() : 'sidebar-right';
?>

<div class="dkb dkb--<?php echo esc_attr( $layout ); ?>">
	<header class="dkb-hero">
		<div class="wrap">
			<?php
			if ( function_exists( 'dkb_breadcrumbs' ) && get_theme_mod( 'digistore_kb_show_breadcrumbs', true ) ) {
				echo dkb_breadcrumbs();
			}
			?>
			<h1 class="dkb-hero__title">
				<?php
				if ( $term ) {
					echo esc_html( $term->name );
				} elseif ( '' !== $search_q ) {
					printf( esc_html__( 'Results for “%s”', 'digistore' ), esc_html( $search_q ) );
				} elseif ( $filter_product ) {
					printf( esc_html__( '%s — Documentation', 'digistore' ), esc_html( get_the_title( $filter_product ) ) );
				} else {
					esc_html_e( 'Help Center', 'digistore' );
				}
				?>
			</h1>
			<p class="dkb-hero__sub"><?php esc_html_e( 'Guides, installation help, troubleshooting and FAQs — searchable in one place.', 'digistore' ); ?></p>
			<?php dkb_search_bar( get_theme_mod( 'digistore_kb_search_ph', __( 'Search documentation…', 'digistore' ) ), $filter_product, false ); ?>
		</div>
	</header>

	<?php $kb_show_sidebar = get_theme_mod( 'digistore_kb_show_sidebar', true ); ?>
	<div class="wrap dkb-cols<?php echo $kb_show_sidebar ? '' : ' dkb-cols--noside'; ?>">
		<?php if ( $kb_show_sidebar ) : ?>
		<button class="dkb-drawer-btn" aria-expanded="false"><i class="fa-solid fa-list"></i> <?php esc_html_e( 'Categories', 'digistore' ); ?></button>
		<aside class="dkb-sidebar<?php echo get_theme_mod( 'digistore_kb_sticky_nav', true ) ? ' is-sticky' : ''; ?>" aria-label="<?php esc_attr_e( 'Documentation navigation', 'digistore' ); ?>">
			<div class="dkb-side-block">
				<h3><?php esc_html_e( 'Categories', 'digistore' ); ?></h3>
				<ul class="dkb-catlist">
					<li><a href="<?php echo esc_url( dkb_archive_url() ); ?>"><?php esc_html_e( 'All articles', 'digistore' ); ?></a></li>
					<?php
					$cats = get_terms( array( 'taxonomy' => dkb_cat_tax(), 'hide_empty' => false, 'parent' => 0 ) );
					$acounts = dkb_article_counts();
					if ( ! is_wp_error( $cats ) ) :
						foreach ( $cats as $c ) :
							$active = $term && (int) $term->term_id === (int) $c->term_id && $term->taxonomy === $c->taxonomy;
							$ccount = isset( $acounts[ (int) $c->term_id ] ) ? $acounts[ (int) $c->term_id ] : 0;
							?>
							<li class="<?php echo $active ? 'is-active' : ''; ?>">
								<a href="<?php echo esc_url( dkb_cat_link( $c ) ); ?>"><?php echo esc_html( $c->name ); ?> <span>(<?php echo esc_html( $ccount ); ?>)</span></a>
								<?php
								$subs = get_terms( array( 'taxonomy' => dkb_cat_tax(), 'hide_empty' => false, 'parent' => $c->term_id ) );
								if ( ! is_wp_error( $subs ) && $subs ) :
									echo '<ul class="dkb-subcats">';
									foreach ( $subs as $s ) :
										$scount = isset( $acounts[ (int) $s->term_id ] ) ? $acounts[ (int) $s->term_id ] : 0;
										echo '<li><a href="' . esc_url( dkb_cat_link( $s ) ) . '">' . esc_html( $s->name ) . ' <span>(' . esc_html( $scount ) . ')</span></a></li>';
									endforeach;
									echo '</ul>';
								endif;
								?>
							</li>
						<?php endforeach; endif; ?>
				</ul>
			</div>
			<?php if ( $my_docs ) : ?>
				<div class="dkb-side-block dkb-side-block--mine">
					<h3><?php esc_html_e( 'My Products', 'digistore' ); ?></h3>
					<ul>
						<?php foreach ( array_slice( $my_docs, 0, 6 ) as $md ) : ?>
							<li><a href="<?php echo esc_url( $md['docs_url'] ); ?>"><?php echo esc_html( $md['title'] ); ?></a></li>
						<?php endforeach; ?>
					</ul>
				</div>
			<?php endif; ?>
			<div class="dkb-side-block">
				<h3><?php esc_html_e( 'Need more help?', 'digistore' ); ?></h3>
				<p><?php esc_html_e( 'Can’t find an answer? Our team replies fast.', 'digistore' ); ?></p>
				<a class="dkb-btn dkb-btn--primary" href="<?php echo esc_url( function_exists( 'dsp_account_url' ) ? dsp_account_url() : home_url( '/my-account/' ) ); ?>"><?php esc_html_e( 'Open a support ticket', 'digistore' ); ?></a>
			</div>
		</aside>
		<?php endif; ?>

		<main class="dkb-main">
			<?php if ( ! $term && '' === $search_q && ! $filter_product ) : ?>
				<h2 class="dkb-h2"><?php esc_html_e( 'Browse by category', 'digistore' ); ?></h2>
				<?php echo do_shortcode( '[digistore_kb_categories]' ); ?>
				<h2 class="dkb-h2"><?php esc_html_e( 'Featured articles', 'digistore' ); ?></h2>
				<?php echo do_shortcode( '[digistore_kb_articles limit="6" featured="1"]' ); ?>
			<?php endif; ?>

			<h2 class="dkb-h2">
				<?php
				if ( '' !== $search_q ) {
					esc_html_e( 'Search results', 'digistore' );
				} elseif ( $term ) {
					printf( esc_html__( 'Articles in %s', 'digistore' ), esc_html( $term->name ) );
				} elseif ( $filter_product ) {
					esc_html_e( 'Product documentation', 'digistore' );
				} else {
					esc_html_e( 'Latest articles', 'digistore' );
				}
				?>
			</h2>

			<?php if ( get_theme_mod( 'digistore_kb_search_filters', true ) ) : ?>
				<form class="dkb-filters" method="get" action="<?php echo esc_url( get_post_type_archive_link( DKB_CPT ) ); ?>">
					<input type="search" name="dkb_s" value="<?php echo esc_attr( $search_q ); ?>" placeholder="<?php esc_attr_e( 'Filter…', 'digistore' ); ?>">
					<?php
					wp_dropdown_categories( array(
						'taxonomy' => dkb_cat_tax(), 'name' => 'dkb_cat', 'show_option_all' => __( 'All categories', 'digistore' ),
						'hide_empty' => true, 'hierarchical' => true, 'value_field' => 'term_id',
						'selected' => $term ? (int) $term->term_id : 0,
					) );
					?>
					<select name="dkb_type">
						<option value=""><?php esc_html_e( 'All types', 'digistore' ); ?></option>
						<?php foreach ( dkb_doc_types() as $k => $l ) : ?>
							<option value="<?php echo esc_attr( $k ); ?>" <?php selected( $_GET['dkb_type'] ?? '', $k ); ?>><?php echo esc_html( $l ); ?></option>
						<?php endforeach; ?>
					</select>
					<?php
					$docs_map = function_exists( 'dkb_docs_map' ) ? dkb_docs_map() : array();
					if ( $docs_map ) :
						?>
						<select name="dkb_product">
							<option value="0"><?php esc_html_e( 'All products', 'digistore' ); ?></option>
							<?php foreach ( $docs_map as $pid => $n ) : $pt = get_the_title( $pid ); if ( ! $pt ) continue; ?>
								<option value="<?php echo esc_attr( $pid ); ?>" <?php selected( $filter_product, $pid ); ?>><?php echo esc_html( $pt ); ?> (<?php echo esc_html( $n ); ?>)</option>
							<?php endforeach; ?>
						</select>
					<?php endif; ?>
					<button class="dkb-btn dkb-btn--primary" type="submit"><?php esc_html_e( 'Filter', 'digistore' ); ?></button>
				</form>
			<?php endif; ?>

			<?php
			$paged = max( 1, get_query_var( 'paged', 1 ) );
			$args = dkb_base_args( array( 'posts_per_page' => 10, 'paged' => $paged ) );
			if ( '' !== $search_q ) {
				$args['s'] = $search_q;
			}
			if ( $filter_product ) {
				$args['meta_query'][] = array( 'key' => '_dkb_products', 'value' => '"' . $filter_product . '"', 'compare' => 'LIKE' );
			}
			if ( ! empty( $_GET['dkb_type'] ) && isset( dkb_doc_types()[ sanitize_key( $_GET['dkb_type'] ) ] ) ) {
				$args['meta_query'][] = array( 'key' => '_dkb_doc_type', 'value' => sanitize_key( $_GET['dkb_type'] ), 'compare' => '=' );
			}
			if ( $term ) {
				// Respect the taxonomy archive's own query for term pages; only override for search/filter views.
				if ( '' !== $search_q || $filter_product || ! empty( $_GET['dkb_type'] ) ) {
					$args['tax_query'] = array( array( 'taxonomy' => $term->taxonomy, 'field' => 'term_id', 'terms' => (int) $term->term_id, 'include_children' => true ) );
					$loop = new WP_Query( $args );
				} else {
					global $wp_query;
					$loop = $wp_query;
				}
			} else {
				$loop = new WP_Query( $args );
			}
			?>

			<?php if ( $loop->have_posts() ) : ?>
				<div class="dkb-cards">
					<?php while ( $loop->have_posts() ) : $loop->the_post(); ?>
						<?php if ( ! dkb_can_view( get_the_ID() ) ) continue; ?>
						<?php dkb_article_card( get_the_ID() ); ?>
					<?php endwhile; ?>
				</div>
				<nav class="dkb-pagination" aria-label="<?php esc_attr_e( 'Articles pages', 'digistore' ); ?>">
					<?php
					echo paginate_links( array(
						'total'   => $loop->max_num_pages,
						'current' => $paged,
						'prev_text' => '&laquo;', 'next_text' => '&raquo;', 'type' => 'list',
					) );
					?>
				</nav>
				<?php wp_reset_postdata(); ?>
			<?php else : ?>
				<div class="dkb-empty">
					<i class="fa-solid fa-magnifying-glass"></i>
					<h3><?php esc_html_e( 'No articles found', 'digistore' ); ?></h3>
					<p><?php esc_html_e( 'Try different keywords or browse a category.', 'digistore' ); ?></p>
					<a class="dkb-btn dkb-btn--primary" href="<?php echo esc_url( function_exists( 'dsp_account_url' ) ? dsp_account_url() : home_url( '/my-account/' ) ); ?>"><?php esc_html_e( 'Ask support', 'digistore' ); ?></a>
				</div>
			<?php endif; ?>
		</main>
	</div>
</div>

<?php get_footer(); ?>
