<?php
/**
 * Template part: Contact page hero (breadcrumb + heading + channel cards).
 *
 * @package DigiStore
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! function_exists( 'digistore_contact_get' ) ) {
	return;
}
if ( ! digistore_contact_get( 'show_hero' ) ) {
	return;
}

$show_crumb   = digistore_contact_get( 'show_breadcrumb' );
$home_label   = sanitize_text_field( digistore_contact_get( 'crumb_home' ) );
$current      = sanitize_text_field( digistore_contact_get( 'crumb_current' ) );
$eyebrow      = sanitize_text_field( digistore_contact_get( 'hero_eyebrow' ) );
$title        = (string) digistore_contact_get( 'hero_title' ); // phpcs:ignore WordPress.Security.EscapeOutput -- sanitized by digistore_sanitize_html on save.
$sub          = (string) digistore_contact_get( 'hero_sub' );   // phpcs:ignore WordPress.Security.EscapeOutput -- sanitized by digistore_sanitize_html on save.
$show_channels = digistore_contact_get( 'show_channels' );
$channels      = $show_channels ? digistore_contact_channels() : array();

/* Which anchors exist on THIS page (keep them in-page, don't jump home). */
$show_form = digistore_contact_get( 'show_form' );
$show_faq  = digistore_contact_get( 'show_faq' );
$inpage    = array(
	'contactForm' => (bool) $show_form,
	'contact'     => (bool) $show_form,
	'faq'         => (bool) $show_faq,
);

$home_url = function_exists( 'digistore_contact_page_id' ) && digistore_contact_page_id()
	? get_permalink( digistore_contact_page_id() )
	: home_url( '/' );
?>
<section class="c-hero">
	<div class="wrap">
		<?php if ( $show_crumb ) : ?>
		<nav class="crumbs" aria-label="<?php esc_attr_e( 'Breadcrumb', 'digistore' ); ?>">
			<div class="crumbs__in">
				<ol>
					<li>
						<a href="<?php echo esc_url( home_url( '/' ) ); ?>"><i class="fa-solid fa-house" aria-hidden="true"></i> <?php echo esc_html( $home_label ); ?></a>
					</li>
					<li><i class="fa-solid fa-chevron-right sepi" aria-hidden="true"></i></li>
					<li aria-current="page"><?php echo esc_html( $current ); ?></li>
				</ol>
			</div>
		</nav>
		<?php endif; ?>

		<div class="c-hero__center rv">
			<?php if ( $eyebrow ) : ?>
			<span class="eyebrow"><i class="fa-solid fa-paper-plane" aria-hidden="true"></i> <?php echo esc_html( $eyebrow ); ?></span>
			<?php endif; ?>
			<h1><?php echo wp_kses_post( $title ); ?></h1>
			<?php if ( $sub ) : ?>
			<p class="lead"><?php echo wp_kses_post( $sub ); ?></p>
			<?php endif; ?>
		</div>

		<?php if ( $channels ) : ?>
		<div class="channels">
			<?php foreach ( $channels as $i => $ch ) :
				$raw  = (string) $ch['url'];
				$hash = ( '#' === substr( $raw, 0, 1 ) ) ? substr( $raw, 1 ) : '';
				if ( '' !== $hash && isset( $inpage[ $hash ] ) && $inpage[ $hash ] ) {
					$href = '#' . $hash; // Target lives on this page — stay in-page.
				} elseif ( '' !== $hash && isset( $inpage[ $hash ] ) && ! $inpage[ $hash ] ) {
					$href = $home_url . '#' . $hash; // Section hidden — link to the home page fallback.
				} else {
					$href = digistore_resolve_url( $raw, '#' );
				}
				?>
				<a class="ch rv" style="--d:<?php echo (int) $i; ?>" href="<?php echo esc_url( $href ); ?>"<?php echo ( 0 === strpos( $raw, 'http' ) && false !== strpos( $raw, home_url() ) ) ? '' : ''; // phpcs:ignore ?>
					<?php echo ( 0 === strpos( (string) $ch['url'], 'http' ) ) ? 'target="_blank" rel="noopener"' : ''; ?>>
					<span class="ch__ico" style="<?php echo esc_attr( digistore_contact_tone_style( $ch['tone'] ) ); ?>"><?php digistore_contact_icon( $ch['icon'] ); ?></span>
					<h2 class="ch__t"><?php echo esc_html( $ch['title'] ); ?></h2>
					<?php if ( $ch['desc'] ) : ?><p class="ch__d"><?php echo esc_html( $ch['desc'] ); ?></p><?php endif; ?>
					<span class="ch__link"><?php echo esc_html( $ch['link'] ); ?> <i class="fa-solid fa-arrow-right" aria-hidden="true"></i></span>
					<?php if ( $ch['avail'] ) : ?>
					<span class="ch__avail"><span class="dot" aria-hidden="true"></span> <?php echo esc_html( $ch['avail'] ); ?></span>
					<?php endif; ?>
				</a>
			<?php endforeach; ?>
		</div>
		<?php endif; ?>
	</div>
</section>
