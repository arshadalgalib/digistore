<?php
/**
 * DigiStore — Custom Post Types & Meta Boxes
 * Provides native digital product management when WooCommerce is not installed
 *
 * @package DigiStore
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Register Product Custom Post Type and Taxonomies if WooCommerce is not active.
 */
function digistore_register_post_types() {
	if ( ! class_exists( 'WooCommerce' ) ) {
		// Register Product Post Type
		$labels = array(
			'name'                  => _x( 'Products', 'Post type general name', 'digistore' ),
			'singular_name'         => _x( 'Product', 'Post type singular name', 'digistore' ),
			'menu_name'             => _x( 'Products', 'Admin Menu text', 'digistore' ),
			'name_admin_bar'        => _x( 'Product', 'Add New on Toolbar', 'digistore' ),
			'add_new'               => __( 'Add New', 'digistore' ),
			'add_new_item'          => __( 'Add New Product', 'digistore' ),
			'new_item'              => __( 'New Product', 'digistore' ),
			'edit_item'             => __( 'Edit Product', 'digistore' ),
			'view_item'             => __( 'View Product', 'digistore' ),
			'all_items'             => __( 'All Products', 'digistore' ),
			'search_items'          => __( 'Search Products', 'digistore' ),
			'parent_item_colon'     => __( 'Parent Products:', 'digistore' ),
			'not_found'             => __( 'No products found.', 'digistore' ),
			'not_found_in_trash'    => __( 'No products found in Trash.', 'digistore' ),
			'featured_image'        => _x( 'Product Cover Image', 'Overrides the “Set featured image” phrase', 'digistore' ),
			'set_featured_image'    => _x( 'Set product image', 'Overrides the “Set featured image” phrase', 'digistore' ),
			'remove_featured_image' => _x( 'Remove product image', 'Overrides the “Remove featured image” phrase', 'digistore' ),
			'use_featured_image'    => _x( 'Use as product image', 'Overrides the “Use as featured image” phrase', 'digistore' ),
			'archives'              => _x( 'Product archives', 'The post type archive label', 'digistore' ),
		);

		$args = array(
			'labels'             => $labels,
			'public'             => true,
			'publicly_queryable' => true,
			'show_ui'            => true,
			'show_in_menu'       => true,
			'query_var'          => true,
			'rewrite'            => array( 'slug' => 'product' ),
			'capability_type'    => 'post',
			'has_archive'        => 'products',
			'hierarchical'       => false,
			'menu_position'      => 5,
			'menu_icon'          => 'dashicons-cart',
			'supports'           => array( 'title', 'editor', 'thumbnail', 'excerpt', 'comments', 'custom-fields' ),
			'show_in_rest'       => true,
		);

		register_post_type( 'product', $args );

		// Register Product Category Taxonomy
		$cat_labels = array(
			'name'              => _x( 'Product Categories', 'taxonomy general name', 'digistore' ),
			'singular_name'     => _x( 'Product Category', 'taxonomy singular name', 'digistore' ),
			'search_items'      => __( 'Search Categories', 'digistore' ),
			'all_items'         => __( 'All Categories', 'digistore' ),
			'parent_item'       => __( 'Parent Category', 'digistore' ),
			'parent_item_colon' => __( 'Parent Category:', 'digistore' ),
			'edit_item'         => __( 'Edit Category', 'digistore' ),
			'update_item'       => __( 'Update Category', 'digistore' ),
			'add_new_item'      => __( 'Add New Category', 'digistore' ),
			'new_item_name'     => __( 'New Category Name', 'digistore' ),
			'menu_name'         => __( 'Categories', 'digistore' ),
		);

		$cat_args = array(
			'hierarchical'      => true,
			'labels'            => $cat_labels,
			'show_ui'           => true,
			'show_admin_column' => true,
			'query_var'         => true,
			'rewrite'           => array( 'slug' => 'product-category' ),
			'show_in_rest'      => true,
		);

		register_taxonomy( 'product_cat', array( 'product' ), $cat_args );
	}
}
add_action( 'init', 'digistore_register_post_types' );

/**
 * NOTE: The legacy `support_ticket` CPT was removed with the old ticket
 * systems. Tickets now live in custom tables managed by inc/support/.
 */

/**
 * Register Product Meta Box.
 */
