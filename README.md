# Asterdino Checkout & Side Cart for WooCommerce

A clean, distraction-free checkout for WooCommerce — the focused two-column layout shoppers know from modern hosted store platforms, built to run for years without maintenance.

![One-page checkout](.wordpress-org/screenshot-1.png)

Asterdino Checkout replaces the WooCommerce checkout page with a standalone layout: your logo in a slim header, the form on the left, and a compact order summary on the right. It adds an optional slide-out cart with a free shipping progress bar, a configurable cart icon, and simple field controls — while letting **WooCommerce itself** handle validation, taxes, shipping, coupons, order processing and payment gateways.

- **Lightweight:** one CSS and one JS file per feature, no build step, no frameworks, no external requests, no tracking.
- **Update-proof:** no WooCommerce template is copied or overridden. Everything uses public WooCommerce hooks and functions.
- **Compatible:** uses the classic WooCommerce checkout engine, so classic-compatible payment gateways and extensions keep working.

---

## Contents

- [Screenshots](#screenshots)
- [Features](#features)
- [Requirements](#requirements)
- [Installation](#installation)
- [Configuration](#configuration)
- [Shortcodes](#shortcodes)
- [Compatibility](#compatibility)
- [Developer reference](#developer-reference)
- [How it works](#how-it-works)
- [Project structure](#project-structure)
- [Development](#development)
- [Releasing to WordPress.org](#releasing-to-wordpressorg)
- [License](#license)

---

## Screenshots

| | |
|---|---|
| ![Shipping, billing and payment](.wordpress-org/screenshot-2.png) <br> Shipping method, "same as shipping" billing and payment | ![Multi-step checkout](.wordpress-org/screenshot-3.png) <br> Multi-step layout with breadcrumbs and review box |
| ![Mobile](.wordpress-org/screenshot-4.png) <br> Mobile layout with collapsible order summary | ![Slide cart](.wordpress-org/screenshot-5.png) <br> Slide cart with sale savings and free shipping bar |
| ![Free shipping reached](.wordpress-org/screenshot-6.png) <br> Slide cart once free shipping is reached | ![Theme style](.wordpress-org/screenshot-7.png) <br> Theme style: inherits your theme's fonts and colors |
| ![Checkout settings](.wordpress-org/screenshot-8.png) <br> Settings › Checkout | ![Field settings](.wordpress-org/screenshot-9.png) <br> Settings › Fields |
| ![Slide cart and icon settings](.wordpress-org/screenshot-10.png) <br> Settings › Slide cart & icon | |

---

## Features

### Checkout
- **Two layouts:** one page, or multi-step (Information › Shipping › Payment) with breadcrumbs, a Contact / Ship to / Method review box, per-step validation and browser back-button support.
- **Two styles:** a built-in clean style with light typography (theme CSS is not loaded on checkout), or **Theme** style that uses your theme's fonts and colors (theme.json aware, works with classic themes too).
- **Header:** logo centered or left, with a cart icon on the right that leads back to the cart.
- **Floating labels**, native country/state selects and a mobile-first layout with a collapsible "Show order summary" bar.
- **"Same as shipping address"** billing choice; the shipping address is copied to billing on the server before validation.
- **Discount code** field in the order summary.
- **Sale savings:** crossed-out original prices and a "Total savings" line.
- **Shipping info popup:** a **?** next to Shipping opens your shipping policy page (choose the page in settings).
- **Login box** styled to match, with show/hide password, close button and "Continue as guest".
- **Pay button** text, accent color and button color.

### Fields
- Show, hide, make optional or required, and relabel: first name, last name, company, apartment and phone (applies to delivery and billing; overrides the Customizer).
- **Custom fields and notices:** text, text area, dropdown, checkbox, or a text-only notice, placed in the Contact, Delivery, Additional information or Payment section.
- Answers are saved on the order (HPOS-safe) and shown in the admin order screen, order emails and the customer's order page.

### Slide cart
- Opens on add to cart (AJAX buttons, product page forms and WooCommerce block buttons) and from cart icons/links.
- Quantity buttons and remove links that respect min/max/step quantity rules and bundled items.
- Sale display: "15% OFF (−$5.94)" per line, crossed-out originals and a "You save" total.
- Keeps the theme's own cart widgets in sync — classic fragments **and** the block theme Mini-Cart.
- Keyboard accessible: focus trap, Escape to close, focus returns to the opener.

### Cart icon
- Nine built-in icons (outline and solid) **or upload your own** (SVG, PNG or WebP). Uploaded SVGs are sanitized and recolored to follow your accent color.
- Four display styles: icon only, icon + count badge, icon + count + total, icon + total.
- Place it in a classic menu, as a floating button, or anywhere with `[asterdino_cart_icon]`.

### Free shipping bar
- Threshold read **automatically** from the Free shipping method in the customer's zone, or set a custom amount.
- Shown in the slide cart and checkout summary, with a truck icon that turns into a check when reached.
- Optionally **switches to free shipping automatically** once the cart qualifies (customers can still choose another method).

---

## Requirements

| | Minimum |
|---|---|
| WordPress | 6.4 |
| WooCommerce | 9.0 |
| PHP | 8.1 |

Tested with WooCommerce 11.x, PHP 8.4, Storefront and Twenty Twenty-Five.

---

## Installation

1. Install and activate **WooCommerce**.
2. Download this repository as a ZIP (or `git archive`, see [Releasing](#releasing-to-wordpressorg)) and upload it under **Plugins › Add New › Upload Plugin**, or copy the `asterdino-checkout` folder to `wp-content/plugins/`.
3. Activate **Asterdino Checkout**.
4. Go to **WooCommerce › Settings › Checkout Style**.

> **Tip:** For the widest payment gateway support, the checkout page should use the `[woocommerce_checkout]` shortcode rather than the Checkout block. If your page uses the block, the settings screen offers a one-click switch (the old content is kept as a page revision).

---

## Configuration

All settings live under **WooCommerce › Settings › Checkout Style**, in three sections.

### Checkout
| Setting | Description |
|---|---|
| Enable | Replace the checkout page with Asterdino Checkout. |
| Layout | One page, or Multi-step. |
| Style | Built-in, or Theme. |
| Logo URL / max width | Defaults to the theme's site logo, then the site name. |
| Logo position | Center or Left. |
| Cart icon in header | Shows a cart link on the right of the header. |
| Accent / Button color | Links, focus rings, selected options and buttons. |
| Pay button text | Defaults to "Pay now" ("Complete order" when no payment is needed). |
| Terms checkbox | **Hide** (default): placing the order counts as accepting the terms, and the order is recorded as accepted. **Show**: WooCommerce's "I have read and agree…" checkbox. Check the rules where you sell. |
| Shipping info popup | Automatic (finds a page called *Shipping* / *Shipping policy*), a specific page, or off. |

### Fields
| Setting | Description |
|---|---|
| Address fields | Visibility (default / optional / required / hidden) and custom label for first name, last name, company, apartment and phone. |
| Order notes | Show or hide the order notes field. |
| Custom fields | Add text, text area, dropdown, checkbox or notice items and choose their position. For a dropdown, enter one option per line. |

Email, country, street address, city, state and postcode always stay visible because shipping and taxes depend on them.

### Slide cart & icon
| Setting | Description |
|---|---|
| Slide cart | Enable, open after adding to cart, and the CSS selector of elements that open it (defaults to the Asterdino icon, common theme cart icons, the block Mini-Cart and links to the cart page). |
| Cart icon | Placement (shortcode only / end of a menu / floating button), icon, upload, display style. |
| Free shipping bar | Automatic / custom amount / off, messages (`{amount}` placeholder), show on checkout, auto-select free shipping. |

---

## Shortcodes

```text
[asterdino_cart_icon]
[asterdino_cart_icon icon="cart-solid" display="count_total"]
```

| Attribute | Values |
|---|---|
| `icon` | `bag`, `bag-solid`, `tote`, `tote-solid`, `cart`, `cart-solid`, `basket`, `basket-solid`, `box`, `custom` (your upload) |
| `display` | `icon`, `count`, `count_total`, `total` |

On block themes, place the shortcode in a **Shortcode** block in your header template part.

---

## Compatibility

| Area | Notes |
|---|---|
| Payment gateways | Any gateway that supports the classic checkout: Stripe (tested in test mode, incl. express buttons), PayPal Payments, WooPayments, Square and others. Gateway markup (`#payment`) is rendered by WooCommerce itself. |
| WooCommerce Subscriptions | Recurring totals render and are styled; recurring shipping choices in the summary refresh totals and are submitted; required account creation is respected. |
| Product Bundles / Composite Products / Add-Ons | Cart item names, data, visibility and quantity rules are respected in the summary and slide cart. |
| Min/Max Quantities and similar | Slide cart steps follow `woocommerce_quantity_input_args` and `woocommerce_update_cart_validation`. |
| Checkout field editors | Fields added through `woocommerce_checkout_fields` are rendered. |
| Funnel builders (CartFlows, FunnelKit) | Only the store's main checkout page is replaced; their pages are left alone. |
| Germanized and plugins that move the payment box | The payment box is never printed twice. |
| Multi-currency / translation | Prices go through WooCommerce functions; `asterdino_checkout_free_shipping_threshold` can convert custom amounts. All strings are translatable (`asterdino-checkout`). |
| HPOS | Declared compatible. |
| Block themes | Mini-Cart block stays in sync with the slide cart; use the shortcode for the Asterdino cart icon. |

Not supported: gateways or extensions that only work with the **block-based** Checkout.

---

## Developer reference

### WooCommerce hooks keep working

Order processing is WooCommerce's own, so every processing hook runs as usual: `woocommerce_checkout_fields`, `woocommerce_checkout_process`, `woocommerce_after_checkout_validation`, `woocommerce_checkout_posted_data`, `woocommerce_checkout_create_order`, `woocommerce_checkout_order_processed`, `woocommerce_checkout_update_order_meta`, payment gateway hooks, and so on.

The checkout page also fires the standard output hooks, so things other plugins print still appear:

| Area | Hooks |
|---|---|
| Around the form | `woocommerce_before_checkout_form`, `woocommerce_after_checkout_form` |
| Customer details | `woocommerce_checkout_before_customer_details`, `woocommerce_checkout_billing`, `woocommerce_checkout_shipping`, `woocommerce_before_checkout_billing_form`, `woocommerce_after_checkout_billing_form`, `woocommerce_before_checkout_shipping_form`, `woocommerce_after_checkout_shipping_form`, `woocommerce_before_checkout_registration_form`, `woocommerce_after_checkout_registration_form`, `woocommerce_before_order_notes`, `woocommerce_after_order_notes`, `woocommerce_checkout_after_customer_details` |
| Shipping | `woocommerce_after_shipping_rate` |
| Payment | `woocommerce_checkout_before_order_review_heading`, `woocommerce_checkout_before_order_review`, `woocommerce_checkout_order_review`, `woocommerce_review_order_before_payment`, `woocommerce_review_order_after_payment`, `woocommerce_review_order_before_submit`, `woocommerce_review_order_after_submit`, `woocommerce_checkout_before_terms_and_conditions`, `woocommerce_checkout_terms_and_conditions`, `woocommerce_checkout_after_terms_and_conditions`, `woocommerce_checkout_after_order_review` |
| Order summary (table rows) | `woocommerce_review_order_before_cart_contents`, `woocommerce_review_order_after_cart_contents`, `woocommerce_review_order_before_shipping`, `woocommerce_review_order_after_shipping`, `woocommerce_review_order_before_order_total`, `woocommerce_review_order_after_order_total` |
| Cart item filters | `woocommerce_cart_item_name`, `woocommerce_cart_item_thumbnail`, `woocommerce_cart_item_subtotal`, `woocommerce_cart_item_class`, `woocommerce_checkout_cart_item_visible`, … |

Not used: WooCommerce **template overrides** in a theme (`checkout/form-checkout.php`, `checkout/review-order.php`, `checkout/form-billing.php`, `checkout/form-shipping.php`) — Asterdino Checkout renders its own layout. Code placed only in such overrides needs to move to the hooks above. The payment box (`checkout/payment.php`) and terms templates are still WooCommerce's.

### PHP filters

| Filter | Arguments | Purpose |
|---|---|---|
| `asterdino_checkout_enabled_for_request` | `bool $enabled` | Return `false` to use the normal checkout for a request. |
| `asterdino_checkout_native_selects` | `bool $native` | Return `false` to keep select2 on country/state fields. |
| `asterdino_checkout_dequeue_asset` | `bool $remove, string $handle, string $type` | Keep or remove a theme/plugin style or script on the checkout page. |
| `asterdino_checkout_footer_links` | `array $links` | Links under the checkout form (`url`, `label`). |
| `asterdino_checkout_drawer_enabled_for_request` | `bool $enabled` | Hide the slide cart on a page. |
| `asterdino_checkout_drawer_qty_rules` | `array $rules, array $cart_item, string $key` | Quantity rules for a slide cart line (`editable`, `removable`, `min`, `max`, `step`). |
| `asterdino_checkout_free_shipping_threshold` | `array\|null $threshold, string $mode` | Change or remove the free shipping amount. |

### JavaScript

```js
AsterdinoDrawer.open();
AsterdinoDrawer.close();

jQuery( document.body ).on( 'asterdino_drawer_opened asterdino_drawer_closed asterdino_cart_updated', handler );
```

The checkout keeps all standard WooCommerce events (`update_checkout`, `updated_checkout`, `checkout_error`, `checkout_place_order_*`), so existing integrations keep working.

### Data

| Where | Key |
|---|---|
| Options | `asterdino_checkout_*` (removed on uninstall) |
| Order meta | `_asterdino_checkout_fields` — saved custom field answers (`label`, `value`) |

---

## How it works

- **Page takeover:** on the store's checkout page, `template_include` serves `templates/checkout.php`, a standalone page that still calls `wp_head()` / `wp_footer()` so gateways and analytics load.
- **Classic engine:** the form keeps WooCommerce's selectors and hooks (`form.checkout`, `#payment`, `woocommerce_checkout_*` actions), and WooCommerce's own `checkout.js` handles AJAX updates, validation and submission. Asterdino Checkout only adds layout behaviour.
- **Fragments:** the summary, shipping methods and free shipping bar are returned as `woocommerce_update_order_review_fragments`; the slide cart and icons use `woocommerce_add_to_cart_fragments`.
- **Fields:** rendered with `woocommerce_form_field()` from `WC()->checkout()->get_checkout_fields()`, so other plugins' fields appear automatically.
- **Styling:** every value is a CSS custom property on `.asterdino-checkout` / `.adc-drawer`, set inline from the settings or the theme.

---

## Project structure

```text
asterdino-checkout/
├── asterdino-checkout.php          Plugin header, constants, compatibility declarations
├── uninstall.php              Removes asterdino_checkout_* options
├── readme.txt                 WordPress.org readme
├── includes/
│   ├── class-plugin.php       Bootstrap
│   ├── class-options.php      Options with in-code defaults
│   ├── class-settings.php     WooCommerce settings tab (3 sections)
│   ├── class-admin.php        Custom settings controls, uploads, shortcode switch
│   ├── class-checkout.php     Page takeover, assets, fragments, posted data
│   ├── class-fields.php       Field grouping and rendering
│   ├── class-field-editor.php Field rules and custom fields
│   ├── class-style.php        Design tokens (built-in / theme)
│   ├── class-cart-drawer.php  Slide cart, quantity AJAX, sale info
│   ├── class-cart-icon.php    Icons, uploads, shortcode, menu, floating button
│   └── class-free-shipping.php Threshold, progress bar, auto-select
├── templates/
│   ├── checkout.php           Standalone checkout page
│   └── parts/                 Header, steps, summary, drawer, popup…
├── assets/
│   ├── css/                   checkout.css, cart-drawer.css, cart-icon.css
│   └── js/                    checkout.js, cart-drawer.js, admin.js
└── .wordpress-org/            Repository screenshots (not shipped in the plugin)
```

---

## Development

There is no build step — edit the PHP, CSS and JS files directly.

A quick local setup:

1. Run a local WordPress site (e.g. [WordPress Studio](https://developer.wordpress.com/studio/), LocalWP or wp-env) with WooCommerce.
2. Link this folder into `wp-content/plugins/asterdino-checkout` (a symlink or Windows junction keeps edits live).
3. Add a few products, a shipping zone with Flat rate + Free shipping (minimum amount), and enable the offline payment methods.

Asset URLs include the file modification time, so browsers never serve stale CSS/JS while you work.

Before a release, check:
- One-page and multi-step, built-in and theme style, desktop and mobile.
- Guest and logged-in checkout, coupons, "same as shipping" and different billing.
- A server-side error (e.g. invalid postcode) jumps to the right step.
- Slide cart: add, quantity, remove, block theme Mini-Cart sync.
- A test-mode card gateway order.
- [Plugin Check](https://wordpress.org/plugins/plugin-check/) passes.

---

## Releasing to WordPress.org

- `readme.txt` is the WordPress.org readme; keep `Stable tag` in sync with the `Version` header in `asterdino-checkout.php` and `ASTERDINO_CHECKOUT_VERSION`.
- Copy `.wordpress-org/*` to the SVN `/assets` folder (screenshots, and later banners and icons).
- Build a clean ZIP without development files:

  ```bash
  git archive --format=zip --prefix=asterdino-checkout/ -o asterdino-checkout.zip HEAD
  ```

  `.gitattributes` keeps `.wordpress-org/`, `README.md` and Git files out of the archive.

---

## License

GPL-2.0-or-later. See [GNU GPL v2](https://www.gnu.org/licenses/gpl-2.0.html).

Made by [Asterdino](https://asterdino.com/).
