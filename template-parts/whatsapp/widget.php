<?php
/**
 * Template part: Floating WhatsApp customer-support widget.
 * Server-rendered wa.me deep link with page/product context.
 * Visibility is decided by digistore_wa_should_show() before including.
 *
 * @package DigiStore
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$context   = digistore_wa_context();
$message   = digistore_wa_message( $context );
$wa_url    = digistore_wa_url( $message );
if ( '' === $wa_url ) {
	return;
}

$agent    = digistore_wa_get( 'agent_name' );
$status   = digistore_wa_get( 'status_text' );
$welcome  = digistore_wa_get( 'welcome_text' );
$cta      = digistore_wa_get( 'cta_text' );
$start    = digistore_wa_get( 'start_text' );
$showcard = (bool) digistore_wa_get( 'show_card' );
$teaser   = $showcard && (bool) digistore_wa_get( 'teaser' ) && '' !== trim( (string) $welcome );
$badge    = (bool) digistore_wa_get( 'badge' );
$badge_tx = trim( (string) digistore_wa_get( 'badge_text' ) );
$auto     = absint( digistore_wa_get( 'auto_open' ) );
$pos      = digistore_wa_get( 'position' );
$pos_cls  = ( 'bottom-left' === $pos ) ? 'wa-pos-left' : 'wa-pos-right';

// Short context line shown inside the card (never exposes internals).
$context_line = '';
if ( 'product' === $context && function_exists( 'wc_get_product' ) ) {
	$product = wc_get_product( get_queried_object_id() );
	if ( $product ) {
		$context_line = sprintf(
			/* translators: 1: product name, 2: product price. */
			__( 'You are viewing: %1$s · %2$s', 'digistore' ),
			$product->get_name(),
			digistore_wa_plain_text( wc_price( $product->get_price() ) )
		);
	}
} elseif ( 'cart' === $context && function_exists( 'WC' ) && WC()->cart ) {
	$context_line = sprintf(
		/* translators: 1: item count, 2: cart total. */
		__( 'Your cart: %1$s items · %2$s', 'digistore' ),
		WC()->cart->get_cart_contents_count(),
		digistore_wa_plain_text( WC()->cart->get_cart_total() )
	);
}
?>
<div class="wa-widget <?php echo esc_attr( $pos_cls ); ?>" id="waWidget" data-auto-open="<?php echo esc_attr( $auto ); ?>">
	<?php if ( $teaser ) : ?>
		<button type="button" class="wa-teaser" id="waTeaser" data-wa-open>
			<span><?php echo esc_html( $welcome ); ?></span>
		</button>
	<?php endif; ?>

	<?php if ( $showcard ) : ?>
		<div class="wa-card" id="waCard" role="dialog" aria-modal="false" aria-label="<?php echo esc_attr( $agent ); ?>" hidden>
			<div class="wa-card__hd">
				<span class="wa-avatar" aria-hidden="true">
					<i class="fa-brands fa-whatsapp"></i>
					<span class="wa-dot"></span>
				</span>
				<span class="wa-id">
					<strong><?php echo esc_html( $agent ); ?></strong>
					<?php if ( '' !== trim( (string) $status ) ) : ?>
						<small><?php echo esc_html( $status ); ?></small>
					<?php endif; ?>
				</span>
				<button type="button" class="wa-x" id="waClose" aria-label="<?php esc_attr_e( 'Close WhatsApp chat panel', 'digistore' ); ?>">
					<i class="fa-solid fa-xmark" aria-hidden="true"></i>
				</button>
			</div>
			<div class="wa-card__bd">
				<?php if ( '' !== trim( (string) $welcome ) ) : ?>
					<p class="wa-hello"><?php echo esc_html( $welcome ); ?></p>
				<?php endif; ?>
				<?php if ( '' !== $context_line ) : ?>
					<p class="wa-context"><?php echo esc_html( $context_line ); ?></p>
				<?php endif; ?>
				<a class="wa-cta" href="<?php echo esc_url( $wa_url ); ?>" target="_blank" rel="noopener">
					<i class="fa-brands fa-whatsapp" aria-hidden="true"></i>
					<span><?php echo esc_html( $start ? $start : $cta ); ?></span>
				</a>
			</div>
		</div>
	<?php endif; ?>

	<?php if ( $showcard ) : ?>
		<button type="button" class="wa-btn" id="waBtn" aria-expanded="false" aria-controls="waCard" aria-label="<?php echo esc_attr( ( $cta ? $cta . ' — ' : '' ) . __( 'WhatsApp support', 'digistore' ) . ( ( $badge && '' !== $badge_tx ) ? ' (' . $badge_tx . ')' : '' ) ); ?>">
			<i class="fa-brands fa-whatsapp" aria-hidden="true"></i>
			<?php if ( $badge && '' !== $badge_tx ) : ?>
				<span class="wa-badge" aria-hidden="true"><?php echo esc_html( $badge_tx ); ?></span>
			<?php endif; ?>
		</button>
	<?php else : ?>
		<a class="wa-btn" id="waBtn" href="<?php echo esc_url( $wa_url ); ?>" target="_blank" rel="noopener" aria-label="<?php echo esc_attr( ( $cta ? $cta . ' — ' : '' ) . __( 'WhatsApp support', 'digistore' ) . ( ( $badge && '' !== $badge_tx ) ? ' (' . $badge_tx . ')' : '' ) ); ?>">
			<i class="fa-brands fa-whatsapp" aria-hidden="true"></i>
			<?php if ( $badge && '' !== $badge_tx ) : ?>
				<span class="wa-badge" aria-hidden="true"><?php echo esc_html( $badge_tx ); ?></span>
			<?php endif; ?>
		</a>
	<?php endif; ?>
</div>
