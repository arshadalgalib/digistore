<?php
/**
 * Template part: Technologies Marquee Ticker — fully customizable + clickable.
 *
 * @package DigiStore
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$title     = get_theme_mod( 'digistore_marquee_title', 'Built with technologies you already trust' );
$icons_raw = get_theme_mod( 'digistore_marquee_icons', 'fa-wordpress, fa-laravel, fa-php, fa-elementor, fa-react, fa-vuejs, fa-bootstrap, fa-js, fa-html5, fa-css3-alt, fa-node-js, fa-figma' );
$urls_raw  = get_theme_mod( 'digistore_marquee_urls', '' );

$icons = array_filter( array_map( 'trim', explode( ',', (string) $icons_raw ) ) );
$urls  = array_map( 'trim', explode( ',', (string) $urls_raw ) );
?>
<section class="marq" aria-label="<?php echo esc_attr( $title ); ?>">
	<?php if ( ! empty( $title ) ) : ?>
		<p class="marq__t"><?php echo esc_html( $title ); ?></p>
	<?php endif; ?>
	<div class="marq__mask">
		<div class="marq__track" id="marq">
			<?php foreach ( $icons as $idx => $icon ) :
				$raw = trim( (string) $icon );
				// Accept "fa-wordpress", "fa-brands fa-wordpress", "wordpress".
				if ( false !== strpos( $raw, ' ' ) ) {
					$cls = $raw; // Full class list supplied — use as-is.
				} elseif ( 0 === strpos( $raw, 'fa-' ) ) {
					$cls = ( 'fa-language' === $raw ? 'fa-solid ' : 'fa-brands ' ) . $raw;
				} else {
					$name = 'fa-' . ltrim( $raw, '-' );
					$cls  = ( 'fa-language' === $name ? 'fa-solid ' : 'fa-brands ' ) . $name;
				}
				$url = isset( $urls[ $idx ] ) ? trim( $urls[ $idx ] ) : '';
				?>
				<?php if ( '' !== $url ) : ?>
					<a href="<?php echo esc_url( digistore_resolve_url( $url, '#' ) ); ?>" aria-label="<?php echo esc_attr( $icon ); ?>"><i class="<?php echo esc_attr( $cls ); ?>"></i></a>
				<?php else : ?>
					<i class="<?php echo esc_attr( $cls ); ?>"></i>
				<?php endif; ?>
			<?php endforeach; ?>
		</div>
	</div>
</section>
