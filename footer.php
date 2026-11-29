<?php
/**
 * The template for displaying the footer — fully customizable + clickable.
 *
 * @package DigiStore
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$about_bio  = get_theme_mod( 'digistore_footer_about', 'A curated marketplace for premium digital products plus a studio for custom development, academic support and professional translation.' );
$copyright  = get_theme_mod( 'digistore_footer_copyright', 'DigiStore, Inc. All rights reserved.' );
$col1       = get_theme_mod( 'digistore_footer_col1', 'Products' );
$col2       = get_theme_mod( 'digistore_footer_col2', 'Services' );
$col3       = get_theme_mod( 'digistore_footer_col3', 'Company' );
$col4       = get_theme_mod( 'digistore_footer_col4', 'Support' );
$social_fb  = get_theme_mod( 'digistore_social_fb', '#' );
$social_tw  = get_theme_mod( 'digistore_social_tw', '#' );
$social_ig  = get_theme_mod( 'digistore_social_ig', '#' );
$social_li  = get_theme_mod( 'digistore_social_li', '#' );
$social_yt  = get_theme_mod( 'digistore_social_yt', '#' );
$show_pay   = get_theme_mod( 'digistore_footer_payments', true );
$show_top   = get_theme_mod( 'digistore_footer_totop', true );

$socials = array(
	array( $social_fb, 'Facebook', 'fa-brands fa-facebook-f' ),
	array( $social_tw, 'X / Twitter', 'fa-brands fa-x-twitter' ),
	array( $social_ig, 'Instagram', 'fa-brands fa-instagram' ),
	array( $social_li, 'LinkedIn', 'fa-brands fa-linkedin-in' ),
	array( $social_yt, 'YouTube', 'fa-brands fa-youtube' ),
);
?>
</main><!-- #main -->

<!-- ============ FOOTER ============ -->
<footer class="ftr">
	<div class="wrap">
		<div class="ftr__grid">
			<div class="ftr__about">
				<?php if ( has_custom_logo() ) : ?>
					<?php the_custom_logo(); ?>
				<?php else : ?>
					<a href="<?php echo esc_url( home_url( '/' ) ); ?>" class="logo">
						<span class="logo__mark"><i class="fa-solid fa-bolt"></i></span>
						Digi<em>Store</em>
					</a>
				<?php endif; ?>
				<?php if ( $about_bio ) : ?><p><?php echo esc_html( $about_bio ); ?></p><?php endif; ?>
				<div class="socials">
					<?php foreach ( $socials as $s ) :
						if ( '' === trim( (string) $s[0] ) ) {
							continue;
						}
						?>
						<a href="<?php echo esc_url( digistore_resolve_url( $s[0], '#' ) ); ?>" aria-label="<?php echo esc_attr( $s[1] ); ?>" target="_blank" rel="noopener"><i class="<?php echo esc_attr( $s[2] ); ?>"></i></a>
					<?php endforeach; ?>
				</div>
			</div>

			<div class="fcol">
				<h2><button type="button" class="fcol__hd" aria-expanded="true"><span><?php echo esc_html( $col1 ); ?></span><i class="fa-solid fa-chevron-down" aria-hidden="true"></i></button></h2>
				<div class="fcol__body">
				<?php if ( has_nav_menu( 'footer-products' ) ) : ?>
					<?php wp_nav_menu( array( 'theme_location' => 'footer-products', 'container' => false, 'menu_class' => 'fcol__list', 'depth' => 1 ) ); ?>
				<?php else : ?>
					<ul class="fcol__list">
						<li><a href="<?php echo esc_url( home_url( '/#products' ) ); ?>"><?php esc_html_e( 'WordPress Themes', 'digistore' ); ?></a></li>
						<li><a href="<?php echo esc_url( home_url( '/#products' ) ); ?>"><?php esc_html_e( 'WordPress Plugins', 'digistore' ); ?></a></li>
						<li><a href="<?php echo esc_url( home_url( '/#products' ) ); ?>"><?php esc_html_e( 'Laravel Scripts', 'digistore' ); ?></a></li>
						<li><a href="<?php echo esc_url( home_url( '/#products' ) ); ?>"><?php esc_html_e( 'PHP Scripts', 'digistore' ); ?></a></li>
						<li><a href="<?php echo esc_url( home_url( '/#products' ) ); ?>"><?php esc_html_e( 'Elementor Templates', 'digistore' ); ?></a></li>
					</ul>
				<?php endif; ?>
				</div>
			</div>

			<div class="fcol">
				<h2><button type="button" class="fcol__hd" aria-expanded="true"><span><?php echo esc_html( $col2 ); ?></span><i class="fa-solid fa-chevron-down" aria-hidden="true"></i></button></h2>
				<div class="fcol__body">
				<?php if ( has_nav_menu( 'footer-services' ) ) : ?>
					<?php wp_nav_menu( array( 'theme_location' => 'footer-services', 'container' => false, 'menu_class' => 'fcol__list', 'depth' => 1 ) ); ?>
				<?php else : ?>
					<ul class="fcol__list">
						<li><a href="<?php echo esc_url( home_url( '/#services' ) ); ?>"><?php esc_html_e( 'Custom Development', 'digistore' ); ?></a></li>
						<li><a href="<?php echo esc_url( home_url( '/#services' ) ); ?>"><?php esc_html_e( 'Research Paper Support', 'digistore' ); ?></a></li>
						<li><a href="<?php echo esc_url( home_url( '/#services' ) ); ?>"><?php esc_html_e( 'Document Translation', 'digistore' ); ?></a></li>
						<li><a href="<?php echo esc_url( home_url( '/#services' ) ); ?>"><?php esc_html_e( 'WordPress Care', 'digistore' ); ?></a></li>
						<li><a href="<?php echo esc_url( home_url( '/#services' ) ); ?>"><?php esc_html_e( 'Bug Fixing', 'digistore' ); ?></a></li>
					</ul>
				<?php endif; ?>
				</div>
			</div>

			<div class="fcol">
				<h2><button type="button" class="fcol__hd" aria-expanded="true"><span><?php echo esc_html( $col3 ); ?></span><i class="fa-solid fa-chevron-down" aria-hidden="true"></i></button></h2>
				<div class="fcol__body">
				<?php if ( has_nav_menu( 'footer-company' ) ) : ?>
					<?php wp_nav_menu( array( 'theme_location' => 'footer-company', 'container' => false, 'menu_class' => 'fcol__list', 'depth' => 1 ) ); ?>
				<?php else : ?>
					<ul class="fcol__list">
						<li><a href="<?php echo esc_url( home_url( '/#why' ) ); ?>"><?php esc_html_e( 'About us', 'digistore' ); ?></a></li>
						<li><a href="<?php echo esc_url( home_url( '/#pricing' ) ); ?>"><?php esc_html_e( 'Pricing', 'digistore' ); ?></a></li>
						<li><a href="<?php echo esc_url( home_url( '/#reviews' ) ); ?>"><?php esc_html_e( 'Reviews', 'digistore' ); ?></a></li>
						<li><a href="<?php echo esc_url( home_url( '/#contact' ) ); ?>"><?php esc_html_e( 'Contact', 'digistore' ); ?></a></li>
					</ul>
				<?php endif; ?>
				</div>
			</div>

			<div class="fcol">
				<h2><button type="button" class="fcol__hd" aria-expanded="true"><span><?php echo esc_html( $col4 ); ?></span><i class="fa-solid fa-chevron-down" aria-hidden="true"></i></button></h2>
				<div class="fcol__body">
				<?php if ( has_nav_menu( 'footer-support' ) ) : ?>
					<?php wp_nav_menu( array( 'theme_location' => 'footer-support', 'container' => false, 'menu_class' => 'fcol__list', 'depth' => 1 ) ); ?>
				<?php else : ?>
					<ul class="fcol__list">
						<li><a href="<?php echo esc_url( home_url( '/#faq' ) ); ?>"><?php esc_html_e( 'Help center / FAQ', 'digistore' ); ?></a></li>
						<li><a href="<?php echo esc_url( home_url( '/my-account/' ) ); ?>"><?php esc_html_e( 'My Downloads', 'digistore' ); ?></a></li>
						<li><a href="<?php echo esc_url( function_exists( 'dkb_archive_url' ) ? dkb_archive_url() : home_url( '/docs/' ) ); ?>"><?php esc_html_e( 'Documentation', 'digistore' ); ?></a></li>
						<li><a href="<?php echo esc_url( home_url( '/checkout/' ) ); ?>"><?php esc_html_e( 'Checkout', 'digistore' ); ?></a></li>
					</ul>
				<?php endif; ?>
				</div>
			</div>
		</div>

		<div class="ftr__bot">
			<p>© <span id="yr"><?php echo esc_html( date( 'Y' ) ); ?></span> <?php echo esc_html( $copyright ); ?></p>
			<?php if ( $show_pay ) : ?>
			<div class="pay-icons" aria-label="<?php esc_attr_e( 'Accepted payment methods', 'digistore' ); ?>">
				<i class="fa-brands fa-cc-visa" title="Visa"></i>
				<i class="fa-brands fa-cc-mastercard" title="Mastercard"></i>
				<i class="fa-brands fa-cc-amex" title="American Express"></i>
				<i class="fa-brands fa-cc-paypal" title="PayPal"></i>
				<i class="fa-brands fa-cc-apple-pay" title="Apple Pay"></i>
				<i class="fa-brands fa-bitcoin" title="Crypto"></i>
			</div>
			<?php endif; ?>
		</div>
	</div>
</footer>

<!-- ============ TOASTS CONTAINER ============ -->
<div class="toasts" id="toasts" role="status" aria-live="polite"></div>

<!-- ============ BACK TO TOP ============ -->
<?php if ( $show_top ) : ?>
<button type="button" class="totop" id="toTop" aria-label="<?php esc_attr_e( 'Back to top', 'digistore' ); ?>">
	<i class="fa-solid fa-arrow-up"></i>
</button>
<?php endif; ?>

<!-- ============ WHATSAPP SUPPORT WIDGET ============ -->
<?php if ( function_exists( 'digistore_wa_should_show' ) && digistore_wa_should_show() ) : ?>
	<?php get_template_part( 'template-parts/whatsapp/widget' ); ?>
<?php endif; ?>

<?php wp_footer(); ?>
</body>
</html>
