<?php
/**
 * Seeds the demo store: settings, shipping zone, payment method and products.
 *
 * Idempotent: safe to run more than once (products are matched by SKU,
 * the shipping zone by name). Run from the WordPress root with WP-CLI:
 *
 *     wp eval-file wp-content/bin/seed-demo-store.php
 *
 * All store data below (name, address, products, prices) is fictional demo data.
 *
 * @package storefront-child-demo
 */

// Only runnable inside WordPress (WP-CLI), never directly over HTTP.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! defined( 'WP_CLI' ) || ! WP_CLI ) {
	return;
}

if ( ! class_exists( 'WooCommerce' ) ) {
	WP_CLI::error( 'WooCommerce must be active.' );
}

/**
 * Store-wide settings: identity, address, currency (EUR), selling locations.
 *
 * @return void
 */
function scdemo_seed_settings() {
	$settings = array(
		'blogname'                               => 'Тихо ателие',
		'blogdescription'                        => 'Ръчно изработени неща за дома',
		'woocommerce_store_address'              => 'ул. „Отец Паисий“ 12',
		'woocommerce_store_address_2'            => '',
		'woocommerce_store_city'                 => 'Пловдив',
		'woocommerce_store_postcode'             => '4000',
		'woocommerce_default_country'            => 'BG:BG-16',
		'woocommerce_allowed_countries'          => 'specific',
		'woocommerce_specific_allowed_countries' => array( 'BG' ),
		'woocommerce_ship_to_countries'          => '',
		'woocommerce_default_customer_address'   => 'base',
		'woocommerce_currency'                   => 'EUR',
		'woocommerce_currency_pos'               => 'right_space',
		'woocommerce_price_thousand_sep'         => ' ',
		'woocommerce_price_decimal_sep'          => ',',
		'woocommerce_price_num_decimals'         => 2,
		'woocommerce_calc_taxes'                 => 'no',
		'woocommerce_coming_soon'                => 'no',
		'woocommerce_task_list_hidden'           => 'yes',
		'woocommerce_onboarding_profile'         => array( 'skipped' => true ),
		'woocommerce_email_from_name'            => 'Тихо ателие',
	);

	foreach ( $settings as $key => $value ) {
		update_option( $key, $value );
	}

	// Use the Shop page as the front page.
	update_option( 'show_on_front', 'page' );
	update_option( 'page_on_front', wc_get_page_id( 'shop' ) );

	// Cash on delivery.
	$cod            = (array) get_option( 'woocommerce_cod_settings', array() );
	$cod['enabled'] = 'yes';
	update_option( 'woocommerce_cod_settings', $cod );

	WP_CLI::log( 'Settings: done.' );
}

/**
 * Renames the pages WooCommerce created in English and builds the main menu.
 *
 * @return void
 */
function scdemo_seed_pages_and_menu() {
	$titles = array(
		'shop'      => 'Магазин',
		'cart'      => 'Количка',
		'checkout'  => 'Поръчка',
		'myaccount' => 'Моят профил',
	);

	foreach ( $titles as $page => $title ) {
		$page_id = wc_get_page_id( $page );
		if ( $page_id > 0 ) {
			wp_update_post(
				array(
					'ID'         => $page_id,
					'post_title' => $title,
				)
			);
		}
	}

	$menu_name = 'Основно меню';
	if ( ! wp_get_nav_menu_object( $menu_name ) ) {
		$menu_id = wp_create_nav_menu( $menu_name );

		foreach ( array( 'shop', 'cart', 'myaccount' ) as $page ) {
			wp_update_nav_menu_item(
				$menu_id,
				0,
				array(
					'menu-item-object-id' => wc_get_page_id( $page ),
					'menu-item-object'    => 'page',
					'menu-item-type'      => 'post_type',
					'menu-item-status'    => 'publish',
				)
			);
		}

		$locations             = (array) get_theme_mod( 'nav_menu_locations', array() );
		$locations['primary']  = $menu_id;
		$locations['handheld'] = $menu_id;
		set_theme_mod( 'nav_menu_locations', $locations );
	}

	WP_CLI::log( 'Pages and menu: done.' );
}

