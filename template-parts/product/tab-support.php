<?php
/**
 * Template part: Product support block.
 *
 * @package DigiStore
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$post_id = get_the_ID();
if ( ! digistore_ppo_visible( 'support', $post_id ) ) {
	return;
}
$text = digistore_ppo( 'support_text', __( 'Item support is provided by the author for 6 months from the date of purchase and includes:', 'digistore' ), $post_id );
$bullets = array_filter( array_map( 'trim', preg_split( '/\r?\n/', (string) digistore_ppo( 'support_bullets', "Answering questions about features and functionality\nHelp with reported bugs and defects\nAssistance with included third-party assets\nCompatibility updates with new releases", $post_id ) ) ) );
$note = digistore_ppo( 'support_note', __( 'Item support does not include customization or installation — but we are happy to quote those separately.', 'digistore' ), $post_id );
$contact = digistore_ppo( 'support_url', function_exists( 'digistore_contact_url' ) ? digistore_contact_url( array( 'product' => $post_id, 'subject' => 'support' ) ) : home_url( '/#contact' ), $post_id );
$ticket_url = function_exists( 'dsp_product_url' ) ? dsp_product_url( $post_id ) : $contact;
$docs = digistore_ppo( 'docs_url', '', $post_id );
$title = get_theme_mod( 'digistore_sp_support_title', __( 'Item support', 'digistore' ) );
?>
<section class="block rv" id="support">
	<?php if ( $title ) : ?><div class="block__h"><i class="fa-solid fa-headset"></i><h2><?php echo esc_html( $title ); ?></h2></div><?php endif; ?>
	<div class="prose">
		<?php if ( $text ) : ?><p><?php echo wp_kses_post( $text ); ?></p><?php endif; ?>
		<?php if ( ! empty( $bullets ) ) : ?>
		<ul class="tick">
			<?php foreach ( $bullets as $b ) : ?><li><i class="fa-solid fa-check"></i> <span><?php echo esc_html( $b ); ?></span></li><?php endforeach; ?>
		</ul>
		<?php endif; ?>
		<?php if ( $note ) : ?><p class="muted" style="font-size:.88rem"><i class="fa-solid fa-circle-info"></i> <?php echo wp_kses_post( $note ); ?></p><?php endif; ?>
	</div>
	<div style="display:flex;gap:12px;flex-wrap:wrap;margin-top:22px">
		<?php if ( $ticket_url ) : ?><a href="<?php echo esc_url( $ticket_url ); ?>" class="btn btn--brand"><i class="fa-solid fa-life-ring"></i> <?php esc_html_e( 'Create support ticket', 'digistore' ); ?></a><?php endif; ?>
		<?php if ( $contact ) : ?><a href="<?php echo esc_url( $contact ); ?>" class="btn btn--ghost"><i class="fa-solid fa-paper-plane"></i> <?php esc_html_e( 'Contact the author', 'digistore' ); ?></a><?php endif; ?>
		<?php if ( $docs ) : ?><a href="<?php echo esc_url( $docs ); ?>" class="btn btn--ghost" target="_blank" rel="noopener"><i class="fa-solid fa-book"></i> <?php esc_html_e( 'Read documentation', 'digistore' ); ?></a><?php endif; ?>
	</div>
</section>
