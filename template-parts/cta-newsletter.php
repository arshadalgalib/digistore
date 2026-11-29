<?php
/**
 * Template part: Call to Action & Newsletter Section — fully customizable.
 *
 * @package DigiStore
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$eyebrow     = get_theme_mod( 'digistore_cta_eyebrow', 'Get started' );
$title       = get_theme_mod( 'digistore_cta_title', 'Let’s build something worth shipping' );
$sub         = get_theme_mod( 'digistore_cta_sub', 'Join 1,200+ creators. Get exclusive deals, new releases and practical build tips — about twice a month, never spam.' );
$placeholder = get_theme_mod( 'digistore_cta_placeholder', 'you@company.com' );
$btn         = get_theme_mod( 'digistore_cta_btn', 'Subscribe' );
$t1          = get_theme_mod( 'digistore_cta_t1', 'No spam, unsubscribe anytime' );
$t2          = get_theme_mod( 'digistore_cta_t2', 'GDPR compliant' );
$t3          = get_theme_mod( 'digistore_cta_t3', '4.9/5 average rating' );
?>
<section class="sec" id="contact" style="padding-bottom:0">
	<div class="wrap">
		<div class="cta rv">
			<span class="ring"></span><span class="ring"></span><span class="ring"></span>
			<?php if ( $eyebrow ) : ?><span class="eyebrow"><i class="fa-solid fa-rocket"></i> <?php echo esc_html( $eyebrow ); ?></span><?php endif; ?>
			<h2><?php echo esc_html( $title ); ?></h2>
			<?php if ( $sub ) : ?><p><?php echo esc_html( $sub ); ?></p><?php endif; ?>

			<form class="nl" id="nl">
				<label for="nlEmail" class="skip"><?php esc_html_e( 'Email address', 'digistore' ); ?></label>
				<input id="nlEmail" type="email" placeholder="<?php echo esc_attr( $placeholder ); ?>" required autocomplete="email">
				<button class="btn btn--white" type="submit">
					<i class="fa-solid fa-paper-plane"></i> <?php echo esc_html( $btn ); ?>
				</button>
			</form>

			<div class="trustline">
				<?php if ( $t1 ) : ?><span><i class="fa-solid fa-lock"></i> <?php echo esc_html( $t1 ); ?></span><?php endif; ?>
				<?php if ( $t2 ) : ?><span><i class="fa-solid fa-shield-halved"></i> <?php echo esc_html( $t2 ); ?></span><?php endif; ?>
				<?php if ( $t3 ) : ?><span><i class="fa-solid fa-star"></i> <?php echo esc_html( $t3 ); ?></span><?php endif; ?>
			</div>
		</div>
	</div>
</section>
