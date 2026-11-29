<?php
/**
 * Template part: Homepage Hero Section — fully customizable + clickable.
 *
 * @package DigiStore
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! get_theme_mod( 'digistore_hero_enable', true ) || ! get_theme_mod( 'digistore_sec_hero', true ) ) {
	return;
}

$eyebrow   = get_theme_mod( 'digistore_hero_eyebrow', '2026 · Rated 4.9/5 by 1,200+ creators' );
$title     = get_theme_mod( 'digistore_hero_title', 'Premium <span class="u grad">digital products</span><br>& expert services, in one place' );
$desc      = get_theme_mod( 'digistore_hero_desc', 'WordPress themes & plugins, Laravel and PHP scripts, Elementor templates — plus custom website builds, research paper support and document translation from a team you can actually talk to.' );
$cta1_text = get_theme_mod( 'digistore_hero_cta1_text', 'Explore products' );
$cta1_url  = get_theme_mod( 'digistore_hero_cta1_url', '#products' );
$cta2_text = get_theme_mod( 'digistore_hero_cta2_text', 'Request custom work' );
$cta2_url  = get_theme_mod( 'digistore_hero_cta2_url', '#services' );
$trust     = get_theme_mod( 'digistore_hero_trust', '4.9/5 from 1,400+ reviews · Instant digital delivery' );
$search_ph = get_theme_mod( 'digistore_hero_search_ph', 'Search themes, scripts, templates…' );
$search_bt = get_theme_mod( 'digistore_hero_search_btn', 'Search' );
$chips_raw = get_theme_mod( 'digistore_hero_chips', 'Admin dashboard, WooCommerce, SaaS kit, Portfolio' );
$proof     = get_theme_mod( 'digistore_hero_proof', '2,500+ purchases delivered worldwide' );
$wide_t    = get_theme_mod( 'digistore_hero_wide_title', 'Custom website build' );
$wide_d    = get_theme_mod( 'digistore_hero_wide_desc', 'From idea to launch in 2–4 weeks' );
$wide_b    = get_theme_mod( 'digistore_hero_wide_btn', 'Explore' );
$wide_u    = get_theme_mod( 'digistore_hero_wide_url', '#services' );

$chips = array_filter( array_map( 'trim', explode( ',', (string) $chips_raw ) ) );
?>
<section class="hero">
	<div class="hero__bg"></div>
	<div class="hero__grid-lines"></div>
	<div class="wrap">
		<div class="hero__in">
			<div class="hero__text">
				<?php if ( ! empty( $eyebrow ) ) : ?>
					<span class="pill">
						<span class="tag"><?php echo esc_html( date( 'Y' ) ); ?></span>
						<span class="dot"></span>
						<?php echo esc_html( $eyebrow ); ?>
					</span>
				<?php endif; ?>

				<h1><?php echo wp_kses_post( $title ); ?></h1>

				<p class="lead"><?php echo esc_html( $desc ); ?></p>

				<?php if ( $cta1_text || $cta2_text ) : ?>
				<div class="hero__ctas" style="display:flex;gap:12px;flex-wrap:wrap;margin:20px 0 6px">
					<?php if ( $cta1_text ) : ?>
						<a href="<?php echo esc_url( digistore_resolve_url( $cta1_url, home_url( '/#products' ) ) ); ?>" class="btn btn--brand"><?php echo esc_html( $cta1_text ); ?> <i class="fa-solid fa-arrow-right"></i></a>
					<?php endif; ?>
					<?php if ( $cta2_text ) : ?>
						<a href="<?php echo esc_url( digistore_resolve_url( $cta2_url, home_url( '/#services' ) ) ); ?>" class="btn btn--ghost"><?php echo esc_html( $cta2_text ); ?></a>
					<?php endif; ?>
				</div>
				<?php endif; ?>

				<?php if ( ! empty( $trust ) ) : ?>
					<p class="hero__trust" style="font-size:.85rem;color:var(--text-3);margin:8px 0 0"><i class="fa-solid fa-star" style="color:var(--amber-500)"></i> <?php echo esc_html( $trust ); ?></p>
				<?php endif; ?>

				<form class="searchbar" id="heroSearch" role="search" method="get" action="<?php echo esc_url( home_url( '/' ) ); ?>">
					<i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
					<label for="q" class="skip"><?php esc_html_e( 'Search products', 'digistore' ); ?></label>
					<input id="q" name="s" type="search" placeholder="<?php echo esc_attr( $search_ph ); ?>" autocomplete="off" value="<?php echo get_search_query(); ?>">
					<select aria-label="<?php esc_attr_e( 'Filter by category', 'digistore' ); ?>" id="heroCat">
						<option value="all"><?php esc_html_e( 'All Categories', 'digistore' ); ?></option>
						<option value="wp-theme"><?php esc_html_e( 'WP Themes', 'digistore' ); ?></option>
						<option value="wp-plugin"><?php esc_html_e( 'WP Plugins', 'digistore' ); ?></option>
						<option value="laravel"><?php esc_html_e( 'Laravel', 'digistore' ); ?></option>
						<option value="php"><?php esc_html_e( 'PHP Scripts', 'digistore' ); ?></option>
						<option value="elementor"><?php esc_html_e( 'Elementor', 'digistore' ); ?></option>
					</select>
					<button class="btn btn--brand btn--sm" type="submit"><?php echo esc_html( $search_bt ); ?></button>
				</form>

				<?php if ( ! empty( $chips ) ) : ?>
				<div class="chips">
					<span class="lbl"><?php esc_html_e( 'Popular:', 'digistore' ); ?></span>
					<?php foreach ( $chips as $chip ) : ?>
						<a href="<?php echo esc_url( add_query_arg( 's', $chip, home_url( '/' ) ) ); ?>" class="chip" data-q="<?php echo esc_attr( strtolower( $chip ) ); ?>"><?php echo esc_html( $chip ); ?></a>
					<?php endforeach; ?>
				</div>
				<?php endif; ?>

				<?php if ( ! empty( $proof ) ) : ?>
				<div class="proof">
					<div class="avs" aria-hidden="true">
						<span style="background:var(--g-brand)">JD</span>
						<span style="background:var(--g-mint)">SA</span>
						<span style="background:var(--g-pink)">MR</span>
						<span style="background:var(--g-sky)">LP</span>
						<span style="background:var(--g-amber);color:#4A3200">+9k</span>
					</div>
					<div class="proof__txt">
						<div class="proof__stars">★★★★★</div>
						<a href="<?php echo esc_url( home_url( '/#reviews' ) ); ?>" style="color:inherit;text-decoration:none"><b><?php echo esc_html( $proof ); ?></b></a>
					</div>
				</div>
				<?php endif; ?>
			</div>

			<div class="hero__visual">
				<div class="bento">
					<?php
					$bento_icons = array( 'fa-wordpress', 'fa-laravel', 'fa-elementor', 'fa-language' );
					$bento_bg    = array( 'var(--brand-50);color:var(--brand-600)', 'var(--pink-50);color:var(--pink-500)', 'var(--sky-50);color:var(--sky-500)', 'var(--mint-50);color:var(--mint-500)' );
					for ( $i = 1; $i <= 4; $i++ ) :
						$bt = get_theme_mod( "digistore_hero_bento{$i}_title", '' );
						$bd = get_theme_mod( "digistore_hero_bento{$i}_desc", '' );
						$bu = get_theme_mod( "digistore_hero_bento{$i}_url", '#products' );
						if ( '' === $bt && '' === $bd ) {
							continue;
						}
						$icon = 'fa-brands ' . $bento_icons[ $i - 1 ];
						if ( 4 === $i ) {
							$icon = 'fa-solid fa-language';
						}
						?>
						<a href="<?php echo esc_url( digistore_resolve_url( $bu, home_url( '/#products' ) ) ); ?>" class="bx" style="text-decoration:none;color:inherit">
							<span class="bx__ico" style="background:<?php echo esc_attr( $bento_bg[ $i - 1 ] ); ?>"><i class="<?php echo esc_attr( $icon ); ?>"></i></span>
							<h4><?php echo esc_html( $bt ); ?></h4>
							<p><?php echo esc_html( $bd ); ?></p>
						</a>
					<?php endfor; ?>
					<div class="bx bx--wide bx--brand">
						<span class="bx__ico"><i class="fa-solid fa-code"></i></span>
						<div>
							<h4><?php echo esc_html( $wide_t ); ?></h4>
							<p><?php echo esc_html( $wide_d ); ?></p>
						</div>
						<a href="<?php echo esc_url( digistore_resolve_url( $wide_u, home_url( '/#services' ) ) ); ?>" class="btn btn--white btn--xs" style="margin-left:auto"><?php echo esc_html( $wide_b ); ?></a>
					</div>
				</div>
			</div>
		</div>

		<div class="stats-strip">
			<?php
			$stat_defaults = array(
				1 => array( '2500', '+', 'Products delivered' ),
				2 => array( '1200', '+', 'Happy clients' ),
				3 => array( '98', '%', 'Satisfaction rate' ),
				4 => array( '24/7', '', 'Human support' ),
			);
			for ( $i = 1; $i <= 4; $i++ ) :
				$num = get_theme_mod( "digistore_hero_stat{$i}_num", $stat_defaults[ $i ][0] );
				$suf = get_theme_mod( "digistore_hero_stat{$i}_suffix", $stat_defaults[ $i ][1] );
				$lab = get_theme_mod( "digistore_hero_stat{$i}_label", $stat_defaults[ $i ][2] );
				$surl = get_theme_mod( "digistore_hero_stat{$i}_url", '' );
				if ( '' === $num && '' === $lab ) {
					continue;
				}
				// Digits animate inside ONE span (prefix/suffix via data attrs):
				// uniform size guaranteed, commas handled by toLocaleString.
				// Only pure integers animate ("24/7" → 24 + "/7"; "4.9" stays raw).
				$number = '<b class="stat__num">' . esc_html( $num . $suf ) . '</b>';
				if ( preg_match( '/^([^0-9]*)([0-9][0-9,]*)([^0-9]*)$/', (string) $num, $m ) ) {
					$prefix = trim( $m[1] );
					$count  = (int) str_replace( ',', '', $m[2] );
					$tails  = trim( $m[3] . $suf );
					if ( $count > 0 ) {
						$number = '<b class="stat__num"><span data-count="' . esc_attr( $count ) . '"' . ( '' !== $prefix ? ' data-prefix="' . esc_attr( $prefix ) . '"' : '' ) . ( '' !== $tails ? ' data-suffix="' . esc_attr( $tails ) . '"' : '' ) . '>0</span></b>';
					}
				}
				$stat_icons = array( 'fa-solid fa-bag-shopping', 'fa-solid fa-users', 'fa-solid fa-face-smile', 'fa-solid fa-headset' );
				$stat_bg = array( 'var(--brand-50);color:var(--brand-600)', 'var(--mint-50);color:var(--mint-500)', 'var(--amber-50);color:var(--amber-500)', 'var(--pink-50);color:var(--pink-500)' );
				$inner = '<span class="stat__ico" style="background:' . esc_attr( $stat_bg[ ( $i - 1 ) % 4 ] ) . '"><i class="' . esc_attr( $stat_icons[ ( $i - 1 ) % 4 ] ) . '"></i></span>' . $number . '<span class="stat__lbl">' . esc_html( $lab ) . '</span>';
				?>
				<div class="stat rv" style="--d:<?php echo esc_attr( $i - 1 ); ?>">
					<?php if ( ! empty( $surl ) ) : ?>
						<a href="<?php echo esc_url( digistore_resolve_url( $surl, '#' ) ); ?>" style="color:inherit;text-decoration:none"><?php echo $inner; // phpcs:ignore ?></a>
					<?php else : ?>
						<?php echo $inner; // phpcs:ignore ?>
					<?php endif; ?>
				</div>
			<?php endfor; ?>
		</div>
	</div>
</section>
