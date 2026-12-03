<?php
/**
 * Percentage sale badge ("-25%" instead of "Sale!").
 *
 * The markup is rendered by the template overrides in
 * woocommerce/loop/sale-flash.php and woocommerce/single-product/sale-flash.php;
 * this file only holds the logic, so the templates stay thin.
 *
 * @package storefront-child-demo
 */

defined( 'ABSPATH' ) || exit;

/**
 * Calculates a rounded discount percentage.
 *
 * @param float $regular_price Regular price.
 * @param float $sale_price    Sale price.
 * @return int Discount in percent, 0 when there is no discount.
 */
function scdemo_calculate_discount( $regular_price, $sale_price ) {
	if ( $regular_price <= 0 || $sale_price >= $regular_price ) {
		return 0;
	}

	return (int) round( ( $regular_price - $sale_price ) / $regular_price * 100 );
}

/**
 * Returns the highest discount percentage for a product.
 *
 * For variable products this is the biggest discount among its variations.
 *
 * @param WC_Product $product Product object.
 * @return int
 */
function scdemo_get_sale_percentage( $product ) {
	if ( ! $product instanceof WC_Product || ! $product->is_on_sale() ) {
		return 0;
	}

	$percentage = 0;

	if ( $product->is_type( 'variable' ) ) {
		$prices = $product->get_variation_prices( true );

		foreach ( $prices['regular_price'] as $variation_id => $regular_price ) {
			$sale_price = $prices['sale_price'][ $variation_id ] ?? $regular_price;
			$percentage = max( $percentage, scdemo_calculate_discount( (float) $regular_price, (float) $sale_price ) );
		}
	} else {
		$percentage = scdemo_calculate_discount( (float) $product->get_regular_price(), (float) $product->get_sale_price() );
	}

	/**
	 * Filters the discount percentage shown in the sale badge.
	 *
	 * @param int        $percentage Discount in percent.
	 * @param WC_Product $product    Product object.
	 */
	return (int) apply_filters( 'scdemo_sale_percentage', $percentage, $product );
}

/**
 * Builds the text of the sale badge.
 *
 * Falls back to WooCommerce's own "Sale!" text when no percentage can be
 * calculated (e.g. grouped products).
 *
 * @param WC_Product $product Product object.
 * @return string Plain text, not escaped.
 */
function scdemo_get_sale_label( $product ) {
	$percentage = scdemo_get_sale_percentage( $product );

	if ( $percentage <= 0 ) {
		return __( 'Sale!', 'woocommerce' ); // phpcs:ignore WordPress.WP.I18n.TextDomainMismatch -- Reuse WooCommerce's existing translation.
	}

	if ( $product->is_type( 'variable' ) ) {
		/* translators: %d: discount percentage. */
		return sprintf( __( 'Up to -%d%%', 'storefront-child-demo' ), $percentage );
	}

	/* translators: %d: discount percentage. */
	return sprintf( __( '-%d%%', 'storefront-child-demo' ), $percentage );
}
