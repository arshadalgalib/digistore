<?php
/**
 * DigiStore — Customizer architecture (panels + sections registry).
 *
 * Single source of truth for the entire Appearance → Customize hierarchy.
 * Setting IDs are NEVER renamed here (backward compatible); only panels,
 * sections, titles, descriptions and priorities are reorganized.
 *
 * Groups:
 *   Global · Header & Navigation · Homepage · WooCommerce ·
 *   Customer Platform · Support & Communication · Footer · Responsive
 *
 * @package DigiStore
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Conditional-control helper: show a control only when another setting
 * has the expected value. Usage:
 *   array( 'active_callback' => digistore_active_if( 'dsr_enabled' ) )
 *
 * @param string $setting Setting ID to watch.
 * @param mixed  $value   Expected value (default true).
 * @return callable
 */
if ( ! function_exists( 'digistore_active_if' ) ) {
	function digistore_active_if( $setting, $value = true ) {
		return static function( $control ) use ( $setting, $value ) {
			$current = $control->manager->get_setting( $setting );
			$current = $current ? $current->value() : get_theme_mod( $setting );
			return $current == $value;
		};
	}
}

/**
 * Panel + section registry: [panel_id => [title, description, priority, sections]].
 * Each section: [title, description, priority].
 */
if ( ! function_exists( 'digistore_customizer_structure' ) ) {
	function digistore_customizer_structure() {
		return array(
			'p_global' => array(
				__( 'DigiStore – Global', 'digistore' ),
				__( 'Brand colors and site-wide container layout.', 'digistore' ),
				20,
				array(
					's_global_colors' => array( __( 'Brand Colors', 'digistore' ), __( 'Primary, success and accent colors used across the whole site.', 'digistore' ), 10 ),
					's_global_layout' => array( __( 'Layout & Container', 'digistore' ), __( 'Content width for the entire site.', 'digistore' ), 20 ),
					's_global_ads' => array( __( 'Ad Slots', 'digistore' ), __( 'Safe AdSense/Adsterra placements. Code runs only from these admin-only fields.', 'digistore' ), 30 ),
				),
			),
			'p_header' => array(
				__( 'DigiStore – Header & Navigation', 'digistore' ),
				__( 'Announcement bar, header, menus, cart drawer and mobile navigation.', 'digistore' ),
				30,
				array(
					's_header_announce' => array( __( 'Announcement Bar', 'digistore' ), __( 'Top promo bar above the header.', 'digistore' ), 10 ),
					's_header_main'     => array( __( 'Header', 'digistore' ), __( 'Header logo, sizing, sticky behavior, search, cart and account buttons.', 'digistore' ), 20 ),
					's_header_nav'      => array( __( 'Navigation & Drawers', 'digistore' ), __( 'Menu links, mobile drawer and cart drawer texts.', 'digistore' ), 30 ),
				),
			),
			'p_home' => array(
				__( 'DigiStore – Homepage', 'digistore' ),
				__( 'Section visibility and every homepage content block.', 'digistore' ),
				40,
				array(
					's_home_sections'    => array( __( 'Sections On / Off', 'digistore' ), __( 'Central visibility switches for all homepage blocks.', 'digistore' ), 10 ),
					's_home_hero'        => array( __( 'Hero', 'digistore' ), '', 20 ),
					's_home_marquee'     => array( __( 'Marquee Strip', 'digistore' ), '', 30 ),
					's_home_categories'  => array( __( 'Categories', 'digistore' ), '', 40 ),
					's_home_products'    => array( __( 'Products Grid', 'digistore' ), '', 50 ),
					's_home_services'    => array( __( 'Services', 'digistore' ), '', 60 ),
					's_home_process'     => array( __( 'How It Works', 'digistore' ), '', 70 ),
					's_home_why'         => array( __( 'Why Choose Us', 'digistore' ), __( 'Feature cards and the stats band.', 'digistore' ), 80 ),
					's_home_pricing'     => array( __( 'Pricing Plans', 'digistore' ), '', 90 ),
					's_home_testimonials'=> array( __( 'Testimonials', 'digistore' ), '', 100 ),
					's_home_faq'         => array( __( 'FAQ', 'digistore' ), '', 110 ),
					's_home_cta'         => array( __( 'CTA & Newsletter', 'digistore' ), '', 120 ),
				),
			),
			'p_woo' => array(
				__( 'DigiStore – WooCommerce', 'digistore' ),
				__( 'Shop, product pages, cart, checkout, order confirmation and account.', 'digistore' ),
				50,
				array(
					's_woo_shop'     => array( __( 'Shop Archive', 'digistore' ), __( 'Product listing, filters and sidebar.', 'digistore' ), 10 ),
					's_woo_product'  => array( __( 'Single Product', 'digistore' ), __( 'Content blocks, buy box, sidebar cards and banners.', 'digistore' ), 20 ),
					's_woo_health'   => array( __( 'Product Health', 'digistore' ), __( 'Status section labels on product pages.', 'digistore' ), 30 ),
					's_woo_cart'     => array( __( 'Cart Drawer', 'digistore' ), __( 'Slide-out cart texts.', 'digistore' ), 40 ),
					's_woo_checkout' => array( __( 'Checkout', 'digistore' ), __( 'Single-page checkout layout, fields and order summary.', 'digistore' ), 50 ),
					's_woo_thanks'   => array( __( 'Order Received', 'digistore' ), __( 'Thank-you page and next steps.', 'digistore' ), 60 ),
					's_woo_account'  => array( __( 'My Account', 'digistore' ), __( 'Dashboard menu, labels and widgets.', 'digistore' ), 70 ),
				),
			),
			'p_platform' => array(
				__( 'DigiStore – Customer Platform', 'digistore' ),
				__( 'Notifications, downloads, wishlist, refunds and documentation.', 'digistore' ),
				60,
				array(
					's_pf_notify'      => array( __( 'Notifications', 'digistore' ), __( 'Notification Center and header bell.', 'digistore' ), 10 ),
					's_pf_downloads'   => array( __( 'Downloads', 'digistore' ), __( 'Secure digital delivery.', 'digistore' ), 20 ),
					's_pf_wishlist'    => array( __( 'Wishlist', 'digistore' ), __( 'Sharing and price-drop alerts.', 'digistore' ), 30 ),
					's_pf_refunds'     => array( __( 'Refund Requests', 'digistore' ), __( 'Eligibility, form, policy and labels.', 'digistore' ), 40 ),
					's_pf_docs_layout' => array( __( 'Documentation: Layout', 'digistore' ), '', 50 ),
					's_pf_docs_search' => array( __( 'Documentation: Search', 'digistore' ), '', 60 ),
					's_pf_docs_style'  => array( __( 'Documentation: Style', 'digistore' ), '', 70 ),
					's_pf_docs_article'=> array( __( 'Documentation: Articles', 'digistore' ), '', 80 ),
				),
			),
			'p_support' => array(
				__( 'DigiStore – Support & Communication', 'digistore' ),
				__( 'WhatsApp widget and every contact page block.', 'digistore' ),
				70,
				array(
					's_sup_whatsapp'      => array( __( 'WhatsApp', 'digistore' ), __( 'Floating chat widget: number, messages, appearance and display rules.', 'digistore' ), 10 ),
					's_sup_contact_hero'  => array( __( 'Contact: Hero & Channels', 'digistore' ), __( 'Page intro, breadcrumb and channel cards.', 'digistore' ), 20 ),
					's_sup_contact_form'  => array( __( 'Contact: Form', 'digistore' ), __( 'Headings, labels, categories, validation and success state.', 'digistore' ), 30 ),
					's_sup_contact_offices'=> array( __( 'Contact: Offices & Hours', 'digistore' ), '', 40 ),
					's_sup_contact_map'   => array( __( 'Contact: Map', 'digistore' ), '', 50 ),
					's_sup_contact_faq'   => array( __( 'Contact: FAQ', 'digistore' ), '', 60 ),
					's_sup_contact_cta'   => array( __( 'Contact: CTA & Newsletter', 'digistore' ), '', 70 ),
					's_sup_contact_email' => array( __( 'Contact: Email & Anti-Spam', 'digistore' ), '', 80 ),
					's_sup_contact_wa'    => array( __( 'Contact: Form WhatsApp Button', 'digistore' ), __( 'Start-a-chat button inside the form. The global widget lives under WhatsApp.', 'digistore' ), 90 ),
					's_sup_contact_style' => array( __( 'Contact: Styling', 'digistore' ), __( 'Accent, type scale, spacing, radius, shadows and map height.', 'digistore' ), 100 ),
					's_sup_contact_layout'=> array( __( 'Contact: Layout & Order', 'digistore' ), __( 'Visibility, order and responsive columns.', 'digistore' ), 110 ),
				),
			),
			'p_footer' => array(
				__( 'DigiStore – Footer', 'digistore' ),
				__( 'Footer content, social links and trust elements.', 'digistore' ),
				80,
				array(
					's_footer_content' => array( __( 'Content', 'digistore' ), __( 'About bio, copyright and column headings.', 'digistore' ), 10 ),
					's_footer_social'  => array( __( 'Social Links', 'digistore' ), '', 20 ),
					's_footer_extras'  => array( __( 'Payments & Extras', 'digistore' ), __( 'Payment icons and back-to-top button.', 'digistore' ), 30 ),
				),
			),
			'p_responsive' => array(
				__( 'DigiStore – Responsive', 'digistore' ),
				__( 'Mobile spacing and small-screen behavior in one place.', 'digistore' ),
				90,
				array(
					's_resp_general' => array( __( 'General', 'digistore' ), __( 'Mobile section spacing, announcement bar and sticky buy bar.', 'digistore' ), 10 ),
				),
			),
		);
	}
}

if ( ! function_exists( 'digistore_structure_register' ) ) {
	function digistore_structure_register( $wp_customize ) {
		foreach ( digistore_customizer_structure() as $panel_id => $panel ) {
			list( $title, $desc, $priority, $sections ) = $panel;
			$wp_customize->add_panel( $panel_id, array(
				'title'       => $title,
				'description' => $desc,
				'priority'    => $priority,
			) );
			foreach ( $sections as $section_id => $section ) {
				list( $stitle, $sdesc, $spriority ) = $section;
				$wp_customize->add_section( $section_id, array(
					'title'       => $stitle,
					'description' => $sdesc,
					'panel'       => $panel_id,
					'priority'    => $spriority,
				) );
			}
		}
	}
}
add_action( 'customize_register', 'digistore_structure_register', 5 );
