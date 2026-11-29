<?php
/**
 * DigiStore KB — Query helpers (articles, related, TOC, breadcrumbs).
 *
 * @package DigiStore
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Base article query args (respects visibility pre-filter in access.php).
 */
function dkb_base_args( $extra = array() ) {
	return wp_parse_args( $extra, array(
		'post_type'      => DKB_CPT,
		'post_status'    => 'publish',
		'posts_per_page' => 10,
		'no_found_rows'  => false,
		'orderby'        => 'date',
		'order'          => 'DESC',
	) );
}

/**
 * Live/AJAX search across title, content, categories, tags, products.
 * Returns ranked rows: id, title, category, excerpt, url, relevance.
 */
function dkb_search_articles( $keyword, $args = array() ) {
	$keyword = mb_substr( trim( (string) $keyword ), 0, 120 );
	if ( mb_strlen( $keyword ) < 2 ) {
		return array();
	}
	$args = wp_parse_args( $args, array(
		'limit'      => 8,
		'product_id' => 0,
		'cat'        => 0,
	) );

	$cache_key = 'dkb_s_' . md5( strtolower( $keyword ) . '|' . (int) $args['limit'] . '|' . (int) $args['product_id'] . '|' . (int) $args['cat'] . '|' . get_current_user_id() );
	$cached    = get_transient( $cache_key );
	if ( false !== $cached ) {
		return $cached;
	}

	$q_args = dkb_base_args( array(
		'posts_per_page' => (int) $args['limit'] * 3,
		's'              => $keyword,
		'no_found_rows'  => true,
	) );
	if ( $args['cat'] ) {
		$q_args['tax_query'] = array( array(
			'taxonomy' => dkb_cat_tax(), 'field' => 'term_id', 'terms' => absint( $args['cat'] ), 'include_children' => true,
		) );
	}
	if ( $args['product_id'] ) {
		$q_args['meta_query'] = array( array(
			'key' => '_dkb_products', 'value' => '"' . absint( $args['product_id'] ) . '"', 'compare' => 'LIKE',
		) );
	}
	// Also match product names: find products by keyword, include their docs.
	$product_ids = dkb_find_products_by_keyword( $keyword );
	if ( $product_ids ) {
		// _dkb_products stores a serialized array of stringified product IDs, so use OR LIKE clauses.
		$prod_meta = array( 'relation' => 'OR' );
		foreach ( $product_ids as $mpid ) {
			$prod_meta[] = array(
				'key'     => '_dkb_products',
				'value'   => '"' . absint( $mpid ) . '"',
				'compare' => 'LIKE',
			);
		}
		$pq = new WP_Query( dkb_base_args( array(
			'posts_per_page' => (int) $args['limit'],
			'no_found_rows'  => true,
			'meta_query'     => $prod_meta,
		) ) );
	} else {
		$pq = null;
	}

	$query = new WP_Query( $q_args );
	$rows  = array();
	$seen  = array();
	$kw_l  = mb_strtolower( $keyword );

	$collect = function( $posts ) use ( &$rows, &$seen, $kw_l ) {
		foreach ( $posts as $p ) {
			if ( isset( $seen[ $p->ID ] ) ) {
				continue;
			}
			if ( ! dkb_can_view( $p->ID ) ) {
				continue;
			}
			$seen[ $p->ID ] = true;
			$title = get_the_title( $p );
			$content = wp_strip_all_tags( $p->post_content );
			$score = 0;
			if ( mb_stripos( $title, $kw_l ) !== false ) {
				$score += 50;
				if ( 0 === mb_stripos( ltrim( $title ), $kw_l ) ) {
					$score += 20;
				}
			}
			$cats = get_the_terms( $p->ID, dkb_cat_tax() );
			$cat_name = ( $cats && ! is_wp_error( $cats ) ) ? $cats[0]->name : '';
			if ( $cat_name && mb_stripos( $cat_name, $kw_l ) !== false ) {
				$score += 20;
			}
			$count = mb_substr_count( mb_strtolower( $content ), $kw_l );
			$score += min( 30, $count * 3 );
			if ( get_post_meta( $p->ID, '_dkb_featured', true ) ) {
				$score += 5;
			}
			$rows[] = array(
				'id'        => $p->ID,
				'title'     => $title,
				'category'  => $cat_name,
				'excerpt'   => wp_trim_words( $content, 18, '…' ),
				'url'       => get_permalink( $p ),
				'relevance' => $score,
			);
		}
	};
	$collect( $query->posts );
	if ( $pq ) {
		$collect( $pq->posts );
	}

	usort( $rows, function( $a, $b ) {
		return $b['relevance'] - $a['relevance'];
	} );
	$rows = array_slice( $rows, 0, (int) $args['limit'] );
	set_transient( $cache_key, $rows, 10 * MINUTE_IN_SECONDS );
	return $rows;
}

