<?php
/**
 * Invoice details in emails and on the customer's order pages.
 *
 * Output goes through overridable templates (wc_get_template()), so a theme
 * can copy them to yourtheme/bg-invoice-fields/ and change the markup,
 * exactly like WooCommerce's own templates.
 *
 * @package BG_Invoice_Fields
 */

namespace BG_Invoice_Fields;

use WC_Order;

defined( 'ABSPATH' ) || exit;

/**
 * Front-end and email output.
 */
final class Order_Display {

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
		// All order emails (new order to admin, processing/on-hold/completed to customer...).
		add_action( 'woocommerce_email_customer_details', array( $this, 'render_email' ), 25, 3 );

		// "Order received" page and My Account > Orders > View.
		add_action( 'woocommerce_order_details_after_customer_details', array( $this, 'render_order_details' ) );
	}

	/**
	 * Builds the label => value rows for an order, or an empty array.
	 *
	 * @param WC_Order $order Order.
	 * @return array<string, string>
	 */
	public function get_rows( WC_Order $order ) {
		if ( ! Order_Data::wants_invoice( $order ) ) {
			return array();
		}

		$rows = array();
		foreach ( Order_Data::get_values( $order ) as $key => $value ) {
			if ( '' !== $value ) {
				$rows[ $this->settings->get_label( $key ) ] = $value;
			}
		}

		/**
		 * Filters the invoice rows shown in emails and on order pages.
		 *
		 * @param array<string, string> $rows  Label => value.
		 * @param WC_Order              $order Order.
		 */
		return (array) apply_filters( 'bgif_invoice_rows', $rows, $order );
	}

	/**
	 * Email output (HTML or plain text).
	 *
	 * @param WC_Order $order         Order.
	 * @param bool     $sent_to_admin Whether the email goes to the store admin.
	 * @param bool     $plain_text    Whether the email is plain text.
	 * @return void
	 */
	public function render_email( $order, $sent_to_admin = false, $plain_text = false ) {
		if ( ! $order instanceof WC_Order ) {
			return;
		}

		$rows = $this->get_rows( $order );
		if ( ! $rows ) {
			return;
		}

		wc_get_template(
			$plain_text ? 'emails/plain/invoice-details.php' : 'emails/invoice-details.php',
			array(
				'order'         => $order,
				'rows'          => $rows,
				'sent_to_admin' => $sent_to_admin,
			),
			'bg-invoice-fields/',
			BGIF_DIR . 'templates/'
		);
	}

	/**
	 * Order received / view order page output.
	 *
	 * @param WC_Order $order Order.
	 * @return void
	 */
	public function render_order_details( $order ) {
		if ( ! $order instanceof WC_Order ) {
			return;
		}

		$rows = $this->get_rows( $order );
		if ( ! $rows ) {
			return;
		}

		wc_get_template(
			'order/invoice-details.php',
			array(
				'order' => $order,
				'rows'  => $rows,
			),
			'bg-invoice-fields/',
			BGIF_DIR . 'templates/'
		);
	}
}
