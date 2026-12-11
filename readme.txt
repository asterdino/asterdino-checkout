=== Asterdino Checkout & Side Cart for WooCommerce ===
Contributors: asterdino
Tags: woocommerce, checkout, side cart, one page checkout, multi-step checkout
Requires at least: 6.4
Tested up to: 7.1
Requires PHP: 8.1
Stable tag: 1.0.4
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

A clean, distraction-free WooCommerce checkout with one-page and multi-step layouts, plus a slide-out side cart.

== Description ==

Asterdino Checkout replaces the WooCommerce checkout page with a focused, two-column layout like the ones on modern hosted store platforms: your logo at the top, the form on the left, and a compact order summary on the right. On phones, the summary folds into a "Show order summary" bar.

**Lightweight by design**

* One small CSS file and one small JavaScript file. No build step, no frameworks, no external requests and no tracking.
* WooCommerce's own checkout engine does the work: validation, order processing, coupons, taxes, shipping and payment gateways. Gateways that support the classic checkout keep working.
* No WooCommerce templates are copied or overridden, so WooCommerce updates do not break the page.

**Features**

* One-page or multi-step (Information › Shipping › Payment) layout.
* Clean header with your logo centered or on the left, and a cart icon that leads back to the cart.
* A "?" next to Shipping opens your shipping policy page in a popup (choose the page in settings).
* Built-in style with clean, light typography, or use your theme's fonts and colors.
* Floating labels, native country and state selects, and mobile-first layout.
* "Same as shipping address" billing option.
* Discount code field in the order summary.
* Your logo, accent color, button color and pay button text.
* Fields added by other plugins through the standard WooCommerce filters still show.
* Optional slide cart: opens when a product is added or the cart icon is clicked, with quantity buttons and remove links.
* Free shipping progress bar in the slide cart and checkout summary. It reads the minimum amount from your Free shipping method automatically, or uses an amount you set, and can switch the order to free shipping as soon as it qualifies.
* Cart icon with five icon shapes and four display styles (icon only, count badge, count and total, total). Add it to a menu, show it as a floating button, or use the `[asterdino_cart_icon]` shortcode.
* Field controls: show, hide, make optional or required, and relabel first name, last name, company, apartment and phone.
* Custom fields and notices: text, text area, dropdown and checkbox fields, or a plain notice, placed in the contact, delivery, additional information or payment section. Answers are saved on the order and shown in the admin, emails and the customer's order page.

**Compatibility**

* Uses the classic WooCommerce checkout, so payment gateways that support it work as usual (Stripe, PayPal Payments, WooPayments, Square and others), including express payment buttons and saved cards.
* WooCommerce Subscriptions: recurring totals, recurring shipping choices and the required account creation are supported.
* Product Bundles, Composite Products, Product Add-Ons and min/max quantity plugins: their cart item names, data and quantity rules are respected in the summary and slide cart.
* Checkout field editor plugins: fields they add through the standard filters are shown.
* Funnel builders (CartFlows, FunnelKit): only the store's main checkout page is replaced, their own checkout pages are left alone.
* Multi-currency and translation plugins: prices go through the standard WooCommerce functions; the `asterdino_checkout_free_shipping_threshold` filter can convert a custom free shipping amount.
* High-Performance Order Storage (HPOS) compatible.

== Installation ==

1. Install and activate WooCommerce.
2. Upload the `asterdino-checkout` folder to `/wp-content/plugins/`, or install it from the Plugins screen.
3. Activate Asterdino Checkout.
4. Go to WooCommerce › Settings › Checkout Style to choose the layout and style.

For the widest payment gateway support, the checkout page should contain the `[woocommerce_checkout]` shortcode rather than the Checkout block.

== Frequently Asked Questions ==

= Does it work with my payment gateway? =

Asterdino Checkout uses the classic WooCommerce checkout, so any gateway that supports the classic (shortcode) checkout works.

= Where are the phone and company fields set? =

In Appearance › Customize › WooCommerce › Checkout. Asterdino Checkout follows those settings.

= Do other plugins that use WooCommerce checkout hooks still work? =

Yes. Orders are processed by WooCommerce itself, and the page fires the standard checkout hooks (fields, validation, order creation, payment and order review hooks). Only WooCommerce template overrides in a theme for the checkout form and order review are not used.

= Can I hide the terms and conditions checkbox? =

Yes, it is hidden by default when a terms page is set: placing the order counts as accepting the terms. Switch it back on in the settings if the rules where you sell require customers to tick it.

= Can I turn it off without deactivating? =

Yes. Untick "Enable" in WooCommerce › Settings › Checkout Style.

== Developer hooks ==

* `asterdino_checkout_enabled_for_request` (bool): return false to use the normal checkout for a request.
* `asterdino_checkout_native_selects` (bool): return false to keep select2 on country and state fields.
* `asterdino_checkout_dequeue_asset` (bool, $handle, $type): keep or remove a style or script on the checkout page.
* `asterdino_checkout_footer_links` (array): links shown under the form.
* `asterdino_checkout_drawer_enabled_for_request` (bool): return false to hide the slide cart on a page.
* `asterdino_checkout_drawer_qty_rules` (array, $cart_item, $key): quantity rules for a slide cart line.
* `asterdino_checkout_free_shipping_threshold` (array|null, $mode): change or remove the free shipping amount.
* JavaScript: `AsterdinoDrawer.open()` and `AsterdinoDrawer.close()`; events `asterdino_drawer_opened` and `asterdino_drawer_closed` on `document.body`.

== Screenshots ==

1. One-page checkout: logo header, floating-label fields with country first, and an order summary with sale prices and total savings.
2. Shipping method, "same as shipping address" billing choice and payment methods.
3. Multi-step checkout: breadcrumbs and the Contact / Ship to review box on the shipping step.
4. Mobile layout with the collapsible order summary.
5. Slide cart with sale savings, quantity buttons and the free shipping progress bar.
6. Slide cart once the order qualifies for free shipping.
7. Theme style: the checkout uses your theme's fonts and colors.
8. Settings › Checkout: layout, style, branding, terms checkbox and shipping info popup.
9. Settings › Fields: show, hide or relabel standard fields, and add custom fields and notices.
10. Settings › Slide cart & icon: slide cart, cart icon (built-in or uploaded) and the free shipping bar.

== Changelog ==

= 1.0.4 =
* Fix: Stripe card field labels now use a regular weight-500 label placed just above each field.

= 1.0.3 =
* Fix: Stripe card fields are now the same height as the other checkout fields.
* Fix: removed the browser's default border around payment gateway forms.

= 1.0.2 =
* Fix: Stripe card form no longer switches to a dark theme when the checkout uses the theme style.

= 1.0.1 =
* Fix: checkout fields no longer shrink on Bootstrap-based themes such as Porto.
* Fix: country and state dropdowns stay clean when another plugin loads select2.
* Fix: payment methods keep their layout when the theme overrides WooCommerce's payment template.
* Fix: no Elementor script error on the checkout page.
* Built-in style now also removes theme CSS that the theme saves in the uploads folder.

= 1.0.0 =
* First release.
