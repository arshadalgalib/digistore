# DigiStore Support Ticket System

DigiStore 1.7 includes a server-side, WooCommerce-aware support desk. It is
implemented in the theme so it follows the existing account, product, contact,
admin and WhatsHub integrations.

## Architecture

- `support_ticket` is the searchable ticket envelope (private WordPress post).
- `{prefix}digistore_ticket_messages` stores the normalized conversation.
- `{prefix}digistore_ticket_attachments` stores private-file metadata and
  authorization relationships.
- `{prefix}digistore_ticket_events` stores status, assignment, priority and
  lifecycle history.
- Ticket numbers are immutable and generated in the format configured under
  **Appearance → Customize → DigiStore Theme Options → Support / Ticket
  System** (default `DS-0001`).
- Attachments are stored under a randomized private root outside the media URL
  namespace. New installations prefer a path above the WordPress document root;
  existing installations retain their old root for migration safety. Override
  it with `DIGISTORE_TICKET_STORAGE_DIR` or the
  `digistore_ticket_storage_root` filter and configure server-level deny rules.
  Uploads fail closed when the resolved root is inside `ABSPATH`; the explicit
  `DIGISTORE_TICKET_ALLOW_DOCUMENT_ROOT_STORAGE` constant or
  `digistore_ticket_allow_document_root_storage` filter is an intentional
  compatibility override for a verified server configuration. Files use
  randomized names, `0600` permissions, server-side extension/MIME/size checks,
  cumulative quotas, advisory quota locks, and nonce-protected downloads.

Tables are created with `dbDelta` on theme activation/bootstrap. The normalized
message and attachment schemas include ticket/visibility and ticket/message
indexes for high-volume reads. Existing
`support_ticket` posts and `_ticket_replies` are migrated lazily when a ticket
is opened. Legacy rows with an explicit public/customer author remain public;
unknown or staff-authored legacy rows are quarantined as internal unless a
site integration opts into another policy with
`digistore_ticket_legacy_reply_visibility`. Migration is locked and
idempotent; parentless or failed legacy attachments are not marked migrated,
and successfully copied media is removed from the public library after
checksum-verified private storage succeeds. The old metadata remains readable
for rollback safety.

## Customer flow

1. **My Account → Support Tickets** lists only tickets owned by the current
   WordPress customer. The list is searchable and filterable by status and
   priority, and supports pagination.
2. The composer accepts a category, priority, authorized order, purchased
   product, message and private files. Order/product ownership is checked on
   the server; browser IDs are never trusted.
3. Replies update the normalized message table. Customer messages are public;
   staff notes use `visibility=internal` and are filtered out of every customer
   response.
4. Customers can close/reopen only when the corresponding Customizer setting
   permits it. Ticket links use the account route and never expose another
   customer's ticket.

## Entry points

- Product pages show **Need help with this product?**. Logged-in users open the
  account composer with the product selected; guests are routed to Contact
  with the product context.
- WooCommerce order details and the custom account order table expose
  **Create Support Ticket** and **View Support Tickets**.
- The WooCommerce order edit screen exposes staff links to create a ticket with
  the order attached or inspect existing tickets.
- Contact categories configured as ticket-routed (default: Technical support,
  Order issue and Bug report) create tickets through the same backend. Ticket
  notifications are suppressed for contact-routed submissions to avoid a second
  notification; the secure guest link is returned in the success response.
  General inquiries continue to use normal contact email delivery.

## Administration

**Support → DigiStore Support** provides:

- total/open/awaiting-customer/in-progress/resolved and average first-response
  statistics;
- advanced search and filters for status, priority, category, customer, order,
  product and assignee;
- assignment, status, priority, public replies, internal notes, attachments,
  customer/order/product context, close/reopen, merge, delete and spam actions;
- complete conversation and event history.

All admin writes use `admin-post.php`, a ticket-specific nonce, server-side
capability checks and `wp_safe_redirect()`.

## Security notes

- Customer queries and object capabilities are restricted to the ticket owner.
- Merge operations require the same customer owner on both tickets by default;
  cross-customer merges require an explicit audited filter override.
- Guest links use a hashed, random, time-limited token (30 days by default),
  are revoked when a ticket closes, and send `no-store`, `no-referrer`, and
  `noindex` headers. Change the lifetime with
  `digistore_ticket_guest_token_max_age` or revoke access explicitly.
- Staff capabilities are separated: `digistore_view_all_tickets` permits
  cross-ticket public reads, `digistore_view_internal_messages` permits internal
  reads, `digistore_reply_tickets` permits public staff replies, and
  `digistore_manage_tickets` permits workflow management, internal notes,
  assignment, merge and deletion. Built-in staff roles receive all four; a
  least-privilege custom role should receive only the capabilities it needs.
  Each boundary is filterable for a site's support-role model.
- Attachment URLs are generated only after authorization and are streamed from
  the private storage directory. The download action checks both the nonce and
  ticket capability/ownership.
- Uploads reject executable/double-extension names, validate MIME and size,
  enforce per-ticket and per-customer storage quotas, and provide a
  `digistore_ticket_allow_unverified_upload` escape hatch only for controlled
  test environments. A site can add a malware scanner through
  `digistore_ticket_allowed_mime_types` and the storage/validation filters.
- Contact requests retain the existing honeypot, timestamp, math captcha and IP
  rate limiter. Authenticated contact submissions are bound to the logged-in
  account email for ticket identity and `Reply-To`; alternate addresses must
  be handled by a verified custom integration. Logged-in ticket creation has a
  separate user/IP rate limit.

## Notifications and WhatsApp

Notification toggles and ticket labels are configurable in the Support
Customizer section. Messages use `wp_mail()` (and therefore WooCommerce mail
filters/integrations), with filters for recipients, subject, body, text and
headers. Each ticket can expose a **Continue on WhatsApp** link containing only
the ticket reference and the configured short context message.

## Developer extension points

Useful filters/actions include:

- `digistore_ticket_enabled`
- `digistore_ticket_statuses` / `digistore_ticket_priorities`
- `digistore_ticket_created` / `digistore_ticket_replied`
- `digistore_ticket_status_changed` / `digistore_ticket_assigned`
- `digistore_ticket_notification_recipients`
- `digistore_ticket_notification_subject` / `digistore_ticket_notification_body`
- `digistore_ticket_allowed_mime_types`
- `digistore_ticket_ticket_storage_limit` / `digistore_ticket_customer_storage_limit`
- `digistore_ticket_ticket_file_limit` / `digistore_ticket_customer_file_limit`
- `digistore_ticket_storage_root` / `digistore_ticket_storage_roots` / `digistore_ticket_guest_token_max_age`
- `digistore_ticket_allow_document_root_storage` / `digistore_ticket_storage_directory_mode` / `digistore_ticket_legacy_max_file_size`
- `digistore_ticket_view_all_capabilities` / `digistore_ticket_reply_capabilities` / `digistore_ticket_internal_capabilities`
- `digistore_ticket_legacy_reply_visibility`
- `digistore_ticket_attachment_cleanup_failed` (connect to a retryable cleanup job)
- `check_auth=false`, `trusted_internal`, `include_private_path`,
  `digistore_ticket_allow_unverified_upload`, and cross-customer merge filters
  are trusted server-side extension points; never forward them from request
  data.
- `digistore_ticket_data` / `digistore_ticket_dashboard_data`
- `digistore_ticket_woocommerce_order_status_changed`

For high-volume installations, run the included migration once, monitor the
private storage disk, and use an object cache plus a cron/WooCommerce mail queue
for mail delivery. Never place the private attachment directory inside a public
static-file route.
