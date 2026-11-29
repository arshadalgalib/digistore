<?php
/**
 * Template part: Top Announcement Bar — fully customizable + clickable.
 *
 * @package DigiStore
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! get_theme_mod( 'digistore_announce_enable', true ) ) {
	return;
}

$badge = get_theme_mod( 'digistore_announce_badge', 'NEW' );
$text  = get_theme_mod( 'digistore_announce_text', 'Mega Bundle Sale — Save up to 45% on all themes, scripts & templates. Code: DIGI45' );
$url   = get_theme_mod( 'digistore_announce_url', '' );

$inner = '';
if ( ! empty( $badge ) ) {
	$inner .= '<span class="chip">' . esc_html( $badge ) . '</span>';
}
$inner .= '<span>' . wp_kses_post( $text ) . '</span>';
?>
<div class="announce" id="announce">
	<div class="announce__in">
		<?php if ( '' !== $url ) : ?>
			<a href="<?php echo esc_url( digistore_resolve_url( $url, '#' ) ); ?>" style="color:inherit;text-decoration:none;display:flex;align-items:center;gap:10px;flex:1;justify-content:center"><?php echo $inner; // phpcs:ignore ?></a>
		<?php else : ?>
			<?php echo $inner; // phpcs:ignore ?>
		<?php endif; ?>
		<button class="announce__x" id="announceX" aria-label="<?php esc_attr_e( 'Dismiss announcement', 'digistore' ); ?>">
			<i class="fa-solid fa-xmark"></i>
		</button>
	</div>
</div>
