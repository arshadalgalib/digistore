<?php
/**
 * DigiStore KB — Integrations: products, account, tickets, notifications.
 *
 * @package DigiStore
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/* ------------------------------------------------------------------ */
/* 1. Single Product: Documentation section + links                    */
/* ------------------------------------------------------------------ */

function dkb_archive_url() {
	return get_post_type_archive_link( DKB_CPT );
}

function dkb_product_docs_url( $product_id ) {
	return add_query_arg( 'dkb_product', absint( $product_id ), dkb_archive_url() );
}

/* Render docs inside the support tab area via filter if theme supports it;
   otherwise inject a section after the product content blocks. */

function dkb_render_product_docs( $product_id, $grouped = null ) {
	if ( null === $grouped ) {
		$grouped = dkb_product_docs( $product_id, 24 );
	}
	$locked = dkb_locked_doc_count( $product_id );
	if ( empty( $grouped ) && ! $locked ) {
		return '';
	}
	$types = dkb_doc_types();
	ob_start();
	?>
	<section class="dkb-spdocs" id="product-docs" aria-label="<?php esc_attr_e( 'Product documentation', 'digistore' ); ?>">
		<div class="dkb-spdocs__head">
			<h2><i class="fa-solid fa-book-open"></i> <?php esc_html_e( 'Documentation & Support', 'digistore' ); ?></h2>
			<a class="dkb-btn dkb-btn--ghost" href="<?php echo esc_url( dkb_product_docs_url( $product_id ) ); ?>"><?php esc_html_e( 'View Documentation', 'digistore' ); ?> <i class="fa-solid fa-arrow-right"></i></a>
		</div>
		<?php if ( $locked && get_theme_mod( 'digistore_kb_sp_locked', true ) ) :
			$login_url = wp_login_url( get_permalink( $product_id ) );
			?>
			<p class="dkb-locked-box"><i class="fa-solid fa-lock"></i>
				<?php printf( esc_html( _n( '%d additional guide is restricted.', '%d additional guides are restricted.', $locked, 'digistore' ) ), $locked ); ?>
				<?php if ( ! is_user_logged_in() ) : ?>
					<a href="<?php echo esc_url( $login_url ); ?>"><?php esc_html_e( 'Log in to access', 'digistore' ); ?></a>
				<?php else : ?>
					<?php esc_html_e( 'They unlock automatically with purchase.', 'digistore' ); ?>
				<?php endif; ?>
			</p>
		<?php endif; ?>
		<div class="dkb-spdocs__grid">
			<?php foreach ( $grouped as $type => $posts ) : ?>
				<div class="dkb-spdocs__card">
					<h3><?php echo esc_html( $types[ $type ] ?? ucwords( str_replace( '-', ' ', $type ) ) ); ?></h3>
					<ul>
						<?php foreach ( array_slice( $posts, 0, 5 ) as $p ) : ?>
							<li><a href="<?php echo esc_url( get_permalink( $p ) ); ?>"><?php echo esc_html( get_the_title( $p ) ); ?></a></li>
						<?php endforeach; ?>
					</ul>
				</div>
			<?php endforeach; ?>
		</div>
	</section>
	<?php
	return ob_get_clean();
}

/* NOTE: the theme renders single products via template-parts/product/hero.php
   (custom buy box) and single-product.php (custom blocks), NOT the standard
   WooCommerce summary hooks — so KB outputs are rendered directly in those
   templates. dkb_product_buttons() / dkb_render_product_docs() below are the
   single source of truth both templates call. */

/**
 * Visibility-aware documentation buttons for a product.
 *
 * Only articles the current viewer may see become buttons. When assigned
 * articles exist but are restricted for this viewer, a locked teaser is
 * shown instead (titles never leak).
 */
