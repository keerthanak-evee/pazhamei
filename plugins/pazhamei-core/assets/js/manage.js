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
	// Checkboxes: a name ending in [] is always a list (ticked values); a single plain box is true or false.
	const boxes = [ ...form.querySelectorAll( 'input[type="checkbox"]' ) ];
	[ ...new Set( boxes.map( ( box ) => box.name ) ) ].forEach( ( name ) => {
		const same = boxes.filter( ( box ) => box.name === name );
		if ( name.endsWith( '[]' ) ) {
			delete body[ name ];
			body[ name.slice( 0, -2 ) ] = same.filter( ( box ) => box.checked ).map( ( box ) => box.value );
		} else if ( same.length > 1 ) {
			body[ name ] = same.filter( ( box ) => box.checked ).map( ( box ) => box.value );
		} else {
			body[ name ] = same[ 0 ].checked;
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

		/** Upload a photo or PDF picked in a .pz-m-photo box and keep its attachment ID in the box's hidden field. */
		upload: async ( event ) => {
			const input = event.target;
			const file = input.files && input.files[ 0 ];
			const box = input.closest( '.pz-m-photo' );
			if ( ! file || ! box || state.busy ) {
				return;
			}
			state.busy = true;
			state.error = '';
			try {
				const data = new FormData();
				data.append( 'file', file );
				data.append( 'kind', box.dataset.kind || 'image' );
				const response = await fetch( state.restUrl + 'manage/media', {
					method: 'POST',
					credentials: 'same-origin',
					headers: { 'X-WP-Nonce': state.nonce },
					body: data,
				} );
				const json = await response.json();
				if ( json.ok ) {
					box.querySelector( 'input[type="hidden"]' ).value = json.data.id;
					const view = box.querySelector( '.pz-m-photo__view' );
					view.textContent = '';
					if ( box.dataset.kind === 'pdf' ) {
						view.textContent = json.data.name;
					} else {
						const img = document.createElement( 'img' );
						img.src = json.data.url;
						img.alt = '';
						view.appendChild( img );
					}
				} else {
					state.error = json.message || FALLBACK_ERROR;
				}
			} catch ( e ) {
				state.error = FALLBACK_ERROR;
			}
			input.value = '';
			state.busy = false;
		},

		/** Remove the photo from a .pz-m-photo box (it is saved when the form is sent). */
		clearPhoto: ( event ) => {
			const box = event.target.closest( '.pz-m-photo' );
			box.querySelector( 'input[type="hidden"]' ).value = '0';
			box.querySelector( '.pz-m-photo__view' ).textContent = '';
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
