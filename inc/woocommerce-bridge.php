<?php
/**
 * DigiStore — WooCommerce Bridge
 *
 * @package DigiStore
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Is the current product a real WooCommerce product?
 */
function digistore_is_wc_product( $post_id = 0 ) {
	if ( ! function_exists( 'wc_get_product' ) ) {
		return false;
	}
	if ( ! $post_id ) {
		$post_id = get_the_ID();
	}
	return (bool) wc_get_product( $post_id );
}

/**
 * Currency system, fully integrated with WooCommerce → Settings → General →
 * Currency options (currency code, position, separators). This theme only
 * guarantees the BDT sign; everything else flows from WooCommerce.
 *
 * - Symbol: always ৳ for BDT (store-wide: shop, product, cart, checkout,
 *   orders, emails, account).
 * - Decimals: whole-number prices for BDT (no 12.99-type fractions).
 * - Position/separators: respected from WooCommerce settings untouched.
 */
function digistore_bdt_currency_symbol( $symbol, $currency ) {
	if ( 'BDT' === $currency ) {
		return '৳';
	}
	return $symbol;
}
add_filter( 'woocommerce_currency_symbol', 'digistore_bdt_currency_symbol', 10, 2 );

function digistore_bdt_price_decimals( $decimals ) {
	if ( function_exists( 'get_woocommerce_currency' ) && 'BDT' === get_woocommerce_currency() ) {
		return 0;
	}
	return $decimals;
}
add_filter( 'wc_get_price_decimals', 'digistore_bdt_price_decimals', 20, 1 );

/**
 * Keep a readable gap between the amount and the currency sign.
 * Handles signs wrapped in <span class="woocommerce-Price-currencySymbol">.
 */
function digistore_bdt_price_spacing( $html ) {
	// Taka sign (primary).
	if ( false !== strpos( $html, '৳' ) ) {
		$html = preg_replace( '/([0-9])((?:<[^>]*>)*)৳/u', '$1 $2৳', $html );
		$html = preg_replace( '/৳((?:<\/span>|<[^>]*>)*)([0-9])/u', '৳$1 $2', $html );
	}
	// BDT code (gateways/emails that print the code instead of the sign).
	if ( false !== strpos( $html, 'BDT' ) ) {
		$html = preg_replace( '/([0-9])((?:<[^>]*>)*)BDT/', '$1 $2BDT', $html );
		$html = preg_replace( '/BDT((?:<\/span>|<[^>]*>)*)([0-9])/', 'BDT$1 $2', $html );
	}
	return $html;
}
add_filter( 'wc_price', 'digistore_bdt_price_spacing', 20, 1 );

/**
 * Enqueue variation scripts + product data on single product pages.
 */
function digistore_wc_product_assets() {
	if ( ! is_singular( 'product' ) || ! function_exists( 'wc_get_product' ) ) {
		return;
	}
	if ( is_a( wc_get_product( get_the_ID() ), 'WC_Product_Variable' ) ) {
		wp_enqueue_script( 'wc-add-to-cart-variation' );
	}
}
add_action( 'wp_enqueue_scripts', 'digistore_wc_product_assets', 20 );