function digistore_add_product_metaboxes() {
	add_meta_box(
		'digistore_product_details',
		__( 'DigiStore — Product Facts (live)', 'digistore' ),
		'digistore_render_product_metabox',
		'product',
		'normal',
		'high'
	);
}
add_action( 'add_meta_boxes', 'digistore_add_product_metaboxes' );

/**
 * Is this product a real WooCommerce product object?
 */
function digistore_metabox_wc_product( $post_id ) {
	if ( ! function_exists( 'wc_get_product' ) ) {
		return false;
	}
	$product = wc_get_product( absint( $post_id ) );
	return $product ? $product : false;
}

/**
 * Canonical theme mirrors from a WooCommerce product.
 * _product_price = effective (sale ?: regular); _product_old_price = regular when on sale.
 *
 * @return array [price, old_price]
 */
function digistore_wc_mirror_prices( $product ) {
	$regular = (float) $product->get_regular_price();
	$sale    = (float) $product->get_sale_price();
	if ( $sale > 0 && $regular > 0 && $sale < $regular ) {
		return array( (string) $sale, (string) $regular );
	}
	if ( $regular > 0 ) {
		return array( (string) $regular, '' );
	}
	$price = (float) $product->get_price();
	return array( $price > 0 ? (string) $price : '', '' );
}

/**
 * Render Product Meta Box HTML.
 *
 * WooCommerce is the source of truth when active: price fields use Woo
 * semantics (Regular/Sale), rating & sales are live Woo values (read-only).
 * Theme postmeta is kept as a synced mirror for fast template reads.
 */
