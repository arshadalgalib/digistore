<?php
/**
 * DigiStore — Theme Customizer
 * Full customization control: header, all homepage sections, footer.
 * Every visible text, link, button and toggle is editable from
 * Appearance > Customize > DigiStore Theme Options.
 *
 * @package DigiStore
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/* ------------------------------------------------------------------ */
/* Sanitizers (guarded — child themes / plugins may load this twice)   */
/* ------------------------------------------------------------------ */

if ( ! function_exists( 'digistore_sanitize_checkbox' ) ) {
	function digistore_sanitize_checkbox( $checked ) {
		return ( isset( $checked ) && true == $checked ) ? true : false;
	}
}

if ( ! function_exists( 'digistore_sanitize_html' ) ) {
	function digistore_sanitize_html( $input ) {
		return wp_kses_post( $input );
	}
}

if ( ! function_exists( 'digistore_sanitize_textarea' ) ) {
	function digistore_sanitize_textarea( $input ) {
		return sanitize_textarea_field( $input );
	}
}

if ( ! function_exists( 'digistore_sanitize_url_allow_anchor' ) ) {
	function digistore_sanitize_url_allow_anchor( $url ) {
		$url = trim( (string) $url );
		if ( '' === $url ) {
			return '';
		}
		// Anchors (#...), site-relative (/) and full URLs are all allowed.
		return esc_url_raw( $url );
	}
}

if ( ! function_exists( 'digistore_add_brand_logo_preview_partials' ) ) {
	function digistore_add_brand_logo_preview_partials( $wp_customize, $setting_id ) {
		if ( ! isset( $wp_customize->selective_refresh ) ) {
			return;
		}

		$partials = array(
			'mobile' => array(
				'selector'        => '.mnav .drawer__hd .digistore-brand-logo',
				'render_callback' => 'digistore_partial_mobile_logo',
			),
			'footer' => array(
				'selector'        => '.ftr__about .digistore-brand-logo',
				'render_callback' => 'digistore_partial_footer_logo',
			),
		);

		foreach ( $partials as $location => $partial ) {
			$wp_customize->selective_refresh->add_partial(
				$setting_id . '_' . $location,
				array_merge(
					$partial,
					array(
						'settings'             => array( $setting_id ),
						'container_inclusive' => true,
					)
				)
			);
		}
	}
}

/**
 * Small helper to register a setting + control in one call.
 *
 * Extra keys:
 *   - any WP_Customize_Control arg (choices, input_attrs, active_callback…)
 *   - 'requires' => setting ID: auto active_callback (control shows only
 *     when that setting is truthy). Unset before control construction.
 *   - 'partial' => ['selector' => ..., 'render_callback' => ...]:
 *     registers a selective-refresh partial. Unset before construction.
 */
if ( ! function_exists( 'digistore_add' ) ) {
	function digistore_add( $wp_customize, $id, $section, $label, $type = 'text', $default = '', $sanitize = 'sanitize_text_field', $extra = array() ) {
		if ( ! $wp_customize->get_section( $section ) ) {
			return;
		}
		if ( isset( $extra['requires'] ) ) {
			$extra['active_callback'] = digistore_active_if( $extra['requires'] );
			unset( $extra['requires'] );
		}
		$partial = isset( $extra['partial'] ) ? $extra['partial'] : null;
		unset( $extra['partial'] );
		$wp_customize->add_setting(
			$id,
			array(
				'default'           => $default,
				'sanitize_callback' => $sanitize,
				'transport'         => ( 0 === strpos( $id, 'digistore_header_logo' ) && isset( $wp_customize->selective_refresh ) ) ? 'postMessage' : 'refresh',
			)
		);

		$control = array_merge(
			array(
				'label'   => $label,
				'section' => $section,
				'type'    => $type,
			),
			$extra
		);

		$wp_customize->add_control( $id, $control );

		if ( $partial && isset( $wp_customize->selective_refresh ) && ! empty( $partial['selector'] ) && ! empty( $partial['render_callback'] ) ) {
			$wp_customize->selective_refresh->add_partial( $id, array(
				'selector'        => $partial['selector'],
				'render_callback' => $partial['render_callback'],
			) );
		}
		if ( 0 === strpos( $id, 'digistore_header_logo' ) ) {
			digistore_add_brand_logo_preview_partials( $wp_customize, $id );
		}
	}
}

/**
 * Register customizer options.
 */
