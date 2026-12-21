<?php
/**
 * SkipService: skip a day and undo a skip (business rule 6).
 *
 * Skip: an unlocked `scheduled` day becomes `skipped`; reflow() moves the
 * meal to the end of the plan. Undo: an unlocked `skipped` day is removed
 * and reflow() puts a meal back on it. No limit on skips per pack.
 *
 * The cutoff is checked against the current IST time, inside the customer's
 * lock, so a request that waited for the 20:00 lock job sees the locked row.
 *
 * @package Pazhamei
 */

namespace Pazhamei\Services;

use Pazhamei\Domain\Actor;
use Pazhamei\Domain\AdminAction;
use Pazhamei\Domain\Dates;
use Pazhamei\Domain\Day;
use Pazhamei\Domain\DayStatus;
use Pazhamei\Domain\RuleViolation;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Skip and undo skip.
 */
final class SkipService {

	private Engine $engine;

	/**
	 * @param Engine $engine Engine.
	 */
	public function __construct( Engine $engine ) {
		$this->engine = $engine;
	}

	/**
	 * Skip one day: every lunch of the customer that day (rule 5: an order's
	 * lunches are delivered together, so a skip is for the whole day).
	 *
	 * @param int    $customer_id Customer.
	 * @param string $date        'Y-m-d'.
	 * @param Actor  $actor       Who.
	 * @param AdminAction|null $admin Set when the admin acts for the customer. With override_cutoff() a locked day can be skipped too.
	 * @return Day The first skipped row (one per pack that day).
	 * @throws RuleViolation When the day is locked (and not overridden) or has no scheduled meal.
	 */
	public function skip( int $customer_id, string $date, Actor $actor, ?AdminAction $admin = null ): Day {
		$this->guard_admin( $actor, $admin );

		$skipped = $this->engine->customer_tx(
			$customer_id,
			function () use ( $customer_id, $date, $actor, $admin ) {
				$override = null !== $admin && $admin->overrides_cutoff;
				$this->guard_unlocked( $date, $override );

				$days = array_values(
					array_filter(
						$this->engine->stores->schedule->on_date( $customer_id, $date ),
						static fn( Day $d ) => DayStatus::SCHEDULED === $d->status || ( $override && DayStatus::LOCKED === $d->status )
					)
				);
				if ( ! $days ) {
					throw new RuleViolation( 'not_scheduled', 'There is no meal scheduled on ' . Dates::display( $date ) . ' to skip.' );
				}

				$what = 'Skip ' . $date;
				foreach ( $days as $day ) {
					$was_locked = DayStatus::LOCKED === $day->status;
					$this->engine->stores->schedule->update(
						$day->id,
						array(
							'status'     => DayStatus::SKIPPED,
							'updated_at' => $this->engine->stamp(),
						)
					);
					$text = null === $admin ? $date : $admin->log_text( $what, $was_locked );
					$this->engine->log( 'schedule', $day->id, 'skipped', array( 'status' => $day->status ), array( 'status' => DayStatus::SKIPPED ), $actor, $text );
					if ( $was_locked ) {
						// The kitchen must not cook it: cancel its order. The row stays, so the lock job cannot recreate it.
						$this->engine->cancel_daily_order( $day->id, $actor, $text );
					}
				}
				$this->engine->reflow()->run( $customer_id, $actor, null === $admin ? $what : $admin->log_text( $what, DayStatus::LOCKED === $days[0]->status ) );

				return $this->engine->stores->schedule->find( $days[0]->id );
			}
		);

		$this->engine->emit( 'change_made', array( $customer_id, 'skip', $date, $this->engine->stamp() ) ); // After the commit: the "change confirmed" email.
		return $skipped;
	}

	/**
	 * Undo a skip, until the cutoff for that day.
	 *
	 * @param int    $customer_id Customer.
	 * @param string $date        'Y-m-d'.
	 * @param Actor  $actor       Who.
	 * @param AdminAction|null $admin Set when the admin acts for the customer. A locked day can't be un-skipped, even with an override: its kitchen order is already cancelled.
	 * @throws RuleViolation When the day is locked or not skipped.
	 */
	public function undo( int $customer_id, string $date, Actor $actor, ?AdminAction $admin = null ): void {
		$this->guard_admin( $actor, $admin );

		$this->engine->customer_tx(
			$customer_id,
			function () use ( $customer_id, $date, $actor, $admin ) {
				$this->guard_unlocked( $date, false );

				$days = array_values( array_filter( $this->engine->stores->schedule->on_date( $customer_id, $date ), static fn( Day $d ) => DayStatus::SKIPPED === $d->status ) );
				if ( ! $days ) {
					throw new RuleViolation( 'not_skipped', Dates::display( $date ) . ' is not skipped.' );
				}

				// The whole day comes back (every pack's skipped row on that date).
				$this->engine->stores->schedule->delete( array_map( static fn( Day $d ) => $d->id, $days ) );
				$text = null === $admin ? $date : $admin->log_text( 'Undo skip ' . $date, false );
				foreach ( $days as $day ) {
					$this->engine->log( 'schedule', $day->id, 'skip_undone', $day->to_array(), null, $actor, $text );
				}
				$this->engine->reflow()->run( $customer_id, $actor, null === $admin ? 'Undo skip ' . $date : $text );
			}
		);

		$this->engine->emit( 'change_made', array( $customer_id, 'undo', $date, $this->engine->stamp() ) );
	}

	/**
	 * Refuse dates past their cutoff, unless the admin overrides it.
	 *
	 * @param string $date     'Y-m-d'.
	 * @param bool   $override The admin has asked to override the cutoff (with a reason).
	 * @throws RuleViolation When locked or not a date.
	 */
	private function guard_unlocked( string $date, bool $override = false ): void {
		if ( ! Dates::is_valid( $date ) ) {
			throw new RuleViolation( 'bad_date', 'Please choose a valid date.' );
		}
		if ( ! $override && $this->engine->is_locked( $date ) ) {
			throw new RuleViolation( 'locked', $this->engine->locked_message( $date ) );
		}
	}

	/**
	 * Only staff may use an admin action.
	 *
	 * @param Actor            $actor Who.
	 * @param AdminAction|null $admin Admin action, if any.
	 * @throws RuleViolation When a customer tries it.
	 */
	private function guard_admin( Actor $actor, ?AdminAction $admin ): void {
		if ( null !== $admin && ! $actor->is_staff() ) {
			throw new RuleViolation( 'not_allowed', 'Only the kitchen team can do this.' );
		}
	}
}
