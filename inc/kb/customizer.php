<?php
/**
 * DigiStore KB — Customizer: Appearance → Customize → Knowledge Base.
 *
 * @package DigiStore
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'customize_register', function( $wp_customize ) {
	if ( ! function_exists( 'digistore_add' ) ) {
		return;
	}

	$add = function( $id, $section, $label, $type = 'checkbox', $default = true, $extra = array() ) use ( $wp_customize ) {
		$sanitize = 'checkbox' === $type ? 'digistore_sanitize_checkbox' : ( 'number' === $type ? 'absint' : 'sanitize_text_field' );
		digistore_add( $wp_customize, $id, $section, $label, $type, $default, $sanitize, $extra );
	};

	/* Layout */
	$add( 'digistore_kb_layout', 's_pf_docs_layout', __( 'Layout (sidebar-right, sidebar-left, full)', 'digistore' ), 'text', 'sidebar-right' );
	$add( 'digistore_kb_sp_show', 's_pf_docs_layout', __( 'Show docs on Single Product page', 'digistore' ) );
	$add( 'digistore_kb_sp_buttons', 's_pf_docs_layout', __( 'Show documentation buttons in buy box', 'digistore' ) );
	$add( 'digistore_kb_sp_locked', 's_pf_docs_layout', __( 'Show restricted-guides teaser', 'digistore' ) );
	$add( 'digistore_kb_shop_link', 's_pf_docs_layout', __( 'Show Docs link on shop product cards', 'digistore' ) );
	$add( 'digistore_kb_checkout_help', 's_pf_docs_layout', __( 'Show contextual help at checkout', 'digistore' ) );
	$add( 'digistore_kb_show_sidebar', 's_pf_docs_layout', __( 'Show sidebar', 'digistore' ) );
	$add( 'digistore_kb_show_toc', 's_pf_docs_layout', __( 'Show table of contents', 'digistore' ) );
	$add( 'digistore_kb_show_related', 's_pf_docs_layout', __( 'Show related articles', 'digistore' ) );
	$add( 'digistore_kb_show_feedback', 's_pf_docs_layout', __( 'Show feedback controls', 'digistore' ) );
	$add( 'digistore_kb_show_breadcrumbs', 's_pf_docs_layout', __( 'Show breadcrumbs', 'digistore' ) );
	$add( 'digistore_kb_show_prevnext', 's_pf_docs_layout', __( 'Show previous / next article', 'digistore' ) );
	$add( 'digistore_kb_show_backtop', 's_pf_docs_layout', __( 'Show back-to-top button', 'digistore' ) );
	$add( 'digistore_kb_show_products', 's_pf_docs_layout', __( 'Show related products', 'digistore' ) );
	$add( 'digistore_kb_sticky_nav', 's_pf_docs_layout', __( 'Sticky sidebar / TOC navigation', 'digistore' ) );

	/* Search */
	$add( 'digistore_kb_search_ph', 's_pf_docs_search', __( 'Search placeholder', 'digistore' ), 'text', __( 'Search documentation…', 'digistore' ) );
	$add( 'digistore_kb_search_filters', 's_pf_docs_search', __( 'Show category / type filters on results page', 'digistore' ) );

	/* Style */
	$wp_customize->add_setting( 'digistore_kb_accent', array( 'default' => '#6C63F1', 'sanitize_callback' => 'sanitize_hex_color' ) );
	$wp_customize->add_control( new WP_Customize_Color_Control( $wp_customize, 'digistore_kb_accent', array( 'label' => __( 'Accent color', 'digistore' ), 'section' => 's_pf_docs_style' ) ) );
	$add( 'digistore_kb_radius', 's_pf_docs_style', __( 'Card radius (px)', 'digistore' ), 'number', 12 );
	$add( 'digistore_kb_shadow', 's_pf_docs_style', __( 'Card shadow (none, sm, md)', 'digistore' ), 'text', 'sm' );

	/* Article */
	$add( 'digistore_kb_copy_code', 's_pf_docs_article', __( 'Copy-code buttons on code blocks', 'digistore' ) );
	$add( 'digistore_kb_show_meta', 's_pf_docs_article', __( 'Show version / updated / reading-time meta', 'digistore' ) );
	$add( 'digistore_kb_show_attachments', 's_pf_docs_article', __( 'Show attachments / downloads', 'digistore' ) );
	$add( 'digistore_kb_show_video', 's_pf_docs_article', __( 'Show video / tutorial embed', 'digistore' ) );
} );

/* Output CSS variables. */
add_action( 'wp_head', function() {
	if ( ! dkb_is_kb_page() ) {
		return;
	}
	$accent = get_theme_mod( 'digistore_kb_accent', '#6C63F1' );
	$radius = absint( get_theme_mod( 'digistore_kb_radius', 12 ) );
	$layout = get_theme_mod( 'digistore_kb_layout', 'sidebar-right' );
	$shadow = get_theme_mod( 'digistore_kb_shadow', 'sm' );
	$shadows = array( 'none' => 'none', 'sm' => '0 4px 14px rgba(15,18,34,.06)', 'md' => '0 14px 32px rgba(15,18,34,.10)' );
	$shadow_css = isset( $shadows[ $shadow ] ) ? $shadows[ $shadow ] : $shadows['sm'];
	echo '<style>:root{--dkb-accent:' . esc_html( $accent ) . ';--dkb-radius:' . esc_html( $radius ) . 'px}</style>' . "\n";
	echo '<style>.dkb-cat-card,.dkb-card,.dkb-article{box-shadow:' . esc_html( $shadow_css ) . '}</style>' . "\n";
	echo '<!-- dkb-layout:' . esc_html( $layout ) . ' -->' . "\n";
}, 6 );

function dkb_layout() {
	$l = get_theme_mod( 'digistore_kb_layout', 'sidebar-right' );
	return in_array( $l, array( 'sidebar-right', 'sidebar-left', 'full' ), true ) ? $l : 'sidebar-right';
}
