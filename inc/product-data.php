<?php
/**
 * DigiStore product data registry and synchronization.
 *
 * WooCommerce fields remain authoritative. This module only synchronizes
 * compatibility mirrors and DigiStore-specific presentation/release data.
 *
 * @package DigiStore
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Central metadata registry.
 *
 * @return array<string,array<string,mixed>>
 */
function digistore_product_data_registry() {
	return array(
		'_product_version'        => array( 'source' => 'digistore_canonical', 'owner' => 'digistore_sync_canonical_product_version', 'type' => 'text', 'sanitize' => 'sanitize_text_field', 'validate' => 'digistore_validate_product_version', 'save_authority' => 'digistore canonical version service', 'consumer' => 'hero,health,account,downloads,kb,notifications' ),
		'_product_files_included' => array( 'source' => 'digistore_presentation', 'owner' => 'digistore_ppo_save', 'type' => 'text', 'sanitize' => 'sanitize_text_field', 'save_authority' => 'Product Page Options', 'consumer' => 'product_specs' ),
		'_product_price'          => array( 'source' => 'woocommerce_compat_mirror', 'owner' => 'digistore_sync_wc_price_mirrors', 'type' => 'decimal', 'sanitize' => 'sanitize_text_field', 'save_authority' => 'single WooCommerce mirror service', 'consumer' => 'legacy_templates' ),
		'_product_old_price'      => array( 'source' => 'woocommerce_compat_mirror', 'owner' => 'digistore_sync_wc_price_mirrors', 'type' => 'decimal', 'sanitize' => 'sanitize_text_field', 'save_authority' => 'single WooCommerce mirror service', 'consumer' => 'legacy_templates' ),
		'_dsd_versions'           => array( 'source' => 'digistore_release', 'owner' => 'dsd_download_release_save', 'type' => 'array', 'sanitize' => 'digistore_validate_release_rows', 'save_authority' => 'Download Versions metabox', 'consumer' => 'downloads,notifications,canonical_version' ),
		'_dsp_rating'             => array( 'source' => 'digistore_presentation', 'owner' => 'digistore_ppo_save', 'type' => 'decimal', 'sanitize' => 'digistore_sanitize_rating_override', 'save_authority' => 'Product Page Options', 'consumer' => 'product_hero' ),
		'_dsp_reviews'            => array( 'source' => 'digistore_presentation', 'owner' => 'digistore_ppo_save', 'type' => 'integer', 'sanitize' => 'absint', 'save_authority' => 'Product Page Options', 'consumer' => 'product_hero' ),
		'_dsp_sales'              => array( 'source' => 'digistore_presentation', 'owner' => 'digistore_ppo_save', 'type' => 'integer', 'sanitize' => 'absint', 'save_authority' => 'Product Page Options', 'consumer' => 'product_hero' ),
		'_dsp_health_*'           => array( 'source' => 'digistore_health', 'owner' => 'digistore_ppo_save', 'type' => 'mixed', 'save_authority' => 'Product Health fields', 'consumer' => 'product_health' ),
		'_dsp_badge1_text'        => array( 'source' => 'digistore_presentation', 'owner' => 'digistore_ppo_save', 'type' => 'text', 'sanitize' => 'sanitize_text_field', 'consumer' => 'product_hero' ),
		'_dsp_badge2_text'        => array( 'source' => 'digistore_presentation', 'owner' => 'digistore_ppo_save', 'type' => 'text', 'sanitize' => 'sanitize_text_field', 'consumer' => 'product_hero' ),
		'_dsp_highlights'         => array( 'source' => 'digistore_presentation', 'owner' => 'digistore_ppo_save', 'type' => 'array', 'save_authority' => 'Product Page Options', 'consumer' => 'product_page' ),
		'_dsp_features'           => array( 'source' => 'digistore_presentation', 'owner' => 'digistore_ppo_save', 'type' => 'array', 'save_authority' => 'Product Page Options', 'consumer' => 'product_page' ),
		'_dsp_specs'              => array( 'source' => 'digistore_presentation', 'owner' => 'digistore_ppo_save', 'type' => 'array', 'save_authority' => 'Product Page Options', 'consumer' => 'product_page' ),
		'_dsp_faq'                => array( 'source' => 'digistore_presentation', 'owner' => 'digistore_ppo_save', 'type' => 'array', 'save_authority' => 'Product Page Options', 'consumer' => 'product_page' ),
		'_dsp_changelog'          => array( 'source' => 'digistore_presentation', 'owner' => 'digistore_ppo_save', 'type' => 'array', 'save_authority' => 'Product Page Options', 'consumer' => 'product_page_legacy' ),
	);
}

