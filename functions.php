<?php
/**
 * DigiStore — Theme Functions and Definitions
 *
 * @package DigiStore
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Define theme constants
define( 'DIGISTORE_VERSION', '1.8.6' );
define( 'DIGISTORE_DIR', get_template_directory() );
define( 'DIGISTORE_URI', get_template_directory_uri() );

/**
 * Load modular theme features.
 */
require_once DIGISTORE_DIR . '/inc/ads.php';
require_once DIGISTORE_DIR . '/inc/setup.php';
require_once DIGISTORE_DIR . '/inc/menus.php';
require_once DIGISTORE_DIR . '/inc/whatsapp.php';
require_once DIGISTORE_DIR . '/inc/assets.php';
require_once DIGISTORE_DIR . '/inc/custom-post-types.php';
require_once DIGISTORE_DIR . '/inc/product-data.php';
require_once DIGISTORE_DIR . '/inc/kb/bootstrap.php';
// Support desk (tickets): fresh module. See inc/support/bootstrap.php.
require_once DIGISTORE_DIR . '/inc/support/bootstrap.php';
require_once DIGISTORE_DIR . '/inc/notify/bootstrap.php';
require_once DIGISTORE_DIR . '/inc/wishlist/bootstrap.php';
require_once DIGISTORE_DIR . '/inc/downloads/bootstrap.php';
require_once DIGISTORE_DIR . '/inc/health.php';
require_once DIGISTORE_DIR . '/inc/refund/bootstrap.php';
require_once DIGISTORE_DIR . '/inc/product-options.php';
require_once DIGISTORE_DIR . '/inc/account.php';
require_once DIGISTORE_DIR . '/inc/customizer-structure.php';
require_once DIGISTORE_DIR . '/inc/customizer.php';
require_once DIGISTORE_DIR . '/inc/contact.php';
require_once DIGISTORE_DIR . '/inc/contact-inbox.php';
require_once DIGISTORE_DIR . '/inc/widgets.php';
require_once DIGISTORE_DIR . '/inc/template-tags.php';
require_once DIGISTORE_DIR . '/inc/template-functions.php';
require_once DIGISTORE_DIR . '/inc/ajax-handlers.php';
require_once DIGISTORE_DIR . '/inc/shop.php';
require_once DIGISTORE_DIR . '/inc/woocommerce-bridge.php';
require_once DIGISTORE_DIR . '/inc/checkout-fields.php';
require_once DIGISTORE_DIR . '/inc/platform-settings.php';
require_once DIGISTORE_DIR . '/inc/sample-data.php';
