# DigiStore Customer & Digital Product Management Platform

Five interconnected systems sharing the same customer / product / order data.
All frontend output follows the DigiStore design system; all writes use
nonces, capability checks, ownership verification and server-side validation.

## 1. Customer Notification Center (`inc/notify/`)

- `{prefix}dsn_notes`: customer, type, title, message, object, action URL,
  read state, timestamps. Preferences in `digistore_ntf_prefs` user meta.
  Schema self-heals on `init` (explicit column check + `ALTER`, so upgrades
  never silently break inserts).
- Header bell with unread badge + dropdown preview (`dsn_bell()`), full
  center at My Account → Notifications (filter, pagination, read-all,
  dismiss, per-type + email preferences), AJAX everywhere, relative
  timestamps, lightweight badge polling (transient-cached).
- Real events: order completed, staff ticket reply, refund processed,
  product version change, new download files, wishlist price-drop / restock /
  new-version, password change (forced security note).
- Important types email the customer when the email preference is on.

## 2. Product Health & Status (`inc/health.php` + product editor)

- Per-product fields in the product editor (Product health & status box):
  version (canonical `_product_version`), last updated, compatibility, known
  issues, support status, WP min/tested, PHP min/tested, WooCommerce and
  Elementor compatibility, changelog URL, support expiry, security and
  development status.
- Frontend section `template-parts/product/health.php`, wired into the
  customizable single-product block order (`health`), per-product
  show/hide override, Customizer title / visible fields / labels.
- Admin product list columns (version, health); version changes notify all
  owners (`dsh_version_changed`).

## 3. Support Automation (`inc/support/automation.php`)

- New `{prefix}dsp_meta` table (schema 1.1.0, non-destructive `dbDelta`).
- Technical tickets auto-capture: WordPress / PHP / WooCommerce versions
  (server-side), product version, verified order + order item + license key
  (ownership-checked, never another customer's), plus an optional customer
  environment textarea on the create form. Shown to staff in the ticket view.
- Saved replies (9 defaults, customizable): staff create / edit / delete /
  categorize from the support admin, insert into replies with one click;
  variables `{{customer_name}} {{ticket_id}} {{product_name}}
  {{product_version}} {{order_number}} {{license_key}}` replaced server-side.
  License keys render only for staff or the ticket owner.

## 4. Secure Digital Downloads (`inc/downloads/`)

- Product editor Download Versions box: repeatable versions with release
  notes and media-library file picker. Files are served only through signed
  expiring links (`dsd=file&att&product&v&exp&sig`, HMAC + 6h expiry).
- Every download validates signature, expiry, login, file-in-version
  membership and Customer → Order → Item → Product ownership, enforces an
  optional per-product download limit plus rate limiting, writes `{prefix}dsd_log`
  (customer, product, version, file, order, IP, agent) and streams the file
  with `noindex` headers. Direct attachment URLs are never exposed.
- My Account → Downloads is now a Downloads Center: latest version, last
  downloaded version, update-available badges, per-file signed buttons,
  previous versions, docs/changelog links and per-product history.
- New file versions notify owners and wishlist watchers (`dsd_version_added`).

## 5. Advanced Wishlist (`inc/wishlist/`)

- Collections/folders (create, rename, delete with fallback to default,
  move items), public sharing via unguessable token links (`?dsw_share=`),
  3-way compare tray, price-drop / restock / new-version alerts through the
  Notification Center, daily cron, header wishlist icon with count.
- The legacy flat list + guest localStorage flow is preserved: the flat meta
  stays the aggregate, guests merge on login, existing cards and buttons
  keep working. Panel cards are enriched (sale / drop % / stock / version /
  rating badges, move-to-cart, move-to-collection).

## Settings

Appearance → Customize → DigiStore Theme Options → Customer Platform:
bell, dropdown size, poll interval, wishlist icon/sharing/drop threshold,
download limits, health section title/fields/labels. Refund settings stay
under Refund Requests; checkout fields under WooCommerce → Checkout Fields.

## Admin custom notifications (`inc/notify/broadcast*.php`)

Staff management page **Notifications** (capability `manage_woocommerce`,
filter `dsn_admin_capability`): compose with type, title, message
(`{{customer_name}} {{product_name}} {{product_version}} {{order_number}}
{{ticket_id}} {{site_name}}` resolved per recipient from their own data),
icon, CTA + URL, related object, priority, expiry, per-notification email
toggle, live preview, recipient counter, customer search, test send,
duplicate, schedule (cron), background batched dispatch (200/batch) and
delete. Targeting: all / selected / role / product owners / purchasers /
order status / license holders / plan, capped at 2000 recipients.
Delivery rows are plain `dsn_notes` rows (`broadcast_id` link) so they flow
through the same bell, center, prefs and email pipeline. Analytics
(recipients → sent/delivered → read/unread → email ok/failed) derive from
those rows plus dispatch counters; per-recipient state is searchable and
filterable. Test sends use `broadcast_id = 0` and never pollute analytics.

## Extension points

- `dsn_notify()`, `dsn_types`, `dsn_created`, `dsh_version_changed`,
  `dsh_product_owners`, `dsa_replace_vars`, `dsd_version_added`,
  `dsd_owned_products`, `dsd_url_expiry`, `dsd_downloaded`, `dsw_cols`,
  `dsn_enabled`, `dsh_enabled`, `dsd_enabled`, `dsw_enabled`.
