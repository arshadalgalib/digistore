<?php
/**
 * The header for our theme
 *
 * @package DigiStore
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?><!doctype html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<link rel="profile" href="https://gmpg.org/xfn/11">
	<?php
	// Basic meta description — only when no SEO plugin manages it already.
	if ( ! defined( 'WPSEO_VERSION' ) && ! defined( 'RANK_MATH_VERSION' ) && ! defined( 'AIOSEO_VERSION' ) && ! defined( 'SEOPRESS_VERSION' ) ) {
		$ds_desc = '';
		if ( is_singular() ) {
			$ds_obj = get_queried_object();
			if ( $ds_obj instanceof WP_Post ) {
				$ds_desc = trim( (string) $ds_obj->post_excerpt );
				if ( '' === $ds_desc && ! empty( $ds_obj->post_content ) ) {
					// Avoid get_the_excerpt() in <head>: it runs the_content filters and expands shortcodes (e.g., checkout).
					$ds_raw  = strip_shortcodes( (string) $ds_obj->post_content );
					$ds_raw  = function_exists( 'excerpt_remove_blocks' ) ? excerpt_remove_blocks( $ds_raw ) : $ds_raw;
					$ds_desc = trim( wp_strip_all_tags( $ds_raw ) );
				}
			}
		}
		if ( '' === $ds_desc ) {
			$ds_desc = trim( wp_strip_all_tags( get_bloginfo( 'description', 'display' ) ) );
		}
		if ( '' !== $ds_desc ) {
			echo '<meta name="description" content="' . esc_attr( wp_html_excerpt( $ds_desc, 200, '…' ) ) . '">' . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		}
	}
	?>
	<?php wp_head(); ?>
</head>

<body <?php body_class(); ?>>
<?php wp_body_open(); ?>

<a class="skip screen-reader-text" href="#main"><?php esc_html_e( 'Skip to main content', 'digistore' ); ?></a>

<!-- ============ ANNOUNCEMENT BAR ============ -->
<?php get_template_part( 'template-parts/header/announcement' ); ?>

<!-- ============ HEADER NAVIGATION ============ -->
<?php get_template_part( 'template-parts/header/navigation' ); ?>

<!-- ============ MOBILE NAV DRAWER ============ -->
<?php get_template_part( 'template-parts/header/mobile-drawer' ); ?>
<?php do_action( 'digistore_after_header' ); ?>

<!-- ============ CART DRAWER ============ -->
<?php get_template_part( 'template-parts/header/cart-drawer' ); ?>

<!-- ============ BACKDROP SCRIM ============ -->
<div class="scrim" id="scrim"></div>

<!-- ============ QUICK VIEW MODAL ============ -->
<div class="modal" id="qv" role="dialog" aria-modal="true" aria-hidden="true" tabindex="-1" aria-label="<?php esc_attr_e( 'Product quick view', 'digistore' ); ?>">
	<div class="modal__box">
		<div class="qv" id="qvContent"></div>
	</div>
</div>

<!-- ============ LIGHTBOX MODAL ============ -->
<div class="modal lbox" id="lbox" role="dialog" aria-modal="true" aria-hidden="true" tabindex="-1" aria-label="<?php esc_attr_e( 'Image preview', 'digistore' ); ?>">
	<button type="button" class="icon-btn lbox__x js-close" aria-label="<?php esc_attr_e( 'Close preview', 'digistore' ); ?>"><i class="fa-solid fa-xmark"></i></button>
	<div class="lbox__box">
		<img id="lboxImg" src="data:image/gif;base64,R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7" alt="<?php esc_attr_e( 'Enlarged screenshot', 'digistore' ); ?>">
	</div>
</div>

<!-- ============ SEARCH MODAL ============ -->
<div class="modal" id="searchModal" role="dialog" aria-modal="true" aria-hidden="true" tabindex="-1" aria-label="<?php esc_attr_e( 'Search marketplace', 'digistore' ); ?>">
	<div class="modal__box" style="max-width:540px;padding:24px">
		<div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:16px">
			<h4 style="margin:0"><?php esc_html_e( 'Search Products', 'digistore' ); ?></h4>
			<button type="button" class="icon-btn js-close" aria-label="<?php esc_attr_e( 'Close', 'digistore' ); ?>"><i class="fa-solid fa-xmark"></i></button>
		</div>
		<form method="get" action="<?php echo esc_url( home_url( '/' ) ); ?>" style="display:flex;gap:8px">
			<input type="search" name="s" class="input" placeholder="<?php esc_attr_e( 'Type keywords and press Enter…', 'digistore' ); ?>" style="flex:1" autocomplete="off" required>
			<button type="submit" class="btn btn--brand"><?php esc_html_e( 'Search', 'digistore' ); ?></button>
		</form>
	</div>
</div>

<main id="main">
