/**
 * Admin portal (Interactivity API store "pz/manage"), shared by the /manage blocks.
 *
 * Every action form in /manage is a plain <form> with data-customer and data-op.
 * Submitting it sends the fields as JSON to POST /pz/v1/manage/customers/<id>/action
 * with the nonce. The server checks the capability, the rules and the reason and
 * either refuses with a message (shown as it is) or does the change. This file
 * only sends the form and shows the answer; it decides nothing.
 *
 * After a success the page is loaded again (so every number and calendar is drawn
 * by the server), and the confirmation is shown once at the top of the new page.
 */
import { store } from '@wordpress/interactivity';

const FALLBACK_ERROR = 'Something went wrong. Please try again.';
const FLASH_KEY = 'pzManageFlash';

/** Fields the server expects as numbers. */
const NUMBERS = [ 'pack_id', 'days' ];

/**
 * Read a form into the JSON body for the route.
 *
 * @param {HTMLFormElement} form The action form.
 * @return {Object} Body.
 */
function bodyOf( form ) {
	const body = { op: form.dataset.op };
	new FormData( form ).forEach( ( value, key ) => {
		body[ key ] = NUMBERS.includes( key ) ? Number( value ) : value;
	} );
	// An unticked checkbox is not in FormData: send it as false.
	form.querySelectorAll( 'input[type="checkbox"]' ).forEach( ( box ) => {
		body[ box.name ] = box.checked;
	} );
	return body;
}

const { state } = store( 'pz/manage', {
	state: {
		busy: false,
		error: '',
		flash: '',
	},
	actions: {
		/** Send an action form. */
		submit: async ( event ) => {
			event.preventDefault();
			const form = event.target.closest( 'form' );
			if ( ! form || state.busy ) {
				return;
			}
			if ( form.dataset.confirm && ! window.confirm( form.dataset.confirm ) ) {
				return;
			}
			state.busy = true;
			state.error = '';
			try {
				const response = await fetch( state.restUrl + 'manage/customers/' + form.dataset.customer + '/action', {
					method: 'POST',
					credentials: 'same-origin',
					cache: 'no-store',
					headers: { 'Content-Type': 'application/json', 'X-WP-Nonce': state.nonce },
					body: JSON.stringify( bodyOf( form ) ),
				} );
				const json = await response.json();
				if ( json.ok ) {
					window.sessionStorage.setItem( FLASH_KEY, json.data.message );
					window.location.reload();
					return;
				}
				state.error = json.message || FALLBACK_ERROR;
				window.scrollTo( { top: 0, behavior: 'smooth' } );
			} catch ( e ) {
				state.error = FALLBACK_ERROR;
			}
			state.busy = false;
		},
	},
	callbacks: {
		/** Show the confirmation left by the last action, once. */
		start: () => {
			const saved = window.sessionStorage.getItem( FLASH_KEY );
			if ( saved ) {
				state.flash = saved;
				window.sessionStorage.removeItem( FLASH_KEY );
			}
		},
	},
} );
