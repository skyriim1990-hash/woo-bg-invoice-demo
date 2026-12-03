<?php
/**
 * Tests for the field definitions (keys, ids, meta keys, input names).
 *
 * @package BG_Invoice_Fields
 */

namespace BG_Invoice_Fields\Tests;

use BG_Invoice_Fields\Fields;
use PHPUnit\Framework\TestCase;

/**
 * Fields tests.
 */
final class FieldsTest extends TestCase {

	/**
	 * The checkbox is not an invoice field, but it is one of all the fields.
	 */
	public function test_key_lists() {
		$this->assertSame( array( 'company', 'eik', 'vat-number', 'mol', 'address' ), Fields::invoice_keys() );
		$this->assertSame( 'wants-invoice', Fields::all_keys()[0] );
		$this->assertCount( 6, Fields::all_keys() );
	}

	/**
	 * Only the VAT number is optional.
	 */
	public function test_required_fields() {
		$this->assertTrue( Fields::is_required( Fields::COMPANY ) );
		$this->assertTrue( Fields::is_required( Fields::EIK ) );
		$this->assertTrue( Fields::is_required( Fields::MOL ) );
		$this->assertTrue( Fields::is_required( Fields::ADDRESS ) );
		$this->assertFalse( Fields::is_required( Fields::VAT ) );
	}

	/**
	 * The meta key follows WooCommerce's format for additional checkout fields,
	 * so the block and the classic checkout store data in the same place.
	 */
	public function test_meta_key_matches_the_woocommerce_additional_fields_format() {
		$this->assertSame( 'bg-invoice-fields/vat-number', Fields::id( Fields::VAT ) );
		$this->assertSame( '_wc_other/bg-invoice-fields/vat-number', Fields::meta_key( Fields::VAT ) );
	}

	/**
	 * Classic checkout input names use underscores.
	 */
	public function test_input_names() {
		$this->assertSame( 'bgif_vat_number', Fields::input_name( Fields::VAT ) );
		$this->assertSame( 'bgif_wants_invoice', Fields::input_name( Fields::WANTS_INVOICE ) );
	}
}
