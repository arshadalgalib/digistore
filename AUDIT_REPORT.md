# DigiStore Source Audit Report

## Audit scope

All 141 PHP files and 21 JavaScript files in the theme were inspected. Validation was run with portable PHP 8.3 and Node.js, while runtime checks used the Local WordPress site `digishop.local`.

| Field | Description |
|---|---|
| Tested WordPress version | 7.1.5 |
| Tested PHP version | 8.2.29 runtime; 8.3 CLI syntax validation |
| Tested WooCommerce version | 11.3.1 |
| Template override status | Three overrides: classic cart, classic checkout form, and thank-you |
| HPOS status | Source compatibility implemented with `OrderUtil` and `wc_get_orders`; live HPOS configuration requires the WordPress admin |
| Classic checkout status | Supported by native WooCommerce hooks and template overrides |
| Blocks checkout status | Tested live; WooCommerce Cart and Checkout Blocks render correctly |
| Product-type support | Simple, variable, grouped, external, and downloadable products use WooCommerce APIs; live variable-product add-to-cart was tested |
| Payment integration results | Checkout rendering passed; no live payment/provider credentials were available |
| Known limitations | Third-party gateways, subscriptions, memberships, external fulfillment, and shipping carriers require provider-specific manual testing |
| Untested integrations | Stripe/PayPal and all third-party payment/shipping/plugins not installed or configured for live transactions |

## Validation findings

| File | Line | Issue | Severity | Root cause | Impact | Status |
|---|---:|---|---|---|---|---|
| `inc/setup.php` | 67 | WooCommerce support omitted explicit block/product-grid declarations | Medium | Theme used only the basic `woocommerce` support flag | Blocks and WooCommerce grid integrations lacked complete theme support metadata | Fixed |
| `inc/woocommerce-bridge.php` | 289 | Empty-cart checkout summary error did not return after JSON error | Medium | Execution continued after `wp_send_json_error()` | Defensive cart failure could still call cart methods | Fixed |
| `woocommerce/cart/cart.php` | 1 | Cart template override lacked a matching WooCommerce version header | Medium | Header was omitted | WooCommerce could not clearly identify template compatibility | Fixed |
| `style.css`, `readme.txt` | — | Theme metadata still described earlier compatibility/version values | Low | Release metadata was not synchronized | Installers and documentation could report stale versions | Fixed |
| `assets/css/woocommerce.css` | — | No dedicated block-layout guard styles | Medium | Classic WooCommerce styles did not cover Store API blocks | Cart/Checkout Blocks could inherit inconsistent spacing on narrow screens | Fixed |

No PHP syntax errors or JavaScript syntax errors were found.

## Security and architecture observations

- Customer AJAX handlers verify nonces and login state.
- Customer/account order data uses WooCommerce order APIs or HPOS-aware helpers.
- Database writes use `$wpdb->prepare()`, `$wpdb->insert()`, `$wpdb->update()`, or `$wpdb->delete()` with scoped tables.
- Refund, support, download, and notification handlers require the relevant login and nonce checks.
- Direct `$wpdb` use is limited to module schemas and reporting/health queries where WooCommerce APIs are insufficient.
- No known critical unsanitized SQL, unrestricted file download, or privilege escalation path was identified.

## Remaining manual checks

- Live checkout with a configured payment gateway.
- Failed, pending, on-hold, cancelled, refunded, and completed order presentation.
- HPOS enabled and disabled modes.
- Real downloadable and virtual product checkout.
- Third-party WooCommerce extensions and gateway webhooks.
- Production cache/CDN behavior.

## Contact Inbox update

The 1.8.1 contact subsystem uses the dedicated `wp_digistore_contact_messages` table, dbDelta migration, duplicate-submission protection, and an authenticated WordPress admin inbox. Every valid AJAX submission is inserted before optional support-ticket routing or email delivery. Email failures set `mail_status=failed` and do not discard the stored inquiry.
