<?php
/**
 * Template part: Services Section — fully customizable + clickable.
 *
 * @package DigiStore
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$eyebrow  = get_theme_mod( 'digistore_svc_eyebrow', 'Services' );
$title    = get_theme_mod( 'digistore_svc_title', 'Need something <span class="grad">tailor-made</span>?' );
$sub      = get_theme_mod( 'digistore_svc_sub', 'Work directly with our developers, academic writers and certified translators.' );
$btn_text = get_theme_mod( 'digistore_svc_btn_text', 'Get quote' );
$badge2   = get_theme_mod( 'digistore_svc2_badge', 'Popular' );

$fallbacks = array(
	1 => array( 'Custom Website Development', 'From landing pages to complex web apps — designed, built and launched by a dedicated team.', '৳299', '#contact', "Responsive, mobile-first design\nSEO-ready structure & speed score 90+\nAdmin dashboard & payment gateway\n3 months free support after launch", 'fa-solid fa-code', 'var(--brand-50);color:var(--brand-600)' ),
	2 => array( 'Research Paper Support', 'Guidance for thesis, dissertations and journal papers — structure, sources, analysis and formatting.', '৳49', '#contact', "Topic refinement & research design\nLiterature review & citation support\nData analysis & methodology help\nAPA / MLA / Chicago · plagiarism report", 'fa-solid fa-graduation-cap', 'var(--pink-50);color:var(--pink-500)' ),
	3 => array( 'Document Translation', 'Human translation with native reviewers — legal, medical, academic and business documents.', '৳25', '#contact', "50+ language pairs supported\nCertified & notarised options\nOriginal formatting preserved\n24–48 hour standard turnaround", 'fa-solid fa-language', 'var(--mint-50);color:var(--mint-500)' ),
	4 => array( 'WordPress Customization & Care', 'Theme tweaks, custom plugins, malware cleanup, migration and ongoing maintenance.', '৳99', '#contact', "Theme & child-theme customization\nCustom plugin development\nSpeed optimization & Core Web Vitals\nSecurity hardening & backups", 'fa-solid fa-screwdriver-wrench', 'var(--sky-50);color:var(--sky-500)' ),
	5 => array( 'Technical & Business Documentation', 'Clear documentation, proposals, SOPs and user manuals written by domain specialists.', '৳39', '#contact', "API & product documentation\nBusiness proposals & pitch decks\nUser manuals & onboarding guides\nEditable source files delivered", 'fa-solid fa-file-lines', 'var(--amber-50);color:var(--amber-500)' ),
	6 => array( 'Bug Fixing & Script Setup', 'Bought a script anywhere? We install, configure and fix it on your server — fast.', '৳19', '#contact', "Installation & server configuration\nLaravel / PHP error debugging\nDatabase & domain migration\nSame-day emergency option", 'fa-solid fa-bug-slash', 'var(--brand-50);color:var(--brand-600)' ),
);
?>
<section class="sec" id="services">
	<div class="wrap">
		<div class="sec-head rv">
			<?php if ( $eyebrow ) : ?><span class="eyebrow"><i class="fa-solid fa-hand-holding-heart"></i> <?php echo esc_html( $eyebrow ); ?></span><?php endif; ?>
			<h2><?php echo wp_kses_post( $title ); ?></h2>
			<?php if ( $sub ) : ?><p><?php echo esc_html( $sub ); ?></p><?php endif; ?>
		</div>

		<div class="svc-grid">
			<?php foreach ( $fallbacks as $i => $fb ) :
				$st    = get_theme_mod( "digistore_svc{$i}_title", $fb[0] );
				$sd    = get_theme_mod( "digistore_svc{$i}_desc", $fb[1] );
				$price = get_theme_mod( "digistore_svc{$i}_price", $fb[2] );
				$url   = get_theme_mod( "digistore_svc{$i}_url", $fb[3] );
				$feats = get_theme_mod( "digistore_svc{$i}_features", $fb[4] );
				if ( '' === $st && '' === $sd ) {
					continue;
				}
				$lines = array_filter( array_map( 'trim', explode( "\n", (string) $feats ) ) );
				?>
				<article class="card svc rv" style="--d:<?php echo esc_attr( $i - 1 ); ?>">
					<?php if ( 2 === $i && '' !== $badge2 ) : ?><span class="ribbon"><?php echo esc_html( $badge2 ); ?></span><?php endif; ?>
					<span class="svc__ico" style="background:<?php echo esc_attr( $fb[6] ); ?>"><i class="<?php echo esc_attr( $fb[5] ); ?>"></i></span>
					<h3><?php echo esc_html( $st ); ?></h3>
					<p><?php echo esc_html( $sd ); ?></p>
					<?php if ( ! empty( $lines ) ) : ?>
					<ul class="svc__list">
						<?php foreach ( $lines as $line ) : ?>
							<li><i class="fa-solid fa-check"></i> <?php echo esc_html( $line ); ?></li>
						<?php endforeach; ?>
					</ul>
					<?php endif; ?>
					<div class="svc__ft">
						<?php if ( '' !== $price ) : ?><div class="svc__price"><small><?php esc_html_e( 'Starting at', 'digistore' ); ?></small><b><?php echo esc_html( $price ); ?></b></div><?php endif; ?>
						<a href="<?php echo esc_url( digistore_resolve_url( $url, home_url( '/#contact' ) ) ); ?>" class="btn btn--brand btn--sm"><?php echo esc_html( $btn_text ); ?></a>
					</div>
				</article>
			<?php endforeach; ?>
		</div>
	</div>
</section>
