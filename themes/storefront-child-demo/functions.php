<?php
/**
 * Storefront Child Demo bootstrap.
 *
 * Keeps functions.php small: it only defines constants and loads the
 * feature files from /inc. Every feature hooks into Storefront/WooCommerce
 * instead of editing the parent theme.
 *
 * @package storefront-child-demo
 */

defined( 'ABSPATH' ) || exit;

define( 'SCDEMO_VERSION', wp_get_theme()->get( 'Version' ) );
define( 'SCDEMO_DIR', get_stylesheet_directory() );
define( 'SCDEMO_URI', get_stylesheet_directory_uri() );

require_once SCDEMO_DIR . '/inc/setup.php';

// WooCommerce-specific features are loaded only when WooCommerce is active.
if ( class_exists( 'WooCommerce' ) ) {
	require_once SCDEMO_DIR . '/inc/sale-badge.php';
	require_once SCDEMO_DIR . '/inc/free-shipping.php';
	require_once SCDEMO_DIR . '/inc/trust-badges.php';
}
