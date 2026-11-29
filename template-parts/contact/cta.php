<?php
/**
 * Template part: Contact CTA + newsletter.
 *
 * @package DigiStore
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! function_exists( 'digistore_contact_get' ) ) {
	return;
}
if ( ! digistore_contact_get( 'show_cta' ) ) {
	return;
}

$eyebrow = sanitize_text_field( digistore_contact_get( 'cta_eyebrow' ) );
$title   = sanitize_text_field( digistore_contact_get( 'cta_title' ) );
$sub     = sanitize_textarea_field( digistore_contact_get( 'cta_sub' ) );
$ph      = sanitize_text_field( digistore_contact_get( 'cta_ph' ) );
$btn     = sanitize_text_field( digistore_contact_get( 'cta_btn' ) );
$t1      = sanitize_text_field( digistore_contact_get( 'cta_t1' ) );
$t2      = sanitize_text_field( digistore_contact_get( 'cta_t2' ) );
$t3      = sanitize_text_field( digistore_contact_get( 'cta_t3' ) );
?>
<section class="sec" id="c-cta" style="padding-bottom:0">
	<div class="wrap">
		<div class="cta rv">
			<span class="ring"></span><span class="ring"></span><span class="ring"></span>
			<?php if ( $eyebrow ) : ?><span class="eyebrow"><i class="fa-solid fa-rocket" aria-hidden="true"></i> <?php echo esc_html( $eyebrow ); ?></span><?php endif; ?>
			<?php if ( $title ) : ?><h2><?php echo esc_html( $title ); ?></h2><?php endif; ?>
			<?php if ( $sub ) : ?><p><?php echo esc_html( $sub ); ?></p><?php endif; ?>

			<form class="nl" id="nl">
				<label for="nlEmail" class="skip"><?php esc_html_e( 'Email address', 'digistore' ); ?></label>
				<input id="nlEmail" type="email" placeholder="<?php echo esc_attr( $ph ); ?>" required autocomplete="email">
				<button class="btn btn--white" type="submit">
					<i class="fa-solid fa-paper-plane" aria-hidden="true"></i> <?php echo esc_html( $btn ); ?>
				</button>
			</form>

			<div class="trustline">
				<?php if ( $t1 ) : ?><span><i class="fa-solid fa-lock" aria-hidden="true"></i> <?php echo esc_html( $t1 ); ?></span><?php endif; ?>
				<?php if ( $t2 ) : ?><span><i class="fa-solid fa-shield-halved" aria-hidden="true"></i> <?php echo esc_html( $t2 ); ?></span><?php endif; ?>
				<?php if ( $t3 ) : ?><span><i class="fa-solid fa-star" aria-hidden="true"></i> <?php echo esc_html( $t3 ); ?></span><?php endif; ?>
			</div>
		</div>
	</div>
</section>
