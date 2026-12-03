/**
 * Classic checkout: shows the invoice fields only when "I want an invoice" is ticked.
 *
 * Plain JavaScript, no jQuery. The server renders the correct initial state
 * (the "hidden" attribute), this script only reacts to changes.
 */
( function () {
	'use strict';

	const toggle = document.getElementById( 'bgif_wants_invoice' );
	const fields = document.getElementById( 'bgif-invoice-fields' );

	if ( ! toggle || ! fields ) {
		return;
	}

	const update = () => {
		fields.hidden = ! toggle.checked;
	};

	toggle.addEventListener( 'change', update );
	update();
} )();
