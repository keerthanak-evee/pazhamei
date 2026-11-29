/**
 * pz/account-rail front end (Interactivity API, store "pz/account-rail").
 * On a phone the menu folds behind a button; this opens and closes it.
 * On a wide screen the menu is always shown and the button is hidden by CSS.
 */
import { store, getContext } from '@wordpress/interactivity';

store( 'pz/account-rail', {
	actions: {
		toggle() {
			const context = getContext();
			context.open = ! context.open;
		},
	},
} );
