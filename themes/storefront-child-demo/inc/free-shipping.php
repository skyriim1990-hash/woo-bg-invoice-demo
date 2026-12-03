<?php
/**
 * Free shipping features:
 * 1. "You are X away from free shipping" bar on the cart page.
 * 2. Paid shipping methods are hidden once free shipping is available.
 *
 * The threshold is read from the "Free shipping" method of the shipping zone
 * that matches the customer, so it always follows WooCommerce settings.
 *
 * Works with both cart types:
 * - Classic cart ([woocommerce_cart]): rendered on "woocommerce_before_cart_table".
 *   It sits inside the cart form, so WooCommerce's AJAX "Update cart" refreshes it.
 * - Cart block: prepended to the block HTML via "render_block_woocommerce/cart".
 *   The block updates the cart client-side, so a small script listens to the
 *   "wc/store/cart" data store and recalculates the bar.
 *
 * @package storefront-child-demo
 */

defined( 'ABSPATH' ) || exit;

/**
 * Finds the free shipping rule for the current customer.
 *
 * Only methods that can be unlocked by order value alone are considered
 * ("A minimum order amount" or "A minimum order amount OR a coupon").
 *
 * @return array{threshold: float, ignore_discounts: bool}|null Null when there is no such rule.
 */
function scdemo_get_free_shipping_rule() {
	if ( ! WC()->cart ) {
		return null;
	}

	$packages = WC()->cart->get_shipping_packages();
	$package  = $packages[0] ?? array();

	// Empty cart: WooCommerce still needs a destination to resolve the zone.
	if ( empty( $package['destination'] ) ) {
		$package['destination'] = array(
			'country'  => WC()->customer ? WC()->customer->get_shipping_country() : WC()->countries->get_base_country(),
			'state'    => WC()->customer ? WC()->customer->get_shipping_state() : WC()->countries->get_base_state(),
			'postcode' => WC()->customer ? WC()->customer->get_shipping_postcode() : WC()->countries->get_base_postcode(),
		);
	}

	$zone = WC_Shipping_Zones::get_zone_matching_package( $package );
	$rule = null;

	foreach ( $zone->get_shipping_methods( true ) as $method ) {
		if ( 'free_shipping' !== $method->id || ! in_array( $method->requires, array( 'min_amount', 'either' ), true ) ) {
			continue;
		}

		$threshold = (float) wc_format_decimal( $method->min_amount );

		if ( $threshold > 0 && ( null === $rule || $threshold < $rule['threshold'] ) ) {
			$rule = array(
				'threshold'        => $threshold,
				'ignore_discounts' => 'yes' === $method->ignore_discounts,
			);
		}
	}

	/**
	 * Filters the free shipping rule used by the progress bar.
	 *
	 * Return null to hide the bar, or an array with "threshold" and
	 * "ignore_discounts" to force a custom value.
	 *
	 * @param array|null $rule Rule found in the matching shipping zone.
	 */
	return apply_filters( 'scdemo_free_shipping_rule', $rule );
}

/**
 * Cart amount compared against the threshold.
 *
 * Mirrors WC_Shipping_Free_Shipping::is_available(): displayed subtotal,
 * minus discounts unless the method is set to ignore them.
 *
 * @param bool $ignore_discounts Whether coupons should be ignored.
 * @return float
 */
function scdemo_get_free_shipping_cart_amount( $ignore_discounts ) {
	$cart  = WC()->cart;
	$total = (float) $cart->get_displayed_subtotal();

	if ( ! $ignore_discounts ) {
		$total -= (float) $cart->get_discount_total();

		if ( $cart->display_prices_including_tax() ) {
			$total -= (float) $cart->get_discount_tax();
		}
	}

	return round( $total, wc_get_price_decimals() );
}

/**
 * Translatable messages, shared by PHP and JavaScript.
 *
 * @return array{remaining: string, reached: string}
 */
function scdemo_get_free_shipping_messages() {
	return array(
		/* translators: %s: remaining amount, e.g. "12,50 €". */
		'remaining' => __( 'You are %s away from free shipping.', 'storefront-child-demo' ),
		'reached'   => __( 'Your order qualifies for free shipping.', 'storefront-child-demo' ),
	);
}

/**
 * Builds the bar HTML for the current cart.
 *
 * The wrapper is always printed (hidden when the cart is empty) so the
 * block-cart script has an element to update.
 *
 * @return string Escaped HTML, or an empty string when there is no free shipping rule.
 */