/**
 * Shipping zone "България": courier (flat rate) + free shipping over 100 EUR.
 *
 * @return void
 */
function scdemo_seed_shipping() {
	foreach ( WC_Shipping_Zones::get_zones() as $zone_data ) {
		if ( 'България' === $zone_data['zone_name'] ) {
			WP_CLI::log( 'Shipping zone already exists: skipped.' );
			return;
		}
	}

	$zone = new WC_Shipping_Zone();
	$zone->set_zone_name( 'България' );
	$zone->set_zone_order( 0 );
	$zone->add_location( 'BG', 'country' );
	$zone->save();

	$flat_id = $zone->add_shipping_method( 'flat_rate' );
	update_option(
		'woocommerce_flat_rate_' . $flat_id . '_settings',
		array(
			'title'      => 'Доставка с куриер',
			'tax_status' => 'none',
			'cost'       => '5.90',
		)
	);

	$free_id = $zone->add_shipping_method( 'free_shipping' );
	update_option(
		'woocommerce_free_shipping_' . $free_id . '_settings',
		array(
			'title'            => 'Безплатна доставка',
			'requires'         => 'min_amount',
			'min_amount'       => '100',
			'ignore_discounts' => 'no',
		)
	);

	WC_Cache_Helper::get_transient_version( 'shipping', true );
	WP_CLI::log( 'Shipping zone: created.' );
}

/**
 * Creates (or updates) product categories and returns their IDs.
 *
 * @return array<string, int> Term IDs keyed by slug.
 */
function scdemo_seed_categories() {
	$categories = array(
		'candles'  => 'Свещи',
		'ceramics' => 'Керамика',
		'textile'  => 'Текстил',
		'kitchen'  => 'За кухнята',
	);
	$term_ids   = array();

	foreach ( $categories as $slug => $name ) {
		$term = get_term_by( 'slug', $slug, 'product_cat' );

		if ( $term ) {
			$term_ids[ $slug ] = (int) $term->term_id;
			continue;
		}

		$result = wp_insert_term( $name, 'product_cat', array( 'slug' => $slug ) );
		if ( is_wp_error( $result ) ) {
			WP_CLI::error( $result->get_error_message() );
		}
		$term_ids[ $slug ] = (int) $result['term_id'];
	}

	return $term_ids;
}

/**
 * Creates the demo products (5 simple + 1 variable).
 *
 * @param array<string, int> $term_ids Category IDs keyed by slug.
 * @return void
 */
