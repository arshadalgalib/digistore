<?php
/**
 * Template part: Contact information sidebar (offices / hours / social / promo).
 *
 * @package DigiStore
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! function_exists( 'digistore_contact_offices' ) ) {
	return;
}

$offices = digistore_contact_offices();
$hours   = digistore_contact_hours();
$socials = digistore_contact_socials();
$promo   = digistore_contact_get( 'promo_show' );

if ( ! $offices && ! $hours && ! $socials && ! $promo ) {
	return;
}

/**
 * Render an icon chip: Font Awesome class or emoji, with the office tone.
 */
$chip = static function ( $icon, $tone ) {
	$icon  = trim( (string) $icon );
	$style = esc_attr( digistore_contact_tone_style( $tone ) );
	if ( '' === $icon ) {
		$icon = 'fa-solid fa-circle';
	}
	if ( false !== strpos( $icon, 'fa-' ) ) {
		echo '<i class="iico ' . esc_attr( $icon ) . '" style="' . $style . '" aria-hidden="true"></i>';
	} else {
		echo '<span class="iico c-emoji" style="' . $style . '" aria-hidden="true">' . esc_html( $icon ) . '</span>';
	}
};
?>
<aside class="info-rail">
	<?php if ( $offices ) : ?>
	<div class="info-card rv" style="--d:0">
		<h3 class="info-card__t">
			<i class="<?php echo esc_attr( digistore_sanitize_icon( digistore_contact_get( 'offices_icon' ) ) ?: 'fa-solid fa-location-dot' ); ?>" aria-hidden="true"></i>
			<?php echo esc_html( digistore_contact_get( 'offices_title' ) ); ?>
		</h3>
		<?php foreach ( $offices as $office ) : ?>
		<div class="info-row">
			<?php $chip( $office['icon'], $office['tone'] ); ?>
			<div>
				<h4 class="info-row__t"><?php echo esc_html( $office['name'] ); ?></h4>
				<p><?php echo nl2br( esc_html( $office['addr'] ) ); ?></p>
			</div>
		</div>
		<?php endforeach; ?>
	</div>
	<?php endif; ?>

	<?php if ( $hours ) : ?>
	<div class="info-card rv" style="--d:1">
		<h3 class="info-card__t">
			<i class="<?php echo esc_attr( digistore_sanitize_icon( digistore_contact_get( 'hours_icon' ) ) ?: 'fa-solid fa-clock' ); ?>" aria-hidden="true"></i>
			<?php echo esc_html( digistore_contact_get( 'hours_title' ) ); ?>
		</h3>
		<div class="hours">
			<?php foreach ( $hours as $row ) : ?>
			<div class="hrow">
				<span><?php echo esc_html( $row['label'] ); ?></span>
				<span<?php echo $row['live'] ? ' class="live"' : ''; ?>><?php echo esc_html( $row['value'] ); ?></span>
			</div>
			<?php endforeach; ?>
		</div>
	</div>
	<?php endif; ?>

	<?php if ( $socials ) : ?>
	<div class="info-card rv" style="--d:2">
		<h3 class="info-card__t">
			<i class="<?php echo esc_attr( digistore_sanitize_icon( digistore_contact_get( 'social_icon' ) ) ?: 'fa-solid fa-share-nodes' ); ?>" aria-hidden="true"></i>
			<?php echo esc_html( digistore_contact_get( 'social_title' ) ); ?>
		</h3>
		<div class="soc">
			<?php foreach ( $socials as $s ) : ?>
			<a href="<?php echo esc_url( $s['url'] ); ?>" target="_blank" rel="noopener" aria-label="<?php echo esc_attr( $s['label'] ); ?>"><i class="<?php echo esc_attr( $s['icon'] ); ?>" aria-hidden="true"></i></a>
			<?php endforeach; ?>
		</div>
	</div>
	<?php endif; ?>

	<?php if ( $promo && ( digistore_contact_get( 'promo_text' ) || digistore_contact_get( 'promo_btn' ) ) ) : ?>
	<div class="info-card promo-card rv" style="--d:3">
		<h3 class="info-card__t">
			<i class="<?php echo esc_attr( digistore_sanitize_icon( digistore_contact_get( 'promo_icon' ) ) ?: 'fa-solid fa-headset' ); ?>" aria-hidden="true"></i>
			<?php echo esc_html( digistore_contact_get( 'promo_title' ) ); ?>
		</h3>
		<p><?php echo esc_html( digistore_contact_get( 'promo_text' ) ); ?></p>
		<?php if ( digistore_contact_get( 'promo_btn' ) ) : ?>
		<a href="<?php echo esc_url( digistore_resolve_url( digistore_contact_get( 'promo_url' ), home_url( '/#pricing' ) ) ); ?>" class="btn btn--white btn--sm btn--block" style="position:relative"><?php echo esc_html( digistore_contact_get( 'promo_btn' ) ); ?></a>
		<?php endif; ?>
	</div>
	<?php endif; ?>
</aside>
