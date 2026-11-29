<?php
/**
 * Template part: Testimonials Section — fully customizable.
 *
 * @package DigiStore
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$eyebrow = get_theme_mod( 'digistore_testi_eyebrow', 'Reviews' );
$title   = get_theme_mod( 'digistore_testi_title', 'Loved by developers, <span class="grad">agencies & students</span>' );
$sub     = get_theme_mod( 'digistore_testi_sub', 'Real feedback from people who shipped real projects with DigiStore.' );

$fb = array(
	1 => array( 'The WordPress theme I bought was genuinely well built — clean code, real documentation, and support answered in under an hour. It\'s rare to get all three.', 'James Davis', 'Web Developer · USA', 'JD', 'var(--g-brand)' ),
	2 => array( 'Their research paper support saved my thesis timeline. The methodology feedback was sharp and the formatting was flawless. Genuinely worth it.', 'Sarah Ahmed', 'PhD Candidate · UK', 'SA', 'var(--g-pink)' ),
	3 => array( 'The Laravel SaaS kit cut roughly six weeks off our roadmap. Structure, tests, and deployment docs were all enterprise-grade.', 'Michael Roberts', 'CTO · TechStartup Inc.', 'MR', 'var(--g-mint)' ),
	4 => array( 'They translated our legal documents into three languages with perfect formatting. Fast, accurate and priced fairly — we\'ve used them four times now.', 'Laura Peterson', 'Business Owner · Germany', 'LP', 'var(--g-sky)' ),
	5 => array( 'The Elementor kit is beautiful and, more importantly, easy to customise. I\'ve reused it across five client sites already.', 'Alex Kim', 'Freelance Designer · Canada', 'AK', 'var(--g-amber);color:#4A3200' ),
	6 => array( 'They built our store from scratch in three weeks. Fast, clean, and they actually explained the decisions instead of just handing over files.', 'Raj Nandani', 'Entrepreneur · India', 'RN', 'linear-gradient(135deg,#6C63F1,#EC4899)' ),
);
?>
<section class="sec" id="reviews">
	<div class="wrap">
		<div class="sec-head rv">
			<?php if ( $eyebrow ) : ?><span class="eyebrow"><i class="fa-solid fa-comment-dots"></i> <?php echo esc_html( $eyebrow ); ?></span><?php endif; ?>
			<h2><?php echo wp_kses_post( $title ); ?></h2>
			<?php if ( $sub ) : ?><p><?php echo esc_html( $sub ); ?></p><?php endif; ?>
		</div>

		<div class="tcarousel rv">
			<div class="trail" id="trail" tabindex="0" aria-label="<?php esc_attr_e( 'Customer testimonials, scrollable', 'digistore' ); ?>">
				<?php foreach ( $fb as $i => $t ) :
					$quote = get_theme_mod( "digistore_testi{$i}_quote", $t[0] );
					$name  = get_theme_mod( "digistore_testi{$i}_name", $t[1] );
					$role  = get_theme_mod( "digistore_testi{$i}_role", $t[2] );
					if ( '' === $quote && '' === $name ) {
						continue;
					}
					// Initials without requiring mbstring.
					$initials = $t[3];
					if ( '' !== trim( (string) $name ) ) {
						$parts = preg_split( '/\s+/u', trim( (string) $name ), 2 );
						$ini   = '';
						foreach ( (array) $parts as $w ) {
							$ini .= function_exists( 'mb_substr' ) ? mb_substr( $w, 0, 1, 'UTF-8' ) : substr( $w, 0, 1 );
						}
						if ( '' !== $ini ) {
							$initials = strtoupper( $ini );
						}
					}
					?>
					<article class="card tcard">
						<div class="tcard__top">
							<span class="stars">★★★★★</span>
							<i class="fa-solid fa-quote-right tcard__q"></i>
						</div>
						<p>"<?php echo esc_html( trim( $quote, '"“”' ) ); ?>"</p>
						<div class="tcard__who">
							<span class="av" style="background:<?php echo esc_attr( $t[4] ); ?>"><?php echo esc_html( $initials ); ?></span>
							<div>
								<h4><?php echo esc_html( $name ); ?></h4>
								<span><?php echo esc_html( $role ); ?></span>
							</div>
						</div>
					</article>
				<?php endforeach; ?>
			</div>

			<div class="tnav">
				<button type="button" class="icon-btn" id="tPrev" aria-label="<?php esc_attr_e( 'Previous reviews', 'digistore' ); ?>"><i class="fa-solid fa-arrow-left"></i></button>
				<button type="button" class="icon-btn" id="tNext" aria-label="<?php esc_attr_e( 'Next reviews', 'digistore' ); ?>"><i class="fa-solid fa-arrow-right"></i></button>
			</div>
		</div>
	</div>
</section>
