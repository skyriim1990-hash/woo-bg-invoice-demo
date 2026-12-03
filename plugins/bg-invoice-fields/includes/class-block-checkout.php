<?php
/**
 * Block checkout integration (Additional Checkout Fields API).
 *
 * The fields are registered once on the server with
 * woocommerce_register_additional_checkout_field(). WooCommerce then renders
 * them in the Checkout block, validates them in the Store API and saves them
 * to the order as "_wc_other/bg-invoice-fields/{field}" meta.
 *
 * Conditional logic ("show and require the company fields only when the
 * checkbox is ticked") is declared with JSON Schema rules in the "hidden" and
 * "required" options. The same rules are evaluated in the browser and on the
 * server, so it cannot be bypassed by posting the request manually.
 *
 * @package BG_Invoice_Fields
 */

namespace BG_Invoice_Fields;

use WC_Order;
use WP_Error;

defined( 'ABSPATH' ) || exit;

/**
 * Registers the invoice fields for the Checkout block.
 */
final class Block_Checkout {

	/**
	 * Settings.
	 *
	 * @var Settings
	 */
	private $settings;

	/**
	 * Constructor.
	 *
	 * @param Settings $settings Settings.
	 */
	public function __construct( Settings $settings ) {
		$this->settings = $settings;
	}

	/**
	 * Registers hooks.
	 *
	 * @return void
	 */
	public function register_hooks() {
		// The documented place to register additional checkout fields.
		add_action( 'woocommerce_init', array( $this, 'register_fields' ) );

		// Runs after WooCommerce has saved the additional fields to the order.
		add_action( 'woocommerce_store_api_checkout_update_order_from_request', array( $this, 'clean_up_order' ) );
	}

	/**
	 * Registers the checkbox and the five invoice fields.
	 *
	 * @return void
	 */
	public function register_fields() {
		if ( ! function_exists( 'woocommerce_register_additional_checkout_field' ) ) {
			return;
		}

		woocommerce_register_additional_checkout_field(
			array(
				'id'                         => Fields::id( Fields::WANTS_INVOICE ),
				'label'                      => $this->settings->get_label( Fields::WANTS_INVOICE ),
				// A checkbox is optional by nature; avoid "I want an invoice (optional)".
				'optionalLabel'              => $this->settings->get_label( Fields::WANTS_INVOICE ),
				'location'                   => 'order',
				'type'                       => 'checkbox',
				'show_in_order_confirmation' => false, // Order_Display renders a dedicated "Invoice details" block instead.
			)
		);

		foreach ( Fields::invoice_keys() as $key ) {
			$options = array(
				'id'                         => Fields::id( $key ),
				'label'                      => $this->settings->get_label( $key ),
				/* translators: %s: field label, e.g. "VAT number". */
				'optionalLabel'              => sprintf( __( '%s (optional)', 'bg-invoice-fields' ), $this->settings->get_label( $key ) ),
				'location'                   => 'order',
				'type'                       => 'text',
				'hidden'                     => $this->rule_invoice_not_requested(),
				'required'                   => Fields::is_required( $key ) ? $this->rule_invoice_requested() : false,
				'show_in_order_confirmation' => false,
				'sanitize_callback'          => static function ( $value ) use ( $key ) {
					return Validator::sanitize( $key, $value );
				},
				'attributes'                 => $this->get_attributes( $key ),
			);

			if ( Fields::EIK === $key ) {
				$options['validate_callback'] = array( $this, 'validate_eik' );
			} elseif ( Fields::VAT === $key ) {
				$options['validate_callback'] = array( $this, 'validate_vat' );
			}

			woocommerce_register_additional_checkout_field( $options );
		}
	}

	/**
	 * JSON Schema rule: matches when the "I want an invoice" checkbox is ticked.
	 *
	 * Evaluated against the checkout "document object" (cart, customer and
	 * checkout data, including the values of additional fields).
	 *
	 * @return array
	 */
	private function rule_invoice_requested() {
		return array(
			'checkout' => array(
				'properties' => array(
					'additional_fields' => array(
						'properties' => array(
							Fields::id( Fields::WANTS_INVOICE ) => array( 'const' => true ),
						),
						'required'   => array( Fields::id( Fields::WANTS_INVOICE ) ),
					),
				),
			),
		);
	}

	/**
	 * JSON Schema rule: matches when the checkbox is not ticked (or not sent).
	 *
	 * @return array
	 */
	private function rule_invoice_not_requested() {
		return array(
			'checkout' => array(
				'properties' => array(
					'additional_fields' => array(
						'properties' => array(
							Fields::id( Fields::WANTS_INVOICE ) => array( 'not' => array( 'const' => true ) ),
						),
					),
				),
			),
		);
	}

	/**
	 * HTML attributes for the inputs.
	 *
	 * Only "maxLength" is used: in WooCommerce 11.3 the lowercase "autocomplete"
	 * and "autocapitalize" attributes allowed by the API are passed to React
	 * unchanged and trigger "Invalid DOM property" warnings in the console.
	 *
	 * @param string $key Field key.
	 * @return array<string, int>
	 */
	private function get_attributes( $key ) {
		switch ( $key ) {
			case Fields::EIK:
			case Fields::VAT:
				return array( 'maxLength' => 20 );
			case Fields::ADDRESS:
				return array( 'maxLength' => 200 );
			default:
				return array( 'maxLength' => 120 );
		}
	}

	/**
	 * Validates the EIK (runs only for a non-empty, visible field).
	 *
	 * @param string $value Sanitised value.
	 * @return true|WP_Error
	 */
	public function validate_eik( $value ) {
		if ( Validator::is_valid_eik( Validator::normalize_eik( $value ) ) ) {
			return true;
		}

		return new WP_Error( 'bgif_invalid_eik', Validator::eik_error_message() );
	}

	/**
	 * Validates the VAT number (runs only for a non-empty, visible field).
	 *
	 * @param string $value Sanitised value.
	 * @return true|WP_Error
	 */
	public function validate_vat( $value ) {
		if ( Validator::is_valid_vat( Validator::normalize_vat( $value ) ) ) {
			return true;
		}

		return new WP_Error( 'bgif_invalid_vat', Validator::vat_error_message() );
	}

	/**
	 * Removes company details from orders where no invoice was requested.
	 *
	 * WooCommerce only clears hidden fields itself when its experimental
	 * blocks feature is on, so a customer who typed an EIK and then unticked
	 * the checkbox could otherwise leave stale data on the order.
	 *
	 * @param WC_Order $order Order being placed (saved by WooCommerce afterwards).
	 * @return void
	 */
	public function clean_up_order( $order ) {
		if ( $order instanceof WC_Order && ! Order_Data::wants_invoice( $order ) ) {
			Order_Data::clear_details( $order );
		}
	}
}
