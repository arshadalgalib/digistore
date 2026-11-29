# DigiStore Price Sync Report

## Authoritative behavior

WooCommerce remains authoritative for regular price, sale price, scheduled sales, effective price, and variations.

Compatibility metadata:

- `_product_price`: effective/current WooCommerce price for supported simple or standalone products.
- `_product_old_price`: regular price only during a valid active sale.
- Variable products: both compatibility fields are cleared so templates and integrations use WooCommerce variation APIs instead.

## Single writer

`digistore_sync_wc_price_mirrors()` is the only active `_product_price`/`_product_old_price` writer. The previous duplicate `digistore_sync_mirrors_from_wc()` function and its hook were removed.
