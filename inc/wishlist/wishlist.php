<?php
/**
 * DigiStore — Advanced Wishlist (collections, share, compare, price alerts)
 *
 * Builds on the existing flat wishlist (`digistore_wishlist` user meta +
 * localStorage guests). The flat list is kept as the aggregate so every
 * existing integration keeps working; collections add folders, sharing and
 * per-item alerts on top.
 *
 * @package DigiStore
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'DSW_VERSION', '1.0.0' );
define( 'DSW_NONCE', 'digistore_wishlist' );

function dsw_is_enabled() {
	return (bool) apply_filters( 'dsw_enabled', (bool) get_theme_mod( 'dsw_enabled', true ) );
}

/* ------------------------------------------------------------------ */
/* Collections                                                           */
/* ------------------------------------------------------------------ */

function dsw_cols( $user_id ) {
	$user_id = absint( $user_id );
	$cols    = get_user_meta( $user_id, 'digistore_wishlist_cols', true );
	if ( ! is_array( $cols ) || empty( $cols ) ) {
		$flat = function_exists( 'digistore_wishlist_ids' ) ? digistore_wishlist_ids( $user_id ) : array();
		$cols = array(
			'default' => array(
				'name'   => __( 'Wishlist', 'digistore' ),
				'ids'    => array_values( array_map( 'absint', array_filter( $flat ) ) ),
				'public' => 0,
				'token'  => '',
			),
		);
		update_user_meta( $user_id, 'digistore_wishlist_cols', $cols );
	}
	// Sanitize shape.
	foreach ( $cols as $cid => $col ) {
		if ( ! is_array( $col ) ) {
			unset( $cols[ $cid ] );
			continue;
		}
		$cols[ $cid ] = array(
			'name'   => isset( $col['name'] ) ? mb_substr( sanitize_text_field( $col['name'] ), 0, 60 ) : __( 'Collection', 'digistore' ),
			'ids'    => array_values( array_unique( array_map( 'absint', array_filter( (array) ( $col['ids'] ?? array() ) ) ) ) ),
			'public' => ! empty( $col['public'] ) ? 1 : 0,
			'token'  => isset( $col['token'] ) ? sanitize_key( $col['token'] ) : '',
		);
	}
	if ( ! isset( $cols['default'] ) ) {
		$cols = array_merge( array( 'default' => array( 'name' => __( 'Wishlist', 'digistore' ), 'ids' => array(), 'public' => 0, 'token' => '' ) ), $cols );
	}
	return apply_filters( 'dsw_cols', $cols, $user_id );
}

function dsw_save_cols( $user_id, $cols ) {
	$user_id = absint( $user_id );
	update_user_meta( $user_id, 'digistore_wishlist_cols', $cols );
	// Keep the flat aggregate in sync for legacy integrations.
	$all = array();
	foreach ( $cols as $col ) {
		$all = array_merge( $all, (array) ( $col['ids'] ?? array() ) );
	}
	$all = array_values( array_unique( array_map( 'absint', array_filter( $all ) ) ) );
	if ( function_exists( 'digistore_wishlist_save' ) ) {
		digistore_wishlist_save( $user_id, $all );
	} else {
		update_user_meta( $user_id, 'digistore_wishlist', $all );
	}
	dsw_snapshot_prices( $user_id, $all );
	return $cols;
}

/**
 * Merge externally synced flat IDs (e.g. localStorage sync) into default.
 */
function dsw_merge_flat( $user_id ) {
	$user_id = absint( $user_id );
	if ( ! $user_id || ! function_exists( 'digistore_wishlist_ids' ) ) {
		return;
	}
	$flat = digistore_wishlist_ids( $user_id );
	$cols = dsw_cols( $user_id );
	$have = array();
	foreach ( $cols as $col ) {
		$have = array_merge( $have, $col['ids'] );
	}
	$missing = array_diff( $flat, $have );
	if ( $missing ) {
		$cols['default']['ids'] = array_values( array_unique( array_merge( $cols['default']['ids'], array_map( 'absint', $missing ) ) ) );
		dsw_save_cols( $user_id, $cols );
	}
}

