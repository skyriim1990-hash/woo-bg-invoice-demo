<?php
/**
 * Product loop sale flash
 *
 * Override of woocommerce/templates/loop/sale-flash.php.
 * Change: shows the discount percentage ("-25%") instead of "Sale!".
 * The label is built in inc/sale-badge.php; the core filter is kept so
 * plugins hooking into "woocommerce_sale_flash" keep working.
 *
 * @see         https://woocommerce.com/document/template-structure/
 * @package     WooCommerce\Templates
 * @version     1.6.4
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

global $post, $product;

?>
<?php if ( $product->is_on_sale() ) : ?>

	<?php echo apply_filters( 'woocommerce_sale_flash', '<span class="onsale">' . esc_html( scdemo_get_sale_label( $product ) ) . '</span>', $post, $product ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped, WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Core WooCommerce filter, same as the original template. ?>

	<?php
endif;

/* Omit closing PHP tag at the end of PHP files to avoid "headers already sent" issues. */
