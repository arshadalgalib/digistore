<?php
/**
 * DigiStore — Shop query / facets / render helpers (real WooCommerce).
 *
 * @package DigiStore
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Category pill icon map (slug fragment => FA class). Filterable.
 */
function digistore_shop_cat_icon( $slug ) {
	$map = apply_filters(
		'digistore_shop_cat_icons',
		array(
			'theme'     => 'fa-brands fa-wordpress',
			'plugin'    => 'fa-solid fa-plug',
			'laravel'   => 'fa-brands fa-laravel',
			'php'       => 'fa-brands fa-php',
			'elementor' => 'fa-brands fa-elementor',
			'hoodie'    => 'fa-solid fa-shirt',
			'shirt'     => 'fa-solid fa-shirt',
			'men'       => 'fa-solid fa-person',
			'women'     => 'fa-solid fa-person-dress',
			'accessor'  => 'fa-solid fa-gem',
		)
	);
	$slug = strtolower( (string) $slug );
	foreach ( $map as $frag => $icon ) {
		if ( false !== strpos( $slug, $frag ) ) {
			return $icon;
		}
	}
	return 'fa-solid fa-tag';
}

/**
 * Normalize raw request (GET/POST) into a shop filter state array.
 */
function digistore_shop_parse_state( $raw = null ) {
	if ( null === $raw ) {
		$raw = $_GET; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	}
	$str = function( $v ) {
		return is_string( $v ) ? sanitize_text_field( wp_unslash( $v ) ) : '';
	};
	$list = function( $v ) {
		if ( is_array( $v ) ) {
			$values = array_map( function( $value ) {
				return is_scalar( $value ) ? sanitize_title( wp_unslash( (string) $value ) ) : '';
			}, $v );
			return array_values( array_unique( array_filter( $values ) ) );
		}
		$v = sanitize_text_field( wp_unslash( (string) $v ) );
		if ( '' === $v ) {
			return array();
		}
		return array_values( array_unique( array_filter( array_map( 'sanitize_title', explode( ',', $v ) ) ) ) );
	};

	$cats = $list( $raw['cat'] ?? '' );
	// BC: single data-cat values + taxonomy archive context.
	if ( isset( $raw['product_cat'] ) ) {
		$cats = array_merge( $cats, $list( $raw['product_cat'] ) );
	}
	if ( function_exists( 'is_product_category' ) && is_product_category() && ! isset( $raw['cat'] ) ) {
		$qo = get_queried_object();
		if ( $qo && ! empty( $qo->slug ) ) {
			$cats = array( $qo->slug );
		}
	}
	if ( function_exists( 'is_product_tag' ) && is_product_tag() && empty( $raw['tag'] ) && empty( $raw['tags'] ) ) {
		$qo = get_queried_object();
		if ( $qo && ! empty( $qo->slug ) ) {
			$raw['tags'] = $qo->slug;
		}
	}

	$attrs = array();
	if ( function_exists( 'wc_get_attribute_taxonomies' ) && function_exists( 'wc_attribute_taxonomy_name' ) ) {
		foreach ( wc_get_attribute_taxonomies() as $tax_obj ) {
			$tax = wc_attribute_taxonomy_name( $tax_obj->attribute_name );
			if ( isset( $raw[ $tax ] ) ) {
				$terms = $list( $raw[ $tax ] );
				if ( $terms ) {
					$attrs[ $tax ] = $terms;
				}
			}
		}
	}

	$orderby_allow = array( 'default', 'popularity', 'date', 'rating', 'price-asc', 'price-desc', 'sale' );
	$orderby       = $str( $raw['orderby'] ?? '' );
	if ( ! in_array( $orderby, $orderby_allow, true ) ) {
		$orderby = $str( get_theme_mod( 'digistore_shop_default_sort', 'default' ) );
		if ( ! in_array( $orderby, $orderby_allow, true ) ) {
			$orderby = 'default';
		}
	}

	return array(
		'q'       => $str( $raw['s'] ?? '' ),
		'cats'    => array_values( array_unique( $cats ) ),
		'tags'    => $list( $raw['tags'] ?? ( $raw['tag'] ?? '' ) ),
		'attrs'   => $attrs,
		'min'     => isset( $raw['min_price'] ) && '' !== $raw['min_price'] ? max( 0, (float) $raw['min_price'] ) : null,
		'max'     => isset( $raw['max_price'] ) && '' !== $raw['max_price'] ? max( 0, (float) $raw['max_price'] ) : null,
		'ratings' => array_values( array_filter( $list( $raw['rating'] ?? '' ), function( $r ) { return in_array( $r, array( '5', '4', '3' ), true ); } ) ),
		'stock'   => $str( $raw['stock'] ?? '' ),
		'sale'    => ! empty( $raw['onsale'] ) && '0' !== (string) $raw['onsale'],
		'orderby' => $orderby,
		'paged'   => max( 1, absint( $raw['paged'] ?? ( $raw['paged_shop'] ?? ( $raw['product-page'] ?? 1 ) ) ) ),
		'perpage' => absint( $raw['perpage'] ?? 0 ),
		'view'    => ( $str( $raw['view'] ?? '' ) === 'list' ) ? 'list' : 'grid',
	);
}

