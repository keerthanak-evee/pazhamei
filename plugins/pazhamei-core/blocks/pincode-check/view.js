/**
 * pz/pincode-check front end. Checks the typed pincode against the served
 * areas in data-served (pincode => area name; same rules as
 * Domain\Pincodes::check) and answers:
 *   "Yes, we deliver to Porur", or
 *   "Not yet in your area — leave your details", where the link opens the
 *   enquiry popup with the pincode filled in (event "pz:enquire").
 * Plain JavaScript; without it the form submits and PHP answers.
 */
const PINCODE = /^[1-9][0-9]{5}$/;

document.querySelectorAll( '.pz-pincode-check' ).forEach( ( box ) => {
	let served = {};
	try {
		served = JSON.parse( box.dataset.served || '{}' );
	} catch ( e ) {
		return;
	}
	const form = box.querySelector( 'form' );
	const input = box.querySelector( 'input[name="pz_pincode"]' );
	const result = box.querySelector( '.pz-pincode-check__result' );

	/**
	 * Show one answer line.
	 *
	 * @param {string} cls  "is-yes" or "is-no".
	 * @param {string} text Words.
	 * @return {HTMLParagraphElement} The line.
	 */
	const say = ( cls, text ) => {
		const p = document.createElement( 'p' );
		p.className = cls;
		p.textContent = text;
		result.replaceChildren( p );
		return p;
	};

	form.addEventListener( 'submit', ( event ) => {
		event.preventDefault();
		const pin = input.value.trim();
		if ( ! PINCODE.test( pin ) ) {
			say( 'is-no', 'Please enter a 6-digit pincode, like 600032.' );
			input.focus();
			return;
		}
		if ( Object.prototype.hasOwnProperty.call( served, pin ) ) {
			say( 'is-yes', 'Yes, we deliver to ' + ( served[ pin ] || pin ) );
			return;
		}
		const line = say( 'is-no', 'Not yet in your area — ' );
		const link = document.createElement( 'a' );
		link.href = '/contact/#contact';
		link.textContent = 'leave your details';
		link.addEventListener( 'click', ( clickEvent ) => {
			if ( ! document.getElementById( 'pz-enquiry-popup' ) ) {
				return; // No popup on this page: go to the About Us form.
			}
			clickEvent.preventDefault();
			clickEvent.stopPropagation();
			document.dispatchEvent( new CustomEvent( 'pz:enquire', { detail: { pincode: pin, from: link } } ) );
		} );
		line.append( link );
	} );

	// The no-JavaScript answer's link, if the page was loaded with ?pz_pincode=.
	box.querySelector( '[data-pz-pincode-enquire]' )?.addEventListener( 'click', ( event ) => {
		if ( document.getElementById( 'pz-enquiry-popup' ) ) {
			event.preventDefault();
			event.stopPropagation();
			document.dispatchEvent( new CustomEvent( 'pz:enquire', { detail: { pincode: input.value.trim(), from: event.currentTarget } } ) );
		}
	} );
} );
