<?php
/**
 * Template part: Single Post Content
 *
 * @package DigiStore
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<article id="post-<?php the_ID(); ?>" <?php post_class( 'single-article' ); ?>>
	<header class="entry-header" style="margin-bottom:32px">
		<h1 class="entry-title" style="font-size:clamp(2rem,4vw,2.8rem);margin-bottom:16px"><?php echo esc_html( get_the_title() ); ?></h1>
		<div class="entry-meta" style="display:flex;gap:16px;color:var(--text-3);font-size:.92rem">
			<?php digistore_posted_on(); ?>
			<span>·</span>
			<?php digistore_posted_by(); ?>
		</div>
	</header>

	<?php if ( has_post_thumbnail() ) : ?>
		<div class="entry-thumbnail" style="margin-bottom:36px;border-radius:var(--r-lg);overflow:hidden">
			<?php the_post_thumbnail( 'full', array( 'style' => 'width:100%;height:auto' ) ); ?>
		</div>
	<?php endif; ?>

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

	<footer class="entry-footer" style="margin-top:48px;padding-top:24px;border-top:1px solid var(--line)">
		<?php digistore_entry_footer(); ?>
	</footer>
</article>
