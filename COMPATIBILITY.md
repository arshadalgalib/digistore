# DigiStore Compatibility Report

## Supported integrations

| Capability | Status |
|---|---|
| WordPress 6.0+ | Targeted; 7.1.5 live-tested |
| PHP 7.4+ | Syntax target met; live-tested on PHP 8.2.29 |
| WooCommerce 11.3.1 | Live-tested with the theme |
| WooCommerce HPOS | Implemented through `wc_get_orders()`, `wc_get_order()`, and storage-aware order lookup helpers |
| Classic Cart template | Source-compatible override retained |
| Classic Checkout template | Source-compatible override retained |
| Cart Blocks | Live-tested |
| Checkout Blocks | Live-tested |
| Simple products | WooCommerce-native APIs used |
| Variable products | Live add-to-cart tested |
| Downloads | WooCommerce download APIs used |
| Customer accounts | WooCommerce customer/order APIs used |
| Reviews and ratings | WooCommerce hooks and product APIs used |

## Template compatibility

| Override | Installed core version | Override version | Status |
|---|---|---|---|
| `woocommerce/cart/cart.php` | 11.3.0 | 11.3.0 | Version aligned |
| `woocommerce/checkout/form-checkout.php` | 9.4.0 | 9.4.0 | Version aligned |
| `woocommerce/checkout/thankyou.php` | 11.2.0 | 11.2.0 | Version aligned |

## Third-party limits

No compatibility claim is made for untested gateways or extensions. Payment and shipping behavior depends on the selected plugins and their Store API/classic checkout support. The classic checkout presents customer details, order review, and payment together on one page while retaining WooCommerce's native hooks and payment APIs. Block Checkout uses WooCommerce's native block layout.

