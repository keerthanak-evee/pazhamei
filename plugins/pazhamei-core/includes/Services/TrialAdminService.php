<?php
/**
 * TrialAdminService: the owner's "Allow another trial" action.
 *
 * The earlier trial claim is never deleted: it is revoked, with who, when and
 * why (revoked_at, revoked_by, revoke_reason). Revoked claims no longer count
 * in the eligibility check (by account, mobile or address), and the action is
 * written to the change log.
 *
 * @package Pazhamei
 */

namespace Pazhamei\Services;

use Pazhamei\Domain\Actor;
use Pazhamei\Domain\RuleViolation;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Lets a customer have a trial again.
 */
final class TrialAdminService {

	private Engine $engine;

	/**
	 * @param Engine $engine Engine.
	 */
	public function __construct( Engine $engine ) {
		$this->engine = $engine;
	}

	/**
	 * Revoke the customer's trial claim so they can buy a trial again.
	 *
	 * @param int    $customer_id Customer.
	 * @param Actor  $actor       Admin.
	 * @param string $reason      Required.
	 * @return int Claims revoked.
	 * @throws RuleViolation When not staff, no reason, or the customer has not had a trial.
	 */
	public function allow_another( int $customer_id, Actor $actor, string $reason ): int {
		$reason = trim( $reason );
		if ( ! $actor->is_staff() ) {
			throw new RuleViolation( 'not_allowed', 'Only the kitchen team can do this.' );
		}
		if ( '' === $reason ) {
			throw new RuleViolation( 'reason_required', 'Please give a reason for allowing another trial.' );
		}

		return $this->engine->customer_tx(
			$customer_id,
			function () use ( $customer_id, $actor, $reason ) {
				$stores = $this->engine->stores;
				$now    = $this->engine->stamp();

				$revoked = $stores->trial_claims->revoke_for_customer( $customer_id, $actor->id, $reason, $now );
				if ( 0 === $revoked ) {
					// An older trial pack with no claim row: record a revoked claim so the check lets them through.
					if ( ! $stores->subscriptions->has_plan( $customer_id, 'TRIAL' ) || $stores->trial_claims->has_revoked_for_customer( $customer_id ) ) {
						throw new RuleViolation( 'no_trial', 'This customer has no trial to revoke.' );
					}
					$stores->trial_claims->insert( $customer_id, 0, '', '', $now );
					$revoked = $stores->trial_claims->revoke_for_customer( $customer_id, $actor->id, $reason, $now );
				}

				$this->engine->log( 'customer', $customer_id, 'trial_allowed_again', null, array( 'claims_revoked' => $revoked ), $actor, $reason );
				return $revoked;
			}
		);
	}
}
