<?php
/**
 * Reading and writing invoice data on orders.
 *
 * Uses only the WC_Order CRUD API, so it works with both HPOS
 * (wp_wc_orders_meta table) and legacy post storage (wp_postmeta).
 *
 * @package BG_Invoice_Fields
 */

namespace BG_Invoice_Fields;

use WC_Order;

defined( 'ABSPATH' ) || exit;

/**
 * Order data access for the invoice fields.
 */
final class Order_Data {

	/**
	 * Whether the customer asked for an invoice.
	 *
	 * The block checkout stores checkbox values as "1" / "0".
	 *
	 * @param WC_Order $order Order.
	 * @return bool
	 */
	public static function wants_invoice( WC_Order $order ) {
		return '1' === (string) $order->get_meta( Fields::meta_key( Fields::WANTS_INVOICE ) );
	}

	/**
	 * Invoice values of an order.
	 *
	 * @param WC_Order $order Order.
	 * @return array<string, string> Values keyed by field key (empty string when missing).
	 */
	public static function get_values( WC_Order $order ) {
		$values = array();

		foreach ( Fields::invoice_keys() as $key ) {
			$values[ $key ] = (string) $order->get_meta( Fields::meta_key( $key ) );
		}

		return $values;
	}

	/**
	 * Stores the invoice data on the order (the caller saves the order).
	 *
	 * When no invoice is requested, any previously stored details are removed,
	 * so an order never carries stale company data.
	 *
	 * @param WC_Order              $order         Order.
	 * @param bool                  $wants_invoice Whether an invoice was requested.
	 * @param array<string, string> $values        Sanitised values keyed by field key.
	 * @return void
	 */
	public static function set( WC_Order $order, $wants_invoice, array $values ) {
		$order->update_meta_data( Fields::meta_key( Fields::WANTS_INVOICE ), $wants_invoice ? '1' : '0' );

		if ( ! $wants_invoice ) {
			self::clear_details( $order );
			return;
		}

		foreach ( Fields::invoice_keys() as $key ) {
			$value = $values[ $key ] ?? '';

			if ( '' === $value ) {
				$order->delete_meta_data( Fields::meta_key( $key ) );
			} else {
				$order->update_meta_data( Fields::meta_key( $key ), $value );
			}
		}
	}

	/**
	 * Removes the invoice details (not the checkbox value) from the order.
	 *
	 * @param WC_Order $order Order.
	 * @return void
	 */
	public static function clear_details( WC_Order $order ) {
		foreach ( Fields::invoice_keys() as $key ) {
			$order->delete_meta_data( Fields::meta_key( $key ) );
		}
	}
}
