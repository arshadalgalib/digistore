<?php
/**
 * Template part: Standard Post Excerpt Card
 *
 * @package DigiStore
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<article id="post-<?php the_ID(); ?>" <?php post_class( 'card post-card rv' ); ?> style="margin-bottom:32px">
	<?php if ( has_post_thumbnail() ) : ?>
		<div class="product__media" style="aspect-ratio:16/9;overflow:hidden">
			<a href="<?php the_permalink(); ?>">
				<?php the_post_thumbnail( 'digistore-card', array( 'style' => 'width:100%;height:100%;object-fit:cover' ) ); ?>
			</a>
		</div>
	<?php endif; ?>

	<div class="product__body" style="padding:24px">
		<div class="post-meta" style="font-size:.85rem;color:var(--text-3);margin-bottom:10px">
			<?php digistore_posted_on(); ?>
			<span style="margin:0 8px">·</span>
			<?php digistore_posted_by(); ?>
		</div>

		<h2 class="post-title" style="font-size:1.45rem;margin-bottom:12px">
			<a href="<?php the_permalink(); ?>"><?php echo esc_html( get_the_title() ); ?></a>
		</h2>

		<div class="post-excerpt" style="color:var(--text-2);margin-bottom:18px;line-height:1.65">
			<?php the_excerpt(); ?>
		</div>

		<a href="<?php the_permalink(); ?>" class="btn btn--brand btn--sm">
			<?php esc_html_e( 'Read article', 'digistore' ); ?> <i class="fa-solid fa-arrow-right"></i>
		</a>
	</div>
</article>
