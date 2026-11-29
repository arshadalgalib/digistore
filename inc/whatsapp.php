<?php
/**
 * DigiStore — Floating WhatsApp customer-support widget.
 *
 * Server-rendered, context-aware wa.me deep links (product / shop / cart /
 * checkout / account / global fallback) + Customizer-driven appearance.
 * Interactivity lives in assets/js/whatsapp.js; styles in assets/css/whatsapp.css.
 *
 * @package DigiStore
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/* ------------------------------------------------------------------ */
/* Sanitizers                                                          */
/* ------------------------------------------------------------------ */

if ( ! function_exists( 'digistore_sanitize_wa_phone' ) ) {
	/**
	 * Keep only digits (WhatsApp wa.me format, no "+", spaces or dashes).
	 */
	function digistore_sanitize_wa_phone( $input ) {
		$digits = preg_replace( '/\D+/', '', (string) $input );
		return substr( (string) $digits, 0, 16 );
	}
}

if ( ! function_exists( 'digistore_sanitize_absint' ) ) {
	function digistore_sanitize_absint( $input ) {
		return absint( $input );
	}
}

if ( ! function_exists( 'digistore_sanitize_wa_position' ) ) {
	function digistore_sanitize_wa_position( $input ) {
		$input = strtolower( trim( (string) $input ) );
		return in_array( $input, array( 'bottom-right', 'bottom-left' ), true ) ? $input : 'bottom-right';
	}
}

if ( ! function_exists( 'digistore_sanitize_wa_shadow' ) ) {
	function digistore_sanitize_wa_shadow( $input ) {
		$input = strtolower( trim( (string) $input ) );
		return in_array( $input, array( 'none', 'soft', 'strong' ), true ) ? $input : 'soft';
	}
}

if ( ! function_exists( 'digistore_sanitize_wa_css' ) ) {
	/**
	 * Custom CSS: strip tags, keep the stylesheet text.
	 */
	function digistore_sanitize_wa_css( $input ) {
		$css = wp_strip_all_tags( (string) $input );
		return substr( $css, 0, 4000 );
	}
}

/* ------------------------------------------------------------------ */
/* Settings (single source of truth)                                   */
/* ------------------------------------------------------------------ */

if ( ! function_exists( 'digistore_wa_defaults' ) ) {
	function digistore_wa_defaults() {
		return array(
			'enable'        => true,
			'phone'         => '',
			'msg_default'   => 'Hi, I need some help with DigiStore.',
			'msg_product'   => 'Hi, I\'m interested in {{product_name}} ({{product_price}}). Could you please provide more information? {{product_url}}',
			'msg_shop'      => 'Hi, I\'m looking for a product on your shop. Could you help me choose?',
			'msg_cart'      => 'Hi, I need help with my cart ({{cart_count}} items, total {{cart_total}}).',
			'msg_checkout'  => 'Hi, I\'m having trouble with checkout/payment. Could you please assist me?',
			'msg_account'   => 'Hi, I need help with my account / order support.',
			'msg_contact'   => 'Hi, I\'d like to get in touch via the contact page.',
			'agent_name'    => 'DigiStore Support',
			'status_text'   => 'Online · replies within minutes',
			'welcome_text'  => 'Hi there! How can we help you today?',
			'cta_text'      => 'Chat with us',
			'start_text'    => 'Start WhatsApp Chat',
			'show_card'     => true,
			'teaser'        => true,
			'position'      => 'bottom-right',
			'offset_d'      => 22,
			'offset_m'      => 16,
			'btn_size'      => 60,
			'icon_size'     => 30,
			'card_width'    => 320,
			'radius'        => 18,
			'color_bg'      => '#25D366',
			'color_icon'    => '#ffffff',
			'color_text'    => '#0F1222',
			'shadow'        => 'soft',
			'pulse'         => true,
			'hover_anim'    => true,
			'badge'         => true,
			'badge_text'    => '1',
			'auto_open'     => 0,
			'show_desktop'  => true,
			'show_tablet'   => true,
			'show_mobile'   => true,
			'show_product'  => true,
			'show_shop'     => true,
			'show_cart'     => true,
			'show_checkout' => true,
			'show_account'  => true,
			'show_contact'  => true,
			'show_general'  => true,
			'exclude_ids'   => '',
			'custom_css'    => '',
		);
	}
}

if ( ! function_exists( 'digistore_wa_get' ) ) {
	function digistore_wa_get( $key ) {
		$defaults = digistore_wa_defaults();
		$default  = isset( $defaults[ $key ] ) ? $defaults[ $key ] : '';
		return get_theme_mod( 'digistore_wa_' . $key, $default );
	}
}

/* ------------------------------------------------------------------ */
/* Context + tokens + message                                          */
/* ------------------------------------------------------------------ */

