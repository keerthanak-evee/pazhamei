/**
 * Admin portal (Interactivity API store "pz/manage"), shared by the /manage blocks.
 *
 * Every form in /manage is a plain <form> with data-op and one of:
 *  - data-customer="<id>": sent to POST /pz/v1/manage/customers/<id>/action;
 *  - data-endpoint="manage/<name>": sent to POST /pz/v1/<endpoint>.
 * The fields go as JSON with the nonce. The server checks the capability, the
 * rules and the reason and either refuses with a message (shown as it is) or
 * does the change. This file only sends the form and shows the answer.
 *
 * A file field (type=file) is read as text and sent in a field of the same
 * name (used for the CSV import; the server limits the size).
 *
 * Download buttons (data-endpoint, data-filename) GET a route that answers
 * { text } and save it as a file (CSV exports, which the server rate-limits).
 *
 * After a success the page is loaded again (so every number is drawn by the
 * server), and the confirmation is shown once at the top of the new page.
 */
import { store } from '@wordpress/interactivity';

const FALLBACK_ERROR = 'Something went wrong. Please try again.';
const FLASH_KEY = 'pzManageFlash';

/** Fields the server expects as numbers. */
const NUMBERS = [ 'pack_id', 'days', 'customer_id' ];

/**
 * Read a form into the JSON body for the route.
 *
 * @param {HTMLFormElement} form The form.
 * @return {Promise<Object>} Body.
 */
async function bodyOf( form ) {
	const body = { op: form.dataset.op };
	const files = [];
	new FormData( form ).forEach( ( value, key ) => {
		if ( value instanceof File ) {
			files.push( [ key, value ] );
			return;
		}
		body[ key ] = NUMBERS.includes( key ) ? Number( value ) : value;
	} );
	for ( const [ key, file ] of files ) {
		body[ key ] = file.size ? await file.text() : '';
	}
	// An unticked checkbox is not in FormData: send it as false (several boxes with one name stay a list).
	const names = [ ...new Set( [ ...form.querySelectorAll( 'input[type="checkbox"]' ) ].map( ( box ) => box.name ) ) ];
	names.forEach( ( name ) => {
		const boxes = [ ...form.querySelectorAll( 'input[type="checkbox"]' ) ].filter( ( box ) => box.name === name );
		if ( boxes.length > 1 ) {
			body[ name ] = boxes.filter( ( box ) => box.checked ).map( ( box ) => box.value );
		} else {
			body[ name ] = boxes[ 0 ].checked;
		}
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
		/** Send a form. */
		submit: async ( event ) => {
			event.preventDefault();
			const form = event.target.closest( 'form' );
			if ( ! form || state.busy ) {
				return;
			}
			if ( form.dataset.confirm && ! window.confirm( form.dataset.confirm ) ) {
				return;
			}
			const path = form.dataset.customer
				? 'manage/customers/' + form.dataset.customer + '/action'
				: form.dataset.endpoint;
			state.busy = true;
			state.error = '';
			try {
				const response = await fetch( state.restUrl + path, {
					method: 'POST',
					credentials: 'same-origin',
					cache: 'no-store',
					headers: { 'Content-Type': 'application/json', 'X-WP-Nonce': state.nonce },
					body: JSON.stringify( await bodyOf( form ) ),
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

		/** Download a file from a route that answers { text }. */
		download: async ( event ) => {
			const button = event.target.closest( 'button' );
			if ( ! button || state.busy ) {
				return;
			}
			state.busy = true;
			state.error = '';
			try {
				const response = await fetch( state.restUrl + button.dataset.endpoint, {
					credentials: 'same-origin',
					cache: 'no-store',
					headers: { 'X-WP-Nonce': state.nonce },
				} );
				const json = await response.json();
				if ( json.ok ) {
					const link = document.createElement( 'a' );
					link.href = URL.createObjectURL( new Blob( [ json.data.text ], { type: 'text/csv;charset=utf-8' } ) );
					link.download = button.dataset.filename || 'export.csv';
					link.click();
					URL.revokeObjectURL( link.href );
				} else {
					state.error = json.message || FALLBACK_ERROR;
				}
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