if ( ! function_exists( 'digistore_customize_register' ) ) {
	function digistore_customize_register( $wp_customize ) {


	/* ================================================================
	 * SECTION: Homepage Sections Manager (show / hide)
	 * ================================================================ */

	$sections_toggle = array(
		'digistore_sec_hero'         => array( __( 'Enable Hero Section', 'digistore' ), true ),
		'digistore_sec_marquee'      => array( __( 'Enable Marquee / Tech Strip', 'digistore' ), true ),
		'digistore_sec_categories'   => array( __( 'Enable Categories Bento', 'digistore' ), true ),
		'digistore_sec_products'     => array( __( 'Enable Products Grid', 'digistore' ), true ),
		'digistore_sec_services'     => array( __( 'Enable Services', 'digistore' ), true ),
		'digistore_sec_process'      => array( __( 'Enable How It Works', 'digistore' ), true ),
		'digistore_sec_why'          => array( __( 'Enable Why Choose Us', 'digistore' ), true ),
		'digistore_sec_pricing'      => array( __( 'Enable Pricing Plans', 'digistore' ), true ),
		'digistore_sec_testimonials' => array( __( 'Enable Testimonials', 'digistore' ), true ),
		'digistore_sec_faq'          => array( __( 'Enable FAQ', 'digistore' ), true ),
		'digistore_sec_cta'          => array( __( 'Enable CTA / Newsletter', 'digistore' ), true ),
	);
	foreach ( $sections_toggle as $id => $data ) {
		digistore_add( $wp_customize, $id, 's_home_sections', $data[0], 'checkbox', $data[1], 'digistore_sanitize_checkbox' );
	}

	/* ================================================================
	 * SECTION: Announcement & Header
	 * ================================================================ */

	digistore_add( $wp_customize, 'digistore_announce_enable', 's_header_announce', __( 'Enable Top Announcement Bar', 'digistore' ), 'checkbox', true, 'digistore_sanitize_checkbox' );
	digistore_add( $wp_customize, 'digistore_announce_badge', 's_header_announce', __( 'Announcement Badge Text', 'digistore' ), 'text', 'NEW', 'sanitize_text_field', array( 'requires' => 'digistore_announce_enable' ) );
	digistore_add( $wp_customize, 'digistore_announce_text', 's_header_announce', __( 'Announcement Message', 'digistore' ), 'textarea', 'Mega Bundle Sale — Save up to 45% on all themes, scripts & templates. Code: DIGI45', 'digistore_sanitize_html', array( 'requires' => 'digistore_announce_enable', 'partial' => array( 'selector' => '.announce__in', 'render_callback' => 'digistore_partial_announce' ) ) );
	digistore_add( $wp_customize, 'digistore_announce_url', 's_header_announce', __( 'Announcement Link URL (whole bar clickable, empty = no link)', 'digistore' ), 'url', '', 'digistore_sanitize_url_allow_anchor', array( 'requires' => 'digistore_announce_enable' ) );

	if ( $wp_customize->get_section( 's_header_main' ) ) {
		$wp_customize->add_setting(
			'digistore_header_logo',
			array(
				'default'           => 0,
				'sanitize_callback' => 'absint',
				'transport'         => isset( $wp_customize->selective_refresh ) ? 'postMessage' : 'refresh',
			)
		);
		$wp_customize->add_control(
			new WP_Customize_Media_Control(
				$wp_customize,
				'digistore_header_logo',
				array(
					'label'       => __( 'Header Logo Image', 'digistore' ),
					'description' => __( 'Upload a custom logo for the header, mobile drawer, footer, and WordPress core custom-logo output (PNG, WebP, JPG, or SVG). The size controls below are enforced consistently. Overrides Site Identity logo when set.', 'digistore' ),
					'section'     => 's_header_main',
					'mime_type'   => 'image',
				)
			)
		);
		if ( isset( $wp_customize->selective_refresh ) ) {
			$wp_customize->selective_refresh->add_partial(
				'digistore_header_logo',
				array(
					'selector'        => '.hdr__brand',
					'render_callback' => 'digistore_partial_header_logo',
				)
			);
			digistore_add_brand_logo_preview_partials( $wp_customize, 'digistore_header_logo' );
			if ( $wp_customize->get_setting( 'custom_logo' ) ) {
				digistore_add_brand_logo_preview_partials( $wp_customize, 'custom_logo' );
			}
		}
	}
	digistore_add(
		$wp_customize,
		'digistore_header_logo_height',
		's_header_main',
		__( 'Logo Height — Desktop (px)', 'digistore' ),
		'number',
		40,
		'absint',
		array(
			'input_attrs' => array(
				'min'  => 20,
				'max'  => 80,
				'step' => 2,
			),
			'partial'     => array(
				'selector'        => '.hdr__brand',
				'render_callback' => 'digistore_partial_header_logo',
			),
		)
	);
	digistore_add(
		$wp_customize,
		'digistore_header_logo_height_mobile',
		's_header_main',
		__( 'Logo Height — Mobile (px)', 'digistore' ),
		'number',
		32,
		'absint',
		array(
			'input_attrs' => array(
				'min'  => 18,
				'max'  => 60,
				'step' => 2,
			),
			'partial'     => array(
				'selector'        => '.hdr__brand',
				'render_callback' => 'digistore_partial_header_logo',
			),
		)
	);
	digistore_add(
		$wp_customize,
		'digistore_header_logo_max_width',
		's_header_main',
		__( 'Logo Max Width (px)', 'digistore' ),
		'number',
		200,
		'absint',
		array(
			'input_attrs' => array(
				'min'  => 80,
				'max'  => 360,
				'step' => 10,
			),
			'partial'     => array(
				'selector'        => '.hdr__brand',
				'render_callback' => 'digistore_partial_header_logo',
			),
		)
	);
	digistore_add(
		$wp_customize,
		'digistore_header_logo_text',
		's_header_main',
		__( 'Brand Name Text (fallback when no logo image, or beside icon)', 'digistore' ),
		'text',
		'',
		'sanitize_text_field',
		array(
			'partial' => array(
				'selector'        => '.hdr__brand',
				'render_callback' => 'digistore_partial_header_logo',
			),
		)
	);
	digistore_add(
		$wp_customize,
		'digistore_header_logo_show_title',
		's_header_main',
		__( 'Show Brand Text Next to Logo Image', 'digistore' ),
		'checkbox',
		false,
		'digistore_sanitize_checkbox',
		array(
			'partial' => array(
				'selector'        => '.hdr__brand',
				'render_callback' => 'digistore_partial_header_logo',
			),
		)
	);

	digistore_add( $wp_customize, 'digistore_header_sticky', 's_header_main', __( 'Enable Sticky Header on Scroll', 'digistore' ), 'checkbox', true, 'digistore_sanitize_checkbox' );
	digistore_add( $wp_customize, 'digistore_header_search', 's_header_main', __( 'Show Search Button', 'digistore' ), 'checkbox', true, 'digistore_sanitize_checkbox' );
	digistore_add( $wp_customize, 'digistore_header_cart', 's_header_main', __( 'Show Shopping Cart Button', 'digistore' ), 'checkbox', true, 'digistore_sanitize_checkbox' );
	digistore_add( $wp_customize, 'digistore_header_cta_text', 's_header_main', __( 'Header Account / CTA Button Text', 'digistore' ), 'text', 'My Account', 'sanitize_text_field' );
	digistore_add( $wp_customize, 'digistore_header_cta_url', 's_header_main', __( 'Header CTA Button URL (empty = auto My Account page)', 'digistore' ), 'url', '', 'digistore_sanitize_url_allow_anchor' );

	// Fallback nav links (used when no Primary menu assigned — still fully clickable).
	digistore_add( $wp_customize, 'digistore_nav_products_url', 's_header_nav', __( 'Fallback: Products Link URL', 'digistore' ), 'text', '#products', 'digistore_sanitize_url_allow_anchor' );
	digistore_add( $wp_customize, 'digistore_nav_services_url', 's_header_nav', __( 'Fallback: Services Link URL', 'digistore' ), 'text', '#services', 'digistore_sanitize_url_allow_anchor' );
	digistore_add( $wp_customize, 'digistore_nav_pricing_url', 's_header_nav', __( 'Fallback: Pricing Link URL', 'digistore' ), 'text', '#pricing', 'digistore_sanitize_url_allow_anchor' );
	digistore_add( $wp_customize, 'digistore_nav_reviews_url', 's_header_nav', __( 'Fallback: Reviews Link URL', 'digistore' ), 'text', '#reviews', 'digistore_sanitize_url_allow_anchor' );
	digistore_add( $wp_customize, 'digistore_nav_faq_url', 's_header_nav', __( 'Fallback: FAQ Link URL', 'digistore' ), 'text', '#faq', 'digistore_sanitize_url_allow_anchor' );
	digistore_add( $wp_customize, 'digistore_nav_quote_url', 's_header_nav', __( 'Fallback: Request-a-Quote Button URL', 'digistore' ), 'text', '#contact', 'digistore_sanitize_url_allow_anchor' );

	// Mobile drawer.
	digistore_add( $wp_customize, 'digistore_mobile_btn1_text', 's_header_nav', __( 'Mobile Drawer: Primary Button Text', 'digistore' ), 'text', 'Browse products', 'sanitize_text_field' );
	digistore_add( $wp_customize, 'digistore_mobile_btn1_url', 's_header_nav', __( 'Mobile Drawer: Primary Button URL', 'digistore' ), 'text', '#products', 'digistore_sanitize_url_allow_anchor' );
	digistore_add( $wp_customize, 'digistore_mobile_btn2_text', 's_header_nav', __( 'Mobile Drawer: Secondary Button Text', 'digistore' ), 'text', 'Get a free quote', 'sanitize_text_field' );
	digistore_add( $wp_customize, 'digistore_mobile_btn2_url', 's_header_nav', __( 'Mobile Drawer: Secondary Button URL', 'digistore' ), 'text', '#contact', 'digistore_sanitize_url_allow_anchor' );
	digistore_add( $wp_customize, 'digistore_mobile_support', 's_header_nav', __( 'Mobile Drawer: Support Line', 'digistore' ), 'text', '24/7 support · support@digistore.com', 'sanitize_text_field' );

	// Cart drawer.
	digistore_add( $wp_customize, 'digistore_cart_title', 's_woo_cart', __( 'Cart Drawer: Title', 'digistore' ), 'text', 'Your cart', 'sanitize_text_field' );
	digistore_add( $wp_customize, 'digistore_cart_empty', 's_woo_cart', __( 'Cart Drawer: Empty Message', 'digistore' ), 'textarea', 'Your cart is empty. Explore the marketplace to get started.', 'digistore_sanitize_textarea' );
	digistore_add( $wp_customize, 'digistore_cart_note', 's_woo_cart', __( 'Cart Drawer: Trust Note', 'digistore' ), 'text', 'Secure checkout · Instant download · 30-day refund', 'sanitize_text_field' );
	digistore_add( $wp_customize, 'digistore_cart_btn', 's_woo_cart', __( 'Cart Drawer: Checkout Button Text', 'digistore' ), 'text', 'Checkout', 'sanitize_text_field' );

	/* ================================================================
	 * SECTION: Brand Colors
	 * ================================================================ */
	$wp_customize->add_setting( 'digistore_color_brand', array( 'default' => '#6C63F1', 'sanitize_callback' => 'sanitize_hex_color' ) );
	$wp_customize->add_control( new WP_Customize_Color_Control( $wp_customize, 'digistore_color_brand', array( 'label' => __( 'Primary Brand Color', 'digistore' ), 'section' => 's_global_colors' ) ) );
	$wp_customize->add_setting( 'digistore_color_mint', array( 'default' => '#10B981', 'sanitize_callback' => 'sanitize_hex_color' ) );
	$wp_customize->add_control( new WP_Customize_Color_Control( $wp_customize, 'digistore_color_mint', array( 'label' => __( 'Success / Mint Color', 'digistore' ), 'section' => 's_global_colors' ) ) );
	$wp_customize->add_setting( 'digistore_color_pink', array( 'default' => '#EC4899', 'sanitize_callback' => 'sanitize_hex_color' ) );
	$wp_customize->add_control( new WP_Customize_Color_Control( $wp_customize, 'digistore_color_pink', array( 'label' => __( 'Pink / Accent Color', 'digistore' ), 'section' => 's_global_colors' ) ) );

	/* ================================================================
	 * SECTION: Hero
	 * ================================================================ */
	digistore_add( $wp_customize, 'digistore_hero_enable', 's_home_hero', __( 'Enable Hero Section (legacy alias)', 'digistore' ), 'checkbox', true, 'digistore_sanitize_checkbox' );
	digistore_add( $wp_customize, 'digistore_hero_eyebrow', 's_home_hero', __( 'Hero Pill / Eyebrow Text', 'digistore' ), 'text', '2026 · Rated 4.9/5 by 1,200+ creators', 'sanitize_text_field' );
	digistore_add( $wp_customize, 'digistore_hero_title', 's_home_hero', __( 'Hero Main Heading (HTML allowed)', 'digistore' ), 'textarea', 'Premium <span class="u grad">digital products</span><br>& expert services, in one place', 'digistore_sanitize_html', array( 'partial' => array( 'selector' => '.hero__text > h1', 'render_callback' => 'digistore_partial_hero_title' ) ) );
	digistore_add( $wp_customize, 'digistore_hero_desc', 's_home_hero', __( 'Hero Description', 'digistore' ), 'textarea', 'WordPress themes & plugins, Laravel and PHP scripts, Elementor templates — plus custom website builds, research paper support and document translation from a team you can actually talk to.', 'digistore_sanitize_textarea' );
	digistore_add( $wp_customize, 'digistore_hero_cta1_text', 's_home_hero', __( 'Primary CTA Button Text', 'digistore' ), 'text', 'Explore products', 'sanitize_text_field' );
	digistore_add( $wp_customize, 'digistore_hero_cta1_url', 's_home_hero', __( 'Primary CTA Button URL', 'digistore' ), 'text', '#products', 'digistore_sanitize_url_allow_anchor' );
	digistore_add( $wp_customize, 'digistore_hero_cta2_text', 's_home_hero', __( 'Secondary CTA Button Text', 'digistore' ), 'text', 'Request custom work', 'sanitize_text_field' );
	digistore_add( $wp_customize, 'digistore_hero_cta2_url', 's_home_hero', __( 'Secondary CTA Button URL', 'digistore' ), 'text', '#services', 'digistore_sanitize_url_allow_anchor' );
	digistore_add( $wp_customize, 'digistore_hero_trust', 's_home_hero', __( 'Trustline Text (under CTAs)', 'digistore' ), 'text', '4.9/5 from 1,400+ reviews · Instant digital delivery', 'sanitize_text_field' );
	digistore_add( $wp_customize, 'digistore_hero_search_ph', 's_home_hero', __( 'Search Placeholder', 'digistore' ), 'text', 'Search themes, scripts, templates…', 'sanitize_text_field' );
	digistore_add( $wp_customize, 'digistore_hero_search_btn', 's_home_hero', __( 'Search Button Text', 'digistore' ), 'text', 'Search', 'sanitize_text_field' );
	digistore_add( $wp_customize, 'digistore_hero_chips', 's_home_hero', __( 'Popular Chips (comma separated, click = search)', 'digistore' ), 'text', 'Admin dashboard, WooCommerce, SaaS kit, Portfolio', 'sanitize_text_field' );
	digistore_add( $wp_customize, 'digistore_hero_proof', 's_home_hero', __( 'Social Proof Line', 'digistore' ), 'text', '2,500+ purchases delivered worldwide', 'sanitize_text_field' );
	// Hero mini-cards (bento) — 4 small + 1 wide.
	$bento_defaults = array(
		1 => array( 'WP Themes', '50+ premium themes', '#products' ),
		2 => array( 'Laravel Scripts', '30+ production kits', '#products' ),
		3 => array( 'Elementor Kits', '100+ page templates', '#products' ),
		4 => array( 'Translation', '50+ languages', '#services' ),
	);
	foreach ( $bento_defaults as $i => $d ) {
		digistore_add( $wp_customize, "digistore_hero_bento{$i}_title", 's_home_hero', sprintf( __( 'Bento Card %d: Title', 'digistore' ), $i ), 'text', $d[0], 'sanitize_text_field' );
		digistore_add( $wp_customize, "digistore_hero_bento{$i}_desc", 's_home_hero', sprintf( __( 'Bento Card %d: Subtitle', 'digistore' ), $i ), 'text', $d[1], 'sanitize_text_field' );
		digistore_add( $wp_customize, "digistore_hero_bento{$i}_url", 's_home_hero', sprintf( __( 'Bento Card %d: Link URL', 'digistore' ), $i ), 'text', $d[2], 'digistore_sanitize_url_allow_anchor' );
	}
	digistore_add( $wp_customize, 'digistore_hero_wide_title', 's_home_hero', __( 'Wide Card: Title', 'digistore' ), 'text', 'Custom website build', 'sanitize_text_field' );
	digistore_add( $wp_customize, 'digistore_hero_wide_desc', 's_home_hero', __( 'Wide Card: Subtitle', 'digistore' ), 'text', 'From idea to launch in 2–4 weeks', 'sanitize_text_field' );
	digistore_add( $wp_customize, 'digistore_hero_wide_btn', 's_home_hero', __( 'Wide Card: Button Text', 'digistore' ), 'text', 'Explore', 'sanitize_text_field' );
	digistore_add( $wp_customize, 'digistore_hero_wide_url', 's_home_hero', __( 'Wide Card: Button URL', 'digistore' ), 'text', '#services', 'digistore_sanitize_url_allow_anchor' );
	// Hero stats.
	$stats = array(
		1 => array( '2500', '+', 'Products delivered' ),
		2 => array( '1200', '+', 'Happy clients' ),
		3 => array( '98', '%', 'Satisfaction rate' ),
		4 => array( '24/7', '', 'Human support' ),
	);
	foreach ( $stats as $i => $s ) {
		digistore_add( $wp_customize, "digistore_hero_stat{$i}_num", 's_home_hero', sprintf( __( 'Stat %d: Number', 'digistore' ), $i ), 'text', $s[0], 'sanitize_text_field' );
		digistore_add( $wp_customize, "digistore_hero_stat{$i}_suffix", 's_home_hero', __( 'Stat Suffix', 'digistore' ), 'text', $s[1], 'sanitize_text_field' );
		digistore_add( $wp_customize, "digistore_hero_stat{$i}_label", 's_home_hero', sprintf( __( 'Stat %d: Label', 'digistore' ), $i ), 'text', $s[2], 'sanitize_text_field' );
		digistore_add( $wp_customize, "digistore_hero_stat{$i}_url", 's_home_hero', sprintf( __( 'Stat %d: Link URL (empty = no link)', 'digistore' ), $i ), 'text', '', 'digistore_sanitize_url_allow_anchor' );
	}

	/* ================================================================
	 * SECTION: Marquee
	 * ================================================================ */
	digistore_add( $wp_customize, 'digistore_marquee_title', 's_home_marquee', __( 'Strip Title', 'digistore' ), 'text', 'Built with technologies you already trust', 'sanitize_text_field' );
	digistore_add( $wp_customize, 'digistore_marquee_icons', 's_home_marquee', __( 'Icons (comma-separated FontAwesome classes, each clickable via URL list below)', 'digistore' ), 'textarea', 'fa-wordpress, fa-laravel, fa-php, fa-elementor, fa-react, fa-vuejs, fa-bootstrap, fa-js, fa-html5, fa-css3-alt, fa-node-js, fa-figma', 'digistore_sanitize_textarea' );
	digistore_add( $wp_customize, 'digistore_marquee_urls', 's_home_marquee', __( 'Icon Link URLs (comma-separated, same order; empty = no link)', 'digistore' ), 'textarea', '', 'digistore_sanitize_textarea' );

	/* ================================================================
	 * SECTION: Categories
	 * ================================================================ */
	digistore_add( $wp_customize, 'digistore_cat_eyebrow', 's_home_categories', __( 'Eyebrow Label', 'digistore' ), 'text', 'Explore', 'sanitize_text_field' );
	digistore_add( $wp_customize, 'digistore_cat_title', 's_home_categories', __( 'Section Title (HTML allowed)', 'digistore' ), 'textarea', 'Find exactly what your <span class="grad">project needs</span>', 'digistore_sanitize_html' );
	digistore_add( $wp_customize, 'digistore_cat_sub', 's_home_categories', __( 'Section Subtitle', 'digistore' ), 'textarea', 'Six focused categories — each one curated, tested and documented so you can ship faster.', 'digistore_sanitize_textarea' );
	$cat_defaults = array(
		1 => array( '54 items', 'WordPress Themes', 'Corporate, blog, agency & eCommerce ready themes.', 'Browse themes', '#products' ),
		2 => array( '38 items', 'WordPress Plugins', 'SEO, performance, WooCommerce & utility plugins.', 'Browse plugins', '#products' ),
		3 => array( 'Most requested', 'Custom website & app development', 'Tell us your idea — we design, build, test and launch it with 3 months of free support included.', 'Get a free quote', '#services' ),
		4 => array( '31 items', 'Laravel Scripts', 'SaaS starters, dashboards, CRMs & API backends.', 'Browse scripts', '#products' ),
		5 => array( '26 items', 'PHP Scripts', 'Marketplaces, booking systems & management tools.', 'Browse PHP', '#products' ),
		6 => array( '100+ items', 'Elementor Templates', 'Full page kits, hero sections & reusable blocks.', 'Browse kits', '#products' ),
		7 => array( 'Service', 'Research Paper Support', 'Structure, literature review, formatting & analysis help.', 'Learn more', '#services' ),
		8 => array( 'Service', 'Document Translation', 'Certified translation in 50+ languages, fast turnaround.', 'Learn more', '#services' ),
	);
	foreach ( $cat_defaults as $i => $c ) {
		digistore_add( $wp_customize, "digistore_cat{$i}_badge", 's_home_categories', sprintf( __( 'Card %d: Badge', 'digistore' ), $i ), 'text', $c[0], 'sanitize_text_field' );
		digistore_add( $wp_customize, "digistore_cat{$i}_title", 's_home_categories', sprintf( __( 'Card %d: Title', 'digistore' ), $i ), 'text', $c[1], 'sanitize_text_field' );
		digistore_add( $wp_customize, "digistore_cat{$i}_desc", 's_home_categories', sprintf( __( 'Card %d: Description', 'digistore' ), $i ), 'textarea', $c[2], 'digistore_sanitize_textarea' );
		digistore_add( $wp_customize, "digistore_cat{$i}_cta", 's_home_categories', sprintf( __( 'Card %d: Button Text', 'digistore' ), $i ), 'text', $c[3], 'sanitize_text_field' );
		digistore_add( $wp_customize, "digistore_cat{$i}_url", 's_home_categories', sprintf( __( 'Card %d: Link URL (whole card clickable)', 'digistore' ), $i ), 'text', $c[4], 'digistore_sanitize_url_allow_anchor' );
	}

	/* ================================================================
	 * SECTION: Products
	 * ================================================================ */
	digistore_add( $wp_customize, 'digistore_prod_eyebrow', 's_home_products', __( 'Eyebrow Label', 'digistore' ), 'text', 'Curated catalog', 'sanitize_text_field' );
	digistore_add( $wp_customize, 'digistore_prod_title', 's_home_products', __( 'Section Title (HTML allowed)', 'digistore' ), 'text', 'Ready-to-use <span class="grad">digital products</span>', 'digistore_sanitize_html' );
	digistore_add( $wp_customize, 'digistore_prod_sub', 's_home_products', __( 'Section Subtitle', 'digistore' ), 'textarea', 'Hand-crafted, thoroughly tested and maintained. Lifetime free updates included.', 'digistore_sanitize_textarea' );
	digistore_add( $wp_customize, 'digistore_prod_count', 's_home_products', __( 'Number of Products to Display', 'digistore' ), 'number', 12, 'absint', array( 'input_attrs' => array( 'min' => 1, 'max' => 24, 'step' => 1 ) ) );
	digistore_add( $wp_customize, 'digistore_prod_btn_text', 's_home_products', __( 'Bottom Button Text', 'digistore' ), 'text', 'Browse all 180+ digital assets', 'sanitize_text_field' );
	digistore_add( $wp_customize, 'digistore_prod_btn_url', 's_home_products', __( 'Bottom Button URL (empty = auto product archive)', 'digistore' ), 'text', '', 'digistore_sanitize_url_allow_anchor' );

	/* ================================================================
	 * SECTION: Shop Archive Page
	 * ================================================================ */
	digistore_add( $wp_customize, 'digistore_shop_hero', 's_woo_shop', __( 'Show Shop Hero', 'digistore' ), 'checkbox', true, 'digistore_sanitize_checkbox' );
	digistore_add( $wp_customize, 'digistore_shop_hero_title', 's_woo_shop', __( 'Hero Title (HTML allowed)', 'digistore' ), 'text', 'All <span class="grad">Digital Products</span>', 'digistore_sanitize_html' );
	digistore_add( $wp_customize, 'digistore_shop_hero_sub', 's_woo_shop', __( 'Hero Subtitle', 'digistore' ), 'textarea', 'Browse premium WordPress themes & plugins, Laravel and PHP scripts, and Elementor template kits.', 'digistore_sanitize_textarea' );
	digistore_add( $wp_customize, 'digistore_shop_hero_stats', 's_woo_shop', __( 'Show Hero Stats (count/rating/sales)', 'digistore' ), 'checkbox', true, 'digistore_sanitize_checkbox' );
	digistore_add( $wp_customize, 'digistore_shop_pills', 's_woo_shop', __( 'Show Category Pills', 'digistore' ), 'checkbox', true, 'digistore_sanitize_checkbox' );
	digistore_add( $wp_customize, 'digistore_shop_rail', 's_woo_shop', __( 'Show Filter Sidebar', 'digistore' ), 'checkbox', true, 'digistore_sanitize_checkbox' );
	digistore_add( $wp_customize, 'digistore_shop_filter_order', 's_woo_shop', __( 'Filter Order (comma: search,cats,price,rating,attrs,tags,stock,sale)', 'digistore' ), 'text', 'search,cats,price,rating,attrs,tags,stock,sale', 'sanitize_text_field' );
	foreach ( array( 'search' => 'Search Filter', 'cats' => 'Category Filter', 'price' => 'Price Filter', 'rating' => 'Rating Filter', 'attrs' => 'Attributes Filter', 'tags' => 'Tags Filter', 'stock' => 'Stock Filter', 'sale' => 'On-Sale Filter' ) as $fid => $flabel ) {
		digistore_add( $wp_customize, 'digistore_shop_show_' . $fid, 's_woo_shop', sprintf( __( 'Show %s', 'digistore' ), $flabel ), 'checkbox', true, 'digistore_sanitize_checkbox' );
	}
	digistore_add( $wp_customize, 'digistore_shop_perpage', 's_woo_shop', __( 'Products Per Page', 'digistore' ), 'number', 12, 'absint', array( 'input_attrs' => array( 'min' => 1, 'max' => 48, 'step' => 1 ) ) );
	digistore_add( $wp_customize, 'digistore_shop_default_sort', 's_woo_shop', __( 'Default Sorting (default,popularity,date,rating,price-asc,price-desc,sale)', 'digistore' ), 'text', 'default', 'sanitize_text_field' );
	digistore_add( $wp_customize, 'digistore_shop_view', 's_woo_shop', __( 'Default View (grid,list)', 'digistore' ), 'text', 'grid', 'sanitize_text_field' );
	digistore_add( $wp_customize, 'digistore_shop_badges', 's_woo_shop', __( 'Show Product Badges', 'digistore' ), 'checkbox', true, 'digistore_sanitize_checkbox' );
	digistore_add( $wp_customize, 'digistore_shop_badge_sale', 's_woo_shop', __( 'Show Sale Badge', 'digistore' ), 'checkbox', true, 'digistore_sanitize_checkbox' );
	digistore_add( $wp_customize, 'digistore_shop_badge_new', 's_woo_shop', __( 'Show New Badge', 'digistore' ), 'checkbox', true, 'digistore_sanitize_checkbox' );
	digistore_add( $wp_customize, 'digistore_shop_badge_featured', 's_woo_shop', __( 'Show Featured Badge', 'digistore' ), 'checkbox', true, 'digistore_sanitize_checkbox' );
	digistore_add( $wp_customize, 'digistore_shop_badge_top', 's_woo_shop', __( 'Show Top-Rated Badge', 'digistore' ), 'checkbox', true, 'digistore_sanitize_checkbox' );
	digistore_add( $wp_customize, 'digistore_shop_badge_new_days', 's_woo_shop', __( 'New Badge Window (days)', 'digistore' ), 'number', 30, 'absint', array( 'input_attrs' => array( 'min' => 1, 'max' => 365, 'step' => 1 ) ) );
	digistore_add( $wp_customize, 'digistore_shop_quickview', 's_woo_shop', __( 'Enable Quick View', 'digistore' ), 'checkbox', true, 'digistore_sanitize_checkbox' );
	digistore_add( $wp_customize, 'digistore_shop_wishlist', 's_woo_shop', __( 'Enable Wishlist Button', 'digistore' ), 'checkbox', true, 'digistore_sanitize_checkbox' );
	digistore_add( $wp_customize, 'digistore_shop_promo', 's_woo_shop', __( 'Show Sidebar Promo Card', 'digistore' ), 'checkbox', true, 'digistore_sanitize_checkbox' );
	digistore_add( $wp_customize, 'digistore_shop_promo_title', 's_woo_shop', __( 'Promo Title', 'digistore' ), 'text', 'Save 45% with a membership', 'sanitize_text_field' );
	digistore_add( $wp_customize, 'digistore_shop_promo_sub', 's_woo_shop', __( 'Promo Subtitle', 'digistore' ), 'text', 'Unlimited downloads and priority support.', 'digistore_sanitize_textarea' );
	digistore_add( $wp_customize, 'digistore_shop_promo_url', 's_woo_shop', __( 'Promo Button URL', 'digistore' ), 'text', '/#pricing', 'digistore_sanitize_url_allow_anchor' );
	digistore_add( $wp_customize, 'digistore_shop_cta', 's_woo_shop', __( 'Show Newsletter CTA', 'digistore' ), 'checkbox', true, 'digistore_sanitize_checkbox' );
	digistore_add( $wp_customize, 'digistore_shop_cta_title', 's_woo_shop', __( 'CTA Title', 'digistore' ), 'text', 'New products every week', 'sanitize_text_field' );
	digistore_add( $wp_customize, 'digistore_shop_cta_sub', 's_woo_shop', __( 'CTA Subtitle', 'digistore' ), 'text', 'Get early access to new releases, exclusive coupons and free resources.', 'digistore_sanitize_textarea' );

	/* ================================================================
	 * SECTION: Services
	 * ================================================================ */
	digistore_add( $wp_customize, 'digistore_svc_eyebrow', 's_home_services', __( 'Eyebrow Label', 'digistore' ), 'text', 'Services', 'sanitize_text_field' );
	digistore_add( $wp_customize, 'digistore_svc_title', 's_home_services', __( 'Section Title (HTML allowed)', 'digistore' ), 'text', 'Need something <span class="grad">tailor-made</span>?', 'digistore_sanitize_html' );
	digistore_add( $wp_customize, 'digistore_svc_sub', 's_home_services', __( 'Section Subtitle', 'digistore' ), 'textarea', 'Work directly with our developers, academic writers and certified translators.', 'digistore_sanitize_textarea' );
	digistore_add( $wp_customize, 'digistore_svc_btn_text', 's_home_services', __( 'Card Button Text (all cards)', 'digistore' ), 'text', 'Get quote', 'sanitize_text_field' );
	$svc_defaults = array(
		1 => array( 'Custom Website Development', 'From landing pages to complex web apps — designed, built and launched by a dedicated team.', "৳299", '#contact', "Responsive, mobile-first design\nSEO-ready structure & speed score 90+\nAdmin dashboard & payment gateway\n3 months free support after launch" ),
		2 => array( 'Research Paper Support', 'Guidance for thesis, dissertations and journal papers — structure, sources, analysis and formatting.', "৳49", '#contact', "Topic refinement & research design\nLiterature review & citation support\nData analysis & methodology help\nAPA / MLA / Chicago · plagiarism report" ),
		3 => array( 'Document Translation', 'Human translation with native reviewers — legal, medical, academic and business documents.', "৳25", '#contact', "50+ language pairs supported\nCertified & notarised options\nOriginal formatting preserved\n24–48 hour standard turnaround" ),
		4 => array( 'WordPress Customization & Care', 'Theme tweaks, custom plugins, malware cleanup, migration and ongoing maintenance.', "৳99", '#contact', "Theme & child-theme customization\nCustom plugin development\nSpeed optimization & Core Web Vitals\nSecurity hardening & backups" ),
		5 => array( 'Technical & Business Documentation', 'Clear documentation, proposals, SOPs and user manuals written by domain specialists.', "৳39", '#contact', "API & product documentation\nBusiness proposals & pitch decks\nUser manuals & onboarding guides\nEditable source files delivered" ),
		6 => array( 'Bug Fixing & Script Setup', 'Bought a script anywhere? We install, configure and fix it on your server — fast.', "৳19", '#contact', "Installation & server configuration\nLaravel / PHP error debugging\nDatabase & domain migration\nSame-day emergency option" ),
	);
	foreach ( $svc_defaults as $i => $s ) {
		digistore_add( $wp_customize, "digistore_svc{$i}_title", 's_home_services', sprintf( __( 'Service %d: Title', 'digistore' ), $i ), 'text', $s[0], 'sanitize_text_field' );
		digistore_add( $wp_customize, "digistore_svc{$i}_desc", 's_home_services', sprintf( __( 'Service %d: Description', 'digistore' ), $i ), 'textarea', $s[1], 'digistore_sanitize_textarea' );
		digistore_add( $wp_customize, "digistore_svc{$i}_price", 's_home_services', sprintf( __( 'Service %d: Price', 'digistore' ), $i ), 'text', $s[2], 'sanitize_text_field' );
		digistore_add( $wp_customize, "digistore_svc{$i}_url", 's_home_services', sprintf( __( 'Service %d: Button URL', 'digistore' ), $i ), 'text', $s[3], 'digistore_sanitize_url_allow_anchor' );
		digistore_add( $wp_customize, "digistore_svc{$i}_features", 's_home_services', sprintf( __( 'Service %d: Features (one per line)', 'digistore' ), $i ), 'textarea', $s[4], 'digistore_sanitize_textarea' );
	}
	digistore_add( $wp_customize, 'digistore_svc2_badge', 's_home_services', __( 'Service 2: Ribbon Badge (empty = hide)', 'digistore' ), 'text', 'Popular', 'sanitize_text_field' );

	/* ================================================================
	 * SECTION: Process
	 * ================================================================ */
	digistore_add( $wp_customize, 'digistore_proc_eyebrow', 's_home_process', __( 'Eyebrow Label', 'digistore' ), 'text', 'How it works', 'sanitize_text_field' );
	digistore_add( $wp_customize, 'digistore_proc_title', 's_home_process', __( 'Section Title (HTML allowed)', 'digistore' ), 'text', 'Four simple steps, <span class="grad">zero friction</span>', 'digistore_sanitize_html' );
	digistore_add( $wp_customize, 'digistore_proc_sub', 's_home_process', __( 'Section Subtitle', 'digistore' ), 'textarea', 'Whether you buy a product or order a service, the journey stays clear and predictable.', 'digistore_sanitize_textarea' );
	$step_defaults = array(
		1 => array( 'Choose or describe', 'Pick a ready product from the marketplace or tell us what you need built.' ),
		2 => array( 'Secure checkout', 'Pay safely with card, PayPal or Stripe. Service orders start with a free quote.' ),
		3 => array( 'Download or build', 'Instant download for products; milestone-based delivery for custom work.' ),
		4 => array( 'Support & updates', 'Lifetime updates plus real human help whenever something needs attention.' ),
	);
	foreach ( $step_defaults as $i => $s ) {
		digistore_add( $wp_customize, "digistore_step{$i}_title", 's_home_process', sprintf( __( 'Step %d: Title', 'digistore' ), $i ), 'text', $s[0], 'sanitize_text_field' );
		digistore_add( $wp_customize, "digistore_step{$i}_desc", 's_home_process', sprintf( __( 'Step %d: Description', 'digistore' ), $i ), 'textarea', $s[1], 'digistore_sanitize_textarea' );
		digistore_add( $wp_customize, "digistore_step{$i}_url", 's_home_process', sprintf( __( 'Step %d: Link URL (empty = no link)', 'digistore' ), $i ), 'text', '', 'digistore_sanitize_url_allow_anchor' );
	}

	/* ================================================================
	 * SECTION: Why Us
	 * ================================================================ */
	digistore_add( $wp_customize, 'digistore_why_eyebrow', 's_home_why', __( 'Eyebrow Label', 'digistore' ), 'text', 'Why DigiStore', 'sanitize_text_field' );
	digistore_add( $wp_customize, 'digistore_why_title', 's_home_why', __( 'Section Title (HTML allowed)', 'digistore' ), 'textarea', 'Quality you can verify, <span class="grad">support you can reach</span>', 'digistore_sanitize_html' );
	digistore_add( $wp_customize, 'digistore_why_sub', 's_home_why', __( 'Section Subtitle', 'digistore' ), 'textarea', 'We obsess over the details so your project never gets blocked.', 'digistore_sanitize_textarea' );
	$why_defaults = array(
		1 => array( 'Reviewed code', 'Every item is manually tested and code-reviewed before it goes live.' ),
		2 => array( 'Lifetime updates', 'Buy once, get every future version and compatibility patch free.' ),
		3 => array( 'Real 24/7 support', 'Average first reply under 2 hours — from developers, not bots.' ),
		4 => array( 'Instant delivery', 'Files land in your dashboard the moment payment clears.' ),
		5 => array( '30-day refund', 'Not the right fit? Get your money back, no interrogation required.' ),
		6 => array( 'Safe payments', 'PCI-compliant gateways with full SSL encryption end to end.' ),
	);
	foreach ( $why_defaults as $i => $w ) {
		digistore_add( $wp_customize, "digistore_why{$i}_title", 's_home_why', sprintf( __( 'Feature %d: Title', 'digistore' ), $i ), 'text', $w[0], 'sanitize_text_field' );
		digistore_add( $wp_customize, "digistore_why{$i}_desc", 's_home_why', sprintf( __( 'Feature %d: Description', 'digistore' ), $i ), 'textarea', $w[1], 'digistore_sanitize_textarea' );
	}
	digistore_add( $wp_customize, 'digistore_why_band1_num', 's_home_why', __( 'Band Stat 1: Number', 'digistore' ), 'text', '180+', 'sanitize_text_field' );
	digistore_add( $wp_customize, 'digistore_why_band1_label', 's_home_why', __( 'Band Stat 1: Label', 'digistore' ), 'text', 'Products in catalog', 'sanitize_text_field' );
	digistore_add( $wp_customize, 'digistore_why_band2_num', 's_home_why', __( 'Band Stat 2: Number', 'digistore' ), 'text', '42', 'sanitize_text_field' );
	digistore_add( $wp_customize, 'digistore_why_band2_label', 's_home_why', __( 'Band Stat 2: Label', 'digistore' ), 'text', 'Countries served', 'sanitize_text_field' );
	digistore_add( $wp_customize, 'digistore_why_band3_num', 's_home_why', __( 'Band Stat 3: Number', 'digistore' ), 'text', '< 2h', 'sanitize_text_field' );
	digistore_add( $wp_customize, 'digistore_why_band3_label', 's_home_why', __( 'Band Stat 3: Label', 'digistore' ), 'text', 'Avg. support reply', 'sanitize_text_field' );
	digistore_add( $wp_customize, 'digistore_why_band4_num', 's_home_why', __( 'Band Stat 4: Number', 'digistore' ), 'text', '99%', 'sanitize_text_field' );
	digistore_add( $wp_customize, 'digistore_why_band4_label', 's_home_why', __( 'Band Stat 4: Label', 'digistore' ), 'text', 'Projects on time', 'sanitize_text_field' );

	/* ================================================================
	 * SECTION: Pricing
	 * ================================================================ */
	digistore_add( $wp_customize, 'digistore_pricing_eyebrow', 's_home_pricing', __( 'Eyebrow Label', 'digistore' ), 'text', 'Membership', 'sanitize_text_field' );
	digistore_add( $wp_customize, 'digistore_pricing_title', 's_home_pricing', __( 'Section Title (HTML allowed)', 'digistore' ), 'text', 'Simple, honest <span class="grad">pricing</span>', 'digistore_sanitize_html' );
	digistore_add( $wp_customize, 'digistore_pricing_sub', 's_home_pricing', __( 'Section Subtitle', 'digistore' ), 'textarea', 'Buy items individually, or unlock the whole library with a membership. Cancel anytime.', 'digistore_sanitize_textarea' );
	digistore_add( $wp_customize, 'digistore_pricing_monthly', 's_home_pricing', __( 'Toggle: Monthly Label', 'digistore' ), 'text', 'Monthly', 'sanitize_text_field' );
	digistore_add( $wp_customize, 'digistore_pricing_yearly', 's_home_pricing', __( 'Toggle: Yearly Label', 'digistore' ), 'text', 'Yearly', 'sanitize_text_field' );
	digistore_add( $wp_customize, 'digistore_pricing_save', 's_home_pricing', __( 'Toggle: Saving Badge', 'digistore' ), 'text', 'Save 20%', 'sanitize_text_field' );
	$plan_defaults = array(
		1 => array( 'Starter', 'For individuals & side projects', '19', '15', 'Start with Starter', '/checkout/', "5 downloads per month\nPersonal projects\nEmail support (48h)\nStandard documentation\n-Priority support\n-Service discounts" ),
		2 => array( 'Professional', 'For freelancers & small agencies', '49', '39', 'Get Professional', '/checkout/', "Unlimited downloads\nClient projects\nPriority support (2h)\nDocs + video tutorials\nEarly access to releases\n10% off all services" ),
		3 => array( 'Enterprise', 'For teams & organizations', '99', '79', 'Talk to sales', '#contact', "Everything in Professional\nWhite-label use\nDedicated account manager\nCustom development hours\nSLA & uptime guarantee\n25% off all services" ),
	);
	foreach ( $plan_defaults as $i => $p ) {
		digistore_add( $wp_customize, "digistore_plan{$i}_name", 's_home_pricing', sprintf( __( 'Plan %d: Name', 'digistore' ), $i ), 'text', $p[0], 'sanitize_text_field' );
		digistore_add( $wp_customize, "digistore_plan{$i}_desc", 's_home_pricing', sprintf( __( 'Plan %d: Description', 'digistore' ), $i ), 'text', $p[1], 'sanitize_text_field' );
		digistore_add( $wp_customize, "digistore_plan{$i}_m", 's_home_pricing', sprintf( __( 'Plan %d: Monthly Price', 'digistore' ), $i ), 'text', $p[2], 'sanitize_text_field' );
		digistore_add( $wp_customize, "digistore_plan{$i}_y", 's_home_pricing', sprintf( __( 'Plan %d: Yearly Price', 'digistore' ), $i ), 'text', $p[3], 'sanitize_text_field' );
		digistore_add( $wp_customize, "digistore_plan{$i}_btn", 's_home_pricing', sprintf( __( 'Plan %d: Button Text', 'digistore' ), $i ), 'text', $p[4], 'sanitize_text_field' );
		digistore_add( $wp_customize, "digistore_plan{$i}_url", 's_home_pricing', sprintf( __( 'Plan %d: Button URL', 'digistore' ), $i ), 'text', $p[5], 'digistore_sanitize_url_allow_anchor' );
		digistore_add( $wp_customize, "digistore_plan{$i}_features", 's_home_pricing', sprintf( __( 'Plan %d: Features (one per line, prefix - for excluded)', 'digistore' ), $i ), 'textarea', $p[6], 'digistore_sanitize_textarea' );
	}
	digistore_add( $wp_customize, 'digistore_plan2_badge', 's_home_pricing', __( 'Plan 2: Highlight Badge (empty = hide)', 'digistore' ), 'text', 'Most popular', 'sanitize_text_field' );

	/* ================================================================
	 * SECTION: Testimonials
	 * ================================================================ */
	digistore_add( $wp_customize, 'digistore_testi_eyebrow', 's_home_testimonials', __( 'Eyebrow Label', 'digistore' ), 'text', 'Reviews', 'sanitize_text_field' );
	digistore_add( $wp_customize, 'digistore_testi_title', 's_home_testimonials', __( 'Section Title (HTML allowed)', 'digistore' ), 'textarea', 'Loved by developers, <span class="grad">agencies & students</span>', 'digistore_sanitize_html' );
	digistore_add( $wp_customize, 'digistore_testi_sub', 's_home_testimonials', __( 'Section Subtitle', 'digistore' ), 'textarea', 'Real feedback from people who shipped real projects with DigiStore.', 'digistore_sanitize_textarea' );
	$testi_defaults = array(
		1 => array( 'The WordPress theme I bought was genuinely well built — clean code, real documentation, and support answered in under an hour. It\'s rare to get all three.', 'James Davis', 'Web Developer · USA' ),
		2 => array( 'Their research paper support saved my thesis timeline. The methodology feedback was sharp and the formatting was flawless. Genuinely worth it.', 'Sarah Ahmed', 'PhD Candidate · UK' ),
		3 => array( 'The Laravel SaaS kit cut roughly six weeks off our roadmap. Structure, tests, and deployment docs were all enterprise-grade.', 'Michael Roberts', 'CTO · TechStartup Inc.' ),
		4 => array( 'They translated our legal documents into three languages with perfect formatting. Fast, accurate and priced fairly — we\'ve used them four times now.', 'Laura Peterson', 'Business Owner · Germany' ),
		5 => array( 'The Elementor kit is beautiful and, more importantly, easy to customise. I\'ve reused it across five client sites already.', 'Alex Kim', 'Freelance Designer · Canada' ),
		6 => array( 'They built our store from scratch in three weeks. Fast, clean, and they actually explained the decisions instead of just handing over files.', 'Raj Nandani', 'Entrepreneur · India' ),
	);
	foreach ( $testi_defaults as $i => $t ) {
		digistore_add( $wp_customize, "digistore_testi{$i}_quote", 's_home_testimonials', sprintf( __( 'Review %d: Quote', 'digistore' ), $i ), 'textarea', $t[0], 'digistore_sanitize_textarea' );
		digistore_add( $wp_customize, "digistore_testi{$i}_name", 's_home_testimonials', sprintf( __( 'Review %d: Name', 'digistore' ), $i ), 'text', $t[1], 'sanitize_text_field' );
		digistore_add( $wp_customize, "digistore_testi{$i}_role", 's_home_testimonials', sprintf( __( 'Review %d: Role / Location', 'digistore' ), $i ), 'text', $t[2], 'sanitize_text_field' );
	}

	/* ================================================================
	 * SECTION: FAQ
	 * ================================================================ */
	digistore_add( $wp_customize, 'digistore_faq_eyebrow', 's_home_faq', __( 'Eyebrow Label', 'digistore' ), 'text', 'FAQ', 'sanitize_text_field' );
	digistore_add( $wp_customize, 'digistore_faq_title', 's_home_faq', __( 'Section Title (HTML allowed)', 'digistore' ), 'textarea', 'Answers before <span class="grad">you ask</span>', 'digistore_sanitize_html' );
	digistore_add( $wp_customize, 'digistore_faq_sub', 's_home_faq', __( 'Section Subtitle', 'digistore' ), 'textarea', 'Can’t find what you’re looking for? Our team replies within a couple of hours, any day of the week.', 'digistore_sanitize_textarea' );
	digistore_add( $wp_customize, 'digistore_faq_btn_text', 's_home_faq', __( 'Side Button Text', 'digistore' ), 'text', 'Contact support', 'sanitize_text_field' );
	digistore_add( $wp_customize, 'digistore_faq_btn_url', 's_home_faq', __( 'Side Button URL', 'digistore' ), 'text', '#contact', 'digistore_sanitize_url_allow_anchor' );
	$faq_defaults = array(
		1 => array( 'What exactly do I get after purchase?', 'Instantly after checkout you receive the complete source files, full documentation and installation guide inside your dashboard. Every purchase also includes lifetime updates.' ),
		2 => array( 'Can I use the products on client projects?', 'Yes. The Professional and Enterprise plans cover commercial and client work. The Starter plan is limited to personal projects. You can upgrade at any time and only pay the difference.' ),
		3 => array( 'How does the custom website service work?', 'Send us your requirements and you’ll get a free written quote within 6 hours. After approval we work in milestones — design, build, review, launch — with a staging link you can check at every stage, plus 3 months of free post-launch support.' ),
		4 => array( 'Is the research paper support ethical?', 'We provide guidance, editing, formatting, literature-review assistance and methodology feedback — the kind of support a supervisor or writing centre offers. The final academic work always remains yours, and every deliverable includes an originality report.' ),
		5 => array( 'Which languages do you translate?', 'We cover 50+ languages including English, Spanish, French, German, Arabic, Chinese, Japanese, Hindi, Bengali, Portuguese and Russian. Certified and notarised translations are available for legal and immigration documents.' ),
		6 => array( 'What is your refund policy?', 'Digital products come with a 30-day money-back guarantee if the item is broken, misdescribed or doesn’t work as documented. For services, unused milestones are fully refundable at any point.' ),
	);
	foreach ( $faq_defaults as $i => $f ) {
		digistore_add( $wp_customize, "digistore_faq{$i}_q", 's_home_faq', sprintf( __( 'FAQ %d: Question', 'digistore' ), $i ), 'text', $f[0], 'sanitize_text_field' );
		digistore_add( $wp_customize, "digistore_faq{$i}_a", 's_home_faq', sprintf( __( 'FAQ %d: Answer', 'digistore' ), $i ), 'textarea', $f[1], 'digistore_sanitize_textarea' );
	}

	/* ================================================================
	 * SECTION: CTA / Newsletter
	 * ================================================================ */
	digistore_add( $wp_customize, 'digistore_cta_eyebrow', 's_home_cta', __( 'Eyebrow Label', 'digistore' ), 'text', 'Get started', 'sanitize_text_field' );
	digistore_add( $wp_customize, 'digistore_cta_title', 's_home_cta', __( 'Heading', 'digistore' ), 'text', 'Let’s build something worth shipping', 'sanitize_text_field', array( 'partial' => array( 'selector' => '.cta h2', 'render_callback' => 'digistore_partial_cta_title' ) ) );
	digistore_add( $wp_customize, 'digistore_cta_sub', 's_home_cta', __( 'Subtitle', 'digistore' ), 'textarea', 'Join 1,200+ creators. Get exclusive deals, new releases and practical build tips — about twice a month, never spam.', 'digistore_sanitize_textarea' );
	digistore_add( $wp_customize, 'digistore_cta_placeholder', 's_home_cta', __( 'Email Placeholder', 'digistore' ), 'text', 'you@company.com', 'sanitize_text_field' );
	digistore_add( $wp_customize, 'digistore_cta_btn', 's_home_cta', __( 'Subscribe Button Text', 'digistore' ), 'text', 'Subscribe', 'sanitize_text_field' );
	digistore_add( $wp_customize, 'digistore_cta_t1', 's_home_cta', __( 'Trustline 1', 'digistore' ), 'text', 'No spam, unsubscribe anytime', 'sanitize_text_field' );
	digistore_add( $wp_customize, 'digistore_cta_t2', 's_home_cta', __( 'Trustline 2', 'digistore' ), 'text', 'GDPR compliant', 'sanitize_text_field' );
	digistore_add( $wp_customize, 'digistore_cta_t3', 's_home_cta', __( 'Trustline 3', 'digistore' ), 'text', '4.9/5 average rating', 'sanitize_text_field' );

	/* ================================================================
	 * SECTION: Footer
	 * ================================================================ */
	digistore_add( $wp_customize, 'digistore_footer_about', 's_footer_content', __( 'Footer About Bio', 'digistore' ), 'textarea', 'A curated marketplace for premium digital products plus a studio for custom development, academic support and professional translation.', 'digistore_sanitize_textarea' );
	digistore_add( $wp_customize, 'digistore_footer_copyright', 's_footer_content', __( 'Copyright Text (after year)', 'digistore' ), 'text', 'DigiStore, Inc. All rights reserved.', 'sanitize_text_field', array( 'partial' => array( 'selector' => '.ftr__bot p', 'render_callback' => 'digistore_partial_copyright' ) ) );
	digistore_add( $wp_customize, 'digistore_footer_col1', 's_footer_content', __( 'Column 1 Heading', 'digistore' ), 'text', 'Products', 'sanitize_text_field' );
	digistore_add( $wp_customize, 'digistore_footer_col2', 's_footer_content', __( 'Column 2 Heading', 'digistore' ), 'text', 'Services', 'sanitize_text_field' );
	digistore_add( $wp_customize, 'digistore_footer_col3', 's_footer_content', __( 'Column 3 Heading', 'digistore' ), 'text', 'Company', 'sanitize_text_field' );
	digistore_add( $wp_customize, 'digistore_footer_col4', 's_footer_content', __( 'Column 4 Heading', 'digistore' ), 'text', 'Support', 'sanitize_text_field' );
	digistore_add( $wp_customize, 'digistore_social_fb', 's_footer_social', __( 'Facebook URL', 'digistore' ), 'text', '#', 'digistore_sanitize_url_allow_anchor' );
	digistore_add( $wp_customize, 'digistore_social_tw', 's_footer_social', __( 'X / Twitter URL', 'digistore' ), 'text', '#', 'digistore_sanitize_url_allow_anchor' );
	digistore_add( $wp_customize, 'digistore_social_ig', 's_footer_social', __( 'Instagram URL', 'digistore' ), 'text', '#', 'digistore_sanitize_url_allow_anchor' );
	digistore_add( $wp_customize, 'digistore_social_li', 's_footer_social', __( 'LinkedIn URL', 'digistore' ), 'text', '#', 'digistore_sanitize_url_allow_anchor' );
	digistore_add( $wp_customize, 'digistore_social_yt', 's_footer_social', __( 'YouTube URL', 'digistore' ), 'text', '#', 'digistore_sanitize_url_allow_anchor' );
	digistore_add( $wp_customize, 'digistore_footer_payments', 's_footer_extras', __( 'Show Payment Icons / Image', 'digistore' ), 'checkbox', true, 'digistore_sanitize_checkbox', array( 'partial' => array( 'selector' => '.ftr__payments', 'render_callback' => 'digistore_partial_footer_payments' ) ) );
	if ( $wp_customize->get_section( 's_footer_extras' ) ) {
		$wp_customize->add_setting(
			'digistore_footer_payment_image',
			array(
				'default'           => 0,
				'sanitize_callback' => 'absint',
				'transport'         => 'refresh',
			)
		);
		$wp_customize->add_control(
			new WP_Customize_Media_Control(
				$wp_customize,
				'digistore_footer_payment_image',
				array(
					'label'           => __( 'Custom Payment Methods Image', 'digistore' ),
					'description'     => __( 'Upload a custom payment badges strip (PNG, WebP, JPG, or SVG). Replaces the default payment icons when set.', 'digistore' ),
					'section'         => 's_footer_extras',
					'mime_type'       => 'image',
					'active_callback' => digistore_active_if( 'digistore_footer_payments' ),
				)
			)
		);
		if ( isset( $wp_customize->selective_refresh ) ) {
			$wp_customize->selective_refresh->add_partial(
				'digistore_footer_payment_image',
				array(
					'selector'        => '.ftr__payments',
					'render_callback' => 'digistore_partial_footer_payments',
				)
			);
		}
	}
	digistore_add(
		$wp_customize,
		'digistore_footer_payment_image_height',
		's_footer_extras',
		__( 'Payment Image Max Height (px)', 'digistore' ),
		'number',
		32,
		'absint',
		array(
			'requires'    => 'digistore_footer_payments',
			'input_attrs' => array(
				'min'  => 18,
				'max'  => 96,
				'step' => 2,
			),
			'partial'     => array(
				'selector'        => '.ftr__payments',
				'render_callback' => 'digistore_partial_footer_payments',
			),
		)
	);
	digistore_add(
		$wp_customize,
		'digistore_footer_payment_image_alt',
		's_footer_extras',
		__( 'Payment Image Alt Text', 'digistore' ),
		'text',
		__( 'Accepted payment methods', 'digistore' ),
		'sanitize_text_field',
		array( 'requires' => 'digistore_footer_payments' )
	);
	digistore_add( $wp_customize, 'digistore_footer_totop', 's_footer_extras', __( 'Show Back-to-Top Button', 'digistore' ), 'checkbox', true, 'digistore_sanitize_checkbox' );

	/* ================================================================
	 * SECTION: Single Product Page
	 * ================================================================ */
	digistore_add( $wp_customize, 'digistore_sp_order', 's_woo_product', __( 'Content block order (comma-separated)', 'digistore' ), 'text', 'overview,features,specs,changelog,reviews,faq,support,health', 'sanitize_text_field' );
	foreach ( digistore_ppo_sections() as $sec_id => $sec_label ) {
		digistore_add( $wp_customize, 'digistore_sp_show_' . $sec_id, 's_woo_product', sprintf( __( 'Show: %s', 'digistore' ), $sec_label ), 'checkbox', true, 'digistore_sanitize_checkbox' );
	}
	digistore_add( $wp_customize, 'digistore_sp_overview_title', 's_woo_product', __( 'Overview: heading', 'digistore' ), 'text', 'Product overview', 'sanitize_text_field' );
	digistore_add( $wp_customize, 'digistore_sp_features_title', 's_woo_product', __( 'Features: heading', 'digistore' ), 'text', 'Key features', 'sanitize_text_field' );
	digistore_add( $wp_customize, 'digistore_sp_specs_title', 's_woo_product', __( 'Specifications: heading', 'digistore' ), 'text', 'Specifications', 'sanitize_text_field' );
	digistore_add( $wp_customize, 'digistore_sp_changelog_title', 's_woo_product', __( 'Changelog: heading', 'digistore' ), 'text', 'Changelog', 'sanitize_text_field' );
	digistore_add( $wp_customize, 'digistore_sp_reviews_title', 's_woo_product', __( 'Reviews: heading', 'digistore' ), 'text', 'Customer reviews', 'sanitize_text_field' );
	digistore_add( $wp_customize, 'digistore_sp_faq_title', 's_woo_product', __( 'FAQ: heading', 'digistore' ), 'text', 'Frequently asked questions', 'sanitize_text_field' );
	digistore_add( $wp_customize, 'digistore_sp_support_title', 's_woo_product', __( 'Support: heading', 'digistore' ), 'text', 'Item support', 'sanitize_text_field' );
	digistore_add( $wp_customize, 'digistore_sp_health_title', 's_woo_product', __( 'Health: heading (empty = use Product Health title)', 'digistore' ), 'text', '', 'sanitize_text_field' );
	digistore_add( $wp_customize, 'digistore_sp_add_label', 's_woo_product', __( 'Buy box: Add to cart label', 'digistore' ), 'text', 'Add to cart', 'sanitize_text_field' );
	digistore_add( $wp_customize, 'digistore_sp_buy_label', 's_woo_product', __( 'Buy box: Buy now label', 'digistore' ), 'text', 'Buy now', 'sanitize_text_field' );
	digistore_add( $wp_customize, 'digistore_sp_addon_price', 's_woo_product', __( 'Buy box: default support add-on price', 'digistore' ), 'text', '29', 'sanitize_text_field' );
	digistore_add( $wp_customize, 'digistore_sp_trust', 's_woo_product', __( 'Buy box: trust bullets (one per line)', 'digistore' ), 'textarea', "Full documented source files (.zip)\nFree lifetime version updates\nQuality checked & code reviewed by DigiStore\nSecure payment via Stripe / PayPal", 'digistore_sanitize_textarea' );
	digistore_add( $wp_customize, 'digistore_sp_sticky_buybox', 's_woo_product', __( 'Sticky buy box on desktop', 'digistore' ), 'checkbox', true, 'digistore_sanitize_checkbox' );
	digistore_add( $wp_customize, 'digistore_sp_related_eyebrow', 's_woo_product', __( 'Related: eyebrow', 'digistore' ), 'text', 'You may also like', 'sanitize_text_field' );
	digistore_add( $wp_customize, 'digistore_sp_related_title', 's_woo_product', __( 'Related: heading (HTML allowed)', 'digistore' ), 'textarea', 'Similar <span class="grad">products</span>', 'digistore_sanitize_html' );
	digistore_add( $wp_customize, 'digistore_sp_related_count', 's_woo_product', __( 'Related: number of products', 'digistore' ), 'number', 3, 'absint', array( 'input_attrs' => array( 'min' => 1, 'max' => 12, 'step' => 1 ) ) );
	digistore_add( $wp_customize, 'digistore_sp_mbar_label', 's_woo_product', __( 'Mobile bar: button label', 'digistore' ), 'text', 'Add to cart', 'sanitize_text_field' );
	digistore_add( $wp_customize, 'digistore_sp_cta_title', 's_woo_product', __( 'CTA banner: heading', 'digistore' ), 'text', 'Get this digital item today and ship this week', 'sanitize_text_field' );
	digistore_add( $wp_customize, 'digistore_sp_cta_sub', 's_woo_product', __( 'CTA banner: subtitle', 'digistore' ), 'textarea', 'Instant download, 6 months included support and lifetime updates. Zero risk with our 30-day money-back guarantee.', 'digistore_sanitize_textarea' );
	digistore_add( $wp_customize, 'digistore_sp_cta_btn', 's_woo_product', __( 'CTA banner: button text', 'digistore' ), 'text', 'Purchase now', 'sanitize_text_field' );
	digistore_add( $wp_customize, 'digistore_sp_author_name', 's_woo_product', __( 'Author card: default name', 'digistore' ), 'text', 'DigiStore Studio', 'sanitize_text_field' );
	digistore_add( $wp_customize, 'digistore_sp_author_role', 's_woo_product', __( 'Author card: default role', 'digistore' ), 'text', 'Elite Author', 'sanitize_text_field' );
	digistore_add( $wp_customize, 'digistore_sp_author_items', 's_woo_product', __( 'Author card: items stat', 'digistore' ), 'text', '42', 'sanitize_text_field' );
	digistore_add( $wp_customize, 'digistore_sp_author_sales', 's_woo_product', __( 'Author card: sales stat', 'digistore' ), 'text', '9.4k', 'sanitize_text_field' );
	digistore_add( $wp_customize, 'digistore_sp_author_rating', 's_woo_product', __( 'Author card: rating stat', 'digistore' ), 'text', '4.9', 'sanitize_text_field' );
	digistore_add( $wp_customize, 'digistore_sp_quote_text', 's_woo_product', __( 'Quote card: default text (empty = hide)', 'digistore' ), 'textarea', '', 'digistore_sanitize_textarea' );
	digistore_add( $wp_customize, 'digistore_sp_quote_btn', 's_woo_product', __( 'Quote card: button text', 'digistore' ), 'text', 'Get a free quote', 'sanitize_text_field' );
	digistore_add( $wp_customize, 'digistore_sp_quote_url', 's_woo_product', __( 'Quote card: button URL (empty = link to the Contact page)', 'digistore' ), 'text', '', 'digistore_sanitize_url_allow_anchor' );

	/* ================================================================
	 * SECTION: Checkout Page
	 * ================================================================ */
	digistore_add( $wp_customize, 'digistore_co_page_title', 's_woo_checkout', __( 'Page heading (empty = hide)', 'digistore' ), 'text', '', 'sanitize_text_field' );
	digistore_add( $wp_customize, 'digistore_co_contact_title', 's_woo_checkout', __( 'Contact block: title', 'digistore' ), 'text', 'Contact and billing details', 'sanitize_text_field' );
	digistore_add( $wp_customize, 'digistore_co_contact_sub', 's_woo_checkout', __( 'Contact block: subtitle', 'digistore' ), 'text', "We'll send your receipt and download link here", 'sanitize_text_field' );
	digistore_add( $wp_customize, 'digistore_co_ship_title', 's_woo_checkout', __( 'Shipping block: title', 'digistore' ), 'text', 'Shipping address', 'sanitize_text_field' );
	digistore_add( $wp_customize, 'digistore_co_ship_sub', 's_woo_checkout', __( 'Shipping block: subtitle', 'digistore' ), 'text', 'Where should we send physical items?', 'sanitize_text_field' );
	digistore_add( $wp_customize, 'digistore_co_pay_title', 's_woo_checkout', __( 'Review and payment block: title', 'digistore' ), 'text', 'Review and payment', 'sanitize_text_field' );
	digistore_add( $wp_customize, 'digistore_co_pay_sub', 's_woo_checkout', __( 'Review and payment block: subtitle', 'digistore' ), 'text', 'Review your order, choose a payment method, and place your order securely.', 'sanitize_text_field' );
	digistore_add( $wp_customize, 'digistore_co_coupon', 's_woo_checkout', __( 'Show discount code block', 'digistore' ), 'checkbox', true, 'digistore_sanitize_checkbox' );
	digistore_add( $wp_customize, 'digistore_co_coupon_title', 's_woo_checkout', __( 'Coupon form accessible label', 'digistore' ), 'text', 'Discount code', 'sanitize_text_field' );
	digistore_add( $wp_customize, 'digistore_co_review_title', 's_woo_checkout', __( 'Order review heading', 'digistore' ), 'text', 'Your order', 'sanitize_text_field' );
	digistore_add( $wp_customize, 'digistore_co_review_sub', 's_woo_checkout', __( 'Order review helper text', 'digistore' ), 'text', 'Your total updates automatically if you change your details or apply a coupon.', 'sanitize_text_field' );
	digistore_add( $wp_customize, 'digistore_co_sum_title', 's_woo_checkout', __( 'Summary: title', 'digistore' ), 'text', 'Order summary', 'sanitize_text_field' );
	digistore_add( $wp_customize, 'digistore_co_trust', 's_woo_checkout', __( 'Summary: trust bullets (one per line)', 'digistore' ), 'textarea', "Instant download after payment\nLifetime free updates included\n30-day money-back guarantee\nSecure 256-bit SSL encryption\n24/7 human support", 'digistore_sanitize_textarea' );
	digistore_add( $wp_customize, 'digistore_co_powered', 's_woo_checkout', __( 'Show payments-secured line', 'digistore' ), 'checkbox', true, 'digistore_sanitize_checkbox' );
	digistore_add( $wp_customize, 'digistore_co_ok_title', 's_woo_thanks', __( 'Success: heading', 'digistore' ), 'text', 'Thank you for your order!', 'sanitize_text_field' );
	digistore_add( $wp_customize, 'digistore_co_ok_sub', 's_woo_thanks', __( 'Success: message', 'digistore' ), 'textarea', 'Your payment has been processed successfully. A confirmation email with your download links has been sent to', 'digistore_sanitize_textarea' );
	digistore_add( $wp_customize, 'digistore_co_ok_dl', 's_woo_thanks', __( 'Success: downloads button', 'digistore' ), 'text', 'Download files', 'sanitize_text_field' );
	digistore_add( $wp_customize, 'digistore_co_ok_store', 's_woo_thanks', __( 'Success: store button', 'digistore' ), 'text', 'Back to store', 'sanitize_text_field' );
	digistore_add( $wp_customize, 'digistore_co_ok_next_title', 's_woo_thanks', __( 'Success: next-steps title', 'digistore' ), 'text', 'What happens next?', 'sanitize_text_field' );
	digistore_add( $wp_customize, 'digistore_co_ok_next', 's_woo_thanks', __( 'Success: next steps (one per line)', 'digistore' ), 'textarea', "Check your email for the receipt and direct download link.\nDownload your files from above or from your account dashboard.\nFollow the included documentation to install and configure your product.\nNeed help? Our support team replies within 2 hours.", 'digistore_sanitize_textarea' );
	digistore_add( $wp_customize, 'digistore_co_hide_company', 's_woo_checkout', __( 'Hide billing company field', 'digistore' ), 'checkbox', false, 'digistore_sanitize_checkbox' );
	digistore_add( $wp_customize, 'digistore_co_hide_phone', 's_woo_checkout', __( 'Hide billing phone field', 'digistore' ), 'checkbox', false, 'digistore_sanitize_checkbox' );
	digistore_add( $wp_customize, 'digistore_co_hide_addr2', 's_woo_checkout', __( 'Hide address line 2 field', 'digistore' ), 'checkbox', false, 'digistore_sanitize_checkbox' );
	digistore_add( $wp_customize, 'digistore_co_hide_postcode', 's_woo_checkout', __( 'Hide postcode field', 'digistore' ), 'checkbox', false, 'digistore_sanitize_checkbox' );
	digistore_add( $wp_customize, 'digistore_co_hide_state', 's_woo_checkout', __( 'Hide state field', 'digistore' ), 'checkbox', false, 'digistore_sanitize_checkbox' );
	digistore_add( $wp_customize, 'digistore_co_opt_postcode', 's_woo_checkout', __( 'Postcode optional', 'digistore' ), 'checkbox', false, 'digistore_sanitize_checkbox' );
	digistore_add( $wp_customize, 'digistore_co_opt_state', 's_woo_checkout', __( 'State optional', 'digistore' ), 'checkbox', false, 'digistore_sanitize_checkbox' );
	digistore_add( $wp_customize, 'digistore_co_opt_phone', 's_woo_checkout', __( 'Phone optional', 'digistore' ), 'checkbox', false, 'digistore_sanitize_checkbox' );
	digistore_add( $wp_customize, 'digistore_co_hide_notes', 's_woo_checkout', __( 'Hide order notes block', 'digistore' ), 'checkbox', false, 'digistore_sanitize_checkbox' );
	digistore_add( $wp_customize, 'digistore_co_hide_account', 's_woo_checkout', __( 'Disable account creation at checkout', 'digistore' ), 'checkbox', false, 'digistore_sanitize_checkbox' );
	digistore_add( $wp_customize, 'digistore_co_billing_order', 's_woo_checkout', __( 'Billing field order (comma-separated keys)', 'digistore' ), 'text', '', 'sanitize_text_field' );

	/* ================================================================
	 * SECTION: My Account Page
	 * ================================================================ */
	digistore_add( $wp_customize, 'digistore_acc_order', 's_woo_account', __( 'Menu order (comma-separated)', 'digistore' ), 'text', 'dashboard,downloads,orders,refunds,docs,wishlist,tickets,notifications,settings', 'sanitize_text_field' );
	foreach ( array(
		'dashboard' => __( 'Dashboard', 'digistore' ),
		'downloads' => __( 'Downloads', 'digistore' ),
		'orders'    => __( 'Orders', 'digistore' ),
		'refunds'   => __( 'Refunds', 'digistore' ),
		'wishlist'  => __( 'Wishlist', 'digistore' ),
		'tickets'   => __( 'Tickets', 'digistore' ),
		'notifications' => __( 'Notifications', 'digistore' ),
		'settings'  => __( 'Settings', 'digistore' ),
	) as $mid => $mlabel ) {
		digistore_add( $wp_customize, 'digistore_acc_show_' . $mid, 's_woo_account', sprintf( __( 'Show: %s', 'digistore' ), $mlabel ), 'checkbox', true, 'digistore_sanitize_checkbox' );
		digistore_add( $wp_customize, 'digistore_acc_label_' . $mid, 's_woo_account', sprintf( __( '%s: custom label (empty = default)', 'digistore' ), $mlabel ), 'text', '', 'sanitize_text_field' );
	}
	digistore_add( $wp_customize, 'digistore_acc_welcome', 's_woo_account', __( 'Dashboard greeting', 'digistore' ), 'text', 'Welcome back,', 'sanitize_text_field' );
	digistore_add( $wp_customize, 'digistore_acc_plan', 's_woo_account', __( 'Profile badge text (empty = hide)', 'digistore' ), 'text', 'Member', 'sanitize_text_field' );
	digistore_add( $wp_customize, 'digistore_acc_logout', 's_woo_account', __( 'Sign-out button label', 'digistore' ), 'text', 'Sign out', 'sanitize_text_field' );
	digistore_add( $wp_customize, 'digistore_acc_kpi', 's_woo_account', __( 'Show KPI cards', 'digistore' ), 'checkbox', true, 'digistore_sanitize_checkbox' );
	digistore_add( $wp_customize, 'digistore_acc_qa', 's_woo_account', __( 'Show quick actions', 'digistore' ), 'checkbox', true, 'digistore_sanitize_checkbox' );
	digistore_add( $wp_customize, 'digistore_acc_feed', 's_woo_account', __( 'Show activity feed', 'digistore' ), 'checkbox', true, 'digistore_sanitize_checkbox' );

	/* ================================================================
	 * SECTION: WhatsApp Support Widget
	 * ================================================================ */

	digistore_add( $wp_customize, 'digistore_wa_enable', 's_sup_whatsapp', __( 'Enable WhatsApp Widget', 'digistore' ), 'checkbox', true, 'digistore_sanitize_checkbox' );
	digistore_add( $wp_customize, 'digistore_wa_phone', 's_sup_whatsapp', __( 'WhatsApp Number (country code + number, digits only)', 'digistore' ), 'text', '', 'digistore_sanitize_wa_phone', array( 'requires' => 'digistore_wa_enable' ) );
	digistore_add( $wp_customize, 'digistore_wa_position', 's_sup_whatsapp', __( 'Widget Position', 'digistore' ), 'select', 'bottom-right', 'digistore_sanitize_wa_position', array( 'requires' => 'digistore_wa_enable', 'choices' => array( 'bottom-right' => __( 'Bottom right', 'digistore' ), 'bottom-left' => __( 'Bottom left', 'digistore' ) ) ) );

	digistore_add( $wp_customize, 'digistore_wa_msg_default', 's_sup_whatsapp', __( 'Default Message (fallback)', 'digistore' ), 'textarea', 'Hi, I need some help with DigiStore.', 'digistore_sanitize_textarea', array( 'requires' => 'digistore_wa_enable' ) );
	digistore_add( $wp_customize, 'digistore_wa_msg_product', 's_sup_whatsapp', __( 'Product Page Message', 'digistore' ), 'textarea', 'Hi, I\'m interested in {{product_name}} ({{product_price}}). Could you please provide more information? {{product_url}}', 'digistore_sanitize_textarea', array( 'requires' => 'digistore_wa_enable' ) );
	digistore_add( $wp_customize, 'digistore_wa_msg_shop', 's_sup_whatsapp', __( 'Shop Page Message', 'digistore' ), 'textarea', 'Hi, I\'m looking for a product on your shop. Could you help me choose?', 'digistore_sanitize_textarea', array( 'requires' => 'digistore_wa_enable' ) );
	digistore_add( $wp_customize, 'digistore_wa_msg_cart', 's_sup_whatsapp', __( 'Cart Page Message', 'digistore' ), 'textarea', 'Hi, I need help with my cart ({{cart_count}} items, total {{cart_total}}).', 'digistore_sanitize_textarea', array( 'requires' => 'digistore_wa_enable' ) );
	digistore_add( $wp_customize, 'digistore_wa_msg_checkout', 's_sup_whatsapp', __( 'Checkout Page Message', 'digistore' ), 'textarea', 'Hi, I\'m having trouble with checkout/payment. Could you please assist me?', 'digistore_sanitize_textarea', array( 'requires' => 'digistore_wa_enable' ) );
	digistore_add( $wp_customize, 'digistore_wa_msg_account', 's_sup_whatsapp', __( 'My Account Message', 'digistore' ), 'textarea', 'Hi, I need help with my account / order support.', 'digistore_sanitize_textarea', array( 'requires' => 'digistore_wa_enable' ) );
	digistore_add( $wp_customize, 'digistore_wa_msg_contact', 's_sup_whatsapp', __( 'Contact Page Message', 'digistore' ), 'textarea', 'Hi, I\'d like to get in touch via the contact page.', 'digistore_sanitize_textarea', array( 'requires' => 'digistore_wa_enable' ) );

	digistore_add( $wp_customize, 'digistore_wa_agent_name', 's_sup_whatsapp', __( 'Agent / Business Name', 'digistore' ), 'text', 'DigiStore Support', 'sanitize_text_field', array( 'requires' => 'digistore_wa_enable' ) );
	digistore_add( $wp_customize, 'digistore_wa_status_text', 's_sup_whatsapp', __( 'Status Text (e.g. Online…) — empty hides it', 'digistore' ), 'text', 'Online · replies within minutes', 'sanitize_text_field', array( 'requires' => 'digistore_wa_enable' ) );
	digistore_add( $wp_customize, 'digistore_wa_welcome_text', 's_sup_whatsapp', __( 'Welcome Message', 'digistore' ), 'text', 'Hi there! How can we help you today?', 'sanitize_text_field', array( 'requires' => 'digistore_wa_enable' ) );
	digistore_add( $wp_customize, 'digistore_wa_cta_text', 's_sup_whatsapp', __( 'CTA Label (button accessibility name)', 'digistore' ), 'text', 'Chat with us', 'sanitize_text_field', array( 'requires' => 'digistore_wa_enable' ) );
	digistore_add( $wp_customize, 'digistore_wa_start_text', 's_sup_whatsapp', __( 'Start-Chat Button Text', 'digistore' ), 'text', 'Start WhatsApp Chat', 'sanitize_text_field', array( 'requires' => 'digistore_wa_enable' ) );
	digistore_add( $wp_customize, 'digistore_wa_show_card', 's_sup_whatsapp', __( 'Show Contact Card (off = button links straight to WhatsApp)', 'digistore' ), 'checkbox', true, 'digistore_sanitize_checkbox', array( 'requires' => 'digistore_wa_enable' ) );
	digistore_add( $wp_customize, 'digistore_wa_teaser', 's_sup_whatsapp', __( 'Show Greeting Teaser Bubble', 'digistore' ), 'checkbox', true, 'digistore_sanitize_checkbox', array( 'requires' => 'digistore_wa_enable' ) );

	$wp_customize->add_setting( 'digistore_wa_color_bg', array( 'default' => '#25D366', 'sanitize_callback' => 'sanitize_hex_color' ) );
	$wp_customize->add_control( new WP_Customize_Color_Control( $wp_customize, 'digistore_wa_color_bg', array( 'active_callback' => digistore_active_if( 'digistore_wa_enable' ), 'label' => __( 'Button / Header Background', 'digistore' ), 'section' => 's_sup_whatsapp' ) ) );
	$wp_customize->add_setting( 'digistore_wa_color_icon', array( 'default' => '#ffffff', 'sanitize_callback' => 'sanitize_hex_color' ) );
	$wp_customize->add_control( new WP_Customize_Color_Control( $wp_customize, 'digistore_wa_color_icon', array( 'active_callback' => digistore_active_if( 'digistore_wa_enable' ), 'label' => __( 'Button Icon Color', 'digistore' ), 'section' => 's_sup_whatsapp' ) ) );
	$wp_customize->add_setting( 'digistore_wa_color_text', array( 'default' => '#0F1222', 'sanitize_callback' => 'sanitize_hex_color' ) );
	$wp_customize->add_control( new WP_Customize_Color_Control( $wp_customize, 'digistore_wa_color_text', array( 'active_callback' => digistore_active_if( 'digistore_wa_enable' ), 'label' => __( 'Card Text Color', 'digistore' ), 'section' => 's_sup_whatsapp' ) ) );

	digistore_add( $wp_customize, 'digistore_wa_btn_size', 's_sup_whatsapp', __( 'Button Size (px, 40–96)', 'digistore' ), 'number', 60, 'absint', array( 'requires' => 'digistore_wa_enable', 'input_attrs' => array( 'min' => 40, 'max' => 96, 'step' => 2 ) ) );
	digistore_add( $wp_customize, 'digistore_wa_icon_size', 's_sup_whatsapp', __( 'Icon Size (px, 20–48)', 'digistore' ), 'number', 30, 'absint', array( 'requires' => 'digistore_wa_enable', 'input_attrs' => array( 'min' => 20, 'max' => 48, 'step' => 1 ) ) );
	digistore_add( $wp_customize, 'digistore_wa_card_width', 's_sup_whatsapp', __( 'Card Width (px, 260–420)', 'digistore' ), 'number', 320, 'absint', array( 'requires' => 'digistore_wa_enable', 'input_attrs' => array( 'min' => 260, 'max' => 420, 'step' => 10 ) ) );
	digistore_add( $wp_customize, 'digistore_wa_radius', 's_sup_whatsapp', __( 'Card Corner Radius (px, 0–32)', 'digistore' ), 'number', 18, 'absint', array( 'requires' => 'digistore_wa_enable', 'input_attrs' => array( 'min' => 0, 'max' => 32, 'step' => 1 ) ) );
	digistore_add( $wp_customize, 'digistore_wa_shadow', 's_sup_whatsapp', __( 'Shadow', 'digistore' ), 'select', 'soft', 'digistore_sanitize_wa_shadow', array( 'requires' => 'digistore_wa_enable', 'choices' => array( 'none' => __( 'None', 'digistore' ), 'soft' => __( 'Soft', 'digistore' ), 'strong' => __( 'Strong', 'digistore' ) ) ) );
	digistore_add( $wp_customize, 'digistore_wa_offset_d', 's_sup_whatsapp', __( 'Desktop Offset (px, 8–60)', 'digistore' ), 'number', 22, 'absint', array( 'requires' => 'digistore_wa_enable', 'input_attrs' => array( 'min' => 8, 'max' => 60, 'step' => 1 ) ) );
	digistore_add( $wp_customize, 'digistore_wa_offset_m', 's_sup_whatsapp', __( 'Mobile Offset (px, 8–40)', 'digistore' ), 'number', 16, 'absint', array( 'requires' => 'digistore_wa_enable', 'input_attrs' => array( 'min' => 8, 'max' => 40, 'step' => 1 ) ) );
	digistore_add( $wp_customize, 'digistore_wa_pulse', 's_sup_whatsapp', __( 'Pulse Attention Animation', 'digistore' ), 'checkbox', true, 'digistore_sanitize_checkbox', array( 'requires' => 'digistore_wa_enable' ) );
	digistore_add( $wp_customize, 'digistore_wa_hover_anim', 's_sup_whatsapp', __( 'Hover Lift Animation', 'digistore' ), 'checkbox', true, 'digistore_sanitize_checkbox', array( 'requires' => 'digistore_wa_enable' ) );
	digistore_add( $wp_customize, 'digistore_wa_badge', 's_sup_whatsapp', __( 'Show Notification Badge', 'digistore' ), 'checkbox', true, 'digistore_sanitize_checkbox', array( 'requires' => 'digistore_wa_enable' ) );
	digistore_add( $wp_customize, 'digistore_wa_badge_text', 's_sup_whatsapp', __( 'Badge Text', 'digistore' ), 'text', '1', 'sanitize_text_field', array( 'requires' => 'digistore_wa_enable' ) );
	digistore_add( $wp_customize, 'digistore_wa_auto_open', 's_sup_whatsapp', __( 'Auto-Open Card After (seconds, 0 = off)', 'digistore' ), 'number', 0, 'absint', array( 'requires' => 'digistore_wa_enable', 'input_attrs' => array( 'min' => 0, 'max' => 120, 'step' => 1 ) ) );

	digistore_add( $wp_customize, 'digistore_wa_show_desktop', 's_sup_whatsapp', __( 'Show on Desktop (>1100px)', 'digistore' ), 'checkbox', true, 'digistore_sanitize_checkbox', array( 'requires' => 'digistore_wa_enable' ) );
	digistore_add( $wp_customize, 'digistore_wa_show_tablet', 's_sup_whatsapp', __( 'Show on Tablet (769–1100px)', 'digistore' ), 'checkbox', true, 'digistore_sanitize_checkbox', array( 'requires' => 'digistore_wa_enable' ) );
	digistore_add( $wp_customize, 'digistore_wa_show_mobile', 's_sup_whatsapp', __( 'Show on Mobile (≤768px)', 'digistore' ), 'checkbox', true, 'digistore_sanitize_checkbox', array( 'requires' => 'digistore_wa_enable' ) );
	digistore_add( $wp_customize, 'digistore_wa_show_product', 's_sup_whatsapp', __( 'Show on Product Pages', 'digistore' ), 'checkbox', true, 'digistore_sanitize_checkbox', array( 'requires' => 'digistore_wa_enable' ) );
	digistore_add( $wp_customize, 'digistore_wa_show_shop', 's_sup_whatsapp', __( 'Show on Shop Pages', 'digistore' ), 'checkbox', true, 'digistore_sanitize_checkbox', array( 'requires' => 'digistore_wa_enable' ) );
	digistore_add( $wp_customize, 'digistore_wa_show_cart', 's_sup_whatsapp', __( 'Show on Cart Page', 'digistore' ), 'checkbox', true, 'digistore_sanitize_checkbox', array( 'requires' => 'digistore_wa_enable' ) );
	digistore_add( $wp_customize, 'digistore_wa_show_checkout', 's_sup_whatsapp', __( 'Show on Checkout Page', 'digistore' ), 'checkbox', true, 'digistore_sanitize_checkbox', array( 'requires' => 'digistore_wa_enable' ) );
	digistore_add( $wp_customize, 'digistore_wa_show_account', 's_sup_whatsapp', __( 'Show on My Account Pages', 'digistore' ), 'checkbox', true, 'digistore_sanitize_checkbox', array( 'requires' => 'digistore_wa_enable' ) );
	digistore_add( $wp_customize, 'digistore_wa_show_contact', 's_sup_whatsapp', __( 'Show on Contact Page', 'digistore' ), 'checkbox', true, 'digistore_sanitize_checkbox', array( 'requires' => 'digistore_wa_enable' ) );
	digistore_add( $wp_customize, 'digistore_wa_show_general', 's_sup_whatsapp', __( 'Show on All Other Pages', 'digistore' ), 'checkbox', true, 'digistore_sanitize_checkbox', array( 'requires' => 'digistore_wa_enable' ) );
	digistore_add( $wp_customize, 'digistore_wa_exclude_ids', 's_sup_whatsapp', __( 'Exclude Page/Post/Product IDs (comma-separated)', 'digistore' ), 'text', '', 'sanitize_text_field', array( 'requires' => 'digistore_wa_enable' ) );
	digistore_add( $wp_customize, 'digistore_wa_custom_css', 's_sup_whatsapp', __( 'Custom CSS (advanced)', 'digistore' ), 'textarea', '', 'digistore_sanitize_wa_css', array( 'requires' => 'digistore_wa_enable' ) );

	/* ================================================================
	 * SECTION: Layout & Responsive
	 * ================================================================ */
	digistore_add( $wp_customize, 'digistore_layout_wrap', 's_global_layout', __( 'Container Max Width (px, 960–1600)', 'digistore' ), 'number', 1220, 'absint', array( 'input_attrs' => array( 'min' => 960, 'max' => 1600, 'step' => 10 ) ) );
	digistore_add( $wp_customize, 'digistore_rsp_sec_scale', 's_resp_general', __( 'Section Spacing on Mobile (compact,normal,roomy)', 'digistore' ), 'text', 'normal', 'sanitize_text_field' );
	digistore_add( $wp_customize, 'digistore_rsp_hide_announce', 's_resp_general', __( 'Hide Announcement Bar on Small Screens', 'digistore' ), 'checkbox', false, 'digistore_sanitize_checkbox' );
	digistore_add( $wp_customize, 'digistore_rsp_sticky_mbar', 's_resp_general', __( 'Keep Sticky Mobile Buy Bar', 'digistore' ), 'checkbox', true, 'digistore_sanitize_checkbox' );
	}
}
add_action( 'customize_register', 'digistore_customize_register' );

