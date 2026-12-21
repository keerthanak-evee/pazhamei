/**
 * The checkout's order summary, in the order builder's layout.
 *
 * WooCommerce draws the summary panel itself (React). This script puts our
 * part at the top of it, in place of WooCommerce's product list (hidden by
 * CSS): the plan ("6-day plan"), "3 lunches a day · 18 lunches", the start
 * and end dates once a start date is chosen, and one row per meal type
 * ("Veg", "2 × ₹900" under it, "₹1,800" on the right). WooCommerce's own
 * coupon, subtotal, discount, delivery and total rows follow.
 *
 * The rows come from the server (Woo\CheckoutPage, window.pzCheckoutSummary);
 * the lunches can't be changed on this page ("Edit order" goes back to the
 * builder), so they don't need updating. The dates come from the start-date
 * picker (event "pz:start-date"). Plain JavaScript, no build step.
 */
( function () {
	const data = window.pzCheckoutSummary;
	if ( ! data || ! data.lines || ! data.lines.length ) {
		return;
	}
	let dates = '';

	function el( tag, className, text ) {
		const node = document.createElement( tag );
		if ( className ) {
			node.className = className;
		}
		if ( undefined !== text ) {
			node.textContent = text;
		}
		return node;
	}

	function build() {
		const box = el( 'div', 'pz-co-sum' );
		const top = el( 'div', 'pz-co-sum__top' );
		top.appendChild( el( 'p', 'pz-co-sum__plan', data.plan ) );
		top.appendChild( el( 'p', 'pz-co-sum__count', data.count ) );
		const when = el( 'p', 'pz-co-sum__dates', dates );
		when.hidden = '' === dates;
		top.appendChild( when );
		box.appendChild( top );

		const rows = el( 'div', 'pz-co-sum__rows' );
		data.lines.forEach( ( line ) => {
			const row = el( 'div', 'pz-co-sum__row' );
			const left = el( 'div' );
			left.appendChild( el( 'strong', '', line.name ) );
			left.appendChild( el( 'small', '', line.each ) );
			row.appendChild( left );
			row.appendChild( el( 'b', '', line.total ) );
			rows.appendChild( row );
		} );
		box.appendChild( rows );
		return box;
	}

	/** Put our part before WooCommerce's product list, wherever the panel is drawn (wide or phone). */
	function attach() {
		document.querySelectorAll( '.wp-block-woocommerce-checkout-order-summary-cart-items-block' ).forEach( ( items ) => {
			const before = items.previousElementSibling;
			if ( ! before || ! before.classList.contains( 'pz-co-sum' ) ) {
				items.before( build() );
			}
		} );
	}

	document.addEventListener( 'pz:start-date', ( event ) => {
		const d = event.detail || {};
		dates = d.start && d.end ? d.start + ' → ' + d.end : '';
		document.querySelectorAll( '.pz-co-sum__dates' ).forEach( ( node ) => {
			node.textContent = dates;
			node.hidden = '' === dates;
		} );
	} );

	attach();
	new MutationObserver( attach ).observe( document.body, { childList: true, subtree: true } );
} )();
