<?php
/**
 * The template for displaying search results pages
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
		<span class="eyebrow"><i class="fa-solid fa-magnifying-glass"></i> <?php esc_html_e( 'Search Results', 'digistore' ); ?></span>
		<h1>
			<?php
			/* translators: %s: search query. */
			printf( esc_html__( 'Results for: %s', 'digistore' ), '<span class="grad">' . esc_html( get_search_query() ) . '</span>' );
			?>
		</h1>
	</div>

	<?php if ( have_posts() ) : ?>
		<div class="grid-p">
			<?php
			$i = 0;
			while ( have_posts() ) :
				the_post();
				if ( 'product' === get_post_type() ) {
					get_template_part( 'template-parts/product/card', null, array( 'is_post' => true, 'index' => $i++ ) );
				} else {
					get_template_part( 'template-parts/content/content' );
				}
			endwhile;
			?>
		</div>

		<div class="pagination-wrap" style="margin-top:48px;display:flex;justify-content:center">
			<?php
			the_posts_pagination(
				array(
					'prev_text' => '<i class="fa-solid fa-arrow-left"></i>',
					'next_text' => '<i class="fa-solid fa-arrow-right"></i>',
				)
			);
			?>
		</div>
	<?php else : ?>
		<?php get_template_part( 'template-parts/content/content-none' ); ?>
	<?php endif; ?>
</div>

<?php
get_footer();
