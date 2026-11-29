<?php
/**
 * DigiStore KB — Restricted article notice.
 *
 * @package DigiStore
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();
?>
<div class="dkb"><div class="wrap">
	<div class="dkb-empty" style="margin:60px auto;max-width:560px;text-align:center">
		<i class="fa-solid fa-lock"></i>
		<h1><?php esc_html_e( 'Restricted documentation', 'digistore' ); ?></h1>
		<p><?php esc_html_e( 'This article is only available to authorized customers. Please log in or purchase the related product.', 'digistore' ); ?></p>
		<p>
			<a class="dkb-btn dkb-btn--primary" href="<?php echo esc_url( wp_login_url( home_url( $_SERVER['REQUEST_URI'] ?? '/' ) ) ); ?>"><?php esc_html_e( 'Log in', 'digistore' ); ?></a>
			<a class="dkb-btn dkb-btn--ghost" href="<?php echo esc_url( dkb_archive_url() ); ?>"><?php esc_html_e( 'Browse Help Center', 'digistore' ); ?></a>
		</p>
	</div>
</div></div>
<?php get_footer(); ?>
