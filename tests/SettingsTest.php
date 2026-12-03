<?php
/**
 * Tests for the settings: defaults, labels and sanitisation.
 *
 * @package BG_Invoice_Fields
 */

namespace BG_Invoice_Fields\Tests;

use BG_Invoice_Fields\Fields;
use BG_Invoice_Fields\Settings;
use PHPUnit\Framework\TestCase;

/**
 * Settings tests.
 */
final class SettingsTest extends TestCase {

	/**
	 * Resets the stubbed options before each test.
	 */
	protected function setUp(): void {
		$GLOBALS['bgif_test_options'] = array();
	}

	/**
	 * Without saved settings the fields are enabled.
	 */
	public function test_enabled_by_default() {
		$this->assertTrue( ( new Settings() )->is_enabled() );
	}

	/**
	 * A saved "no" switches the checkout fields off.
	 */
	public function test_can_be_disabled() {
		$GLOBALS['bgif_test_options'][ Settings::OPTION ] = array( 'enabled' => 'no' );

		$this->assertFalse( ( new Settings() )->is_enabled() );
	}

	/**
	 * An empty label falls back to the default text.
	 */
	public function test_label_falls_back_to_default() {
		$settings = new Settings();

		$this->assertSame( 'Company name', $settings->get_label( Fields::COMPANY ) );
	}

	/**
	 * A custom label replaces only that field's label.
	 */
	public function test_custom_label_overrides_default() {
		$GLOBALS['bgif_test_options'][ Settings::OPTION ] = array( 'label_mol' => 'Representative' );
		$settings = new Settings();

		$this->assertSame( 'Representative', $settings->get_label( Fields::MOL ) );
		$this->assertSame( 'EIK / BULSTAT', $settings->get_label( Fields::EIK ) );
	}

	/**
	 * Unknown keys are dropped, labels are sanitised, a missing "enabled" means "no".
	 */
	public function test_sanitize_is_a_whitelist() {
		$result = ( new Settings() )->sanitize(
			array(
				'label_company' => '<b>My firm</b>',
				'evil'          => 'x',
			)
		);

		$this->assertSame( 'My firm', $result['label_company'] );
		$this->assertSame( 'no', $result['enabled'] );
		$this->assertArrayNotHasKey( 'evil', $result );
		$this->assertSame( '', $result['label_eik'] );
	}

	/**
	 * Only the exact value "yes" enables the feature.
	 */
	public function test_sanitize_enabled_flag() {
		$settings = new Settings();

		$this->assertSame( 'yes', $settings->sanitize( array( 'enabled' => 'yes' ) )['enabled'] );
		$this->assertSame( 'no', $settings->sanitize( array( 'enabled' => '1' ) )['enabled'] );
	}

	/**
	 * Non-array input (tampered form) yields safe defaults.
	 */
	public function test_sanitize_non_array_input() {
		$result = ( new Settings() )->sanitize( 'garbage' );

		$this->assertSame( 'no', $result['enabled'] );
	}
}
