<?php
/**
 * Plugin Name:       BG Invoice Fields
 * Plugin URI:        https://github.com/skyriim1990-hash
 * Description:       Invoice details for Bulgarian WooCommerce stores (company, EIK, VAT number, MOL, registered address). Works with the block checkout and the classic shortcode checkout.
 * Version:           1.0.0
 * Requires at least: 6.5
 * Requires PHP:      8.0
 * Requires Plugins:  woocommerce
 * Author:            skyriim1990-hash
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       bg-invoice-fields
 * Domain Path:       /languages
 * WC requires at least: 11.3
 * WC tested up to:   11.3
 *
 * @package BG_Invoice_Fields
 */

defined( 'ABSPATH' ) || exit;

define( 'BGIF_VERSION', '1.0.0' );
define( 'BGIF_FILE', __FILE__ );
define( 'BGIF_DIR', plugin_dir_path( __FILE__ ) );
define( 'BGIF_URL', plugin_dir_url( __FILE__ ) );

/**
 * Declares compatibility with WooCommerce features.
 *
 * - custom_order_tables: HPOS. All order data goes through the WC_Order CRUD
 *   API ($order->get_meta() / update_meta_data()), never through post meta.
 * - cart_checkout_blocks: the fields are registered for the block checkout
 *   through the Additional Checkout Fields API.
 */
add_action(
	'before_woocommerce_init',
	static function () {
		if ( class_exists( \Automattic\WooCommerce\Utilities\FeaturesUtil::class ) ) {
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', BGIF_FILE, true );
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'cart_checkout_blocks', BGIF_FILE, true );
		}
	}
);

require_once BGIF_DIR . 'includes/class-fields.php';
require_once BGIF_DIR . 'includes/class-settings.php';
require_once BGIF_DIR . 'includes/class-validator.php';
require_once BGIF_DIR . 'includes/class-order-data.php';
require_once BGIF_DIR . 'includes/class-block-checkout.php';
require_once BGIF_DIR . 'includes/class-classic-checkout.php';
require_once BGIF_DIR . 'includes/class-order-admin.php';
require_once BGIF_DIR . 'includes/class-order-display.php';
require_once BGIF_DIR . 'includes/class-plugin.php';

add_action( 'plugins_loaded', array( \BG_Invoice_Fields\Plugin::class, 'init' ) );
