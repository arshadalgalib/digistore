<?php
/**
 * The template for displaying 404 pages (not found)
 *
 * @package DigiStore
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();
?>

<div class="wrap" style="padding-top:72px;padding-bottom:100px;text-align:center">
	<div style="max-width:580px;margin:0 auto">
		<span class="chip" style="font-size:1rem;padding:6px 18px;margin-bottom:18px"><?php esc_html_e( 'Error 404', 'digistore' ); ?></span>
		<h1 style="font-size:clamp(2.5rem,6vw,4rem);margin-bottom:16px">
			<?php esc_html_e( 'Lost in the', 'digistore' ); ?> <span class="grad"><?php esc_html_e( 'marketplace?', 'digistore' ); ?></span>
		</h1>
		<p style="color:var(--text-2);font-size:1.1rem;margin-bottom:32px">
			<?php esc_html_e( 'The page or product you were looking for doesn’t exist, has been moved, or is temporarily unavailable.', 'digistore' ); ?>
		</p>

		<div style="margin-bottom:36px">
			<form method="get" action="<?php echo esc_url( home_url( '/' ) ); ?>" style="display:flex;gap:8px;max-width:440px;margin:0 auto">
				<input type="search" name="s" class="input" placeholder="<?php esc_attr_e( 'Search products or pages…', 'digistore' ); ?>" required>
				<button type="submit" class="btn btn--brand"><?php esc_html_e( 'Search', 'digistore' ); ?></button>
			</form>
		</div>

		<div style="display:flex;gap:12px;justify-content:center;flex-wrap:wrap">
			<a href="<?php echo esc_url( home_url( '/' ) ); ?>" class="btn btn--brand btn--lg">
				<i class="fa-solid fa-house"></i> <?php esc_html_e( 'Return Home', 'digistore' ); ?>
			</a>
			<a href="<?php echo esc_url( home_url( '/#products' ) ); ?>" class="btn btn--ghost btn--lg">
				<i class="fa-solid fa-cart-shopping"></i> <?php esc_html_e( 'Browse Products', 'digistore' ); ?>
			</a>
		</div>
	</div>
</div>

<?php
get_footer();
