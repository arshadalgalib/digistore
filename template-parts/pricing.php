<?php
/**
 * Template part: Pricing Plans Section — fully customizable + clickable.
 *
 * @package DigiStore
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$eyebrow = get_theme_mod( 'digistore_pricing_eyebrow', 'Membership' );
$title   = get_theme_mod( 'digistore_pricing_title', 'Simple, honest <span class="grad">pricing</span>' );
$sub     = get_theme_mod( 'digistore_pricing_sub', 'Buy items individually, or unlock the whole library with a membership. Cancel anytime.' );
$lbl_m   = get_theme_mod( 'digistore_pricing_monthly', 'Monthly' );
$lbl_y   = get_theme_mod( 'digistore_pricing_yearly', 'Yearly' );
$lbl_s   = get_theme_mod( 'digistore_pricing_save', 'Save 20%' );
$badge2  = get_theme_mod( 'digistore_plan2_badge', 'Most popular' );

$fb = array(
	1 => array( 'Starter', 'For individuals & side projects', '19', '15', 'Start with Starter', '/checkout/', "5 downloads per month\nPersonal projects\nEmail support (48h)\nStandard documentation\n-Priority support\n-Service discounts" ),
	2 => array( 'Professional', 'For freelancers & small agencies', '49', '39', 'Get Professional', '/checkout/', "Unlimited downloads\nClient projects\nPriority support (2h)\nDocs + video tutorials\nEarly access to releases\n10% off all services" ),
	3 => array( 'Enterprise', 'For teams & organizations', '99', '79', 'Talk to sales', '#contact', "Everything in Professional\nWhite-label use\nDedicated account manager\nCustom development hours\nSLA & uptime guarantee\n25% off all services" ),
);
?>
<section class="sec sec--alt" id="pricing">
	<div class="wrap">
		<div class="sec-head rv">
			<?php if ( $eyebrow ) : ?><span class="eyebrow"><i class="fa-solid fa-tags"></i> <?php echo esc_html( $eyebrow ); ?></span><?php endif; ?>
			<h2><?php echo wp_kses_post( $title ); ?></h2>
			<?php if ( $sub ) : ?><p><?php echo esc_html( $sub ); ?></p><?php endif; ?>
		</div>

		<div class="ptoggle rv">
			<span class="on" id="lblM"><?php echo esc_html( $lbl_m ); ?></span>
			<button type="button" class="sw" id="sw" role="switch" aria-checked="false" aria-label="<?php esc_attr_e( 'Toggle yearly billing', 'digistore' ); ?>"></button>
			<span id="lblY"><?php echo esc_html( $lbl_y ); ?></span>
			<?php if ( $lbl_s ) : ?><span class="save"><?php echo esc_html( $lbl_s ); ?></span><?php endif; ?>
		</div>

		<div class="plans">
			<?php foreach ( $fb as $i => $p ) :
				$name = get_theme_mod( "digistore_plan{$i}_name", $p[0] );
				$desc = get_theme_mod( "digistore_plan{$i}_desc", $p[1] );
				$pm   = get_theme_mod( "digistore_plan{$i}_m", $p[2] );
				$py   = get_theme_mod( "digistore_plan{$i}_y", $p[3] );
				$btn  = get_theme_mod( "digistore_plan{$i}_btn", $p[4] );
				$url  = get_theme_mod( "digistore_plan{$i}_url", $p[5] );
				$feats = get_theme_mod( "digistore_plan{$i}_features", $p[6] );
				if ( '' === $name ) {
					continue;
				}
				$lines = array_filter( array_map( 'trim', explode( "\n", (string) $feats ) ) );
				$pop = ( 2 === $i ) ? ' plan--pop' : '';
				$btn_cls = ( 2 === $i ) ? 'btn btn--brand btn--block' : 'btn btn--ghost btn--block';
				?>
				<article class="card plan<?php echo esc_attr( $pop ); ?> rv" style="--d:<?php echo esc_attr( $i - 1 ); ?>">
					<?php if ( 2 === $i && '' !== $badge2 ) : ?><span class="plan__tag"><?php echo esc_html( $badge2 ); ?></span><?php endif; ?>
					<h3><?php echo esc_html( $name ); ?></h3>
					<?php if ( $desc ) : ?><p class="d"><?php echo esc_html( $desc ); ?></p><?php endif; ?>
					<div class="plan__price">
						<sup><?php echo esc_html( function_exists( 'digistore_currency_symbol' ) ? digistore_currency_symbol() : '$' ); ?></sup><span class="v" data-m="<?php echo esc_attr( $pm ); ?>" data-y="<?php echo esc_attr( $py ); ?>"><?php echo esc_html( $pm ); ?></span><sub>/mo</sub>
					</div>
					<div class="plan__bill" data-bill><?php esc_html_e( 'Billed monthly', 'digistore' ); ?></div>
					<?php if ( ! empty( $lines ) ) : ?>
					<ul>
						<?php foreach ( $lines as $line ) :
							$off = ( isset( $line[0] ) && '-' === $line[0] );
							$txt = $off ? ltrim( substr( $line, 1 ) ) : $line;
							?>
							<li<?php echo $off ? ' class="off"' : ''; ?>><i class="fa-solid <?php echo $off ? 'fa-xmark' : 'fa-check'; ?>"></i> <?php echo esc_html( $txt ); ?></li>
						<?php endforeach; ?>
					</ul>
					<?php endif; ?>
					<?php if ( $btn ) : ?>
						<a href="<?php echo esc_url( digistore_resolve_url( $url, home_url( '/checkout/' ) ) ); ?>" class="<?php echo esc_attr( $btn_cls ); ?>"><?php echo esc_html( $btn ); ?></a>
					<?php endif; ?>
				</article>
			<?php endforeach; ?>
		</div>
	</div>
</section>