/**
 * Global catalog price bounds (minor units safe, cached 1h).
 */
function digistore_shop_price_bounds() {
	$cached = get_transient( 'digistore_shop_price_bounds' );
	if ( is_array( $cached ) ) {
		return $cached;
	}
	global $wpdb;
	$min = $wpdb->get_var(
		"SELECT MIN(CAST(pm.meta_value AS DECIMAL(12,2)))
		 FROM {$wpdb->postmeta} pm
		 INNER JOIN {$wpdb->posts} p ON p.ID = pm.post_id
		 WHERE pm.meta_key = '_price' AND pm.meta_value != ''
		   AND p.post_type IN ('product','product_variation')
		   AND p.post_status = 'publish'"
	);
	$max = $wpdb->get_var(
		"SELECT MAX(CAST(pm.meta_value AS DECIMAL(12,2)))
		 FROM {$wpdb->postmeta} pm
		 INNER JOIN {$wpdb->posts} p ON p.ID = pm.post_id
		 WHERE pm.meta_key = '_price' AND pm.meta_value != ''
		   AND p.post_type IN ('product','product_variation')
		   AND p.post_status = 'publish'"
	);
	$out = array( 'min' => $min !== null ? (float) $min : 0, 'max' => $max !== null ? (float) $max : 100 );
	if ( $out['max'] <= $out['min'] ) {
		$out['max'] = $out['min'] + 100;
	}
	set_transient( 'digistore_shop_price_bounds', $out, HOUR_IN_SECONDS );
	return $out;
}

/**
 * Invalidate cached catalog price bounds & hero stats whenever a product changes.
 */
function digistore_shop_clear_price_bounds( $post_id ) {
	if ( 'product' === get_post_type( $post_id ) || 'product_variation' === get_post_type( $post_id ) ) {
		delete_transient( 'digistore_shop_price_bounds' );
		delete_transient( 'digistore_shop_hero_stats' );
	}
}
add_action( 'save_post_product', 'digistore_shop_clear_price_bounds' );
add_action( 'woocommerce_update_product', 'digistore_shop_clear_price_bounds' );
add_action( 'woocommerce_update_product_variation', 'digistore_shop_clear_price_bounds' );

/**
 * Build WP_Query args for the shop loop from state (HPOS-safe, no direct order writes).
 */
