# DigiStore Refund Request Center

Server-side, WooCommerce-native refund workflow implemented in the theme so it
follows the existing account, product, order, admin and support-desk
integrations. No custom payment engine: all money movement goes through
`wc_create_refund()`, so the payment gateway and order records stay in sync.

## Architecture

- `{prefix}dsr_requests` is the refund request envelope, linked to customer,
  order, order item, product, variation, paid/requested/approved/refunded
  amounts, WooCommerce refund ID, reason, status and support ticket.
- `{prefix}dsr_audit` is the append-only history (actor, action, timestamp,
  old/new status, amount, note). Internal notes use `action=internal_note`
  and are never shown to customers.
- `{prefix}dsr_attachments` stores private-file metadata. Files live under
  `uploads/digistore-refunds` with randomized names, `0600` permissions, a
  deny-all `.htaccess`, extension/MIME/size checks and nonce-protected
  downloads (`dsr_download`).
- Request numbers are immutable (`DSR-000001` style, filterable).

Tables are created with `dbDelta` on `init` when `DSR_DB_OPTION` differs from
`DSR_VERSION`.

## Customer flow

1. **My Account → Refund Requests** lists the customer's requests (searchable,
   filterable by status, paginated).
2. **New Refund Request** shows only the customer's own eligible order items
   with order date, product, quantity and paid amount. Ineligible items are
   shown disabled with the exact reason (status, refund window, category,
   type, download, quota, already refunded).
3. The request form takes the order item, reason, amount (capped at the live
   refundable balance), description and optional files. Browser IDs and
   amounts are never trusted: `dsr_check_eligibility()` re-loads the order,
   verifies ownership and re-evaluates every rule server-side.
4. The detail page shows number, order, product, requested/approved/refunded
   amounts, status, reason, description, staff response, attachments, related
   ticket, refund info and the timeline. Eligible pending requests can be
   cancelled; a support ticket can be opened from the request.

Statuses: `pending → under_review → info_requested → approved →
partially_refunded / refunded`, plus `rejected` and `cancelled`.

## Staff flow (Refunds admin page)

Search by request/order, filter by status, date, customer and product; open
the full detail; approve a full or partial amount (server-side max check
against the live order); confirm and **process the WooCommerce refund**
(`dsr_process_refund()`); reject with a reason; cancel; reopen; internal
notes; customer responses; convert to a support ticket; full audit history.
Processing is idempotent: a request with a `wc_refund_id` or a money state
never processes twice, and refunds created directly on the order are synced
back via `woocommerce_order_refunded`.

## Entry points

- Account orders table and the native view-order actions expose
  **Request a Refund** for eligible items.
- Single product pages show **Request a Refund** only when the logged-in
  customer owns the product through an eligible order/item.
- The WooCommerce order edit screen has a DigiStore Refunds meta box (HPOS
  compatible) linking requests and tickets.

## Refund ↔ ticket ↔ order ↔ product

`ticket_id` on the request links both directions. Staff can convert a request
into a ticket (`billing` category, order/product attached); customers can open
a ticket from the request; requests created from a ticket preserve
`ticket_id`. Optional **support approval** setting blocks refund processing
until a ticket is linked.

## Settings

**Appearance → Customize → DigiStore Theme Options → Refund Requests**:
window days, eligible statuses, min/max amounts, product types, excluded
categories, download policy, per-order/per-item quotas, re-request policy,
partial refunds, customer cancel, ticket requirement, reasons, required
fields, attachment limits, policy text, button labels, product-page button,
status labels and per-event notification toggles.

## Notifications

`wp_mail()` messages (request ID, order, product, status, amounts, staff
message) for: submitted (customer + staff), under review, info requested,
approved, partial approved, refunded, rejected, cancelled and staff replies.

## Security

Nonces on every write, `dsr_is_staff()` capability checks, ownership
verification, WooCommerce order/item validation, sanitization/escaping,
private attachment storage, double-submit guards and a two-nonce confirm for
the money-moving admin action.

## Developer extension points

- `dsr_enabled`, `dsr_statuses`, `dsr_reasons`, `dsr_terminal_statuses`
- `dsr_setting_*`, `dsr_eligible_statuses`
- `dsr_item_paid_amount`, `dsr_item_max_refundable`, `dsr_customer_downloaded`
- `dsr_wc_refund_args`, `dsr_wc_refund_reason`, `dsr_restock_items`
- `dsr_request_created`, `dsr_status_changed`, `dsr_request_approved`,
  `dsr_refund_processed`, `dsr_ticket_created`, `dsr_notified`
- `dsr_admin_capability`, `dsr_attach_max_bytes`, `dsr_attach_allowed_ext`
