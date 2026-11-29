<?php
/**
 * Template part: How It Works Process Section — fully customizable + clickable.
 *
 * @package DigiStore
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$eyebrow = get_theme_mod( 'digistore_proc_eyebrow', 'How it works' );
$title   = get_theme_mod( 'digistore_proc_title', 'Four simple steps, <span class="grad">zero friction</span>' );
$sub     = get_theme_mod( 'digistore_proc_sub', 'Whether you buy a product or order a service, the journey stays clear and predictable.' );

$icons = array( 'fa-solid fa-magnifying-glass', 'fa-solid fa-credit-card', 'fa-solid fa-gears', 'fa-solid fa-life-ring' );
$fb    = array(
	1 => array( 'Choose or describe', 'Pick a ready product from the marketplace or tell us what you need built.' ),
	2 => array( 'Secure checkout', 'Pay safely with card, PayPal or Stripe. Service orders start with a free quote.' ),
	3 => array( 'Download or build', 'Instant download for products; milestone-based delivery for custom work.' ),
	4 => array( 'Support & updates', 'Lifetime updates plus real human help whenever something needs attention.' ),
);
?>
<section class="sec sec--alt" id="process">
	<div class="wrap">
		<div class="sec-head rv">
			<?php if ( $eyebrow ) : ?><span class="eyebrow"><i class="fa-solid fa-route"></i> <?php echo esc_html( $eyebrow ); ?></span><?php endif; ?>
			<h2><?php echo wp_kses_post( $title ); ?></h2>
			<?php if ( $sub ) : ?><p><?php echo esc_html( $sub ); ?></p><?php endif; ?>
		</div>

		<div class="steps">
			<?php for ( $i = 1; $i <= 4; $i++ ) :
				$st   = get_theme_mod( "digistore_step{$i}_title", $fb[ $i ][0] );
				$sd   = get_theme_mod( "digistore_step{$i}_desc", $fb[ $i ][1] );
				$surl = get_theme_mod( "digistore_step{$i}_url", '' );
				if ( '' === $st && '' === $sd ) {
					continue;
				}
				$card = '<div class="step__n"><i class="' . esc_attr( $icons[ $i - 1 ] ) . '"></i></div>'
					. '<b class="tagn">' . sprintf( esc_html__( 'Step %02d', 'digistore' ), $i ) . '</b>'
					. '<h3>' . esc_html( $st ) . '</h3>'
					. '<p>' . esc_html( $sd ) . '</p>';
				?>
				<div class="step rv" style="--d:<?php echo esc_attr( $i - 1 ); ?>">
					<?php if ( '' !== $surl ) : ?>
						<a href="<?php echo esc_url( digistore_resolve_url( $surl, '#' ) ); ?>" style="color:inherit;text-decoration:none;display:block"><?php echo $card; // phpcs:ignore ?></a>
					<?php else : ?>
						<?php echo $card; // phpcs:ignore ?>
					<?php endif; ?>
				</div>
			<?php endfor; ?>
		</div>
	</div>
</section>
