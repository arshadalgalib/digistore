<?php
/**
 * DigiStore KB — Post types & taxonomies.
 *
 * @package DigiStore
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function dkb_register_post_types() {
	register_post_type( DKB_CPT, array(
		'labels' => array(
			'name'               => __( 'Knowledge Base', 'digistore' ),
			'singular_name'      => __( 'Article', 'digistore' ),
			'add_new'            => __( 'Add Article', 'digistore' ),
			'add_new_item'       => __( 'Add New Article', 'digistore' ),
			'edit_item'          => __( 'Edit Article', 'digistore' ),
			'new_item'           => __( 'New Article', 'digistore' ),
			'view_item'          => __( 'View Article', 'digistore' ),
			'search_items'       => __( 'Search Articles', 'digistore' ),
			'not_found'          => __( 'No articles found.', 'digistore' ),
			'not_found_in_trash' => __( 'No articles found in Trash.', 'digistore' ),
			'all_items'          => __( 'All Articles', 'digistore' ),
			'menu_name'          => __( 'Knowledge Base', 'digistore' ),
		),
		'public'              => true,
		'publicly_queryable'  => true,
		'show_ui'             => true,
		'show_in_menu'        => true,
		'menu_position'       => 6,
		'menu_icon'           => 'dashicons-book-alt',
		'has_archive'         => 'docs',
		'rewrite'             => array( 'slug' => 'docs', 'with_front' => false ),
		'supports'            => array( 'title', 'editor', 'thumbnail', 'excerpt', 'author', 'revisions', 'page-attributes' ),
		'show_in_rest'        => true,
		'rest_base'           => 'kb-articles',
		'capability_type'     => 'post',
		'taxonomies'          => array(),
	) );

	if ( taxonomy_exists( 'product_cat' ) ) {
		// WooCommerce is the source of truth: attach articles to product_cat.
		// Shop archives keep their own URLs; KB category pages live under
		// /docs-category/<slug>/ via the rewrite rules below.
		register_taxonomy_for_object_type( 'product_cat', DKB_CPT );
	} else {
		register_taxonomy( DKB_CAT_FALLBACK, array( DKB_CPT ), array(
			'labels' => array(
				'name'          => __( 'KB Categories', 'digistore' ),
				'singular_name' => __( 'KB Category', 'digistore' ),
				'search_items'  => __( 'Search Categories', 'digistore' ),
				'all_items'     => __( 'All Categories', 'digistore' ),
				'edit_item'     => __( 'Edit Category', 'digistore' ),
				'add_new_item'  => __( 'Add New Category', 'digistore' ),
				'menu_name'     => __( 'Categories', 'digistore' ),
			),
			'hierarchical'      => true, // categories + subcategories.
			'public'            => true,
			'show_ui'           => true,
			'show_admin_column' => true,
			'query_var'         => true,
			'rewrite'           => array( 'slug' => 'docs-category', 'with_front' => false, 'hierarchical' => true ),
			'show_in_rest'      => true,
			'rest_base'         => 'kb-categories',
		) );
	}

	register_taxonomy( DKB_TAG, array( DKB_CPT ), array(
		'labels' => array(
			'name'          => __( 'KB Tags', 'digistore' ),
			'singular_name' => __( 'KB Tag', 'digistore' ),
			'search_items'  => __( 'Search Tags', 'digistore' ),
			'all_items'     => __( 'All Tags', 'digistore' ),
			'menu_name'     => __( 'Tags', 'digistore' ),
		),
		'hierarchical'      => false,
		'public'            => true,
		'show_ui'           => true,
		'show_admin_column' => true,
		'query_var'         => true,
		'rewrite'           => array( 'slug' => 'docs-tag', 'with_front' => false ),
		'show_in_rest'      => true,
	) );
}
add_action( 'init', 'dkb_register_post_types', 6 );

/**
 * Doc-type pseudo taxonomy via meta (kept filterable):
 * getting-started, installation, configuration, troubleshooting,
 * changelog, updates, faqs.
 */
function dkb_doc_types() {
	return apply_filters( 'dkb_doc_types', array(
		'getting-started' => __( 'Getting Started', 'digistore' ),
		'installation'    => __( 'Installation Guide', 'digistore' ),
		'configuration'   => __( 'Configuration', 'digistore' ),
		'troubleshooting' => __( 'Troubleshooting', 'digistore' ),
		'changelog'       => __( 'Changelog', 'digistore' ),
		'updates'         => __( 'Updates', 'digistore' ),
		'faqs'            => __( 'FAQs', 'digistore' ),
	) );
}