function digistore_validate_product_version( $version ) {
	$version = trim( ltrim( sanitize_text_field( (string) $version ), 'vV' ) );
	if ( '' === $version ) {
		return '';
	}
	if ( ! preg_match( '/^\d+(?:\.\d+)*(?:-[0-9A-Za-z]+(?:[.-][0-9A-Za-z]+)*)?(?:\+[0-9A-Za-z]+(?:[.-][0-9A-Za-z]+)*)?$/', $version ) ) {
		return '';
	}
	return $version;
}

function digistore_sanitize_rating_override( $value ) {
	if ( '' === $value ) {
		return '';
	}
	return (string) max( 0, min( 5, (float) $value ) );
}

/**
 * Synchronize compatibility price mirrors from a WooCommerce product object.
 *
 * This never writes WooCommerce price fields.
 */
function digistore_sync_wc_price_mirrors( $product ) {
	if ( is_numeric( $product ) ) {
		$product = function_exists( 'wc_get_product' ) ? wc_get_product( absint( $product ) ) : null;
	}
	if ( ! $product instanceof WC_Product ) {
		return;
	}

	$post_id = absint( $product->get_id() );
	if ( ! $post_id ) {
		return;
	}
	if ( $product->is_type( 'variable' ) ) {
		delete_post_meta( $post_id, '_product_price' );
		delete_post_meta( $post_id, '_product_old_price' );
		return;
	}

	$regular = (string) $product->get_regular_price();
	$sale = (string) $product->get_sale_price();
	$effective = (string) $product->get_price();
	$active_sale = '' !== $sale && '' !== $regular && (float) $sale < (float) $regular && $product->is_on_sale();

	$effective = '' !== $effective ? wc_format_decimal( $effective, wc_get_price_decimals() ) : '';
	$regular = '' !== $regular ? wc_format_decimal( $regular, wc_get_price_decimals() ) : '';
	$current_price = get_post_meta( $post_id, '_product_price', true );
	$current_regular = get_post_meta( $post_id, '_product_old_price', true );
	$next_regular = $active_sale ? $regular : '';

	if ( '' === $effective ) {
		if ( '' !== $current_price ) {
			delete_post_meta( $post_id, '_product_price' );
		}
	} elseif ( (string) $current_price !== $effective ) {
		update_post_meta( $post_id, '_product_price', $effective );
	}
	if ( '' === $next_regular ) {
		if ( '' !== $current_regular ) {
			delete_post_meta( $post_id, '_product_old_price' );
		}
	} elseif ( (string) $current_regular !== $next_regular ) {
		update_post_meta( $post_id, '_product_old_price', $next_regular );
	}
}

add_action( 'woocommerce_admin_process_product_object', 'digistore_sync_wc_price_mirrors', 30 );
add_action( 'woocommerce_update_product', 'digistore_sync_wc_price_mirrors', 20 );
add_action( 'woocommerce_update_product_variation', 'digistore_sync_wc_price_mirrors', 20 );
add_action( 'woocommerce_rest_insert_product_object', 'digistore_sync_wc_price_mirrors', 20 );
add_action( 'woocommerce_new_product', 'digistore_sync_wc_price_mirrors', 20 );

/**
 * Canonical product version from DigiStore versioned releases.
 *
 * The latest valid release never overwrites a newer manual version.
 */
