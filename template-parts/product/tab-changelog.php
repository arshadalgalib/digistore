<?php
/**
 * Template part: Product changelog timeline.
 *
 * @package DigiStore
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$post_id = get_the_ID();
if ( ! digistore_ppo_visible( 'changelog', $post_id ) ) {
	return;
}
$logs = digistore_ppo( 'changelog', array(), $post_id );
if ( empty( $logs ) ) {
	return;
}
$title = get_theme_mod( 'digistore_sp_changelog_title', __( 'Changelog', 'digistore' ) );
?>
<section class="block rv" id="changelog">
	<?php if ( $title ) : ?><div class="block__h"><i class="fa-solid fa-code-branch"></i><h2><?php echo esc_html( $title ); ?></h2></div><?php endif; ?>
	<div class="clog">
		<?php foreach ( $logs as $i => $log ) :
			if ( empty( $log['version'] ) ) {
				continue;
			}
			$items = array_filter( array_map( 'trim', preg_split( '/\r?\n/', isset( $log['items'] ) ? $log['items'] : '' ) ) );
			?>
			<div class="clog__i<?php echo 0 === $i ? ' latest' : ''; ?>">
				<div class="clog__hd">
					<b><?php echo esc_html( sprintf( __( 'Version %s', 'digistore' ), $log['version'] ) ); ?></b>
					<?php if ( ! empty( $log['date'] ) ) : ?><time><?php echo esc_html( $log['date'] ); ?></time><?php endif; ?>
					<?php if ( ! empty( $log['badge'] ) ) : ?><span class="tag-new"><?php echo esc_html( $log['badge'] ); ?></span><?php endif; ?>
				</div>
				<?php if ( ! empty( $items ) ) : ?>
				<ul>
					<?php foreach ( $items as $it ) : ?><li><i class="fa-solid fa-circle"></i> <?php echo esc_html( $it ); ?></li><?php endforeach; ?>
				</ul>
				<?php endif; ?>
			</div>
		<?php endforeach; ?>
	</div>
</section>
