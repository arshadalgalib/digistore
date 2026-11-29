# DigiStore Product Management Audit

## Existing fields and sources

| Domain | Authoritative source | Legacy or presentation key |
|---|---|---|
| Name, description, short description | WooCommerce/WordPress product object | None |
| Price, sale, schedule, tax, SKU, inventory, shipping | WooCommerce product object | `_product_price`, `_product_old_price` compatibility mirrors only |
| Attributes, variations, images, gallery | WooCommerce product/attachment APIs | None |
| Categories/tags | WooCommerce taxonomies | None |
| Badges, add-on, links, author, sections | DigiStore presentation metadata | `_dsp_*` |
| Health and compatibility | DigiStore health metadata | `_dsp_health_*`, `_product_version` |
| Versioned releases | `_dsd_versions` | `_product_version` synchronized summary |
| Legacy standalone marketing | DigiStore legacy metadata | `_product_price`, `_product_old_price`, `_product_rating`, `_product_sales` |

## Save handlers audited

- `digistore_save_product_meta()` — legacy standalone fields and `_product_files_included`.
- `digistore_ppo_save()` — `_dsp_*`, `_dsp_sec_*`, health values, canonical `_product_version`, repeaters.
- `digistore_sync_mirrors_from_wc()` and `digistore_sync_wc_price_mirrors()` — read-only compatibility mirrors.
- `dsd_save` — `_dsd_versions` and release notifications.
- `dsh_version_watch()` — canonical version notifications.
- `dkb_watch_canonical_product_version()` — Knowledge Base freshness review.

## Resolved architectural risks

- Knowledge Base version watcher no longer relies on raw `_product_version` POST data.
- Canonical `_product_version` is synchronized from `_dsd_versions` when release management adds a release.
- WooCommerce updates now refresh compatibility price mirrors through admin and REST/update hooks.
- Product Schema no longer fabricates price, rating, review count, sales, SKU, image, or stock.
- SEO plugins with Product structured data can disable DigiStore duplicate Product JSON-LD.
- Optional social-proof overrides remain presentation-only and live WooCommerce values are the defaults.

## Remaining manual limitations

- WooCommerce Blocks editor support is not a theme-native React extension; the classic Product Data panel and REST/CRUD synchronization remain supported.
- Third-party product editor, bundle, subscription, and booking extensions require extension-specific staging tests.
- Live payment, SMTP, and third-party import behavior cannot be claimed without configured integrations.
