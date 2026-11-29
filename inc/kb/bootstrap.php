<?php
/**
 * DigiStore — Knowledge Base / Help Center bootstrap.
 *
 * Central documentation layer:
 * Product → Documentation → Download → Update → Support Ticket → Notification
 *
 * @package DigiStore
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'DKB_VERSION', '1.3.0' );
define( 'DKB_DIR', __DIR__ );
define( 'DKB_URI', get_template_directory_uri() . '/inc/kb' );
define( 'DKB_CPT', 'kb_article' );
define( 'DKB_CAT_FALLBACK', 'kb_category' );

/**
 * Knowledge Base category taxonomy.
 *
 * WooCommerce product categories are the source of truth: when `product_cat`
 * exists, articles are assigned to it directly (no duplicate taxonomy).
 * The standalone `kb_category` taxonomy only exists as a fallback when
 * WooCommerce is not active.
 *
 * @return string Taxonomy name.
 */
function dkb_cat_tax() {
	return taxonomy_exists( 'product_cat' ) ? 'product_cat' : DKB_CAT_FALLBACK;
}

/**
 * Is the KB running on WooCommerce product categories?
 */
function dkb_uses_product_cats() {
	return 'product_cat' === dkb_cat_tax();
}
define( 'DKB_TAG', 'kb_tag' );
define( 'DKB_NONCE', 'dkb_nonce' );

require_once DKB_DIR . '/post-types.php';
require_once DKB_DIR . '/access.php';
require_once DKB_DIR . '/query.php';
require_once DKB_DIR . '/meta.php';
require_once DKB_DIR . '/ajax.php';
require_once DKB_DIR . '/admin.php';
require_once DKB_DIR . '/seo.php';
require_once DKB_DIR . '/integrations.php';
require_once DKB_DIR . '/shortcodes.php';
require_once DKB_DIR . '/setup.php';
require_once DKB_DIR . '/customizer.php';

/* ------------------------------------------------------------------ */
/* Install: tables + defaults                                          */
/* ------------------------------------------------------------------ */

function dkb_db_tables() {
	global $wpdb;
	return array(
		'feedback' => $wpdb->prefix . 'dkb_feedback',
		'search'   => $wpdb->prefix . 'dkb_search_log',
	);
}

function dkb_install() {
	global $wpdb;
	require_once ABSPATH . 'wp-admin/includes/upgrade.php';
	$charset = $wpdb->get_charset_collate();
	$t       = dkb_db_tables();

	dbDelta( "CREATE TABLE {$t['feedback']} (
		id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
		article_id bigint(20) unsigned NOT NULL,
		user_id bigint(20) unsigned NOT NULL DEFAULT 0,
		helpful tinyint(1) NOT NULL DEFAULT 1,
		reason varchar(60) NOT NULL DEFAULT '',
		comment text NULL,
		ip varchar(45) NOT NULL DEFAULT '',
		created_at datetime NOT NULL,
		PRIMARY KEY (id),
		KEY article_id (article_id),
		KEY created_at (created_at)
	) $charset;" );

	dbDelta( "CREATE TABLE {$t['search']} (
		id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
		query varchar(190) NOT NULL DEFAULT '',
		hits int(11) NOT NULL DEFAULT 0,
		user_id bigint(20) unsigned NOT NULL DEFAULT 0,
		created_at datetime NOT NULL,
		PRIMARY KEY (id),
		KEY query (query),
		KEY created_at (created_at)
	) $charset;" );

	if ( false === get_option( 'dkb_seed_done', false ) ) {
		dkb_seed_defaults();
		update_option( 'dkb_seed_done', '1' );
	}
	dkb_migrate_product_refs();
	update_option( 'dkb_db_version', DKB_VERSION );
	// Defer rewrite flush until after CPT (prio 6) and /docs-category/ rules (prio 30) are registered.
	update_option( 'dkb_flush_rewrites', '1', false );
}
add_action( 'init', function() {
	if ( get_option( 'dkb_db_version' ) !== DKB_VERSION ) {
		dkb_install();
	}
}, 4 );
add_action( 'init', function() {
	if ( get_option( 'dkb_flush_rewrites' ) ) {
		delete_option( 'dkb_flush_rewrites' );
		flush_rewrite_rules( false );
	}
}, 99 );

/**
 * 1.3.0: stored product refs were ints (i:456;) which never match the
 * quoted LIKE lookups ('"456"'). Convert all existing rows to strings.
 */
