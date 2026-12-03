<?php
/**
 * Validation and normalisation of Bulgarian company identifiers.
 *
 * Pure functions with no WooCommerce dependency, so the same rules are used by
 * the block checkout, the classic checkout and the admin order screen.
 *
 * @package BG_Invoice_Fields
 */

namespace BG_Invoice_Fields;

use WP_Error;

defined( 'ABSPATH' ) || exit;

/**
 * Validator for the invoice fields.
 */
final class Validator {

	/**
	 * Removes all whitespace, so "123 456 789" is accepted as "123456789".
	 *
	 * @param mixed $value Raw value.
	 * @return string
	 */
	public static function normalize_eik( $value ) {
		return (string) preg_replace( '/\s+/', '', (string) $value );
	}

	/**
	 * Removes whitespace and uppercases, so "bg 123456789" becomes "BG123456789".
	 *
	 * @param mixed $value Raw value.
	 * @return string
	 */
	public static function normalize_vat( $value ) {
		return strtoupper( self::normalize_eik( $value ) );
	}

	/**
	 * EIK (UIC / BULSTAT): exactly 9 digits (company) or 13 digits (branch).
	 *
	 * @param string $eik Normalised EIK.
	 * @return bool
	 */
	public static function is_valid_eik( $eik ) {
		return 1 === preg_match( '/^(\d{9}|\d{13})$/D', $eik );
	}

	/**
	 * Bulgarian VAT number: "BG" followed by 9 or 10 digits.
	 *
	 * @param string $vat Normalised VAT number.
	 * @return bool
	 */
	public static function is_valid_vat( $vat ) {
		return 1 === preg_match( '/^BG\d{9,10}$/D', $vat );
	}

	/**
	 * Error message for an invalid EIK.
	 *
	 * @return string
	 */
	public static function eik_error_message() {
		return __( 'EIK must contain exactly 9 or 13 digits.', 'bg-invoice-fields' );
	}

	/**
	 * Error message for an invalid VAT number.
	 *
	 * @return string
	 */
	public static function vat_error_message() {
		return __( 'The VAT number must start with BG followed by 9 or 10 digits.', 'bg-invoice-fields' );
	}

	/**
	 * Sanitises raw input for one field (used before validating and saving).
	 *
	 * @param string $key   Field key.
	 * @param mixed  $value Raw value (already unslashed).
	 * @return string
	 */
	public static function sanitize( $key, $value ) {
		if ( is_array( $value ) || is_object( $value ) ) {
			return '';
		}

		switch ( $key ) {
			case Fields::EIK:
				return self::normalize_eik( sanitize_text_field( $value ) );
			case Fields::VAT:
				return self::normalize_vat( sanitize_text_field( $value ) );
			default:
				return sanitize_text_field( $value );
		}
	}

	/**
	 * Validates a complete set of invoice values (classic checkout and admin).
	 *
	 * Fields are only checked when the customer asked for an invoice.
	 *
	 * @param bool                  $wants_invoice Whether an invoice was requested.
	 * @param array<string, string> $values        Sanitised values keyed by field key.
	 * @param Settings              $settings      Settings (for field labels in messages).
	 * @return WP_Error Empty WP_Error when everything is valid.
	 */
	public static function validate( $wants_invoice, array $values, Settings $settings ) {
		$errors = new WP_Error();

		if ( ! $wants_invoice ) {
			return $errors;
		}

		foreach ( Fields::invoice_keys() as $key ) {
			if ( Fields::is_required( $key ) && '' === ( $values[ $key ] ?? '' ) ) {
				$errors->add(
					'bgif_required_' . $key,
					/* translators: %s: field label, e.g. "Company name". */
					sprintf( __( '%s is a required field.', 'bg-invoice-fields' ), $settings->get_label( $key ) ),
					array( 'id' => Fields::input_name( $key ) )
				);
			}
		}

		$eik = $values[ Fields::EIK ] ?? '';
		if ( '' !== $eik && ! self::is_valid_eik( $eik ) ) {
			$errors->add( 'bgif_invalid_eik', self::eik_error_message(), array( 'id' => Fields::input_name( Fields::EIK ) ) );
		}

		$vat = $values[ Fields::VAT ] ?? '';
		if ( '' !== $vat && ! self::is_valid_vat( $vat ) ) {
			$errors->add( 'bgif_invalid_vat', self::vat_error_message(), array( 'id' => Fields::input_name( Fields::VAT ) ) );
		}

		return $errors;
	}
}
