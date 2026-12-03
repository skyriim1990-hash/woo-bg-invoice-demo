<?php
/**
 * Plugin bootstrap: wires all components to WordPress/WooCommerce hooks.
 *
 * @package BG_Invoice_Fields
 */

namespace BG_Invoice_Fields;

defined( 'ABSPATH' ) || exit;

/**
 * Main plugin class.
 */
final class Plugin {

	/**
	 * Registers hooks. Runs on "plugins_loaded", after WooCommerce is loaded.
	 *
	 * @return void
	 */
	public static function init() {
		if ( ! class_exists( 'WooCommerce' ) ) {
			return;
		}

		/*
		 * Priority -1: register the translation path before WooCommerce fires
		 * "woocommerce_init" (on "init", priority 0), where the checkout field
		 * labels are built. Translations are then loaded just in time.
		 */
		add_action( 'init', array( self::class, 'load_textdomain' ), -1 );

		$settings = new Settings();
		$settings->register_hooks();

		// Displaying saved data must keep working even if the checkout fields are switched off.
		( new Order_Admin( $settings ) )->register_hooks();
		( new Order_Display( $settings ) )->register_hooks();

		if ( $settings->is_enabled() ) {
			( new Block_Checkout( $settings ) )->register_hooks();
			( new Classic_Checkout( $settings ) )->register_hooks();
		}
	}

	/**
	 * Registers the plugin's /languages folder for the "bg-invoice-fields" text domain.
	 *
	 * @return void
	 */
	public static function load_textdomain() {
		load_plugin_textdomain( 'bg-invoice-fields', false, dirname( plugin_basename( BGIF_FILE ) ) . '/languages' );
	}
}
