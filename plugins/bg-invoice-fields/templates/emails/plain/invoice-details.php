<?php
/**
 * Invoice details in plain text emails.
 *
 * Override by copying to yourtheme/bg-invoice-fields/emails/plain/invoice-details.php.
 *
 * @package BG_Invoice_Fields
 * @version 1.0.0
 *
 * @var WC_Order              $order         Order.
 * @var array<string, string> $rows          Label => value.
 * @var bool                  $sent_to_admin Whether the email goes to the admin.
 */

defined( 'ABSPATH' ) || exit;

echo "\n" . esc_html( wc_strtoupper( __( 'Invoice details', 'bg-invoice-fields' ) ) ) . "\n\n";

foreach ( $rows as $bgif_label => $bgif_value ) {
	echo esc_html( $bgif_label ) . ': ' . esc_html( $bgif_value ) . "\n";
}

echo "\n";