/**
 * Resolve a customizer URL: allow "#anchor" to become home_url + anchor.
 */
if ( ! function_exists( 'digistore_resolve_url' ) ) {
	function digistore_resolve_url( $url, $fallback = '#' ) {
		$url = trim( (string) $url );
		if ( '' === $url ) {
			return $fallback;
		}
		// Pure anchor like "#products" → site home + anchor (works on all pages).
		if ( '#' === substr( $url, 0, 1 ) ) {
			return esc_url( trailingslashit( home_url( '/' ) ) . ltrim( $url, '/' ) );
		}
		return esc_url( $url );
	}
}

/**
 * Output Dynamic Customizer CSS in head.
 */
/* ------------------------------------------------------------------ */
/* Selective-refresh render callbacks (live preview without reload)  */
/* ------------------------------------------------------------------ */

if ( ! function_exists( 'digistore_partial_announce' ) ) {
	function digistore_partial_announce() {
		$badge = get_theme_mod( 'digistore_announce_badge', 'NEW' );
		$text  = get_theme_mod( 'digistore_announce_text', 'Mega Bundle Sale — Save up to 45% on all themes, scripts & templates. Code: DIGI45' );
		$url   = get_theme_mod( 'digistore_announce_url', '' );
		$inner = '';
		if ( '' !== $badge ) {
			$inner .= '<span class="chip">' . esc_html( $badge ) . '</span>';
		}
		$inner .= '<span>' . wp_kses_post( $text ) . '</span>';
		if ( '' !== $url ) {
			$inner = '<a href="' . esc_url( $url ) . '" style="color:inherit;text-decoration:none;display:flex;align-items:center;gap:10px;flex:1;justify-content:center">' . $inner . '</a>';
		}
		$inner .= '<button class="announce__x" id="announceX" aria-label="' . esc_attr__( 'Dismiss announcement', 'digistore' ) . '"><i class="fa-solid fa-xmark"></i></button>';
		echo $inner; // phpcs:ignore
	}
}