function dsw_add( $user_id, $product_id, $col = 'default' ) {
	$user_id    = absint( $user_id );
	$product_id = absint( $product_id );
	if ( ! $user_id || ! $product_id || 'product' !== get_post_type( $product_id ) || 'publish' !== get_post_status( $product_id ) ) {
		return false;
	}
	$cols = dsw_cols( $user_id );
	if ( ! isset( $cols[ $col ] ) ) {
		$col = 'default';
	}
	if ( ! in_array( $product_id, $cols[ $col ]['ids'], true ) ) {
		$cols[ $col ]['ids'][] = $product_id;
	}
	dsw_save_cols( $user_id, $cols );
	return true;
}

function dsw_remove( $user_id, $product_id, $col = '' ) {
	$user_id    = absint( $user_id );
	$product_id = absint( $product_id );
	$cols       = dsw_cols( $user_id );
	foreach ( $cols as $cid => $c ) {
		if ( '' !== $col && $cid !== $col ) {
			continue;
		}
		$cols[ $cid ]['ids'] = array_values( array_diff( $c['ids'], array( $product_id ) ) );
	}
	dsw_save_cols( $user_id, $cols );
	return true;
}

function dsw_move( $user_id, $product_id, $from, $to ) {
	$user_id    = absint( $user_id );
	$product_id = absint( $product_id );
	$cols       = dsw_cols( $user_id );
	if ( ! isset( $cols[ $to ] ) ) {
		return false;
	}
	if ( '' !== $from && isset( $cols[ $from ] ) ) {
		$cols[ $from ]['ids'] = array_values( array_diff( $cols[ $from ]['ids'], array( $product_id ) ) );
	} else {
		foreach ( $cols as $cid => $c ) {
			$cols[ $cid ]['ids'] = array_values( array_diff( $c['ids'], array( $product_id ) ) );
		}
	}
	if ( ! in_array( $product_id, $cols[ $to ]['ids'], true ) ) {
		$cols[ $to ]['ids'][] = $product_id;
	}
	dsw_save_cols( $user_id, $cols );
	return true;
}

function dsw_create_col( $user_id, $name ) {
	$user_id = absint( $user_id );
	$name    = mb_substr( sanitize_text_field( $name ), 0, 60 );
	if ( '' === $name ) {
		return false;
	}
	$cols = dsw_cols( $user_id );
	$cid  = 'c' . wp_generate_password( 8, false );
	$cols[ $cid ] = array( 'name' => $name, 'ids' => array(), 'public' => 0, 'token' => '' );
	dsw_save_cols( $user_id, $cols );
	return $cid;
}

function dsw_rename_col( $user_id, $cid, $name ) {
	$user_id = absint( $user_id );
	$cid     = sanitize_key( $cid );
	$name    = mb_substr( sanitize_text_field( $name ), 0, 60 );
	$cols    = dsw_cols( $user_id );
	if ( ! isset( $cols[ $cid ] ) || '' === $name ) {
		return false;
	}
	$cols[ $cid ]['name'] = $name;
	dsw_save_cols( $user_id, $cols );
	return true;
}

function dsw_delete_col( $user_id, $cid ) {
	$user_id = absint( $user_id );
	$cid     = sanitize_key( $cid );
	$cols    = dsw_cols( $user_id );
	if ( ! isset( $cols[ $cid ] ) || 'default' === $cid ) {
		return false;
	}
	// Items fall back to the default collection (never silently lost).
	$cols['default']['ids'] = array_values( array_unique( array_merge( $cols['default']['ids'], $cols[ $cid ]['ids'] ) ) );
	if ( $cols[ $cid ]['token'] ) {
		dsw_share_unmap( $cols[ $cid ]['token'] );
	}
	unset( $cols[ $cid ] );
	dsw_save_cols( $user_id, $cols );
	return true;
}

/* ------------------------------------------------------------------ */
/* Sharing                                                               */
/* ------------------------------------------------------------------ */

function dsw_share_map( $token = '', $user_id = 0, $col = '' ) {
	$map = get_option( 'dsw_share_map', array() );
	if ( ! is_array( $map ) ) {
		$map = array();
	}
	if ( '' !== $token && 0 === $user_id ) {
		return isset( $map[ $token ] ) ? $map[ $token ] : false;
	}
	if ( '' !== $token ) {
		$map[ $token ] = array( 'user' => absint( $user_id ), 'col' => sanitize_key( $col ) );
		update_option( 'dsw_share_map', $map, false );
	}
	return $map;
}

