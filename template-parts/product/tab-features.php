<?php
/**
 * Template part: Product features grid.
 *
 * @package DigiStore
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$post_id = get_the_ID();
if ( ! digistore_ppo_visible( 'features', $post_id ) ) {
	return;
}
$features = digistore_ppo( 'features', array(), $post_id );
if ( empty( $features ) ) {
	return; // Hide empty section automatically.
}
$title = get_theme_mod( 'digistore_sp_features_title', __( 'Key features', 'digistore' ) );
$bg = array( 'var(--brand-50);color:var(--brand-600)', 'var(--mint-50);color:var(--mint-500)', 'var(--pink-50);color:var(--pink-500)', 'var(--sky-50);color:var(--sky-500)', 'var(--amber-50);color:var(--amber-500)' );
?>
<section class="block rv" id="features">
	<?php if ( $title ) : ?><div class="block__h"><i class="fa-solid fa-star"></i><h2><?php echo esc_html( $title ); ?></h2></div><?php endif; ?>
	<div class="fgrid">
		<?php foreach ( $features as $i => $f ) :
			if ( empty( $f['title'] ) && empty( $f['desc'] ) ) {
				continue;
			}
			?>
			<div class="fbox">
				<i style="background:<?php echo esc_attr( $bg[ $i % count( $bg ) ] ); ?>" class="<?php echo esc_attr( ! empty( $f['icon'] ) ? $f['icon'] : 'fa-solid fa-star' ); ?>"></i>
				<?php if ( ! empty( $f['title'] ) ) : ?><h4><?php echo esc_html( $f['title'] ); ?></h4><?php endif; ?>
				<?php if ( ! empty( $f['desc'] ) ) : ?><p><?php echo esc_html( $f['desc'] ); ?></p><?php endif; ?>
			</div>
		<?php endforeach; ?>
	</div>
</section>