if ( ! function_exists( 'digistore_partial_hero_title' ) ) {
	function digistore_partial_hero_title() {
		echo wp_kses_post( get_theme_mod( 'digistore_hero_title', 'Premium digital products' ) ); // phpcs:ignore
	}
}

if ( ! function_exists( 'digistore_partial_cta_title' ) ) {
	function digistore_partial_cta_title() {
		echo esc_html( get_theme_mod( 'digistore_cta_title', '' ) );
	}
}

if ( ! function_exists( 'digistore_partial_copyright' ) ) {
	function digistore_partial_copyright() {
		echo '© <span id="yr">' . esc_html( date( 'Y' ) ) . '</span> ' . esc_html( get_theme_mod( 'digistore_footer_copyright', 'DigiStore, Inc. All rights reserved.' ) );
	}
}

if ( ! function_exists( 'digistore_render_footer_payments' ) ) {
	function digistore_render_footer_payments() {
		if ( ! get_theme_mod( 'digistore_footer_payments', true ) ) {
			return;
		}
		$pay_img = get_theme_mod( 'digistore_footer_payment_image', 0 );
		$pay_h   = absint( get_theme_mod( 'digistore_footer_payment_image_height', 32 ) );
		$pay_h   = max( 18, min( 96, $pay_h ? $pay_h : 32 ) );
		$pay_alt = trim( (string) get_theme_mod( 'digistore_footer_payment_image_alt', __( 'Accepted payment methods', 'digistore' ) ) );
		if ( '' === $pay_alt ) {
			$pay_alt = __( 'Accepted payment methods', 'digistore' );
		}

		$img_html = '';
		if ( is_numeric( $pay_img ) && (int) $pay_img > 0 ) {
			$img_html = wp_get_attachment_image(
				(int) $pay_img,
				'full',
				false,
				array(
					'class'   => 'pay-icons__img',
					'alt'     => $pay_alt,
					'loading' => 'lazy',
				)
			);
		} elseif ( is_string( $pay_img ) && '' !== trim( $pay_img ) ) {
			$img_html = '<img class="pay-icons__img" src="' . esc_url( $pay_img ) . '" alt="' . esc_attr( $pay_alt ) . '" loading="lazy">';
		}

		if ( '' !== $img_html ) {
			echo '<div class="pay-icons pay-icons--img" style="--pay-h:' . (int) $pay_h . 'px" aria-label="' . esc_attr( $pay_alt ) . '">' . $img_html . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- wp_get_attachment_image / esc_url escaped above.
			return;
		}
		?>
		<div class="pay-icons" aria-label="<?php esc_attr_e( 'Accepted payment methods', 'digistore' ); ?>">
			<i class="fa-brands fa-cc-visa" title="Visa"></i>
			<i class="fa-brands fa-cc-mastercard" title="Mastercard"></i>
			<i class="fa-brands fa-cc-amex" title="American Express"></i>
			<i class="fa-brands fa-cc-paypal" title="PayPal"></i>
			<i class="fa-brands fa-cc-apple-pay" title="Apple Pay"></i>
			<i class="fa-brands fa-bitcoin" title="Crypto"></i>
		</div>
		<?php
	}
}