function scdemo_seed_products( $term_ids ) {
	$simple_products = array(
		array(
			'sku'   => 'TA-CANDLE-LAV',
			'name'  => 'Ръчно изработена соева свещ „Лавандула“',
			'price' => '18.90',
			'sale'  => '',
			'cat'   => 'candles',
			'short' => 'Соев восък, памучен фитил и етерично масло от лавандула. Излята на ръка в стъклен буркан.',
			'desc'  => 'Свещта е излята на малки партиди от натурален соев восък. Гори чисто и равномерно, а уханието на лавандула е меко и ненатрапчиво. Преди първото палене оставете свещта да гори, докато цялата повърхност се разтопи.',
		),
		array(
			'sku'   => 'TA-MUG-GLAZE',
			'name'  => 'Керамична чаша с глазура',
			'price' => '22.00',
			'sale'  => '16.50',
			'cat'   => 'ceramics',
			'short' => 'Изработена на грънчарско колело, покрита с матова глазура. Вместимост около 300 мл.',
			'desc'  => 'Всяка чаша е оформена на ръка, затова формата и оттенъкът на глазурата леко се различават. Подходяща за миялна машина и микровълнова фурна.',
		),
		array(
			'sku'   => 'TA-NAPKINS-4',
			'name'  => 'Комплект ленени салфетки (4 бр.)',
			'price' => '34.00',
			'sale'  => '27.20',
			'cat'   => 'textile',
			'short' => 'Четири салфетки от изпран лен, 45 × 45 см, с подгънат ръб.',
			'desc'  => 'Изпраният лен е мек още от първото използване и става все по-приятен с всяко пране. Перете на 40 °C, без белина.',
		),
		array(
			'sku'   => 'TA-BOWL-SALAD',
			'name'  => 'Керамична купа за салата',
			'price' => '39.00',
			'sale'  => '',
			'cat'   => 'ceramics',
			'short' => 'Голяма купа с диаметър 26 см, глазирана отвътре и с естествена глина отвън.',
			'desc'  => 'Купата е достатъчно голяма за салата за цялото семейство. Глазурата отвътре е безопасна за храна, а необработената външна страна придава топъл, естествен вид.',
		),
		array(
			'sku'   => 'TA-BOARD-OAK',
			'name'  => 'Дървена дъска за сервиране',
			'price' => '45.00',
			'sale'  => '',
			'cat'   => 'kitchen',
			'short' => 'Масивен дъб, обработен с хранително масло. Размер 40 × 20 см.',
			'desc'  => 'Дъската е подходяща за сервиране на сирена, хляб и мезета. Измивайте на ръка и от време на време я намазвайте с хранително масло.',
		),
	);

	foreach ( $simple_products as $data ) {
		$product_id = wc_get_product_id_by_sku( $data['sku'] );
		$product    = $product_id ? wc_get_product( $product_id ) : new WC_Product_Simple();

		$product->set_name( $data['name'] );
		$product->set_sku( $data['sku'] );
		$product->set_regular_price( $data['price'] );
		$product->set_sale_price( $data['sale'] );
		$product->set_short_description( $data['short'] );
		$product->set_description( $data['desc'] );
		$product->set_category_ids( array( $term_ids[ $data['cat'] ] ) );
		$product->set_status( 'publish' );
		$product->set_stock_status( 'instock' );
		$product->save();
	}

	// Variable product: linen kitchen towel in two sizes.
	if ( wc_get_product_id_by_sku( 'TA-TOWEL' ) ) {
		WP_CLI::log( 'Products: updated.' );
		return;
	}

	$attribute = new WC_Product_Attribute();
	$attribute->set_name( 'Размер' );
	$attribute->set_options( array( 'Малка 40 × 60 см', 'Голяма 50 × 70 см' ) );
	$attribute->set_visible( true );
	$attribute->set_variation( true );

	$parent = new WC_Product_Variable();
	$parent->set_name( 'Ленена кухненска кърпа' );
	$parent->set_sku( 'TA-TOWEL' );
	$parent->set_short_description( 'Кърпа от плътен лен, която попива добре и съхне бързо. Предлага се в два размера.' );
	$parent->set_description( 'Ленът е естествено антибактериален и не оставя власинки по стъклото и съдовете. С всяко пране става по-мек.' );
	$parent->set_category_ids( array( $term_ids['textile'] ) );
	$parent->set_attributes( array( $attribute ) );
	$parent->set_status( 'publish' );
	$parent_id = $parent->save();

	$variations = array(
		array( 'Малка 40 × 60 см', 'TA-TOWEL-S', '12.50', '' ),
		array( 'Голяма 50 × 70 см', 'TA-TOWEL-L', '15.90', '12.90' ),
	);

	foreach ( $variations as $variation_data ) {
		list( $size, $sku, $regular, $sale ) = $variation_data;

		$variation = new WC_Product_Variation();
		$variation->set_parent_id( $parent_id );
		$variation->set_attributes( array( sanitize_title( 'Размер' ) => $size ) );
		$variation->set_sku( $sku );
		$variation->set_regular_price( $regular );
		$variation->set_sale_price( $sale );
		$variation->set_stock_status( 'instock' );
		$variation->save();
	}

	WC_Product_Variable::sync( $parent_id );
	WP_CLI::log( 'Products: created.' );
}

scdemo_seed_settings();
scdemo_seed_pages_and_menu();
scdemo_seed_shipping();
scdemo_seed_products( scdemo_seed_categories() );

WP_CLI::success( 'Demo store seeded.' );