if ( class_exists( 'WooCommerce' ) ) {

	// Remove default wrappers
	remove_action( 'woocommerce_before_main_content', 'woocommerce_output_content_wrapper', 10 );
	remove_action( 'woocommerce_after_main_content', 'woocommerce_output_content_wrapper_end', 10 );

	// Add custom wrappers matching theme container (header.php already opens <main id="main">).
	function digistore_wc_wrapper_start() {
		echo '<div class="site-main wrap" style="padding-top:48px;padding-bottom:96px;">';
	}
	add_action( 'woocommerce_before_main_content', 'digistore_wc_wrapper_start', 10 );

	function digistore_wc_wrapper_end() {
		echo '</div>';
	}
	add_action( 'woocommerce_after_main_content', 'digistore_wc_wrapper_end', 10 );

	/**
	 * Detach the core single-product callbacks that DigiStore renders itself.
	 *
	 * The theme fires every standard single-product hook (see
	 * single-product.php and template-parts/product/hero.php) but keeps its
	 * own gallery, title, price, add-to-cart form, tabs and related products.
	 * Removing the core callbacks prevents duplicate markup while leaving the
	 * hooks available to extensions.
	 */
	function digistore_wc_single_product_hooks() {
		if ( ! is_singular( 'product' ) ) {
			return;
		}

		remove_action( 'woocommerce_before_single_product_summary', 'woocommerce_show_product_sale_flash', 10 );
		remove_action( 'woocommerce_before_single_product_summary', 'woocommerce_show_product_images', 20 );

		remove_action( 'woocommerce_single_product_summary', 'woocommerce_template_single_title', 5 );
		remove_action( 'woocommerce_single_product_summary', 'woocommerce_template_single_rating', 10 );
		remove_action( 'woocommerce_single_product_summary', 'woocommerce_template_single_price', 10 );
		remove_action( 'woocommerce_single_product_summary', 'woocommerce_template_single_excerpt', 20 );
		remove_action( 'woocommerce_single_product_summary', 'woocommerce_template_single_add_to_cart', 30 );
		remove_action( 'woocommerce_single_product_summary', 'woocommerce_template_single_meta', 40 );
		remove_action( 'woocommerce_single_product_summary', 'woocommerce_template_single_sharing', 50 );

		remove_action( 'woocommerce_after_single_product_summary', 'woocommerce_output_product_data_tabs', 10 );
		remove_action( 'woocommerce_after_single_product_summary', 'woocommerce_output_related_products', 20 );
	}
	add_action( 'wp', 'digistore_wc_single_product_hooks' );

	/**
	 * Detach core archive-loop callbacks that the theme's own toolbar and
	 * pager replace. Scoped to WooCommerce archives so shortcode loops keep
	 * their default result count, ordering and pagination.
	 */
	function digistore_wc_shop_loop_hooks() {
		if ( ! ( is_shop() || is_product_taxonomy() ) ) {
			return;
		}

		remove_action( 'woocommerce_before_shop_loop', 'woocommerce_output_all_notices', 10 );
		remove_action( 'woocommerce_before_shop_loop', 'woocommerce_result_count', 20 );
		remove_action( 'woocommerce_before_shop_loop', 'woocommerce_catalog_ordering', 30 );
		remove_action( 'woocommerce_after_shop_loop', 'woocommerce_pagination', 10 );
	}
	add_action( 'wp', 'digistore_wc_shop_loop_hooks' );

	/**
	 * Core callbacks used by WooCommerce's content-product.php loop.
	 *
	 * @return array<string, array<string, int>>
	 */
	function digistore_wc_loop_core_callbacks() {
		return array(
			'woocommerce_before_shop_loop_item'       => array(
				'woocommerce_template_loop_product_link_open' => 10,
			),
			'woocommerce_before_shop_loop_item_title' => array(
				'woocommerce_show_product_loop_sale_flash'   => 10,
				'woocommerce_template_loop_product_thumbnail' => 10,
			),
			'woocommerce_shop_loop_item_title'        => array(
				'woocommerce_template_loop_product_title' => 10,
			),
			'woocommerce_after_shop_loop_item_title'  => array(
				'woocommerce_template_loop_rating' => 5,
				'woocommerce_template_loop_price'  => 10,
			),
			'woocommerce_after_shop_loop_item'        => array(
				'woocommerce_template_loop_product_link_close' => 5,
				'woocommerce_template_loop_add_to_cart'        => 10,
			),
		);
	}

	/**
	 * Temporarily remove the core loop callbacks while a DigiStore card is
	 * rendered, so the standard hooks can fire without duplicating the card's
	 * own image, title, price or add-to-cart button.
	 *
	 * @return array<int, array{0:string,1:string,2:int}>
	 */
	function digistore_wc_suspend_loop_callbacks() {
		$removed = array();
		foreach ( digistore_wc_loop_core_callbacks() as $hook => $callbacks ) {
			foreach ( $callbacks as $callback => $priority ) {
				if ( false !== has_action( $hook, $callback ) ) {
					remove_action( $hook, $callback, $priority );
					$removed[] = array( $hook, $callback, $priority );
				}
			}
		}
		return $removed;
	}

	/**
	 * Restore callbacks removed by digistore_wc_suspend_loop_callbacks().
	 *
	 * @param array<int, array{0:string,1:string,2:int}> $removed Removed callbacks.
	 */
	function digistore_wc_restore_loop_callbacks( $removed ) {
		foreach ( (array) $removed as $row ) {
			if ( isset( $row[0], $row[1], $row[2] ) ) {
				add_action( $row[0], $row[1], $row[2] );
			}
		}
	}

	// Sync cart fragments for header badge, drawer & totals.
	function digistore_wc_cart_fragments( $fragments ) {
		if ( ! WC()->cart ) {
			return $fragments;
		}
		$count = WC()->cart->get_cart_contents_count();
		$total = WC()->cart->get_cart_total();

		$fragments['#cartCount'] = '<span class="badge-dot" id="cartCount">' . esc_html( $count ) . '</span>';
		$fragments['#cartTotal'] = '<strong id="cartTotal">' . wp_kses_post( $total ) . '</strong>';
		$fragments['#cartQtyTxt'] = '<span class="muted" style="font-weight:500;font-size:.85rem" id="cartQtyTxt">(' . esc_html( $count ) . ' ' . esc_html( _n( 'item', 'items', $count, 'digistore' ) ) . ')</span>';
		$fragments['#cartBody'] = '<div class="drawer__bd" id="cartBody" data-wc="1">' . digistore_wc_minicart_html() . '</div>';

		return $fragments;
	}
	add_filter( 'woocommerce_add_to_cart_fragments', 'digistore_wc_cart_fragments' );

	/**
	 * Mini-cart items HTML for the header drawer (server-side, always fresh).
	 */
	function digistore_wc_minicart_html( $empty = '', $browse_url = '' ) {
		if ( '' === $empty ) {
			$empty = get_theme_mod( 'digistore_cart_empty', __( 'Your cart is empty.', 'digistore' ) );
		}
		if ( '' === $browse_url ) {
			$browse_url = home_url( '/#products' );
		}
		if ( ! WC()->cart || WC()->cart->is_empty() ) {
			return '<div class="empty"><i class="fa-solid fa-bag-shopping"></i><p>' . esc_html( $empty ) . '<br><a href="' . esc_url( $browse_url ) . '" style="color:var(--brand-600)">' . esc_html__( 'Browse products', 'digistore' ) . ' →</a></p></div>';
		}
		$html = '';
		foreach ( WC()->cart->get_cart() as $key => $item ) {
			$product = isset( $item['data'] ) && is_object( $item['data'] ) ? $item['data'] : false;
			if ( ! $product || ! $product->exists() ) {
				continue;
			}
			$name = $product->get_name();
			if ( ! empty( $item['digistore_support_addon'] ) ) {
				$name .= ' + ' . __( '12mo support', 'digistore' );
			}
			$html .= '<div class="citem" data-key="' . esc_attr( $key ) . '">'
				. '<img src="' . esc_url( wp_get_attachment_image_url( $product->get_image_id(), 'thumbnail' ) ?: wc_placeholder_img_src() ) . '" alt="">'
				. '<div><h5>' . esc_html( $name ) . '</h5>'
				. '<div class="qty"><button type="button" data-wc-dec="' . esc_attr( $key ) . '" aria-label="Decrease quantity"><i class="fa-solid fa-minus"></i></button>'
				. '<b>' . esc_html( $item['quantity'] ) . '</b>'
				. '<button type="button" data-wc-inc="' . esc_attr( $key ) . '" aria-label="Increase quantity"><i class="fa-solid fa-plus"></i></button></div></div>'
				. '<div class="citem__r"><strong>' . wp_kses_post( WC()->cart->get_product_subtotal( $product, $item['quantity'] ) ) . '</strong>'
				. '<button type="button" data-wc-del="' . esc_attr( $key ) . '">' . esc_html__( 'Remove', 'digistore' ) . '</button></div></div>';
		}
		return $html;
	}

	/**
	 * AJAX: refresh mini-cart drawer (qty change / remove / open).
	 */
	function digistore_ajax_wc_minicart() {
		check_ajax_referer( 'digistore_nonce', 'nonce' );
		$key = isset( $_POST['key'] ) ? wc_clean( wp_unslash( $_POST['key'] ) ) : '';
		$op  = isset( $_POST['op'] ) ? sanitize_key( wp_unslash( $_POST['op'] ) ) : 'get';
		if ( $key && WC()->cart ) {
			$current = WC()->cart->get_cart_item( $key );
			$qty     = is_array( $current ) && isset( $current['quantity'] ) ? (int) $current['quantity'] : 0;
			$prod    = is_array( $current ) && isset( $current['data'] ) && is_object( $current['data'] ) ? $current['data'] : null;
			if ( 'inc' === $op ) {
				if ( $prod && $prod->is_sold_individually() ) {
					$next_qty = 1;
				} else {
					$max_qty  = $prod ? (int) $prod->get_max_purchase_quantity() : -1;
					$next_qty = $qty + 1;
					if ( $max_qty > 0 ) {
						$next_qty = min( $max_qty, $next_qty );
					}
				}
				WC()->cart->set_quantity( $key, $next_qty );
			} elseif ( 'dec' === $op ) {
				WC()->cart->set_quantity( $key, max( 0, $qty - 1 ) );
			} elseif ( 'del' === $op ) {
				WC()->cart->remove_cart_item( $key );
			}
		}
		wp_send_json_success( array(
			'html'  => digistore_wc_minicart_html(),
			'count' => WC()->cart ? WC()->cart->get_cart_contents_count() : 0,
			'total' => WC()->cart ? WC()->cart->get_cart_total() : '',
		) );
	}
	add_action( 'wp_ajax_digistore_wc_minicart', 'digistore_ajax_wc_minicart' );
	add_action( 'wp_ajax_nopriv_digistore_wc_minicart', 'digistore_ajax_wc_minicart' );

	/**
	 * AJAX: live checkout order-summary (items + totals rows).
	 */
	function digistore_ajax_checkout_summary() {
		check_ajax_referer( 'digistore_nonce', 'nonce' );
		if ( ! WC()->cart ) {
			wp_send_json_error( array( 'message' => 'no cart' ) );
			return;
		}
		$items = '';
		if ( WC()->cart && ! WC()->cart->is_empty() ) {
			foreach ( WC()->cart->get_cart() as $key => $item ) {
				$product = isset( $item['data'] ) && is_object( $item['data'] ) ? $item['data'] : false;
				if ( ! $product || ! $product->exists() ) {
					continue;
				}
				$meta = array();
				if ( ! empty( $item['digistore_support_addon'] ) ) {
					$meta[] = __( '12mo support', 'digistore' );
				}
				if ( $product->is_type( 'variation' ) ) {
					$meta[] = wp_strip_all_tags( wc_get_formatted_variation( $product, true ) );
				}
				$items .= '<div class="sitem">'
					. '<img src="' . esc_url( wp_get_attachment_image_url( $product->get_image_id(), 'thumbnail' ) ?: wc_placeholder_img_src() ) . '" alt="">'
					. '<div class="sitem__info"><h5>' . esc_html( $product->get_name() ) . '</h5>'
					. ( $meta ? '<span class="meta">' . esc_html( implode( ' · ', array_filter( $meta ) ) ) . '</span>' : '' )
					. '<div class="sitem__row" style="margin-top:6px"><div class="sitem__qty">'
					. '<button type="button" data-cqty="' . esc_attr( $key ) . '" data-cqty-dir="dec" aria-label="Decrease"><i class="fa-solid fa-minus"></i></button>'
					. '<b>' . esc_html( $item['quantity'] ) . '</b>'
					. '<button type="button" data-cqty="' . esc_attr( $key ) . '" data-cqty-dir="inc" aria-label="Increase"><i class="fa-solid fa-plus"></i></button>'
					. '</div><span class="sitem__price">' . wp_kses_post( WC()->cart->get_product_subtotal( $product, $item['quantity'] ) ) . '</span></div>'
					. '<button type="button" class="sitem__rm" data-cdel="' . esc_attr( $key ) . '"><i class="fa-solid fa-trash-can"></i> ' . esc_html__( 'Remove', 'digistore' ) . '</button>'
					. '</div></div>';
			}
		} else {
			$items = '<div class="empty-sum"><i class="fa-solid fa-bag-shopping"></i><p>' . esc_html__( 'Your cart is empty', 'digistore' ) . '</p></div>';
		}
		$lines = '<div class="sline"><span>' . esc_html__( 'Subtotal', 'digistore' ) . '</span><strong>' . wp_kses_post( WC()->cart ? WC()->cart->get_cart_subtotal() : '' ) . '</strong></div>';
		foreach ( WC()->cart->get_coupons() as $code => $coupon ) {
			$lines .= '<div class="sline"><span>' . esc_html( sprintf( __( 'Coupon: %s', 'digistore' ), $code ) ) . '</span><strong class="disc">-' . wp_kses_post( wc_price( WC()->cart->get_coupon_discount_amount( $code ) ) ) . '</strong></div>';
		}
		foreach ( WC()->cart->get_fees() as $fee ) {
			$lines .= '<div class="sline"><span>' . esc_html( $fee->name ) . '</span><strong>' . wp_kses_post( wc_price( $fee->amount ) ) . '</strong></div>';
		}
		if ( WC()->cart->needs_shipping() ) {
			$lines .= '<div class="sline"><span>' . esc_html__( 'Shipping', 'digistore' ) . '</span><strong>' . wp_kses_post( WC()->cart->get_cart_shipping_total() ) . '</strong></div>';
		}
		foreach ( WC()->cart->get_tax_totals() as $tax ) {
			$lines .= '<div class="sline"><span>' . esc_html( $tax->label ) . '</span><strong>' . wp_kses_post( $tax->formatted_amount ) . '</strong></div>';
		}
		wp_send_json_success( array(
			'items' => $items,
			'lines' => $lines,
			'total' => WC()->cart ? WC()->cart->get_total() : '',
		) );
	}
	add_action( 'wp_ajax_digistore_checkout_summary', 'digistore_ajax_checkout_summary' );
	add_action( 'wp_ajax_nopriv_digistore_checkout_summary', 'digistore_ajax_checkout_summary' );

	/**
	 * Checkout field controls (Customizer → Checkout Page section).
	 */
	function digistore_checkout_fields_filter( $fields ) {
		$hide = array(
			'billing_company' => 'digistore_co_hide_company',
			'billing_phone'   => 'digistore_co_hide_phone',
			'billing_address_2' => 'digistore_co_hide_addr2',
			'billing_postcode'  => 'digistore_co_hide_postcode',
			'billing_state'     => 'digistore_co_hide_state',
		);
		foreach ( $hide as $key => $mod ) {
			if ( get_theme_mod( $mod, false ) && isset( $fields['billing'][ $key ] ) ) {
				unset( $fields['billing'][ $key ] );
			}
		}
		$optional = array(
			'billing_postcode' => 'digistore_co_opt_postcode',
			'billing_state'    => 'digistore_co_opt_state',
			'billing_phone'    => 'digistore_co_opt_phone',
		);
		foreach ( $optional as $key => $mod ) {
			if ( get_theme_mod( $mod, false ) && isset( $fields['billing'][ $key ] ) ) {
				$fields['billing'][ $key ]['required'] = false;
			}
		}
		// Custom billing order (comma-separated field keys).
		$order = array_filter( array_map( 'trim', explode( ',', (string) get_theme_mod( 'digistore_co_billing_order', '' ) ) ) );
		if ( ! empty( $order ) && isset( $fields['billing'] ) ) {
			$prio = 10;
			foreach ( $order as $key ) {
				if ( isset( $fields['billing'][ $key ] ) ) {
					$fields['billing'][ $key ]['priority'] = $prio;
					$prio += 10;
				}
			}
		}
		return $fields;
	}
	add_filter( 'woocommerce_checkout_fields', 'digistore_checkout_fields_filter', 20 );

	// Hide order notes block.
	if ( get_theme_mod( 'digistore_co_hide_notes', false ) ) {
		add_filter( 'woocommerce_enable_order_comments', '__return_false' );
	}
	// Disable checkout account creation.
	if ( get_theme_mod( 'digistore_co_hide_account', false ) ) {
		add_filter( 'woocommerce_enable_signup_and_login_from_checkout', '__return_false' );
	}

	/**
	 * "Buy now" — redirect straight to checkout when requested.
	 */
	function digistore_wc_buy_now_redirect( $url ) {
		if ( isset( $_POST['digistore_buy_now'] ) && function_exists( 'wc_get_checkout_url' ) ) {
			return wc_get_checkout_url();
		}
		return $url;
	}
	add_filter( 'woocommerce_add_to_cart_redirect', 'digistore_wc_buy_now_redirect', 20 );

	/**
	 * Capture theme support add-on into cart item data.
	 */
	function digistore_wc_add_cart_item_data( $cart_item_data, $product_id, $variation_id ) {
		$product = function_exists( 'wc_get_product' ) ? wc_get_product( $variation_id ? $variation_id : $product_id ) : null;
		$parent_id = absint( $product_id );
		$eligible_simple = $product && method_exists( $product, 'is_type' ) && $product->is_type( 'simple' );
		$addon_visible = function_exists( 'digistore_ppo_visible' ) ? digistore_ppo_visible( 'addon', $parent_id ) : true;
		if ( $eligible_simple && $addon_visible && isset( $_POST['digistore_support_addon'] ) && is_scalar( $_POST['digistore_support_addon'] ) && '1' === (string) wp_unslash( (string) $_POST['digistore_support_addon'] ) ) {
			$cart_item_data['digistore_support_addon'] = 1;
		}
		if ( ! empty( $cart_item_data['digistore_support_addon'] ) ) {
			$cart_item_data['digistore_key'] = md5( wp_json_encode( $cart_item_data ) );
		}
		return $cart_item_data;
	}
	add_filter( 'woocommerce_add_cart_item_data', 'digistore_wc_add_cart_item_data', 10, 3 );

	/**
	 * Adjust cart price for the support add-on.
	 * Uses WooCommerce's schedule-aware is_on_sale() and stores an immutable
	 * base price on the cart item so $0 products never compound across
	 * repeated calculate_totals() passes.
	 */
	function digistore_wc_addon_price( $cart ) {
		if ( is_admin() && ! defined( 'DOING_AJAX' ) ) {
			return;
		}
		foreach ( $cart->get_cart() as $cart_key => $item ) {
			if ( empty( $item['digistore_support_addon'] ) ) {
				continue;
			}
			$product = isset( $item['data'] ) && is_object( $item['data'] ) ? $item['data'] : false;
			if ( ! $product || ! $product->exists() ) {
				continue;
			}
			$parent_id     = absint( $item['product_id'] );
			$addon_allowed = method_exists( $product, 'is_type' ) && $product->is_type( 'simple' ) && ( ! function_exists( 'digistore_ppo_visible' ) || digistore_ppo_visible( 'addon', $parent_id ) );
			if ( ! $addon_allowed ) {
				continue;
			}

			// Capture immutable base price once per cart item (respecting scheduled sale dates and $0 free products).
			if ( ! isset( $cart->cart_contents[ $cart_key ]['digistore_base_price'] ) ) {
				if ( method_exists( $product, 'is_on_sale' ) && $product->is_on_sale() && '' !== (string) $product->get_sale_price() ) {
					$base = (float) $product->get_sale_price();
				} elseif ( method_exists( $product, 'get_regular_price' ) && '' !== (string) $product->get_regular_price() ) {
					$base = (float) $product->get_regular_price();
				} else {
					$base = (float) $product->get_price();
				}
				$cart->cart_contents[ $cart_key ]['digistore_base_price'] = $base;
			} else {
				$base = (float) $cart->cart_contents[ $cart_key ]['digistore_base_price'];
			}

			$addon = get_post_meta( $item['product_id'], '_dsp_addon_price', true );
			$addon = '' !== $addon && null !== $addon ? (float) $addon : (float) get_theme_mod( 'digistore_sp_addon_price', 29 );
			$extra = max( 0.0, $addon );
			if ( $extra > 0 ) {
				$product->set_price( $base + $extra );
			}
		}
	}
	add_action( 'woocommerce_before_calculate_totals', 'digistore_wc_addon_price', 20 );

	/**
	 * Show support add-on in cart & checkout line items.
	 */
	function digistore_wc_item_data( $item_data, $cart_item ) {
		if ( ! empty( $cart_item['digistore_support_addon'] ) ) {
			$item_data[] = array(
				'key'   => __( 'Support', 'digistore' ),
				'value' => __( 'Extended to 12 months', 'digistore' ),
			);
		}
		return $item_data;
	}
	add_filter( 'woocommerce_get_item_data', 'digistore_wc_item_data', 10, 2 );

	/**
	 * Persist the add-on flag onto order line items as private meta (leading
	 * underscore prevents WooCommerce from echoing raw "digistore_support_addon: 1"
	 * alongside the formatted label).
	 */
	function digistore_wc_persist_addon_meta( $item, $cart_item_key, $values, $order ) {
		if ( ! empty( $values['digistore_support_addon'] ) ) {
			$item->add_meta_data( '_digistore_support_addon', 1, true );
		}
	}
	add_action( 'woocommerce_checkout_create_order_line_item', 'digistore_wc_persist_addon_meta', 10, 4 );

	/**
	 * Show the add-on on order lines (thank-you page, account, emails).
	 */
	function digistore_wc_order_item_addon( $item_id, $item, $order ) {
		if ( $item->get_meta( '_digistore_support_addon' ) || $item->get_meta( 'digistore_support_addon' ) ) {
			echo '<br><small>' . esc_html__( 'Support: Extended to 12 months', 'digistore' ) . '</small>';
		}
	}
	add_action( 'woocommerce_order_item_meta_end', 'digistore_wc_order_item_addon', 10, 3 );
}
