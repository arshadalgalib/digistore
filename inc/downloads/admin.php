<?php
/**
 * DigiStore — Secure Downloads: product editor (versions + files)
 *
 * @package DigiStore
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'add_meta_boxes', function() {
	add_meta_box( 'dsd-versions', __( 'DigiStore — Download Versions', 'digistore' ), 'dsd_render_box', 'product', 'normal', 'high' );
} );

add_action( 'admin_enqueue_scripts', function( $hook ) {
	$screen = get_current_screen();
	if ( ! $screen || 'product' !== $screen->post_type ) {
		return;
	}
	wp_enqueue_media();
	wp_enqueue_script( 'dsd-admin', get_template_directory_uri() . '/inc/downloads/admin.js', array( 'jquery' ), DSD_VERSION, true );
} );

function dsd_render_box( $post ) {
	wp_nonce_field( 'dsd_save', 'dsd_nonce' );
	$versions = dsd_versions( $post->ID );
	if ( empty( $versions ) ) {
		$versions = array( array( 'version' => '', 'date' => gmdate( 'Y-m-d' ), 'notes' => '', 'files' => array() ) );
	}
	?>
	<div id="dsd-versions">
		<p class="description"><?php esc_html_e( 'Newest first. Files are served only through signed expiring links — never expose direct URLs. Adding a new version notifies owners.', 'digistore' ); ?></p>
		<?php foreach ( $versions as $vi => $ver ) : ?>
			<div class="dsd-ver" data-i="<?php echo esc_attr( $vi ); ?>" style="border:1px solid #dcdcde;border-radius:8px;padding:12px;margin-bottom:12px">
				<div style="display:flex;gap:8px;flex-wrap:wrap;margin-bottom:8px">
					<label><?php esc_html_e( 'Version', 'digistore' ); ?> <input type="text" name="dsd[<?php echo esc_attr( $vi ); ?>][version]" value="<?php echo esc_attr( $ver['version'] ); ?>" placeholder="1.0.0" required></label>
					<label><?php esc_html_e( 'Release date', 'digistore' ); ?> <input type="date" name="dsd[<?php echo esc_attr( $vi ); ?>][date]" value="<?php echo esc_attr( $ver['date'] ); ?>"></label>
					<button type="button" class="button dsd-ver-remove"><?php esc_html_e( 'Remove version', 'digistore' ); ?></button>
				</div>
				<label style="display:block;margin-bottom:8px"><?php esc_html_e( 'Release notes', 'digistore' ); ?><br><textarea name="dsd[<?php echo esc_attr( $vi ); ?>][notes]" rows="2" style="width:100%"><?php echo esc_textarea( $ver['notes'] ); ?></textarea></label>
				<div class="dsd-files">
					<?php foreach ( (array) $ver['files'] as $fi => $f ) : ?>
						<div class="dsd-file" style="display:flex;gap:8px;margin-bottom:6px">
							<input type="hidden" name="dsd[<?php echo esc_attr( $vi ); ?>][files][<?php echo esc_attr( $fi ); ?>][att]" value="<?php echo esc_attr( $f['att'] ); ?>" class="dsd-att-id">
							<input type="text" name="dsd[<?php echo esc_attr( $vi ); ?>][files][<?php echo esc_attr( $fi ); ?>][name]" value="<?php echo esc_attr( $f['name'] ); ?>" placeholder="<?php esc_attr_e( 'Display name', 'digistore' ); ?>" style="flex:1">
							<button type="button" class="button dsd-pick"><?php esc_html_e( 'Choose file', 'digistore' ); ?></button>
							<button type="button" class="button dsd-file-remove">×</button>
						</div>
					<?php endforeach; ?>
				</div>
				<button type="button" class="button dsd-file-add"><?php esc_html_e( '+ Add file', 'digistore' ); ?></button>
			</div>
		<?php endforeach; ?>
	</div>
	<button type="button" class="button button-primary" id="dsd-ver-add"><?php esc_html_e( '+ Add version', 'digistore' ); ?></button>
	<?php
}

add_action( 'save_post', function( $post_id ) {
	if ( ! isset( $_POST['dsd_nonce'] ) || ! wp_verify_nonce( wp_unslash( $_POST['dsd_nonce'] ), 'dsd_save' ) ) {
		return;
	}
	if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
		return;
	}
	if ( ! current_user_can( 'edit_post', $post_id ) || 'product' !== get_post_type( $post_id ) ) {
		return;
	}
	$raw = isset( $_POST['dsd'] ) && is_array( $_POST['dsd'] ) ? wp_unslash( $_POST['dsd'] ) : array();
	$old = dsd_versions( $post_id );
	$old_vers = array();
	foreach ( $old as $o ) {
		$normalized = digistore_validate_product_version( $o['version'] );
		if ( '' !== $normalized ) {
			$old_vers[ $normalized ] = true;
		}
	}
	$new = array();
	$seen_versions = array();
	foreach ( $raw as $row ) {
		if ( ! is_array( $row ) ) {
			continue;
		}
		$version = digistore_validate_product_version( $row['version'] ?? '' );
		if ( '' === $version ) {
			continue;
		}
		if ( isset( $seen_versions[ $version ] ) ) {
			continue;
		}
		$seen_versions[ $version ] = true;
		$date = preg_match( '/^\d{4}-\d{2}-\d{2}$/', (string) ( $row['date'] ?? '' ) ) ? sanitize_text_field( $row['date'] ) : gmdate( 'Y-m-d' );
		$files = array();
		foreach ( (array) ( $row['files'] ?? array() ) as $f ) {
			$att = absint( $f['att'] ?? 0 );
			if ( ! $att || 'attachment' !== get_post_type( $att ) ) {
				continue;
			}
			$files[] = array( 'att' => $att, 'name' => sanitize_text_field( $f['name'] ?? '' ) );
		}
		$new[] = array( 'version' => $version, 'date' => $date, 'notes' => sanitize_textarea_field( $row['notes'] ?? '' ), 'files' => $files );
	}
	update_post_meta( $post_id, '_dsd_versions', $new );
	if ( function_exists( 'digistore_sync_canonical_product_version' ) ) {
		digistore_sync_canonical_product_version( $post_id );
	}

	// New version added → run compatibility event; unified release notification owns customer delivery.
	$added = array();
	foreach ( $new as $n ) {
		if ( ! isset( $old_vers[ $n['version'] ] ) ) {
			$added[] = $n['version'];
		}
	}
	if ( $added && 'publish' === get_post_status( $post_id ) ) {
		foreach ( $added as $v ) {
			do_action( 'dsd_version_added', $post_id, $v );
		}
	}
}, 20 );