function dkb_migrate_product_refs() {
	if ( get_option( 'dkb_refs_migrated' ) ) {
		return;
	}
	global $wpdb;
	$rows = $wpdb->get_results( "SELECT post_id, meta_value FROM {$wpdb->postmeta} WHERE meta_key = '_dkb_products'" );
	foreach ( $rows as $r ) {
		$v = maybe_unserialize( $r->meta_value );
		if ( ! is_array( $v ) || empty( $v ) ) {
			continue;
		}
		$fixed = array_values( array_unique( array_map( 'strval', array_map( 'absint', $v ) ) ) );
		$fixed = array_filter( $fixed, function( $x ) { return '0' !== $x; } );
		if ( empty( $fixed ) ) {
			delete_post_meta( (int) $r->post_id, '_dkb_products' );
		} else {
			update_post_meta( (int) $r->post_id, '_dkb_products', array_values( $fixed ) );
		}
	}
	update_option( 'dkb_refs_migrated', '1' );
	delete_transient( 'dkb_docs_map' );
}

/**
 * Seed default categories + welcome article (once).
 */
function dkb_seed_defaults() {
	// Woo mode: product categories already exist in the shop — never
	// auto-create shop categories. Only seed the fallback taxonomy.
	if ( taxonomy_exists( 'product_cat' ) ) {
		return;
	}
	$defaults = array(
		'getting-started' => __( 'Getting Started', 'digistore' ),
		'installation'    => __( 'Installation', 'digistore' ),
		'configuration'   => __( 'Configuration', 'digistore' ),
		'troubleshooting' => __( 'Troubleshooting', 'digistore' ),
		'updates'         => __( 'Updates', 'digistore' ),
		'woocommerce'     => __( 'WooCommerce', 'digistore' ),
		'faqs'            => __( 'FAQs', 'digistore' ),
		'general'         => __( 'General Documentation', 'digistore' ),
	);
	foreach ( $defaults as $slug => $name ) {
		if ( ! term_exists( $slug, dkb_cat_tax() ) ) {
			wp_insert_term( $name, dkb_cat_tax(), array( 'slug' => $slug ) );
		}
	}
}

/* ------------------------------------------------------------------ */
/* Frontend assets                                                     */
/* ------------------------------------------------------------------ */

function dkb_is_kb_template_page() {
	return is_singular( DKB_CPT )
		|| is_post_type_archive( DKB_CPT )
		|| is_tax( array( DKB_CAT_FALLBACK, DKB_TAG ) )
		|| '' !== (string) get_query_var( 'dkb_pcat' )
		|| is_page_template( 'page-help-center.php' );
}

function dkb_is_kb_page() {
	if ( dkb_is_kb_template_page() ) {
		return true;
	}
	global $post;
	if ( $post instanceof WP_Post ) {
		$content = (string) $post->post_content;
		if (
			has_shortcode( $content, 'digistore_kb' ) ||
			has_shortcode( $content, 'digistore_kb_search' ) ||
			has_shortcode( $content, 'digistore_kb_article' )
		) {
			return true;
		}
	}
	if ( is_singular( 'product' ) || ( function_exists( 'is_product' ) && is_product() ) ) {
		return true; // product docs tab needs KB styles/scripts.
	}
	if ( is_page_template( 'page-my-account.php' ) || ( function_exists( 'is_account_page' ) && is_account_page() ) ) {
		return true; // ticket suggestions + account docs (also works with #tickets hash navigation).
	}
	return false;
}

add_action( 'wp_enqueue_scripts', function() {
	if ( ! dkb_is_kb_page() ) {
		return;
	}
	wp_enqueue_style( 'dkb-front', DKB_URI . '/assets/kb.css', array(), DKB_VERSION );
	wp_enqueue_script( 'dkb-front', DKB_URI . '/assets/kb.js', array(), DKB_VERSION, true );
	wp_localize_script( 'dkb-front', 'dkbData', array(
		'ajaxUrl'      => admin_url( 'admin-ajax.php' ),
		'nonce'        => wp_create_nonce( DKB_NONCE ),
		'archiveUrl'   => get_post_type_archive_link( DKB_CPT ),
		'loginUrl'     => wp_login_url(),
		'isLoggedIn'   => is_user_logged_in(),
		'strings'      => array(
			'searchPh'   => __( 'Search documentation…', 'digistore' ),
			'noResults'  => __( 'No articles found. Try different keywords.', 'digistore' ),
			'viewAll'    => __( 'View all results', 'digistore' ),
			'thanks'     => __( 'Thanks for your feedback!', 'digistore' ),
			'copied'     => __( 'Copied!', 'digistore' ),
		),
	) );
}, 24 );