function digistore_shop_query_args( $state, $perpage_default = 12 ) {
	$perpage = $state['perpage'] > 0 ? min( 48, $state['perpage'] ) : max( 1, absint( $perpage_default ) );

	$tax_query  = array();
	$meta_query = array( 'relation' => 'AND' );

	// Catalog visibility: hide items excluded from catalog (WC setting aware).
	if ( function_exists( 'wc_get_product_visibility_term_ids' ) ) {
		$tax_query[] = array(
			'taxonomy' => 'product_visibility',
			'field'    => 'slug',
			'terms'    => array( 'exclude-from-catalog' ),
			'operator' => 'NOT IN',
		);
	}

	if ( $state['cats'] ) {
		$tax_query[] = array(
			'taxonomy' => 'product_cat',
			'field'    => 'slug',
			'terms'    => $state['cats'],
			'operator' => 'IN',
		);
	}
	if ( $state['tags'] ) {
		$tax_query[] = array(
			'taxonomy' => 'product_tag',
			'field'    => 'slug',
			'terms'    => $state['tags'],
			'operator' => 'IN',
		);
	}
	foreach ( $state['attrs'] as $tax => $terms ) {
		if ( taxonomy_exists( $tax ) && $terms ) {
			$tax_query[] = array(
				'taxonomy' => $tax,
				'field'    => 'slug',
				'terms'    => $terms,
				'operator' => 'IN',
			);
		}
	}
	if ( $state['ratings'] ) {
		$min_rating = min( array_map( 'intval', $state['ratings'] ) );
		$meta_query[] = array(
			// WooCommerce stores the aggregate rating in _wc_average_rating.
			'key'     => '_wc_average_rating',
			'value'   => $min_rating,
			'compare' => '>=',
			'type'    => 'DECIMAL(12,2)',
		);
	}
	if ( 'instock' === $state['stock'] || 'outofstock' === $state['stock'] ) {
		$meta_query[] = array(
			'key'     => '_stock_status',
			'value'   => $state['stock'],
			'compare' => '=',
		);
	} elseif ( 'yes' === get_option( 'woocommerce_hide_out_of_stock_items' ) ) {
		// Respect the store-wide "hide out of stock items" catalog setting.
		$meta_query[] = array(
			'key'     => '_stock_status',
			'value'   => 'outofstock',
			'compare' => '!=',
		);
	}

	$args = array(
		'post_type'      => 'product',
		'post_status'    => 'publish',
		'paged'          => $state['paged'],
		'posts_per_page' => $perpage,
		'tax_query'      => $tax_query,
		'meta_query'     => count( $meta_query ) > 1 ? $meta_query : array(),
		's'              => $state['q'],
	);

	// Price range on _price (covers simple + variable parent price).
	if ( null !== $state['min'] || null !== $state['max'] ) {
		$bounds = digistore_shop_price_bounds();
		$min    = null !== $state['min'] ? $state['min'] : $bounds['min'];
		$max    = null !== $state['max'] ? $state['max'] : $bounds['max'];
		if ( $min > $max ) {
			$tmp = $min; $min = $max; $max = $tmp;
		}
		$args['meta_query'][] = array(
			'key'     => '_price',
			'value'   => array( $min, $max ),
			'compare' => 'BETWEEN',
			'type'    => 'DECIMAL(12,2)',
		);
	}

	/*
	 * Sale constraint is an AND filter: it narrows whatever else the shopper
	 * selected. It must never replace the keyword search, so it is applied
	 * through post__in while the search clause is left intact.
	 */
	if ( ( $state['sale'] || 'sale' === $state['orderby'] ) && function_exists( 'wc_get_product_ids_on_sale' ) ) {
		$on_sale_ids      = array_map( 'absint', (array) wc_get_product_ids_on_sale() );
		$args['post__in'] = $on_sale_ids ? $on_sale_ids : array( 0 );
	}

	/*
	 * Keyword search also matches SKU (exact or partial). WooCommerce's
	 * product query does the matching; the resulting IDs are OR-ed into the
	 * normal title/content search by digistore_shop_search_with_sku(), which
	 * digistore_shop_query() installs for the duration of this query only.
	 */
	if ( '' !== $state['q'] ) {
		$sku_ids = digistore_shop_sku_ids( $state['q'] );
		if ( $sku_ids ) {
			$args['digistore_sku_ids'] = $sku_ids;
		}
	}

	// Ordering (Woo-compatible).
	switch ( $state['orderby'] ) {
		case 'popularity':
			$args['meta_key'] = 'total_sales';
			$args['orderby']  = 'meta_value_num';
			$args['order']    = 'DESC';
			break;
		case 'rating':
			$args['meta_key'] = '_wc_average_rating';
			$args['orderby']  = 'meta_value_num';
			$args['order']    = 'DESC';
			break;
		case 'date':
			$args['orderby'] = 'date';
			$args['order']   = 'DESC';
			break;
		case 'price-asc':
			$args['meta_key'] = '_price';
			$args['orderby']  = 'meta_value_num';
			$args['order']    = 'ASC';
			break;
		case 'price-desc':
			$args['meta_key'] = '_price';
			$args['orderby']  = 'meta_value_num';
			$args['order']    = 'DESC';
			break;
		case 'sale':
			$args['meta_key'] = '_sale_price';
			$args['orderby']  = 'meta_value_num';
			$args['order']    = 'DESC';
			break;
		default:
			$args['orderby'] = 'menu_order title';
			$args['order']   = 'ASC';
			break;
	}

	return apply_filters( 'digistore_shop_query_args', $args, $state );
}

