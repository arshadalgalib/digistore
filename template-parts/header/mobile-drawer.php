<?php
/**
 * Template part: Mobile Slide-Out Drawer Menu — fully customizable + clickable.
 *
 * @package DigiStore
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$url_products = get_theme_mod( 'digistore_nav_products_url', '#products' );
$url_services = get_theme_mod( 'digistore_nav_services_url', '#services' );
$url_pricing  = get_theme_mod( 'digistore_nav_pricing_url', '#pricing' );
$url_reviews  = get_theme_mod( 'digistore_nav_reviews_url', '#reviews' );
$url_faq      = get_theme_mod( 'digistore_nav_faq_url', '#faq' );
$btn1_text    = get_theme_mod( 'digistore_mobile_btn1_text', 'Browse products' );
$btn1_url     = get_theme_mod( 'digistore_mobile_btn1_url', '#products' );
$btn2_text    = get_theme_mod( 'digistore_mobile_btn2_text', 'Get a free quote' );
$btn2_url     = get_theme_mod( 'digistore_mobile_btn2_url', '#contact' );
$support      = get_theme_mod( 'digistore_mobile_support', '24/7 support · support@digistore.com' );
?>
<aside class="mnav" id="mnav" role="dialog" aria-modal="true" aria-hidden="true" tabindex="-1" aria-label="<?php esc_attr_e( 'Mobile menu', 'digistore' ); ?>">
	<div class="drawer__hd">
		<?php
		if ( function_exists( 'digistore_render_brand_logo' ) ) {
			digistore_render_brand_logo( 'mobile' );
		} elseif ( has_custom_logo() ) {
			the_custom_logo();
		} else {
			?>
			<a href="<?php echo esc_url( home_url( '/' ) ); ?>" class="logo">
				<span class="logo__mark"><i class="fa-solid fa-bolt"></i></span>
				Digi<em>Store</em>
			</a>
			<?php
		}
		?>
		<button class="icon-btn js-close" aria-label="<?php esc_attr_e( 'Close menu', 'digistore' ); ?>">
			<i class="fa-solid fa-xmark"></i>
		</button>
	</div>
	<div class="mnav__bd">
		<form role="search" method="get" class="mnav__search" action="<?php echo esc_url( home_url( '/' ) ); ?>">
			<label class="screen-reader-text" for="mnavSearch"><?php esc_html_e( 'Search products', 'digistore' ); ?></label>
			<input type="search" id="mnavSearch" name="s" placeholder="<?php esc_attr_e( 'Search products…', 'digistore' ); ?>" autocomplete="off">
			<button type="submit" aria-label="<?php esc_attr_e( 'Search', 'digistore' ); ?>"><i class="fa-solid fa-magnifying-glass"></i></button>
		</form>
		<?php if ( has_nav_menu( 'mobile' ) ) : ?>
			<?php
			wp_nav_menu(
				array(
					'theme_location' => 'mobile',
					'container'      => false,
					'menu_class'     => 'mnav__list',
					'items_wrap'     => '<ul class="mnav__list">%3$s</ul>',
					'fallback_cb'    => false,
					'depth'          => 3,
					'walker'         => class_exists( 'DigiStore_Mobile_Walker' ) ? new DigiStore_Mobile_Walker() : null,
				)
			);
			?>
		<?php else : ?>
			<ul class="mnav__list">
				<li class="mnav__row"><a class="m-link m-link--top" href="<?php echo esc_url( digistore_resolve_url( $url_products, home_url( '/#products' ) ) ); ?>"><?php esc_html_e( 'Products', 'digistore' ); ?> <i class="fa-solid fa-chevron-right"></i></a></li>
				<li class="mnav__row"><a class="m-link m-link--top" href="<?php echo esc_url( digistore_resolve_url( $url_services, home_url( '/#services' ) ) ); ?>"><?php esc_html_e( 'Services', 'digistore' ); ?> <i class="fa-solid fa-chevron-right"></i></a></li>
				<li class="mnav__row"><a class="m-link m-link--top" href="<?php echo esc_url( home_url( '/#process' ) ); ?>"><?php esc_html_e( 'How it works', 'digistore' ); ?> <i class="fa-solid fa-chevron-right"></i></a></li>
				<li class="mnav__row"><a class="m-link m-link--top" href="<?php echo esc_url( digistore_resolve_url( $url_pricing, home_url( '/#pricing' ) ) ); ?>"><?php esc_html_e( 'Pricing', 'digistore' ); ?> <i class="fa-solid fa-chevron-right"></i></a></li>
				<li class="mnav__row"><a class="m-link m-link--top" href="<?php echo esc_url( digistore_resolve_url( $url_reviews, home_url( '/#reviews' ) ) ); ?>"><?php esc_html_e( 'Reviews', 'digistore' ); ?> <i class="fa-solid fa-chevron-right"></i></a></li>
				<li class="mnav__row"><a class="m-link m-link--top" href="<?php echo esc_url( digistore_resolve_url( $url_faq, home_url( '/#faq' ) ) ); ?>"><?php esc_html_e( 'FAQ', 'digistore' ); ?> <i class="fa-solid fa-chevron-right"></i></a></li>
			</ul>
		<?php endif; ?>

		<div style="display:grid;gap:10px;margin-top:24px">
			<?php if ( $btn1_text ) : ?>
				<a href="<?php echo esc_url( digistore_resolve_url( $btn1_url, home_url( '/#products' ) ) ); ?>" class="btn btn--brand btn--block"><?php echo esc_html( $btn1_text ); ?></a>
			<?php endif; ?>
			<?php if ( $btn2_text ) : ?>
				<a href="<?php echo esc_url( digistore_resolve_url( $btn2_url, home_url( '/#contact' ) ) ); ?>" class="btn btn--ghost btn--block"><?php echo esc_html( $btn2_text ); ?></a>
			<?php endif; ?>
		</div>
		<?php if ( $support ) : ?>
		<p style="margin-top:26px;font-size:.82rem;color:var(--text-3)">
			<i class="fa-solid fa-headset" style="color:var(--brand-600)"></i> <?php echo esc_html( $support ); ?>
		</p>
		<?php endif; ?>
	</div>
</aside>
