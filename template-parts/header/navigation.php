<?php
/**
 * Template part: Main Header Navigation Bar — fully customizable + clickable.
 *
 * @package DigiStore
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$show_search = get_theme_mod( 'digistore_header_search', true );
$show_cart   = get_theme_mod( 'digistore_header_cart', true );
$cta_text    = get_theme_mod( 'digistore_header_cta_text', 'My Account' );
$cta_url_opt = get_theme_mod( 'digistore_header_cta_url', '' );
$sticky      = get_theme_mod( 'digistore_header_sticky', true );

$url_products = get_theme_mod( 'digistore_nav_products_url', '#products' );
$url_services = get_theme_mod( 'digistore_nav_services_url', '#services' );
$url_pricing  = get_theme_mod( 'digistore_nav_pricing_url', '#pricing' );
$url_reviews  = get_theme_mod( 'digistore_nav_reviews_url', '#reviews' );
$url_faq      = get_theme_mod( 'digistore_nav_faq_url', '#faq' );
$url_quote    = get_theme_mod( 'digistore_nav_quote_url', '#contact' );

// Resolve account URL: custom URL wins, else auto-detect.
if ( '' !== trim( (string) $cta_url_opt ) ) {
	$account_url = digistore_resolve_url( $cta_url_opt, home_url( '/my-account/' ) );
} else {
	$account_page = get_pages( array( 'meta_key' => '_wp_page_template', 'meta_value' => 'page-my-account.php' ) );
	$account_url  = ! empty( $account_page ) ? get_permalink( $account_page[0]->ID ) : home_url( '/my-account/' );
	if ( function_exists( 'wc_get_page_permalink' ) ) {
		$wc_url = wc_get_page_permalink( 'myaccount' );
		if ( $wc_url ) {
			$account_url = $wc_url;
		}
	}
}
?>
<header class="hdr<?php echo $sticky ? ' hdr--sticky' : ''; ?>" id="hdr"<?php echo $sticky ? ' data-sticky="1"' : ''; ?>>
	<div class="wrap hdr__in">
		<div class="hdr__brand">
			<?php
			if ( function_exists( 'digistore_render_brand_logo' ) ) {
				digistore_render_brand_logo( 'header' );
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
		</div>

		<nav class="nav" aria-label="<?php esc_attr_e( 'Primary', 'digistore' ); ?>">
			<?php if ( has_nav_menu( 'primary' ) ) : ?>
				<?php
				wp_nav_menu(
					array(
						'theme_location' => 'primary',
						'container'      => false,
						'menu_class'     => 'nav__list',
						'items_wrap'     => '<ul class="nav__list">%3$s</ul>',
						'fallback_cb'    => false,
						'depth'          => 3,
						'walker'         => class_exists( 'DigiStore_Desktop_Walker' ) ? new DigiStore_Desktop_Walker() : null,
					)
				);
				?>
			<?php else : ?>
				<!-- Default Mega Menus & Primary Nav Links (URLs editable in Customizer) -->
				<div class="nav__item nav__item--parent">
					<a href="<?php echo esc_url( digistore_resolve_url( $url_products, home_url( '/#products' ) ) ); ?>" class="nav__link js-drop" aria-haspopup="true" aria-expanded="false">
						<?php esc_html_e( 'Products', 'digistore' ); ?> <i class="fa-solid fa-chevron-down"></i>
					</a>
					<div class="mega">
						<a class="mega__link" href="<?php echo esc_url( digistore_resolve_url( $url_products, home_url( '/#products' ) ) ); ?>">
							<span class="mega__ico" style="background:var(--brand-50);color:var(--brand-600)"><i class="fa-brands fa-wordpress"></i></span>
							<span><h5><?php esc_html_e( 'WordPress Themes', 'digistore' ); ?></h5><p><?php esc_html_e( 'Corporate, blog, shop & portfolio themes', 'digistore' ); ?></p></span>
						</a>
						<a class="mega__link" href="<?php echo esc_url( digistore_resolve_url( $url_products, home_url( '/#products' ) ) ); ?>">
							<span class="mega__ico" style="background:var(--mint-50);color:var(--mint-500)"><i class="fa-solid fa-plug"></i></span>
							<span><h5><?php esc_html_e( 'WordPress Plugins', 'digistore' ); ?></h5><p><?php esc_html_e( 'SEO, speed, WooCommerce boosters', 'digistore' ); ?></p></span>
						</a>
						<a class="mega__link" href="<?php echo esc_url( digistore_resolve_url( $url_products, home_url( '/#products' ) ) ); ?>">
							<span class="mega__ico" style="background:var(--pink-50);color:var(--pink-500)"><i class="fa-brands fa-laravel"></i></span>
							<span><h5><?php esc_html_e( 'Laravel Scripts', 'digistore' ); ?></h5><p><?php esc_html_e( 'SaaS kits, dashboards, CRMs', 'digistore' ); ?></p></span>
						</a>
						<a class="mega__link" href="<?php echo esc_url( digistore_resolve_url( $url_products, home_url( '/#products' ) ) ); ?>">
							<span class="mega__ico" style="background:var(--sky-50);color:var(--sky-500)"><i class="fa-brands fa-php"></i></span>
							<span><h5><?php esc_html_e( 'PHP Scripts', 'digistore' ); ?></h5><p><?php esc_html_e( 'Marketplaces, booking, management systems', 'digistore' ); ?></p></span>
						</a>
						<a class="mega__link" href="<?php echo esc_url( digistore_resolve_url( $url_products, home_url( '/#products' ) ) ); ?>">
							<span class="mega__ico" style="background:var(--amber-50);color:var(--amber-500)"><i class="fa-brands fa-elementor"></i></span>
							<span><h5><?php esc_html_e( 'Elementor Templates', 'digistore' ); ?></h5><p><?php esc_html_e( 'Ready page kits & section blocks', 'digistore' ); ?></p></span>
						</a>
						<a class="mega__link" href="<?php echo esc_url( digistore_resolve_url( $url_services, home_url( '/#services' ) ) ); ?>">
							<span class="mega__ico" style="background:var(--surface-3);color:var(--text)"><i class="fa-solid fa-wand-magic-sparkles"></i></span>
							<span><h5><?php esc_html_e( 'Custom Requests', 'digistore' ); ?></h5><p><?php esc_html_e( 'Tell us what you need — we build it', 'digistore' ); ?></p></span>
						</a>
						<div class="mega__foot">
							<span><i class="fa-solid fa-fire" style="color:#FF5B5B"></i> <?php esc_html_e( '180+ items · updated weekly', 'digistore' ); ?></span>
							<a href="<?php echo esc_url( digistore_resolve_url( $url_products, home_url( '/#products' ) ) ); ?>" class="btn btn--brand btn--xs"><?php esc_html_e( 'Browse all', 'digistore' ); ?> <i class="fa-solid fa-arrow-right"></i></a>
						</div>
					</div>
				</div>

				<div class="nav__item nav__item--parent">
					<a href="<?php echo esc_url( digistore_resolve_url( $url_services, home_url( '/#services' ) ) ); ?>" class="nav__link js-drop" aria-haspopup="true" aria-expanded="false">
						<?php esc_html_e( 'Services', 'digistore' ); ?> <i class="fa-solid fa-chevron-down"></i>
					</a>
					<div class="mega">
						<a class="mega__link" href="<?php echo esc_url( digistore_resolve_url( $url_services, home_url( '/#services' ) ) ); ?>">
							<span class="mega__ico" style="background:var(--brand-50);color:var(--brand-600)"><i class="fa-solid fa-code"></i></span>
							<span><h5><?php esc_html_e( 'Custom Website Build', 'digistore' ); ?></h5><p><?php esc_html_e( 'Business sites, portals & web apps', 'digistore' ); ?></p></span>
						</a>
						<a class="mega__link" href="<?php echo esc_url( digistore_resolve_url( $url_services, home_url( '/#services' ) ) ); ?>">
							<span class="mega__ico" style="background:var(--pink-50);color:var(--pink-500)"><i class="fa-solid fa-graduation-cap"></i></span>
							<span><h5><?php esc_html_e( 'Research Paper Support', 'digistore' ); ?></h5><p><?php esc_html_e( 'Formatting, review, analysis guidance', 'digistore' ); ?></p></span>
						</a>
						<a class="mega__link" href="<?php echo esc_url( digistore_resolve_url( $url_services, home_url( '/#services' ) ) ); ?>">
							<span class="mega__ico" style="background:var(--mint-50);color:var(--mint-500)"><i class="fa-solid fa-language"></i></span>
							<span><h5><?php esc_html_e( 'Document Translation', 'digistore' ); ?></h5><p><?php esc_html_e( '50+ languages, certified options', 'digistore' ); ?></p></span>
						</a>
						<a class="mega__link" href="<?php echo esc_url( digistore_resolve_url( $url_services, home_url( '/#services' ) ) ); ?>">
							<span class="mega__ico" style="background:var(--sky-50);color:var(--sky-500)"><i class="fa-solid fa-screwdriver-wrench"></i></span>
							<span><h5><?php esc_html_e( 'WordPress Care', 'digistore' ); ?></h5><p><?php esc_html_e( 'Fixes, speed, security & migration', 'digistore' ); ?></p></span>
						</a>
						<div class="mega__foot">
							<span><i class="fa-solid fa-clock" style="color:var(--brand-600)"></i> <?php esc_html_e( 'Free quote within 6 hours', 'digistore' ); ?></span>
							<a href="<?php echo esc_url( digistore_resolve_url( $url_quote, home_url( '/#contact' ) ) ); ?>" class="btn btn--dark btn--xs"><?php esc_html_e( 'Request a quote', 'digistore' ); ?></a>
						</div>
					</div>
				</div>

				<a href="<?php echo esc_url( digistore_resolve_url( $url_pricing, home_url( '/#pricing' ) ) ); ?>" class="nav__link"><?php esc_html_e( 'Pricing', 'digistore' ); ?></a>
				<a href="<?php echo esc_url( digistore_resolve_url( $url_reviews, home_url( '/#reviews' ) ) ); ?>" class="nav__link"><?php esc_html_e( 'Reviews', 'digistore' ); ?></a>
				<a href="<?php echo esc_url( digistore_resolve_url( $url_faq, home_url( '/#faq' ) ) ); ?>" class="nav__link"><?php esc_html_e( 'FAQ', 'digistore' ); ?></a>
			<?php endif; ?>
		</nav>

		<div class="hdr__act">
			<?php if ( $show_search ) : ?>
				<button class="icon-btn" id="btnSearch" aria-label="<?php esc_attr_e( 'Search products', 'digistore' ); ?>">
					<i class="fa-solid fa-magnifying-glass"></i>
				</button>
			<?php endif; ?>

			<?php if ( $show_cart ) : ?>
				<button class="icon-btn" id="btnCart">
					<span class="screen-reader-text"><?php esc_html_e( 'Open cart', 'digistore' ); ?></span>
					<i class="fa-solid fa-bag-shopping" aria-hidden="true"></i>
					<span class="badge-dot" id="cartCount"><?php echo esc_html( function_exists( 'WC' ) && WC()->cart ? (int) WC()->cart->get_cart_contents_count() : 0 ); ?></span>
				</button>
			<?php endif; ?>

			<?php
			if ( function_exists( 'dsw_header_icon' ) ) {
				dsw_header_icon();
			}
			if ( function_exists( 'dsn_bell' ) ) {
				dsn_bell();
			}
			?>

			<?php if ( $cta_text ) : ?>
			<a href="<?php echo esc_url( $account_url ); ?>" class="user-pill" id="userPill">
				<i class="fa-regular fa-circle-user"></i>
				<span><?php echo esc_html( $cta_text ); ?></span>
			</a>
			<?php endif; ?>

			<button class="burger" id="burger" aria-label="<?php esc_attr_e( 'Open menu', 'digistore' ); ?>" aria-expanded="false">
				<span></span><span></span><span></span>
			</button>
		</div>
	</div>
</header>