function digistore_sync_canonical_product_version( $post_id ) {
	$post_id = absint( $post_id );
	if ( ! $post_id || 'product' !== get_post_type( $post_id ) ) {
		return '';
	}
	$release_version = '';
	if ( function_exists( 'dsd_latest' ) ) {
		$latest = dsd_latest( $post_id );
		if ( is_array( $latest ) ) {
			$release_version = digistore_validate_product_version( $latest['version'] ?? '' );
		}
	}
	$current = trim( ltrim( (string) get_post_meta( $post_id, '_product_version', true ), 'vV' ) );
	if ( '' !== $release_version ) {
		$current_display = $current;
		if ( '' === $current_display || 0 < version_compare( $release_version, $current_display ) ) {
			update_post_meta( $post_id, '_product_version', $release_version );
		}
		return $release_version;
	}
	return $current;
}

add_action( 'dsd_version_added', 'digistore_sync_canonical_product_version', 5, 1 );
add_action( 'woocommerce_admin_process_product_object', function( $product ) {
	if ( $product instanceof WC_Product ) {
		digistore_sync_canonical_product_version( $product->get_id() );
	}
}, 40 );

/**
 * Publish exactly one customer notification for a DigiStore release.
 */
function digistore_product_release_published( $post_id, $version ) {
	$post_id = absint( $post_id );
	$version = digistore_validate_product_version( $version );
	if ( ! $post_id || '' === $version || 'product' !== get_post_type( $post_id ) || 'publish' !== get_post_status( $post_id ) ) {
		return false;
	}
	if ( wp_is_post_autosave( $post_id ) || wp_is_post_revision( $post_id ) ) {
		return false;
	}

	$key = $post_id . ':' . strtolower( $version );
	$notified = get_post_meta( $post_id, '_dsp_release_notified_versions', true );
	$notified = is_array( $notified ) ? $notified : array();
	if ( in_array( $key, $notified, true ) ) {
		return false;
	}

	digistore_sync_canonical_product_version( $post_id );
	$customer_ids = array();
	if ( function_exists( 'dsh_product_owners' ) ) {
		$customer_ids = array_merge( $customer_ids, dsh_product_owners( $post_id ) );
	}
	global $wpdb;
	// 1. Modern wishlist tables (dsw_lists + dsw_items).
	if ( function_exists( 'dsw_table' ) ) {
		$lists_t = dsw_table( 'lists' );
		$items_t = dsw_table( 'items' );
		$dsw_uids = $wpdb->get_col(
			$wpdb->prepare(
				"SELECT DISTINCT l.user_id FROM {$items_t} i INNER JOIN {$lists_t} l ON l.id = i.list_id WHERE i.product_id = %d LIMIT 500",
				$post_id
			)
		);
		$customer_ids = array_merge( $customer_ids, array_map( 'absint', (array) $dsw_uids ) );
	}
	// 2. Legacy serialized digistore_wishlist usermeta (verify exact integer/string ID membership).
	$like_raw = '%' . $wpdb->esc_like( (string) $post_id ) . '%';
	$legacy_rows = $wpdb->get_results(
		$wpdb->prepare( "SELECT user_id, meta_value FROM {$wpdb->usermeta} WHERE meta_key = 'digistore_wishlist' AND meta_value LIKE %s LIMIT 500", $like_raw ),
		ARRAY_A
	);
	foreach ( (array) $legacy_rows as $lrow ) {
		$vals = maybe_unserialize( $lrow['meta_value'] );
		if ( is_array( $vals ) && in_array( $post_id, array_map( 'absint', $vals ), true ) ) {
			$customer_ids[] = absint( $lrow['user_id'] );
		}
	}
	$customer_ids = array_values( array_unique( array_filter( array_map( 'absint', $customer_ids ) ) ) );

	if ( function_exists( 'dsn_notify' ) ) {
		$product = function_exists( 'wc_get_product' ) ? wc_get_product( $post_id ) : null;
		$name = $product ? $product->get_name() : get_the_title( $post_id );
		$url = function_exists( 'dsd_center_url' ) ? dsd_center_url() : home_url( '/my-account/' );
		foreach ( $customer_ids as $customer_id ) {
			dsn_notify(
				$customer_id,
				'download',
				sprintf( __( '%s — files v%s ready', 'digistore' ), $name, $version ),
				__( 'A new downloadable release is available in your Downloads Center.', 'digistore' ),
				array( 'object_type' => 'product', 'object_id' => $post_id, 'action_url' => $url )
			);
		}
	}

	$notified[] = $key;
	update_post_meta( $post_id, '_dsp_release_notified_versions', array_values( array_unique( $notified ) ) );
	do_action( 'digistore_product_release_published', $post_id, $version, $key );
	return true;
}
add_action( 'dsd_version_added', 'digistore_product_release_published', 30, 2 );

