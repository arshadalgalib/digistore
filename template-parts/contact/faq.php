<?php
/**
 * Template part: Contact FAQ accordion.
 *
 * @package DigiStore
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! function_exists( 'digistore_contact_faq' ) ) {
	return;
}
if ( ! digistore_contact_get( 'show_faq' ) ) {
	return;
}

$items   = digistore_contact_faq();
$eyebrow = sanitize_text_field( digistore_contact_get( 'faq_eyebrow' ) );
$title   = (string) digistore_contact_get( 'faq_title' ); // phpcs:ignore WordPress.Security.EscapeOutput -- sanitized by digistore_sanitize_html on save.
$sub     = sanitize_textarea_field( digistore_contact_get( 'faq_sub' ) );

if ( empty( $items ) ) {
	return;
}
?>
<section class="sec" id="faq">
	<div class="wrap">
		<?php if ( $eyebrow || $title || $sub ) : ?>
		<div class="sec-head rv">
			<?php if ( $eyebrow ) : ?><span class="eyebrow"><i class="fa-solid fa-circle-question" aria-hidden="true"></i> <?php echo esc_html( $eyebrow ); ?></span><?php endif; ?>
			<?php if ( $title ) : ?><h2><?php echo wp_kses_post( $title ); ?></h2><?php endif; ?>
			<?php if ( $sub ) : ?><p><?php echo esc_html( $sub ); ?></p><?php endif; ?>
		</div>
		<?php endif; ?>

		<div class="faq-grid">
			<?php foreach ( $items as $i => $item ) : ?>
			<div class="acc rv" style="--d:<?php echo (int) $i; ?>">
				<button type="button" class="acc__q" id="cfqq-<?php echo (int) $i; ?>" aria-expanded="false" aria-controls="cfqa-<?php echo (int) $i; ?>">
					<?php echo esc_html( $item['q'] ); ?> <i class="fa-solid fa-plus" aria-hidden="true"></i>
				</button>
				<div class="acc__a" id="cfqa-<?php echo (int) $i; ?>" role="region" aria-labelledby="cfqq-<?php echo (int) $i; ?>">
					<p><?php echo $item['a']; // phpcs:ignore WordPress.Security.EscapeOutput -- wp_kses_post'd in digistore_contact_faq(). ?></p>
				</div>
			</div>
			<?php endforeach; ?>
		</div>
	</div>
</section>
