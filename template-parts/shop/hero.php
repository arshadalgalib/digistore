<?php
/**
 * Template part: Shop hero (dynamic, Customizer-driven, cached catalog stats).
 *
 * @package DigiStore
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! get_theme_mod( 'digistore_shop_hero', true ) ) {
	return;
}

$title = get_theme_mod( 'digistore_shop_hero_title', __( 'All <span class="grad">Digital Products</span>', 'digistore' ) );
$sub   = get_theme_mod( 'digistore_shop_hero_sub', __( 'Browse premium WordPress themes & plugins, Laravel and PHP scripts, and Elementor template kits — every item code-reviewed, documented and backed by lifetime updates.', 'digistore' ) );

$stats = get_transient( 'digistore_shop_hero_stats' );
if ( ! is_array( $stats ) ) {
	global $wpdb;
	$pub_counts     = wp_count_posts( 'product' );
	$total_products = isset( $pub_counts->publish ) ? (int) $pub_counts->publish : 0;
	$avg = (float) $wpdb->get_var(
		"SELECT AVG(CAST(pm.meta_value AS DECIMAL(4,2)))
		 FROM {$wpdb->postmeta} pm
		 INNER JOIN {$wpdb->posts} p ON p.ID = pm.post_id
		 WHERE pm.meta_key = '_wc_average_rating' AND CAST(pm.meta_value AS DECIMAL(4,2)) > 0
		   AND p.post_type = 'product' AND p.post_status = 'publish'"
	);
	$sales = (int) $wpdb->get_var(
		"SELECT SUM(CAST(pm.meta_value AS UNSIGNED))
		 FROM {$wpdb->postmeta} pm
		 INNER JOIN {$wpdb->posts} p ON p.ID = pm.post_id
		 WHERE pm.meta_key = 'total_sales'
		   AND p.post_type = 'product' AND p.post_status = 'publish'"
	);
	$stats = array(
		'total' => $total_products,
		'avg'   => $avg,
		'sales' => $sales,
	);
	set_transient( 'digistore_shop_hero_stats', $stats, 15 * MINUTE_IN_SECONDS );
}
$total_products = (int) $stats['total'];
$avg            = (float) $stats['avg'];
$sales          = (int) $stats['sales'];
$is_cat_arch    = function_exists( 'is_product_category' ) && is_product_category();
?>
<section class="shop-hero">
	<div class="wrap">
		<nav class="crumbs" aria-label="<?php esc_attr_e( 'Breadcrumb', 'digistore' ); ?>">
			<a href="<?php echo esc_url( home_url( '/' ) ); ?>"><i class="fa-solid fa-house"></i> <?php esc_html_e( 'Home', 'digistore' ); ?></a>
			<i class="fa-solid fa-chevron-right"></i>
			<span aria-current="page"><?php echo $is_cat_arch ? esc_html( single_term_title( '', false ) ) : esc_html__( 'Shop', 'digistore' ); ?></span>
		</nav>

		<div class="shop-hero__grid">
			<div>
				<span class="eyebrow"><i class="fa-solid fa-store"></i> <?php esc_html_e( 'Marketplace', 'digistore' ); ?></span>
				<h1><?php echo wp_kses_post( $title ); ?></h1>
				<?php if ( $sub ) : ?><p><?php echo esc_html( $sub ); ?></p><?php endif; ?>
				<?php if ( $is_cat_arch && term_description() ) : ?><p><?php echo esc_html( wp_strip_all_tags( term_description() ) ); ?></p><?php endif; ?>
			</div>
			<?php if ( get_theme_mod( 'digistore_shop_hero_stats', true ) ) : ?>
			<div class="hero-stats">
				<div class="hero-stat"><b><?php echo esc_html( number_format_i18n( $total_products ) ); ?>+</b><span><?php esc_html_e( 'Products', 'digistore' ); ?></span></div>
				<div class="hero-stat"><b><?php echo esc_html( $avg > 0 ? number_format( $avg, 1 ) : '—' ); ?><i class="fa-solid fa-star" style="font-size:.85rem;color:var(--amber-500);margin-left:3px"></i></b><span><?php esc_html_e( 'Avg rating', 'digistore' ); ?></span></div>
				<div class="hero-stat"><b><?php echo esc_html( $sales > 1000 ? number_format( $sales / 1000, 1 ) . 'k' : number_format_i18n( $sales ) ); ?></b><span><?php esc_html_e( 'Sales', 'digistore' ); ?></span></div>
			</div>
			<?php endif; ?>
		</div>

		<?php if ( get_theme_mod( 'digistore_shop_pills', true ) ) : ?>
			<?php get_template_part( 'template-parts/shop/pills' ); ?>
		<?php endif; ?>
	</div>
</section>