function dkb_find_products_by_keyword( $keyword ) {
	if ( ! function_exists( 'wc_get_products' ) ) {
		$q = new WP_Query( array( 'post_type' => 'product', 'posts_per_page' => 5, 's' => $keyword, 'fields' => 'ids', 'no_found_rows' => true ) );
		return $q->posts;
	}
	try {
		$ids = wc_get_products( array( 'limit' => 5, 'status' => 'publish', 's' => $keyword, 'return' => 'ids' ) );
		return is_array( $ids ) ? array_map( 'absint', $ids ) : array();
	} catch ( Exception $e ) {
		return array();
	}
}

/**
 * Related articles: manual picks first, then same category / shared products / tags.
 */
function dkb_related_articles( $post_id, $limit = 4 ) {
	$post_id = absint( $post_id );
	$manual  = get_post_meta( $post_id, '_dkb_related', true );
	$out     = array();
	if ( is_array( $manual ) ) {
		foreach ( array_map( 'absint', $manual ) as $mid ) {
			if ( $mid && $mid !== $post_id && 'publish' === get_post_status( $mid ) && dkb_can_view( $mid ) ) {
				$out[] = $mid;
			}
		}
	}
	if ( count( $out ) >= $limit ) {
		return array_slice( $out, 0, $limit );
	}
	$exclude = array_merge( array( $post_id ), $out );
	$candidates = new WP_Query( dkb_base_args( array(
		'posts_per_page' => $limit * 3,
		'post__not_in'   => $exclude,
		'no_found_rows'  => true,
		'orderby'        => 'rand',
		'tax_query'      => dkb_related_tax_query( $post_id ),
	) ) );
	foreach ( $candidates->posts as $p ) {
		if ( ! dkb_can_view( $p->ID ) ) {
			continue;
		}
		$out[] = $p->ID;
		if ( count( $out ) >= $limit ) {
			break;
		}
	}
	return array_slice( $out, 0, $limit );
}

function dkb_related_tax_query( $post_id ) {
	$tq = array( 'relation' => 'OR' );
	$cats = wp_get_post_terms( $post_id, dkb_cat_tax(), array( 'fields' => 'ids' ) );
	if ( $cats && ! is_wp_error( $cats ) ) {
		$tq[] = array( 'taxonomy' => dkb_cat_tax(), 'field' => 'term_id', 'terms' => array_map( 'absint', $cats ) );
	}
	$tags = wp_get_post_terms( $post_id, DKB_TAG, array( 'fields' => 'ids' ) );
	if ( $tags && ! is_wp_error( $tags ) ) {
		$tq[] = array( 'taxonomy' => DKB_TAG, 'field' => 'term_id', 'terms' => array_map( 'absint', $tags ) );
	}
	if ( 1 === count( $tq ) ) {
		return array();
	}
	return $tq;
}

/**
 * Previous / next article within the same primary category (menu_order aware).
 */
function dkb_prev_next( $post_id ) {
	$post_id = absint( $post_id );
	$cats = get_the_terms( $post_id, dkb_cat_tax() );
	$cat_id = ( $cats && ! is_wp_error( $cats ) ) ? (int) $cats[0]->term_id : 0;
	$base = dkb_base_args( array(
		'posts_per_page' => -1,
		'no_found_rows'  => true,
		'orderby'        => array( 'menu_order' => 'ASC', 'date' => 'ASC' ),
		'order'          => 'ASC',
		'fields'         => 'ids',
	) );
	if ( $cat_id ) {
		$base['tax_query'] = array( array( 'taxonomy' => dkb_cat_tax(), 'field' => 'term_id', 'terms' => $cat_id, 'include_children' => true ) );
	}
	$q = new WP_Query( $base );
	$ids = array_values( array_filter( $q->posts, function( $id ) {
		return dkb_can_view( $id );
	} ) );
	$pos = array_search( $post_id, $ids, true );
	if ( false === $pos ) {
		return array( null, null );
	}
	return array(
		$pos > 0 ? $ids[ $pos - 1 ] : null,
		isset( $ids[ $pos + 1 ] ) ? $ids[ $pos + 1 ] : null,
	);
}

