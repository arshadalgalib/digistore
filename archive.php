<?php
/**
 * The template for displaying archive pages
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
	<div class="sec-head rv" style="text-align:left;margin-bottom:40px">
		<span class="eyebrow"><i class="fa-solid fa-folder-open"></i> <?php esc_html_e( 'Archive', 'digistore' ); ?></span>
		<h2><?php the_archive_title(); ?></h2>
		<?php if ( get_the_archive_description() ) : ?>
			<p><?php echo wp_kses_post( get_the_archive_description() ); ?></p>
		<?php endif; ?>
	</div>

	<div class="content-sidebar-wrap" style="display:grid;grid-template-columns:1fr 340px;gap:48px;align-items:start">
		<main id="primary" class="site-main">
			<?php
			if ( have_posts() ) :
				while ( have_posts() ) :
					the_post();
					get_template_part( 'template-parts/content/content' );
				endwhile;

				the_posts_pagination(
					array(
						'prev_text' => '<i class="fa-solid fa-arrow-left"></i>',
						'next_text' => '<i class="fa-solid fa-arrow-right"></i>',
					)
				);
			else :
				get_template_part( 'template-parts/content/content-none' );
			endif;
			?>
		</main>

		<aside class="blog-sidebar">
			<?php if ( is_active_sidebar( 'sidebar-blog' ) ) : ?>
				<?php dynamic_sidebar( 'sidebar-blog' ); ?>
			<?php endif; ?>
		</aside>
	</div>
</div>

<?php
get_footer();
