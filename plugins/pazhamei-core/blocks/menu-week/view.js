/**
 * pz/menu-week front end (Interactivity API, store "pz/menu-week").
 * The meal-type cards and the This week / Next week switch change which
 * table is shown, without a reload. The server renders every table; this
 * only shows one and hides the rest.
 */
import { store, getContext, getElement } from '@wordpress/interactivity';

store( 'pz/menu-week', {
	state: {
		get isTypePicked() {
			return getContext().type === getElement().attributes[ 'data-type' ];
		},
		get isWeekPicked() {
			return String( getContext().week ) === getElement().attributes[ 'data-week' ];
		},
		get isTableShown() {
			const { attributes } = getElement();
			const context = getContext();
			return (
				context.type === attributes[ 'data-type' ] &&
				String( context.week ) === attributes[ 'data-week' ]
			);
		},
	},
	actions: {
		pickType( event ) {
			getContext().type = event.currentTarget.dataset.type;
		},
		pickWeek( event ) {
			getContext().week = Number( event.currentTarget.dataset.week );
		},
	},
} );