function dsw_share_unmap( $token ) {
	$map = get_option( 'dsw_share_map', array() );
	if ( isset( $map[ $token ] ) ) {
		unset( $map[ $token ] );
		update_option( 'dsw_share_map', $map, false );
	}
}

function dsw_toggle_public( $user_id, $cid, $on ) {
	$user_id = absint( $user_id );
	$cid     = sanitize_key( $cid );
	$cols    = dsw_cols( $user_id );
	if ( ! isset( $cols[ $cid ] ) || ! get_theme_mod( 'dsw_allow_share', true ) ) {
		return false;
	}
	if ( $on ) {
		if ( '' === $cols[ $cid ]['token'] ) {
			$cols[ $cid ]['token'] = strtolower( wp_generate_password( 16, false ) );
		}
		$cols[ $cid ]['public'] = 1;
		dsw_share_map( $cols[ $cid ]['token'], $user_id, $cid );
	} else {
		$cols[ $cid ]['public'] = 0;
		if ( $cols[ $cid ]['token'] ) {
			dsw_share_unmap( $cols[ $cid ]['token'] );
		}
	}
	dsw_save_cols( $user_id, $cols );
	return true;
}

function dsw_share_url( $token ) {
	return add_query_arg( array( 'dsw_share' => sanitize_key( $token ) ), home_url( '/' ) );
}

/* Public shared view (no login required). */
add_action( 'template_redirect', function() {
	if ( empty( $_GET['dsw_share'] ) ) {
		return;
	}
	$token = sanitize_key( $_GET['dsw_share'] );
	$ref   = dsw_share_map( $token );
	if ( ! $ref ) {
		wp_die( esc_html__( 'This wishlist link is invalid.', 'digistore' ), 404 );
	}
	$cols = dsw_cols( absint( $ref['user'] ) );
	$cid  = $ref['col'];
	if ( ! isset( $cols[ $cid ] ) || empty( $cols[ $cid ]['public'] ) || $cols[ $cid ]['token'] !== $token ) {
		wp_die( esc_html__( 'This wishlist is no longer shared.', 'digistore' ), 410 );
	}
	$owner = get_userdata( absint( $ref['user'] ) );
	$ids   = array_filter( $cols[ $cid ]['ids'], function( $pid ) {
		return 'product' === get_post_type( $pid ) && 'publish' === get_post_status( $pid );
	} );
	nocache_headers();
	get_header();
	?>
	<div class="wrap dsw-shared" style="padding:48px 0 96px;max-width:1100px">
		<p class="eyebrow"><?php esc_html_e( 'Shared wishlist', 'digistore' ); ?></p>
		<h1><?php echo esc_html( $cols[ $cid ]['name'] ); ?></h1>
		<p style="color:var(--text-2)"><?php echo esc_html( $owner ? sprintf( __( 'Curated by %s · %d items', 'digistore' ), $owner->display_name, count( $ids ) ) : '' ); ?></p>
		<div class="wgrid">
			<?php
			foreach ( $ids as $pid ) {
				echo function_exists( 'digistore_wishlist_card_html' ) ? digistore_wishlist_card_html( $pid, true ) : ''; // phpcs:ignore
			}
			if ( empty( $ids ) ) {
				echo '<p>' . esc_html__( 'This collection is empty.', 'digistore' ) . '</p>';
			}
			?>
		</div>
	</div>
	<?php
	get_footer();
	exit;
} );

/* ------------------------------------------------------------------ */
/* Price snapshots + alerts (drops, restocks, new versions)              */
/* ------------------------------------------------------------------ */

function dsw_price_of( $product_id ) {
	$product = function_exists( 'wc_get_product' ) ? wc_get_product( $product_id ) : null;
	if ( ! $product ) {
		return false;
	}
	return array( 'price' => (float) $product->get_price(), 'regular' => (float) $product->get_regular_price(), 'sale' => $product->is_on_sale(), 'stock' => $product->is_in_stock() );
}

