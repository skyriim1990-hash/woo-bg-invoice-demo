<?php
/**
 * Tests for the EIK / VAT number validation and normalisation.
 *
 * @package BG_Invoice_Fields
 */

namespace BG_Invoice_Fields\Tests;

use BG_Invoice_Fields\Fields;
use BG_Invoice_Fields\Settings;
use BG_Invoice_Fields\Validator;
use PHPUnit\Framework\TestCase;

/**
 * Validator tests.
 */
final class ValidatorTest extends TestCase {

	/**
	 * Valid EIK values.
	 *
	 * @return array<string, array{0: string}>
	 */
	public static function valid_eik_provider() {
		return array(
			'9 digits (company)' => array( '123456789' ),
			'13 digits (branch)' => array( '1234567890123' ),
			'leading zeros'      => array( '000000001' ),
		);
	}

	/**
	 * Invalid EIK values.
	 *
	 * @return array<string, array{0: string}>
	 */
	public static function invalid_eik_provider() {
		return array(
			'empty'               => array( '' ),
			'8 digits'            => array( '12345678' ),
			'10 digits'           => array( '1234567890' ),
			'12 digits'           => array( '123456789012' ),
			'14 digits'           => array( '12345678901234' ),
			'letters'             => array( '12345678A' ),
			'dash'                => array( '12-34' ),
			'inner space'         => array( '123 456 789' ),
			'trailing newline'    => array( "123456789\n" ),
			'country prefix'      => array( 'BG123456789' ),
			'Arabic-Indic digits' => array( '١٢٣٤٥٦٧٨٩' ),
		);
	}

	/**
	 * Valid VAT numbers.
	 *
	 * @return array<string, array{0: string}>
	 */
	public static function valid_vat_provider() {
		return array(
			'BG + 9 digits'  => array( 'BG123456789' ),
			'BG + 10 digits' => array( 'BG1234567890' ),
		);
	}

	/**
	 * Invalid VAT numbers.
	 *
	 * @return array<string, array{0: string}>
	 */
	public static function invalid_vat_provider() {
		return array(
			'empty'            => array( '' ),
			'no prefix'        => array( '123456789' ),
			'8 digits'         => array( 'BG12345678' ),
			'11 digits'        => array( 'BG12345678901' ),
			'other country'    => array( 'DE123456789' ),
			'letter in number' => array( 'BG12345678A' ),
			'lowercase prefix' => array( 'bg123456789' ),
			'trailing newline' => array( "BG123456789\n" ),
		);
	}

	/**
	 * Runs once per data set of valid_eik_provider().
	 *
	 * @dataProvider valid_eik_provider
	 *
	 * @param string $eik EIK.
	 */
	public function test_valid_eik_is_accepted( $eik ) {
		$this->assertTrue( Validator::is_valid_eik( $eik ) );
	}

	/**
	 * Runs once per data set of invalid_eik_provider().
	 *
	 * @dataProvider invalid_eik_provider
	 *
	 * @param string $eik EIK.
	 */
	public function test_invalid_eik_is_rejected( $eik ) {
		$this->assertFalse( Validator::is_valid_eik( $eik ) );
	}

	/**
	 * Runs once per data set of valid_vat_provider().
	 *
	 * @dataProvider valid_vat_provider
	 *
	 * @param string $vat VAT number.
	 */
	public function test_valid_vat_is_accepted( $vat ) {
		$this->assertTrue( Validator::is_valid_vat( $vat ) );
	}

	/**
	 * Runs once per data set of invalid_vat_provider().
	 *
	 * @dataProvider invalid_vat_provider
	 *
	 * @param string $vat VAT number.
	 */
	public function test_invalid_vat_is_rejected( $vat ) {
		$this->assertFalse( Validator::is_valid_vat( $vat ) );
	}

	/**
	 * Whitespace is removed, so a number typed with spaces becomes valid.
	 */
	public function test_normalize_eik_removes_all_whitespace() {
		$this->assertSame( '123456789', Validator::normalize_eik( " 123 456\t789\n" ) );
		$this->assertTrue( Validator::is_valid_eik( Validator::normalize_eik( '123 456 789' ) ) );
	}

