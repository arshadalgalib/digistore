<?php
/**
 * DigiStore KB — Admin: columns, filters, dashboard, ordering.
 *
 * @package DigiStore
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/* Columns: views, feedback, visibility, freshness, products. */
add_filter( 'manage_' . DKB_CPT . '_posts_columns', function( $cols ) {
	$new = array();
	foreach ( $cols as $k => $l ) {
		$new[ $k ] = $l;
		if ( 'title' === $k ) {
			$new['dkb_products']   = __( 'Products', 'digistore' );
			$new['dkb_visibility'] = __( 'Visibility', 'digistore' );
			$new['dkb_freshness']  = __( 'Freshness', 'digistore' );
			$new['dkb_views']      = __( 'Views', 'digistore' );
			$new['dkb_feedback']   = __( 'Helpful', 'digistore' );
		}
	}
	return $new;
} );

add_action( 'manage_' . DKB_CPT . '_posts_custom_column', function( $col, $post_id ) {
	switch ( $col ) {
		case 'dkb_products':
			$ids = dkb_article_products( $post_id );
			if ( ! $ids ) { echo '—'; break; }
			$names = array();
			foreach ( array_slice( $ids, 0, 3 ) as $pid ) {
				$names[] = esc_html( get_the_title( $pid ) );
			}
			echo implode( ', ', $names );
			if ( count( $ids ) > 3 ) { echo ' +' . ( count( $ids ) - 3 ); }
			break;
		case 'dkb_visibility':
			$v = get_post_meta( $post_id, '_dkb_visibility', true ) ?: 'public';
			$all = dkb_visibilities();
			echo esc_html( $all[ $v ] ?? $v );
			break;
		case 'dkb_freshness':
			$f = get_post_meta( $post_id, '_dkb_freshness', true ) ?: 'current';
			$all = dkb_statuses();
			$color = 'current' === $f ? '#10B981' : ( 'review' === $f ? '#F59E0B' : '#EF4444' );
			echo '<span style="display:inline-block;padding:2px 10px;border-radius:99px;background:' . esc_attr( $color ) . '1a;color:' . esc_attr( $color ) . ';font-weight:600">' . esc_html( $all[ $f ] ?? $f ) . '</span>';
			break;
		case 'dkb_views':
			echo esc_html( number_format_i18n( (int) get_post_meta( $post_id, '_dkb_views', true ) ) );
			break;
		case 'dkb_feedback':
			$s = dkb_feedback_stats( $post_id );
			echo esc_html( $s['yes'] . ' / ' . $s['no'] . ' (' . $s['rate'] . '%)' );
			break;
	}
}, 10, 2 );

add_filter( 'manage_edit-' . DKB_CPT . '_sortable_columns', function( $cols ) {
	$cols['dkb_views'] = 'dkb_views';
	return $cols;
} );
add_action( 'pre_get_posts', function( $q ) {
	if ( ! is_admin() || ! $q->is_main_query() || DKB_CPT !== $q->get( 'post_type' ) ) {
		return;
	}
	if ( 'dkb_views' === $q->get( 'orderby' ) ) {
		$q->set( 'meta_key', '_dkb_views' );
		$q->set( 'orderby', 'meta_value_num' );
	}
	// Admin filters.
	if ( ! empty( $_GET['dkb_visibility'] ) ) {
		$q->set( 'meta_query', array_merge( (array) $q->get( 'meta_query' ), array( array( 'key' => '_dkb_visibility', 'value' => sanitize_key( $_GET['dkb_visibility'] ), 'compare' => '=' ) ) ) );
	}
	if ( ! empty( $_GET['dkb_freshness'] ) ) {
		$q->set( 'meta_query', array_merge( (array) $q->get( 'meta_query' ), array( array( 'key' => '_dkb_freshness', 'value' => sanitize_key( $_GET['dkb_freshness'] ), 'compare' => '=' ) ) ) );
	}
	if ( ! empty( $_GET['dkb_product'] ) ) {
		$q->set( 'meta_query', array_merge( (array) $q->get( 'meta_query' ), array( array( 'key' => '_dkb_products', 'value' => '"' . absint( $_GET['dkb_product'] ) . '"', 'compare' => 'LIKE' ) ) ) );
	}
} );