if ( ! function_exists( 'digistore_render_brand_logo' ) ) {
	function digistore_render_brand_logo( $context = 'header' ) {
		$contexts = array( 'header', 'mobile', 'footer' );
		$context  = in_array( $context, $contexts, true ) ? $context : 'header';
		$logo_id  = absint( get_theme_mod( 'digistore_header_logo', 0 ) );
		if ( ! $logo_id ) {
			$logo_id = absint( get_theme_mod( 'custom_logo', 0 ) );
		}

		$logo_h   = absint( get_theme_mod( 'digistore_header_logo_height', 40 ) );
		$logo_h   = max( 20, min( 80, $logo_h ? $logo_h : 40 ) );
		$logo_hm  = absint( get_theme_mod( 'digistore_header_logo_height_mobile', 32 ) );
		$logo_hm  = max( 18, min( 60, $logo_hm ? $logo_hm : 32 ) );
		$logo_mw  = absint( get_theme_mod( 'digistore_header_logo_max_width', 200 ) );
		$logo_mw  = max( 80, min( 360, $logo_mw ? $logo_mw : 200 ) );
		$txt      = trim( (string) get_theme_mod( 'digistore_header_logo_text', '' ) );
		$show_txt = (bool) get_theme_mod( 'digistore_header_logo_show_title', false );
		$site_alt = '' !== $txt ? $txt : get_bloginfo( 'name', 'display' );
		if ( '' === $site_alt ) {
			$site_alt = 'DigiStore';
		}

		$img_html = '';
		if ( $logo_id > 0 ) {
			$img_args = array(
				'class'    => 'custom-logo logo__img digistore-brand-logo__image',
				'alt'      => $site_alt,
				'decoding' => 'async',
			);
			if ( 'header' === $context ) {
				$img_args['fetchpriority'] = 'high';
			} else {
				$img_args['loading'] = 'lazy';
			}
			$img_html = wp_get_attachment_image( $logo_id, 'full', false, $img_args );
		}

		if ( '' !== $img_html ) {
			$style_vars    = '--logo-h:' . (int) $logo_h . 'px;--logo-h-m:' . (int) $logo_hm . 'px;--logo-maxw:' . (int) $logo_mw . 'px';
			$brand_classes = 'logo logo--img custom-logo-link digistore-brand-logo digistore-brand-logo--' . $context;
			echo '<a href="' . esc_url( home_url( '/' ) ) . '" class="' . esc_attr( $brand_classes ) . '" rel="home" style="' . esc_attr( $style_vars ) . '">';
			echo $img_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped by wp_get_attachment_image().
			if ( $show_txt ) {
				echo '<span class="logo__txt">' . esc_html( $site_alt ) . '</span>';
			}
			echo '</a>';
			return;
		}

		$brand_classes = 'logo digistore-brand-logo digistore-brand-logo--' . $context;
		echo '<a href="' . esc_url( home_url( '/' ) ) . '" class="' . esc_attr( $brand_classes ) . '" rel="home">';
		echo '<span class="logo__mark" aria-hidden="true"><i class="fa-solid fa-bolt"></i></span>';
		if ( '' !== $txt ) {
			echo '<span class="logo__txt">' . esc_html( $txt ) . '</span>';
		} else {
			echo 'Digi<em>Store</em>';
		}
		echo '</a>';
	}
}

