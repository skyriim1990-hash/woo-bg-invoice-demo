<?php
/**
 * Uninstall: removes the plugin settings.
 *
 * Invoice details stored on orders are intentionally kept: they are part of
 * the order history and may be needed for accounting.
 *
 * @package BG_Invoice_Fields
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

delete_option( 'bgif_settings' );