add_action( 'restrict_manage_posts', function( $post_type ) {
	if ( DKB_CPT !== $post_type ) {
		return;
	}
	echo '<select name="dkb_visibility"><option value="">' . esc_html__( 'All visibility', 'digistore' ) . '</option>';
	foreach ( dkb_visibilities() as $k => $l ) {
		echo '<option value="' . esc_attr( $k ) . '" ' . selected( $_GET['dkb_visibility'] ?? '', $k, false ) . '>' . esc_html( $l ) . '</option>';
	}
	echo '</select> ';
	echo '<select name="dkb_freshness"><option value="">' . esc_html__( 'All freshness', 'digistore' ) . '</option>';
	foreach ( dkb_statuses() as $k => $l ) {
		echo '<option value="' . esc_attr( $k ) . '" ' . selected( $_GET['dkb_freshness'] ?? '', $k, false ) . '>' . esc_html( $l ) . '</option>';
	}
	echo '</select>';
	// Product filter (products that have linked docs load first).
	$linked = get_posts( array(
		'post_type' => DKB_CPT, 'posts_per_page' => -1, 'post_status' => 'any',
		'no_found_rows' => true, 'fields' => 'ids',
		'meta_query' => array( array( 'key' => '_dkb_products', 'compare' => 'EXISTS' ) ),
	) );
	$pids = array();
	foreach ( $linked as $aid ) {
		foreach ( dkb_article_products( $aid ) as $pid ) {
			$pids[ $pid ] = get_the_title( $pid );
		}
	}
	if ( $pids ) {
		asort( $pids );
		echo ' <select name="dkb_product"><option value="">' . esc_html__( 'All products', 'digistore' ) . '</option>';
		foreach ( $pids as $pid => $t ) {
			echo '<option value="' . esc_attr( $pid ) . '" ' . selected( $_GET['dkb_product'] ?? '', (string) $pid, false ) . '>' . esc_html( $t ) . '</option>';
		}
		echo '</select>';
	}
} );

/* Dashboard page: views, feedback, search queries, outdated, versions. */
add_action( 'admin_menu', function() {
	add_submenu_page(
		'edit.php?post_type=' . DKB_CPT,
		__( 'KB Dashboard', 'digistore' ),
		__( 'Dashboard', 'digistore' ),
		'edit_posts',
		'dkb-dashboard',
		'dkb_render_dashboard'
	);
} );