function dsw_snapshot_prices( $user_id, $ids = array() ) {
	$user_id = absint( $user_id );
	if ( ! $user_id ) {
		return;
	}
	if ( empty( $ids ) ) {
		$cols = dsw_cols( $user_id );
		foreach ( $cols as $col ) {
			$ids = array_merge( $ids, $col['ids'] );
		}
	}
	$snap = get_user_meta( $user_id, 'digistore_wishlist_prices', true );
	if ( ! is_array( $snap ) ) {
		$snap = array();
	}
	foreach ( array_unique( array_map( 'absint', $ids ) ) as $pid ) {
		$info = dsw_price_of( $pid );
		if ( false === $info ) {
			unset( $snap[ $pid ] );
			continue;
		}
		if ( ! isset( $snap[ $pid ] ) ) {
			$snap[ $pid ] = $info; // First sight — baseline, no alert.
		}
	}
	update_user_meta( $user_id, 'digistore_wishlist_prices', $snap );
}

/**
 * Compare snapshots with live prices; notify on drops + restocks.
 * Returns number of alerts created.
 */
function dsw_check_alerts( $user_id ) {
	$user_id = absint( $user_id );
	if ( ! $user_id || ! function_exists( 'dsn_notify' ) ) {
		return 0;
	}
	$snap = get_user_meta( $user_id, 'digistore_wishlist_prices', true );
	if ( ! is_array( $snap ) || empty( $snap ) ) {
		dsw_snapshot_prices( $user_id );
		return 0;
	}
	$alerts   = 0;
	$min_drop = max( 0, (float) get_theme_mod( 'dsw_drop_threshold', 0 ) );
	foreach ( $snap as $pid => $old ) {
		$pid  = absint( $pid );
		$live = dsw_price_of( $pid );
		if ( false === $live ) {
			continue;
		}
		$product = function_exists( 'wc_get_product' ) ? wc_get_product( $pid ) : null;
		$url     = get_permalink( $pid );
		if ( $live['price'] < (float) ( $old['price'] ?? 0 ) - 0.0001 ) {
			$drop = (float) ( $old['price'] ?? 0 ) - $live['price'];
			if ( $drop >= $min_drop ) {
				$now_txt = function_exists( 'wc_price' ) ? html_entity_decode( wp_strip_all_tags( wc_price( $live['price'] ) ), ENT_QUOTES, 'UTF-8' ) : digistore_format_price( $live['price'] );
				$was_txt = function_exists( 'wc_price' ) ? html_entity_decode( wp_strip_all_tags( wc_price( (float) ( $old['price'] ?? 0 ) ) ), ENT_QUOTES, 'UTF-8' ) : digistore_format_price( (float) ( $old['price'] ?? 0 ) );
				dsn_notify(
					$user_id,
					'wishlist',
					sprintf( __( 'Price drop: %s', 'digistore' ), $product ? $product->get_name() : get_the_title( $pid ) ),
					sprintf( __( 'Now %s (was %s).', 'digistore' ), $now_txt, $was_txt ),
					array( 'object_type' => 'product', 'object_id' => $pid, 'action_url' => $url )
				);
				$alerts++;
			}
		}
		if ( empty( $old['stock'] ) && ! empty( $live['stock'] ) ) {
			dsn_notify(
				$user_id,
				'wishlist',
				sprintf( __( 'Back in stock: %s', 'digistore' ), $product ? $product->get_name() : get_the_title( $pid ) ),
				__( 'An item from your wishlist is available again.', 'digistore' ),
				array( 'object_type' => 'product', 'object_id' => $pid, 'action_url' => $url )
			);
			$alerts++;
		}
		$snap[ $pid ] = $live;
	}
	update_user_meta( $user_id, 'digistore_wishlist_prices', $snap );
	return $alerts;
}


/* Daily cron for price/restock checks. */
add_action( 'init', function() {
	if ( ! wp_next_scheduled( 'dsw_daily_check' ) ) {
		wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', 'dsw_daily_check' );
	}
}, 30 );

add_action( 'dsw_daily_check', function() {
	$uids = get_users( array( 'meta_key' => 'digistore_wishlist', 'fields' => 'ID', 'number' => 200 ) );
	foreach ( (array) $uids as $uid ) {
		dsw_check_alerts( absint( is_object( $uid ) ? $uid->ID : $uid ) );
	}
} );

