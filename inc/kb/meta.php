<?php
/**
 * DigiStore KB — Article meta boxes.
 *
 * @package DigiStore
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'add_meta_boxes', function() {
	add_meta_box( 'dkb_details', __( 'DigiStore — Article Settings', 'digistore' ), 'dkb_render_meta', DKB_CPT, 'normal', 'high' );
	add_meta_box( 'dkb_stats', __( 'Article Performance', 'digistore' ), 'dkb_render_stats', DKB_CPT, 'side', 'default' );
} );

function dkb_render_meta( $post ) {
	wp_nonce_field( 'dkb_save_meta', 'dkb_meta_nonce' );
	$g = function( $k, $d = '' ) use ( $post ) {
		$v = get_post_meta( $post->ID, '_dkb_' . $k, true );
		return ( '' === $v || null === $v ) ? $d : $v;
	};
	$products = dkb_article_products( $post->ID );
	$related  = get_post_meta( $post->ID, '_dkb_related', true );
	$attach   = get_post_meta( $post->ID, '_dkb_attachments', true );
	if ( ! is_array( $related ) ) { $related = array(); }
	if ( ! is_array( $attach ) ) { $attach = array(); }
	// Products are attached via the AJAX picker below (no bulk preload).
	?>
	<style>.dkb-mgrid{display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:14px}.dkb-mgrid label{font-weight:600;font-size:12px;display:flex;flex-direction:column;gap:4px}.dkb-mgrid input,.dkb-mgrid select,.dkb-mgrid textarea{font-weight:400}.dkb-checks{display:flex;gap:16px;flex-wrap:wrap;margin:8px 0}.dkb-prods{max-height:180px;overflow:auto;border:1px solid #ccd0d4;padding:8px;border-radius:4px}</style>
	<div class="dkb-mgrid">
		<label><?php esc_html_e( 'Documentation type', 'digistore' ); ?>
			<select name="dkb[doc_type]">
				<option value=""><?php esc_html_e( '— General —', 'digistore' ); ?></option>
				<?php foreach ( dkb_doc_types() as $k => $l ) : ?>
					<option value="<?php echo esc_attr( $k ); ?>" <?php selected( $g( 'doc_type' ), $k ); ?>><?php echo esc_html( $l ); ?></option>
				<?php endforeach; ?>
			</select>
		</label>
		<label><?php esc_html_e( 'Visibility', 'digistore' ); ?>
			<select name="dkb[visibility]">
				<?php foreach ( dkb_visibilities() as $k => $l ) : ?>
					<option value="<?php echo esc_attr( $k ); ?>" <?php selected( $g( 'visibility', 'public' ), $k ); ?>><?php echo esc_html( $l ); ?></option>
				<?php endforeach; ?>
			</select>
		</label>
		<label><?php esc_html_e( 'Freshness', 'digistore' ); ?>
			<select name="dkb[freshness]">
				<?php foreach ( dkb_statuses() as $k => $l ) : ?>
					<option value="<?php echo esc_attr( $k ); ?>" <?php selected( $g( 'freshness', 'current' ), $k ); ?>><?php echo esc_html( $l ); ?></option>
				<?php endforeach; ?>
			</select>
		</label>
		<label><?php esc_html_e( 'Difficulty', 'digistore' ); ?>
			<select name="dkb[difficulty]">
				<option value=""><?php esc_html_e( '— None —', 'digistore' ); ?></option>
				<?php foreach ( dkb_difficulties() as $k => $l ) : ?>
					<option value="<?php echo esc_attr( $k ); ?>" <?php selected( $g( 'difficulty' ), $k ); ?>><?php echo esc_html( $l ); ?></option>
				<?php endforeach; ?>
			</select>
		</label>
		<label><?php esc_html_e( 'Article icon (FA class)', 'digistore' ); ?>
			<input type="text" name="dkb[icon]" value="<?php echo esc_attr( $g( 'icon', 'fa-solid fa-book-open' ) ); ?>" placeholder="fa-solid fa-book-open">
		</label>
		<label><?php esc_html_e( 'Doc version (e.g. 4.2)', 'digistore' ); ?>
			<input type="text" name="dkb[version]" value="<?php echo esc_attr( $g( 'version' ) ); ?>" placeholder="4.2">
		</label>
		<label><?php esc_html_e( 'Applies to product versions (comma separated)', 'digistore' ); ?>
			<input type="text" name="dkb[product_versions]" value="<?php echo esc_attr( $g( 'product_versions' ) ); ?>" placeholder="4.0, 4.1, 4.2">
		</label>
		<label><?php esc_html_e( 'Video / tutorial URL', 'digistore' ); ?>
			<input type="url" name="dkb[video_url]" value="<?php echo esc_url( $g( 'video_url' ) ); ?>" placeholder="https://youtube.com/…">
		</label>
	</div>
	<div class="dkb-checks">
		<label><input type="checkbox" name="dkb[featured]" value="1" <?php checked( $g( 'featured' ), '1' ); ?>> <?php esc_html_e( 'Featured article', 'digistore' ); ?></label>
		<label><input type="checkbox" name="dkb[show_toc]" value="1" <?php checked( $g( 'show_toc', '1' ), '1' ); ?>> <?php esc_html_e( 'Show table of contents', 'digistore' ); ?></label>
		<label><input type="checkbox" name="dkb[show_feedback]" value="1" <?php checked( $g( 'show_feedback', '1' ), '1' ); ?>> <?php esc_html_e( 'Show helpful feedback', 'digistore' ); ?></label>
		<label><input type="checkbox" name="dkb[notify_update]" value="1"> <?php esc_html_e( 'Notify product owners about this update', 'digistore' ); ?></label>
	</div>
	<h4><?php esc_html_e( 'Products — search, attach, and auto-link categories', 'digistore' ); ?></h4>
	<div class="dkb-picker" data-picker="product" data-exclude="0">
		<?php
		$all_prods = get_posts( array( 'post_type' => 'product', 'post_status' => 'publish', 'numberposts' => 200, 'orderby' => 'title', 'order' => 'ASC', 'exclude' => $products ) );
		$prod_groups = array();
		foreach ( $all_prods as $ap ) {
			$cnames = dkb_uses_product_cats() ? wp_get_post_terms( $ap->ID, 'product_cat', array( 'fields' => 'names' ) ) : array();
			$g = ( $cnames && ! is_wp_error( $cnames ) ) ? $cnames[0] : __( 'Uncategorized', 'digistore' );
			$prod_groups[ $g ][] = $ap;
		}
		ksort( $prod_groups );
		?>
		<div class="dkb-picker-drop">
			<select class="dkb-picker-select" aria-label="<?php esc_attr_e( 'Select a product', 'digistore' ); ?>">
				<option value=""><?php esc_html_e( '— Select a product… —', 'digistore' ); ?></option>
				<?php foreach ( $prod_groups as $gname => $items ) : ?>
					<optgroup label="<?php echo esc_attr( $gname ); ?>">
						<?php foreach ( $items as $ap ) :
							$cnames = dkb_uses_product_cats() ? wp_get_post_terms( $ap->ID, 'product_cat', array( 'fields' => 'names' ) ) : array();
							$sub = ( $cnames && ! is_wp_error( $cnames ) ) ? implode( ', ', array_slice( $cnames, 0, 2 ) ) : '';
							?>
							<option value="<?php echo esc_attr( $ap->ID ); ?>" data-sub="<?php echo esc_attr( $sub ); ?>" data-url="<?php echo esc_attr( get_edit_post_link( $ap->ID, '' ) ); ?>" data-group="<?php echo esc_attr( $gname ); ?>"><?php echo esc_html( get_the_title( $ap ) ); ?></option>
						<?php endforeach; ?>
					</optgroup>
				<?php endforeach; ?>
			</select>
			<button type="button" class="button dkb-picker-add"><?php esc_html_e( 'Add', 'digistore' ); ?></button>
		</div>
		<ul class="dkb-prod-list dkb-picker-list">
			<?php foreach ( $products as $pid ) :
				$pt = get_the_title( $pid );
				if ( ! $pt ) continue;
				$pcats = dkb_uses_product_cats() ? wp_get_post_terms( $pid, 'product_cat', array( 'fields' => 'names' ) ) : array();
				$pgroup = ( $pcats && ! is_wp_error( $pcats ) ) ? $pcats[0] : __( 'Uncategorized', 'digistore' );
				?>
				<li data-id="<?php echo esc_attr( $pid ); ?>" data-group="<?php echo esc_attr( $pgroup ); ?>" data-title="<?php echo esc_attr( $pt ); ?>" data-url="<?php echo esc_attr( get_edit_post_link( $pid, '' ) ); ?>">
					<input type="hidden" name="dkb[products][]" value="<?php echo esc_attr( $pid ); ?>">
					<strong><?php echo esc_html( $pt ); ?></strong>
					<?php if ( $pcats && ! is_wp_error( $pcats ) ) : ?><small> · <?php echo esc_html( implode( ', ', array_slice( $pcats, 0, 3 ) ) ); ?></small><?php endif; ?>
					<span class="dkb-prod-actions">
						<a href="<?php echo esc_url( get_edit_post_link( $pid, '' ) ); ?>" target="_blank"><?php esc_html_e( 'Edit', 'digistore' ); ?></a>
						<button type="button" class="button-link dkb-picker-remove"><?php esc_html_e( 'Remove', 'digistore' ); ?></button>
					</span>
				</li>
			<?php endforeach; ?>
		</ul>
		<p class="description"><?php esc_html_e( 'Attaching a product auto-links its WooCommerce category to this article. Multiple products supported.', 'digistore' ); ?></p>
	</div>
	<h4><?php esc_html_e( 'Related articles', 'digistore' ); ?></h4>
	<div class="dkb-picker" data-picker="article" data-exclude="<?php echo esc_attr( $post->ID ); ?>">
		<?php
		$all_arts = get_posts( array( 'post_type' => DKB_CPT, 'post_status' => array( 'publish', 'draft', 'pending' ), 'numberposts' => 200, 'orderby' => 'title', 'order' => 'ASC', 'exclude' => array_merge( array( $post->ID ), $related ) ) );
		$art_groups = array();
		foreach ( $all_arts as $aa ) {
			$acats = get_the_terms( $aa->ID, dkb_cat_tax() );
			$g = ( $acats && ! is_wp_error( $acats ) ) ? $acats[0]->name : __( 'Uncategorized', 'digistore' );
			$art_groups[ $g ][] = $aa;
		}
		ksort( $art_groups );
		?>
		<div class="dkb-picker-drop">
			<select class="dkb-picker-select" aria-label="<?php esc_attr_e( 'Select an article', 'digistore' ); ?>">
				<option value=""><?php esc_html_e( '— Select an article… —', 'digistore' ); ?></option>
				<?php foreach ( $art_groups as $gname => $items ) : ?>
					<optgroup label="<?php echo esc_attr( $gname ); ?>">
						<?php foreach ( $items as $aa ) : ?>
							<option value="<?php echo esc_attr( $aa->ID ); ?>" data-sub="<?php echo esc_attr( get_post_status( $aa ) ); ?>" data-url="<?php echo esc_attr( get_edit_post_link( $aa->ID, '' ) ); ?>" data-group="<?php echo esc_attr( $gname ); ?>"><?php echo esc_html( get_the_title( $aa ) ); ?></option>
						<?php endforeach; ?>
					</optgroup>
				<?php endforeach; ?>
			</select>
			<button type="button" class="button dkb-picker-add"><?php esc_html_e( 'Add', 'digistore' ); ?></button>
		</div>
		<ul class="dkb-prod-list dkb-picker-list">
			<?php foreach ( $related as $rid ) :
				$rt = get_the_title( $rid );
				if ( ! $rt || DKB_CPT !== get_post_type( $rid ) ) continue;
				$rcats = get_the_terms( $rid, dkb_cat_tax() );
				$rgroup = ( $rcats && ! is_wp_error( $rcats ) ) ? $rcats[0]->name : __( 'Uncategorized', 'digistore' );
				?>
				<li data-id="<?php echo esc_attr( $rid ); ?>" data-group="<?php echo esc_attr( $rgroup ); ?>" data-title="<?php echo esc_attr( $rt ); ?>" data-url="<?php echo esc_attr( get_edit_post_link( $rid, '' ) ); ?>">
					<input type="hidden" name="dkb[related][]" value="<?php echo esc_attr( $rid ); ?>">
					<strong><?php echo esc_html( $rt ); ?></strong>
					<small> · <?php echo esc_html( get_post_status( $rid ) ); ?></small>
					<span class="dkb-prod-actions">
						<a href="<?php echo esc_url( get_edit_post_link( $rid, '' ) ); ?>" target="_blank"><?php esc_html_e( 'Edit', 'digistore' ); ?></a>
						<button type="button" class="button-link dkb-picker-remove"><?php esc_html_e( 'Remove', 'digistore' ); ?></button>
					</span>
				</li>
			<?php endforeach; ?>
		</ul>
	</div>
	<h4><?php esc_html_e( 'Attachments & downloads', 'digistore' ); ?></h4>
	<div class="dkb-picker" data-picker="media" data-exclude="0">
		<input type="search" class="widefat dkb-picker-search" placeholder="<?php esc_attr_e( 'Type to search the Media Library…', 'digistore' ); ?>" autocomplete="off" aria-label="<?php esc_attr_e( 'Search media', 'digistore' ); ?>">
		<ul class="dkb-prod-results dkb-picker-results" hidden></ul>
		<ul class="dkb-prod-list dkb-picker-list">
			<?php foreach ( $attach as $aid ) :
				$at = get_the_title( $aid );
				$au = wp_get_attachment_url( $aid );
				if ( ! $au ) continue;
				?>
				<li data-id="<?php echo esc_attr( $aid ); ?>">
					<input type="hidden" name="dkb[attachments][]" value="<?php echo esc_attr( $aid ); ?>">
					<strong><?php echo esc_html( $at ? $at : wp_basename( $au ) ); ?></strong>
					<small> · <?php echo esc_html( get_post_mime_type( $aid ) ); ?></small>
					<span class="dkb-prod-actions">
						<a href="<?php echo esc_url( $au ); ?>" target="_blank"><?php esc_html_e( 'View', 'digistore' ); ?></a>
						<button type="button" class="button-link dkb-picker-remove"><?php esc_html_e( 'Remove', 'digistore' ); ?></button>
					</span>
				</li>
			<?php endforeach; ?>
		</ul>
	</div>
	<?php
}

function dkb_render_stats( $post ) {
	$stats = dkb_feedback_stats( $post->ID );
	$views = (int) get_post_meta( $post->ID, '_dkb_views', true );
	$rt    = (int) get_post_meta( $post->ID, '_dkb_reading_time', true );
	echo '<ul>';
	echo '<li>' . esc_html__( 'Views:', 'digistore' ) . ' <strong>' . esc_html( number_format_i18n( $views ) ) . '</strong></li>';
	echo '<li>' . esc_html__( 'Helpful:', 'digistore' ) . ' <strong>' . esc_html( $stats['yes'] ) . '</strong> / ' . esc_html__( 'Not helpful:', 'digistore' ) . ' <strong>' . esc_html( $stats['no'] ) . '</strong> (' . esc_html( $stats['rate'] ) . '%)</li>';
	echo '<li>' . esc_html__( 'Reading time:', 'digistore' ) . ' <strong>' . esc_html( $rt ) . ' min</strong></li>';
	echo '<li>' . esc_html__( 'Last updated:', 'digistore' ) . ' <strong>' . esc_html( get_the_modified_date( '', $post ) ) . '</strong></li>';
	echo '</ul>';
}

add_action( 'save_post_' . DKB_CPT, function( $post_id ) {
	if ( ! isset( $_POST['dkb_meta_nonce'] ) || ! wp_verify_nonce( $_POST['dkb_meta_nonce'], 'dkb_save_meta' ) ) {
		return;
	}
	if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
		return;
	}
	if ( wp_is_post_revision( $post_id ) ) {
		return;
	}
	if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
		return;
	}
	if ( ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}
	$d = isset( $_POST['dkb'] ) && is_array( $_POST['dkb'] ) ? wp_unslash( $_POST['dkb'] ) : array();

	$text = array( 'doc_type', 'visibility', 'freshness', 'difficulty', 'icon', 'version', 'product_versions' );
	foreach ( $text as $f ) {
		$v = isset( $d[ $f ] ) ? sanitize_text_field( $d[ $f ] ) : '';
		if ( 'visibility' === $f && ! isset( dkb_visibilities()[ $v ] ) ) { $v = 'public'; }
		if ( 'freshness' === $f && ! isset( dkb_statuses()[ $v ] ) ) { $v = 'current'; }
		if ( 'doc_type' === $f && '' !== $v && ! isset( dkb_doc_types()[ $v ] ) ) { $v = ''; }
		'' === $v ? delete_post_meta( $post_id, '_dkb_' . $f ) : update_post_meta( $post_id, '_dkb_' . $f, $v );
	}
	$video = isset( $d['video_url'] ) ? esc_url_raw( $d['video_url'] ) : '';
	'' === $video ? delete_post_meta( $post_id, '_dkb_video_url' ) : update_post_meta( $post_id, '_dkb_video_url', $video );

	foreach ( array( 'featured', 'show_toc', 'show_feedback' ) as $c ) {
		if ( ! empty( $d[ $c ] ) ) {
			// featured: presence = on. Toggles: explicit '1' = on.
			update_post_meta( $post_id, '_dkb_' . $c, '1' );
		} elseif ( in_array( $c, array( 'show_toc', 'show_feedback' ), true ) ) {
			// Explicit off so the template can distinguish "never set" (show) from "disabled".
			update_post_meta( $post_id, '_dkb_' . $c, '0' );
		} else {
			delete_post_meta( $post_id, '_dkb_' . $c );
		}
	}

	$products = array();
	if ( isset( $d['products'] ) && is_array( $d['products'] ) ) {
		foreach ( $d['products'] as $pid ) {
			$pid = absint( $pid );
			// Store as strings: serialized ints (i:456;) never match the
			// quoted LIKE queries ('"456"') used across the KB.
			if ( $pid && 'product' === get_post_type( $pid ) ) {
				$products[] = (string) $pid;
			}
		}
		$products = array_values( array_unique( $products ) );
	}
	empty( $products ) ? delete_post_meta( $post_id, '_dkb_products' ) : update_post_meta( $post_id, '_dkb_products', $products );

	// Auto-associate each product's WooCommerce category with the article.
	if ( dkb_uses_product_cats() ) {
		$tax      = dkb_cat_tax();
		$old_auto = get_post_meta( $post_id, '_dkb_auto_cats', true );
		if ( ! is_array( $old_auto ) ) {
			$old_auto = array();
		}
		$wanted = array();
		foreach ( $products as $pid ) {
			foreach ( wp_get_post_terms( $pid, 'product_cat', array( 'fields' => 'ids' ) ) as $tid ) {
				$wanted[] = (int) $tid;
			}
		}
		$wanted  = array_values( array_unique( $wanted ) );
		$current = wp_get_post_terms( $post_id, $tax, array( 'fields' => 'ids' ) );
		$current = is_wp_error( $current ) ? array() : array_map( 'intval', $current );
		$manual  = array_values( array_diff( $current, array_map( 'intval', $old_auto ) ) );
		wp_set_post_terms( $post_id, array_values( array_unique( array_merge( $manual, $wanted ) ) ), $tax );
		empty( $wanted ) ? delete_post_meta( $post_id, '_dkb_auto_cats' ) : update_post_meta( $post_id, '_dkb_auto_cats', $wanted );
	}

	$related = array();
	if ( isset( $d['related'] ) ) {
		$raw = is_array( $d['related'] ) ? $d['related'] : explode( ',', (string) $d['related'] );
		foreach ( $raw as $v ) {
			$v = absint( $v );
			if ( $v && DKB_CPT === get_post_type( $v ) ) {
				$related[] = $v;
			}
		}
		$related = array_values( array_unique( $related ) );
	}
	empty( $related ) ? delete_post_meta( $post_id, '_dkb_related' ) : update_post_meta( $post_id, '_dkb_related', $related );

	$attach = array();
	if ( isset( $d['attachments'] ) ) {
		$raw = is_array( $d['attachments'] ) ? $d['attachments'] : explode( ',', (string) $d['attachments'] );
		foreach ( $raw as $v ) {
			$v = absint( $v );
			if ( $v && 'attachment' === get_post_type( $v ) ) {
				$attach[] = $v;
			}
		}
		$attach = array_values( array_unique( $attach ) );
	}
	empty( $attach ) ? delete_post_meta( $post_id, '_dkb_attachments' ) : update_post_meta( $post_id, '_dkb_attachments', $attach );

	// Product version change → flag review if doc version differs from product version.
	$doc_ver = isset( $d['version'] ) ? sanitize_text_field( $d['version'] ) : '';
	if ( '' !== $doc_ver && $products ) {
		foreach ( $products as $pid ) {
			$pv = '';
			if ( function_exists( 'wc_get_product' ) ) {
				$prod = wc_get_product( $pid );
				// WooCommerce has no native version; use theme meta _product_version.
				$pv = (string) get_post_meta( $pid, '_product_version', true );
			} else {
				$pv = (string) get_post_meta( $pid, '_product_version', true );
			}
			$pv = trim( ltrim( $pv, 'vV' ) );
			$dv = trim( ltrim( $doc_ver, 'vV' ) );
			if ( '' !== $pv && '' !== $dv && version_compare( $pv, $dv, '>' ) ) {
				update_post_meta( $post_id, '_dkb_freshness', 'review' );
				break;
			}
		}
	}

	// Notify hook for update-awareness pipeline.
	do_action( 'dkb_article_saved', $post_id, $d );
} );
