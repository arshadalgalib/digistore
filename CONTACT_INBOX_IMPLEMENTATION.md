# DigiStore Contact Inbox Implementation

## Database

Version 1.8.1 creates `{$wpdb->prefix}digistore_contact_messages` with `dbDelta()`.

The table stores:

- a unique human-readable reference;
- a SHA-256 submission key for duplicate protection;
- sender, WooCommerce context, and original page URL;
- optional support ticket association;
- new/read/replied/archived status;
- pending/sent/failed mail status;
- consent timestamp and administrator notes.

The migration runs at `init` and when the theme is activated. Existing rows are preserved because `dbDelta()` adds columns and indexes without replacing existing records.

## Submission lifecycle

1. Existing nonce, honeypot, timing, CAPTCHA, validation, consent, rate, and WooCommerce ownership checks run.
2. A submission key is calculated from the signed-in user or guest, email, subject, order/product context, and message.
3. A database row is inserted before support-ticket routing or email delivery.
4. Duplicate submissions created within ten minutes return the existing reference instead of creating a second row.
5. If a support ticket is configured, it is created and its ID is associated with the contact record.
6. Email delivery status is stored as `sent` or `failed`.
7. Email failure still returns a saved success response and retains the inbox row.

## Admin inbox

The **Contact Messages** submenu appears below the existing Support Desk menu. Staff with `manage_woocommerce` or `manage_options` can:

- search references, names, email, subjects, and message content;
- filter by message status and mail status;
- paginate submissions;
- view full details;
- mark records read, replied, new, or archived;
- run bulk operations;
- delete records;
- save internal administrator notes;
- reply by email.

Action handlers use WordPress nonces and capability checks.

## Security

- AJAX submissions use the existing DigiStore contact nonce.
- Admin actions use `dscm_action` and staff capability checks.
- SQL uses prepared statements and `$wpdb` write helpers.
- Output uses WordPress escaping.
- Messages are text or textarea escaped when rendered.
- No raw IP address or browser fingerprint is stored.