/* ------------------------------------------------------------------ */
/* Header icon                                                           */
/* ------------------------------------------------------------------ */

function dsw_count( $user_id = 0 ) {
	if ( $user_id ) {
		$cols = dsw_cols( $user_id );
		$all  = array();
		foreach ( $cols as $col ) {
			$all = array_merge( $all, $col['ids'] );
		}
		return count( array_unique( $all ) );
	}
	return 0;
}

function dsw_header_icon() {
	if ( ! dsw_is_enabled() || ! get_theme_mod( 'dsw_show_header_icon', true ) ) {
		return;
	}
	$count = is_user_logged_in() ? dsw_count( get_current_user_id() ) : 0;
	$url   = function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'myaccount' ) : home_url( '/my-account/' );
	$url   = add_query_arg( array( 'acc' => 'wishlist' ), $url );
	?>
	<a class="icon-btn dsw-hdr" href="<?php echo esc_url( $url ); ?>" aria-label="<?php esc_attr_e( 'Wishlist', 'digistore' ); ?>">
		<i class="fa-regular fa-heart" aria-hidden="true"></i>
		<?php if ( $count > 0 ) : ?><span class="badge-dot" id="dswCount"><?php echo esc_html( $count ); ?></span><?php endif; ?>
	</a>
	<?php
}

/* ------------------------------------------------------------------ */
/* AJAX                                                                  */
/* ------------------------------------------------------------------ */

function dsw_verify() {
	$nonce = isset( $_REQUEST['nonce'] ) ? wp_unslash( $_REQUEST['nonce'] ) : '';
	if ( '' === $nonce && isset( $_REQUEST['_wpnonce'] ) ) {
		$nonce = wp_unslash( $_REQUEST['_wpnonce'] );
	}
	if ( ! wp_verify_nonce( $nonce, DSW_NONCE ) ) {
		wp_send_json_error( array( 'message' => __( 'Security check failed.', 'digistore' ) ), 403 );
	}
	if ( ! is_user_logged_in() ) {
		wp_send_json_error( array( 'message' => __( 'Please log in.', 'digistore' ) ), 401 );
	}
}

add_action( 'wp_ajax_dsw_add', function() {
	dsw_verify();
	$ok = dsw_add( get_current_user_id(), absint( $_POST['product_id'] ?? 0 ), sanitize_key( $_POST['col'] ?? 'default' ) );
	$ok ? wp_send_json_success( array( 'count' => dsw_count( get_current_user_id() ) ) ) : wp_send_json_error( array( 'message' => __( 'Could not add to wishlist.', 'digistore' ) ), 400 );
} );

add_action( 'wp_ajax_dsw_remove', function() {
	dsw_verify();
	dsw_remove( get_current_user_id(), absint( $_POST['product_id'] ?? 0 ), sanitize_key( $_POST['col'] ?? '' ) );
	wp_send_json_success( array( 'count' => dsw_count( get_current_user_id() ) ) );
} );

add_action( 'wp_ajax_dsw_move', function() {
	dsw_verify();
	$ok = dsw_move( get_current_user_id(), absint( $_POST['product_id'] ?? 0 ), sanitize_key( $_POST['from'] ?? '' ), sanitize_key( $_POST['to'] ?? '' ) );
	$ok ? wp_send_json_success( array() ) : wp_send_json_error( array( 'message' => __( 'Could not move item.', 'digistore' ) ), 400 );
} );

