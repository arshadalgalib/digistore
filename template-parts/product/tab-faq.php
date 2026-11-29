<?php
/**
 * Template part: Product FAQ accordion.
 *
 * @package DigiStore
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$post_id = get_the_ID();
if ( ! digistore_ppo_visible( 'faq', $post_id ) ) {
	return;
}
$faqs = digistore_ppo( 'faq', array(), $post_id );
if ( empty( $faqs ) ) {
	$faqs = array(
		array( 'q' => __( "What does each product include?", 'digistore' ), 'a' => __( 'Every product includes the complete source files, documentation and lifetime updates. Support is included for 6 months and can be extended to 12 months at checkout.', 'digistore' ) ),
		array( 'q' => __( 'How long do I receive updates and support?', 'digistore' ), 'a' => __( 'Updates are free for life from your dashboard. Support is included for 6 months and can be extended to 12 months at checkout.', 'digistore' ) ),
		array( 'q' => __( 'What is your refund policy?', 'digistore' ), 'a' => __( '30-day money-back guarantee if the item is broken, misdescribed or missing files.', 'digistore' ) ),
	);
}
$title = get_theme_mod( 'digistore_sp_faq_title', __( 'Frequently asked questions', 'digistore' ) );
?>
<section class="block rv" id="faq">
	<?php if ( $title ) : ?><div class="block__h"><i class="fa-solid fa-circle-question"></i><h2><?php echo esc_html( $title ); ?></h2></div><?php endif; ?>
	<?php foreach ( $faqs as $f ) :
		if ( empty( $f['q'] ) ) {
			continue;
		}
		?>
		<div class="acc">
			<button type="button" class="acc__q" aria-expanded="false"><?php echo esc_html( $f['q'] ); ?> <i class="fa-solid fa-plus"></i></button>
			<div class="acc__a"><p><?php echo wp_kses_post( $f['a'] ); ?></p></div>
		</div>
	<?php endforeach; ?>
</section>
