/**
 * pz/order-builder front end (Interactivity API).
 *
 * The page holds the plans and their prices (from render.php), the chosen
 * plan length, lunches per meal type and the coupon. The steppers update the
 * screen at once; every change is also sent to POST /pz/v1/order/cart, which
 * rebuilds the WooCommerce cart and answers with the server's totals and any
 * message. The server's answer always wins, and checkout checks it all again.
 */
import { store, getContext, getElement } from '@wordpress/interactivity';

const TYPES = { VEG: 'Veg', NONVEG: 'Non-Veg', MIXED: 'Mixed' };
const KEYS = Object.keys( TYPES );
const rupees = new Intl.NumberFormat( 'en-IN', { style: 'currency', currency: 'INR', minimumFractionDigits: 0, maximumFractionDigits: 2 } );
const money = ( n ) => rupees.format( n );
const plural = ( n, one, many = one + 's' ) => n + ' ' + ( 1 === n ? one : many );

let timer = null;
let asked = 0;

/** Lunches a day in a mix. */
const total = ( mix ) => KEYS.reduce( ( sum, key ) => sum + ( mix[ key ] || 0 ), 0 );

/** Meals subtotal of a mix on a plan, from the prices the server gave. */
const subtotalOf = ( plans, slug, mix ) => {
	const plan = plans[ slug ];
	if ( ! plan ) {
		return 0;
	}
	return KEYS.reduce( ( sum, key ) => sum + ( mix[ key ] || 0 ) * ( plan.prices[ key ] ? plan.prices[ key ].amount : 0 ), 0 );
};

/** A mix squeezed into a plan: the trial is one lunch, the rest up to the limit. */
const clamp = ( mix, slug, max ) => {
	let room = 'trial' === slug ? 1 : max;
	const out = {};
	for ( const key of KEYS ) {
		out[ key ] = Math.min( mix[ key ] || 0, room );
		room -= out[ key ];
	}
	return out;
};

