# DigiStore Changelog

## 1.8.4

- Replaced date-based canonical version selection with semantic version comparison.
- Preserved manual `_product_version` when no DigiStore releases exist.
- Prevented omitted Product Page Options version fields from deleting existing metadata.
- Consolidated WooCommerce compatibility price mirrors into one service.
- Removed variable and stale parent price mirroring in favor of WooCommerce variation price APIs.
- Added one idempotent release notification lifecycle for owners and wishlist subscribers.
- Removed independent release notifications from Downloads, Health, and Wishlist listeners.
- Made the product metadata registry operational and documented metadata write ownership.
- Rebuilt the final ZIP with forward-slash archive paths and the `digistore` theme root.

## 1.8.3

- Added a centralized product metadata registry and synchronization module.
- Added WooCommerce price-mirror synchronization for admin, REST, import, and product-update hooks.
- Made `_product_version` canonical and synchronized DigiStore release history with it.
- Fixed Knowledge Base version-change detection to use the saved canonical version.
- Added product readiness warnings to the classic product editor.
- Added live WooCommerce price, stock, SKU, variation, and download readiness checks.
- Removed fabricated Product Schema fallback price, rating, sales, SKU, image, and stock values.
- Removed remaining product-page fallback 49/79/4.8/1240 values where WooCommerce or legacy metadata is absent.
- Preserved existing metadata keys and standalone legacy product support.

## 1.8.2

- Fixed logged-in contact email prefill to prefer a valid WooCommerce billing email.
- Added filtering of internal development domains and an `digistore_contact_email_prefill_enabled` filter.
- Removed the backend account-email overwrite that replaced manually entered contact form emails.
- Ensured submitted contact emails remain authoritative in Contact Inbox records and support tickets.
- Updated support-ticket reply/status notifications to prefer the ticket's submitted guest email.
- Ensured administrator replies are sent to the original submitted sender address.

## 1.8.1

- Added a persistent `digistore_contact_messages` table with `dbDelta()` migration support.
- Added a dedicated WordPress admin **Contact Messages** inbox under the Support Desk.
- Stored every valid contact submission independently of support-ticket creation and email delivery.
- Added duplicate-submission protection, search, filters, pagination, status management, bulk actions, internal notes, and admin replies.
- Added mail-status tracking for sent and failed notifications.
- Changed mail failures to preserve the saved submission and return a successful saved state instead of a database failure.
- Preserved existing support-ticket routing and the contact-page frontend design.

## 1.8.0

- Bumped the theme version and WordPress compatibility metadata.
- Added explicit WooCommerce block support declarations for modern Cart and Checkout Blocks.
- Added responsive DigiStore styling for WooCommerce Cart and Checkout Blocks.
- Corrected the checkout-summary AJAX empty-cart error path.
- Added the WooCommerce 11.3.0 cart-template version header.
- Updated theme documentation and stable package metadata.
- Preserved the existing classic WooCommerce cart, checkout, and thank-you overrides.
- Preserved HPOS-compatible order queries and all existing custom modules.

