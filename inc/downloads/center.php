<?php
/**
 * DigiStore — Secure Downloads: account Downloads Center
 *
 * @package DigiStore
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function dsd_center_url() {
	$base = function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'myaccount' ) : home_url( '/my-account/' );
	return add_query_arg( array( 'acc' => 'downloads' ), $base );
}

function dsd_center( $user_id ) {
	$user_id = absint( $user_id );
	if ( ! $user_id ) {
		echo '<p>' . esc_html__( 'Please log in.', 'digistore' ) . '</p>';
		return;
	}
	$owned = dsd_owned_products( $user_id );
	if ( empty( $owned ) ) {
		echo '<div class="feed"><div class="feed__empty"><div class="feed__txt"><h5>' . esc_html__( 'No downloads yet', 'digistore' ) . '</h5><span>' . esc_html__( 'Your purchased files will appear here.', 'digistore' ) . '</span></div></div></div>';
		return;
	}
	$browse = get_post_type_archive_link( 'product' ) ?: home_url( '/#products' );
	echo '<div class="dsd-grid">';
	foreach ( $owned as $pid => $order_id ) {
		if ( 'product' !== get_post_type( $pid ) ) {
			continue;
		}
		$product = function_exists( 'wc_get_product' ) ? wc_get_product( $pid ) : null;
		$title   = get_the_title( $pid );
		$img     = get_the_post_thumbnail_url( $pid, 'medium' );
		$latest  = dsd_latest( $pid );
		$all     = dsd_versions( $pid );
		$hist    = dsd_history( $user_id, $pid, 5 );
		$last_dl = $hist ? $hist[0]['version'] : '';
		$has_new = $latest && '' !== $last_dl && version_compare( $latest['version'], $last_dl, '>' );
		$health  = function_exists( 'dsh_get' ) ? dsh_get( $pid ) : array();
		$docs    = $health['docs_url'] ?? '';
		?>
		<div class="dsd-card">
			<div class="dsd-top">
				<?php if ( $img ) : ?><img src="<?php echo esc_url( $img ); ?>" alt="" loading="lazy"><?php endif; ?>
				<div>
					<h4><a href="<?php echo esc_url( get_permalink( $pid ) ); ?>"><?php echo esc_html( $title ); ?></a></h4>
					<div class="meta">
						<?php if ( $latest ) : ?><span><?php esc_html_e( 'Latest:', 'digistore' ); ?> <b>v<?php echo esc_html( $latest['version'] ); ?></b></span><?php endif; ?>
						<?php if ( '' !== $last_dl ) : ?><span><?php esc_html_e( 'Downloaded:', 'digistore' ); ?> <b>v<?php echo esc_html( $last_dl ); ?></b></span><?php endif; ?>
						<?php if ( $has_new ) : ?><span class="stat-pill pending"><?php esc_html_e( 'Update available', 'digistore' ); ?></span><?php endif; ?>
						<span><?php echo esc_html( sprintf( _n( '%d download', '%d downloads', dsd_download_count( $user_id, $pid ), 'digistore' ), dsd_download_count( $user_id, $pid ) ) ); ?></span>
					</div>
				</div>
			</div>
			<?php if ( $latest && $latest['files'] ) : ?>
				<div class="dsd-files">
					<?php foreach ( $latest['files'] as $f ) : ?>
						<a class="btn btn--brand btn--sm" href="<?php echo esc_url( dsd_url( $f['att'], $pid, $latest['version'] ) ); ?>"><i class="fa-solid fa-download"></i> <?php echo esc_html( $f['name'] ); ?> <small>v<?php echo esc_html( $latest['version'] ); ?></small></a>
					<?php endforeach; ?>
				</div>
			<?php elseif ( $product ) : ?>
				<p class="dsd-note"><?php esc_html_e( 'No managed files for this product yet — use the links below.', 'digistore' ); ?></p>
			<?php endif; ?>
			<div class="dsd-links">
				<?php if ( $docs ) : ?><a class="btn btn--ghost btn--xs" href="<?php echo esc_url( $docs ); ?>"><i class="fa-solid fa-book"></i> <?php esc_html_e( 'Docs', 'digistore' ); ?></a><?php endif; ?>
				<?php if ( ! empty( $health['changelog_url'] ) ) : ?><a class="btn btn--ghost btn--xs" href="<?php echo esc_url( $health['changelog_url'] ); ?>"><i class="fa-solid fa-clock-rotate-left"></i> <?php esc_html_e( 'Changelog', 'digistore' ); ?></a><?php endif; ?>
				<?php if ( count( $all ) > 1 ) : ?><button type="button" class="btn btn--ghost btn--xs dsd-prev-toggle"><?php esc_html_e( 'Previous versions', 'digistore' ); ?></button><?php endif; ?>
				<?php if ( $hist ) : ?><button type="button" class="btn btn--ghost btn--xs dsd-hist-toggle"><?php esc_html_e( 'History', 'digistore' ); ?></button><?php endif; ?>
			</div>
			<?php if ( count( $all ) > 1 ) : ?>
				<div class="dsd-prev" hidden>
					<?php foreach ( array_slice( $all, 1, 5 ) as $old ) : ?>
						<div class="dsd-prev-row"><b>v<?php echo esc_html( $old['version'] ); ?></b><span><?php echo esc_html( $old['date'] ); ?></span>
							<?php foreach ( $old['files'] as $f ) : ?><a href="<?php echo esc_url( dsd_url( $f['att'], $pid, $old['version'] ) ); ?>"><?php echo esc_html( $f['name'] ); ?></a><?php endforeach; ?>
							<?php if ( $old['notes'] ) : ?><small><?php echo esc_html( wp_trim_words( $old['notes'], 20 ) ); ?></small><?php endif; ?>
						</div>
					<?php endforeach; ?>
				</div>
			<?php endif; ?>
			<?php if ( $hist ) : ?>
				<div class="dsd-hist" hidden>
					<?php foreach ( $hist as $h ) : ?>
						<div class="dsd-hist-row"><span>v<?php echo esc_html( $h['version'] ); ?></span><span><?php echo esc_html( mysql2date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $h['created_at'] ) ); ?></span></div>
					<?php endforeach; ?>
				</div>
			<?php endif; ?>
		</div>
		<?php
	}
	echo '</div>';
	?>
	<script>
	document.querySelectorAll('.dsd-prev-toggle').forEach(function(b){b.addEventListener('click',function(){var p=b.closest('.dsd-card').querySelector('.dsd-prev');if(p)p.hidden=!p.hidden;});});
	document.querySelectorAll('.dsd-hist-toggle').forEach(function(b){b.addEventListener('click',function(){var p=b.closest('.dsd-card').querySelector('.dsd-hist');if(p)p.hidden=!p.hidden;});});
	</script>
	<?php
}
