# DigiStore Release Notification Report

## Unified lifecycle

`digistore_product_release_published()`:

1. validates the normalized version;
2. ensures a published product;
3. synchronizes canonical `_product_version`;
4. combines purchaser and wishlist recipient IDs;
5. removes duplicate IDs;
6. sends one `download` notification per eligible customer;
7. records a stable `product_id:normalized-version` event key.

## Compatibility events

- `dsd_version_added` remains available for integrations.
- `dsh_version_changed` remains available for compatibility.
- Neither event independently sends customer notifications.

## Idempotency

Repeated save, autosave, or WooCommerce update operations do not dispatch duplicate lifecycle notifications for a recorded release key.
