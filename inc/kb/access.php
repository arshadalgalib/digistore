<?php
/**
 * DigiStore KB — Access control (server-side enforced).
 *
 * @package DigiStore
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Can the current viewer see article $post_id?
 *
 * @param int $post_id
 * @param int $user_id 0 = current user.
 */
function dkb_can_view( $post_id, $user_id = null ) {
	$post_id = absint( $post_id );
	if ( ! $post_id || DKB_CPT !== get_post_type( $post_id ) ) {
		return false;
	}
	if ( null === $user_id ) {
		$user_id = get_current_user_id();
	}
	$user_id = absint( $user_id );

	// Staff / admins always pass (also lets agents insert links).
	if ( $user_id && function_exists( 'dsp_is_staff' ) && dsp_is_staff( $user_id ) ) {
		return true;
	}
	if ( $user_id && user_can( $user_id, 'manage_options' ) ) {
		return true;
	}

	$vis = get_post_meta( $post_id, '_dkb_visibility', true );
	if ( '' === $vis ) {
		$vis = 'public';
	}

	switch ( $vis ) {
		case 'public':
			return 'publish' === get_post_status( $post_id );
		case 'logged':
			return $user_id > 0;
		case 'staff':
			return false; // already handled above.
		case 'membership':
			if ( ! $user_id ) {
				return false;
			}
			// Membership = any completed order OR a membership role/cap.
			$user = get_userdata( $user_id );
			if ( $user && array_intersect( (array) $user->roles, array( 'administrator', 'shop_manager', 'member', 'subscriber' ) ) ) {
				// Subscribers count only if they purchased something.
				if ( in_array( 'subscriber', (array) $user->roles, true ) && ! dkb_user_has_any_purchase( $user_id ) ) {
					return false;
				}
				return true;
			}
			return dkb_user_has_any_purchase( $user_id );
		case 'purchaser':
		case 'license': // Legacy stored value: treated as purchaser (licenses removed).
			if ( ! $user_id ) {
				return false;
			}
			$products = dkb_article_products( $post_id );
			if ( empty( $products ) ) {
				return dkb_user_has_any_purchase( $user_id );
			}
			foreach ( $products as $pid ) {
				if ( dkb_user_owns_product( $user_id, $pid ) ) {
					return true;
				}
			}
			return false;
		default:
			return 'publish' === get_post_status( $post_id );
	}
}

/**
 * Exclude restricted articles from frontend queries server-side
 * (KB archives, site search, feeds — never touching WooCommerce product_cat shop queries).
 */
add_action( 'pre_get_posts', function( $q ) {
	if ( is_admin() || ! $q->is_main_query() ) {
		return;
	}
	$types = (array) $q->get( 'post_type' );
	$on_kb = in_array( DKB_CPT, $types, true )
		|| $q->is_tax( array( DKB_CAT_FALLBACK, DKB_TAG ) )
		|| '' !== (string) $q->get( 'dkb_pcat' )
		|| $q->is_post_type_archive( DKB_CPT );

	$uid = get_current_user_id();
	$is_staff = $uid && ( user_can( $uid, 'manage_options' ) || ( function_exists( 'dsp_is_staff' ) && dsp_is_staff( $uid ) ) );
	if ( $is_staff ) {
		return;
	}

	// On global site search or feeds, exclude non-public KB articles so restricted docs never leak.
	if ( ! $on_kb && ( $q->is_search() || $q->is_feed() ) ) {
		// Only apply if kb_article could be in the query (not explicitly targeting products/posts only).
		if ( empty( $types ) || in_array( 'any', $types, true ) || in_array( DKB_CPT, $types, true ) ) {
			$restricted_ids = get_posts( array(
				'post_type'      => DKB_CPT,
				'post_status'    => 'publish',
				'posts_per_page' => -1,
				'fields'         => 'ids',
				'no_found_rows'  => true,
				'meta_query'     => array(
					array(
						'key'     => '_dkb_visibility',
						'value'   => 'public',
						'compare' => '!=',
					),
				),
			) );
			$deny = array();
			foreach ( (array) $restricted_ids as $rid ) {
				if ( ! dkb_can_view( $rid, $uid ) ) {
					$deny[] = (int) $rid;
				}
			}
			if ( $deny ) {
				$not_in = array_map( 'absint', (array) $q->get( 'post__not_in' ) );
				$q->set( 'post__not_in', array_values( array_unique( array_merge( $not_in, $deny ) ) ) );
			}
		}
		return;
	}

	if ( ! $on_kb ) {
		return;
	}

	$meta = $q->get( 'meta_query' );
	if ( ! is_array( $meta ) ) {
		$meta = array();
	}
	if ( ! $uid ) {
		$meta[] = array(
			'relation' => 'OR',
			array( 'key' => '_dkb_visibility', 'value' => 'public', 'compare' => '=' ),
			array( 'key' => '_dkb_visibility', 'compare' => 'NOT EXISTS' ),
		);
		$q->set( 'meta_query', $meta );
	}
} );

/**
 * Enforce KB visibility rules on the WordPress REST API (/wp-json/wp/v2/kb-articles).
 * Prevents unauthenticated or unauthorized users from reading staff/purchaser/member docs.
 */