/* ------------------------------------------------------------------ */
/* Speed: dedicated Help Center / KB archive templates use zero blocks */
/* Never strip block CSS on WooCommerce product, shop, or account pages*/
/* ------------------------------------------------------------------ */

add_action( 'wp_enqueue_scripts', function() {
	if ( ! is_page_template( 'page-help-center.php' ) && ! is_post_type_archive( DKB_CPT ) && ! is_tax( array( DKB_CAT_FALLBACK, DKB_TAG ) ) && '' === (string) get_query_var( 'dkb_pcat' ) ) {
		return;
	}
	foreach ( array( 'wp-block-library', 'wp-block-library-theme', 'global-styles', 'classic-theme-styles', 'core-block-supports' ) as $h ) {
		wp_dequeue_style( $h );
		wp_deregister_style( $h );
	}
}, 100 );

/* ------------------------------------------------------------------ */
/* Template routing: archive / single / taxonomy via KB templates     */
/* Never hijack WooCommerce product_cat shop archives!                */
/* ------------------------------------------------------------------ */

add_filter( 'template_include', function( $template ) {
	if ( is_singular( DKB_CPT ) ) {
		$ours = DKB_DIR . '/templates/single-kb.php';
		if ( file_exists( $ours ) ) {
			return $ours;
		}
	}
	if ( is_post_type_archive( DKB_CPT ) || is_tax( array( DKB_CAT_FALLBACK, DKB_TAG ) ) || '' !== (string) get_query_var( 'dkb_pcat' ) ) {
		$ours = DKB_DIR . '/templates/archive-kb.php';
		if ( file_exists( $ours ) ) {
			return $ours;
		}
	}
	return $template;
}, 20 );

/* ------------------------------------------------------------------ */
/* View counting (single article, once per session per article)        */
/* ------------------------------------------------------------------ */

add_action( 'wp', function() {
	if ( ! is_singular( DKB_CPT ) ) {
		return;
	}
	$id = get_queried_object_id();
	if ( ! $id || ! dkb_can_view( $id ) ) {
		return;
	}
	$key     = 'dkb_viewed';
	$viewed  = isset( $_COOKIE[ $key ] ) ? explode( ',', sanitize_text_field( wp_unslash( $_COOKIE[ $key ] ) ) ) : array();
	if ( in_array( (string) $id, $viewed, true ) ) {
		return;
	}
	$views = (int) get_post_meta( $id, '_dkb_views', true );
	update_post_meta( $id, '_dkb_views', $views + 1 );
	$viewed[] = (string) $id;
	setcookie( $key, implode( ',', array_slice( $viewed, -40 ) ), time() + DAY_IN_SECONDS, COOKIEPATH, COOKIE_DOMAIN, is_ssl(), true );
} );

/* ------------------------------------------------------------------ */
/* Restrict unauthorized singles server-side                          */
/* ------------------------------------------------------------------ */

add_action( 'template_redirect', function() {
	if ( ! is_singular( DKB_CPT ) ) {
		return;
	}
	$id = get_queried_object_id();
	if ( ! dkb_can_view( $id ) ) {
		global $wp_query;
		$wp_query->set_404();
		status_header( 403 );
		$tpl = DKB_DIR . '/templates/no-access.php';
		if ( file_exists( $tpl ) ) {
			include $tpl;
			exit;
		}
		wp_die( esc_html__( 'You do not have permission to view this article.', 'digistore' ), 403 );
	}
} );

/* ------------------------------------------------------------------ */
/* Reading time auto-calculation on save                               */
/* ------------------------------------------------------------------ */

add_action( 'save_post_' . DKB_CPT, function( $post_id ) {
	if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
		return;
	}
	if ( wp_is_post_revision( $post_id ) ) {
		return;
	}
	$content = get_post_field( 'post_content', $post_id );
	$words   = str_word_count( wp_strip_all_tags( (string) $content ) );
	$mins    = max( 1, (int) ceil( $words / 200 ) );
	update_post_meta( $post_id, '_dkb_reading_time', $mins );
	// Note: update_post_meta does not re-trigger save_post; no unhook needed.
}, 20 );
