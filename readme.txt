=== Torimee ===
Contributors: torimee
Tags: woocommerce, payments, payment gateway, checkout
Requires at least: 6.8
Tested up to: 7.2
Requires PHP: 8.3
Stable tag: 0.1.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Torimee payment orchestration for WooCommerce: customers pay on the Torimee hosted checkout.

== Description ==

Torimee routes every payment to the best of your payment gateways (PayU, Przelewy24 and more) and keeps the order status in sync through signed webhooks.

* Classic and block checkout.
* Full and partial refunds from the WooCommerce order screen.
* High-Performance Order Storage (HPOS) compatible.

The plugin never handles card data — the customer is redirected to the Torimee hosted checkout.

== Installation ==

1. Upload the plugin and activate it (WooCommerce is required).
2. In the Torimee panel, add a shop with your store domain, assign a gateway and copy its secret. A secret starting with `tms_test_` belongs to a Torimee test account: free test payments, no real money.
3. In WooCommerce → Settings → Payments → Torimee paste the secret, save and use "Test connection". The webhook URL is sent to Torimee with every payment, so there is nothing else to set.

== External services ==

This plugin connects to the Torimee API (https://api.torimee.com) to create payments and refunds and to check payment status. Order data needed for the payment is sent when the customer places an order: order number, amount, currency, cart items, customer name, email, country, language and IP address. The customer is redirected to the Torimee hosted checkout (https://pay.torimee.com).

* Terms of service (in Polish): https://torimee.com/regulamin/
* Privacy policy (in Polish): https://torimee.com/polityka-prywatnosci/

== Source code ==

The block checkout and settings scripts in `assets/build/` are compiled. Their TypeScript sources and the build configuration are in the public repository https://github.com/torimee/torimee-woocommerce (`resources/js/`, built with Bun and Vite: `bun install && bun run build`).

== Changelog ==

= 0.1.0 =
* First version: payments with redirect to Torimee, webhooks, refunds, block checkout.