if ( ! function_exists( 'digistore_partial_header_logo' ) ) {
	function digistore_partial_header_logo() {
		digistore_render_brand_logo( 'header' );
	}
}

if ( ! function_exists( 'digistore_partial_mobile_logo' ) ) {
	function digistore_partial_mobile_logo() {
		digistore_render_brand_logo( 'mobile' );
	}
}

if ( ! function_exists( 'digistore_partial_footer_logo' ) ) {
	function digistore_partial_footer_logo() {
		digistore_render_brand_logo( 'footer' );
	}
}

if ( ! function_exists( 'digistore_filter_custom_logo_markup' ) ) {
	function digistore_filter_custom_logo_markup( $html, $blog_id ) {
		$logo_id = absint( get_theme_mod( 'digistore_header_logo', 0 ) );
		if ( ! $logo_id ) {
			$logo_id = absint( get_theme_mod( 'custom_logo', 0 ) );
		}
		if ( ! $logo_id ) {
			return $html;
		}

		ob_start();
		digistore_render_brand_logo( 'header' );
		return ob_get_clean();
	}
}
add_filter( 'get_custom_logo', 'digistore_filter_custom_logo_markup', 10, 2 );

if ( ! function_exists( 'digistore_partial_footer_payments' ) ) {
	function digistore_partial_footer_payments() {
		digistore_render_footer_payments();
	}
}