function dkb_visibilities() {
	return apply_filters( 'dkb_visibilities', array(
		'public'        => __( 'Public', 'digistore' ),
		'logged'        => __( 'Logged-in users', 'digistore' ),
		'purchaser'     => __( 'Product purchasers', 'digistore' ),
		'membership'    => __( 'Membership only', 'digistore' ),
		'staff'         => __( 'Support staff only', 'digistore' ),
	) );
}

function dkb_statuses() {
	return apply_filters( 'dkb_statuses', array(
		'current' => __( 'Current', 'digistore' ),
		'review'  => __( 'Review Required', 'digistore' ),
		'outdated'=> __( 'Outdated', 'digistore' ),
	) );
}

function dkb_difficulties() {
	return apply_filters( 'dkb_difficulties', array(
		'beginner'     => __( 'Beginner', 'digistore' ),
		'intermediate' => __( 'Intermediate', 'digistore' ),
		'advanced'     => __( 'Advanced', 'digistore' ),
	) );
}

/**
 * Flush rewrites on theme switch (cheap, once).
 */
add_action( 'after_switch_theme', function() {
	dkb_register_post_types();
	flush_rewrite_rules();
} );

/* ------------------------------------------------------------------ */
/* KB category URLs (product_cat mode): /docs-category/<slug>/         */
/* ------------------------------------------------------------------ */

/**
 * Public URL of a KB category term.
 * product_cat terms keep their shop URLs; docs get their own namespace.
 */
function dkb_cat_link( $term ) {
	$term = get_term( $term );
	if ( ! $term || is_wp_error( $term ) ) {
		return dkb_archive_url();
	}
	if ( 'product_cat' === $term->taxonomy ) {
		if ( get_option( 'permalink_structure' ) ) {
			return home_url( '/docs-category/' . $term->slug . '/' );
		}
		return add_query_arg(
			array(
				'post_type' => DKB_CPT,
				'dkb_pcat'  => $term->slug,
			),
			home_url( '/' )
		);
	}
	$link = get_term_link( $term );
	return is_wp_error( $link ) ? dkb_archive_url() : $link;
}

/**
 * Resolve the active KB category term (taxonomy archive, fallback CPT,
 * or /docs-category/<product-cat-slug>/ in Woo mode).
 */
function dkb_current_cat_term() {
	if ( is_tax( array( DKB_CAT_FALLBACK, DKB_TAG ) ) ) {
		$t = get_queried_object();
		return $t instanceof WP_Term ? $t : null;
	}
	$slug = get_query_var( 'dkb_pcat' );
	if ( '' !== $slug && dkb_uses_product_cats() ) {
		$t = get_term_by( 'slug', sanitize_title( $slug ), 'product_cat' );
		return $t ? $t : null;
	}
	return null;
}

add_filter( 'query_vars', function( $vars ) {
	$vars[] = 'dkb_pcat';
	return $vars;
} );

// Canonical rules (registered late so product_cat slug detection works).
add_action( 'init', function() {
	if ( ! taxonomy_exists( 'product_cat' ) ) {
		return;
	}
	add_rewrite_rule( '^docs-category/([^/]+)/page/([0-9]{1,})/?$', 'index.php?post_type=' . DKB_CPT . '&dkb_pcat=$matches[1]&paged=$matches[2]', 'top' );
	add_rewrite_rule( '^docs-category/([^/]+)/?$', 'index.php?post_type=' . DKB_CPT . '&dkb_pcat=$matches[1]', 'top' );
}, 30 );

/**
 * Map ?dkb_pcat=<slug> onto the main KB query.
 */
add_action( 'pre_get_posts', function( $q ) {
	if ( is_admin() || ! $q->is_main_query() ) {
		return;
	}
	$slug = $q->get( 'dkb_pcat' );
	if ( '' === $slug ) {
		return;
	}
	$term = get_term_by( 'slug', sanitize_title( $slug ), 'product_cat' );
	if ( ! $term ) {
		$q->set_404();
		return;
	}
	$q->set( 'post_type', DKB_CPT );
	$q->set( 'post_status', 'publish' );
	$q->set( 'tax_query', array( array(
		'taxonomy' => 'product_cat', 'field' => 'term_id',
		'terms' => (int) $term->term_id, 'include_children' => true,
	) ) );
} );
