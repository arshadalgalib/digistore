<?php
/**
 * Template Name: Help Center
 * Description: DigiStore Knowledge Base landing — search, categories, featured and latest articles. Rendered directly in PHP, no blocks or shortcodes.
 *
 * @package DigiStore
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();
?>

<div class="dkb dkb-landing-page">
	<header class="dkb-hero">
		<div class="wrap">
			<h1 class="dkb-hero__title"><?php the_title(); ?></h1>
			<p class="dkb-hero__sub"><?php esc_html_e( 'Guides, installation help, troubleshooting, licensing and FAQs — searchable in one place.', 'digistore' ); ?></p>
			<?php dkb_search_bar( get_theme_mod( 'digistore_kb_search_ph', __( 'Search documentation…', 'digistore' ) ), 0, false ); ?>
		</div>
	</header>

	<div class="wrap" style="padding-bottom:50px">
		<h2 class="dkb-h2"><?php esc_html_e( 'Browse by category', 'digistore' ); ?></h2>
		<div class="dkb-cats dkb-cats--3">
			<?php foreach ( dkb_category_tree() as $node ) { dkb_cat_card( $node, true ); } ?>
		</div>

		<?php
		$featured = new WP_Query( dkb_base_args( array(
			'posts_per_page' => 6,
			'no_found_rows'  => true,
			'meta_query'     => array( array( 'key' => '_dkb_featured', 'value' => '1', 'compare' => '=' ) ),
		) ) );
		if ( $featured->have_posts() ) :
			?>
			<h2 class="dkb-h2"><?php esc_html_e( 'Featured articles', 'digistore' ); ?></h2>
			<div class="dkb-cards">
				<?php foreach ( $featured->posts as $p ) : if ( ! dkb_can_view( $p->ID ) ) continue; dkb_article_card( $p->ID ); endforeach; ?>
			</div>
		<?php endif; ?>

		<?php if ( is_user_logged_in() ) :
			$my = dkb_my_products_docs( get_current_user_id() );
			if ( $my ) :
				?>
				<h2 class="dkb-h2"><?php esc_html_e( 'My products documentation', 'digistore' ); ?></h2>
				<div class="dkb-mydocs">
					<?php foreach ( $my as $it ) : ?>
						<div class="dkb-mydocs__row">
							<div><strong><?php echo esc_html( $it['title'] ); ?></strong><br><small><?php echo esc_html( sprintf( _n( '%d article', '%d articles', $it['count'], 'digistore' ), $it['count'] ) ); ?></small></div>
							<a class="dkb-btn dkb-btn--ghost" href="<?php echo esc_url( $it['docs_url'] ); ?>"><?php esc_html_e( 'View Documentation', 'digistore' ); ?></a>
						</div>
					<?php endforeach; ?>
				</div>
			<?php endif; endif; ?>

		<h2 class="dkb-h2"><?php esc_html_e( 'Latest updates', 'digistore' ); ?></h2>
		<div class="dkb-cards">
			<?php
			$latest = new WP_Query( dkb_base_args( array( 'posts_per_page' => 6, 'no_found_rows' => true ) ) );
			foreach ( $latest->posts as $p ) :
				if ( ! dkb_can_view( $p->ID ) ) continue;
				dkb_article_card( $p->ID );
			endforeach;
			?>
		</div>

		<p style="margin-top:22px">
			<a class="dkb-btn dkb-btn--primary" href="<?php echo esc_url( dkb_archive_url() ); ?>"><?php esc_html_e( 'Browse all documentation', 'digistore' ); ?> <i class="fa-solid fa-arrow-right"></i></a>
		</p>
	</div>
</div>

<?php get_footer(); ?>