function dkb_render_dashboard() {
	global $wpdb;
	$t = dkb_db_tables();
	if ( ! current_user_can( 'edit_posts' ) ) {
		wp_die( esc_html__( 'Insufficient permissions.', 'digistore' ) );
	}
	// Top viewed.
	$top = get_posts( array( 'post_type' => DKB_CPT, 'posts_per_page' => 8, 'post_status' => 'publish', 'meta_key' => '_dkb_views', 'orderby' => 'meta_value_num', 'order' => 'DESC' ) );
	// Lowest helpful rate (min 3 votes).
	$low = $wpdb->get_results( "SELECT post_id, CAST(meta_value AS UNSIGNED) AS yes FROM {$wpdb->postmeta} WHERE meta_key='_dkb_helpful_yes' ORDER BY yes ASC LIMIT 20", ARRAY_A );
	// Recent searches.
	$searches = array();
	if ( $wpdb->get_var( "SHOW TABLES LIKE '{$t['search']}'" ) === $t['search'] ) {
		$searches = $wpdb->get_results( "SELECT query, hits, created_at, COUNT(*) AS n FROM {$t['search']} GROUP BY query ORDER BY MAX(created_at) DESC LIMIT 20", ARRAY_A );
	}
	// Outdated / review.
	$stale = get_posts( array( 'post_type' => DKB_CPT, 'posts_per_page' => 20, 'post_status' => 'publish', 'meta_query' => array( array( 'key' => '_dkb_freshness', 'value' => array( 'review', 'outdated' ), 'compare' => 'IN' ) ) ) );
	// Oldest updated.
	$oldest = get_posts( array( 'post_type' => DKB_CPT, 'posts_per_page' => 8, 'post_status' => 'publish', 'orderby' => 'modified', 'order' => 'ASC' ) );
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'Knowledge Base Dashboard', 'digistore' ); ?></h1>
		<?php if ( function_exists( 'dkb_setup_done' ) ) : ?>
			<?php if ( ! dkb_setup_done() ) : ?>
				<div class="postbox" style="padding:16px;margin:16px 0 0">
					<h2>🚀 <?php esc_html_e( 'One-click setup', 'digistore' ); ?></h2>
					<p><?php esc_html_e( 'Creates the Help Center page (lean PHP template — no shortcodes, no blocks) and adds it to your Primary menu.', 'digistore' ); ?></p>
					<p><button type="button" class="button button-primary" id="dkb-setup-btn" data-nonce="<?php echo esc_attr( wp_create_nonce( 'dkb_setup' ) ); ?>"><?php esc_html_e( 'Create Help Center', 'digistore' ); ?></button> <span class="dkb-setup-msg" role="status"></span></p>
				</div>
				<script>
				(function(){
					var b = document.getElementById('dkb-setup-btn');
					if (!b) return;
					b.addEventListener('click', function(){
						b.disabled = true;
						var msg = document.querySelector('.dkb-setup-msg');
						msg.textContent = '…';
						var fd = new FormData();
						fd.append('action', 'dkb_setup');
						fd.append('nonce', b.dataset.nonce);
						fetch(ajaxurl, { method: 'POST', body: fd, credentials: 'same-origin' })
							.then(function(r){ return r.json(); })
							.then(function(j){
								if (j.success) { location.reload(); }
								else { msg.textContent = (j.data && j.data.message) || 'Error'; b.disabled = false; }
							});
					});
				})();
				</script>
			<?php else :
				$url = get_permalink( dkb_page_id() );
				?>
				<div class="notice notice-success inline" style="margin:16px 0 0"><p>✅ <?php esc_html_e( 'Help Center is live:', 'digistore' ); ?> <a href="<?php echo esc_url( $url ); ?>" target="_blank"><?php echo esc_html( $url ); ?></a> · <a href="<?php echo esc_url( get_edit_post_link( dkb_page_id(), '' ) ); ?>"><?php esc_html_e( 'Edit page', 'digistore' ); ?></a></p></div>
			<?php endif; ?>
		<?php endif; ?>
		<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(320px,1fr));gap:16px;margin-top:16px">
			<div class="postbox" style="padding:16px"><h2><?php esc_html_e( 'Top viewed articles', 'digistore' ); ?></h2>
				<ol><?php foreach ( $top as $p ) : ?>
					<li><a href="<?php echo esc_url( get_edit_post_link( $p->ID ) ); ?>"><?php echo esc_html( get_the_title( $p ) ); ?></a> — <?php echo esc_html( number_format_i18n( (int) get_post_meta( $p->ID, '_dkb_views', true ) ) ); ?> <?php esc_html_e( 'views', 'digistore' ); ?></li>
				<?php endforeach; ?></ol>
			</div>
			<div class="postbox" style="padding:16px"><h2><?php esc_html_e( 'Needs attention (review / outdated)', 'digistore' ); ?></h2>
				<ol><?php foreach ( $stale as $p ) : $f = get_post_meta( $p->ID, '_dkb_freshness', true ); ?>
					<li><a href="<?php echo esc_url( get_edit_post_link( $p->ID ) ); ?>"><?php echo esc_html( get_the_title( $p ) ); ?></a> — <?php echo esc_html( $f ); ?></li>
				<?php endforeach; if ( ! $stale ) : ?><li><?php esc_html_e( 'All articles are current.', 'digistore' ); ?></li><?php endif; ?></ol>
			</div>
			<div class="postbox" style="padding:16px"><h2><?php esc_html_e( 'Recent search queries', 'digistore' ); ?></h2>
				<ol><?php foreach ( $searches as $s ) : ?>
					<li><?php echo esc_html( $s['query'] ); ?> — <?php echo esc_html( $s['hits'] ); ?> <?php esc_html_e( 'hits', 'digistore' ); ?> <small>(<?php echo esc_html( $s['created_at'] ); ?>)</small></li>
				<?php endforeach; if ( ! $searches ) : ?><li><?php esc_html_e( 'No searches logged yet.', 'digistore' ); ?></li><?php endif; ?></ol>
			</div>
			<div class="postbox" style="padding:16px"><h2><?php esc_html_e( 'Least recently updated', 'digistore' ); ?></h2>
				<ol><?php foreach ( $oldest as $p ) : ?>
					<li><a href="<?php echo esc_url( get_edit_post_link( $p->ID ) ); ?>"><?php echo esc_html( get_the_title( $p ) ); ?></a> — <?php echo esc_html( get_the_modified_date( '', $p ) ); ?></li>
				<?php endforeach; ?></ol>
			</div>
		</div>
		<h2 style="margin-top:24px"><?php esc_html_e( 'Article versions', 'digistore' ); ?></h2>
		<p class="description"><?php esc_html_e( 'Use Revisions on each article to manage documentation versions. The “Doc version” field marks which product version an article targets.', 'digistore' ); ?></p>
	</div>
	<?php
}

