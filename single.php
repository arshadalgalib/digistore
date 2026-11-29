<?php
/**
 * The template for displaying all single blog posts
 *
 * @package DigiStore
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();

digistore_breadcrumbs();
?>

<div class="wrap" style="padding-top:24px;padding-bottom:80px">
	<div class="content-sidebar-wrap" style="display:grid;grid-template-columns:1fr 340px;gap:48px;align-items:start">
		<main id="primary" class="site-main">
			<?php
			while ( have_posts() ) :
				the_post();

				get_template_part( 'template-parts/content/content-single' );

				the_post_navigation(
					array(
						'prev_text' => '<span class="nav-subtitle">' . esc_html__( 'Previous:', 'digistore' ) . '</span> <span class="nav-title">%title</span>',
						'next_text' => '<span class="nav-subtitle">' . esc_html__( 'Next:', 'digistore' ) . '</span> <span class="nav-title">%title</span>',
					)
				);

				if ( comments_open() || get_comments_number() ) :
					comments_template();
				endif;

			endwhile;
			?>
		</main>

		<aside class="blog-sidebar">
			<?php if ( is_active_sidebar( 'sidebar-blog' ) ) : ?>
				<?php dynamic_sidebar( 'sidebar-blog' ); ?>
			<?php else : ?>
				<div class="widget">
					<h4 class="widget-title"><?php esc_html_e( 'About DigiStore', 'digistore' ); ?></h4>
					<p><?php esc_html_e( 'A curated marketplace for premium digital products plus a studio for custom development, academic support and professional translation.', 'digistore' ); ?></p>
				</div>
				<div class="widget">
					<h4 class="widget-title"><?php esc_html_e( 'Search Articles', 'digistore' ); ?></h4>
					<?php get_search_form(); ?>
				</div>
			<?php endif; ?>
		</aside>
	</div>
</div>

<?php
get_footer();