/**
 * Product IDs whose SKU matches a keyword (partial match, SKU search).
 *
 * Uses the WooCommerce product query (no raw postmeta SQL) and maps
 * matching variations back to their parent product so the catalog shows
 * the product a shopper can actually buy.
 *
 * @param string $keyword Search term.
 * @return int[]
 */
function digistore_shop_sku_ids( $keyword ) {
	$keyword = trim( (string) $keyword );
	if ( '' === $keyword || ! function_exists( 'wc_get_products' ) ) {
		return array();
	}

	$ids = array();
	$base = array(
		'sku'    => $keyword,
		'limit'  => 50,
		'return' => 'ids',
		'status' => 'publish',
	);

	$product_ids = wc_get_products( $base );
	foreach ( (array) $product_ids as $id ) {
		$ids[] = absint( $id );
	}

	// Variable products keep their SKU on the variation, not the parent.
	$variation_ids = wc_get_products( array_merge( $base, array( 'type' => 'variation' ) ) );
	foreach ( (array) $variation_ids as $variation_id ) {
		$variation = wc_get_product( absint( $variation_id ) );
		if ( $variation && $variation->get_parent_id() ) {
			$ids[] = absint( $variation->get_parent_id() );
		}
	}

	return array_values( array_unique( array_filter( $ids ) ) );
}

/**
 * OR SKU matches into the standard keyword search for one shop query.
 *
 * WP_Query's search clause is wrapped as ` AND ( … )`. We strip the leading
 * AND and wrap the whole expression in a single OR with the SKU IDs, which
 * avoids the brittle nested-parenthesis regex the old implementation used.
 * The filter is removed by digistore_shop_query() once the query has run.
 *
 * @param string   $search   Search SQL.
 * @param WP_Query $wp_query Current query.
 * @return string
 */
function digistore_shop_search_with_sku( $search, $wp_query ) {
	if ( '' === $search || '' === (string) $wp_query->get( 's' ) ) {
		return $search;
	}

	$ids = array_values( array_filter( array_map( 'absint', (array) $wp_query->get( 'digistore_sku_ids' ) ) ) );
	if ( ! $ids ) {
		return $search;
	}

	global $wpdb;
	$placeholders = implode( ',', array_fill( 0, count( $ids ), '%d' ) );
	$id_sql       = $wpdb->prepare( "{$wpdb->posts}.ID IN ({$placeholders})", $ids ); // phpcs:ignore WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare
	$search       = preg_replace( '/^\s*AND\s*/i', '', $search );

	return ' AND ( ' . $search . ' OR (' . $id_sql . ') )';
}