/* ------------------------------------------------------------------ */
/* Category icon (term meta) — fallback taxonomy + product_cat         */
/* ------------------------------------------------------------------ */

function dkb_icon_field_add() {
	echo '<div class="form-field"><label for="dkb-icon">' . esc_html__( 'KB Icon (FA class)', 'digistore' ) . '</label><input type="text" name="dkb_icon" id="dkb-icon" value="fa-solid fa-folder-open"><p>' . esc_html__( 'Used by the Help Center category cards.', 'digistore' ) . '</p></div>';
}
function dkb_icon_field_edit( $term ) {
	$icon = get_term_meta( $term->term_id, 'dkb_icon', true ) ?: 'fa-solid fa-folder-open';
	echo '<tr class="form-field"><th><label for="dkb-icon">' . esc_html__( 'KB Icon (FA class)', 'digistore' ) . '</label></th><td><input type="text" name="dkb_icon" id="dkb-icon" value="' . esc_attr( $icon ) . '"></td></tr>';
}
function dkb_icon_field_save( $id ) {
	if ( isset( $_POST['dkb_icon'] ) ) {
		update_term_meta( $id, 'dkb_icon', sanitize_text_field( wp_unslash( $_POST['dkb_icon'] ) ) );
	}
}
foreach ( array( 'kb_category', 'product_cat' ) as $tax ) {
	add_action( $tax . '_add_form_fields', 'dkb_icon_field_add' );
	add_action( $tax . '_edit_form_fields', 'dkb_icon_field_edit' );
	add_action( 'created_' . $tax, 'dkb_icon_field_save' );
	add_action( 'edited_' . $tax, 'dkb_icon_field_save' );
}

/* Admin assets for ordering niceties + quick freshness toggle. */
add_action( 'admin_enqueue_scripts', function( $hook ) {
	$screen = get_current_screen();
	if ( ! $screen || DKB_CPT !== $screen->post_type ) {
		return;
	}
	wp_enqueue_style( 'dkb-admin', DKB_URI . '/assets/admin-kb.css', array(), DKB_VERSION );
	if ( 'post' === $screen->base ) {
		wp_enqueue_script( 'dkb-admin-picker', DKB_URI . '/assets/admin-kb.js', array(), DKB_VERSION, true );
		wp_localize_script( 'dkb-admin-picker', 'dkbAdmin', array( 'nonce' => wp_create_nonce( DKB_NONCE ) ) );
	}
} );

