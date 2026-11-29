<?php
/**
 * Template part: Why Choose Us Section — fully customizable.
 *
 * @package DigiStore
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$eyebrow = get_theme_mod( 'digistore_why_eyebrow', 'Why DigiStore' );
$title   = get_theme_mod( 'digistore_why_title', 'Quality you can verify, <span class="grad">support you can reach</span>' );
$sub     = get_theme_mod( 'digistore_why_sub', 'We obsess over the details so your project never gets blocked.' );

$fb = array(
	1 => array( 'Reviewed code', 'Every item is manually tested and code-reviewed before it goes live.', 'fa-solid fa-shield-halved', 'var(--brand-50);color:var(--brand-600)' ),
	2 => array( 'Lifetime updates', 'Buy once, get every future version and compatibility patch free.', 'fa-solid fa-rotate', 'var(--mint-50);color:var(--mint-500)' ),
	3 => array( 'Real 24/7 support', 'Average first reply under 2 hours — from developers, not bots.', 'fa-solid fa-headset', 'var(--pink-50);color:var(--pink-500)' ),
	4 => array( 'Instant delivery', 'Files land in your dashboard the moment payment clears.', 'fa-solid fa-bolt', 'var(--sky-50);color:var(--sky-500)' ),
	5 => array( '30-day refund', 'Not the right fit? Get your money back, no interrogation required.', 'fa-solid fa-rotate-left', 'var(--amber-50);color:var(--amber-500)' ),
	6 => array( 'Safe payments', 'PCI-compliant gateways with full SSL encryption end to end.', 'fa-solid fa-lock', 'var(--surface-3);color:var(--text)' ),
);

$band = array(
	1 => array( get_theme_mod( 'digistore_why_band1_num', '180+' ), get_theme_mod( 'digistore_why_band1_label', 'Products in catalog' ) ),
	2 => array( get_theme_mod( 'digistore_why_band2_num', '42' ), get_theme_mod( 'digistore_why_band2_label', 'Countries served' ) ),
	3 => array( get_theme_mod( 'digistore_why_band3_num', '< 2h' ), get_theme_mod( 'digistore_why_band3_label', 'Avg. support reply' ) ),
	4 => array( get_theme_mod( 'digistore_why_band4_num', '99%' ), get_theme_mod( 'digistore_why_band4_label', 'Projects on time' ) ),
);
?>
<section class="sec" id="why">
	<div class="wrap">
		<div class="sec-head rv">
			<?php if ( $eyebrow ) : ?><span class="eyebrow"><i class="fa-solid fa-shield-heart"></i> <?php echo esc_html( $eyebrow ); ?></span><?php endif; ?>
			<h2><?php echo wp_kses_post( $title ); ?></h2>
			<?php if ( $sub ) : ?><p><?php echo esc_html( $sub ); ?></p><?php endif; ?>
		</div>

		<div class="why">
			<?php foreach ( $fb as $i => $w ) :
				$wt = get_theme_mod( "digistore_why{$i}_title", $w[0] );
				$wd = get_theme_mod( "digistore_why{$i}_desc", $w[1] );
				if ( '' === $wt && '' === $wd ) {
					continue;
				}
				?>
				<article class="card wcard rv" style="--d:<?php echo esc_attr( $i - 1 ); ?>">
					<span class="wcard__ico" style="background:<?php echo esc_attr( $w[3] ); ?>"><i class="<?php echo esc_attr( $w[2] ); ?>"></i></span>
					<div>
						<h3><?php echo esc_html( $wt ); ?></h3>
						<p><?php echo esc_html( $wd ); ?></p>
					</div>
				</article>
			<?php endforeach; ?>
		</div>

		<div class="band rv">
			<?php
			$band_icons = array( 'fa-solid fa-box-open', 'fa-solid fa-earth-americas', 'fa-solid fa-headset', 'fa-solid fa-circle-check' );
			$bi = 0;
			foreach ( $band as $b ) :
				if ( '' === $b[0] && '' === $b[1] ) {
					continue;
				}
				// Split "180+" / "99%" / "< 2h" into prefix + number + suffix (uniform size).
				$num_txt = (string) $b[0];
				$prefix = '';
				$suffix = '';
				$count  = 0;
				if ( preg_match( '/^([^0-9]*)([0-9]+)(.*)$/', $num_txt, $m ) ) {
					$prefix = trim( $m[1] );
					$count  = (int) $m[2];
					$suffix = trim( $m[3] );
				}
				$icon = isset( $band_icons[ $bi % count( $band_icons ) ] ) ? $band_icons[ $bi % count( $band_icons ) ] : 'fa-solid fa-star';
				$bi++;
				?>
				<div class="band__stat">
					<span class="band__ico"><i class="<?php echo esc_attr( $icon ); ?>"></i></span>
					<?php if ( $count > 0 ) : ?>
						<b class="band__num"><?php echo esc_html( $prefix ); ?><span data-count="<?php echo esc_attr( $count ); ?>">0</span><?php echo esc_html( $suffix ); ?></b>
					<?php else : ?>
						<b class="band__num"><?php echo esc_html( $num_txt ); ?></b>
					<?php endif; ?>
					<span class="band__lbl"><?php echo esc_html( $b[1] ); ?></span>
				</div>
			<?php endforeach; ?>
		</div>
	</div>
</section>
