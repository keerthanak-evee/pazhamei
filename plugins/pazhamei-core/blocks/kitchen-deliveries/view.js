/**
 * pz/kitchen-deliveries front end (Interactivity API, store "pz/kitchen-deliveries").
 *
 * Shows today's deliveries (one row per customer) from the server. Buttons
 * call the REST routes /kitchen/deliveries/mark and /undo; the server checks
 * the date, the customer and the 15-minute undo window, and answers with the
 * whole list again. This file only filters, selects and shows that answer.
 */
import { store, getContext } from '@wordpress/interactivity';

const FALLBACK_ERROR = 'Something went wrong. Please try again.';

/**
 * Call a Pazhamei REST route with the nonce.
 *
 * @param {string} method HTTP method.
 * @param {string} path   Route under /pz/v1/.
 * @param {Object} body   JSON body (optional).
 * @return {Promise<{ok: boolean, data: any, message: string}>} The reply.
 */
async function api( method, path, body ) {
	try {
		const response = await fetch( state.restUrl + path, {
			method,
			credentials: 'same-origin',
			cache: 'no-store',
			headers: { 'Content-Type': 'application/json', 'X-WP-Nonce': state.nonce },
			body: body ? JSON.stringify( body ) : undefined,
		} );
		const json = await response.json();
		return { ok: !! json.ok, data: json.data, message: json.message || FALLBACK_ERROR };
	} catch ( e ) {
		return { ok: false, data: null, message: FALLBACK_ERROR };
	}
}

/** Take the server's list. */
function take( data ) {
	state.rows = data.rows;
	state.areas = data.areas;
	state.counts = data.counts;
	const ids = state.rows.map( ( r ) => r.customerId );
	state.selectedIds = state.selectedIds.filter( ( id ) => ids.includes( id ) );
}

/** The rows the filters show, with their tick state. */
function visibleRows() {
	return state.rows
		.filter( ( r ) => ( ! state.filterArea || r.area === state.filterArea ) && ( ! state.filterStatus || r.status === state.filterStatus ) )
		.map( ( r ) => ( { ...r, selected: state.selectedIds.includes( r.customerId ) } ) );
}

/** Send a mark or undo for some customers. */
async function send( path, ids, status ) {
	state.busy = true;
	state.message = '';
	const body = { date: state.date, customer_ids: ids };
	if ( status ) {
		body.status = status;
	}
	const reply = await api( 'POST', 'kitchen/deliveries/' + path, body );
	state.busy = false;
	if ( ! reply.ok ) {
		state.message = reply.message;
		return false;
	}
	take( reply.data );
	state.lastIds = ids;
	state.selectedIds = [];
	state.confirm = null;
	state.message = reply.data.changed + ( reply.data.changed === 1 ? ' customer updated.' : ' customers updated.' );
	return true;
}

const { state } = store( 'pz/kitchen-deliveries', {
	state: {
		get visible() {
			return visibleRows();
		},
		get visibleCountText() {
			return '(' + visibleRows().length + ')';
		},
		get allSelected() {
			const rows = visibleRows();
			return rows.length > 0 && rows.every( ( r ) => r.selected );
		},
		get hasSelection() {
			return state.canMark && state.selectedIds.length > 0;
		},
		get selectedRows() {
			return state.rows.filter( ( r ) => state.selectedIds.includes( r.customerId ) );
		},
		get selectionText() {
			const rows = state.selectedRows;
			const meals = rows.reduce( ( sum, r ) => sum + r.meals, 0 );
			return rows.length + ( rows.length === 1 ? ' customer' : ' customers' ) + ' selected · ' + meals + ( meals === 1 ? ' lunch' : ' lunches' );
		},
		get confirmText() {
			if ( ! state.confirm ) {
				return '';
			}
			const n = state.confirm.ids.length;
			const label = state.confirm.status === 'delivered' ? 'delivered' : 'not delivered';
			return 'Mark ' + n + ( n === 1 ? ' customer' : ' customers' ) + ' as ' + label + '?';
		},
		get canUndoLast() {
			return state.lastIds.length > 0 && state.rows.some( ( r ) => state.lastIds.includes( r.customerId ) && r.canUndo );
		},
		get mealsText() {
			const row = getContext().row;
			return '· ' + row.meals + ( row.meals === 1 ? ' lunch' : ' lunches' );
		},
		get markedText() {
			const row = getContext().row;
			if ( ! row.markedAt || ! [ 'delivered', 'failed' ].includes( row.status ) ) {
				return '';
			}
			return row.markedAt + ( row.markedBy ? ' · ' + row.markedBy : '' );
		},
		get showDelivered() {
			return getContext().row.status === 'pending';
		},
		get showFailed() {
			return [ 'pending', 'delivered', 'unconfirmed' ].includes( getContext().row.status );
		},
	},
	actions: {
		setArea( event ) {
			state.filterArea = event.target.value;
		},
		setStatus( event ) {
			state.filterStatus = event.target.value;
		},
		toggleRow() {
			const id = getContext().row.customerId;
			state.selectedIds = state.selectedIds.includes( id ) ? state.selectedIds.filter( ( x ) => x !== id ) : [ ...state.selectedIds, id ];
		},
		toggleAll() {
			const rows = visibleRows();
			const all = rows.length > 0 && rows.every( ( r ) => r.selected );
			const ids = rows.map( ( r ) => r.customerId );
			state.selectedIds = all ? state.selectedIds.filter( ( id ) => ! ids.includes( id ) ) : [ ...new Set( [ ...state.selectedIds, ...ids ] ) ];
		},
		clearSelection() {
			state.selectedIds = [];
		},
		markRowDelivered() {
			return send( 'mark', [ getContext().row.customerId ], 'delivered' );
		},
		markRowFailed() {
			return send( 'mark', [ getContext().row.customerId ], 'failed' );
		},
		undoRow() {
			return send( 'undo', [ getContext().row.customerId ] );
		},
		askDelivered() {
			// Only rows that would really change are counted and sent.
			const ids = state.selectedRows.filter( ( r ) => r.status === 'pending' ).map( ( r ) => r.customerId );
			state.confirm = ids.length ? { status: 'delivered', ids } : null;
			state.message = ids.length ? '' : 'None of the selected customers is pending.';
		},
		askFailed() {
			const ids = state.selectedRows.filter( ( r ) => [ 'pending', 'delivered', 'unconfirmed' ].includes( r.status ) ).map( ( r ) => r.customerId );
			state.confirm = ids.length ? { status: 'failed', ids } : null;
			state.message = ids.length ? '' : 'None of the selected customers can be marked not delivered.';
		},
		confirmYes() {
			return send( 'mark', state.confirm.ids, state.confirm.status );
		},
		confirmNo() {
			state.confirm = null;
		},
		undoLast() {
			const ids = state.rows.filter( ( r ) => state.lastIds.includes( r.customerId ) && r.canUndo ).map( ( r ) => r.customerId );
			return send( 'undo', ids );
		},
	},
	callbacks: {
		// Refresh every minute: shows other kitchen users' changes and ends the Undo buttons on time.
		start() {
			setInterval( async () => {
				if ( state.busy || state.confirm ) {
					return;
				}
				const reply = await api( 'GET', 'kitchen/deliveries' );
				if ( reply.ok ) {
					take( reply.data );
				}
			}, 60000 );
		},
	},
} );
