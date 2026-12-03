<?php
/**
 * "Invoice details" on the admin order screen (view + edit).
 *
 * Rendered in the billing column of the order data meta box. It follows the
 * markup WooCommerce uses for addresses: "div.address" is the read-only view
 * and "div.edit_address" the form, so the existing pencil icon of the billing
 * column toggles both. Works on the HPOS and the legacy order screen.
 *
 * @package BG_Invoice_Fields
 */

namespace BG_Invoice_Fields;

use WC_Admin_Meta_Boxes;
use WC_Order;

defined( 'ABSPATH' ) || exit;

/**
 * Admin order screen integration.
 */
final class Order_Admin {

	/**
	 * Nonce action and field name.
	 */
	const NONCE_ACTION = 'bgif_save_order_invoice';
	const NONCE_NAME   = 'bgif_order_nonce';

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
		add_action( 'woocommerce_admin_order_data_after_billing_address', array( $this, 'render' ) );
		add_action( 'woocommerce_process_shop_order_meta', array( $this, 'save' ), 20, 2 );

		// WooCommerce lists additional checkout fields in the shipping column on its own.
		// This plugin shows them in the billing column, so remove the duplicate.
		add_filter( 'woocommerce_admin_shipping_fields', array( $this, 'remove_core_duplicates' ), 20 );
	}

	/**
	 * Removes this plugin's fields from the core "additional fields" list.
	 *
	 * @param array $fields Admin shipping fields.
	 * @return array
	 */
	public function remove_core_duplicates( $fields ) {
		foreach ( Fields::all_keys() as $key ) {
			unset( $fields[ Fields::id( $key ) ] );
		}

		return $fields;
	}

	/**
	 * Renders the view and the edit form.
	 *
	 * @param WC_Order $order Order being edited.
	 * @return void
	 */
	public function render( $order ) {
		if ( ! $order instanceof WC_Order ) {
			return;
		}

		$wants_invoice = Order_Data::wants_invoice( $order );
		$values        = Order_Data::get_values( $order );
		?>
		<div class="bgif-admin" style="clear: both; padding-top: 1em;">
			<h3><?php esc_html_e( 'Invoice details', 'bg-invoice-fields' ); ?></h3>

			<div class="address">
				<?php if ( ! $wants_invoice ) : ?>
					<p class="none_set"><?php esc_html_e( 'No invoice requested.', 'bg-invoice-fields' ); ?></p>
				<?php else : ?>
					<?php foreach ( Fields::invoice_keys() as $key ) : ?>
						<?php if ( '' !== $values[ $key ] ) : ?>
							<p>
								<?php // WooCommerce admin CSS makes <strong> a block element inside address columns, so no <br> is needed. ?>
								<strong><?php echo esc_html( $this->settings->get_label( $key ) ); ?>:</strong>
								<?php echo esc_html( $values[ $key ] ); ?>
							</p>
						<?php endif; ?>
					<?php endforeach; ?>
				<?php endif; ?>
			</div>

			<div class="edit_address">
				<?php wp_nonce_field( self::NONCE_ACTION, self::NONCE_NAME ); ?>
				<p class="form-field form-field-wide">
					<label>
						<?php // WooCommerce admin CSS sets "width: 100%" on inputs in the order columns, which would stretch a checkbox into a bar. ?>
						<input type="checkbox" style="width: auto;" name="<?php echo esc_attr( Fields::input_name( Fields::WANTS_INVOICE ) ); ?>" value="1" <?php checked( $wants_invoice ); ?> />
						<?php echo esc_html( $this->settings->get_label( Fields::WANTS_INVOICE ) ); ?>
					</label>
				</p>
				<?php foreach ( Fields::invoice_keys() as $key ) : ?>
					<p class="form-field form-field-wide">
						<label for="<?php echo esc_attr( Fields::input_name( $key ) ); ?>"><?php echo esc_html( $this->settings->get_label( $key ) ); ?></label>
						<input
							type="text"
							id="<?php echo esc_attr( Fields::input_name( $key ) ); ?>"
							name="<?php echo esc_attr( Fields::input_name( $key ) ); ?>"
							value="<?php echo esc_attr( $values[ $key ] ); ?>"
						/>
					</p>
				<?php endforeach; ?>
			</div>
		</div>
		<?php
	}

	/**
	 * Saves the edit form.
	 *
	 * Security: own nonce + capability check. Invalid values are not saved;
	 * the error is shown through WooCommerce's meta box error notices.
	 *
	 * @param int           $order_id Order ID.
	 * @param WC_Order|null $order    Order (passed on the HPOS screen).
	 * @return void
	 */
	public function save( $order_id, $order = null ) {
		if ( ! isset( $_POST[ self::NONCE_NAME ] ) || ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST[ self::NONCE_NAME ] ) ), self::NONCE_ACTION ) ) {
			return;
		}

		if ( ! current_user_can( 'edit_shop_orders' ) ) {
			return;
		}

		$order = $order instanceof WC_Order ? $order : wc_get_order( $order_id );
		if ( ! $order instanceof WC_Order ) {
			return;
		}

		$wants_invoice = ! empty( $_POST[ Fields::input_name( Fields::WANTS_INVOICE ) ] );
		$values        = array();

		foreach ( Fields::invoice_keys() as $key ) {
			$name           = Fields::input_name( $key );
			$values[ $key ] = isset( $_POST[ $name ] ) ? Validator::sanitize( $key, wp_unslash( $_POST[ $name ] ) ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Sanitised in Validator::sanitize().
		}

		$errors = Validator::validate( $wants_invoice, $values, $this->settings );

		if ( $errors->has_errors() ) {
			foreach ( $errors->get_error_messages() as $message ) {
				WC_Admin_Meta_Boxes::add_error(
					/* translators: %s: validation error message. */
					sprintf( __( 'Invoice details were not saved: %s', 'bg-invoice-fields' ), $message )
				);
			}
			return;
		}

		Order_Data::set( $order, $wants_invoice, $values );
		$order->save();
	}
}