/**
 * Build a table of contents from h2/h3 in content. Returns [html, content_with_ids].
 */
function dkb_toc( $content ) {
	if ( ! preg_match_all( '/<h([23])([^>]*)>(.*?)<\/h\1>/i', (string) $content, $m, PREG_SET_ORDER ) ) {
		return array( '', $content );
	}
	// Inject IDs into every H2/H3 (deep links + copy always work).
	$flat = array();
	$i = 0;
	foreach ( $m as $match ) {
		$i++;
		$text = wp_strip_all_tags( $match[3] );
		$attrs = $match[2];
		if ( preg_match( '/\bid=["\']([^"\']+)["\']/i', $attrs, $existing_id ) ) {
			$id = $existing_id[1];
		} else {
			$id = 'dkb-sec-' . $i . '-' . sanitize_title( mb_substr( $text, 0, 40 ) );
			$replace = sprintf( '<h%d%s id="%s">%s</h%d>', (int) $match[1], $attrs, esc_attr( $id ), $match[3], (int) $match[1] );
			$content = preg_replace( '/' . preg_quote( $match[0], '/' ) . '/', $replace, $content, 1 );
		}
		$flat[] = array( 'level' => (int) $match[1], 'id' => $id, 'text' => $text );
	}
	// Tree: H3s nest under their parent H2. No H2 at all → flat H3 list.
	$tree = array();
	$current = null;
	foreach ( $flat as $it ) {
		if ( 2 === $it['level'] ) {
			$tree[] = array( 'item' => $it, 'children' => array() );
			$current = count( $tree ) - 1;
		} elseif ( null !== $current ) {
			$tree[ $current ]['children'][] = $it;
		} else {
			$tree[] = array( 'item' => $it, 'children' => array(), 'flat' => true );
		}
	}
	$total = count( $flat );
	if ( $total < 2 ) {
		return array( '', $content );
	}
	$html = '<nav class="dkb-toc" aria-label="' . esc_attr__( 'On this page', 'digistore' ) . '"><p class="dkb-toc__title">' . esc_html__( 'On this page', 'digistore' ) . '</p><ol>';
	foreach ( $tree as $node ) {
		$html .= sprintf( '<li><a href="#%s">%s</a>', esc_attr( $node['item']['id'] ), esc_html( $node['item']['text'] ) );
		if ( $node['children'] ) {
			$html .= '<ol class="dkb-toc__sub">';
			foreach ( $node['children'] as $ch ) {
				$html .= sprintf( '<li><a href="#%s">%s</a></li>', esc_attr( $ch['id'] ), esc_html( $ch['text'] ) );
			}
			$html .= '</ol>';
		}
		$html .= '</li>';
	}
	$html .= '</ol></nav>';
	return array( $html, $content );
}

/**
 * Breadcrumbs: Home → Docs → Category → Article.
 */
function dkb_breadcrumbs( $post_id = 0 ) {
	$archive = get_post_type_archive_link( DKB_CPT );
	$crumbs  = array( array( home_url( '/' ), __( 'Home', 'digistore' ) ), array( $archive, __( 'Help Center', 'digistore' ) ) );
	if ( is_tax( dkb_cat_tax() ) || is_tax( DKB_TAG ) ) {
		$term = get_queried_object();
		if ( $term ) {
			$crumbs[] = array( '', $term->name );
		}
	} elseif ( dkb_current_cat_term() ) {
		$term = dkb_current_cat_term();
		$crumbs[] = array( '', $term->name );
	} elseif ( $post_id ) {
		$cats = get_the_terms( $post_id, dkb_cat_tax() );
		if ( $cats && ! is_wp_error( $cats ) ) {
			$crumbs[] = array( dkb_cat_link( $cats[0] ), $cats[0]->name );
		}
		$crumbs[] = array( '', get_the_title( $post_id ) );
	}
	$html = '<nav class="dkb-crumbs" aria-label="breadcrumb"><ol>';
	foreach ( $crumbs as $i => $c ) {
		$last = $i === count( $crumbs ) - 1;
		$html .= '<li' . ( $last ? ' aria-current="page"' : '' ) . '>';
		$html .= $last || ! $c[0] ? '<span>' . esc_html( $c[1] ) . '</span>' : '<a href="' . esc_url( $c[0] ) . '">' . esc_html( $c[1] ) . '</a>';
		$html .= '</li>';
	}
	return $html . '</ol></nav>';
}

