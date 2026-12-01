<?php
/**
 * The template for displaying product catalog and taxonomy archives.
 * DigiStore Shop — shop.html design, 100% dynamic WooCommerce.
 *
 * @package DigiStore
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();

$state   = digistore_shop_parse_state();
$perpage = absint( get_theme_mod( 'digistore_shop_perpage', 12 ) );
$perpage = $perpage > 0 ? min( 48, $perpage ) : 12;
$query   = digistore_shop_query( $state, $perpage );

if ( function_exists( 'wc_print_notices' ) ) {
	echo '<div class="wrap" style="padding-top:18px">';
	wc_print_notices();
	echo '</div>';
}
?>

<div id="shop-main">
<?php get_template_part( 'template-parts/shop/hero', null, array( 'state' => $state ) ); ?>

<section class="shop" aria-label="<?php esc_attr_e( 'Products', 'digistore' ); ?>">
	<div class="wrap shop__grid">

		<?php if ( get_theme_mod( 'digistore_shop_rail', true ) ) : ?>
		<aside class="rail" id="dsRail" aria-label="<?php esc_attr_e( 'Product filters', 'digistore' ); ?>">
			<?php get_template_part( 'template-parts/shop/rail', null, array( 'state' => $state, 'ns' => '' ) ); ?>
		</aside>
		<?php endif; ?>

		<div data-shop-results>
			<?php
			/**
			 * WooCommerce hook compat: notices + ordering hooks for extensions.
			 */
			do_action( 'woocommerce_before_shop_loop' );
			?>
			<?php get_template_part( 'template-parts/shop/toolbar', null, array( 'state' => $state, 'query' => $query, 'perpage' => $perpage ) ); ?>

			<div class="grid-p<?php echo 'list' === $state['view'] ? ' list-view' : ''; ?>" id="dsGrid" aria-live="polite">
				<?php echo digistore_shop_cards_html( $query ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			</div>

			<?php if ( ! $query->have_posts() ) : ?>
			<div class="nores" data-nores>
				<i class="fa-solid fa-magnifying-glass"></i>
				<h3><?php esc_html_e( 'No products match your filters', 'digistore' ); ?></h3>
				<p><?php esc_html_e( 'Try widening your price range, removing a filter, or searching for a different keyword.', 'digistore' ); ?></p>
				<button type="button" class="btn btn--brand" data-clear-all><i class="fa-solid fa-rotate-left"></i> <?php esc_html_e( 'Reset all filters', 'digistore' ); ?></button>
			</div>
			<?php endif; ?>

			<nav class="pager" data-pager aria-label="<?php esc_attr_e( 'Pagination', 'digistore' ); ?>">
				<?php echo digistore_shop_pager_html( $query, $state ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			</nav>
			<?php do_action( 'digistore_after_shop_grid' ); ?>
			<?php do_action( 'woocommerce_after_shop_loop' ); ?>
		</div>
	</div>
</section>
<?php if ( get_theme_mod( 'digistore_shop_cta', true ) ) : ?>
<section class="cta-band">
	<div class="wrap">
		<div class="cta">
			<span class="ring"></span><span class="ring"></span>
			<span class="eyebrow"><i class="fa-solid fa-envelope"></i> <?php esc_html_e( 'Stay updated', 'digistore' ); ?></span>
			<h2><?php echo esc_html( get_theme_mod( 'digistore_shop_cta_title', __( 'New products every week', 'digistore' ) ) ); ?></h2>
			<p><?php echo esc_html( get_theme_mod( 'digistore_shop_cta_sub', __( 'Get early access to new releases, exclusive coupons and free resources.', 'digistore' ) ) ); ?></p>
			<form class="nl" data-shop-nl>
				<label for="dsNlEmail" class="screen-reader-text"><?php esc_html_e( 'Email address', 'digistore' ); ?></label>
				<input id="dsNlEmail" type="email" placeholder="<?php esc_attr_e( 'you@company.com', 'digistore' ); ?>" required>
				<button class="btn btn--white" type="submit"><i class="fa-solid fa-paper-plane"></i> <?php esc_html_e( 'Subscribe', 'digistore' ); ?></button>
			</form>
		</div>
	</div>
</section>
<?php endif; ?>
</div>

<?php /* Mobile filter drawer (mirrors rail, AJAX-synced) */ ?>
<aside class="drawer drawer--left ds-fdrawer" data-fdrawer role="dialog" aria-modal="true" aria-hidden="true" tabindex="-1" aria-label="<?php esc_attr_e( 'Filters', 'digistore' ); ?>">
	<div class="drawer__hd">
		<h3><i class="fa-solid fa-sliders" style="color:var(--brand-600);margin-right:8px"></i> <?php esc_html_e( 'Filters', 'digistore' ); ?></h3>
		<button type="button" class="icon-btn" data-close-fdrawer aria-label="<?php esc_attr_e( 'Close', 'digistore' ); ?>"><i class="fa-solid fa-xmark"></i></button>
	</div>
	<div class="drawer__bd" data-fdrawer-body>
		<?php get_template_part( 'template-parts/shop/rail', null, array( 'state' => $state, 'ns' => 'm' ) ); ?>
	</div>
	<div class="drawer__ft" style="display:flex;gap:10px">
		<button type="button" class="btn btn--ghost btn--sm" style="flex:1" data-clear-all><?php esc_html_e( 'Clear all', 'digistore' ); ?></button>
		<button type="button" class="btn btn--brand btn--sm" style="flex:1.4" data-close-fdrawer><?php esc_html_e( 'Show results', 'digistore' ); ?> (<span data-total><?php echo esc_html( number_format_i18n( (int) $query->found_posts ) ); ?></span>)</button>
	</div>
</aside>

<?php
get_footer();