function dkb_product_buttons( $product_id, $style = 'dkb' ) {
	$product_id = absint( $product_id );
	if ( ! $product_id ) {
		return '';
	}
	$grouped = dkb_product_docs( $product_id, 30 );
	$locked  = dkb_locked_doc_count( $product_id );
	if ( empty( $grouped ) && ! $locked ) {
		return '';
	}
	$target = ! empty( $grouped ) ? '#product-docs' : dkb_product_docs_url( $product_id );
	$quick  = dkb_quick_doc_links( $grouped, 2 );

	// 'theme' style reuses the buy-box button classes (btn/btn--ghost/btn--sm).
	$wrap_cls = 'theme' === $style ? 'mini-act' : 'dkb-buybox-btns';
	$btn_main = 'theme' === $style ? 'btn btn--ghost btn--sm' : 'dkb-btn dkb-btn--primary dkb-btn--sm';
	$btn_sub  = 'theme' === $style ? 'btn btn--ghost btn--sm' : 'dkb-btn dkb-btn--ghost dkb-btn--sm';

	ob_start();
	?>
	<div class="<?php echo esc_attr( $wrap_cls ); ?>" role="group" aria-label="<?php esc_attr_e( 'Product documentation', 'digistore' ); ?>">
		<a class="<?php echo esc_attr( $btn_main ); ?>" href="<?php echo esc_url( $target ); ?>"><i class="fa-solid fa-book-open"></i> <?php esc_html_e( 'Documentation', 'digistore' ); ?></a>
		<?php foreach ( $quick as $link ) : ?>
			<a class="<?php echo esc_attr( $btn_sub ); ?>" href="<?php echo esc_url( $link['url'] ); ?>"><i class="<?php echo esc_attr( $link['icon'] ); ?>"></i> <?php echo esc_html( $link['label'] ); ?></a>
		<?php endforeach; ?>
		<?php if ( $locked && get_theme_mod( 'digistore_kb_sp_locked', true ) ) : ?>
			<span class="dkb-locked-hint" title="<?php esc_attr_e( 'Restricted guides', 'digistore' ); ?>"><i class="fa-solid fa-lock"></i> <?php printf( esc_html( _n( '%d more guide', '%d more guides', $locked, 'digistore' ) ), $locked ); ?></span>
		<?php endif; ?>
	</div>
	<?php
	return ob_get_clean();
}

/**
 * First viewable article of the most relevant doc types (quick buttons).
 */
function dkb_quick_doc_links( $grouped, $limit = 2 ) {
	$prefer = array( 'installation', 'troubleshooting', 'configuration', 'faqs', 'getting-started', 'updates', 'changelog' );
	$types  = dkb_doc_types();
	$icons  = array(
		'getting-started' => 'fa-solid fa-rocket',
		'installation'    => 'fa-solid fa-download',
		'configuration'   => 'fa-solid fa-gears',
		'troubleshooting' => 'fa-solid fa-screwdriver-wrench',
		'changelog'       => 'fa-solid fa-list-ul',
		'updates'         => 'fa-solid fa-rotate',
		'faqs'            => 'fa-solid fa-circle-question',
	);
	$out = array();
	foreach ( $prefer as $t ) {
		if ( empty( $grouped[ $t ] ) ) {
			continue;
		}
		$p = reset( $grouped[ $t ] );
		$out[] = array(
			'url'   => get_permalink( $p ),
			'label' => isset( $types[ $t ] ) ? $types[ $t ] : get_the_title( $p ),
			'icon'  => isset( $icons[ $t ] ) ? $icons[ $t ] : 'fa-solid fa-file-lines',
		);
		if ( count( $out ) >= $limit ) {
			break;
		}
	}
	return $out;
}

/**
 * Assigned articles the current viewer may NOT see (visibility-aware teaser).
 */
