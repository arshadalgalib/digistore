# DigiStore Contact Email Handling Fix Report

## Version

DigiStore 1.8.2

## Root-cause fixes

### Prefill

- `digistore_contact_prefill()` now prefers a valid WooCommerce `billing_email`.
- The WordPress account email is used only as a public-address fallback.
- `.local`, `.localhost`, `.test`, `.invalid`, and `localhost` addresses are excluded from automatic prefill.
- If no suitable address exists, the email field remains empty.
- The email field remains an editable `type="email"` input with `id="email"` and `name="email"`.
- Automatic prefill can be disabled with the `digistore_contact_email_prefill_enabled` filter.

### Submission

- The server now sanitizes only `$_POST['email']`.
- The logged-in WordPress account email and WooCommerce billing email no longer overwrite the submitted contact email.
- The submitted email is used for:
  - Contact Inbox database persistence;
  - support-ticket `guest_email`;
  - support-ticket reply/status notifications;
  - administrator notification `Reply-To`;
  - the frontend success response;
  - administrator reply `To`.

## Static inspection

The theme-wide search found no remaining contact-submission assignment that replaces `$email` with `user_email` or `billing_email`. The only account-email usage left for support notifications is a fallback for tickets that do not contain a valid submitted guest email.

## Test matrix

| Test | Result | Evidence |
|---|---|---|
| A: Logged-out visitor | Pass | Live guest submission stored and returned reference `MSG-F3EFSIXSCE` with the entered address |
| B: Logged-in unchanged email | Not live-tested | Requires an authenticated local WordPress account |
| C: Logged-in changed email | Source pass; live session blocked | Backend overwrite removed; all downstream storage and routing use submitted `$email` |
| D: Logged-in different valid email | Source pass; live session blocked | Support-ticket, inbox, notification, and reply paths use submitted `$email` |
| E: Invalid email | Live pass | Browser submission with `not-an-email` displayed “Enter a valid email address”; no success state was rendered |
| F: Prefill behavior | Live/pass + source pass | Guest contact page loaded with an empty email field; public/reserved-domain filtering is implemented |
| G: Regression | Partial/static pass | PHP and JavaScript syntax passed; anti-spam and support code preserved |

## Validation

- PHP: 142 theme PHP files, zero syntax failures.
- JavaScript: 21 theme JS files, zero syntax failures.
- Live contact page: HTTP 200 and form rendered.
- Live guest submission: success returned and entered sender email remained authoritative.

## Remaining manual checks

- Authenticated WordPress session tests C and D.
- Ticket notifications for a logged-in contact with a changed email.
- Authenticated Contact Inbox reply.
- SMTP/provider-specific email delivery.
