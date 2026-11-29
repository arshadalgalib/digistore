# DigiStore Release Blocker Fix Report

## 1.8.4

### ZIP packaging
- Root issue: Windows ZIP entry separators were retained by `Compress-Archive`.
- Fix: ZIP entries are created with explicit `/` separators in the 1.8.4 packaging process.
- Structure: `digistore/style.css`, `digistore/functions.php`, `digistore/inc/`, `digistore/assets/`, `digistore/template-parts/`, and `digistore/woocommerce/`.

### Canonical version
- Root issue: release date, manual editor, download manager, and health/KB hooks competed for `_product_version`.
- Fix: `_dsd_versions` is authoritative only while valid releases exist; the highest valid semantic release is selected with `version_compare()`. If releases are removed, the last manual/current value is preserved rather than deleted.
- Omitted `dsp[product_version]` submissions are ignored; explicit empty input clears manual mode only.

### Price mirrors
- `_product_price` and `_product_old_price` now have one writer: `digistore_sync_wc_price_mirrors()`.
- The duplicate `digistore_sync_mirrors_from_wc()` writer was removed.
- Variable products do not use parent compatibility mirrors.

### Release notifications
- `digistore_product_release_published()` combines eligible owners and wishlist subscribers and dispatches one `download` notification.
- `_dsp_release_notified_versions` provides a stable idempotency key.
- `dsh_version_watch()` and compatibility release listeners no longer deliver independent customer notifications.

### Remaining limitations
- Live authenticated WordPress, REST import, WooCommerce editor, SMTP, and third-party extension testing require staging credentials and extension availability.
