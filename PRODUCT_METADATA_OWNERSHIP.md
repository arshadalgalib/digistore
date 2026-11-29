# DigiStore Product Metadata Ownership

| Key | Owner | Save authority |
|---|---|---|
| `_product_version` | DigiStore canonical version service | `digistore_sync_canonical_product_version()` and explicit manual mode |
| `_product_price` | WooCommerce compatibility mirror | `digistore_sync_wc_price_mirrors()` |
| `_product_old_price` | WooCommerce compatibility mirror | `digistore_sync_wc_price_mirrors()` |
| `_dsd_versions` | DigiStore download release manager | Download Versions metabox |
| `_dsp_*` | DigiStore presentation | Product Page Options handler |
| `_dsp_health_*` | DigiStore health module | Product Page Options health fields |
| `_product_files_included` | DigiStore presentation | Product Page Options |
| `_product_rating`, `_product_sales` | Legacy standalone fallback | Legacy DigiStore product metabox only |

Read access remains distributed to templates. Only the listed owners write their domains.
