<?php
/**
 * Template part: Categories Bento Section — fully customizable + clickable.
 *
 * @package DigiStore
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$eyebrow = get_theme_mod( 'digistore_cat_eyebrow', 'Explore' );
$title   = get_theme_mod( 'digistore_cat_title', 'Find exactly what your <span class="grad">project needs</span>' );
$sub     = get_theme_mod( 'digistore_cat_sub', 'Six focused categories — each one curated, tested and documented so you can ship faster.' );

$fallbacks = array(
	1 => array( '54 items', 'WordPress Themes', 'Corporate, blog, agency & eCommerce ready themes.', 'Browse themes', '#products', 'fa-brands fa-wordpress', 'var(--brand-50);color:var(--brand-600)' ),
	2 => array( '38 items', 'WordPress Plugins', 'SEO, performance, WooCommerce & utility plugins.', 'Browse plugins', '#products', 'fa-solid fa-plug', 'var(--mint-50);color:var(--mint-500)' ),
	3 => array( 'Most requested', 'Custom website & app development', 'Tell us your idea — we design, build, test and launch it with 3 months of free support included.', 'Get a free quote', '#services', 'fa-solid fa-wand-magic-sparkles', '' ),
	4 => array( '31 items', 'Laravel Scripts', 'SaaS starters, dashboards, CRMs & API backends.', 'Browse scripts', '#products', 'fa-brands fa-laravel', 'var(--pink-50);color:var(--pink-500)' ),
	5 => array( '26 items', 'PHP Scripts', 'Marketplaces, booking systems & management tools.', 'Browse PHP', '#products', 'fa-brands fa-php', 'var(--sky-50);color:var(--sky-500)' ),
	6 => array( '100+ items', 'Elementor Templates', 'Full page kits, hero sections & reusable blocks.', 'Browse kits', '#products', 'fa-brands fa-elementor', 'var(--amber-50);color:var(--amber-500)' ),
	7 => array( 'Service', 'Research Paper Support', 'Structure, literature review, formatting & analysis help.', 'Learn more', '#services', 'fa-solid fa-graduation-cap', 'var(--pink-50);color:var(--pink-500)' ),
	8 => array( 'Service', 'Document Translation', 'Certified translation in 50+ languages, fast turnaround.', 'Learn more', '#services', 'fa-solid fa-language', 'var(--mint-50);color:var(--mint-500)' ),
);
?>
<section class="sec" id="categories">
	<div class="wrap">
		<div class="sec-head rv">
			<?php if ( $eyebrow ) : ?><span class="eyebrow"><i class="fa-solid fa-layer-group"></i> <?php echo esc_html( $eyebrow ); ?></span><?php endif; ?>
			<h2><?php echo wp_kses_post( $title ); ?></h2>
			<?php if ( $sub ) : ?><p><?php echo esc_html( $sub ); ?></p><?php endif; ?>
		</div>

		<div class="cats">
			<?php foreach ( $fallbacks as $i => $fb ) :
				$badge = get_theme_mod( "digistore_cat{$i}_badge", $fb[0] );
				$ct    = get_theme_mod( "digistore_cat{$i}_title", $fb[1] );
				$cd    = get_theme_mod( "digistore_cat{$i}_desc", $fb[2] );
				$cta   = get_theme_mod( "digistore_cat{$i}_cta", $fb[3] );
				$url   = get_theme_mod( "digistore_cat{$i}_url", $fb[4] );
				if ( '' === $ct && '' === $cd ) {
					continue;
				}
				$href = digistore_resolve_url( $url, home_url( '/#products' ) );
				$feat = ( 3 === $i ) ? ' cat-card--feat' : '';
				?>
				<a href="<?php echo esc_url( $href ); ?>" class="cat-card rv<?php echo esc_attr( $feat ); ?>" style="--d:<?php echo esc_attr( $i - 1 ); ?>">
					<?php if ( 3 === $i ) : ?><div><?php endif; ?>
					<?php if ( $badge ) : ?><span class="cat-card__n"><?php echo esc_html( $badge ); ?></span><?php endif; ?>
					<span class="cat-card__ico"<?php echo $fb[6] ? ' style="background:' . esc_attr( $fb[6] ) . '"' : ''; ?>><i class="<?php echo esc_attr( $fb[5] ); ?>"></i></span>
					<h3><?php echo esc_html( $ct ); ?></h3>
					<p><?php echo esc_html( $cd ); ?></p>
					<?php if ( 3 === $i ) : ?></div><?php endif; ?>
					<?php if ( 3 === $i ) : ?>
						<span class="btn btn--white btn--sm" style="align-self:flex-start;margin-top:18px"><?php echo esc_html( $cta ); ?> <i class="fa-solid fa-arrow-right"></i></span>
					<?php elseif ( $cta ) : ?>
						<span class="go"><?php echo esc_html( $cta ); ?> <i class="fa-solid fa-arrow-right"></i></span>
					<?php endif; ?>
				</a>
			<?php endforeach; ?>
		</div>
	</div>
</section>
