<?php
/**
 * PHPUnit bootstrap for the plugin's unit tests.
 *
 * These are plain unit tests: WordPress and WooCommerce are NOT loaded. The
 * classes under test only need a handful of WordPress functions, which are
 * replaced by the small stand-ins below. Anything that needs a real database,
 * WooCommerce or a browser (checkout, HPOS storage, emails, admin screen) is
 * not covered here; see "What was checked" in the README.
 *
 * @package BG_Invoice_Fields
 */

// The plugin files exit when ABSPATH is not defined.
define( 'ABSPATH', __DIR__ . '/' );

require_once dirname( __DIR__ ) . '/vendor/autoload.php';

/**
 * Options used by the stubbed get_option(), keyed by option name.
 *
 * @global array<string, mixed> $bgif_test_options
 */
$GLOBALS['bgif_test_options'] = array();

if ( ! function_exists( '__' ) ) {
	/**
	 * Stand-in for __(): returns the text untranslated.
	 *
	 * @param string $text Text.
	 * @return string
	 */
	function __( $text ) {
		return $text;
	}
}

if ( ! function_exists( 'get_option' ) ) {
	/**
	 * Stand-in for get_option(): reads from $GLOBALS['bgif_test_options'].
	 *
	 * @param string $name          Option name.
	 * @param mixed  $default_value Default.
	 * @return mixed
	 */
	function get_option( $name, $default_value = false ) {
		return $GLOBALS['bgif_test_options'][ $name ] ?? $default_value;
	}
}

if ( ! function_exists( 'wp_parse_args' ) ) {
	/**
	 * Stand-in for wp_parse_args() (array input only).
	 *
	 * @param array $args     Values.
	 * @param array $defaults Defaults.
	 * @return array
	 */
	function wp_parse_args( $args, $defaults = array() ) {
		return array_merge( $defaults, (array) $args );
	}
}

if ( ! function_exists( 'sanitize_text_field' ) ) {
	/**
	 * Simplified stand-in for sanitize_text_field(): strips tags, collapses
	 * whitespace and trims. WordPress does a bit more (e.g. percent-encoded
	 * octets), which these tests do not rely on.
	 *
	 * @param string $value Value.
	 * @return string
	 */
	function sanitize_text_field( $value ) {
		return trim( (string) preg_replace( '/\s+/', ' ', strip_tags( (string) $value ) ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions.strip_tags_strip_tags -- WordPress is not loaded in unit tests.
	}
}

require_once __DIR__ . '/stubs/class-wp-error.php';
require_once dirname( __DIR__ ) . '/plugins/bg-invoice-fields/includes/class-fields.php';
require_once dirname( __DIR__ ) . '/plugins/bg-invoice-fields/includes/class-settings.php';
require_once dirname( __DIR__ ) . '/plugins/bg-invoice-fields/includes/class-validator.php';
