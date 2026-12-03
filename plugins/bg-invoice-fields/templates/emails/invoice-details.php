<?php
/**
 * Invoice details in HTML emails.
 *
 * Override by copying to yourtheme/bg-invoice-fields/emails/invoice-details.php.
 *
 * @package BG_Invoice_Fields
 * @version 1.0.0
 *
 * @var WC_Order              $order         Order.
 * @var array<string, string> $rows          Label => value.
 * @var bool                  $sent_to_admin Whether the email goes to the admin.
 */

defined( 'ABSPATH' ) || exit;
?>
<h2><?php esc_html_e( 'Invoice details', 'bg-invoice-fields' ); ?></h2>
<table cellspacing="0" cellpadding="6" border="1" style="width: 100%; margin-bottom: 40px; border-collapse: collapse; border-color: #e5e5e5;">
	<tbody>
		<?php foreach ( $rows as $bgif_label => $bgif_value ) : ?>
			<tr>
				<th scope="row" style="text-align: left; width: 40%;"><?php echo esc_html( $bgif_label ); ?></th>
				<td style="text-align: left;"><?php echo esc_html( $bgif_value ); ?></td>
			</tr>
		<?php endforeach; ?>
	</tbody>
</table>
