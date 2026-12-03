# WooCommerce demo: Storefront child theme + Bulgarian invoice fields

[![CI](https://github.com/skyriim1990-hash/woo-bg-invoice-demo/actions/workflows/ci.yml/badge.svg)](https://github.com/skyriim1990-hash/woo-bg-invoice-demo/actions/workflows/ci.yml)

A small WooCommerce store for the Bulgarian market ("Тихо ателие", a fictional
shop), built as a portfolio project. It consists of:

- **`storefront-child-demo`** – a Storefront child theme that adds a free
  shipping progress bar, a trust block under "Add to cart" and a percentage
  sale badge, all through hooks and proper template overrides;
- **`bg-invoice-fields`** – a plugin that adds Bulgarian invoice details
  (company, EIK, VAT number, MOL, registered address) to the order, for both
  the **block checkout** and the **classic shortcode checkout**, with HPOS
  support, validation, an admin screen, emails and a settings page.

> **Кратко на български.** Демо магазин за WooCommerce с Storefront child тема
> (лента „остават ти X € до безплатна доставка“, блок „доверие“ под бутона
> „Добави в количката“, процент върху етикета за намаление) и плъгин за
> фактура към поръчката (отметка „Искам фактура“, фирма, ЕИК, ДДС номер, МОЛ,
> адрес). Работи с блоковия и класическия checkout, съвместим е с HPOS,
> валидира ЕИК (9 или 13 цифри) и ДДС номер (`BG` + 9 или 10 цифри) от страна
> на сървъра, показва данните в админа и в имейлите и има страница с
> настройки. Кодът минава през WordPress Coding Standards. Подробно обяснение
> на български: [HOW-IT-WORKS.bg.md](HOW-IT-WORKS.bg.md).

## Screenshots

Taken from the local demo store at 2x resolution. Product photos are the
WooCommerce placeholder image; all names, the address and the products are
fictional. Each shot is cropped to the part this project is responsible for.

### Child theme

**Shop: percentage sale badges** (`-25%`, `-20%`, and `До -19%` for the variable product).

<img src="screenshots/01-shop.png" alt="Shop grid with percentage sale badges" width="760">

**Product page: trust block** under the "Add to cart" button.

<img src="screenshots/02-product-trust-badges.png" alt="Product page with the trust block" width="760">

**Cart: free shipping progress bar** (block cart), before and after the threshold.

<img src="screenshots/03-cart-free-shipping-bar.png" alt="Cart with the progress bar: 67,00 EUR to go" width="520">
<img src="screenshots/03b-cart-free-shipping-reached.png" alt="Cart with the bar showing free shipping" width="520">

### Plugin

**Block checkout:** the invoice fields appear when "Искам фактура" is ticked.

<img src="screenshots/04-block-checkout-invoice-fields.png" alt="Block checkout with the invoice fields" width="560">

**Admin order screen:** "Invoice details" in the billing column, and the edit form
that the pencil icon opens.

<img src="screenshots/05-admin-order-invoice-details.png" alt="Admin order screen with invoice details" width="300">
<img src="screenshots/05b-admin-order-invoice-edit.png" alt="Admin order screen, invoice edit form" width="300">

**Settings page** (WooCommerce > Invoice fields).

<img src="screenshots/06-admin-settings-page.png" alt="Settings page" width="760">

**Customer email** with the invoice details.

<img src="screenshots/07-email-invoice-details.png" alt="Order email with invoice details" width="520">

## Features

### Child theme `storefront-child-demo`

- **Free shipping progress bar** in the cart ("You are 67,00 € away from free
  shipping."). The threshold is not hard-coded: it is read from the free
  shipping method of the shipping zone that matches the customer's address
  (methods set to "A minimum order amount" or "… OR a coupon"). Works in the
  classic cart (`woocommerce_before_cart_table`) and in the block cart
  (`render_block_woocommerce/cart` + a small script that subscribes to the
  `wc/store/cart` data store, so the bar updates without a page reload).
- **Paid rates are hidden once shipping is free** (`woocommerce_package_rates`).
  Otherwise WooCommerce keeps the previously selected paid courier method and
  the bar would say "free" while the totals still charge shipping. Local pickup
  is kept. Switch it off with
  `add_filter( 'scdemo_hide_paid_rates_when_free', '__return_false' );`.
- **Trust block** (delivery, returns, payment) under the "Add to cart" button
  (`woocommerce_after_add_to_cart_form`), with inline SVG icons. The list is
  filterable with `scdemo_trust_badges`.
- **Percentage sale badge** instead of "Sale!": two WooCommerce template
  overrides (`woocommerce/loop/sale-flash.php` and
  `woocommerce/single-product/sale-flash.php`). Variable products show
  "До -19%" (the biggest discount among the variations).
  Filter: `scdemo_sale_percentage`.
- **Assets are loaded only where they are needed**: the bar CSS/JS on the cart
  page, the trust block CSS on single product pages. Google Fonts requested by
  Storefront are dequeued (system font stack, no third-party request).
- bg_BG translation of the theme strings.

### Plugin `bg-invoice-fields`

- Checkbox **"I want an invoice"**. When ticked, the fields company name, EIK,
  VAT number (optional), MOL and registered address are shown; they are
  required only in that case.
- **Validation (server side):** EIK = 9 or 13 digits; VAT number = `BG` + 9 or
  10 digits. Spaces are removed and the VAT number is upper-cased before the
  check (`bg 123 456 789` is accepted).
- **Block checkout** through the Additional Checkout Fields API, **classic
  checkout** through the usual checkout hooks. Both write the same data.
- **HPOS compatible** (declared with `FeaturesUtil::declare_compatibility`);
  all order data goes through the `WC_Order` CRUD API.
- **Admin:** invoice details on the order screen, view and edit (nonce +
  capability check), with errors reported through WooCommerce's own notices.
- **Emails and order pages:** the details appear in all order emails (HTML and
  plain text) and on the "order received" and "My account > View order" pages,
  through overridable templates (copy them to
  `yourtheme/bg-invoice-fields/`).
- **Settings page** under WooCommerce > Invoice fields (Settings API): switch
  the checkout fields on/off and change the labels. Switching off only hides
  the fields at checkout; existing invoice data stays visible.
- bg_BG translation (`.po`/`.mo`).

## Requirements

- WordPress 6.5+ and PHP 8.0+ are declared. Developed and run on WordPress 7.1
  and PHP 8.2. On PHP 8.0, 8.2 and 8.3 the syntax check, PHPCS (with
  PHPCompatibilityWP) and the unit tests pass in CI. The full plugin was not run
  on PHP 8.0 or on WordPress 6.5.
- WooCommerce **11.3** (the only version tested), Storefront 4.x.
- WP-CLI for the seed script; Composer only for the coding standards tools.

## Installation

1. Copy `themes/storefront-child-demo/` to `wp-content/themes/` and
   `plugins/bg-invoice-fields/` to `wp-content/plugins/`.
2. Install and activate WooCommerce and the Storefront parent theme.
3. Activate the child theme and the plugin.
4. Optional: WooCommerce > Invoice fields to change the labels.

For the free shipping bar to appear, create a shipping zone with a **Free
shipping** method set to "A minimum order amount" (the seed script does this).

## Demo data (seed script)

`bin/seed-demo-store.php` turns a fresh WordPress + WooCommerce install into
the demo store used for the screenshots:

- store name, fictional address in Plovdiv, currency **EUR**, selling to Bulgaria only;
- shipping zone **България**: courier 5,90 € + free shipping over **100 €**;
- **Cash on delivery** enabled;
- 6 products (5 simple, 1 variable, 3 on sale) in 4 categories, using the WooCommerce placeholder image;
- WooCommerce pages renamed to Bulgarian and a main menu.

Run it from the WordPress root after activating WooCommerce:

```bash
wp eval-file wp-content/bin/seed-demo-store.php
```

The script is idempotent: products are matched by SKU and the shipping zone
by name, so running it again updates instead of duplicating. It only runs
under WP-CLI; opened over HTTP it exits without output.

## Techniques used

| Area | What is used |
|---|---|
| Hooks | Action and filter hooks only; the parent theme and WooCommerce are never edited. Custom filters (`scdemo_*`, `bgif_invoice_rows`) make the behaviour extensible. |
| Template overrides | `woocommerce/loop/sale-flash.php`, `woocommerce/single-product/sale-flash.php` in the child theme; plugin templates overridable from the theme via `wc_get_template()`. |
| Block checkout | `woocommerce_register_additional_checkout_field()` with JSON Schema `hidden`/`required` rules (evaluated in the browser and again on the server), `validate_callback`, `sanitize_callback`. |
| Classic checkout | `woocommerce_after_checkout_billing_form`, `woocommerce_after_checkout_validation`, `woocommerce_checkout_create_order`. |
| HPOS | Compatibility declaration, CRUD API only (`get_meta`, `update_meta_data`, `delete_meta_data`, `save`), no direct post meta or SQL. |
| Block cart | `render_block_woocommerce/cart` filter plus `wp.data.subscribe` on the `wc/store/cart` store. |
| Settings | WordPress Settings API, whitelist sanitisation, capability `manage_woocommerce`. |
| Assets | `wp_enqueue_*`, conditional loading per page, script dependencies, `defer` strategy, `wp_add_inline_script` for data. |
| i18n | Text domains, `.pot`/`.po`/`.mo` generated with `wp i18n`, translator comments, strings shared between PHP and JS. |
| Quality | WordPress Coding Standards + PHPCompatibilityWP through Composer, `defined( 'ABSPATH' ) \|\| exit;` in every file, prefixes for all globals. |

### Security

- **Input:** every posted value goes through `Validator::sanitize()`
  (`sanitize_text_field`, whitespace removal); arrays are rejected.
- **Output:** everything printed is escaped (`esc_html`, `esc_attr`,
  `wp_kses` with an allowlist for the inline SVG icons).
- **Nonces:** the classic checkout relies on WooCommerce's own checkout nonce
  (verified in `WC_Checkout::process_checkout()` before the hooks run); the
  admin order form has its own nonce; the settings page uses `settings_fields()`.
- **Capabilities:** `edit_shop_orders` for saving invoice data on an order,
  `manage_woocommerce` for the settings page.
- **Validation cannot be bypassed from the browser:** the block checkout rules
  run in the Store API, the classic checkout validates in
  `woocommerce_after_checkout_validation`, and the admin form validates before saving.
- **Uninstall** (`uninstall.php`) removes only the plugin's own option; order
  data is business data and is kept.

## Code quality

```bash
composer install
composer lint        # PHPCS: WordPress + PHPCompatibilityWP
composer lint:fix    # PHPCBF: auto-fix what can be fixed
composer test        # PHPUnit unit tests
```

`phpcs.xml.dist` checks the theme, the plugin, `bin/` and `tests/`, with text
domains, prefixes (`scdemo`, `bgif`, `BG_Invoice_Fields`) and the WooCommerce
capabilities configured.

### Unit tests

`tests/` has PHPUnit tests for the parts that are pure logic:

- `ValidatorTest`: valid and invalid EIK / VAT numbers (8, 9, 10, 12, 13, 14
  digits, letters, a trailing newline, wrong country prefix...), normalisation
  of whitespace and case, sanitising (tags, arrays), and the required /
  optional rules of `Validator::validate()`;
- `FieldsTest`: required fields, meta key format, input names;
- `SettingsTest`: defaults, label fallback, whitelist sanitising.

They run **without WordPress or WooCommerce**: `tests/bootstrap.php` replaces the
few WordPress functions the classes use. The checkout, HPOS storage, emails and
admin screen need a real WordPress and are not covered by automated tests (see
below).

GitHub Actions (`.github/workflows/ci.yml`) runs the PHP syntax check, PHPCS and
PHPUnit on PHP 8.0, 8.2 and 8.3 for every push and pull request.

## What was checked

Automated: the PHPUnit tests above. The rest was verified by running the
project:

- `php -l` on every PHP file, PHPCS on the whole code base and PHPUnit: no errors or warnings, all tests green.
- Theme and plugin activated through WP-CLI; `WP_DEBUG` and `WP_DEBUG_LOG` on,
  `debug.log` empty after all runs.
- Test orders with cash on delivery through **both** checkouts: without
  invoice, with a valid invoice, with an invalid EIK (rejected with an error,
  no order created).
- Invoice data checked in the admin (view and edit), in the HPOS meta table,
  and in the order emails caught by Mailpit (HTML; the plain-text template was not exercised).
- Admin save checked for: no nonce, a user without the capability, invalid EIK,
  valid edit, unticking the checkbox (details removed).
- Browser run through cart and checkout with the console watched for errors.

## Known limitations

- **Untranslated strings from WooCommerce / Storefront.** The site runs in
  `bg_BG`, but some strings still show in English, for example
  "Showing all 6 results", "Proceed to Checkout", "Add coupons",
  "Your cart is empty" (WooCommerce) and "1 item" in the header cart
  (Storefront). They are missing from the official language packs
  (`wp language plugin update --all` reports them up to date, and Storefront
  has no `bg_BG` pack). They come from the parent theme and WooCommerce, not
  from this project's code, so they are left as they are.
- **Console warnings from WooCommerce core.** The Cart block page prints
  `[WooCommerce] An inline or unknown script accessed wc.wcBlocksData without proper dependency declaration.`
  It also appears with this project's script disabled; the theme script
  declares `wc-blocks-data-store` as a dependency and does not touch
  `window.wc` directly. The checkout can also log a `getValidationError`
  `useSelect` warning from WooCommerce's own blocks code. It was seen with
  `SCRIPT_DEBUG` on, which is probably the reason, but this was not verified.
- **Compatibility** of the whole plugin was tested on one version combination only (see Requirements). CI runs the unit tests on PHP 8.0, 8.2 and 8.3, but not against other WordPress or WooCommerce versions.
- **Test coverage is partial.** The validation logic is unit tested; the WooCommerce integration (both checkouts, HPOS, admin, emails) was checked by hand, not by automated integration tests.
- **EIK validation is a format check** (9 or 13 digits). It does not verify the
  check digit or look the company up in the Commerce Register.

## License

GPL-2.0-or-later, see [LICENSE](LICENSE).
