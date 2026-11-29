<?php
/**
 * The template for displaying a single product
 *
 * Fires the standard WooCommerce single-product hooks while keeping the
 * DigiStore hero, tabs and related-products design. Core callbacks that the
 * theme renders itself are detached in inc/woocommerce-bridge.php.
 *
 * @package DigiStore
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();

echo '<!-- DIGISTORE single-product.php v1.4.0 -->';
while ( have_posts() ) :
	the_post();
	$post_id = get_the_ID();

	// Breadcrumbs.
	digistore_breadcrumbs();

	/*
	 * Standard WooCommerce hook. WooCommerce prints its notices through this
	 * hook, so the theme no longer calls wc_print_notices() separately.
	 */
	ob_start();
	do_action( 'woocommerce_before_single_product' );
	$before_product = ob_get_clean();
	if ( '' !== trim( (string) $before_product ) ) {
		echo '<div class="wrap" style="padding-top:18px">' . $before_product . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}

	if ( post_password_required() ) {
		echo get_the_password_form(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		break;
	}
	?>
	<div id="product-<?php echo esc_attr( $post_id ); ?>" class="ds-single-product">
	<?php
	// Product Hero with Gallery & Sticky Buy Box (fires the summary hooks).
	get_template_part( 'template-parts/product/hero' );

	// Sticky Sub-navigation Tabbar.
	get_template_part( 'template-parts/product/tabs-nav' );

	// Content blocks in customizable order.
	$order = array_filter( array_map( 'trim', explode( ',', (string) get_theme_mod( 'digistore_sp_order', 'overview,features,specs,changelog,reviews,faq,support,health' ) ) ) );
	$map = array(
		'overview'  => 'template-parts/product/tab-overview',
		'features'  => 'template-parts/product/tab-features',
		'specs'     => 'template-parts/product/tab-specs',
		'changelog' => 'template-parts/product/tab-changelog',
		'reviews'   => 'template-parts/product/tab-reviews',
		'faq'       => 'template-parts/product/tab-faq',
		'support'   => 'template-parts/product/tab-support',
		'health'    => 'template-parts/product/health',
	);
	$order = array_values( array_intersect( $order, array_keys( $map ) ) );
	if ( empty( $order ) ) {
		$order = array_keys( $map );
	}
	?>
	<div class="wrap pcontent">
		<div class="pcontent__left">
			<?php foreach ( $order as $block ) {
				get_template_part( $map[ $block ] );
			} ?>
		</div>

		<?php get_template_part( 'template-parts/product/sidebar' ); ?>
	</div>

	<?php
	/*
	 * Standard hook fired after the product summary. The theme detaches the
	 * core tab/related callbacks because it renders its own equivalents;
	 * extensions still receive the hook (upsells keep their core callback).
	 */
	do_action( 'woocommerce_after_single_product_summary' );

	// KB Documentation & Support section (visibility-aware, auto).
	if ( function_exists( 'dkb_render_product_docs' ) && get_theme_mod( 'digistore_kb_sp_show', true ) && 'hide' !== get_post_meta( $post_id, '_dsp_sec_docs', true ) ) {
		$dkb_docs = dkb_render_product_docs( $post_id );
		if ( '' !== $dkb_docs ) {
			echo '<div class="wrap">' . $dkb_docs . '</div>'; // phpcs:ignore
		}
	}

	// Related Products.
	get_template_part( 'template-parts/product/related' );

	// Bottom CTA banner.
	if ( digistore_ppo_visible( 'cta', $post_id ) ) :
		$cta_title = get_theme_mod( 'digistore_sp_cta_title', __( 'Get this digital item today and ship this week', 'digistore' ) );
		$cta_sub = get_theme_mod( 'digistore_sp_cta_sub', __( 'Instant download, 6 months included support and lifetime updates. Zero risk with our 30-day money-back guarantee.', 'digistore' ) );
		$cta_btn = get_theme_mod( 'digistore_sp_cta_btn', __( 'Purchase now', 'digistore' ) );
		?>
		<section class="sec" style="padding-bottom:0">
			<div class="wrap">
				<div class="cta rv">
					<span class="eyebrow"><i class="fa-solid fa-rocket"></i> <?php esc_html_e( 'Ready to launch?', 'digistore' ); ?></span>
					<h2><?php echo esc_html( $cta_title ); ?></h2>
					<p><?php echo esc_html( $cta_sub ); ?></p>
					<div class="cta__act">
						<a href="#buy" class="btn btn--white btn--lg"><?php echo esc_html( $cta_btn ); ?> <i class="fa-solid fa-arrow-up"></i></a>
						<a href="<?php echo esc_url( get_post_type_archive_link( 'product' ) ?: home_url( '/#products' ) ); ?>" class="btn btn--ghost btn--lg" style="color:#fff;border-color:rgba(255,255,255,.3)"><?php esc_html_e( 'Browse all products', 'digistore' ); ?></a>
					</div>
				</div>
			</div>
		</section>
	<?php endif;

	// Mobile Sticky Buy Bar.
	get_template_part( 'template-parts/product/mobile-bar' );
	?>
	</div><!-- /#product-{id} -->
	<?php
	do_action( 'woocommerce_after_single_product' );
endwhile;

get_footer();
