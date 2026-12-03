/**
 * Keeps the free shipping bar in sync with the Cart block.
 *
 * The Cart block updates quantities through the Store API without reloading
 * the page. Its state lives in the "wc/store/cart" data store, so we
 * subscribe to that store and recalculate the bar on every change.
 *
 * The PHP side prints the initial state (data-threshold etc.) and passes the
 * translated messages in window.scdemoFreeShipping.
 */
( function () {
	'use strict';

	const STORE_KEY = 'wc/store/cart';
	const config = window.scdemoFreeShipping || {};
	const bar = document.querySelector( '.scdemo-free-shipping' );

	if ( ! bar || ! window.wp || ! window.wp.data ) {
		return;
	}

	const { select, subscribe } = window.wp.data;
	const message = bar.querySelector( '.scdemo-free-shipping__message' );
	const fill = bar.querySelector( '.scdemo-free-shipping__fill' );
	const threshold = parseFloat( bar.dataset.threshold );
	const ignoreDiscounts = bar.dataset.ignoreDiscounts === '1';

	/**
	 * Converts a Store API amount (string in minor units, e.g. "1250") to a number.
	 *
	 * @param {string} value     Amount in minor units.
	 * @param {number} minorUnit Number of decimals of the currency.
	 * @return {number} Amount in major units.
	 */
	const toMajor = ( value, minorUnit ) =>
		parseInt( value || '0', 10 ) / Math.pow( 10, minorUnit );

	/**
	 * Formats an amount with the store currency settings returned by the Store API.
	 *
	 * @param {number} amount Amount in major units.
	 * @param {Object} totals Cart totals (currency_* keys).
	 * @return {string} Formatted price, e.g. "12,50 €".
	 */
	const formatPrice = ( amount, totals ) => {
		const decimals = totals.currency_minor_unit;
		const [ integer, fraction ] = amount.toFixed( decimals ).split( '.' );
		const grouped = integer.replace(
			/\B(?=(\d{3})+(?!\d))/g,
			totals.currency_thousand_separator
		);
		const number = fraction
			? grouped + totals.currency_decimal_separator + fraction
			: grouped;

		return totals.currency_prefix + number + totals.currency_suffix;
	};

	/**
	 * Same rule as WC_Shipping_Free_Shipping::is_available() and the PHP side.
	 *
	 * @param {Object} totals Cart totals from the store.
	 * @return {number} Amount that counts towards free shipping.
	 */
	const getCartAmount = ( totals ) => {
		const unit = totals.currency_minor_unit;
		let amount = toMajor( totals.total_items, unit );

		if ( config.inclTax ) {
			amount += toMajor( totals.total_items_tax, unit );
		}

		if ( ! ignoreDiscounts ) {
			amount -= toMajor( totals.total_discount, unit );

			if ( config.inclTax ) {
				amount -= toMajor( totals.total_discount_tax, unit );
			}
		}

		// Round to the currency precision to avoid floating point noise (e.g. 99.99999).
		const factor = Math.pow( 10, unit );
		return Math.round( amount * factor ) / factor;
	};

	let lastKey = '';

	const render = () => {
		const store = select( STORE_KEY );

		if ( ! store || ! store.hasFinishedResolution( 'getCartData' ) ) {
			return;
		}

		const cart = store.getCartData();
		const totals = store.getCartTotals();
		const amount = getCartAmount( totals );

		// The store notifies subscribers very often; only touch the DOM on real changes.
		const key = cart.itemsCount + ':' + amount;
		if ( key === lastKey ) {
			return;
		}
		lastKey = key;

		const remaining = Math.max( 0, threshold - amount );
		const progress = Math.min(
			100,
			Math.floor( ( amount / threshold ) * 100 )
		);

		bar.hidden = cart.itemsCount === 0;
		bar.classList.toggle( 'is-reached', remaining === 0 );
		fill.style.width = progress + '%';

		if ( remaining > 0 ) {
			const [ before, after ] = config.messages.remaining.split( '%s' );
			const strong = document.createElement( 'strong' );
			strong.textContent = formatPrice( remaining, totals );
			message.replaceChildren(
				document.createTextNode( before || '' ),
				strong,
				document.createTextNode( after || '' )
			);
		} else {
			message.textContent = config.messages.reached;
		}
	};

	subscribe( render, STORE_KEY );
	render();
} )();