add_action( 'wp_ajax_dsw_col', function() {
	dsw_verify();
	$uid = get_current_user_id();
	$op  = sanitize_key( $_POST['op'] ?? '' );
	if ( 'create' === $op ) {
		$cid = dsw_create_col( $uid, sanitize_text_field( wp_unslash( $_POST['name'] ?? '' ) ) );
		$cid ? wp_send_json_success( array( 'col' => $cid ) ) : wp_send_json_error( array( 'message' => __( 'Name required.', 'digistore' ) ), 400 );
	} elseif ( 'rename' === $op ) {
		$ok = dsw_rename_col( $uid, sanitize_key( $_POST['col'] ?? '' ), sanitize_text_field( wp_unslash( $_POST['name'] ?? '' ) ) );
		$ok ? wp_send_json_success( array() ) : wp_send_json_error( array( 'message' => __( 'Could not rename.', 'digistore' ) ), 400 );
	} elseif ( 'delete' === $op ) {
		$ok = dsw_delete_col( $uid, sanitize_key( $_POST['col'] ?? '' ) );
		$ok ? wp_send_json_success( array() ) : wp_send_json_error( array( 'message' => __( 'Could not delete.', 'digistore' ) ), 400 );
	} elseif ( 'share' === $op ) {
		$ok = dsw_toggle_public( $uid, sanitize_key( $_POST['col'] ?? '' ), ! empty( $_POST['on'] ) );
		if ( ! $ok ) {
			wp_send_json_error( array( 'message' => __( 'Sharing is disabled.', 'digistore' ) ), 400 );
		}
		$cols  = dsw_cols( $uid );
		$token = $cols[ sanitize_key( $_POST['col'] ?? '' ) ]['token'] ?? '';
		wp_send_json_success( array( 'url' => $token ? dsw_share_url( $token ) : '' ) );
	}
	wp_send_json_error( array( 'message' => __( 'Unknown action.', 'digistore' ) ), 400 );
} );

/* Enriched data for the account panel (collections, badges, compare). */
add_action( 'wp_ajax_dsw_data', function() {
	dsw_verify();
	$uid = get_current_user_id();
	dsw_merge_flat( $uid );
	// Capture baseline price snapshot BEFORE dsw_check_alerts() updates it so dropPct is accurate.
	$snap_before = get_user_meta( $uid, 'digistore_wishlist_prices', true );
	if ( ! is_array( $snap_before ) ) {
		$snap_before = array();
	}
	dsw_check_alerts( $uid );
	$cols = dsw_cols( $uid );
	$out_cols = array();
	foreach ( $cols as $cid => $c ) {
		$out_cols[] = array(
			'id'     => $cid,
			'name'   => $c['name'],
			'count'  => count( $c['ids'] ),
			'ids'    => array_values( $c['ids'] ),
			'public' => (int) $c['public'],
			'url'    => $c['token'] ? dsw_share_url( $c['token'] ) : '',
		);
	}
	$enrich = array();
	$all = array();
	foreach ( $cols as $c ) {
		$all = array_merge( $all, $c['ids'] );
	}
	foreach ( array_unique( $all ) as $pid ) {
		$product = function_exists( 'wc_get_product' ) ? wc_get_product( $pid ) : null;
		if ( ! $product ) {
			continue;
		}
		$regular  = (float) $product->get_regular_price();
		$price    = (float) $product->get_price();
		$old      = isset( $snap_before[ $pid ]['price'] ) ? (float) $snap_before[ $pid ]['price'] : $price;
		$ref_high = max( $old, $product->is_on_sale() ? $regular : 0.0 );
		$enrich[ $pid ] = array(
			'title'    => $product->get_name(),
			'url'      => get_permalink( $pid ),
			'img'      => get_the_post_thumbnail_url( $pid, 'medium' ),
			'cat'      => ($t = get_the_terms( $pid, 'product_cat' )) && ! is_wp_error( $t ) ? $t[0]->name : '',
			'price'    => $price,
			'priceHtml'=> $product->get_price_html(),
			'sale'     => $product->is_on_sale(),
			'dropPct'  => $ref_high > $price && $ref_high > 0 ? round( ( $ref_high - $price ) / $ref_high * 100 ) : 0,
			'rating'   => (float) $product->get_average_rating(),
			'reviews'  => (int) $product->get_review_count(),
			'stock'    => $product->is_in_stock(),
			'version'  => function_exists( 'dsh_version' ) ? dsh_version( $pid ) : get_post_meta( $pid, '_product_version', true ),
			'updated'  => get_post_modified_time( get_option( 'date_format' ), false, $pid ),
			'addUrl'   => ( $product->is_type( 'simple' ) && $product->is_purchasable() && $product->is_in_stock() ) ? esc_url_raw( add_query_arg( 'add-to-cart', $pid, function_exists( 'wc_get_cart_url' ) ? wc_get_cart_url() : home_url( '/' ) ) ) : '',
		);
	}
	wp_send_json_success( array( 'cols' => $out_cols, 'enrich' => $enrich, 'nonce' => wp_create_nonce( DSW_NONCE ) ) );
} );