function dkb_locked_doc_count( $product_id ) {
	static $cache = array();
	$product_id = absint( $product_id );
	if ( isset( $cache[ $product_id ] ) ) {
		return $cache[ $product_id ];
	}
	$q = new WP_Query( array(
		'post_type' => DKB_CPT, 'post_status' => 'publish', 'posts_per_page' => -1,
		'no_found_rows' => true, 'fields' => 'ids',
		'meta_query' => array( array( 'key' => '_dkb_products', 'value' => '"' . $product_id . '"', 'compare' => 'LIKE' ) ),
	) );
	$n = 0;
	foreach ( $q->posts as $aid ) {
		if ( ! dkb_can_view( $aid ) ) {
			$n++;
		}
	}
	$cache[ $product_id ] = $n;
	return $n;
}

/* ------------------------------------------------------------------ */
/* 2. My Account → My Products → Documentation                         */
/* ------------------------------------------------------------------ */

/* Expose "My products documentation" helper for the account template. */
function dkb_my_products_docs( $user_id ) {
	$pids = dkb_user_products( $user_id );
	$out  = array();
	foreach ( $pids as $pid ) {
		$grouped = dkb_product_docs( $pid, 6 );
		if ( ! $grouped ) {
			continue;
		}
		$n = 0;
		foreach ( $grouped as $list ) { $n += count( $list ); }
		$out[] = array( 'product_id' => $pid, 'title' => get_the_title( $pid ), 'url' => get_permalink( $pid ), 'docs_url' => dkb_product_docs_url( $pid ), 'count' => $n, 'grouped' => $grouped );
	}
	return $out;
}

/* ------------------------------------------------------------------ */
/* 3. Support Ticket integration                                       */
/* ------------------------------------------------------------------ */