function digistore_render_product_metabox( $post ) {
	wp_nonce_field( 'digistore_save_product_meta', 'digistore_product_meta_nonce' );

	$sym = function_exists( 'get_woocommerce_currency_symbol' ) ? get_woocommerce_currency_symbol() : '$';
	$wc_product = digistore_metabox_wc_product( $post->ID );

	if ( $wc_product ) {
		$mirror = digistore_wc_mirror_prices( $wc_product );
		$price      = $mirror[0] !== '' ? $mirror[0] : get_post_meta( $post->ID, '_product_price', true );
		$old_price  = $mirror[1] !== '' ? $mirror[1] : get_post_meta( $post->ID, '_product_old_price', true );
	} else {
		$price     = get_post_meta( $post->ID, '_product_price', true );
		$old_price = get_post_meta( $post->ID, '_product_old_price', true );
	}
	$rating         = get_post_meta( $post->ID, '_product_rating', true );
	$sales          = get_post_meta( $post->ID, '_product_sales', true );
	$version        = get_post_meta( $post->ID, '_product_version', true );
	$files_included = get_post_meta( $post->ID, '_product_files_included', true );

	if ( $wc_product ) {
		$live_rating  = (float) $wc_product->get_average_rating();
		$live_reviews = (int) $wc_product->get_review_count();
		$live_sales   = (int) $wc_product->get_total_sales();
	}
	?>
	<style>
		.ds-meta-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 16px; margin-top: 10px; }
		.ds-meta-field { display: flex; flex-direction: column; }
		.ds-meta-field label { font-weight: 600; margin-bottom: 5px; font-size: 13px; }
		.ds-meta-field input, .ds-meta-field select { padding: 6px 10px; border-radius: 4px; border: 1px solid #ccc; }
		.ds-sync-note { background: #f0f6ff; border: 1px solid #c5dbff; border-radius: 4px; padding: 8px 12px; margin-top: 10px; font-size: 13px; }
		.ds-live-val { padding: 6px 10px; border-radius: 4px; border: 1px solid #e2e2e2; background: #f6f7f7; font-size: 14px; }
	</style>

	<?php if ( $wc_product ) : ?>
		<p class="ds-sync-note">
			<?php esc_html_e( 'Price is edited in the WooCommerce “Product data” panel. Version, files, rating and sales are edited in “DigiStore — Product Page Options” below — this box only mirrors the live values.', 'digistore' ); ?>
		</p>
	<?php endif; ?>

	<div class="ds-meta-grid">
		<?php if ( ! $wc_product ) : ?>
			<div class="ds-meta-field">
				<label for="_product_price"><?php printf( esc_html__( 'Regular Price (%s)', 'digistore' ), esc_html( $sym ) ); ?></label>
				<input type="number" step="any" id="_product_price" name="_product_price" value="<?php echo esc_attr( $price ); ?>" />
			</div>
			<div class="ds-meta-field">
				<label for="_product_old_price"><?php printf( esc_html__( 'Original / Old Price (%s)', 'digistore' ), esc_html( $sym ) ); ?></label>
				<input type="number" step="any" id="_product_old_price" name="_product_old_price" value="<?php echo esc_attr( $old_price ); ?>" />
			</div>
		<?php endif; ?>
		<?php if ( $wc_product ) : ?>
			<div class="ds-meta-field">
				<label><?php esc_html_e( 'Rating (live from WooCommerce reviews)', 'digistore' ); ?></label>
				<span class="ds-live-val"><?php echo esc_html( sprintf( __( '%1$s / 5 (%2$d reviews)', 'digistore' ), number_format( $live_rating, 1 ), $live_reviews ) ); ?></span>
			</div>
			<div class="ds-meta-field">
				<label><?php esc_html_e( 'Sales (live from WooCommerce orders)', 'digistore' ); ?></label>
				<span class="ds-live-val"><?php echo esc_html( number_format_i18n( $live_sales ) ); ?></span>
			</div>
			<div class="ds-meta-field">
				<label><?php esc_html_e( 'Version (edit in Product Page Options — Health)', 'digistore' ); ?></label>
				<span class="ds-live-val"><?php echo esc_html( '' !== $version ? 'v' . ltrim( $version, 'vV' ) : '—' ); ?></span>
			</div>
			<div class="ds-meta-field">
				<label><?php esc_html_e( 'Files included (edit in Product Page Options — Health)', 'digistore' ); ?></label>
				<span class="ds-live-val"><?php echo esc_html( $files_included ? $files_included : '—' ); ?></span>
			</div>
		<?php else : ?>
			<div class="ds-meta-field">
				<label for="_product_rating"><?php esc_html_e( 'Rating (e.g. 4.8)', 'digistore' ); ?></label>
				<input type="number" step="0.1" min="1" max="5" id="_product_rating" name="_product_rating" value="<?php echo esc_attr( $rating ); ?>" />
			</div>
			<div class="ds-meta-field">
				<label for="_product_sales"><?php esc_html_e( 'Sales Count', 'digistore' ); ?></label>
				<input type="number" id="_product_sales" name="_product_sales" value="<?php echo esc_attr( $sales ); ?>" />
			</div>
		<?php endif; ?>
		<?php if ( ! $wc_product ) : ?>
		<div class="ds-meta-field">
			<label for="_product_version"><?php esc_html_e( 'Software Version', 'digistore' ); ?></label>
			<input type="text" id="_product_version" name="_product_version" value="<?php echo esc_attr( $version ); ?>" placeholder="v2.4.0" />
		</div>
		<div class="ds-meta-field">
			<label for="_product_files_included"><?php esc_html_e( 'Files Included', 'digistore' ); ?></label>
			<input type="text" id="_product_files_included" name="_product_files_included" value="<?php echo esc_attr( $files_included ? $files_included : 'PHP, CSS, JS, Documentation' ); ?>" />
		</div>
		<?php endif; ?>
	</div>
	<?php
}

/**
 * Save Product Meta Box Data.
 *
 * Prices are edited only in WooCommerce's Product data panel; this box
 * saves theme-only fields. Theme price mirrors refresh from Woo via
 */
function digistore_save_product_meta( $post_id ) {
	if ( ! isset( $_POST['digistore_product_meta_nonce'] ) || ! wp_verify_nonce( $_POST['digistore_product_meta_nonce'], 'digistore_save_product_meta' ) ) {
		return;
	}

	if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
		return;
	}

	if ( ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}

	$wc_product = digistore_metabox_wc_product( $post_id );

	$fields = array(
		'_product_version'        => 'sanitize_text_field',
		'_product_files_included' => 'sanitize_text_field',
	);

	if ( ! $wc_product ) {
		// Legacy standalone mode: theme meta is the only store.
		$fields['_product_price']     = 'sanitize_text_field';
		$fields['_product_old_price'] = 'sanitize_text_field';
		$fields['_product_rating']    = 'sanitize_text_field';
		$fields['_product_sales']     = 'absint';
	}
	// Note: rating/sales inputs only exist in legacy mode; in Woo mode the
	// live values are authoritative and need no stored copy.

	foreach ( $fields as $field => $sanitizer ) {
		if ( isset( $_POST[ $field ] ) ) {
			$value = call_user_func( $sanitizer, $_POST[ $field ] );
			update_post_meta( $post_id, $field, $value );
		}
	}
}
add_action( 'save_post_product', 'digistore_save_product_meta' );

