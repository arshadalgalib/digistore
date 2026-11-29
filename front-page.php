<?php
/**
 * The template for displaying the homepage
 *
 * @package DigiStore
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();

// Homepage Sections — each toggle lives in
// Appearance > Customize > DigiStore Theme Options > Homepage: Sections On / Off.
if ( get_theme_mod( 'digistore_sec_hero', true ) ) {
	get_template_part( 'template-parts/hero' );
}
if ( get_theme_mod( 'digistore_sec_marquee', true ) ) {
	get_template_part( 'template-parts/marquee' );
}
if ( get_theme_mod( 'digistore_sec_categories', true ) ) {
	get_template_part( 'template-parts/categories' );
}
if ( get_theme_mod( 'digistore_sec_products', true ) ) {
	get_template_part( 'template-parts/products-section' );
}
if ( get_theme_mod( 'digistore_sec_services', true ) ) {
	get_template_part( 'template-parts/services' );
}
if ( get_theme_mod( 'digistore_sec_process', true ) ) {
	get_template_part( 'template-parts/process' );
}
if ( get_theme_mod( 'digistore_sec_why', true ) ) {
	get_template_part( 'template-parts/why-us' );
}
if ( get_theme_mod( 'digistore_sec_pricing', true ) ) {
	get_template_part( 'template-parts/pricing' );
}
if ( get_theme_mod( 'digistore_sec_testimonials', true ) ) {
	get_template_part( 'template-parts/testimonials' );
}
if ( get_theme_mod( 'digistore_sec_faq', true ) ) {
	get_template_part( 'template-parts/faq' );
}
if ( get_theme_mod( 'digistore_sec_cta', true ) ) {
	get_template_part( 'template-parts/cta-newsletter' );
}

get_footer();