/**
 * Category tree with counts (cached).
 */
function dkb_category_tree() {
	$cached = get_transient( 'dkb_cat_tree' );
	if ( false !== $cached ) {
		return $cached;
	}
	$terms = get_terms( array( 'taxonomy' => dkb_cat_tax(), 'hide_empty' => false, 'orderby' => 'menu_order name', 'order' => 'ASC' ) );
	if ( is_wp_error( $terms ) ) {
		return array();
	}
	$tree = array();
	$by_id = array();
	foreach ( $terms as $t ) {
		$by_id[ $t->term_id ] = array( 'term' => $t, 'children' => array(), 'count' => (int) $t->count );
	}
	foreach ( $by_id as $id => $node ) {
		$parent = (int) $node['term']->parent;
		if ( $parent && isset( $by_id[ $parent ] ) ) {
			$by_id[ $parent ]['children'][] = &$by_id[ $id ];
		} else {
			$tree[] = &$by_id[ $id ];
		}
	}
	unset( $node );
	set_transient( 'dkb_cat_tree', $tree, HOUR_IN_SECONDS );
	return $tree;
}
foreach ( array( 'kb_category', 'product_cat' ) as $tax ) {
	add_action( 'edited_' . $tax, 'dkb_flush_cat_tree' );
	add_action( 'created_' . $tax, 'dkb_flush_cat_tree' );
	add_action( 'delete_' . $tax, 'dkb_flush_cat_tree' );
}
function dkb_flush_cat_tree() {
	delete_transient( 'dkb_cat_tree' );
	delete_transient( 'dkb_article_counts' );
}

/**
 * Icon for a KB category term (custom meta, else slug-based default).
 */
function dkb_term_icon( $term ) {
	$term = get_term( $term );
	if ( ! $term || is_wp_error( $term ) ) {
		return 'fa-solid fa-folder-open';
	}
	$icon = get_term_meta( $term->term_id, 'dkb_icon', true );
	if ( $icon ) {
		return $icon;
	}
	$slug = $term->slug . ' ' . strtolower( $term->name );
	$map  = array(
		'wordpress' => 'fa-brands fa-wordpress',
		'plugin'    => 'fa-solid fa-plug',
		'theme'     => 'fa-solid fa-palette',
		'laravel'   => 'fa-brands fa-laravel',
		'php'       => 'fa-brands fa-php',
		'elementor' => 'fa-solid fa-layer-group',
		'woo'       => 'fa-solid fa-cart-shopping',
		'install'   => 'fa-solid fa-download',
		'update'    => 'fa-solid fa-rotate',
		'trouble'   => 'fa-solid fa-screwdriver-wrench',
		'faq'       => 'fa-solid fa-circle-question',
		'getting'   => 'fa-solid fa-rocket',
		'config'    => 'fa-solid fa-gears',
	);
	foreach ( $map as $needle => $fa ) {
		if ( false !== strpos( $slug, $needle ) ) {
			return $fa;
		}
	}
	return 'fa-solid fa-folder-open';
}

/**
 * Published article counts per KB-category term (single query, cached).
 * Needed because product_cat->count counts products, not articles.
 */
function dkb_article_counts() {
	$cached = get_transient( 'dkb_article_counts' );
	if ( false !== $cached ) {
		return $cached;
	}
	global $wpdb;
	$tax = dkb_cat_tax();
	$rows = $wpdb->get_results( $wpdb->prepare(
		"SELECT tt.term_id AS term_id, COUNT(*) AS n
		 FROM {$wpdb->term_relationships} tr
		 INNER JOIN {$wpdb->term_taxonomy} tt ON tt.term_taxonomy_id = tr.term_taxonomy_id
		 INNER JOIN {$wpdb->posts} p ON p.ID = tr.object_id
		 WHERE tt.taxonomy = %s AND p.post_type = %s AND p.post_status = 'publish'
		 GROUP BY tt.term_id",
		$tax, DKB_CPT
	), ARRAY_A );
	$out = array();
	foreach ( (array) $rows as $r ) {
		$out[ (int) $r['term_id'] ] = (int) $r['n'];
	}
	set_transient( 'dkb_article_counts', $out, HOUR_IN_SECONDS );
	return $out;
}

