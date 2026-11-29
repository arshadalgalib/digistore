<?php
/**
 * Template part: FAQ Accordion Section — fully customizable + clickable.
 *
 * @package DigiStore
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$eyebrow  = get_theme_mod( 'digistore_faq_eyebrow', 'FAQ' );
$title    = get_theme_mod( 'digistore_faq_title', 'Answers before <span class="grad">you ask</span>' );
$sub      = get_theme_mod( 'digistore_faq_sub', 'Can’t find what you’re looking for? Our team replies within a couple of hours, any day of the week.' );
$btn_text = get_theme_mod( 'digistore_faq_btn_text', 'Contact support' );
$btn_url  = get_theme_mod( 'digistore_faq_btn_url', '#contact' );

$fb = array(
	1 => array( 'What exactly do I get after purchase?', 'Instantly after checkout you receive the complete source files, full documentation and installation guide inside your dashboard. Every purchase also includes lifetime updates.' ),
	2 => array( 'Can I use the products on client projects?', 'Yes. The Professional and Enterprise plans cover commercial and client work. The Starter plan is limited to personal projects. You can upgrade at any time and only pay the difference.' ),
	3 => array( 'How does the custom website service work?', 'Send us your requirements and you’ll get a free written quote within 6 hours. After approval we work in milestones — design, build, review, launch — with a staging link you can check at every stage, plus 3 months of free post-launch support.' ),
	4 => array( 'Is the research paper support ethical?', 'We provide guidance, editing, formatting, literature-review assistance and methodology feedback — the kind of support a supervisor or writing centre offers. The final academic work always remains yours, and every deliverable includes an originality report.' ),
	5 => array( 'Which languages do you translate?', 'We cover 50+ languages including English, Spanish, French, German, Arabic, Chinese, Japanese, Hindi, Bengali, Portuguese and Russian. Certified and notarised translations are available for legal and immigration documents.' ),
	6 => array( 'What is your refund policy?', 'Digital products come with a 30-day money-back guarantee if the item is broken, misdescribed or doesn’t work as documented. For services, unused milestones are fully refundable at any point.' ),
);
?>
<section class="sec sec--alt" id="faq">
	<div class="wrap faq-wrap">
		<div class="faq-aside rv">
			<?php if ( $eyebrow ) : ?><span class="eyebrow"><i class="fa-solid fa-circle-question"></i> <?php echo esc_html( $eyebrow ); ?></span><?php endif; ?>
			<h2><?php echo wp_kses_post( $title ); ?></h2>
			<?php if ( $sub ) : ?><p><?php echo esc_html( $sub ); ?></p><?php endif; ?>
			<?php if ( $btn_text ) : ?>
				<a href="<?php echo esc_url( digistore_resolve_url( $btn_url, home_url( '/#contact' ) ) ); ?>" class="btn btn--brand">
					<i class="fa-solid fa-paper-plane"></i> <?php echo esc_html( $btn_text ); ?>
				</a>
			<?php endif; ?>
		</div>

		<div class="faq rv">
			<?php for ( $i = 1; $i <= 6; $i++ ) :
				$q = get_theme_mod( "digistore_faq{$i}_q", $fb[ $i ][0] );
				$a = get_theme_mod( "digistore_faq{$i}_a", $fb[ $i ][1] );
				if ( '' === $q && '' === $a ) {
					continue;
				}
				?>
				<div class="acc">
					<button type="button" class="acc__q" aria-expanded="false">
						<?php echo esc_html( $q ); ?> <i class="fa-solid fa-plus"></i>
					</button>
					<div class="acc__a">
						<p><?php echo esc_html( $a ); ?></p>
					</div>
				</div>
			<?php endfor; ?>
		</div>
	</div>
</section>