	/**
	 * The VAT number is also upper-cased.
	 */
	public function test_normalize_vat_removes_whitespace_and_uppercases() {
		$this->assertSame( 'BG123456789', Validator::normalize_vat( 'bg 123 456 789' ) );
		$this->assertTrue( Validator::is_valid_vat( Validator::normalize_vat( 'bg 123456789' ) ) );
	}

	/**
	 * Sanitising an EIK also normalises it.
	 */
	public function test_sanitize_normalizes_eik_and_vat() {
		$this->assertSame( '123456789', Validator::sanitize( Fields::EIK, ' 123 456 789 ' ) );
		$this->assertSame( 'BG123456789', Validator::sanitize( Fields::VAT, 'bg 123456789' ) );
	}

	/**
	 * Free-text fields lose HTML tags and surrounding whitespace.
	 */
	public function test_sanitize_strips_tags_from_text_fields() {
		$this->assertSame( 'Acme Ltd', Validator::sanitize( Fields::COMPANY, '  <b>Acme</b> Ltd ' ) );
		$this->assertSame( 'alert(1)', Validator::sanitize( Fields::MOL, '<script>alert(1)</script>' ) );
	}

	/**
	 * A posted array (e.g. name[]=x) must never reach the order.
	 */
	public function test_sanitize_rejects_arrays_and_objects() {
		$this->assertSame( '', Validator::sanitize( Fields::COMPANY, array( 'x' ) ) );
		$this->assertSame( '', Validator::sanitize( Fields::EIK, new \stdClass() ) );
	}

	/**
	 * Nothing is validated when no invoice is requested.
	 */
	public function test_validate_passes_when_no_invoice_requested() {
		$errors = Validator::validate(
			false,
			array(
				Fields::EIK => 'not-a-number',
				Fields::VAT => 'garbage',
			),
			new Settings()
		);

		$this->assertFalse( $errors->has_errors() );
	}

	/**
	 * Company, EIK, MOL and address are required; the VAT number is optional.
	 */
	public function test_validate_requires_the_right_fields_when_invoice_requested() {
		$errors = Validator::validate( true, array(), new Settings() );

		$this->assertEqualsCanonicalizing(
			array(
				'bgif_required_company',
				'bgif_required_eik',
				'bgif_required_mol',
				'bgif_required_address',
			),
			$errors->get_error_codes()
		);
	}

	/**
	 * A complete valid set passes, with or without the optional VAT number.
	 */
	public function test_validate_accepts_complete_valid_data() {
		$values = array(
			Fields::COMPANY => 'Test Firm EOOD',
			Fields::EIK     => '123456789',
			Fields::VAT     => '',
			Fields::MOL     => 'Ivan Testov',
			Fields::ADDRESS => 'Plovdiv, Testova 5',
		);

		$this->assertFalse( Validator::validate( true, $values, new Settings() )->has_errors() );

		$values[ Fields::VAT ] = 'BG123456789';
		$this->assertFalse( Validator::validate( true, $values, new Settings() )->has_errors() );
	}

	/**
	 * An invalid EIK is reported and tied to its input field.
	 */
	public function test_validate_reports_invalid_eik_with_field_id() {
		$values = array(
			Fields::COMPANY => 'Test Firm EOOD',
			Fields::EIK     => '12-34',
			Fields::MOL     => 'Ivan Testov',
			Fields::ADDRESS => 'Plovdiv, Testova 5',
		);

		$errors = Validator::validate( true, $values, new Settings() );

		$this->assertSame( array( 'bgif_invalid_eik' ), $errors->get_error_codes() );
		$this->assertSame( array( 'id' => 'bgif_eik' ), $errors->get_error_data( 'bgif_invalid_eik' ) );
	}

	/**
	 * A filled-in VAT number must be valid even though it is optional.
	 */
	public function test_validate_reports_invalid_optional_vat() {
		$values = array(
			Fields::COMPANY => 'Test Firm EOOD',
			Fields::EIK     => '123456789',
			Fields::VAT     => 'BG123',
			Fields::MOL     => 'Ivan Testov',
			Fields::ADDRESS => 'Plovdiv, Testova 5',
		);

		$errors = Validator::validate( true, $values, new Settings() );

		$this->assertSame( array( 'bgif_invalid_vat' ), $errors->get_error_codes() );
	}
}