if ( ! function_exists( 'digistore_wa_context' ) ) {
	/**
	 * Current page context: product | shop | cart | checkout | account | general.
	 */
	function digistore_wa_context() {
		if ( function_exists( 'is_product' ) && is_product() ) {
			return 'product';
		}
		if ( function_exists( 'is_shop' ) && ( is_shop() || is_product_taxonomy() || is_product_category() || is_product_tag() ) ) {
			return 'shop';
		}
		if ( function_exists( 'is_cart' ) && is_cart() ) {
			return 'cart';
		}
		if ( function_exists( 'is_checkout' ) && is_checkout() ) {
			return 'checkout';
		}
		if ( function_exists( 'is_account_page' ) && is_account_page() ) {
			return 'account';
		}
		if ( is_page_template( 'page-contact.php' ) ) {
			return 'contact';
		}
		return 'general';
	}
}

if ( ! function_exists( 'digistore_wa_plain_text' ) ) {
	/**
	 * Turn WooCommerce price HTML (entities like &#2547;&nbsp;) into plain
	 * chat-safe text. Without this the message would literally contain
	 * "&#2547;" on WhatsApp.
	 */
	function digistore_wa_plain_text( $html ) {
		$text = html_entity_decode( wp_strip_all_tags( (string) $html ), ENT_QUOTES, 'UTF-8' );
		$text = str_replace( array( "\xc2\xa0", '&nbsp;' ), ' ', $text );
		return trim( preg_replace( '/\s+/', ' ', $text ) );
	}
}

if ( ! function_exists( 'digistore_wa_tokens' ) ) {
	/**
	 * Token map for the current context.
	 */
	function digistore_wa_tokens() {
		$tokens = array(
			'{{page_title}}' => wp_strip_all_tags( get_the_title() ),
			'{{page_url}}'   => home_url( add_query_arg( null, null ) ),
		);

		if ( 'product' === digistore_wa_context() && function_exists( 'wc_get_product' ) ) {
			$product = wc_get_product( get_queried_object_id() );
			if ( $product ) {
				$cats     = wc_get_product_category_list( $product->get_id(), ', ', '', '' );
				$tokens['{{product_name}}']     = $product->get_name();
				$tokens['{{product_url}}']      = get_permalink( $product->get_id() );
				$tokens['{{product_price}}']    = digistore_wa_plain_text( wc_price( $product->get_price() ) );
				$tokens['{{product_sku}}']      = $product->get_sku() ? $product->get_sku() : __( 'N/A', 'digistore' );
				$tokens['{{product_category}}'] = $cats ? wp_strip_all_tags( $cats ) : __( 'Uncategorized', 'digistore' );
			}
		}

		if ( function_exists( 'WC' ) && WC()->cart ) {
			$tokens['{{cart_count}}'] = (string) WC()->cart->get_cart_contents_count();
			$tokens['{{cart_total}}'] = digistore_wa_plain_text( WC()->cart->get_cart_total() );
		} else {
			$tokens['{{cart_count}}'] = '0';
			$tokens['{{cart_total}}'] = '';
		}

		return apply_filters( 'digistore_wa_tokens', $tokens );
	}
}

if ( ! function_exists( 'digistore_wa_message' ) ) {
	/**
	 * Resolve the message template for a context and replace tokens.
	 * Unknown tokens are left untouched (forward compatible).
	 */
	function digistore_wa_message( $context = null ) {
		if ( null === $context ) {
			$context = digistore_wa_context();
		}
		$map = array(
			'product'  => 'msg_product',
			'shop'     => 'msg_shop',
			'cart'     => 'msg_cart',
			'checkout' => 'msg_checkout',
			'account'  => 'msg_account',
			'contact'  => 'msg_contact',
		);
		$key      = isset( $map[ $context ] ) ? $map[ $context ] : 'msg_default';
		$template = (string) digistore_wa_get( $key );
		if ( '' === trim( $template ) ) {
			$template = (string) digistore_wa_get( 'msg_default' );
		}
		return strtr( $template, digistore_wa_tokens() );
	}
}

if ( ! function_exists( 'digistore_wa_url' ) ) {
	/**
	 * Build the wa.me deep link (works for WhatsApp app + WhatsApp Web).
	 */
	function digistore_wa_url( $message = null ) {
		$phone = digistore_wa_phone_digits();
		if ( '' === $phone ) {
			return '';
		}
		if ( null === $message ) {
			$message = digistore_wa_message();
		}
		return 'https://wa.me/' . $phone . '?text=' . rawurlencode( (string) $message );
	}
}

if ( ! function_exists( 'digistore_wa_phone_digits' ) ) {
	function digistore_wa_phone_digits() {
		return preg_replace( '/\D+/', '', (string) digistore_wa_get( 'phone' ) );
	}
}

/* ------------------------------------------------------------------ */
/* Visibility                                                          */
/* ------------------------------------------------------------------ */

if ( ! function_exists( 'digistore_wa_excluded' ) ) {
	function digistore_wa_excluded() {
		$raw = (string) digistore_wa_get( 'exclude_ids' );
		if ( '' === trim( $raw ) ) {
			return false;
		}
		$ids = array_filter( array_map( 'absint', preg_split( '/[\s,;]+/', $raw ) ) );
		if ( empty( $ids ) ) {
			return false;
		}
		if ( is_singular() ) {
			return in_array( get_queried_object_id(), $ids, true );
		}
		return false;
	}
}