/* Inject suggestion box into the DSP create form + thread view. */
add_action( 'wp_footer', function() {
	$user_id = get_current_user_id();
	if ( ! $user_id ) {
		return;
	}
	$is_account = is_page_template( 'page-my-account.php' ) || ( function_exists( 'is_account_page' ) && is_account_page() );
	global $post;
	$has_sc = $post instanceof WP_Post && has_shortcode( (string) $post->post_content, 'digistore_support' );
	if ( ! ( $is_account || $has_sc ) ) {
		return;
	}
	?>
	<script>
	(function(){
		if (!window.dspFrontend && !document.querySelector('.dsp-create-form')) return;
		var form = document.querySelector('.dsp-create-form');
		if (!form || form.dataset.dkbBound) return;
		form.dataset.dkbBound = '1';
		var box = document.createElement('div');
		box.className = 'dsp-kb-suggest';
		box.innerHTML = '<p class="dsp-kb-suggest__title"><?php echo esc_js( __( 'Before opening a ticket, you may find this helpful:', 'digistore' ) ); ?></p><ul class="dsp-kb-suggest__list"><li class="muted"><?php echo esc_js( __( 'Start typing your issue…', 'digistore' ) ); ?></li></ul>';
		var msg = form.querySelector('#dsp-message');
		if (msg && msg.closest('.dsp-form-row')) { msg.closest('.dsp-form-row').after(box); }
		var t, viewed = [];
		function lookup(){
			var text = (form.querySelector('#dsp-subject').value + ' ' + form.querySelector('#dsp-message').value);
			var pid = form.querySelector('#dsp-product') ? form.querySelector('#dsp-product').value : 0;
			if (text.trim().length < 8) return;
			var url = (window.dkbData ? dkbData.ajaxUrl : '<?php echo esc_js( admin_url( 'admin-ajax.php' ) ); ?>');
			var nonce = (window.dkbData ? dkbData.nonce : (form.querySelector('[name=nonce]')||{}).value || '');
			fetch(url + '?action=dkb_ticket_suggest&nonce=' + encodeURIComponent(nonce) + '&text=' + encodeURIComponent(text) + '&product_id=' + encodeURIComponent(pid))
				.then(function(r){return r.json();}).then(function(j){
					if (!j.success || !j.data.results.length) return;
					var ul = box.querySelector('ul'); ul.innerHTML = '';
					j.data.results.forEach(function(a){
						var li = document.createElement('li');
						var link = document.createElement('a');
						link.href = a.url; link.target = '_blank'; link.rel = 'noopener';
						link.textContent = a.title;
						link.addEventListener('click', function(){ viewed.push(a.id); });
						li.appendChild(link); ul.appendChild(li);
					});
				});
		}
		['#dsp-subject','#dsp-message'].forEach(function(sel){
			var el = form.querySelector(sel);
			if (el) el.addEventListener('input', function(){ clearTimeout(t); t = setTimeout(lookup, 700); });
		});
		form.addEventListener('submit', function(){
			if (!viewed.length || !window.dkbData) return;
			var fd = new FormData();
			fd.append('action','dkb_ticket_viewed'); fd.append('nonce', window.dkbData.nonce);
			viewed.forEach(function(id){ fd.append('article_ids[]', id); });
			navigator.sendBeacon && navigator.sendBeacon(window.dkbData.ajaxUrl, fd);
		});
	})();
	</script>
	<style>.dsp-kb-suggest{background:#f8fafc;border:1px solid #e2e8f0;border-radius:10px;padding:12px 14px;margin:10px 0}.dsp-kb-suggest__title{font-weight:700;margin:0 0 6px}.dsp-kb-suggest__list{margin:0;padding-left:18px}.dsp-kb-suggest__list a{color:#4f46e5}.dsp-kb-suggest .muted{color:#64748b}</style>
	<?php
}, 50 );

/* Agent helper: KB search inside admin ticket view (adds article-link button via filter). */
add_filter( 'dsp_agent_reply_toolbar', function( $html ) {
	if ( ! function_exists( 'dsp_is_staff' ) || ! dsp_is_staff() ) {
		return $html;
	}
	return $html . ' <button type="button" class="button dkb-agent-insert" data-kb="' . esc_url( dkb_archive_url() ) . '">' . esc_html__( 'Insert article link', 'digistore' ) . '</button>';
} );

/* ------------------------------------------------------------------ */
/* 4. Update awareness: product version change → flag + notify         */
/* ------------------------------------------------------------------ */

function dkb_watch_canonical_product_version( $post_id ) {
	if ( ! function_exists( 'dsh_version' ) || 'product' !== get_post_type( $post_id ) || wp_is_post_autosave( $post_id ) || wp_is_post_revision( $post_id ) ) {
		return;
	}
	$new_ver = dsh_version( $post_id );
	$new_ver = trim( ltrim( $new_ver, 'vV' ) );
	$old_ver = trim( ltrim( (string) get_post_meta( $post_id, '_dkb_seen_product_version', true ), 'vV' ) );
	if ( '' !== $old_ver && $new_ver !== $old_ver ) {
		// Flag bound docs for review.
		$q = new WP_Query( array(
			'post_type' => DKB_CPT, 'posts_per_page' => -1, 'post_status' => 'any',
			'no_found_rows' => true, 'fields' => 'ids',
			'meta_query' => array( array( 'key' => '_dkb_products', 'value' => '"' . absint( $post_id ) . '"', 'compare' => 'LIKE' ) ),
		) );
		foreach ( $q->posts as $aid ) {
			if ( 'outdated' !== get_post_meta( $aid, '_dkb_freshness', true ) ) {
				update_post_meta( $aid, '_dkb_freshness', 'review' );
			}
		}
		do_action( 'dkb_product_version_changed', $post_id, $old_ver, $new_ver );
	}
	if ( '' !== $new_ver ) {
		update_post_meta( $post_id, '_dkb_seen_product_version', $new_ver );
	}
}
add_action( 'save_post_product', 'dkb_watch_canonical_product_version', 20 );
add_action( 'woocommerce_update_product', 'dkb_watch_canonical_product_version', 40 );

/* Notify customers on important doc updates (hooked to notify center if present). */
add_action( 'dkb_article_saved', function( $post_id ) {
	if ( 'publish' !== get_post_status( $post_id ) ) {
		return;
	}
	if ( ! get_post_meta( $post_id, '_dkb_notify_on_update', true ) && ! isset( $_POST['dkb_notify'] ) ) {
		return;
	}
	delete_post_meta( $post_id, '_dkb_notify_on_update' );
	if ( function_exists( 'dsn_notify' ) ) {
		$products = dkb_article_products( $post_id );
		// Broadcast to purchasers is handled by notify module; store a broadcast request.
		do_action( 'dkb_doc_updated_notify', $post_id, $products );
	}
}, 10, 1 );

/* ------------------------------------------------------------------ */
/* 5. Notification Center: docs type + publish/update broadcasts       */
/* ------------------------------------------------------------------ */

add_filter( 'dsn_types', function( $types ) {
	$types['docs'] = array( 'label' => __( 'Documentation', 'digistore' ), 'icon' => 'fa-solid fa-book-open', 'email' => true );
	return $types;
} );

/**
 * Owner user IDs for a product (recent paid orders, capped, cached).
 */
function dkb_product_owner_ids( $product_id, $limit = 150 ) {
	$product_id = absint( $product_id );
	if ( ! $product_id || ! function_exists( 'wc_get_orders' ) ) {
		return array();
	}
	$key = 'dkb_owners_' . $product_id;
	$cached = get_transient( $key );
	if ( false !== $cached ) {
		return $cached;
	}
	$owners = array();
	try {
		$orders = wc_get_orders( array( 'limit' => 500, 'orderby' => 'date', 'order' => 'DESC', 'status' => array( 'completed', 'processing', 'on-hold' ), 'return' => 'ids' ) );
	} catch ( Exception $e ) {
		return array();
	}
	foreach ( (array) $orders as $oid ) {
		$order = wc_get_order( $oid );
		if ( ! $order ) {
			continue;
		}
		$uid = absint( $order->get_user_id() );
		if ( ! $uid || isset( $owners[ $uid ] ) ) {
			continue;
		}
		foreach ( $order->get_items() as $item ) {
			if ( absint( $item->get_product_id() ) === $product_id || absint( $item->get_variation_id() ) === $product_id ) {
				$owners[ $uid ] = true;
				break;
			}
		}
		if ( count( $owners ) >= $limit ) {
			break;
		}
	}
	$out = array_map( 'absint', array_keys( $owners ) );
	set_transient( $key, $out, HOUR_IN_SECONDS );
	return $out;
}

/**
 * Notify relevant customers about a documentation event.
 */
function dkb_notify_doc_event( $post_id, $event = 'updated' ) {
	if ( ! function_exists( 'dsn_notify' ) ) {
		return;
	}
	$title = get_the_title( $post_id );
	$url   = get_permalink( $post_id );
	$msgs  = array(
		'new'     => __( 'New documentation available', 'digistore' ),
		'updated' => __( 'Documentation updated', 'digistore' ),
		'guide'   => __( 'New product guide', 'digistore' ),
		'fix'     => __( 'Important troubleshooting article', 'digistore' ),
	);
	$label = isset( $msgs[ $event ] ) ? $msgs[ $event ] : $msgs['updated'];
	$products = dkb_article_products( $post_id );
	$targets  = array();
	if ( $products ) {
		foreach ( $products as $pid ) {
			foreach ( dkb_product_owner_ids( $pid ) as $uid ) {
				$targets[ $uid ] = true;
			}
		}
	}
	if ( ! $targets ) {
		return; // only relevant customers — never broadcast blindly.
	}
	foreach ( array_keys( $targets ) as $uid ) {
		dsn_notify( (int) $uid, 'docs', $label . ': ' . $title,
			sprintf( __( 'Documentation for your product was %s. Read the latest version here.', 'digistore' ), 'new' === $event ? __( 'published', 'digistore' ) : __( 'updated', 'digistore' ) ),
			array( 'object_type' => DKB_CPT, 'object_id' => $post_id, 'action_url' => $url, 'cta' => __( 'Read guide', 'digistore' ) ) );
	}
}

/* New article published → notify owners of its products.
   Runs on dkb_article_saved (after meta is stored), guarded to first publish. */
add_action( 'dkb_article_saved', function( $post_id ) {
	if ( 'publish' !== get_post_status( $post_id ) ) {
		return;
	}
	if ( get_post_meta( $post_id, '_dkb_notified_new', true ) ) {
		return;
	}
	update_post_meta( $post_id, '_dkb_notified_new', '1' );
	if ( dkb_article_products( $post_id ) ) {
		dkb_notify_doc_event( $post_id, 'new' );
	}
}, 15, 1 );

/* Explicit "notify on update" checkbox (meta box) → notify on later saves. */
add_action( 'dkb_article_saved', function( $post_id ) {
	if ( 'publish' !== get_post_status( $post_id ) ) {
		return;
	}
	if ( ! empty( $_POST['dkb']['notify_update'] ) ) {
		dkb_notify_doc_event( $post_id, 'updated' );
	}
}, 20, 1 );

/* ------------------------------------------------------------------ */
/* 6. Docs map (one cached query) + Shop card link                     */
/* ------------------------------------------------------------------ */

function dkb_docs_map() {
	$cached = get_transient( 'dkb_docs_map' );
	if ( false !== $cached ) {
		return $cached;
	}
	$map = array();
	$q = new WP_Query( array(
		'post_type' => DKB_CPT, 'post_status' => 'publish', 'posts_per_page' => -1,
		'no_found_rows' => true, 'fields' => 'ids',
		'meta_query' => array( array( 'key' => '_dkb_products', 'compare' => 'EXISTS' ) ),
	) );
	foreach ( $q->posts as $aid ) {
		foreach ( dkb_article_products( $aid ) as $pid ) {
			$map[ $pid ] = isset( $map[ $pid ] ) ? $map[ $pid ] + 1 : 1;
		}
	}
	set_transient( 'dkb_docs_map', $map, HOUR_IN_SECONDS );
	return $map;
}

function dkb_has_docs( $product_id ) {
	$map = dkb_docs_map();
	return isset( $map[ absint( $product_id ) ] );
}

add_action( 'save_post_' . DKB_CPT, function() {
	delete_transient( 'dkb_docs_map' );
	delete_transient( 'dkb_article_counts' );
	delete_transient( 'dkb_cat_tree' );
	delete_transient( 'dkb_side_nav' );
	delete_transient( 'dkb_side_nav_raw' );
}, 30 );

/* ------------------------------------------------------------------ */
/* 7. Checkout contextual help                                         */
/* ------------------------------------------------------------------ */

add_action( 'woocommerce_after_order_notes', function() {
	if ( ! get_theme_mod( 'digistore_kb_checkout_help', true ) ) {
		return;
	}
	echo '<div class="dkb-checkout-help"><p><i class="fa-solid fa-circle-question"></i> '
		. esc_html__( 'Need help checking out? See our ordering guide or contact support.', 'digistore' )
		. ' <a href="' . esc_url( add_query_arg( 'dkb_s', rawurlencode( __( 'checkout payment', 'digistore' ) ), dkb_archive_url() ) ) . '">'
		. esc_html__( 'Checkout help', 'digistore' ) . '</a></p></div>';
} );

/* ------------------------------------------------------------------ */
/* 8. Order screens → docs for purchased products                      */
/* ------------------------------------------------------------------ */

function dkb_order_docs_html( $order ) {
	if ( ! ( $order instanceof WC_Order ) ) {
		return '';
	}
	$pids = array();
	foreach ( $order->get_items() as $item ) {
		if ( is_a( $item, 'WC_Order_Item_Product' ) ) {
			$pids[] = absint( $item->get_product_id() );
		}
	}
	$pids = array_values( array_unique( array_filter( $pids ) ) );
	$links = array();
	foreach ( $pids as $pid ) {
		if ( dkb_has_docs( $pid ) ) {
			$links[] = '<li><a href="' . esc_url( dkb_product_docs_url( $pid ) ) . '">' . esc_html( get_the_title( $pid ) ) . ' — ' . esc_html__( 'Documentation', 'digistore' ) . '</a></li>';
		}
	}
	if ( ! $links ) {
		return '';
	}
	return '<section class="dkb-order-docs"><h2>' . esc_html__( 'Product documentation', 'digistore' ) . '</h2><ul>' . implode( '', $links ) . '</ul></section>';
}

function dkb_render_order_docs_once( $order ) {
	static $rendered = array();
	if ( ! ( $order instanceof WC_Order ) || $order->has_status( array( 'failed', 'cancelled' ) ) ) {
		return;
	}
	$oid = $order->get_id();
	if ( isset( $rendered[ $oid ] ) ) {
		return;
	}
	$rendered[ $oid ] = true;
	echo dkb_order_docs_html( $order ); // phpcs:ignore
}

add_action( 'woocommerce_order_details_after_order_table', function( $order ) {
	dkb_render_order_docs_once( $order );
}, 20 );

add_action( 'woocommerce_thankyou', function( $order_id ) {
	if ( ! function_exists( 'wc_get_order' ) ) {
		return;
	}
	$order = wc_get_order( $order_id );
	if ( $order ) {
		dkb_render_order_docs_once( $order );
	}
}, 20 );

/* ------------------------------------------------------------------ */
/* 9. Refund policy doc URL                                            */
/* ------------------------------------------------------------------ */

function dkb_find_doc_url( $doc_type, $product_id = 0 ) {
	$args = dkb_base_args( array(
		'posts_per_page' => 1,
		'no_found_rows'  => true,
		'meta_query'     => array( array( 'key' => '_dkb_doc_type', 'value' => sanitize_key( $doc_type ), 'compare' => '=' ) ),
	) );
	if ( $product_id ) {
		$args['meta_query'][] = array( 'key' => '_dkb_products', 'value' => '"' . absint( $product_id ) . '"', 'compare' => 'LIKE' );
	}
	$q = new WP_Query( $args );
	foreach ( $q->posts as $p ) {
		if ( dkb_can_view( $p->ID ) ) {
			return get_permalink( $p );
		}
	}
	return add_query_arg( 'dkb_s', rawurlencode( $doc_type ), dkb_archive_url() );
}

/* Refund panel notice (before the module renders). */
add_action( 'digistore_refund_render', function() {
	if ( function_exists( 'dsr_is_enabled' ) && ! dsr_is_enabled() ) {
		return;
	}
	$url = dkb_find_doc_url( 'faqs' );
	echo '<div class="dkb-checkout-help" style="margin-bottom:14px"><p><i class="fa-solid fa-book-open"></i> '
		. esc_html__( 'Before requesting a refund, check our refund policy and troubleshooting guides — most issues are fixed in minutes.', 'digistore' )
		. ' <a href="' . esc_url( $url ) . '">' . esc_html__( 'Read refund help', 'digistore' ) . '</a></p></div>';
}, 5 );

/* ------------------------------------------------------------------ */
/* 10. WhatsApp: {{docs_url}} token (product context)                  */
/* ------------------------------------------------------------------ */

add_filter( 'digistore_wa_tokens', function( $tokens ) {
	if ( function_exists( 'is_product' ) && is_product() ) {
		$pid = get_queried_object_id();
		if ( $pid && dkb_has_docs( $pid ) ) {
			$tokens['{{docs_url}}'] = dkb_product_docs_url( $pid );
		} else {
			$tokens['{{docs_url}}'] = dkb_archive_url();
		}
	} elseif ( is_singular( DKB_CPT ) ) {
		$tokens['{{docs_url}}'] = get_permalink( get_queried_object_id() );
	}
	return $tokens;
} );