/**
 * Shop toolbar owns result count + ordering UI, so retire WooCommerce's
 * default loop-header callbacks on our archive (hooks still fire for
 * extensions, minus the duplicate markup).
 */
function digistore_shop_retire_default_loop_header() {
	if ( function_exists( 'is_shop' ) && ( is_shop() || is_product_taxonomy() || is_product_category() || is_product_tag() ) ) {
		remove_action( 'woocommerce_before_shop_loop', 'woocommerce_result_count', 20 );
		remove_action( 'woocommerce_before_shop_loop', 'woocommerce_catalog_ordering', 30 );
	}
}
add_action( 'wp', 'digistore_shop_retire_default_loop_header', 20 );

/**
 * Ensure DISTINCT rows when querying multi-row _price postmeta on variable products.
 */
function digistore_shop_distinct( $distinct ) {
	return 'DISTINCT';
}

/**
 * Run the shop query and return WP_Query (applies WC loop props for hooks compat).
 */
function digistore_shop_query( $state, $perpage_default = 12 ) {
	$args = digistore_shop_query_args( $state, $perpage_default );

	$has_sku = ! empty( $args['digistore_sku_ids'] );
	if ( $has_sku ) {
		add_filter( 'posts_search', 'digistore_shop_search_with_sku', 10, 2 );
	}
	$needs_distinct = ( null !== $state['min'] || null !== $state['max'] || in_array( $state['orderby'], array( 'price-asc', 'price-desc' ), true ) );
	if ( $needs_distinct ) {
		add_filter( 'posts_distinct', 'digistore_shop_distinct', 10 );
	}

	$q = new WP_Query( $args );

	if ( $has_sku ) {
		remove_filter( 'posts_search', 'digistore_shop_search_with_sku', 10 );
	}
	if ( $needs_distinct ) {
		remove_filter( 'posts_distinct', 'digistore_shop_distinct', 10 );
	}

	if ( function_exists( 'wc_setup_loop' ) ) {
		wc_setup_loop(
			array(
				'name'         => 'digistore_shop',
				'is_shortcode' => false,
				'is_search'    => '' !== $state['q'],
				'is_paginated' => true,
				'total'        => $q->found_posts,
				'total_pages'  => $q->max_num_pages,
				'per_page'     => $q->get( 'posts_per_page' ),
				'current_page' => max( 1, $q->get( 'paged' ) ),
			)
		);
	}
	return $q;
}

/**
 * Category pills data: top-level + children with counts, plus All.
 */
function digistore_shop_pills() {
	$terms = get_terms(
		array(
			'taxonomy'   => 'product_cat',
			'hide_empty' => true,
			'orderby'    => 'menu_order',
			'order'      => 'ASC',
		)
	);
	if ( is_wp_error( $terms ) ) {
		return array( 'total' => (int) wp_count_posts( 'product' )->publish, 'items' => array() );
	}
	$total = (int) wp_count_posts( 'product' )->publish;
	$out   = array();
	foreach ( $terms as $t ) {
		if ( $t->parent ) {
			continue; // pills show parents; children live in rail.
		}
		$out[] = array(
			'slug'  => $t->slug,
			'label' => $t->name,
			'count' => (int) $t->count,
			'icon'  => digistore_shop_cat_icon( $t->slug ),
			'kids'  => array(),
		);
		foreach ( $terms as $k ) {
			if ( (int) $k->parent === (int) $t->term_id ) {
				$out[ count( $out ) - 1 ]['kids'][] = array(
					'slug'  => $k->slug,
					'label' => $k->name,
					'count' => (int) $k->count,
				);
			}
		}
	}
	return array( 'total' => (int) $total, 'items' => $out );
}

/**
 * Rail filter definition: order + availability driven by Customizer.
 */
