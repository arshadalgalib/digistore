<?php
/**
 * DigiStore — Functions which enhance the theme by hooking into WordPress
 *
 * @package DigiStore
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Adds custom classes to the array of body classes.
 */
function digistore_body_classes( $classes ) {
	// Adds a class of hfeed to non-singular pages.
	if ( ! is_singular() ) {
		$classes[] = 'hfeed';
	}

	// Adds a class of no-sidebar when there is no sidebar present.
	if ( ! is_active_sidebar( 'sidebar-blog' ) ) {
		$classes[] = 'no-sidebar';
	}

	$classes[] = 'digistore-theme';

	return $classes;
}
add_filter( 'body_class', 'digistore_body_classes' );

/**
 * Add a pingback url auto-discovery header for single posts, pages, or attachments.
 */
function digistore_pingback_header() {
	if ( is_singular() && pings_open() ) {
		printf( '<link rel="pingback" href="%s">', esc_url( get_bloginfo( 'pingback_url' ) ) );
	}
}
add_action( 'wp_head', 'digistore_pingback_header' );

/**
 * Output Rich Schema.org JSON-LD in head.
 */
function digistore_schema_markup() {
	$schemas = array();

	// 1. WebSite Schema
	$schemas[] = array(
		'@context' => 'https://schema.org',
		'@type'    => 'WebSite',
		'name'     => get_bloginfo( 'name' ),
		'url'      => home_url( '/' ),
		'potentialAction' => array(
			'@type'       => 'SearchAction',
			'target'      => home_url( '/?s={search_term_string}' ),
			'query-input' => 'required name=search_term_string',
		),
	);

	// 2. Organization Schema
	$org_logo_id = absint( get_theme_mod( 'digistore_header_logo', 0 ) );
	if ( ! $org_logo_id ) {
		$org_logo_id = absint( get_theme_mod( 'custom_logo', 0 ) );
	}
	$schemas[] = array(
		'@context' => 'https://schema.org',
		'@type'    => 'Organization',
		'name'     => get_bloginfo( 'name' ),
		'url'      => home_url( '/' ),
		'logo'     => esc_url( $org_logo_id ? wp_get_attachment_image_url( $org_logo_id, 'full' ) : '' ),
		'sameAs'   => array_filter(
			array(
				get_theme_mod( 'digistore_social_fb' ),
				get_theme_mod( 'digistore_social_tw' ),
				get_theme_mod( 'digistore_social_li' ),
				get_theme_mod( 'digistore_social_yt' ),
			)
		),
	);

	// 3. Product Schema on Single Product (WooCommerce is source of truth).
	if ( is_singular( 'product' ) ) {
		$post_id     = get_the_ID();
		$wc_product  = function_exists( 'wc_get_product' ) ? wc_get_product( $post_id ) : null;
		$seo_plugin_output = defined( 'RANK_MATH_VERSION' ) || class_exists( 'Yoast\\WP\\SEO\\Main' ) || class_exists( 'AIOSEO\\Plugin\\AIOSEO' );
		$seo_plugin_output = (bool) apply_filters( 'digistore_disable_duplicate_product_schema', $seo_plugin_output );
		// WooCommerce owns Product structured data for WooCommerce products.
		// Themes and SEO plugins must not append a second Product schema.
		if ( ! $seo_plugin_output && ! $wc_product ) {
			// Legacy standalone products may provide only explicitly saved metadata.
			$price = get_post_meta( $post_id, '_product_price', true );
			if ( '' !== (string) $price ) {
				$schemas[] = array(
					'@context' => 'https://schema.org',
					'@type'    => 'Product',
					'name'     => get_the_title(),
					'description' => wp_strip_all_tags( get_the_excerpt() ?: get_the_title() ),
					'offers' => array(
						'@type' => 'Offer',
						'priceCurrency' => function_exists( 'get_woocommerce_currency' ) ? get_woocommerce_currency() : 'USD',
						'price' => (string) $price,
						'url' => get_permalink(),
					),
				);
			}
		}
	}

	echo "\n<!-- DigiStore Schema.org JSON-LD -->\n";
	foreach ( $schemas as $schema ) {
		echo '<script type="application/ld+json">' . wp_json_encode( $schema, JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT ) . "</script>\n";
	}
}
add_action( 'wp_head', 'digistore_schema_markup', 20 );

/**
 * Product reviews: add the WooCommerce star-rating field only when the
 * theme's fallback comments.php renders the form (WooCommerce's own
 * single-product-reviews.php already outputs #rating; never duplicate it).
 */
function digistore_product_review_rating_field() {
	static $printed = false;
	if ( $printed || empty( $GLOBALS['digistore_comments_tpl'] ) ) {
		return;
	}
	if ( ! function_exists( 'wc_get_product' ) || 'product' !== get_post_type() ) {
		return;
	}
	$product = wc_get_product( get_the_ID() );
	if ( ! $product || ! comments_open() ) {
		return;
	}
	$printed = true;
	if ( 'yes' === get_option( 'woocommerce_review_rating_required' ) ) {
		echo '<p class="comment-form-rating"><label for="rating" id="comment-form-rating-label">' . esc_html__( 'Your rating', 'digistore' ) . ' <span class="required">*</span></label><select name="rating" id="rating" required><option value="">' . esc_html__( 'Rate&hellip;', 'digistore' ) . '</option><option value="5">' . esc_html__( 'Perfect', 'digistore' ) . '</option><option value="4">' . esc_html__( 'Good', 'digistore' ) . '</option><option value="3">' . esc_html__( 'Average', 'digistore' ) . '</option><option value="2">' . esc_html__( 'Not that bad', 'digistore' ) . '</option><option value="1">' . esc_html__( 'Very poor', 'digistore' ) . '</option></select></p>';
	} else {
		echo '<p class="comment-form-rating"><label for="rating" id="comment-form-rating-label">' . esc_html__( 'Your rating', 'digistore' ) . '</label><select name="rating" id="rating"><option value="">' . esc_html__( 'Rate&hellip;', 'digistore' ) . '</option><option value="5">5</option><option value="4">4</option><option value="3">3</option><option value="2">2</option><option value="1">1</option></select></p>';
	}
}
add_action( 'comment_form_logged_in_after', 'digistore_product_review_rating_field' );
add_action( 'comment_form_before_fields', 'digistore_product_review_rating_field' );
