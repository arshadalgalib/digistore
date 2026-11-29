# DigiStore Product Data Mapping

## WooCommerce source of truth

WooCommerce owns product name, content, short description, type, regular/sale prices and schedules, currency, tax, SKU, stock, backorders, shipping, downloads, attributes, variations, categories, tags, linked products, media, reviews, and sales statistics.

Theme code must read these values through `WC_Product` and WooCommerce formatting functions.

## DigiStore-only metadata

- `_dsp_badge1_text`, `_dsp_badge2_text`: badges.
- `_dsp_deal_ends`, `_dsp_deal_text`: presentation countdown.
- `_dsp_addon_*`: support add-on.
- `_dsp_highlights`, `_dsp_features`, `_dsp_specs`, `_dsp_changelog`, `_dsp_faq`: repeaters.
- `_dsp_sec_*`: per-product section visibility.
- `_dsp_demo_url`, `_dsp_docs_url`, `_dsp_support_url`, `_dsp_author_profile`, `_dsp_quote_url`: links.
- `_dsp_author_*`, `_dsp_quote_*`: author and sidebar presentation.
- `_dsp_health_*`: health and compatibility.
- `_product_version`: canonical product version.
- `_dsd_versions`: authoritative DigiStore versioned release history.
- `_product_files_included`: informational legacy specs metadata.

## Compatibility mirrors

- `_product_price`: effective compatibility mirror only.
- `_product_old_price`: regular compatibility mirror only.
- `_product_rating`, `_product_sales`: legacy standalone values only.

These mirrors must never override WooCommerce commerce data.

## Canonical version relationship

When `_dsd_versions` contains valid releases and release management is used, the latest valid release synchronizes `_product_version`. Health and frontend consumers read `_product_version`. Without versioned releases, the manually maintained `_product_version` remains supported.
