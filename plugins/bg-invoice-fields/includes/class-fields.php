<?php
/**
 * Field definitions shared by every part of the plugin.
 *
 * @package BG_Invoice_Fields
 */

namespace BG_Invoice_Fields;

defined( 'ABSPATH' ) || exit;

/**
 * Keys, IDs and storage names of the invoice fields.
 *
 * Storage: both checkouts save to the same order meta keys, the format used
 * by the WooCommerce Additional Checkout Fields API for "order" fields:
 * "_wc_other/{namespace}/{field}". One storage format means the admin screen
 * and the emails never need to know which checkout created the order.
 */
final class Fields {

	/**
	 * Namespace of the block checkout field IDs.
	 */
	const NAMESPACE = 'bg-invoice-fields';

	/**
	 * Meta key prefix used by WooCommerce for additional "order" fields.
	 */
	const META_PREFIX = '_wc_other/';

	const WANTS_INVOICE = 'wants-invoice';
	const COMPANY       = 'company';
	const EIK           = 'eik';
	const VAT           = 'vat-number';
	const MOL           = 'mol';
	const ADDRESS       = 'address';

	/**
	 * Invoice detail fields (everything except the checkbox), in display order.
	 *
	 * @return string[]
	 */
	public static function invoice_keys() {
		return array( self::COMPANY, self::EIK, self::VAT, self::MOL, self::ADDRESS );
	}

	/**
	 * All fields, including the "I want an invoice" checkbox.
	 *
	 * @return string[]
	 */
	public static function all_keys() {
		return array_merge( array( self::WANTS_INVOICE ), self::invoice_keys() );
	}

	/**
	 * Whether a field is required once the customer asks for an invoice.
	 *
	 * @param string $key Field key.
	 * @return bool
	 */
	public static function is_required( $key ) {
		return in_array( $key, array( self::COMPANY, self::EIK, self::MOL, self::ADDRESS ), true );
	}

	/**
	 * Block checkout field ID, e.g. "bg-invoice-fields/eik".
	 *
	 * @param string $key Field key.
	 * @return string
	 */
	public static function id( $key ) {
		return self::NAMESPACE . '/' . $key;
	}

	/**
	 * Order meta key, e.g. "_wc_other/bg-invoice-fields/eik".
	 *
	 * @param string $key Field key.
	 * @return string
	 */
	public static function meta_key( $key ) {
		return self::META_PREFIX . self::id( $key );
	}

	/**
	 * HTML input name used by the classic checkout and the admin form, e.g. "bgif_vat_number".
	 *
	 * @param string $key Field key.
	 * @return string
	 */
	public static function input_name( $key ) {
		return 'bgif_' . str_replace( '-', '_', $key );
	}
}
