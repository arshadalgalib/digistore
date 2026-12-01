# DigiStore Installation and Migration

## Before installation

1. Back up the WordPress database and `wp-content` directory.
2. Put the site in maintenance mode if it is publicly served.
3. Ensure WooCommerce is compatible with the target WordPress/PHP versions.
4. Export or screenshot customizer settings before a theme replacement.

## Installation

1. Upload `digistore-1.8.6.zip` under **Appearance > Themes > Add New > Upload Theme**.
2. Activate **DigiStore**.
3. Activate WooCommerce if not already active.
4. Open **Appearance > Customize** and restore branding, home sections, and WooCommerce copy.

## Required page configuration

Configure the standard WooCommerce pages:

- Shop
- Cart
- Checkout
- My Account
- Terms and Conditions
- Privacy Policy

DigiStore supports either classic WooCommerce Cart/Checkout pages or Cart/Checkout Blocks. Do not duplicate the shortcode and block in the same page.

## WooCommerce setup

1. Configure store address and currency.
2. Set the desired BDT or another store currency.
3. Configure tax, shipping, and payment methods through WooCommerce, not theme hardcoding.
4. Enable downloadable/virtual products only for products that should omit shipping.
5. Test one real or sandbox order in both classic and block modes before launch.

## HPOS

1. Under **WooCommerce > Settings > Advanced > Features**, choose the desired order data storage mode.
2. Run WooCommerce's data synchronization and verify order lookup tables.
3. Test account order history and refund/support ownership after migration.
4. Keep a database backup until a complete order cycle has passed.

## Cache and performance

Clear WordPress page-cache, object-cache, CDN, and browser caches after activation. Re-save permalinks if product or shop URLs change.

## Rollback

1. Switch to a previously activated theme.
2. Restore the WordPress database and `wp-content` backup.
3. Deactivate DigiStore custom modules if a rollback is used for data-debugging only.
4. Do not delete WooCommerce custom tables or DigiStore module tables unless the backup and migration plan explicitly requires it.
