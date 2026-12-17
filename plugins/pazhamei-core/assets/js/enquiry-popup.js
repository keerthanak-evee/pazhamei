/**
 * Enquiry popup (Storefront\EnquiryPopup).
 *
 * Opens the <dialog id="pz-enquiry-popup"> instead of following a link to the
 * Contact page form, with the plan from the link pre-selected. The rules
 * match Domain\EnquiryLink (PHP):
 * - links to /contact/…#contact or the old /about-us/…#contact (with or without
 *   ?plan=) and to /enquire/; a plain /contact/ link (the menu) opens the page;
 * - any page opened with ?enquire=<plan> (a shareable link);
 * - the pincode checker's "leave your details" button, which sends the
 *   event "pz:enquire" with { plan, pincode }.
 *
 * Accessibility: showModal() makes the rest of the page inert and lets Esc
 * close it; focus moves to the first empty field and returns to the button
 * that opened it. The close button and a click on the backdrop close it too.
 * Without JavaScript the links still go to the Contact page form.
 */
const PLANS = [ 'trial', '6-day', '26-day', 'not-sure' ];

const dialog = document.getElementById( 'pz-enquiry-popup' );

/**
 * A plan slug the form offers, or ''.
 *
 * @param {string|null} value Raw value.
 * @return {string} Plan or ''.
 */
function cleanPlan( value ) {
	const plan = ( value || '' ).trim().toLowerCase();
	return PLANS.includes( plan ) ? plan : '';
}

/**
 * Does this link open the popup? Returns the plan ('' for none) or null.
 *
 * @param {HTMLAnchorElement} link Link.
 * @return {string|null} Plan, '' or null.
 */
function linkPlan( link ) {
	let url;
	try {
		url = new URL( link.getAttribute( 'href' ) || '', window.location.href );
	} catch ( e ) {
		return null;
	}
	if ( url.origin !== window.location.origin ) {
		return null;
	}
	const path = '/' + url.pathname.replace( /^\/+|\/+$/g, '' ) + '/';
	const toContact = ( path === '/contact/' || path === '/about-us/' ) && url.hash === '#contact';
	if ( ! toContact && path !== '/enquire/' ) {
		return null;
	}
	return cleanPlan( url.searchParams.get( 'plan' ) );
}

let opener = null;

/**
 * Open the popup.
 *
 * @param {Object}  options          What to fill in.
 * @param {string}  options.plan     Plan to pre-select ('' keeps the choice).
 * @param {string}  options.pincode  Pincode to fill in.
 * @param {Element} options.from     Element to return focus to.
 */
function open( { plan = '', pincode = '', from = null } = {} ) {
	if ( ! dialog || dialog.open ) {
		return;
	}
	opener = from || document.activeElement;

	const select = dialog.querySelector( 'select[name="plan_interest"]' );
	if ( select && plan ) {
		select.value = plan;
	}
	const pin = dialog.querySelector( 'input[name="pincode"]' );
	if ( pin && pincode ) {
		pin.value = pincode;
	}

	dialog.showModal();
	document.documentElement.classList.add( 'pz-has-popup' );

	// Focus the first empty field (the name, usually).
	const fields = dialog.querySelectorAll( 'input:not([type="hidden"]):not([tabindex="-1"]), select, textarea' );
	const first = Array.from( fields ).find( ( field ) => ! field.value ) || fields[ 0 ];
	if ( first ) {
		first.focus();
	}
}

/**
 * Close the popup.
 */
function close() {
	if ( dialog && dialog.open ) {
		dialog.close();
	}
}

if ( dialog ) {
	// Enquire links anywhere on the page.
	document.addEventListener( 'click', ( event ) => {
		if ( event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey ) {
			return; // Let "open in new tab" and the like work normally.
		}
		const link = event.target.closest( 'a[href]' );
		if ( ! link || dialog.contains( link ) ) {
			return;
		}
		const plan = linkPlan( link );
		if ( plan === null ) {
			return;
		}
		event.preventDefault();
		open( { plan, from: link } );
	} );

	// The pincode checker and other scripts.
	document.addEventListener( 'pz:enquire', ( event ) => {
		const detail = event.detail || {};
		open( { plan: cleanPlan( detail.plan ), pincode: detail.pincode || '', from: detail.from || null } );
	} );

	dialog.querySelector( '[data-pz-close]' )?.addEventListener( 'click', close );

	// A click on the backdrop (outside the inner box) closes it.
	dialog.addEventListener( 'click', ( event ) => {
		if ( event.target === dialog ) {
			close();
		}
	} );

	// Esc (the dialog's own "cancel") and every other way of closing end here.
	dialog.addEventListener( 'close', () => {
		document.documentElement.classList.remove( 'pz-has-popup' );
		if ( opener && typeof opener.focus === 'function' && document.contains( opener ) ) {
			opener.focus();
		}
		opener = null;
	} );

	// Shareable link: ?enquire=<plan> opens it straight away.
	const onLoad = dialog.dataset.openOnLoad;
	if ( onLoad ) {
		open( { plan: cleanPlan( onLoad ), from: document.body } );
	}

	// For the browser checks and anyone curious.
	window.pzEnquiry = { open, close };
}
