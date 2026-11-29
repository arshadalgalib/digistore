<?php
/**
 * DigiStore — Assets Enqueue
 *
 * @package DigiStore
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Preconnect hints for performance.
 */
function digistore_resource_hints( $urls, $relation_type ) {
	if ( 'preconnect' === $relation_type ) {
		$urls[] = array(
			'href' => 'https://fonts.googleapis.com',
			'crossorigin' => 'anonymous',
		);
		$urls[] = array(
			'href' => 'https://fonts.gstatic.com',
			'crossorigin' => 'anonymous',
		);
		$urls[] = array(
			'href' => 'https://cdnjs.cloudflare.com',
			'crossorigin' => 'anonymous',
		);
	}
	return $urls;
}
add_filter( 'wp_resource_hints', 'digistore_resource_hints', 10, 2 );

/**
 * Enqueue scripts and styles.
 */
function digistore_scripts() {
	// 1. Google Fonts
	wp_enqueue_style(
		'digistore-fonts',
		'https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@500;600;700;800&display=swap',
		array(),
		null
	);

	// 2. Font Awesome 6.5.1
	wp_enqueue_style(
		'font-awesome',
		'https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css',
		array(),
		'6.5.1'
	);

	// 3. Core Theme Stylesheet
	wp_enqueue_style(
		'digistore-core',
		DIGISTORE_URI . '/assets/css/core.css',
		array( 'digistore-fonts', 'font-awesome' ),
		DIGISTORE_VERSION
	);

	// 4. Page Specific Stylesheets
	if ( is_front_page() || is_home() ) {
		wp_enqueue_style(
			'digistore-home',
			DIGISTORE_URI . '/assets/css/home.css',
			array( 'digistore-core' ),
			DIGISTORE_VERSION
		);
	}

	if ( is_singular( 'product' ) || is_post_type_archive( 'product' ) || is_tax( 'product_cat' ) || is_search() ) {
		wp_enqueue_style(
			'digistore-product',
			DIGISTORE_URI . '/assets/css/product.css',
			array( 'digistore-core' ),
			DIGISTORE_VERSION
		);
	}

	if ( is_search() || ( function_exists( 'is_shop' ) && ( is_shop() || is_product_taxonomy() || is_product_category() || is_product_tag() ) ) ) {
		wp_enqueue_style(
			'digistore-shop',
			DIGISTORE_URI . '/assets/css/shop.css',
			array( 'digistore-core', 'digistore-product' ),
			DIGISTORE_VERSION
		);
	}

	if ( is_page_template( 'page-checkout.php' ) || ( function_exists( 'is_checkout' ) && is_checkout() ) ) {
		wp_enqueue_style(
			'digistore-checkout',
			DIGISTORE_URI . '/assets/css/checkout.css',
			array( 'digistore-core' ),
			DIGISTORE_VERSION
		);
	}

	if ( is_page_template( 'page-my-account.php' ) || ( function_exists( 'is_account_page' ) && is_account_page() ) ) {
		wp_enqueue_style(
			'digistore-account',
			DIGISTORE_URI . '/assets/css/account.css',
			array( 'digistore-core' ),
			DIGISTORE_VERSION
		);
	}

	// Contact page (registered before responsive.css so the safety net still loads last).
	if ( is_page_template( 'page-contact.php' ) ) {
		wp_enqueue_style(
			'digistore-contact',
			DIGISTORE_URI . '/assets/css/contact.css',
			array( 'digistore-core' ),
			DIGISTORE_VERSION
		);
	}

	if ( class_exists( 'WooCommerce' ) ) {
		wp_enqueue_style(
			'digistore-woocommerce',
			DIGISTORE_URI . '/assets/css/woocommerce.css',
			array( 'digistore-core' ),
			DIGISTORE_VERSION
		);
	}

	// WhatsApp support widget (only when visible on this page).
	if ( function_exists( 'digistore_wa_should_show' ) && digistore_wa_should_show() ) {
		wp_enqueue_style(
			'digistore-whatsapp',
			DIGISTORE_URI . '/assets/css/whatsapp.css',
			array( 'digistore-core' ),
			DIGISTORE_VERSION
		);
		wp_enqueue_script(
			'digistore-whatsapp',
			DIGISTORE_URI . '/assets/js/whatsapp.js',
			array(),
			DIGISTORE_VERSION,
			true
		);
	}

	// 5. Root style.css
	wp_enqueue_style(
		'digistore-style',
		get_stylesheet_uri(),
		array( 'digistore-core' ),
		DIGISTORE_VERSION
	);

	// 5b. Global responsive safety net (loaded last, no redesign).
	wp_enqueue_style(
		'digistore-responsive',
		DIGISTORE_URI . '/assets/css/responsive.css',
		array( 'digistore-style', 'digistore-core' ),
		DIGISTORE_VERSION
	);

	// 6. Global Core JavaScript
	wp_enqueue_script(
		'digistore-main',
		DIGISTORE_URI . '/assets/js/main.js',
		array(),
		DIGISTORE_VERSION,
		true
	);

	// Localize script data
	$checkout_page = get_pages( array( 'meta_key' => '_wp_page_template', 'meta_value' => 'page-checkout.php' ) );
	$checkout_url  = ! empty( $checkout_page ) ? get_permalink( $checkout_page[0]->ID ) : home_url( '/checkout/' );
	if ( function_exists( 'wc_get_checkout_url' ) ) {
		$checkout_url = wc_get_checkout_url();
	}

	$account_page = get_pages( array( 'meta_key' => '_wp_page_template', 'meta_value' => 'page-my-account.php' ) );
	$account_url  = ! empty( $account_page ) ? get_permalink( $account_page[0]->ID ) : home_url( '/my-account/' );
	if ( function_exists( 'wc_get_page_permalink' ) ) {
		$account_url = wc_get_page_permalink( 'myaccount' );
	}

	wp_localize_script(
		'digistore-main',
		'digistoreData',
		array(
			'ajaxUrl'     => admin_url( 'admin-ajax.php' ),
			'nonce'       => wp_create_nonce( 'digistore_nonce' ),
			'homeUrl'     => home_url( '/' ),
			'checkoutUrl' => esc_url( $checkout_url ),
			'accountUrl'  => esc_url( $account_url ),
			'currency'    => function_exists( 'digistore_currency_symbol' ) ? digistore_currency_symbol() : '$',
			'decimals'    => function_exists( 'wc_get_price_decimals' ) ? (int) wc_get_price_decimals() : 2,
			'wcActive'    => class_exists( 'WooCommerce' ),
			'userId'      => get_current_user_id(),
		)
	);

	// 7. Page Specific Scripts
	if ( is_front_page() || is_home() ) {
		wp_enqueue_script(
			'digistore-home',
			DIGISTORE_URI . '/assets/js/home.js',
			array( 'digistore-main' ),
			DIGISTORE_VERSION,
			true
		);
	}

	if ( class_exists( 'WooCommerce' ) ) {
		wp_enqueue_style(
			'digistore-cart',
			DIGISTORE_URI . '/assets/css/cart.css',
			array( 'digistore-core' ),
			DIGISTORE_VERSION
		);
		wp_enqueue_script(
			'digistore-cart',
			DIGISTORE_URI . '/assets/js/cart.js',
			array(),
			DIGISTORE_VERSION,
			true
		);
	}

	if ( is_singular( 'product' ) ) {
		wp_enqueue_script(
			'digistore-product',
			DIGISTORE_URI . '/assets/js/product.js',
			array( 'digistore-main' ),
			DIGISTORE_VERSION,
			true
		);
	}

	if ( function_exists( 'is_shop' ) && ( is_shop() || is_product_taxonomy() || is_product_category() || is_product_tag() ) ) {
		wp_enqueue_script(
			'digistore-shop',
			DIGISTORE_URI . '/assets/js/shop.js',
			array( 'digistore-main' ),
			DIGISTORE_VERSION,
			true
		);

		$attr_labels = array();
		$attr_taxes  = array();
		if ( function_exists( 'wc_get_attribute_taxonomies' ) ) {
			foreach ( wc_get_attribute_taxonomies() as $tax_obj ) {
				$tax = wc_attribute_taxonomy_name( $tax_obj->attribute_name );
				if ( ! taxonomy_exists( $tax ) ) {
					continue;
				}
				$attr_taxes[] = $tax;
				$terms = get_terms( array( 'taxonomy' => $tax, 'hide_empty' => true, 'number' => 30 ) );
				if ( ! is_wp_error( $terms ) && $terms ) {
					foreach ( $terms as $t ) {
						$attr_labels[ $tax ][ $t->slug ] = $t->name;
					}
				}
			}
		}
		$cat_labels = array();
		$cat_terms  = get_terms( array( 'taxonomy' => 'product_cat', 'hide_empty' => false ) );
		if ( ! is_wp_error( $cat_terms ) && $cat_terms ) {
			foreach ( $cat_terms as $t ) {
				$cat_labels[ $t->slug ] = $t->name;
			}
		}

		$initial_cats = array();
		$initial_tags = array();
		if ( function_exists( 'is_product_category' ) && is_product_category() ) {
			$qo = get_queried_object();
			if ( $qo && ! empty( $qo->slug ) ) {
				$initial_cats[] = $qo->slug;
			}
		}
		if ( function_exists( 'is_product_tag' ) && is_product_tag() ) {
			$qo = get_queried_object();
			if ( $qo && ! empty( $qo->slug ) ) {
				$initial_tags[] = $qo->slug;
			}
		}

		wp_localize_script(
			'digistore-shop',
			'digistoreShop',
			array(
				'ajaxUrl'     => admin_url( 'admin-ajax.php' ),
				'nonce'       => wp_create_nonce( 'digistore_nonce' ),
				'defaultSort' => get_theme_mod( 'digistore_shop_default_sort', 'default' ),
				'perpage'     => absint( get_theme_mod( 'digistore_shop_perpage', 12 ) ) ?: 12,
				'view'        => get_theme_mod( 'digistore_shop_view', 'grid' ),
				'attrTaxes'   => $attr_taxes,
				'attrLabels'  => $attr_labels,
				'catLabels'   => $cat_labels,
				'initialCats' => $initial_cats,
				'initialTags' => $initial_tags,
			)
		);
	}

	if ( is_page_template( 'page-checkout.php' ) || ( function_exists( 'is_checkout' ) && is_checkout() ) ) {
		wp_enqueue_script(
			'digistore-checkout',
			DIGISTORE_URI . '/assets/js/checkout.js',
			array( 'digistore-main' ),
			DIGISTORE_VERSION,
			true
		);
	}

	if ( is_page_template( 'page-my-account.php' ) || ( function_exists( 'is_account_page' ) && is_account_page() ) ) {
		wp_enqueue_script(
			'digistore-account',
			DIGISTORE_URI . '/assets/js/account.js',
			array( 'digistore-main' ),
			DIGISTORE_VERSION,
			true
		);
		wp_localize_script(
			'digistore-account',
			'digistoreAccount',
			array(
				'ajaxUrl' => admin_url( 'admin-ajax.php' ),
				'nonce'   => wp_create_nonce( 'digistore_account' ),
				'userId'  => get_current_user_id(),
			)
		);
	}

	if ( is_page_template( 'page-contact.php' ) ) {
		wp_enqueue_script(
			'digistore-contact',
			DIGISTORE_URI . '/assets/js/contact.js',
			array( 'digistore-main' ),
			DIGISTORE_VERSION,
			true
		);
		if ( function_exists( 'digistore_contact_script_data' ) ) {
			wp_localize_script( 'digistore-contact', 'digistoreContact', digistore_contact_script_data() );
		}
	}

	// Comment reply script
	if ( is_singular() && comments_open() && get_option( 'thread_comments' ) ) {
		wp_enqueue_script( 'comment-reply' );
	}
}
add_action( 'wp_enqueue_scripts', 'digistore_scripts' );

