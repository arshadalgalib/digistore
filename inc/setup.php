<?php
/**
 * DigiStore — Theme Setup and Configuration
 *
 * @package DigiStore
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! function_exists( 'digistore_setup' ) ) :
	/**
	 * Sets up theme defaults and registers support for various WordPress features.
	 */
	function digistore_setup() {
		// Make theme available for translation.
		load_theme_textdomain( 'digistore', DIGISTORE_DIR . '/languages' );

		// Add default posts and comments RSS feed links to head.
		add_theme_support( 'automatic-feed-links' );

		// Let WordPress manage the document title.
		add_theme_support( 'title-tag' );

		// Enable support for Post Thumbnails on posts and pages.
		add_theme_support( 'post-thumbnails' );
		set_post_thumbnail_size( 800, 500, true );
		add_image_size( 'digistore-card', 800, 500, true );
		add_image_size( 'digistore-hero', 1200, 750, true );
		add_image_size( 'digistore-thumb', 300, 200, true );

		// Register theme navigation menus.
		register_nav_menus(
			array(
				'primary'         => esc_html__( 'Primary Menu (Header)', 'digistore' ),
				'mobile'          => esc_html__( 'Mobile Drawer Menu', 'digistore' ),
				'footer-products' => esc_html__( 'Footer Products Menu', 'digistore' ),
				'footer-services' => esc_html__( 'Footer Services Menu', 'digistore' ),
				'footer-company'  => esc_html__( 'Footer Company Menu', 'digistore' ),
				'footer-support'  => esc_html__( 'Footer Support Menu', 'digistore' ),
			)
		);

		// Switch default core markup for search form, comment form, etc. to valid HTML5.
		add_theme_support(
			'html5',
			array(
				'search-form',
				'comment-form',
				'comment-list',
				'gallery',
				'caption',
				'style',
				'script',
			)
		);

		// Set up the WordPress core custom background feature.
		add_theme_support(
			'custom-background',
			apply_filters(
				'digistore_custom_background_args',
				array(
					'default-color' => 'ffffff',
					'default-image' => '',
				)
			)
		);

		// Add theme support for selective refresh for widgets.
		add_theme_support( 'customize-selective-refresh-widgets' );

		// Add support for core custom logo.
		add_theme_support(
			'custom-logo',
			array(
				'height'      => 60,
				'width'       => 220,
				'flex-width'  => true,
				'flex-height' => true,
			)
		);

		// Gutenberg block editor support.
		add_theme_support( 'align-wide' );
		add_theme_support( 'responsive-embeds' );
		add_theme_support( 'wp-block-styles' );

		// WooCommerce support, including the Store API-backed Cart and Checkout blocks.
		add_theme_support(
			'woocommerce',
			array(
				'thumbnail_image_width' => 300,
				'single_image_width'    => 1200,
				'product_grid'          => array(
					'default_rows'    => 3,
					'default_columns' => 4,
					'min_columns'     => 1,
					'max_columns'     => 6,
					'min_rows'        => 1,
				),
			)
		);
		add_theme_support( 'wc-product-gallery-zoom' );
		add_theme_support( 'wc-product-gallery-lightbox' );
		add_theme_support( 'wc-product-gallery-slider' );
		add_theme_support( 'wc-blocks' );
	}
endif;
add_action( 'after_setup_theme', 'digistore_setup' );

/**
 * Set the content width in pixels, based on the theme's design and stylesheet.
 */
function digistore_content_width() {
	$GLOBALS['content_width'] = apply_filters( 'digistore_content_width', 1220 );
}
add_action( 'after_setup_theme', 'digistore_content_width', 0 );