/**
 * Pro content enhancement (no editor changes needed):
 * lede paragraph, labeled callouts, code language bars, table cards.
 */
function dkb_enhance_content( $html ) {
	$html = (string) $html;
	// Lede: first paragraph only when content opens with text.
	if ( preg_match( '/^\s*<p(\s[^>]*)?>/i', $html ) ) {
		$html = preg_replace( '/^\s*<p(\s[^>]*)?>/i', '<p$1 class="lede">', $html, 1 );
	}
	// Callouts: blockquotes (optional "Label:" prefix → typed callout).
	$html = preg_replace_callback( '/<blockquote>(.*?)<\/blockquote>/is', function( $m ) {
		$inner = $m[1];
		$type  = 'info';
		$label = '';
		if ( preg_match( '/^\s*(?:<p[^>]*>\s*)?(Note|Tip|Info|Warning|Important|Danger|Success|Caution)\s*:/i', $inner, $mm ) ) {
			$word  = strtolower( $mm[1] );
			$label = ucfirst( $word );
			if ( in_array( $word, array( 'warning', 'danger', 'caution' ), true ) ) {
				$type = 'danger';
			} elseif ( in_array( $word, array( 'tip', 'success' ), true ) ) {
				$type = 'success';
			}
			$has_p = (bool) preg_match( '/^\s*<p[^>]*>/i', $inner );
			$inner = preg_replace( '/^\s*(?:<p[^>]*>\s*)?(Note|Tip|Info|Warning|Important|Danger|Success|Caution)\s*:\s*/i', '<p><span class="kbp-callout__label">' . esc_html( $label ) . '</span> ', $inner, 1 );
			if ( ! $has_p && ! preg_match( '/<\/p>\s*$/i', $inner ) ) {
				$inner .= '</p>';
			}
		}
		return '<blockquote class="kbp-callout kbp-callout--' . $type . '">' . $inner . '</blockquote>';
	}, $html );
	// Code language bars.
	$html = preg_replace( '/<pre><code class="language-([a-z0-9+\-]+)">/i', '<pre data-lang="$1"><code>', $html );
	// Table cards.
	$html = preg_replace( '/<table(\s[^>]*)?>/i', '<div class="kbp-table"><table$1>', $html );
	$html = str_replace( '</table>', '</table></div>', $html );
	return $html;
}

/**
 * Docs sidebar navigation (cached raw tree, filtered per-user with dkb_can_view to prevent cache poisoning).
 */
function dkb_side_nav() {
	$raw = get_transient( 'dkb_side_nav_raw' );
	if ( false === $raw ) {
		$raw    = array();
		$tree   = dkb_category_tree();
		$counts = dkb_article_counts();
		foreach ( $tree as $node ) {
			$t = $node['term'];
			$entry = array(
				'id'       => (int) $t->term_id,
				'name'     => $t->name,
				'slug'     => $t->slug,
				'icon'     => dkb_term_icon( $t ),
				'count'    => isset( $counts[ (int) $t->term_id ] ) ? $counts[ (int) $t->term_id ] : 0,
				'articles' => dkb_nav_articles_raw( (int) $t->term_id ),
				'children' => array(),
			);
			foreach ( $node['children'] as $child ) {
				$ct = $child['term'];
				$entry['children'][] = array(
					'id'       => (int) $ct->term_id,
					'name'     => $ct->name,
					'slug'     => $ct->slug,
					'count'    => isset( $counts[ (int) $ct->term_id ] ) ? $counts[ (int) $ct->term_id ] : 0,
					'articles' => dkb_nav_articles_raw( (int) $ct->term_id ),
				);
			}
			$raw[] = $entry;
		}
		set_transient( 'dkb_side_nav_raw', $raw, HOUR_IN_SECONDS );
	}

	$filter_articles = function( $articles ) {
		$visible = array();
		foreach ( (array) $articles as $art ) {
			if ( ! empty( $art['id'] ) && dkb_can_view( (int) $art['id'] ) ) {
				$visible[] = $art;
			}
		}
		return $visible;
	};

	$nav = array();
	foreach ( (array) $raw as $entry ) {
		$entry['articles'] = $filter_articles( $entry['articles'] ?? array() );
		if ( ! empty( $entry['children'] ) ) {
			foreach ( $entry['children'] as &$child ) {
				$child['articles'] = $filter_articles( $child['articles'] ?? array() );
			}
			unset( $child );
		}
		$nav[] = $entry;
	}
	return $nav;
}

