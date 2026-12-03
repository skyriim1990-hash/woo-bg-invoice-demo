<?php
/**
 * Trust badges (delivery, returns, payment) under the "Add to cart" button.
 *
 * Hooked to "woocommerce_after_add_to_cart_form", which fires for simple,
 * variable, grouped and external products, and only when the product can be
 * bought (no badges under an out-of-stock notice).
 *
 * Texts are generic on purpose; change them with the "scdemo_trust_badges" filter:
 *
 *     add_filter( 'scdemo_trust_badges', function ( $badges ) {
 *         $badges['delivery']['text'] = 'Next-day delivery with Speedy.';
 *         unset( $badges['payment'] );
 *         return $badges;
 *     } );
 *
 * @package storefront-child-demo
 */

defined( 'ABSPATH' ) || exit;

/**
 * Returns the list of trust badges.
 *
 * @return array<string, array{icon: string, title: string, text: string}>
 */
function scdemo_get_trust_badges() {
	$badges = array(
		'delivery' => array(
			'icon'  => 'truck',
			'title' => __( 'Delivery across Bulgaria', 'storefront-child-demo' ),
			'text'  => __( 'To your address or to a courier office.', 'storefront-child-demo' ),
		),
		'returns'  => array(
			'icon'  => 'return',
			'title' => __( 'Easy returns', 'storefront-child-demo' ),
			'text'  => __( '14 days to change your mind.', 'storefront-child-demo' ),
		),
		'payment'  => array(
			'icon'  => 'wallet',
			'title' => __( 'Pay on delivery', 'storefront-child-demo' ),
			'text'  => __( 'Pay in cash when you receive your order.', 'storefront-child-demo' ),
		),
	);

	/**
	 * Filters the trust badges shown on the single product page.
	 *
	 * Each badge has "icon" (truck|return|wallet|shield), "title" and "text".
	 *
	 * @param array $badges Badges keyed by an identifier.
	 */
	return (array) apply_filters( 'scdemo_trust_badges', $badges );
}

/**
 * Inline SVG icons (stroke-based, inherit the text colour).
 *
 * @param string $name Icon name.
 * @return string SVG markup or an empty string for unknown icons.
 */
function scdemo_get_trust_icon( $name ) {
	$paths = array(
		'truck'  => '<path d="M3 6h11v9H3z"/><path d="M14 9h4l3 3v3h-7z"/><circle cx="7" cy="17.5" r="1.5"/><circle cx="17" cy="17.5" r="1.5"/>',
		'return' => '<path d="M9 14 4 9l5-5"/><path d="M4 9h11a5 5 0 0 1 0 10h-3"/>',
		'wallet' => '<rect x="3" y="6" width="18" height="13" rx="2"/><path d="M3 10h18"/><path d="M16 15h2"/>',
		'shield' => '<path d="M12 3 5 6v6c0 4 3 7 7 9 4-2 7-5 7-9V6z"/><path d="m9 12 2 2 4-4"/>',
	);

	if ( ! isset( $paths[ $name ] ) ) {
		return '';
	}

	return '<svg class="scdemo-trust__icon" viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">' . $paths[ $name ] . '</svg>';
}

/**
 * Allowed SVG markup for wp_kses().
 *
 * @return array<string, array<string, bool>>
 */
function scdemo_svg_allowed_html() {
	$common = array(
		'd'      => true,
		'x'      => true,
		'y'      => true,
		'cx'     => true,
		'cy'     => true,
		'r'      => true,
		'rx'     => true,
		'width'  => true,
		'height' => true,
	);

	return array(
		'svg'    => array(
			'class'           => true,
			'viewbox'         => true,
			'width'           => true,
			'height'          => true,
			'fill'            => true,
			'stroke'          => true,
			'stroke-width'    => true,
			'stroke-linecap'  => true,
			'stroke-linejoin' => true,
			'aria-hidden'     => true,
			'focusable'       => true,
		),
		'path'   => $common,
		'circle' => $common,
		'rect'   => $common,
	);
}

/**
 * Prints the trust badges.
 *
 * @return void
 */
function scdemo_render_trust_badges() {
	$badges = scdemo_get_trust_badges();

	if ( empty( $badges ) ) {
		return;
	}
	?>
	<ul class="scdemo-trust" aria-label="<?php esc_attr_e( 'Why shop with us', 'storefront-child-demo' ); ?>">
		<?php foreach ( $badges as $key => $badge ) : ?>
			<li class="scdemo-trust__item scdemo-trust__item--<?php echo esc_attr( $key ); ?>">
				<?php echo wp_kses( scdemo_get_trust_icon( $badge['icon'] ?? '' ), scdemo_svg_allowed_html() ); ?>
				<span class="scdemo-trust__body">
					<strong class="scdemo-trust__title"><?php echo esc_html( $badge['title'] ?? '' ); ?></strong>
					<span class="scdemo-trust__text"><?php echo esc_html( $badge['text'] ?? '' ); ?></span>
				</span>
			</li>
		<?php endforeach; ?>
	</ul>
	<?php
}
add_action( 'woocommerce_after_add_to_cart_form', 'scdemo_render_trust_badges' );

/**
 * Loads the badge styles on single product pages only.
 *
 * @return void
 */
function scdemo_enqueue_trust_badges_style() {
	if ( ! is_product() ) {
		return;
	}

	$asset = 'assets/css/trust-badges.css';
	wp_enqueue_style(
		'scdemo-trust-badges',
		SCDEMO_URI . '/' . $asset,
		array( 'storefront-child-style' ),
		SCDEMO_VERSION
	);
}
add_action( 'wp_enqueue_scripts', 'scdemo_enqueue_trust_badges_style', 40 );