function scdemo_get_free_shipping_bar_html() {
	$rule = scdemo_get_free_shipping_rule();

	if ( null === $rule ) {
		return '';
	}

	$amount    = scdemo_get_free_shipping_cart_amount( $rule['ignore_discounts'] );
	$remaining = max( 0, $rule['threshold'] - $amount );
	$progress  = min( 100, (int) floor( $amount / $rule['threshold'] * 100 ) );
	$messages  = scdemo_get_free_shipping_messages();
	$is_empty  = WC()->cart->is_empty();

	$message = $remaining > 0
		? sprintf( esc_html( $messages['remaining'] ), '<strong>' . wc_price( $remaining ) . '</strong>' )
		: esc_html( $messages['reached'] );

	ob_start();
	?>
	<div
		class="scdemo-free-shipping<?php echo $remaining > 0 ? '' : ' is-reached'; ?>"
		data-threshold="<?php echo esc_attr( $rule['threshold'] ); ?>"
		data-ignore-discounts="<?php echo esc_attr( $rule['ignore_discounts'] ? '1' : '0' ); ?>"
		role="status"
		aria-live="polite"
		<?php echo $is_empty ? 'hidden' : ''; ?>
	>
		<p class="scdemo-free-shipping__message"><?php echo wp_kses_post( $message ); ?></p>
		<div class="scdemo-free-shipping__track" aria-hidden="true">
			<span class="scdemo-free-shipping__fill" style="width: <?php echo esc_attr( $progress ); ?>%"></span>
		</div>
	</div>
	<?php
	return (string) ob_get_clean();
}

/**
 * Classic cart: prints the bar above the cart table.
 *
 * @return void
 */
function scdemo_render_free_shipping_bar_classic() {
	echo scdemo_get_free_shipping_bar_html(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped while building.
}
add_action( 'woocommerce_before_cart_table', 'scdemo_render_free_shipping_bar_classic' );

/**
 * Cart block: prepends the bar and loads the script that keeps it in sync.
 *
 * Enqueueing here (instead of on every page) means the script is printed
 * only when the cart block is actually rendered.
 *
 * @param string $block_content Rendered block HTML.
 * @return string
 */
function scdemo_render_free_shipping_bar_block( $block_content ) {
	$bar = scdemo_get_free_shipping_bar_html();

	if ( '' === $bar ) {
		return $block_content;
	}

	$asset = 'assets/js/free-shipping-bar.js';
	wp_enqueue_script(
		'scdemo-free-shipping-bar',
		SCDEMO_URI . '/' . $asset,
		array( 'wp-data', 'wc-blocks-data-store' ),
		SCDEMO_VERSION,
		array(
			'in_footer' => true,
			'strategy'  => 'defer',
		)
	);
	wp_add_inline_script(
		'scdemo-free-shipping-bar',
		'window.scdemoFreeShipping = ' . wp_json_encode(
			array(
				'inclTax'  => WC()->cart->display_prices_including_tax(),
				'messages' => scdemo_get_free_shipping_messages(),
			)
		) . ';',
		'before'
	);

	return $bar . $block_content;
}
add_filter( 'render_block_woocommerce/cart', 'scdemo_render_free_shipping_bar_block' );

/**
 * Loads the bar styles on the cart page only.
 *
 * @return void
 */
function scdemo_enqueue_free_shipping_bar_style() {
	if ( ! is_cart() ) {
		return;
	}

	$asset = 'assets/css/free-shipping-bar.css';
	wp_enqueue_style(
		'scdemo-free-shipping-bar',
		SCDEMO_URI . '/' . $asset,
		array( 'storefront-child-style' ),
		SCDEMO_VERSION
	);
}
add_action( 'wp_enqueue_scripts', 'scdemo_enqueue_free_shipping_bar_style', 40 );

/**
 * Hides paid shipping methods when free shipping is available.
 *
 * Without this, WooCommerce keeps the method the customer chose earlier
 * (e.g. the 5,90 € courier) even after the cart crosses the free shipping
 * threshold, so the bar says "free" while the totals still charge shipping.
 *
 * Local pickup is kept, because it is a different service, not a paid
 * alternative. Disable the whole behaviour with:
 *
 *     add_filter( 'scdemo_hide_paid_rates_when_free', '__return_false' );
 *
 * @param array<string, WC_Shipping_Rate> $rates Rates for one shipping package.
 * @return array<string, WC_Shipping_Rate>
 */
function scdemo_hide_paid_rates_when_free( $rates ) {
	/**
	 * Filters whether paid rates are hidden when free shipping is available.
	 *
	 * @param bool $hide Default true.
	 */
	if ( ! apply_filters( 'scdemo_hide_paid_rates_when_free', true ) ) {
		return $rates;
	}

	$has_free_shipping = false;
	foreach ( $rates as $rate ) {
		if ( 'free_shipping' === $rate->get_method_id() ) {
			$has_free_shipping = true;
			break;
		}
	}

	if ( ! $has_free_shipping ) {
		return $rates;
	}

	$keep = array( 'free_shipping', 'local_pickup', 'pickup_location' );

	return array_filter(
		$rates,
		static function ( $rate ) use ( $keep ) {
			return in_array( $rate->get_method_id(), $keep, true );
		}
	);
}
add_filter( 'woocommerce_package_rates', 'scdemo_hide_paid_rates_when_free', 100 );