if ( ! function_exists( 'digistore_wa_should_show' ) ) {
	/**
	 * Server-side visibility: enabled + phone + page-type + exclusions.
	 * Device visibility (desktop/tablet/mobile) is handled in CSS.
	 */
	function digistore_wa_should_show() {
		if ( ! digistore_wa_get( 'enable' ) ) {
			return false;
		}
		if ( '' === digistore_wa_phone_digits() ) {
			return false;
		}
		if ( is_admin() || wp_doing_ajax() ) {
			return false;
		}
		if ( digistore_wa_excluded() ) {
			return false;
		}
		$context = digistore_wa_context();
		$map     = array(
			'product'  => 'show_product',
			'shop'     => 'show_shop',
			'cart'     => 'show_cart',
			'checkout' => 'show_checkout',
			'account'  => 'show_account',
			'contact'  => 'show_contact',
			'general'  => 'show_general',
		);
		$key = isset( $map[ $context ] ) ? $map[ $context ] : 'show_general';
		return (bool) digistore_wa_get( $key );
	}
}

/* ------------------------------------------------------------------ */
/* Dynamic CSS (wp_head, following the theme's customizer pattern)     */
/* ------------------------------------------------------------------ */

if ( ! function_exists( 'digistore_wa_inline_css' ) ) {
	function digistore_wa_inline_css() {
		if ( ! digistore_wa_should_show() ) {
			return;
		}
		$pos    = digistore_wa_get( 'position' );
		$pos    = in_array( $pos, array( 'bottom-right', 'bottom-left' ), true ) ? $pos : 'bottom-right';
		$side   = ( 'bottom-left' === $pos ) ? 'left' : 'right';
		$shadow = digistore_wa_get( 'shadow' );
		$shadows = array(
			'none'   => 'none',
			'soft'   => '0 10px 30px rgba(15,18,34,.22)',
			'strong' => '0 18px 48px rgba(15,18,34,.35)',
		);
		$shadow_css = isset( $shadows[ $shadow ] ) ? $shadows[ $shadow ] : $shadows['soft'];

		$css  = '.wa-widget{';
		$css .= '--wa-bg:' . esc_attr( digistore_wa_get( 'color_bg' ) ) . ';';
		$css .= '--wa-icon:' . esc_attr( digistore_wa_get( 'color_icon' ) ) . ';';
		$css .= '--wa-ink:' . esc_attr( digistore_wa_get( 'color_text' ) ) . ';';
		$css .= '--wa-size:' . absint( digistore_wa_get( 'btn_size' ) ) . 'px;';
		$css .= '--wa-icon-size:' . absint( digistore_wa_get( 'icon_size' ) ) . 'px;';
		$css .= '--wa-card-w:' . absint( digistore_wa_get( 'card_width' ) ) . 'px;';
		$css .= '--wa-radius:' . absint( digistore_wa_get( 'radius' ) ) . 'px;';
		$css .= '--wa-shadow:' . esc_attr( $shadow_css ) . ';';
		$css .= '--wa-off:' . absint( digistore_wa_get( 'offset_d' ) ) . 'px;';
		$css .= '--wa-offm:' . absint( digistore_wa_get( 'offset_m' ) ) . 'px;';
		$css .= $side . ':' . absint( digistore_wa_get( 'offset_d' ) ) . 'px;';
		$css .= '}';
		$css .= '@media(max-width:768px){.wa-widget{' . $side . ':' . absint( digistore_wa_get( 'offset_m' ) ) . 'px;}}';

		if ( ! digistore_wa_get( 'show_desktop' ) ) {
			$css .= '@media(min-width:1101px){.wa-widget{display:none!important}}';
		}
		if ( ! digistore_wa_get( 'show_tablet' ) ) {
			$css .= '@media(min-width:769px) and (max-width:1100px){.wa-widget{display:none!important}}';
		}
		if ( ! digistore_wa_get( 'show_mobile' ) ) {
			$css .= '@media(max-width:768px){.wa-widget{display:none!important}}';
		}
		if ( ! digistore_wa_get( 'pulse' ) ) {
			$css .= '.wa-btn::after{display:none!important}';
		}
		if ( ! digistore_wa_get( 'hover_anim' ) ) {
			$css .= '.wa-btn:hover{transform:none!important}';
		}

		echo '<style id="digistore-wa-css">' . $css . '</style>'; // phpcs:ignore

		$custom = trim( (string) digistore_wa_get( 'custom_css' ) );
		if ( '' !== $custom ) {
			echo '<style id="digistore-wa-custom">' . $custom . '</style>'; // phpcs:ignore — sanitized on save.
		}
	}
}
add_action( 'wp_head', 'digistore_wa_inline_css', 30 );
