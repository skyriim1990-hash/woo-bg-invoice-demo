=== BG Invoice Fields ===
Contributors: skyriim1990-hash
Tags: woocommerce, invoice, bulgaria, checkout, eik
Requires at least: 6.5
Tested up to: 7.1
Requires PHP: 8.0
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Invoice details for Bulgarian WooCommerce stores: company name, EIK, VAT number, MOL and registered address.

== Description ==

Adds an "I want an invoice" checkbox to the checkout. When it is ticked, the
customer fills in:

* Company name (required)
* EIK / BULSTAT (required, 9 or 13 digits)
* VAT number (optional, "BG" + 9 or 10 digits)
* Responsible person / MOL (required)
* Registered address (required)

Features:

* Block checkout support through the WooCommerce Additional Checkout Fields API,
  with conditional visibility and validation evaluated on the client and the server.
* Classic shortcode checkout support with the same validation rules.
* Data is stored on the order (HPOS compatible) and shown on the admin order
  screen (editable), on the "Order received" page and in all order emails.
* Settings page under WooCommerce > Invoice fields: switch the fields on/off and
  change the labels.
* Bulgarian translation included.

== Installation ==

1. Copy the `bg-invoice-fields` folder to `wp-content/plugins/`.
2. Activate the plugin (WooCommerce must be active).
3. Optional: go to WooCommerce > Invoice fields to change the labels.

== Frequently Asked Questions ==

= Where is the data stored? =

In order meta, under the keys used by the Additional Checkout Fields API, e.g.
`_wc_other/bg-invoice-fields/eik`. Orders from the classic checkout use the
same keys.

= What happens on uninstall? =

The plugin settings are deleted. Invoice details on existing orders are kept,
because they belong to the order history.

== Changelog ==

= 1.0.0 =
* First release.
