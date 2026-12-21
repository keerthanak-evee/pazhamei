/**
 * pz/plan-choices front end (Interactivity API, store "pz/plan-choices").
 * Opens and closes the "Check delivery area" pop-up. Without JavaScript the
 * button does nothing, and the plan cards still work.
 */
import { store, getElement } from '@wordpress/interactivity';

store( 'pz/plan-choices', {
	actions: {
		open() {
			const root = getElement().ref.closest( '.pz-plans' );
			root?.querySelector( 'dialog' )?.showModal();
		},
		close() {
			getElement().ref.closest( 'dialog' )?.close();
		},
		backdrop( event ) {
			if ( event.target === event.currentTarget ) {
				event.currentTarget.close();
			}
		},
	},
} );
