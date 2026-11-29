<?php
/**
 * Template Name: Cart
 * Renders the real WooCommerce cart inside theme styling.
 * Assign to your Cart page via Page Attributes > Template.
 *
 * Supports both the WooCommerce Cart Block and the classic cart shortcode.
 * When the page content already contains the Cart Block (or the Classic
 * Shortcode block) it is rendered as-is; otherwise the classic shortcode is
 * used as a fallback.
 *
 * @package DigiStore
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();
?>

<div class="cart-page">
	<div class="wrap">
		<div class="sec-head rv" style="margin-bottom:32px">
			<span class="eyebrow"><i class="fa-solid fa-bag-shopping"></i> <?php esc_html_e( 'Your cart', 'digistore' ); ?></span>
			<h2><?php esc_html_e( 'Review your items', 'digistore' ); ?></h2>
		</div>

		<?php if ( ! function_exists( 'WC' ) ) : ?>
			<div class="woocommerce-info" style="max-width:640px;margin:0 auto">
				<?php esc_html_e( 'The cart requires WooCommerce to be installed and active.', 'digistore' ); ?>
			</div>
		<?php else : ?>
			<?php
			while ( have_posts() ) :
				the_post();
				$uses_blocks = function_exists( 'has_block' ) && ( has_block( 'woocommerce/cart', get_the_ID() ) || has_block( 'woocommerce/classic-shortcode', get_the_ID() ) );
				?>
				<div class="cart-page__native<?php echo $uses_blocks ? ' cart-page__blocks' : ''; ?>">
					<?php
					if ( $uses_blocks ) {
						the_content();
					} else {
						echo do_shortcode( '[woocommerce_cart]' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
					}
					?>
				</div>
			<?php endwhile; ?>
		<?php endif; ?>
	</div>
</div>

<?php
get_footer();
