<?php
/**
 * Template Name: Checkout Flow
 * Native WooCommerce checkout. Uses the theme's single-page classic template
 * (woocommerce/checkout/form-checkout.php) for the shortcode checkout and
 * renders the WooCommerce Checkout Block unchanged when the page contains it.
 *
 * @package DigiStore
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();
?>

<div class="checkout">
	<div class="wrap">
		<?php
		$title = get_theme_mod( 'digistore_co_page_title', '' );
		if ( $title ) {
			echo '<div class="sec-head" style="margin-bottom:30px"><h2>' . esc_html( $title ) . '</h2></div>';
		}
		?>
		<?php
		while ( have_posts() ) :
			the_post();
			$uses_blocks = function_exists( 'has_block' ) && ( has_block( 'woocommerce/checkout', get_the_ID() ) || has_block( 'woocommerce/classic-shortcode', get_the_ID() ) );
			?>
			<div class="checkout__native<?php echo $uses_blocks ? ' checkout__blocks' : ''; ?>">
				<?php
				if ( ! class_exists( 'WooCommerce' ) ) {
					echo '<div class="woocommerce-info">' . esc_html__( 'Checkout requires WooCommerce to be active.', 'digistore' ) . '</div>';
				} elseif ( $uses_blocks ) {
					the_content();
				} else {
					echo do_shortcode( '[woocommerce_checkout]' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
				}
				?>
			</div>
		<?php endwhile; ?>
		<?php
		$help_url = function_exists( 'digistore_contact_url' ) ? digistore_contact_url( array( 'subject' => 'support' ) ) : home_url( '/contact/' );
		?>
		<p style="margin:18px 0 0;text-align:center;font-size:.9rem;color:var(--muted,#6B7280)">
			<i class="fa-regular fa-circle-question" style="color:var(--brand-500,#6C63F1)"></i>
			<?php esc_html_e( 'Need help with your order or payment?', 'digistore' ); ?>
			<a href="<?php echo esc_url( $help_url ); ?>" style="font-weight:700;color:var(--brand-500,#6C63F1);text-decoration:underline;text-underline-offset:2px"><?php esc_html_e( 'Talk to our support team', 'digistore' ); ?></a>
		</p>
	</div>
</div>

<?php
get_footer();