/**
 * Add script attributes (defer).
 */
function digistore_script_loader_tag( $tag, $handle, $src ) {
	if ( in_array( $handle, array( 'digistore-main', 'digistore-home', 'digistore-product', 'digistore-checkout', 'digistore-account', 'digistore-cart', 'digistore-shop', 'digistore-contact' ), true ) ) {
		if ( false === strpos( $tag, 'defer' ) ) {
			return str_replace( ' src', ' defer src', $tag );
		}
	}
	return $tag;
}
add_filter( 'script_loader_tag', 'digistore_script_loader_tag', 10, 3 );

/**
 * Cache-bust local theme assets with their file mtime.
 *
 * Theme assets are enqueued with the static DIGISTORE_VERSION, so any edit
 * between theme releases keeps the same ?ver= URL and returning visitors get
 * stale CSS/JS. Replacing the version with the file's mtime (path-based, so
 * it works regardless of the request scheme) gives every local asset a fresh
 * URL exactly when its contents change. External URLs are left untouched.
 *
 * @param string $src Style/script URL.
 * @return string
 */
function digistore_asset_cache_bust( $src ) {
	if ( ! is_string( $src ) || false === strpos( $src, '/themes/digistore/' ) ) {
		return $src;
	}

	$base = explode( '?', $src, 2 );
	$base = $base[0];
	$path = parse_url( $base, PHP_URL_PATH );
	if ( ! is_string( $path ) ) {
		return $src;
	}

	$marker = '/themes/digistore/';
	$pos    = strpos( $path, $marker );
	$rel    = substr( $path, $pos + strlen( $marker ) );
	$file   = get_template_directory() . '/' . $rel;

	if ( '' !== $rel && file_exists( $file ) ) {
		return add_query_arg( 'ver', (string) filemtime( $file ), $base );
	}

	return $src;
}
add_filter( 'style_loader_src', 'digistore_asset_cache_bust', 999 );
add_filter( 'script_loader_src', 'digistore_asset_cache_bust', 999 );
