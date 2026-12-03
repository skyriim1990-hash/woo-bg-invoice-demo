<?php
/**
 * Classic checkout integration ([woocommerce_checkout] shortcode).
 *
 * Flow:
 * 1. "woocommerce_after_checkout_billing_form" renders the fields.
 * 2. "woocommerce_after_checkout_validation" validates them (WP_Error).
 * 3. "woocommerce_checkout_create_order" saves them to the order.
 *
 * Nonce: WooCommerce verifies its own checkout nonce
 * ("woocommerce-process-checkout-nonce") in WC_Checkout::process_checkout()
 * before any of these hooks run, so $_POST is already verified here.
 *
 * @package BG_Invoice_Fields
 */

namespace BG_Invoice_Fields;

use WC_Checkout;
use WC_Order;
use WP_Error;

defined( 'ABSPATH' ) || exit;

/**
 * Adds the invoice fields to the classic checkout.
 */
final class Classic_Checkout {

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
		add_action( 'woocommerce_after_checkout_billing_form', array( $this, 'render_fields' ) );
		add_action( 'woocommerce_after_checkout_validation', array( $this, 'validate' ), 10, 2 );
		add_action( 'woocommerce_checkout_create_order', array( $this, 'save' ) );
	}

	/**
	 * Reads and sanitises the posted values.
	 *
	 * @return array{0: bool, 1: array<string, string>} [ wants invoice, values ].
	 */
	private function get_posted_data() {
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- Nonce verified by WC_Checkout::process_checkout().
		$wants_invoice = ! empty( $_POST[ Fields::input_name( Fields::WANTS_INVOICE ) ] );
		$values        = array();

		foreach ( Fields::invoice_keys() as $key ) {
			$name           = Fields::input_name( $key );
			$values[ $key ] = isset( $_POST[ $name ] ) ? Validator::sanitize( $key, wp_unslash( $_POST[ $name ] ) ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Sanitised in Validator::sanitize().
		}
		// phpcs:enable WordPress.Security.NonceVerification.Missing

		return array( $wants_invoice, $values );
	}

	/**
	 * Renders the checkbox and the fields after the billing form.
	 *
	 * @param WC_Checkout $checkout Checkout object (provides posted/saved values).
	 * @return void
	 */
	public function render_fields( $checkout ) {
		$toggle_name   = Fields::input_name( Fields::WANTS_INVOICE );
		$wants_invoice = (bool) $checkout->get_value( $toggle_name );
		?>
		<div class="bgif-invoice">
			<?php // Same markup as woocommerce_form_field() checkboxes, without the "(optional)" suffix. ?>
			<p class="form-row form-row-wide bgif-invoice__toggle" id="<?php echo esc_attr( $toggle_name . '_field' ); ?>">
				<label class="checkbox woocommerce-form__label woocommerce-form__label-for-checkbox">
					<input
						type="checkbox"
						class="input-checkbox woocommerce-form__input woocommerce-form__input-checkbox"
						name="<?php echo esc_attr( $toggle_name ); ?>"
						id="<?php echo esc_attr( $toggle_name ); ?>"
						value="1"
						<?php checked( $wants_invoice ); ?>
					/>
					<span><?php echo esc_html( $this->settings->get_label( Fields::WANTS_INVOICE ) ); ?></span>
				</label>
			</p>
			<?php // The "hidden" attribute is toggled by assets/js/classic-checkout.js. ?>
			<div class="bgif-invoice__fields" id="bgif-invoice-fields" <?php echo $wants_invoice ? '' : 'hidden'; ?>>
		<?php

		foreach ( Fields::invoice_keys() as $key ) {
			woocommerce_form_field(
				Fields::input_name( $key ),
				array(
					'type'              => 'text',
					'label'             => $this->settings->get_label( $key ),
					// Shows the asterisk / "(optional)". WooCommerce does not validate these
					// fields itself (they are not in WC()->checkout()->get_checkout_fields()).
					'required'          => Fields::is_required( $key ),
					'class'             => array( 'form-row-wide' ),
					'autocomplete'      => Fields::COMPANY === $key ? 'organization' : 'off',
					'custom_attributes' => array( 'maxlength' => Fields::ADDRESS === $key ? 200 : 120 ),
				),
				$checkout->get_value( Fields::input_name( $key ) )
			);
		}

		echo '</div></div>';

		// Enqueued from the render callback, so the script loads only on the classic checkout.
		wp_enqueue_script(
			'bgif-classic-checkout',
			BGIF_URL . 'assets/js/classic-checkout.js',
			array(),
			BGIF_VERSION,
			array(
				'in_footer' => true,
				'strategy'  => 'defer',
			)
		);
	}

	/**
	 * Validates the fields when the order is placed.
	 *
	 * @param array    $data   Posted checkout data (WooCommerce fields only).
	 * @param WP_Error $errors Errors; anything added here stops the checkout.
	 * @return void
	 */
	public function validate( $data, $errors ) {
		list( $wants_invoice, $values ) = $this->get_posted_data();

		$result = Validator::validate( $wants_invoice, $values, $this->settings );

		foreach ( $result->get_error_codes() as $code ) {
			$errors->add( $code, $result->get_error_message( $code ), $result->get_error_data( $code ) );
		}
	}

	/**
	 * Saves the fields to the new order (WooCommerce saves the order afterwards).
	 *
	 * @param WC_Order $order Order being created.
	 * @return void
	 */
	public function save( $order ) {
		list( $wants_invoice, $values ) = $this->get_posted_data();

		Order_Data::set( $order, $wants_invoice, $values );
	}
}
