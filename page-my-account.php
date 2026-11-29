<?php
/**
 * Template Name: Customer Account Dashboard
 * Custom dynamic dashboard; native WooCommerce endpoints preserved.
 *
 * @package DigiStore
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();

if ( ! is_user_logged_in() ) {
	$is_lost_pw = function_exists( 'is_wc_endpoint_url' ) && is_wc_endpoint_url( 'lost-password' );
	?>
	<div class="dash dash--login">
		<div class="wrap" style="max-width:560px;padding-block:clamp(40px,6vw,84px)">
			<div class="sec-head" style="margin-bottom:28px">
				<span class="eyebrow"><i class="fa-solid fa-circle-user"></i> <?php esc_html_e( 'My account', 'digistore' ); ?></span>
				<h1><?php echo esc_html( $is_lost_pw ? __( 'Reset your password', 'digistore' ) : __( 'Sign in to your account', 'digistore' ) ); ?></h1>
			</div>
			<?php
			if ( function_exists( 'WC' ) ) {
				echo do_shortcode( '[woocommerce_my_account]' );
			} else {
				wp_login_form();
			}
			?>
		</div>
	</div>
	<?php
	get_footer();
	return;
}

// Native WooCommerce endpoint active (view-order, edit-address, payment-methods…)?
if ( function_exists( 'is_wc_endpoint_url' ) && is_wc_endpoint_url() && function_exists( 'WC' ) ) {
	?>
	<div class="dash dash--native">
		<div class="wrap">
			<a class="btn btn--ghost btn--sm" style="margin:26px 0 6px" href="<?php echo esc_url( wc_get_page_permalink( 'myaccount' ) ); ?>"><i class="fa-solid fa-arrow-left"></i> <?php esc_html_e( 'Back to dashboard', 'digistore' ); ?></a>
			<?php echo do_shortcode( '[woocommerce_my_account]' ); ?>
		</div>
	</div>
	<?php
	get_footer();
	return;
}
?>

<div class="dash">
	<div class="wrap dash__grid">
		<?php get_template_part( 'template-parts/account/sidebar' ); ?>
		<?php get_template_part( 'template-parts/account/panels' ); ?>
	</div>
</div>

<?php
get_footer();
