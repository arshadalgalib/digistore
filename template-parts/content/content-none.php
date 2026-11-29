<?php
/**
 * Template part: No Posts / Results Found
 *
 * @package DigiStore
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<section class="no-results not-found" style="text-align:center;padding:64px 20px">
	<div style="width:72px;height:72px;border-radius:50%;background:var(--brand-50);color:var(--brand-600);display:inline-flex;align-items:center;justify-content:center;font-size:2rem;margin-bottom:20px">
		<i class="fa-solid fa-magnifying-glass"></i>
	</div>
	<h1 class="page-title"><?php esc_html_e( 'Nothing Found', 'digistore' ); ?></h1>
	<p style="max-width:500px;margin:12px auto 28px;color:var(--text-2)">
		<?php if ( is_search() ) : ?>
			<?php esc_html_e( 'Sorry, but nothing matched your search terms. Please try again with some different keywords.', 'digistore' ); ?>
		<?php else : ?>
			<?php esc_html_e( 'It seems we can’t find what you’re looking for. Perhaps searching can help.', 'digistore' ); ?>
		<?php endif; ?>
	</p>
	<div style="max-width:480px;margin:0 auto">
		<?php get_search_form(); ?>
	</div>
</section>
