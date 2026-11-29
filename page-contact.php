<?php
/**
 * Template Name: Contact Page
 *
 * Fully dynamic Contact page: every section, string, color and layout
 * option lives in Appearance > Customize > DigiStore Theme Options >
 * Contact Page * (see inc/contact.php).
 *
 * Section order/visibility come from the "Layout & Order" section.
 *
 * @package DigiStore
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$tokens = function_exists( 'digistore_contact_section_order' )
	? digistore_contact_section_order()
	: array( 'hero', 'form', 'map', 'faq', 'cta' );

$visible = function_exists( 'digistore_contact_get' )
	? array(
		'hero' => digistore_contact_get( 'show_hero' ),
		'form' => digistore_contact_get( 'show_form' ),
		'map'  => digistore_contact_get( 'show_map' ),
		'faq'  => digistore_contact_get( 'show_faq' ),
		'cta'  => digistore_contact_get( 'show_cta' ),
	)
	: array();

get_header();
?>

<div id="primary" class="cpage">
	<?php
	foreach ( $tokens as $token ) {
		$token = sanitize_key( $token );
		if ( ! in_array( $token, array( 'hero', 'form', 'map', 'faq', 'cta' ), true ) ) {
			continue;
		}
		if ( $visible && empty( $visible[ $token ] ) ) {
			continue;
		}
		get_template_part( 'template-parts/contact/' . $token );
	}
	?>
</div>

<?php
get_footer();