/* Agent article-link inserter on the Tickets admin screen. */
add_action( 'admin_enqueue_scripts', function( $hook ) {
	if ( 'toplevel_page_digistore-support' !== $hook ) {
		return;
	}
	wp_enqueue_script( 'dkb-agent', DKB_URI . '/assets/admin-agent.js', array(), DKB_VERSION, true );
	wp_localize_script( 'dkb-agent', 'dkbAgent', array(
		'ajaxUrl' => admin_url( 'admin-ajax.php' ),
		'nonce'   => wp_create_nonce( DKB_NONCE ),
	) );
} );

/* Unified AJAX search for the Edit Article pickers (products/articles/media). */
add_action( 'wp_ajax_dkb_admin_search', function() {
	$nonce = isset( $_REQUEST['nonce'] ) ? wp_unslash( $_REQUEST['nonce'] ) : '';
	if ( ! wp_verify_nonce( $nonce, DKB_NONCE ) || ! current_user_can( 'edit_posts' ) ) {
		wp_send_json_error( array( 'message' => __( 'Forbidden.', 'digistore' ) ), 403 );
	}
	$type = sanitize_key( $_REQUEST['type'] ?? 'product' );
	$q = mb_substr( trim( sanitize_text_field( wp_unslash( $_REQUEST['q'] ?? '' ) ) ), 0, 80 );
	$exclude = absint( $_REQUEST['exclude'] ?? 0 );
	if ( mb_strlen( $q ) < 2 ) {
		wp_send_json_success( array( 'results' => array() ) );
	}
	$out = array();
	if ( 'article' === $type ) {
		$qq = new WP_Query( array(
			'post_type' => DKB_CPT, 'posts_per_page' => 10, 's' => $q,
			'post_status' => array( 'publish', 'draft', 'pending' ),
			'post__not_in' => $exclude ? array( $exclude ) : array(),
			'fields' => 'ids', 'no_found_rows' => true,
		) );
		foreach ( $qq->posts as $pid ) {
			$out[] = array(
				'id'    => $pid,
				'title' => get_the_title( $pid ),
				'sub'   => get_post_status( $pid ),
				'url'   => get_edit_post_link( $pid, '' ),
			);
		}
	} elseif ( 'media' === $type ) {
		$qq = new WP_Query( array(
			'post_type' => 'attachment', 'posts_per_page' => 10, 's' => $q,
			'post_status' => 'inherit', 'fields' => 'ids', 'no_found_rows' => true,
		) );
		foreach ( $qq->posts as $aid ) {
			$url = wp_get_attachment_url( $aid );
			if ( ! $url ) {
				continue;
			}
			$out[] = array(
				'id'    => $aid,
				'title' => get_the_title( $aid ) ? get_the_title( $aid ) : wp_basename( $url ),
				'sub'   => get_post_mime_type( $aid ),
				'url'   => $url,
			);
		}
	} else {
		if ( function_exists( 'wc_get_products' ) ) {
			try {
				$ids = wc_get_products( array( 'limit' => 10, 'status' => 'publish', 's' => $q, 'return' => 'ids' ) );
			} catch ( Exception $e ) {
				$ids = array();
			}
		} else {
			$qq = new WP_Query( array( 'post_type' => 'product', 'posts_per_page' => 10, 's' => $q, 'fields' => 'ids', 'no_found_rows' => true ) );
			$ids = $qq->posts;
		}
		foreach ( array_map( 'absint', (array) $ids ) as $pid ) {
			$cats = taxonomy_exists( 'product_cat' ) ? wp_get_post_terms( $pid, 'product_cat', array( 'fields' => 'names' ) ) : array();
			$out[] = array(
				'id'    => $pid,
				'title' => get_the_title( $pid ),
				'sub'   => ( $cats && ! is_wp_error( $cats ) ) ? implode( ', ', array_slice( $cats, 0, 2 ) ) : '',
				'url'   => get_edit_post_link( $pid, '' ),
			);
		}
	}
	wp_send_json_success( array( 'results' => $out ) );
} );
