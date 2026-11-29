<?php
/**
 * DigiStore — Safe ad slots (AdSense/Adsterra friendly).
 *
 * Three placement slots with a master switch and a mobile toggle.
 * Ad code is stored via the Customizer (requires edit_theme_options) and
 * printed unfiltered so third-party scripts run; nothing is auto-injected
 * anywhere else. Containers are fluid and never cover navigation, checkout
 * controls or customer actions.
 *
 * @package DigiStore
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! function_exists( 'digistore_ads_sanitize_code' ) ) {
	function digistore_ads_sanitize_code( $input ) {
		if ( current_user_can( 'unfiltered_html' ) ) {
			return (string) $input;
		}
		return wp_kses_post( (string) $input );
	}
}

add_action( 'customize_register', function( $wp_customize ) {
	if ( ! function_exists( 'digistore_add' ) ) {
		return;
	}
	$S = 's_global_ads';
	digistore_add( $wp_customize, 'digistore_ads_enabled', $S, __( 'Enable ad slots', 'digistore' ), 'checkbox', false, 'digistore_sanitize_checkbox' );
	$req = array( 'requires' => 'digistore_ads_enabled' );
	digistore_add( $wp_customize, 'digistore_ads_header', $S, __( 'Below header (all pages)', 'digistore' ), 'textarea', '', 'digistore_ads_sanitize_code', $req );
	digistore_add( $wp_customize, 'digistore_ads_shop', $S, __( 'After shop product grid', 'digistore' ), 'textarea', '', 'digistore_ads_sanitize_code', $req );
	digistore_add( $wp_customize, 'digistore_ads_before_footer', $S, __( 'Before footer (all pages)', 'digistore' ), 'textarea', '', 'digistore_ads_sanitize_code', $req );
	digistore_add( $wp_customize, 'digistore_ads_mobile', $S, __( 'Show ads on mobile', 'digistore' ), 'checkbox', true, 'digistore_sanitize_checkbox', $req );
}, 30 );

if ( ! function_exists( 'digistore_ads_render' ) ) {
	function digistore_ads_render( $slot ) {
		if ( ! get_theme_mod( 'digistore_ads_enabled', false ) ) {
			return;
		}
		// Never inject third-party ad scripts onto Cart, Checkout, or Account pages.
		if ( ( function_exists( 'is_cart' ) && is_cart() )
			|| ( function_exists( 'is_checkout' ) && is_checkout() )
			|| ( function_exists( 'is_account_page' ) && is_account_page() )
			|| is_page_template( array( 'page-checkout.php', 'page-my-account.php' ) ) ) {
			return;
		}
		$code = get_theme_mod( 'digistore_ads_' . $slot, '' );
		if ( '' === trim( (string) $code ) ) {
			return;
		}
		$cls = 'ds-ads ds-ads--' . sanitize_html_class( $slot );
		if ( ! get_theme_mod( 'digistore_ads_mobile', true ) ) {
			$cls .= ' ds-ads--no-mobile';
		}
		echo '<div class="' . esc_attr( $cls ) . '" role="complementary" aria-label="' . esc_attr__( 'Advertisement', 'digistore' ) . '">';
		echo $code; // phpcs:ignore — admin-only Customizer field, capability-gated sanitize.
		echo '</div>';
	}
}

add_action( 'digistore_after_header', function() { digistore_ads_render( 'header' ); } );
add_action( 'get_footer', function() { digistore_ads_render( 'before_footer' ); } );
add_action( 'digistore_after_shop_grid', function() { digistore_ads_render( 'shop' ); } );

add_action( 'wp_head', function() {
	echo '<style>.ds-ads{max-width:100%;overflow:hidden;margin:0 auto;text-align:center}.ds-ads ins,.ds-ads iframe{max-width:100%!important}@media(max-width:768px){.ds-ads--no-mobile{display:none}}</style>' . "\n";
}, 40 );
