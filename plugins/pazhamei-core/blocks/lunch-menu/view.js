/**
 * pz/lunch-menu front end (Interactivity API, store "pz/lunch-menu").
 *
 * The server prints the frame and the published weeks as JSON
 * (<script data-ref="data">). This file keeps three choices (meal type, week,
 * day) and redraws the day card, the six day cards and the "Week at a glance"
 * table from the JSON. Every value is put in with textContent or escaped, so
 * menu text can never add markup.
 */
import { store, getElement } from '@wordpress/interactivity';

const views = new WeakMap();

const esc = ( text ) =>
	String( text ?? '' ).replace( /[&<>"']/g, ( c ) => ( { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[ c ] ) );

const ref = ( root, name ) => root.querySelector( `[data-ref="${ name }"]` );

/** Badge positions on the standard five-compartment tray, as % of the photo: [right edge, bottom edge] of each compartment. */
const BADGES = [
	[ 62.9, 84.9 ],
	[ 34.6, 43.8 ],
	[ 62.8, 43.7 ],
	[ 89.1, 43.5 ],
	[ 89.6, 84.9 ],
];

function currentDay( view ) {
	const week = view.data.weeks[ view.week ];
	return week.types[ view.type ][ view.day ];
}

function draw( root ) {
	const view = views.get( root );
	const { weeks } = view.data;
	const week = weeks[ view.week ];
	const day = currentDay( view );

	root.querySelectorAll( '[data-act="type"]' ).forEach( ( button ) => {
		button.setAttribute( 'aria-pressed', button.dataset.type === view.type ? 'true' : 'false' );
	} );

	// Week selector.
	ref( root, 'week-name' ).textContent = week.label;
	ref( root, 'week-select' ).innerHTML = weeks
		.map( ( w, i ) => `<option value="${ i }"${ i === view.week ? ' selected' : '' }>${ esc( w.label + ' · ' + w.range ) }</option>` )
		.join( '' );
	root.querySelector( '[data-act="week-prev"]' ).disabled = view.week <= 0;
	root.querySelector( '[data-act="week-next"]' ).disabled = view.week >= weeks.length - 1;
	const position = view.week * 6 + view.day;
	root.querySelector( '[data-act="day-prev"]' ).disabled = position <= 0;
	root.querySelector( '[data-act="day-next"]' ).disabled = position >= weeks.length * 6 - 1;

	// Day card.
	ref( root, 'day-title' ).textContent = `${ day.weekday }’s lunch`;
	const chip = ref( root, 'day-kcal' );
	chip.hidden = day.empty || day.total <= 0;
	chip.textContent = `~${ day.total } kcal`;

	const tray = ref( root, 'tray' );
	if ( day.empty ) {
		tray.innerHTML = '<p class="pz-lunch__tray-empty">This week’s menu is being planned.</p>';
	} else {
		const picture = day.photo ? `<img src="${ esc( day.photo ) }" alt="${ esc( `${ day.weekday }’s lunch: ${ day.rows.map( ( r ) => r.name ).filter( Boolean ).join( ', ' ) }` ) }">` : '';
		const badges = day.rows
			.map( ( row, i ) => `<button type="button" class="pz-lunch__badge" data-n="${ i }" style="left:${ BADGES[ i ][ 0 ] }%;top:${ BADGES[ i ][ 1 ] }%" aria-label="${ esc( `${ row.number }, ${ row.label }: ${ row.name || 'not listed' }` ) }">${ row.number }</button>` )
			.join( '' );
		tray.innerHTML = picture + ( day.photo ? badges : '' );
	}

	ref( root, 'rows' ).innerHTML = day.empty
		? '<p class="pz-lunch__rows-empty">The kitchen has not published this day’s lunch yet.</p>'
		: day.rows
				.map(
					( row, i ) =>
						`<div class="pz-lunch__row" data-n="${ i }"><span class="pz-lunch__num">${ row.number }</span><span class="pz-lunch__label">${ esc( row.label ) }</span><strong>${ esc( row.name || '—' ) }</strong><span class="pz-lunch__energy">${ row.kcal > 0 ? esc( row.kcal ) + ' kcal' : '' }</span></div>`
				)
				.join( '' );

	const contains = ref( root, 'contains' );
	contains.hidden = day.empty || ! day.contains.length;
	contains.textContent = day.contains.length ? `Contains: ${ day.contains.join( ', ' ) }` : '';

	// The six day cards.
	ref( root, 'week-title' ).textContent = `${ week.title } lunches`;
	ref( root, 'days' ).innerHTML = week.types[ view.type ]
		.map( ( d, i ) => {
			const thumb = d.photoThumb ? `<img src="${ esc( d.photoThumb ) }" alt="" loading="lazy">` : '<span class="pz-lunch__thumb-empty"></span>';
			const name = d.empty ? 'Menu being planned' : d.main;
			const kcal = ! d.empty && d.total > 0 ? `~${ d.total } kcal` : '';
			return `<button type="button" class="pz-lunch__daycard" data-act="day" data-day="${ i }" aria-pressed="${ i === view.day ? 'true' : 'false' }"><span class="pz-lunch__weekday">${ esc( d.weekday ) }</span><span class="pz-lunch__thumb${ d.empty ? ' is-empty' : '' }">${ d.empty ? '' : thumb }</span><strong>${ esc( name ) }</strong><small>${ esc( kcal ) }</small></button>`;
		} )
		.join( '' );
}

function drawGlance( root ) {
	const view = views.get( root );
	const week = view.data.weeks[ view.week ];
	const type = view.data.tabs[ view.type ];
	ref( root, 'glance-title' ).textContent = `${ week.title } · ${ type }`;
	const days = week.types[ view.type ];
	const head = days[ 0 ].rows.map( ( r ) => `<th scope="col">${ esc( r.label ) }</th>` ).join( '' );
	const body = days
		.map( ( d, i ) => {
			const cells = d.empty
				? '<td colspan="6">Menu being planned</td>'
				: d.rows.map( ( r ) => `<td data-label="${ esc( r.label ) }">${ esc( r.name || '—' ) }</td>` ).join( '' ) + `<td data-label="Calories">${ d.total > 0 ? '~' + d.total + ' kcal' : '' }</td>`;
			return `<tr><th scope="row"><button type="button" data-act="day" data-day="${ i }">${ esc( d.weekday ) }</button></th>${ cells }</tr>`;
		} )
		.join( '' );
	ref( root, 'glance-body' ).innerHTML = `<div class="pz-lunch__table-wrap"><table class="pz-lunch__table"><thead><tr><th scope="col">Day</th>${ head }<th scope="col">Calories</th></tr></thead><tbody>${ body }</tbody></table></div><p class="pz-lunch__note">Calories are estimated per lunch.</p>`;
}

function light( root, n, on ) {
	root.querySelectorAll( `.pz-lunch__badge[data-n="${ n }"], .pz-lunch__row[data-n="${ n }"]` ).forEach( ( el ) => el.classList.toggle( 'is-lit', on ) );
}

function step( view, change ) {
	const total = view.data.weeks.length * 6;
	const next = Math.min( total - 1, Math.max( 0, view.week * 6 + view.day + change ) );
	view.week = Math.floor( next / 6 );
	view.day = next % 6;
}

store( 'pz/lunch-menu', {
	actions: {
		click( event ) {
			const root = getElement().ref;
			const view = views.get( root );
			const button = event.target.closest( '[data-act]' );
			if ( ! view || ! button || ! root.contains( button ) ) {
				return;
			}
			switch ( button.dataset.act ) {
				case 'type':
					view.type = button.dataset.type;
					break;
				case 'week-prev':
					view.week = Math.max( 0, view.week - 1 );
					break;
				case 'week-next':
					view.week = Math.min( view.data.weeks.length - 1, view.week + 1 );
					break;
				case 'day-prev':
					step( view, -1 );
					break;
				case 'day-next':
					step( view, 1 );
					break;
				case 'day':
					view.day = Number( button.dataset.day );
					ref( root, 'glance-dialog' ).close();
					break;
				case 'glance':
					drawGlance( root );
					ref( root, 'glance-dialog' ).showModal();
					return;
				case 'serving':
					ref( root, 'serving-dialog' )?.showModal();
					return;
				case 'close':
					button.closest( 'dialog' ).close();
					return;
				default:
					return;
			}
			draw( root );
		},
		change( event ) {
			const root = getElement().ref;
			const view = views.get( root );
			if ( view && event.target.matches( '[data-ref="week-select"]' ) ) {
				view.week = Number( event.target.value );
				draw( root );
			}
		},
	},
	callbacks: {
		init() {
			const root = getElement().ref;
			const holder = ref( root, 'data' );
			if ( ! holder || views.has( root ) ) {
				return;
			}
			const data = JSON.parse( holder.textContent );
			// Open on today's lunch when today is in the first week, else on that week's Monday.
			const today = data.weeks[ 0 ].types.VEG.findIndex( ( d ) => d.date === data.today );
			views.set( root, { data, type: 'VEG', week: 0, day: Math.max( 0, today ) } );
			draw( root );

			// Hovering or focusing a badge lights the matching row, and the other way round.
			[ 'pointerover', 'focusin' ].forEach( ( name ) =>
				root.addEventListener( name, ( e ) => {
					const el = e.target.closest?.( '[data-n]' );
					if ( el ) {
						light( root, el.dataset.n, true );
					}
				} )
			);
			[ 'pointerout', 'focusout' ].forEach( ( name ) =>
				root.addEventListener( name, ( e ) => {
					const el = e.target.closest?.( '[data-n]' );
					if ( el ) {
						light( root, el.dataset.n, false );
					}
				} )
			);

			// Close the "Choose a plan" menu when something else is clicked; close dialogs on a backdrop click.
			document.addEventListener( 'click', ( e ) => {
				const choose = ref( root, 'choose' );
				if ( choose && ! choose.contains( e.target ) ) {
					choose.open = false;
				}
			} );
			root.querySelectorAll( 'dialog' ).forEach( ( dialog ) =>
				dialog.addEventListener( 'click', ( e ) => {
					if ( e.target === dialog ) {
						dialog.close();
					}
				} )
			);
		},
	},
} );
