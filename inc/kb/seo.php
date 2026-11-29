<?php
/**
 * DigiStore KB — SEO: meta, schema, sitemap, canonical, breadcrumbs.
 *
 * @package DigiStore
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/* Meta title/description + canonical. */
add_action( 'wp_head', function() {
	if ( ! is_singular( DKB_CPT ) && ! is_post_type_archive( DKB_CPT ) && ! is_tax( array( dkb_cat_tax(), DKB_TAG ) ) ) {
		return;
	}
	if ( is_singular( DKB_CPT ) ) {
		$id = get_queried_object_id();
		$desc = has_excerpt( $id ) ? get_the_excerpt( $id ) : wp_trim_words( wp_strip_all_tags( get_post_field( 'post_content', $id ) ), 30, '…' );
		echo '<meta name="description" content="' . esc_attr( $desc ) . '">' . "\n";
		echo '<link rel="canonical" href="' . esc_url( get_permalink( $id ) ) . '">' . "\n";
		// Article schema.
		$schema = array(
			'@context'      => 'https://schema.org',
			'@type'         => 'Article',
			'headline'      => get_the_title( $id ),
			'description'   => $desc,
			'datePublished' => get_the_date( 'c', $id ),
			'dateModified'  => get_the_modified_date( 'c', $id ),
			'author'        => array( '@type' => 'Organization', 'name' => get_bloginfo( 'name' ) ),
		);
		$img = get_the_post_thumbnail_url( $id, 'large' );
		if ( $img ) {
			$schema['image'] = $img;
		}
		$cats = get_the_terms( $id, dkb_cat_tax() );
		if ( $cats && ! is_wp_error( $cats ) ) {
			$schema['articleSection'] = $cats[0]->name;
		}
		echo '<script type="application/ld+json">' . wp_json_encode( $schema ) . '</script>' . "\n";
		// Breadcrumb schema.
		$crumbs = array(
			'@context' => 'https://schema.org', '@type' => 'BreadcrumbList',
			'itemListElement' => array(
				array( '@type' => 'ListItem', 'position' => 1, 'name' => __( 'Home', 'digistore' ), 'item' => home_url( '/' ) ),
				array( '@type' => 'ListItem', 'position' => 2, 'name' => __( 'Help Center', 'digistore' ), 'item' => get_post_type_archive_link( DKB_CPT ) ),
				array( '@type' => 'ListItem', 'position' => 3, 'name' => get_the_title( $id ) ),
			),
		);
		echo '<script type="application/ld+json">' . wp_json_encode( $crumbs ) . '</script>' . "\n";
	} else {
		echo '<meta name="description" content="' . esc_attr__( 'Browse DigiStore documentation, guides, troubleshooting and FAQs.', 'digistore' ) . '">' . "\n";
	}
}, 5 );

/* XML sitemap: include public articles + KB category pages. */
add_filter( 'wp_sitemaps_post_types', function( $types ) {
	return $types; // CPT is public → auto-included.
} );

/* Docs-category pages (Woo mode) have no native sitemap entry — provide one. */
add_filter( 'wp_sitemaps_add_provider', function( $provider, $name ) {
	if ( 'dkb-categories' === $name ) {
		return new DKB_Cat_Sitemap_Provider();
	}
	return $provider;
}, 10, 2 );

class DKB_Cat_Sitemap_Provider extends WP_Sitemaps_Provider {
	public function __construct() {
		$this->name        = 'dkb-categories';
		$this->object_type = 'term';
	}
	public function get_url_list( $page_num, $object_subtype = '' ) {
		$terms = get_terms( array( 'taxonomy' => dkb_cat_tax(), 'hide_empty' => false, 'number' => 2000 ) );
		if ( is_wp_error( $terms ) ) {
			return array();
		}
		$counts = function_exists( 'dkb_article_counts' ) ? dkb_article_counts() : array();
		$urls = array();
		foreach ( $terms as $t ) {
			if ( empty( $counts[ (int) $t->term_id ] ) ) {
				continue;
			}
			$loc = function_exists( 'dkb_cat_link' ) ? dkb_cat_link( $t ) : get_term_link( $t );
			if ( is_wp_error( $loc ) ) {
				continue;
			}
			$urls[] = array( 'loc' => $loc );
		}
		return $urls;
	}
	public function get_max_num_pages( $object_subtype = '' ) {
		return 1;
	}
}
add_filter( 'wp_sitemaps_providers', function( $providers ) {
	$providers['dkb-categories'] = new DKB_Cat_Sitemap_Provider();
	return $providers;
} );
add_filter( 'wp_sitemaps_posts_query_args', function( $args, $post_type ) {
	if ( DKB_CPT === $post_type ) {
		$args['meta_query'] = array(
			'relation' => 'OR',
			array( 'key' => '_dkb_visibility', 'value' => 'public', 'compare' => '=' ),
			array( 'key' => '_dkb_visibility', 'compare' => 'NOT EXISTS' ),
		);
	}
	return $args;
}, 10, 2 );

/* Tidy document title for KB pages. */
add_filter( 'document_title_parts', function( $parts ) {
	if ( is_singular( DKB_CPT ) ) {
		$parts['title'] = get_the_title() . ' — ' . __( 'Help Center', 'digistore' );
	} elseif ( is_post_type_archive( DKB_CPT ) ) {
		$parts['title'] = __( 'Help Center & Documentation', 'digistore' );
	}
	return $parts;
} );
