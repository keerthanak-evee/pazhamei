<?php
/**
 * ActivationService: turns the paid lines of an order into packs.
 *
 * One pack per order line: a meal type with a quantity (lunches a day). The
 * packs of one order start together and share every day (rule 5); they are
 * created in one transaction, then reflow() lays them out once.
 *
 * Idempotent on order_item_id: a repeated payment webhook, or the order
 * moving from processing to completed, finds the existing pack and does
 * nothing. The UNIQUE key on order_item_id backs this up when two requests
 * arrive at the same moment.
 *
 * If the customer already has an open pack from another order, the new packs
 * are queued behind it (rule 9); otherwise they are active. Then reflow() gives it dates.
 *
 * @package Pazhamei
 */

namespace Pazhamei\Services;

use Pazhamei\Domain\Actor;
use Pazhamei\Domain\Dates;
use Pazhamei\Domain\Pack;
use Pazhamei\Domain\PackStatus;
use Pazhamei\Domain\Plans;
use Pazhamei\Domain\Reflow;
use Pazhamei\Domain\RuleViolation;
use Pazhamei\Domain\TrialIdentity;
use Pazhamei\Repositories\DuplicateKey;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Paid order line → pack.
 */
final class ActivationService {

	private Engine $engine;

	/**
	 * @param Engine $engine Engine.
	 */
	public function __construct( Engine $engine ) {
		$this->engine = $engine;
	}

	/**
	 * Create the pack for an order line, or return the one that already exists.
	 *
	 * @param PackRequest $request Order line details.
	 * @param Actor       $actor   Usually Actor::system().
	 * @return array{pack: Pack, created: bool}
	 * @throws RuleViolation When the order line is not a valid plan.
	 */
	public function activate( PackRequest $request, Actor $actor ): array {
		return $this->activate_order( array( $request ), $actor )[0];
	}

	/**
	 * Create the packs for all plan lines of one order (same customer), or
	 * return the ones that already exist. One transaction, one reflow, and one
	 * "plan activated" event (with the order's first new pack).
	 *
	 * @param PackRequest[] $requests Order lines.
	 * @param Actor         $actor    Usually Actor::system().
	 * @return array<int, array{pack: Pack, created: bool}> One result per request, in order.
	 * @throws RuleViolation When a line is not a valid plan.
	 */
	public function activate_order( array $requests, Actor $actor ): array {
		if ( ! $requests ) {
			return array();
		}
		foreach ( $requests as $request ) {
			$this->validate( $request );
		}
		$customer_id = $requests[0]->customer_id;

		// A repeated webhook: every line already has its pack. Nothing to lock or change.
		$existing = array();
		foreach ( $requests as $request ) {
			$pack = $this->engine->stores->subscriptions->find_by_order_item( $request->order_item_id );
			if ( ! $pack ) {
				$existing = null;
				break;
			}
			$existing[] = array(
				'pack'    => $pack,
				'created' => false,
			);
		}
		if ( null !== $existing ) {
			return $existing;
		}

		$results = $this->engine->customer_tx(
			$customer_id,
			function () use ( $requests, $actor, $customer_id ) {
				$results = array();
				foreach ( $requests as $request ) {
					$results[] = $this->create( $request, $actor );
				}
				$new = array_values( array_filter( $results, static fn( $r ) => $r['created'] ) );
				if ( $new ) {
					$ids = implode( ', #', array_map( static fn( $r ) => $r['pack']->id, $new ) );
					$this->engine->reflow()->run( $customer_id, $actor, 'New pack #' . $ids, 'initial' );
				}
				// Fresh copies, with the dates reflow gave them.
				return array_map(
					fn( $r ) => array(
						'pack'    => $r['pack'] ? $this->engine->stores->subscriptions->find( $r['pack']->id ) : null,
						'created' => $r['created'],
					),
					$results
				);
			}
		);

		foreach ( $results as $result ) {
			if ( $result['created'] ) {
				$this->engine->emit( 'pack_activated', array( $result['pack']->id ) );
				break; // One welcome email per order: it lists every lunch of the order.
			}
		}
		return $results;
	}

