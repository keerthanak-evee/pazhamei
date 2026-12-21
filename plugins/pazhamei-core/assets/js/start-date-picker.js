/**
 * Start-date picker for the WooCommerce checkout (block or classic).
 *
 * Opens a calendar under the "Start date" field. Every date comes from the
 * server (GET /pz/v1/checkout/start-dates) with its status: only "ok" dates
 * can be picked; Sundays, holidays, locked days and days still covered by
 * the current plan are greyed out with the reason. Each date also brings the
 * plan's end date, shown as "Ends Sat, 24 Jan 2027" under the field.
 *
 * While the customer's plan is on an open-ended pause there is no date to
 * pick: the field is hidden and "Starts the day after you resume" is shown.
 *
 * Keyboard: Enter, Space or Down opens it; arrows move by day and week,
 * Home and End go to the start and end of the week, Enter picks, Escape closes.
 * The checkout checks the date again on the server when the order is placed.
 *
 * Plain JavaScript, no build step. pzStartDates = { url, nonce, inputId }.
 */
( function () {
	const config = window.pzStartDates || {};
	let data = null;

	/** Fetch the dates (again after the cart changes: the plan length decides the end dates). */
	async function load( fresh ) {
		if ( data && ! fresh ) {
			return data;
		}
		try {
			const response = await fetch( config.url, {
				headers: { 'X-WP-Nonce': config.nonce },
				credentials: 'same-origin',
				cache: 'no-store',
			} );
			const json = await response.json();
			data = json && json.ok ? json.data : { mode: 'pick', days: [], earliest: '' };
		} catch ( e ) {
			data = { mode: 'pick', days: [], earliest: '' };
		}
		return data;
	}

	/** Set the input's value so React (block checkout) notices it. */
	function setValue( input, value ) {
		const setter = Object.getOwnPropertyDescriptor( HTMLInputElement.prototype, 'value' ).set;
		setter.call( input, value );
		input.dispatchEvent( new Event( 'input', { bubbles: true } ) );
		input.dispatchEvent( new Event( 'change', { bubbles: true } ) );
	}

	/** Weekday column, Monday first (0..6). */
	function column( ymd ) {
		const day = new Date( ymd + 'T00:00:00Z' ).getUTCDay();
		return ( day + 6 ) % 7;
	}

	function find( d, ymd ) {
		return d.days.find( ( x ) => x.date === ymd );
	}

	function build( input ) {
		const holder = input.closest( '.wc-block-components-text-input, .form-row' ) || input.parentElement;

		const hint = document.createElement( 'p' );
		hint.className = 'pz-date-picker__hint';
		hint.id = input.id + '-hint';
		hint.textContent = 'Monday to Saturday.';

		const ends = document.createElement( 'p' );
		ends.className = 'pz-date-picker__ends';
		ends.setAttribute( 'aria-live', 'polite' );

		const panel = document.createElement( 'div' );
		panel.className = 'pz-date-picker';
		panel.hidden = true;
		panel.setAttribute( 'role', 'dialog' );
		panel.setAttribute( 'aria-label', 'Choose your start date' );

		const resume = document.createElement( 'p' );
		resume.className = 'pz-date-picker__resume';
		resume.hidden = true;

		input.setAttribute( 'aria-describedby', hint.id );
		input.setAttribute( 'readonly', 'readonly' );
		input.setAttribute( 'inputmode', 'none' );
		input.setAttribute( 'aria-haspopup', 'dialog' );
		// WooCommerce writes "(optional)" because the field may stay empty during an
		// open-ended pause; otherwise the server requires it, so say just "Start date".
		const fieldLabel = document.querySelector( 'label[for="' + input.id + '"]' );
		if ( fieldLabel ) {
			fieldLabel.textContent = 'Start date';
		}
		holder.after( hint );
		hint.after( ends );
		ends.after( panel );
		holder.before( resume );

		function showEnd( d ) {
			const day = input.value ? find( d, input.value ) : null;
			ends.textContent = day && day.endDisplay ? 'Starts ' + day.display + ' · Ends ' + day.endDisplay : '';
			// The order summary (checkout-summary.js) shows the same dates under the plan.
			document.dispatchEvent( new CustomEvent( 'pz:start-date', { detail: day && day.endDisplay ? { start: day.display, end: day.endDisplay } : {} } ) );
		}

		function describe( d ) {
			if ( 'after_resume' === d.mode ) {
				holder.hidden = true;
				hint.hidden = true;
				ends.hidden = true;
				resume.hidden = false;
				resume.textContent = d.message || 'Starts the day after you resume.';
				return;
			}
			const parts = [ 'Monday to Saturday.' ];
			const earliest = d.earliest ? find( d, d.earliest ) : null;
			if ( earliest ) {
				parts.push( 'Earliest start: ' + earliest.display + '.' );
			}
			if ( d.currentEnd && d.today && d.currentEnd >= d.today ) {
				parts.push( 'Your new plan starts after your current plan ends.' );
			}
			hint.textContent = parts.join( ' ' );
			showEnd( d );
		}

		load().then( describe );

		function focusDay( button ) {
			panel.querySelectorAll( '.pz-date-picker__day' ).forEach( ( b ) => b.setAttribute( 'tabindex', '-1' ) );
			button.setAttribute( 'tabindex', '0' );
			button.focus();
		}

		async function open() {
			const d = await load( true );
			describe( d );
			if ( 'after_resume' === d.mode ) {
				return;
			}
			panel.innerHTML = '';
			const grid = document.createElement( 'div' );
			grid.className = 'pz-date-picker__grid';
			grid.setAttribute( 'role', 'grid' );
			[ 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun' ].forEach( ( name ) => {
				const head = document.createElement( 'span' );
				head.className = 'pz-date-picker__head';
				head.setAttribute( 'aria-hidden', 'true' );
				head.textContent = name;
				grid.appendChild( head );
			} );
			if ( d.days.length ) {
				for ( let i = 0; i < column( d.days[ 0 ].date ); i++ ) {
					grid.appendChild( document.createElement( 'span' ) );
				}
			}
			d.days.forEach( ( day, index ) => {
				const button = document.createElement( 'button' );
				button.type = 'button';
				button.className = 'pz-date-picker__day is-' + day.status;
				button.textContent = String( Number( day.date.slice( 8 ) ) );
				button.dataset.index = String( index );
				const month = day.display.split( ' ' )[ 2 ];
				if ( day.date.slice( 8 ) === '01' || 0 === index ) {
					button.dataset.month = month;
				}
				button.setAttribute( 'tabindex', '-1' );
				button.setAttribute( 'aria-disabled', day.status !== 'ok' ? 'true' : 'false' );
				button.title = day.reason || ( day.endDisplay ? 'Ends ' + day.endDisplay : day.display );
				button.setAttribute( 'aria-label', day.display + ( day.reason ? '. ' + day.reason : day.endDisplay ? '. Plan ends ' + day.endDisplay : '' ) );
				if ( day.date === input.value ) {
					button.classList.add( 'is-selected' );
					button.setAttribute( 'aria-pressed', 'true' );
				}
				button.addEventListener( 'click', () => pick( day ) );
				grid.appendChild( button );
			} );
			panel.appendChild( grid );
			const legend = document.createElement( 'p' );
			legend.className = 'pz-date-picker__legend';
			legend.textContent = 'Greyed-out days can’t be chosen: Sundays, kitchen holidays, days already locked and days your current plan still covers.';
			panel.appendChild( legend );
			panel.hidden = false;
			input.setAttribute( 'aria-expanded', 'true' );
			const first = panel.querySelector( '.is-selected' ) || panel.querySelector( '.is-ok' ) || panel.querySelector( '.pz-date-picker__day' );
			if ( first ) {
				focusDay( first );
			}
		}

		function pick( day ) {
			if ( day.status !== 'ok' ) {
				return;
			}
			setValue( input, day.date );
			close();
			showEnd( data );
			input.focus();
		}

		function close() {
			panel.hidden = true;
			input.setAttribute( 'aria-expanded', 'false' );
		}

		input.addEventListener( 'click', open );
		input.addEventListener( 'keydown', ( event ) => {
			if ( event.key === 'Enter' || event.key === ' ' || event.key === 'ArrowDown' ) {
				event.preventDefault();
				open();
			}
		} );
		panel.addEventListener( 'keydown', ( event ) => {
			if ( event.key === 'Escape' ) {
				close();
				input.focus();
				return;
			}
			const current = event.target.closest( '.pz-date-picker__day' );
			if ( ! current || ! data ) {
				return;
			}
			const index = Number( current.dataset.index );
			const col = column( data.days[ index ].date );
			const moves = { ArrowLeft: -1, ArrowRight: 1, ArrowUp: -7, ArrowDown: 7, Home: -col, End: 6 - col };
			if ( event.key === 'Enter' || event.key === ' ' ) {
				event.preventDefault();
				pick( data.days[ index ] );
				return;
			}
			if ( ! ( event.key in moves ) ) {
				return;
			}
			event.preventDefault();
			const target = panel.querySelector( '[data-index="' + Math.min( data.days.length - 1, Math.max( 0, index + moves[ event.key ] ) ) + '"]' );
			if ( target ) {
				focusDay( target );
			}
		} );
		document.addEventListener( 'click', ( event ) => {
			if ( ! panel.hidden && ! panel.contains( event.target ) && event.target !== input ) {
				close();
			}
		} );
	}

	/** The block checkout draws its fields late, so watch for the input. */
	function attach() {
		const input = document.getElementById( config.inputId ) || document.getElementById( 'pz_start_date' );
		if ( input && ! input.dataset.pzPicker ) {
			input.dataset.pzPicker = '1';
			if ( input.type === 'date' ) {
				input.type = 'text'; // Classic checkout: use our picker instead of the browser's.
			}
			build( input );
		}
	}

	attach();
	new MutationObserver( attach ).observe( document.body, { childList: true, subtree: true } );
} )();