function dkb_nav_articles_raw( $term_id, $limit = 12 ) {
	$q = new WP_Query( dkb_base_args( array(
		'posts_per_page' => absint( $limit ),
		'no_found_rows'  => true,
		'orderby'        => array( 'menu_order' => 'ASC', 'date' => 'DESC' ),
		'tax_query'      => array( array(
			'taxonomy' => dkb_cat_tax(), 'field' => 'term_id',
			'terms' => absint( $term_id ), 'include_children' => false,
		) ),
	) ) );
	$out = array();
	foreach ( $q->posts as $p ) {
		$out[] = array( 'id' => (int) $p->ID, 'title' => get_the_title( $p ), 'url' => get_permalink( $p ) );
	}
	return $out;
}

function dkb_nav_articles( $term_id, $limit = 6 ) {
	$out = array();
	foreach ( dkb_nav_articles_raw( $term_id, max( 12, absint( $limit ) * 2 ) ) as $item ) {
		if ( dkb_can_view( $item['id'] ) ) {
			$out[] = $item;
			if ( count( $out ) >= absint( $limit ) ) {
				break;
			}
		}
	}
	return $out;
}
function dkb_product_docs( $product_id, $limit = 20 ) {
	$q = new WP_Query( dkb_base_args( array(
		'posts_per_page' => absint( $limit ),
		'no_found_rows'  => true,
		'orderby'        => array( 'menu_order' => 'ASC', 'date' => 'DESC' ),
		'meta_query'     => array( array(
			'key' => '_dkb_products', 'value' => '"' . absint( $product_id ) . '"', 'compare' => 'LIKE',
		) ),
	) ) );
	$grouped = array();
	foreach ( $q->posts as $p ) {
		if ( ! dkb_can_view( $p->ID ) ) {
			continue;
		}
		$type = get_post_meta( $p->ID, '_dkb_doc_type', true );
		if ( '' === $type ) {
			$type = 'general';
		}
		$grouped[ $type ][] = $p;
	}
	return $grouped;
}

/**
 * Helpfulness stats.
 */
function dkb_feedback_stats( $post_id ) {
	$yes = (int) get_post_meta( $post_id, '_dkb_helpful_yes', true );
	$no  = (int) get_post_meta( $post_id, '_dkb_helpful_no', true );
	$total = $yes + $no;
	return array(
		'yes'   => $yes,
		'no'    => $no,
		'total' => $total,
		'rate'  => $total ? (int) round( $yes / $total * 100 ) : 0,
	);
}

/**
 * Log a search query (throttled: same query within 5 min not duplicated).
 */
function dkb_log_search( $query, $hits ) {
	global $wpdb;
	$query = mb_substr( trim( (string) $query ), 0, 190 );
	if ( mb_strlen( $query ) < 2 ) {
		return;
	}
	$t = dkb_db_tables();
	$recent = $wpdb->get_var( $wpdb->prepare(
		"SELECT id FROM {$t['search']} WHERE query = %s AND created_at > %s LIMIT 1",
		$query, gmdate( 'Y-m-d H:i:s', time() - 5 * MINUTE_IN_SECONDS )
	) );
	if ( $recent ) {
		return;
	}
	$wpdb->insert( $t['search'], array(
		'query'      => $query,
		'hits'       => absint( $hits ),
		'user_id'    => get_current_user_id(),
		'created_at' => current_time( 'mysql', true ),
	), array( '%s', '%d', '%d', '%s' ) );
	// Cap table.
	$wpdb->query( "DELETE FROM {$t['search']} WHERE id NOT IN (SELECT id FROM (SELECT id FROM {$t['search']} ORDER BY id DESC LIMIT 5000) x)" );
}