add_filter( 'rest_' . DKB_CPT . '_query', function( $args, $request ) {
	$uid = get_current_user_id();
	if ( $uid && ( user_can( $uid, 'manage_options' ) || ( function_exists( 'dsp_is_staff' ) && dsp_is_staff( $uid ) ) ) ) {
		return $args;
	}
	if ( ! $uid ) {
		$meta = isset( $args['meta_query'] ) && is_array( $args['meta_query'] ) ? $args['meta_query'] : array();
		$meta[] = array(
			'relation' => 'OR',
			array( 'key' => '_dkb_visibility', 'value' => 'public', 'compare' => '=' ),
			array( 'key' => '_dkb_visibility', 'compare' => 'NOT EXISTS' ),
		);
		$args['meta_query'] = $meta;
	} else {
		// Logged-in non-staff: exclude articles the current user cannot view.
		$restricted = get_posts( array(
			'post_type'      => DKB_CPT,
			'post_status'    => 'publish',
			'posts_per_page' => -1,
			'fields'         => 'ids',
			'no_found_rows'  => true,
			'meta_query'     => array(
				array( 'key' => '_dkb_visibility', 'value' => 'public', 'compare' => '!=' ),
			),
		) );
		$deny = array();
		foreach ( (array) $restricted as $rid ) {
			if ( ! dkb_can_view( $rid, $uid ) ) {
				$deny[] = (int) $rid;
			}
		}
		if ( $deny ) {
			$existing = isset( $args['post__not_in'] ) ? (array) $args['post__not_in'] : array();
			$args['post__not_in'] = array_values( array_unique( array_merge( $existing, $deny ) ) );
		}
	}
	return $args;
}, 10, 2 );

add_filter( 'rest_prepare_' . DKB_CPT, function( $response, $post, $request ) {
	if ( ! dkb_can_view( $post->ID ) ) {
		return new WP_Error(
			'dkb_rest_forbidden',
			__( 'You do not have permission to view this article.', 'digistore' ),
			array( 'status' => is_user_logged_in() ? 403 : 401 )
		);
	}
	return $response;
}, 10, 3 );

/**
 * Search + widgets must also respect per-article rights.
 */
add_filter( 'dkb_suggest_row_allowed', function( $allowed, $post_id ) {
	return $allowed && dkb_can_view( $post_id );
}, 10, 2 );

/* ------------------------------------------------------------------ */
/* Ownership helpers                                                   */
/* ------------------------------------------------------------------ */

function dkb_user_owns_product( $user_id, $product_id ) {
	$user_id    = absint( $user_id );
	$product_id = absint( $product_id );
	if ( ! $user_id || ! $product_id ) {
		return false;
	}
	if ( function_exists( 'wc_customer_bought_product' ) ) {
		// Check product + its variations.
		if ( wc_customer_bought_product( '', $user_id, $product_id ) ) {
			return true;
		}
		if ( function_exists( 'wc_get_product' ) ) {
			$p = wc_get_product( $product_id );
			if ( $p && $p->is_type( 'variable' ) ) {
				foreach ( $p->get_children() as $vid ) {
					if ( wc_customer_bought_product( '', $user_id, $vid ) ) {
						return true;
					}
				}
			}
		}
		return false;
	}
	// Fallback: downloads module rows.
	if ( function_exists( 'digistore_customer_downloads' ) ) {
		foreach ( digistore_customer_downloads( $user_id ) as $row ) {
			if ( (int) ( $row['product_id'] ?? 0 ) === $product_id ) {
				return true;
			}
		}
	}
	return false;
}

function dkb_user_has_any_purchase( $user_id ) {
	$user_id = absint( $user_id );
	if ( ! $user_id ) {
		return false;
	}
	if ( function_exists( 'wc_get_orders' ) ) {
		$ids = wc_get_orders( array( 'customer' => $user_id, 'limit' => 1, 'return' => 'ids', 'status' => array( 'completed', 'processing', 'on-hold' ) ) );
		return ! empty( $ids );
	}
	return false;
}

/**
 * Product IDs assigned to an article.
 */
function dkb_article_products( $post_id ) {
	$ids = get_post_meta( absint( $post_id ), '_dkb_products', true );
	if ( ! is_array( $ids ) ) {
		return array();
	}
	return array_values( array_unique( array_map( 'absint', array_filter( $ids ) ) ) );
}

/**
 * Products the user owns (WooCommerce).
 */
function dkb_user_products( $user_id ) {
	$user_id = absint( $user_id );
	if ( ! $user_id || ! function_exists( 'wc_get_orders' ) ) {
		return array();
	}
	$orders = wc_get_orders( array( 'customer' => $user_id, 'limit' => -1, 'status' => array( 'completed', 'processing', 'on-hold' ) ) );
	$ids    = array();
	foreach ( $orders as $order ) {
		foreach ( $order->get_items() as $item ) {
			$ids[] = absint( $item->get_product_id() );
			$vid   = absint( $item->get_variation_id() );
			if ( $vid ) {
				$ids[] = $vid;
			}
		}
	}
	return array_values( array_unique( array_filter( $ids ) ) );
}
