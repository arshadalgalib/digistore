<?php
/**
 * The template for displaying all pages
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
	<main id="primary" class="site-main" style="max-width:880px;margin:0 auto">
		<?php
		while ( have_posts() ) :
			the_post();

			get_template_part( 'template-parts/content/content-page' );

			if ( comments_open() || get_comments_number() ) :
				comments_template();
			endif;

		endwhile;
		?>
	</main>
</div>

<?php
get_footer();
