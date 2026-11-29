<?php
/**
 * Template part: Product overview block.
 *
 * @package DigiStore
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$post_id = get_the_ID();
if ( ! digistore_ppo_visible( 'overview', $post_id ) ) {
	return;
}
$content = get_the_content();
$title = get_theme_mod( 'digistore_sp_overview_title', __( 'Product overview', 'digistore' ) );
?>
<section class="block rv" id="overview">
	<?php if ( $title ) : ?><div class="block__h"><i class="fa-solid fa-circle-info"></i><h2><?php echo esc_html( $title ); ?></h2></div><?php endif; ?>
	<div class="prose">
		<?php if ( trim( wp_strip_all_tags( $content ) ) ) : ?>
			<?php echo apply_filters( 'the_content', $content ); ?>
		<?php else :
			$is_physical = function_exists( 'wc_get_product' ) && ( $pp = wc_get_product( $post_id ) ) && ! $pp->is_virtual() && ! $pp->is_downloadable();
			?>
			<?php if ( $is_physical ) : ?>
				<p><strong><?php echo esc_html( get_the_title() ); ?></strong> <?php esc_html_e( 'is quality-checked, securely packed and shipped with tracking. Full details, sizing and care information are listed on this page.', 'digistore' ); ?></p>
			<?php else : ?>
				<p><strong><?php echo esc_html( get_the_title() ); ?></strong> <?php esc_html_e( 'is a polished, performance-first digital product — tested, documented and ready to ship. Full details, demos and documentation links are listed on this page.', 'digistore' ); ?></p>
			<?php endif; ?>
			<h3><?php esc_html_e( 'What you get in the download', 'digistore' ); ?></h3>
			<ul class="tick">
				<li><i class="fa-solid fa-check"></i> <span><?php esc_html_e( 'Complete source files (.zip) with documentation', 'digistore' ); ?></span></li>
				<li><i class="fa-solid fa-check"></i> <span><?php esc_html_e( 'Free lifetime updates', 'digistore' ); ?></span></li>
				<li><i class="fa-solid fa-check"></i> <span><?php esc_html_e( '6 months of author support included', 'digistore' ); ?></span></li>
			</ul>
		<?php endif; ?>
	</div>
</section>