	/**
	 * Insert the pack and lay out its meals. Runs inside the customer's transaction.
	 *
	 * @param PackRequest $request Order line details.
	 * @param Actor       $actor   Who.
	 * @return array{pack: Pack, created: bool}
	 */
	private function create( PackRequest $request, Actor $actor ): array {
		$stores = $this->engine->stores;

		// Checked again under the customer lock: another request may have won the race.
		$existing = $stores->subscriptions->find_by_order_item( $request->order_item_id );
		if ( $existing ) {
			return array(
				'pack'    => $existing,
				'created' => false,
			);
		}

		// Open packs of other orders. Packs of this order (earlier lines) share its status: they start together.
		$open = Reflow::in_walk_order( $stores->subscriptions->for_customer( $request->customer_id, PackStatus::OPEN ) );
		$same = array_values( array_filter( $open, static fn( Pack $p ) => $request->order_id > 0 && $p->order_id === $request->order_id ) );
		$open = array_values( array_filter( $open, static fn( Pack $p ) => ! ( $request->order_id > 0 && $p->order_id === $request->order_id ) ) );
		$now  = $this->engine->stamp();

		$pack                  = new Pack();
		$pack->customer_id     = $request->customer_id;
		$pack->order_id        = $request->order_id;
		$pack->order_item_id   = $request->order_item_id;
		$pack->product_id      = $request->product_id;
		$pack->plan_code       = $request->plan_code;
		$pack->meal_type       = $request->meal_type;
		$pack->quantity        = $request->quantity;
		$pack->total_meals     = Plans::meals_for_code( $request->plan_code );
		$pack->requested_start = $request->requested_start;
		if ( $same ) {
			$pack->status          = $same[0]->status === PackStatus::QUEUED ? PackStatus::QUEUED : PackStatus::ACTIVE;
			$pack->renewed_from_id = $same[0]->renewed_from_id;
		} else {
			$pack->status          = $open ? PackStatus::QUEUED : PackStatus::ACTIVE; // Rule 9.
			$pack->renewed_from_id = $open ? end( $open )->id : null;
		}
		$pack->created_at      = $now;
		$pack->updated_at      = $now;

		try {
			$pack->id = $stores->subscriptions->insert( $pack );
		} catch ( DuplicateKey $duplicate ) {
			return array(
				'pack'    => $stores->subscriptions->find_by_order_item( $request->order_item_id ),
				'created' => false,
			);
		}

		if ( 'TRIAL' === $pack->plan_code ) {
			$stores->trial_claims->insert(
				$pack->customer_id,
				$pack->id,
				TrialIdentity::mobile_key( $request->mobile ),
				TrialIdentity::address_key( $request->pincode, $request->address_line ),
				$now
			);
		}
		$this->remember_contact( $request );

		$this->engine->log( 'subscription', $pack->id, 'activated', null, $pack->to_array(), $actor, 'Order #' . $request->order_id );

		return array(
			'pack'    => $pack,
			'created' => true,
		);
	}

	/**
	 * Refuse order lines that are not a valid plan.
	 *
	 * @param PackRequest $request Order line details.
	 * @throws RuleViolation When something is missing or unknown.
	 */
	private function validate( PackRequest $request ): void {
		if ( $request->customer_id <= 0 ) {
			throw new RuleViolation( 'no_customer', 'Plans can only be bought by a signed-in customer.' );
		}
		if ( $request->order_item_id <= 0 ) {
			throw new RuleViolation( 'no_order_item', 'The order line is missing.' );
		}
		if ( Plans::meals_for_code( $request->plan_code ) <= 0 ) {
			throw new RuleViolation( 'unknown_plan', "Unknown plan code '{$request->plan_code}'." );
		}
		if ( ! Plans::is_meal_type( $request->meal_type ) ) {
			throw new RuleViolation( 'unknown_meal_type', "Unknown meal type '{$request->meal_type}'." );
		}
		if ( $request->quantity < 1 || $request->quantity > Plans::MAX_QUANTITY ) {
			throw new RuleViolation( 'bad_quantity', 'An order line must have 1 to ' . Plans::MAX_QUANTITY . ' lunches a day.' );
		}
		if ( null !== $request->requested_start && ! Dates::is_valid( $request->requested_start ) ) {
			throw new RuleViolation( 'bad_start', 'The start date is not a valid date.' );
		}
	}

	/**
	 * Save the mobile and pincode on the profile if it has none yet.
	 *
	 * @param PackRequest $request Order line details.
	 */
	private function remember_contact( PackRequest $request ): void {
		$profile = $this->engine->stores->profiles->get( $request->customer_id );
		$fields  = array();

		$mobile = TrialIdentity::mobile_key( $request->mobile );
		if ( '' !== $mobile && '' === (string) ( $profile['mobile'] ?? '' ) ) {
			$fields['mobile'] = $mobile;
		}
		$pincode = substr( (string) preg_replace( '/\D+/', '', $request->pincode ), 0, 6 );
		if ( '' !== $pincode && '' === (string) ( $profile['pincode'] ?? '' ) ) {
			$fields['pincode'] = $pincode;
		}

		if ( $fields ) {
			$fields['updated_at'] = $this->engine->stamp();
			$this->engine->stores->profiles->update( $request->customer_id, $fields );
		}
	}
}
