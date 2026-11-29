# DigiStore Product Management Implementation

## Central module

`inc/product-data.php` provides:

- the product metadata registry;
- WooCommerce compatibility mirror synchronization;
- REST/admin/update hook coverage;
- canonical release-version synchronization;
- product readiness warnings.

The module is loaded after the existing custom product modules and does not replace WooCommerce CRUD.

## Editor

The classic WooCommerce Product Data panel remains native. A DigiStore Product Page Options panel remains for presentation, health, visibility, links, repeaters, and canonical version.

A readiness summary warns about missing titles, descriptions, images, categories, prices, variations, downloadable files, virtual/downloadable settings, SKUs, external URLs, and invalid versions. It does not block drafts.

## Synchronization

- WooCommerce admin, REST, import, and update hooks refresh compatibility mirrors.
- `_dsd_versions` saves synchronize `_product_version`.
- Knowledge Base and product health watch the canonical `_product_version`.
- Product Schema reads actual WooCommerce product and review data only.
- SEO plugins can disable duplicate theme Product JSON-LD.

## Installation

Upload `digistore-1.8.4.zip` through **Appearance > Themes > Upload**. Existing `_dsp_*`, `_dsd_versions`, `_product_version`, and `_product_*` records remain unchanged. Clearing cache is recommended after activation.
