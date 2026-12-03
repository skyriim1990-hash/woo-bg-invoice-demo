<?php
/**
 * Theme setup: translations, Storefront defaults and global asset tweaks.
 *
 * @package storefront-child-demo
 */

defined( 'ABSPATH' ) || exit;

/**
 * Loads the theme translations from /languages.
 *
 * @return void
 */
function scdemo_load_textdomain() {
	load_child_theme_textdomain( 'storefront-child-demo', SCDEMO_DIR . '/languages' );
}
add_action( 'after_setup_theme', 'scdemo_load_textdomain' );

/**
 * Replaces Storefront's default Customizer colours with the demo palette.
 *
 * Storefront prints these values as inline CSS, so changing the defaults
 * keeps the Customizer and the child theme stylesheet in sync. Values a user
 * saves in the Customizer still win over these defaults.
 *
 * @param array<string, string> $defaults Storefront default theme mod values.
 * @return array<string, string>
 */
function scdemo_storefront_defaults( $defaults ) {
	return array_merge(
		$defaults,
		array(
			'storefront_heading_color'               => '#1d1d1b',
			'storefront_text_color'                  => '#3d3c3a',
			'storefront_accent_color'                => '#8a6a4f',
			'storefront_header_background_color'     => '#ffffff',
			'storefront_header_text_color'           => '#3d3c3a',
			'storefront_header_link_color'           => '#1d1d1b',
			'storefront_footer_background_color'     => '#f6f4f1',
			'storefront_footer_heading_color'        => '#1d1d1b',
			'storefront_footer_text_color'           => '#75736f',
			'storefront_footer_link_color'           => '#1d1d1b',
			'storefront_button_background_color'     => '#1d1d1b',
			'storefront_button_text_color'           => '#ffffff',
			'storefront_button_alt_background_color' => '#8a6a4f',
			'storefront_button_alt_text_color'       => '#ffffff',
		)
	);
}
add_filter( 'storefront_setting_default_values', 'scdemo_storefront_defaults' );

/**
 * Drops the Google Fonts stylesheet Storefront loads by default.
 *
 * The child theme uses a system font stack, so the external request is
 * unnecessary. Runs after Storefront enqueues its assets (priority 10).
 *
 * @return void
 */
function scdemo_dequeue_parent_fonts() {
	wp_dequeue_style( 'storefront-fonts' );
}
add_action( 'wp_enqueue_scripts', 'scdemo_dequeue_parent_fonts', 20 );

// Hide the "Built with Storefront & WooCommerce" credit link in the footer.
add_filter( 'storefront_credit_link', '__return_false' );
