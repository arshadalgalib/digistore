<?php
/**
 * Template part: Contact map section (embed + floating address card).
 *
 * @package DigiStore
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! function_exists( 'digistore_contact_get' ) ) {
	return;
}
if ( ! digistore_contact_get( 'show_map' ) ) {
	return;
}

$embed    = esc_url_raw( digistore_contact_get( 'map_embed' ) );
$eyebrow  = sanitize_text_field( digistore_contact_get( 'map_eyebrow' ) );
$title    = (string) digistore_contact_get( 'map_title' ); // phpcs:ignore WordPress.Security.EscapeOutput -- sanitized by digistore_sanitize_html on save.
$has_card = digistore_contact_get( 'map_card_show' )
	&& ( digistore_contact_get( 'map_card_title' ) || digistore_contact_get( 'map_card_addr' ) || digistore_contact_get( 'map_dir_btn' ) );

if ( '' === $embed && ! $has_card ) {
	return;
}
?>
<section class="sec sec--alt" id="findus">
	<div class="wrap">
		<?php if ( $eyebrow || $title ) : ?>
		<div class="sec-head rv">
			<?php if ( $eyebrow ) : ?><span class="eyebrow"><i class="fa-solid fa-map-location-dot" aria-hidden="true"></i> <?php echo esc_html( $eyebrow ); ?></span><?php endif; ?>
			<?php if ( $title ) : ?><h2><?php echo wp_kses_post( $title ); ?></h2><?php endif; ?>
		</div>
		<?php endif; ?>

		<div class="map-wrap rv<?php echo $embed ? '' : ' map-wrap--noembed'; ?>">
			<?php if ( $embed ) : ?>
			<iframe
				src="<?php echo esc_url( $embed ); ?>"
				title="<?php echo esc_attr( digistore_contact_get( 'map_card_title' ) ?: get_bloginfo( 'name' ) ); ?>"
				loading="lazy"
				referrerpolicy="no-referrer-when-downgrade"
				allowfullscreen></iframe>
			<?php endif; ?>

			<?php if ( $has_card ) : ?>
			<div class="map-card">
				<h3><i class="fa-solid fa-building" style="color:var(--brand-600);margin-right:6px" aria-hidden="true"></i> <?php echo esc_html( digistore_contact_get( 'map_card_title' ) ); ?></h3>
				<?php if ( digistore_contact_get( 'map_card_addr' ) ) : ?>
				<p><?php echo nl2br( esc_html( digistore_contact_get( 'map_card_addr' ) ) ); ?></p>
				<?php endif; ?>
				<?php if ( digistore_contact_get( 'map_dir_btn' ) && digistore_contact_get( 'map_dir_url' ) ) : ?>
				<a href="<?php echo esc_url( digistore_resolve_url( digistore_contact_get( 'map_dir_url' ), '#' ) ); ?>" target="_blank" rel="noopener" class="btn btn--brand btn--xs"><i class="fa-solid fa-directions" aria-hidden="true"></i> <?php echo esc_html( digistore_contact_get( 'map_dir_btn' ) ); ?></a>
				<?php endif; ?>
			</div>
			<?php endif; ?>
		</div>
	</div>
</section>
