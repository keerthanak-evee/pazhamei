<?php
/**
 * ManageActions: what an admin can do for a customer in /manage.
 *
 * One entry point, run(), for every action on a customer's packs and days:
 * skip or undo a skip (a whole day), pause, resume, credit a meal (after an
 * offline failed-delivery fix), add days to a pack, change its meal type,
 * cancel it, and allow another trial. It adds no rules of its own: each
 * action calls the same service the customer's own buttons use
 * (SkipService, PauseService, PackAdminService, TrialAdminService).
 *
 * What it does add:
 *  - every action needs a reason (Domain\ManageReason), saved in the change log;
 *  - a pack named in the request must belong to the customer named in it, so
 *    an id typed into a request can never touch someone else's pack.
 *
 * @package Pazhamei
 */

namespace Pazhamei\Services;

use Pazhamei\Domain\Actor;
use Pazhamei\Domain\AdminAction;
use Pazhamei\Domain\Dates;
use Pazhamei\Domain\ManageReason;
use Pazhamei\Domain\Pack;
use Pazhamei\Domain\RuleViolation;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The admin's actions for a customer.
 */
final class ManageActions {

	/** Every action name this class understands. */
	public const OPS = array( 'skip', 'undo', 'pause', 'resume', 'credit', 'extend', 'meal_type', 'cancel', 'allow_trial' );

	/**
	 * Do one action and say what happened.
	 *
	 * @param Engine               $engine      Engine.
	 * @param string               $op          One of OPS.
	 * @param int                  $customer_id The customer.
	 * @param array<string, mixed> $in          What the form sent: reason, pack_id, date, start_date, end_date, open_ended, days, meal_type.
	 * @param Actor                $actor       The admin.
	 * @param bool                 $need_reason Refuse an empty reason (always true in /manage).
	 * @return string A short confirmation for the screen.
	 * @throws RuleViolation When the action is refused.
	 */
	public static function run( Engine $engine, string $op, int $customer_id, array $in, Actor $actor, bool $need_reason = true ): string {
		if ( ! in_array( $op, self::OPS, true ) ) {
			throw new RuleViolation( 'unknown_action', 'Unknown action.' );
		}
		$raw    = (string) ( $in['reason'] ?? '' );
		$reason = $need_reason ? ManageReason::need( $raw ) : trim( $raw );
		$date   = (string) ( $in['date'] ?? '' );

		switch ( $op ) {
			case 'skip':
				self::need_date( $date );
				// A locked day is a cutoff override; the admin's reason is its permission.
				$action = $engine->is_locked( $date ) ? AdminAction::override_cutoff( $reason ) : AdminAction::on_behalf( $reason );
				$engine->skips()->skip( $customer_id, $date, $actor, $action );
				return 'Skipped ' . Dates::display( $date ) . ( $action->overrides_cutoff ? ' (cutoff override; its kitchen order is cancelled).' : '.' );

			case 'undo':
				self::need_date( $date );
				$engine->skips()->undo( $customer_id, $date, $actor, AdminAction::on_behalf( $reason ) );
				return 'Skip undone for ' . Dates::display( $date ) . '.';

			case 'pause':
				$start = (string) ( $in['start_date'] ?? '' );
				self::need_date( $start );
				$end = ! empty( $in['open_ended'] ) || '' === (string) ( $in['end_date'] ?? '' ) ? null : (string) $in['end_date'];
				if ( null !== $end ) {
					self::need_date( $end );
				}
				$engine->pauses()->pause( $customer_id, $start, $end, $actor, $reason );
				return null === $end ? 'Paused until resumed.' : 'Paused until ' . Dates::display( $end ) . '.';

			case 'resume':
				$engine->pauses()->resume( $customer_id, $actor, $reason );
				return 'Resumed.';

			case 'credit':
				$pack = self::pack_of( $engine, $in, $customer_id );
				$engine->packs()->credit_meal( $pack->id, $actor, $reason );
				return 'One meal credited to pack #' . $pack->id . '.';

			case 'extend':
				$pack = self::pack_of( $engine, $in, $customer_id );
				$days = (int) ( $in['days'] ?? 0 );
				$engine->packs()->extend( $pack->id, $days, $actor, $reason );
				return 'Pack #' . $pack->id . ' extended by ' . $days . ( 1 === $days ? ' day.' : ' days.' );

			case 'meal_type':
				$pack = self::pack_of( $engine, $in, $customer_id );
				$engine->packs()->change_meal_type( $pack->id, (string) ( $in['meal_type'] ?? '' ), $actor, $reason );
				return 'Meal type changed for the unlocked days of pack #' . $pack->id . '.';

			case 'cancel':
				$pack = self::pack_of( $engine, $in, $customer_id );
				$engine->packs()->cancel( $pack->id, 'cancelled', $actor, $reason );
				return 'Pack #' . $pack->id . ' cancelled. Refund the customer yourself: the site does not refund anything.';

			default: // allow_trial.
				$engine->trial_admin()->allow_another( $customer_id, $actor, $reason );
				return 'This customer can now buy a trial again.';
		}
	}

	/**
	 * The pack named in the request, if it belongs to this customer.
	 *
	 * @param Engine               $engine      Engine.
	 * @param array<string, mixed> $in          The request fields.
	 * @param int                  $customer_id The customer.
	 * @throws RuleViolation When there is no such pack for this customer.
	 */
	private static function pack_of( Engine $engine, array $in, int $customer_id ): Pack {
		$pack = $engine->stores->subscriptions->find( (int) ( $in['pack_id'] ?? 0 ) );
		if ( ! $pack || $pack->customer_id !== $customer_id ) {
			throw new RuleViolation( 'not_found', 'That pack does not belong to this customer.' );
		}
		return $pack;
	}

	/**
	 * Refuse a date that is not Y-m-d.
	 *
	 * @param string $date Date.
	 * @throws RuleViolation When it is not a date.
	 */
	private static function need_date( string $date ): void {
		if ( ! Dates::is_valid( $date ) ) {
			throw new RuleViolation( 'bad_date', 'Please choose a valid date.' );
		}
	}
}