const { state, actions } = store( 'pz/order-builder', {
	state: {
		get count() {
			return total( state.mix );
		},
		get current() {
			return state.plans[ state.plan ] || null;
		},
		get valid() {
			return !! state.current && state.count > 0 && state.count <= state.max && ! state.current.refusal;
		},
		get nothingChosen() {
			return ! state.plan && 0 === state.count;
		},
		get countText() {
			return state.count >= state.max ? 'Limit reached (' + state.max + ')' : state.count + ' of ' + state.max + ' selected';
		},
		get barOn() {
			return getContext().bar < state.count;
		},
		get lengthPressed() {
			return getContext().slug === state.plan ? 'true' : 'false';
		},
		get rowQty() {
			return String( state.mix[ getContext().type ] || 0 );
		},
		get rowQtyNum() {
			return state.mix[ getContext().type ] || 0;
		},
		get rowPrice() {
			const price = state.current && state.current.prices[ getContext().type ];
			return price ? price.display : '—';
		},
		get rowPer() {
			const price = state.current && state.current.prices[ getContext().type ];
			if ( ! price ) {
				return state.current ? 'Not available' : 'Choose a plan';
			}
			return 1 === state.current.days ? 'Trial lunch' : price.perLunch + ' / lunch';
		},
		get lessOff() {
			return ! state.current || ! state.mix[ getContext().type ] ? 'true' : 'false';
		},
		get moreOff() {
			const room = state.current && 1 === state.current.days ? 1 : state.max;
			const price = state.current && state.current.prices[ getContext().type ];
			return ! price || state.count >= room ? 'true' : 'false';
		},
		get limitText() {
			if ( ! state.current ) {
				return 'Choose a plan length above to see prices and add meals.';
			}
			if ( state.current.refusal ) {
				return state.current.refusal;
			}
			if ( ! state.count ) {
				return 'Choose at least one meal to continue.';
			}
			if ( 1 === state.current.days ) {
				return 'The 1-day trial is one lunch, bought on its own.';
			}
			if ( state.count >= state.max ) {
				return 'You’ve reached the limit of ' + plural( state.max, 'meal' ) + ' per order. Reduce a quantity to add another meal.';
			}
			return '';
		},
		get sumPlan() {
			return state.current ? state.current.days + '-day plan' : 'Choose a plan';
		},
		get sumCount() {
			if ( ! state.current || ! state.count ) {
				return 'No meals selected';
			}
			// Same words as the checkout and order summaries (Domain/PlanHeading).
			if ( 1 === state.current.days ) {
				return plural( state.count, 'lunch', 'lunches' );
			}
			return plural( state.count, 'lunch', 'lunches' ) + ' a day · ' + plural( state.count * state.current.days, 'lunch', 'lunches' );
		},
		get itemEach() {
			const price = state.current && state.current.prices[ getContext().type ];
			return price ? ( state.mix[ getContext().type ] || 0 ) + ' × ' + price.display : '';
		},
		get itemTotal() {
			const price = state.current && state.current.prices[ getContext().type ];
			return price ? money( ( state.mix[ getContext().type ] || 0 ) * price.amount ) : '';
		},
		get subtotal() {
			return money( subtotalOf( state.plans, state.plan, state.mix ) );
		},
		get discount() {
			return state.synced && state.server ? state.server.discount : '';
		},
		get mealTotal() {
			if ( state.synced && state.server ) {
				return state.server.mealTotal;
			}
			return money( subtotalOf( state.plans, state.plan, state.mix ) );
		},
		get couponLabel() {
			return state.coupon ? state.coupon + ' applied' : '';
		},
		get dialogHeading() {
			if ( 'reset' === state.dialog ) {
				return 'Start a new order?';
			}
			const plan = state.plans[ state.pendingPlan ];
			return plan ? 'Switch to ' + plural( plan.days, 'day' ) + '?' : '';
		},
		get dialogText() {
			if ( 'reset' === state.dialog ) {
				return 'This clears the plan, your meals and any coupon.';
			}
			if ( 'trial' === state.pendingPlan ) {
				return 'One plan length per order. The trial is one lunch, so your order becomes a single lunch.';
			}
			return 'One plan length per order. Keep your ' + plural( state.count, 'meal' ) + ' a day and update the whole order to the new prices.';
		},
		get dialogCompare() {
			return 'switch' === state.dialog;
		},
		get compareFrom() {
			return state.current ? state.current.days + '-day plan · ' + plural( state.count * state.current.days, 'lunch', 'lunches' ) : '';
		},
		get compareFromTotal() {
			return money( subtotalOf( state.plans, state.plan, state.mix ) );
		},
		get compareTo() {
			const plan = state.plans[ state.pendingPlan ];
			const mix = clamp( state.mix, state.pendingPlan, state.max );
			return plan ? plan.days + '-day plan · ' + plural( total( mix ) * plan.days, 'lunch', 'lunches' ) : '';
		},
		get compareToTotal() {
			return money( subtotalOf( state.plans, state.pendingPlan, clamp( state.mix, state.pendingPlan, state.max ) ) );
		},
		get dialogConfirm() {
			if ( 'reset' === state.dialog ) {
				return 'Start over';
			}
			const plan = state.plans[ state.pendingPlan ];
			return plan ? 'Switch to ' + plan.days + '-day plan' : '';
		},
		get dialogCancel() {
			if ( 'reset' === state.dialog ) {
				return 'Keep my order';
			}
			return state.current ? 'Keep ' + state.current.days + '-day plan' : 'Cancel';
		},
	},

	actions: {
		pickPlan() {
			const slug = getContext().slug;
			const plan = state.plans[ slug ];
			if ( ! plan || slug === state.plan ) {
				return;
			}
			if ( plan.refusal ) {
				state.live = plan.refusal;
				return;
			}
			if ( state.current && state.count > 0 ) {
				state.pendingPlan = slug;
				state.dialog = 'switch';
				return;
			}
			actions.setPlan( slug );
		},
		setPlan( slug ) {
			state.plan = slug;
			state.mix = state.count ? clamp( state.mix, slug, state.max ) : { VEG: 1, NONVEG: 0, MIXED: 0 };
			actions.changed( true );
		},
		less() {
			const type = getContext().type;
			if ( ! state.current || ! state.mix[ type ] ) {
				return;
			}
			state.mix = { ...state.mix, [ type ]: state.mix[ type ] - 1 };
			actions.changed( false );
		},
		more() {
			const type = getContext().type;
			const room = state.current && 1 === state.current.days ? 1 : state.max;
			if ( ! state.current || ! state.current.prices[ type ] ) {
				state.live = 'Choose a plan length first.';
				return;
			}
			if ( state.count >= room ) {
				state.live = state.limitText;
				return;
			}
			state.mix = { ...state.mix, [ type ]: ( state.mix[ type ] || 0 ) + 1 };
			actions.changed( false );
		},
		/** After any change: tell screen readers, then send it (soon, or at once). */
		changed( now ) {
			state.synced = false;
			state.pageError = '';
			state.live = state.valid ? state.countText + '. ' + state.sumCount + '. Meal total ' + state.mealTotal + '.' : state.limitText;
			clearTimeout( timer );
			if ( now ) {
				actions.sync();
			} else {
				timer = setTimeout( () => actions.sync(), 350 );
			}
		},
		toggleCoupon() {
			state.couponOpen = ! state.couponOpen;
			state.couponError = '';
		},
		typeCoupon( event ) {
			state.couponInput = event.target.value;
		},
		*applyCoupon( event ) {
			event.preventDefault();
			const code = state.couponInput.trim();
			if ( ! code ) {
				state.couponError = 'Please enter a coupon code.';
				return;
			}
			yield actions.sync( code );
			if ( state.server && state.server.coupon ) {
				state.couponOpen = false;
				state.couponInput = '';
				state.live = state.coupon + ' applied. Meal total ' + state.mealTotal + '.';
			}
		},
		*removeCoupon() {
			yield actions.sync( '' );
			state.live = 'Coupon removed. Meal total ' + state.mealTotal + '.';
		},
		askReset() {
			state.dialog = 'reset';
		},
		confirmDialog() {
			const kind = state.dialog;
			state.dialog = '';
			if ( 'reset' === kind ) {
				state.plan = '';
				state.mix = { VEG: 0, NONVEG: 0, MIXED: 0 };
				state.coupon = '';
				state.couponOpen = false;
				state.couponInput = '';
				state.server = null;
				clearTimeout( timer );
				actions.sync( '' );
				state.live = 'Order cleared.';
			} else if ( 'switch' === kind && state.pendingPlan ) {
				actions.setPlan( state.pendingPlan );
			}
			state.pendingPlan = '';
		},
		cancelDialog() {
			state.dialog = '';
			state.pendingPlan = '';
		},
		closeDialog() {
			state.dialog = '';
		},
		/**
		 * Send the choice to the server and take its answer.
		 *
		 * @param {string|undefined} coupon Leave out to keep the coupon, '' removes it, a code applies it.
		 */
		*sync( coupon ) {
			clearTimeout( timer );
			const mine = ++asked;
			const body = { plan: state.plan || 'none', mix: state.mix };
			if ( 'string' === typeof coupon ) {
				body.coupon = coupon;
			}
			state.busy = true;
			try {
				const response = yield fetch( state.endpoint, {
					method: 'POST',
					credentials: 'same-origin',
					headers: { 'Content-Type': 'application/json', 'X-WP-Nonce': state.nonce },
					body: JSON.stringify( body ),
				} );
				const reply = yield response.json();
				if ( mine !== asked ) {
					return; // A newer change is on its way.
				}
				if ( ! reply.ok ) {
					state.pageError = reply.message || 'Something went wrong. Please try again.';
					return;
				}
				const data = reply.data;
				state.server = data;
				state.coupon = data.coupon;
				state.couponError = data.couponError;
				state.synced = true;
				if ( state.valid && data.errors.length ) {
					state.pageError = data.errors[ 0 ];
				}
			} catch ( e ) {
				if ( mine === asked ) {
					state.pageError = 'We couldn’t reach the kitchen’s server. Please check your connection and try again.';
				}
			} finally {
				if ( mine === asked ) {
					state.busy = false;
				}
			}
		},
		*next() {
			if ( ! state.valid ) {
				state.live = state.limitText;
				return;
			}
			yield actions.sync();
			if ( state.server && state.server.ready ) {
				window.location.assign( state.server.checkout || state.checkoutUrl );
			} else if ( state.server && state.server.errors.length ) {
				state.pageError = state.server.errors[ 0 ];
			}
		},
	},

	callbacks: {
		/** Put the starting choice in the cart, so a reload or Back keeps it. */
		start() {
			if ( state.plan ) {
				actions.sync();
			}
		},
		/** Hide the phone bar while the summary panel is on screen. */
		watchSummary() {
			const { ref } = getElement();
			if ( ! ref || ! ( 'IntersectionObserver' in window ) ) {
				return;
			}
			const watcher = new IntersectionObserver( ( entries ) => {
				state.summaryInView = entries[ 0 ].isIntersecting;
			} );
			watcher.observe( ref );
			return () => watcher.disconnect();
		},
		/** Open or close the dialog when state.dialog changes. */
		showDialog() {
			const { ref } = getElement();
			if ( ! ref ) {
				return;
			}
			if ( state.dialog && ! ref.open ) {
				ref.showModal();
			} else if ( ! state.dialog && ref.open ) {
				ref.close();
			}
		},
	},
} );
