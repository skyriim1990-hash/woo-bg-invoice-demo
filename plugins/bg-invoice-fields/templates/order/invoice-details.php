<?php
/**
 * Invoice details on the "Order received" and "View order" pages.
 *
 * Override by copying to yourtheme/bg-invoice-fields/order/invoice-details.php.
 *
 * @package BG_Invoice_Fields
 * @version 1.0.0
 *
 * @var WC_Order              $order Order.
 * @var array<string, string> $rows  Label => value.
 */

defined( 'ABSPATH' ) || exit;
?>
<section class="woocommerce-customer-details bgif-invoice-details">
	<h2 class="woocommerce-column__title"><?php esc_html_e( 'Invoice details', 'bg-invoice-fields' ); ?></h2>
	<table class="woocommerce-table shop_table bgif-invoice-details__table">
		<tbody>
			<?php foreach ( $rows as $bgif_label => $bgif_value ) : ?>
				<tr>
					<th scope="row"><?php echo esc_html( $bgif_label ); ?></th>
					<td><?php echo esc_html( $bgif_value ); ?></td>
				</tr>
			<?php endforeach; ?>
		</tbody>
	</table>
</section>
