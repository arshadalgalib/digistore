# DigiStore Changelog

## 1.8.6

- **Checkout**: Replaced the multi-step checkout with one continuous page showing customer details, native order review, coupons, and payment gateways together.
- **Logo Customizer**: Unified logo rendering across the header, mobile drawer, footer, and WordPress custom-logo output. Customizer image, desktop/mobile height, max width, and optional brand text now preview consistently; logos preserve aspect ratio, stay within configured bounds, and retain the Site Identity fallback.

## 1.8.5

- **Security & Attachments**: Hardened Support Desk and Refund file uploads with `wp_check_filetype_and_ext()`, double-extension rejection, 5-file cap, CSPRNG filenames, `chmod(0600)`, Apache 2.2 + 2.4 `.htaccess` protection, clean download output buffers, and sanitized `Content-Disposition` headers. Fixed DOM XSS in Knowledge Base (`kb.js`) and Wishlist (`wishlist.js`), protected private `_dsd_protected` attachments from REST/attachment pages, blocked administrator self-deletion in My Account (with post reassignment and full custom-table cleanup), and removed legacy non-WC credit card inputs from `template-parts/checkout/multi-step.php`.
- **Contact Form & Inbox**: Fixed `$wpdb->insert()` 22-column format mismatch in `digistore_contact_inbox_insert()`, dropped unique `submission_key` constraint (DB v1.0.1), added server-signed anti-spam timestamps (`_ts_srv`/`_ts_sig`), moved rate-limit consumption after validation, quoted `Reply-To` headers, removed DMARC-breaking `From:` header overrides, and removed double template interpolation in `contact.js`.
- **Knowledge Base**: Fixed WooCommerce `product_cat` hijack on `dkb_cat`, stopped stripping Gutenberg block CSS on KB pages, auto-flushed rewrite rules on KB init, guarded private KB articles across REST/search/feeds, fixed `dkb_side_nav()` cache key collisions, fixed MySQL 8 `GROUP BY` compatibility, unified `_dkb_products` lookup, deduplicated TOC IDs, fixed UTC timestamps and sitemap/SEO guards, and unified order documentation hooks.
- **Support Desk & Downloads**: Enforced `dsp_is_enabled()` and verified customer ownership of `order_id` and `product_id` on ticket creation; added `dsp_agent_reply_toolbar` hook; removed 60-order download cap; excluded fully refunded items; validated WooCommerce download permissions; fixed download metabox hidden `required` fields and row indexing.
- **WooCommerce Cart, Checkout, Thank You & Bridge**: Refactored multi-step checkout flow (`Info -> Review -> Payment`) keeping `#order_review` and `#payment` intact in the DOM with Select2 validation and shipping/customer hooks; updated `cart.php` (`@version 10.1.0`) and `thankyou.php` (`@version 8.1.0`) with ownership checks, `is_sold_individually()`, backorder limits, deduplicated cross-sells, and delegated cart JS; anchored support add-on pricing via immutable `digistore_base_price` and lowered `digistore_co_apply` priority to 15 with active-shipping guards.
- **Refunds & Wishlist**: Added gateway-aware `refund_payment` and full/proportional partial `line_items` in `wc_create_refund()`; replaced plain-text `wc_price()` HTML entity leaks with `dsr_plain_price()`; fixed order-actions hook and purchase ownership check on product pages; localized `dswData` with `DSW_NONCE`, fixed shared wishlist CSS/read-only cards/price-drop calculation (`$snap_before`), and verified `publish` status on `dsw_add()`.
- **Shop, Product Page, Quick View, Notifications, Health & Ads**: Fixed Shop Hero `_wc_average_rating` query with transient caching, `DECIMAL(12,2)` price/rating filters, `DISTINCT` variable product deduplication, active-sale filtering, taxonomy archive preservation, and full slider/input/chip DOM sync in `shop.js`. Wired Quick View modal to authoritative `digistore_ajax_quick_view`, wired homepage newsletter form to `digistore_subscribe`, fixed dynamic homepage `product_cat` filters and `data-cat` attributes, fixed single-image gallery zoom and Buy Now flag reset in `product.js`, removed fake review distribution fallback and duplicate `#rating` IDs, fixed entity-decoded currency symbols & price decimals across storefront and JS, fixed broadcast cron hook cancellation arguments and `wp_timezone()` scheduling, aligned notification UTC timestamps and release wishlist lookup, bounded `dsh_product_owners()` fallback and mapped `"ended"` support status, fixed shop ad slot via `digistore_after_shop_grid` while excluding Cart/Checkout/Account pages, eliminated all nested `<main>` tags, added responsive `.content-sidebar-wrap` layout, and removed invalid `wc-blocks` theme support.

- **Header Logo Customizer Controls**: Added dedicated Header Logo uploader (`digistore_header_logo`), desktop height (`20–80px`), mobile height (`18–60px`), max width (`80–360px`), custom fallback brand text, optional text-beside-logo toggle, live selective-refresh preview under **Appearance → Customize → DigiStore – Header & Navigation → Header**, responsive `.logo__img`/`.custom-logo` sizing across header/mobile drawer/footer, and Organization schema sync.
- **Comfort & Smoothness Polish**: Eliminated modal/drawer scrollbar layout shift (`scrollbar-gutter: stable` + dynamic `--ds-sbw` lock), added `overscroll-behavior: contain` across drawers/modals/rails, upgraded transitions to GPU-composited properties with spring easing and tactile press feedback (`touch-action: manipulation`), deepened muted text (`--text-3`) and footer contrast for WCAG-AA reading comfort with `tabular-nums` & balanced typography, added natural mobile swipe-to-close on Cart/Nav/Filter drawers, smooth announcement collapse, Quick View shimmer skeleton, dismissible hover-pausable stacked toasts (max 3), single `rAF`-throttled scroll handler, zero-jank CSS Grid Shop filter accordions, Hero searchbar & WooCommerce input focus halos, fixed duplicate loading spinner on product buttons, synced Testimonial carousel boundary states & FAQ resize heights, and added safe-area insets for notched mobile devices.
- **Footer Payment Image Upload**: Added Customizer Media Library uploader (`digistore_footer_payment_image`), configurable max height (`18–96px`), accessible alt text, and live selective-refresh preview under **Appearance → Customize → DigiStore – Footer → Payments & Extras**, plus proper `.pay-icons` spacing/styling.
- **UI/UX, Modals, Accessibility & Mobile Polish**: Made panel/drawer/modal opening mutually exclusive in `main.js` (so clicking "Add to cart" inside Quick View closes Quick View and opens Cart Drawer in front), unified Shop's mobile filter drawer (`[data-fdrawer]`) with backdrop click, `Escape`, focus trapping, and focus restoration, added `role="dialog"`/`aria-modal`/`aria-hidden` across drawers and modals, styled error/info/success toasts distinctly (red error alerts instead of green), eliminated the duplicate Knowledge Base back-to-top button collision, fixed Checkout Step 3 double-boxed `#order_review`, padded `.ds-summary-coupon`, balanced 3-column Review cards and mobile form-first checkout flow, prevented product card images from stalling at `opacity: 0` on Shop/Search/CSP environments, fixed WP Admin Bar sticky-header offsets (`32px`/`46px`/`0`), kept Quick View accessible on touch product cards, and enlarged Cart/Checkout/Wishlist touch targets to 40–44px.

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