function digistore_shop_filter_groups() {
	$order = array_filter( array_map( 'trim', explode( ',', (string) get_theme_mod( 'digistore_shop_filter_order', 'search,cats,price,rating,attrs,tags,stock,sale' ) ) ) );
	$all   = array( 'search', 'cats', 'price', 'rating', 'attrs', 'tags', 'stock', 'sale' );
	$groups = array();
	foreach ( $order as $g ) {
		if ( in_array( $g, $all, true ) && get_theme_mod( 'digistore_shop_show_' . $g, true ) ) {
			$groups[] = $g;
		}
	}
	foreach ( $all as $g ) {
		if ( ! in_array( $g, $groups, true ) && get_theme_mod( 'digistore_shop_show_' . $g, true ) ) {
			$groups[] = $g;
		}
	}
	return $groups;
}

/**
 * Attribute filters: only attributes that have terms on published products.
 */
function digistore_shop_attr_filters() {
	$out = array();
	if ( ! function_exists( 'wc_get_attribute_taxonomies' ) || ! function_exists( 'wc_attribute_taxonomy_name' ) ) {
		return $out;
	}
	foreach ( wc_get_attribute_taxonomies() as $tax_obj ) {
		$tax = wc_attribute_taxonomy_name( $tax_obj->attribute_name );
		if ( ! taxonomy_exists( $tax ) ) {
			continue;
		}
		$terms = get_terms( array( 'taxonomy' => $tax, 'hide_empty' => true, 'number' => 30 ) );
		if ( is_wp_error( $terms ) || ! $terms ) {
			continue;
		}
		$out[] = array(
			'tax'   => $tax,
			'label' => $tax_obj->attribute_label,
			'terms' => $terms,
		);
	}
	return $out;
}

/**
 * Render product cards HTML for a WP_Query (buffered, uses WC-aware card part).
 */
function digistore_shop_cards_html( $query ) {
	ob_start();
	if ( $query->have_posts() ) {
		$i = 0;
		while ( $query->have_posts() ) {
			$query->the_post();
			get_template_part( 'template-parts/product/card', null, array( 'is_post' => true, 'index' => $i++ ) );
		}
		wp_reset_postdata();
	}
	return ob_get_clean();
}

/**
 * Render shop pagination (real counts, filtered-state preserving).
 */
function digistore_shop_pager_html( $query, $state ) {
	$total_pages = max( 1, (int) $query->max_num_pages );
	$paged       = max( 1, (int) $query->get( 'paged' ) );
	if ( $total_pages <= 1 ) {
		return '';
	}
	$base = remove_query_arg( array( 'paged', 'paged_shop', 'product-page' ) );
	$out  = '';
	$out .= '<button type="button" data-pg="' . ( $paged - 1 ) . '"' . ( 1 === $paged ? ' disabled' : '' ) . ' aria-label="' . esc_attr__( 'Previous page', 'digistore' ) . '"><i class="fa-solid fa-chevron-left"></i></button>';
	$set = array_unique( array( 1, $total_pages, $paged, $paged - 1, $paged + 1 ) );
	sort( $set );
	$prev = 0;
	foreach ( $set as $n ) {
		if ( $n < 1 || $n > $total_pages ) {
			continue;
		}
		if ( $prev && $n - $prev > 1 ) {
			$out .= '<span class="dots">…</span>';
		}
		$out .= '<button type="button" data-pg="' . (int) $n . '"' . ( $n === $paged ? ' class="on" aria-current="page"' : '' ) . '>' . (int) $n . '</button>';
		$prev = $n;
	}
	$out .= '<button type="button" data-pg="' . ( $paged + 1 ) . '"' . ( $paged === $total_pages ? ' disabled' : '' ) . ' aria-label="' . esc_attr__( 'Next page', 'digistore' ) . '"><i class="fa-solid fa-chevron-right"></i></button>';
	$out .= '<p class="pager__info">' . esc_html( sprintf( __( 'Page %1$d of %2$d', 'digistore' ), $paged, $total_pages ) ) . '</p>';
	return $out;
}
