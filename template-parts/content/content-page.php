<?php
/**
 * Template part: Page Content
 *
 * @package DigiStore
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<article id="post-<?php the_ID(); ?>" <?php post_class( 'page-article' ); ?>>
	<header class="entry-header" style="margin-bottom:32px">
		<h1 class="entry-title" style="font-size:clamp(2rem,4vw,2.8rem)"><?php echo esc_html( get_the_title() ); ?></h1>
	</header>

	<div class="entry-content">
		<?php
		the_content();

		wp_link_pages(
			array(
				'before' => '<div class="page-links">' . esc_html__( 'Pages:', 'digistore' ),
				'after'  => '</div>',
			)
		);
		?>
	</div>
</article>