/**
 * Readiness warnings for the native product editor.
 *
 * @return array<int,string>
 */
function digistore_product_readiness( $post_id ) {
	$post_id = absint( $post_id );
	$warnings = array();
	if ( ! $post_id ) {
		return $warnings;
	}

	$title = get_the_title( $post_id );
	if ( '' === trim( (string) $title ) ) {
		$warnings[] = __( 'Add a product title.', 'digistore' );
	}
	if ( '' === trim( (string) get_the_excerpt( $post_id ) ) ) {
		$warnings[] = __( 'Add a short description.', 'digistore' );
	}
	if ( ! get_post_thumbnail_id( $post_id ) ) {
		$warnings[] = __( 'Add a featured image.', 'digistore' );
	}
	if ( ! wp_get_object_terms( $post_id, 'product_cat', array( 'fields' => 'ids', 'hide_empty' => false ) ) ) {
		$warnings[] = __( 'Assign at least one product category.', 'digistore' );
	}

	if ( function_exists( 'wc_get_product' ) ) {
		$product = wc_get_product( $post_id );
		if ( $product ) {
			if ( '' === (string) $product->get_sku() ) {
				$warnings[] = __( 'Add a SKU if required by your store policy.', 'digistore' );
			}
			if ( $product->is_type( 'variable' ) ) {
				$valid_variations = $product->get_visible_children();
				if ( empty( $valid_variations ) ) {
					$warnings[] = __( 'Add at least one valid visible variation.', 'digistore' );
				}
			} elseif ( $product->is_type( 'grouped' ) ) {
				if ( empty( $product->get_children() ) ) {
					$warnings[] = __( 'Add linked child products to this grouped product.', 'digistore' );
				}
			} elseif ( $product->is_type( 'external' ) ) {
				if ( '' === trim( (string) $product->get_product_url() ) ) {
					$warnings[] = __( 'Add the external product URL.', 'digistore' );
				}
			} elseif ( '' === (string) $product->get_regular_price() ) {
				$warnings[] = __( 'Add a regular price in WooCommerce Product data.', 'digistore' );
			}
			if ( '' !== (string) $product->get_regular_price() && '' !== (string) $product->get_sale_price() && (float) $product->get_sale_price() >= (float) $product->get_regular_price() ) {
				$warnings[] = __( 'The sale price must be lower than the regular price.', 'digistore' );
			}
			if ( $product->is_downloadable() ) {
				if ( empty( $product->get_downloads() ) ) {
					$warnings[] = __( 'Add at least one WooCommerce downloadable file.', 'digistore' );
				}
				if ( ! $product->is_virtual() ) {
					$warnings[] = __( 'Downloadable products may be marked virtual to avoid shipping.', 'digistore' );
				}
			}
		}
	}

	$version = function_exists( 'dsh_version' ) ? dsh_version( $post_id ) : (string) get_post_meta( $post_id, '_product_version', true );
	if ( '' !== $version && ! preg_match( '/^[A-Za-z0-9][A-Za-z0-9._-]*$/', $version ) ) {
		$warnings[] = __( 'The canonical product version contains unsupported characters.', 'digistore' );
	}

	return array_values( array_unique( $warnings ) );
}