if ( ! function_exists( 'digistore_customizer_css' ) ) {
	function digistore_customizer_css() {
	$brand  = get_theme_mod( 'digistore_color_brand', '#6C63F1' );
	$mint   = get_theme_mod( 'digistore_color_mint', '#10B981' );
	$pink   = get_theme_mod( 'digistore_color_pink', '#EC4899' );
	$sticky = get_theme_mod( 'digistore_header_sticky', true );

	$css = '';

	if ( '#6C63F1' !== $brand ) {
		$css .= '--brand-500:' . esc_attr( $brand ) . ';';
		$css .= '--g-brand:linear-gradient(135deg,' . esc_attr( $brand ) . ' 0%,#9B7BFF 100%);';
	}
	if ( '#10B981' !== $mint ) {
		$css .= '--mint-500:' . esc_attr( $mint ) . ';';
	}
	if ( '#EC4899' !== $pink ) {
		$css .= '--pink-500:' . esc_attr( $pink ) . ';';
	}
	$logo_h  = absint( get_theme_mod( 'digistore_header_logo_height', 40 ) );
	$logo_hm = absint( get_theme_mod( 'digistore_header_logo_height_mobile', 32 ) );
	$logo_mw = absint( get_theme_mod( 'digistore_header_logo_max_width', 200 ) );
	if ( $logo_h >= 20 && $logo_h <= 80 && 40 !== $logo_h ) {
		$css .= '--logo-h:' . $logo_h . 'px;';
	}
	if ( $logo_hm >= 18 && $logo_hm <= 60 && 32 !== $logo_hm ) {
		$css .= '--logo-h-m:' . $logo_hm . 'px;';
	}
	if ( $logo_mw >= 80 && $logo_mw <= 360 && 200 !== $logo_mw ) {
		$css .= '--logo-maxw:' . $logo_mw . 'px;';
	}

	// Sticky header toggle — header is sticky by default via core.css.
	if ( ! $sticky ) {
		echo '<style id="digistore-no-sticky">.hdr{position:static !important;}</style>';
	}

	// Responsive layout controls.
	$wrap = absint( get_theme_mod( 'digistore_layout_wrap', 1220 ) );
	if ( $wrap >= 960 && $wrap <= 1600 && 1220 !== $wrap ) {
		echo '<style id="digistore-wrap">:root{--wrap:' . $wrap . 'px}</style>';
	}
	$sec_scale = get_theme_mod( 'digistore_rsp_sec_scale', 'normal' );
	if ( 'compact' === $sec_scale ) {
		echo '<style id="digistore-sec-compact">@media(max-width:768px){.sec{padding-block:32px}section.shop{padding-block:20px 32px}}</style>';
	} elseif ( 'roomy' === $sec_scale ) {
		echo '<style id="digistore-sec-roomy">@media(max-width:768px){.sec{padding-block:56px}section.shop{padding-block:32px 56px}}</style>';
	}
	if ( get_theme_mod( 'digistore_rsp_hide_announce', false ) ) {
		echo '<style id="digistore-no-announce-m">@media(max-width:768px){.announce{display:none}}</style>';
	}

	if ( '' !== $css ) {
		echo '<style id="digistore-customizer-css">:root{' . $css . '}</style>'; // phpcs:ignore
	}
	if ( ! get_theme_mod( 'digistore_rsp_sticky_mbar', true ) ) {
		echo '<style id="digistore-no-mbar">.mbar{display:none!important}</style>';
	}
	}
}
add_action( 'wp_head', 'digistore_customizer_css' );
