<?php
/**
 * DeliveryService: marks a locked day delivered or failed (rules 14, 15).
 *
 * Used by the 23:30 close-day job now, and by the kitchen portal in
 * Phase 7. A failed day still uses up its meal; the admin decides whether
 * to credit one back (PackAdminService::credit_meal()).
 *
 * @package Pazhamei
 */

namespace Pazhamei\Services;

use Pazhamei\Domain\Actor;
use Pazhamei\Domain\Day;
use Pazhamei\Domain\DayStatus;
use Pazhamei\Domain\RuleViolation;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Delivered / failed.
 */
final class DeliveryService {

	/** How long a delivered / not delivered mark can be undone. */
	public const UNDO_SECONDS = 900;

	private Engine $engine;

	/**
	 * @param Engine $engine Engine.
	 */
	public function __construct( Engine $engine ) {
		$this->engine = $engine;
	}

	/**
	 * Mark a locked day delivered, with the customer's other lunches that day.
	 *
	 * @param int   $day_id Schedule row.
	 * @param Actor $actor  Who.
	 * @throws RuleViolation When the day is not locked.
	 */
	public function mark_delivered( int $day_id, Actor $actor ): void {
		// Every lunch of the customer that day, since they arrive together (rule 5).
		$this->mark( $day_id, DayStatus::DELIVERED, array( DayStatus::LOCKED ), $actor, '', true );
	}

	/**
	 * The 23:30 job closes a locked day nobody marked: "unconfirmed". It uses
	 * up the meal like a delivery, so end dates do not move, but nobody said
	 * it arrived, so the customer is never told "Delivered".
	 *
	 * @param int   $day_id Schedule row.
	 * @param Actor $actor  Who (the system).
	 * @throws RuleViolation When the day is not locked.
	 */
	public function mark_unconfirmed( int $day_id, Actor $actor ): void {
		$this->mark( $day_id, DayStatus::UNCONFIRMED, array( DayStatus::LOCKED ), $actor, '', true );
	}

	/**
	 * Mark a locked (or wrongly delivered) day failed: every lunch of the
	 * customer that day, since they arrive together (rule 5).
	 *
	 * @param int    $day_id Schedule row.
	 * @param Actor  $actor  Who.
	 * @param string $reason What went wrong.
	 * @throws RuleViolation When the day is not locked or delivered.
	 */
	public function mark_failed( int $day_id, Actor $actor, string $reason = '' ): void {
		$this->mark( $day_id, DayStatus::FAILED, array( DayStatus::LOCKED, DayStatus::DELIVERED, DayStatus::UNCONFIRMED ), $actor, $reason, true );
	}

	/**
	 * The kitchen portal: mark one or many customers' whole day delivered or
	 * failed. Only today's date, and only customers who have an order that
	 * date (so a made-up customer or date changes nothing). Customers already
	 * at that status are skipped.
	 *
	 * @param string          $date         'Y-m-d': must be today.
	 * @param array<int, int> $customer_ids Customers.
	 * @param string          $status       DayStatus::DELIVERED or DayStatus::FAILED.
	 * @param Actor           $actor        Kitchen user.
	 * @return int Customers changed.
	 * @throws RuleViolation When the date is not today, the status is wrong or a customer has no order that date.
	 */
	public function mark_customers( string $date, array $customer_ids, string $status, Actor $actor ): int {
		if ( ! in_array( $status, array( DayStatus::DELIVERED, DayStatus::FAILED ), true ) ) {
			throw new RuleViolation( 'bad_status', 'Choose delivered or not delivered.' );
		}
		$days = $this->days_of( $date, $customer_ids );
		$done = 0;
		foreach ( $days as $rows ) {
			$open = array_filter( $rows, static fn( Day $d ) => DayStatus::LOCKED === $d->status );
			if ( DayStatus::FAILED === $status ) {
				$open = array_filter( $rows, static fn( Day $d ) => in_array( $d->status, array( DayStatus::LOCKED, DayStatus::DELIVERED, DayStatus::UNCONFIRMED ), true ) );
			}
			if ( ! $open ) {
				continue; // Already at that status (or closed another way): nothing to do.
			}
			$first = reset( $open );
			DayStatus::FAILED === $status ? $this->mark_failed( $first->id, $actor, '' ) : $this->mark_delivered( $first->id, $actor );
			++$done;
		}
		return $done;
	}

	/**
	 * Undo a delivered / not delivered mark made in the last 15 minutes: the
	 * customer's lunches go back to locked (pending).
	 *
	 * @param string          $date         'Y-m-d': must be today.
	 * @param array<int, int> $customer_ids Customers.
	 * @param Actor           $actor        Kitchen user.
	 * @return int Customers changed.
	 * @throws RuleViolation When the date is not today, a customer has no order that date, or a mark is older than 15 minutes.
	 */
	public function undo( string $date, array $customer_ids, Actor $actor ): int {
		$now  = $this->engine->now();
		$done = 0;
		foreach ( $this->days_of( $date, $customer_ids ) as $customer_id => $rows ) {
			$marked = array_filter( $rows, static fn( Day $d ) => in_array( $d->status, array( DayStatus::DELIVERED, DayStatus::FAILED ), true ) );
			if ( ! $marked ) {
				continue; // Nothing to undo (still pending, or closed unconfirmed).
			}
			foreach ( $marked as $day ) {
				$order = $this->engine->stores->daily_orders->find_by_day( $day->id );
				$at    = (string) ( $order['marked_at'] ?? '' );
				if ( '' === $at || $now->getTimestamp() - ( new \DateTimeImmutable( $at, $this->engine->config->timezone ) )->getTimestamp() > self::UNDO_SECONDS ) {
					throw new RuleViolation( 'undo_expired', 'This can only be undone for 15 minutes after it was marked.' );
				}
			}
			$this->engine->customer_tx(
				(int) $customer_id,
				function () use ( $marked, $actor ) {
					$now = $this->engine->stamp();
					foreach ( $marked as $day ) {
						$fresh = $this->engine->stores->schedule->find( $day->id );
						if ( ! $fresh instanceof Day || ! in_array( $fresh->status, array( DayStatus::DELIVERED, DayStatus::FAILED ), true ) ) {
							continue;
						}
						$this->engine->stores->schedule->update( $day->id, array( 'status' => DayStatus::LOCKED, 'updated_at' => $now ) );
						$this->engine->stores->daily_orders->set_status( $day->id, 'confirmed', $now ); // The status the lock job gave it.
						$this->engine->stores->daily_orders->set_mark( $day->id, null, 0 );
						$this->engine->log( 'schedule', $day->id, 'delivery_undone', array( 'status' => $fresh->status ), array( 'status' => DayStatus::LOCKED ), $actor, '' );
						$this->recount( $day->subscription_id );
					}
				}
			);
			++$done;
		}
		return $done;
	}

	/**
	 * Each customer's schedule rows for today's date, refusing any other date
	 * and any customer without an order on it.
	 *
	 * @param string          $date         'Y-m-d'.
	 * @param array<int, int> $customer_ids Customers.
	 * @return array<int, Day[]> Customer => rows.
	 * @throws RuleViolation When the date is not today or a customer has no order that date.
	 */
	private function days_of( string $date, array $customer_ids ): array {
		if ( $date !== $this->engine->today() ) {
			throw new RuleViolation( 'wrong_date', 'You can only mark today’s deliveries.' );
		}
		$customer_ids = array_values( array_unique( array_filter( array_map( 'intval', $customer_ids ) ) ) );
		if ( ! $customer_ids ) {
			throw new RuleViolation( 'nothing_chosen', 'Choose at least one customer.' );
		}
		$out = array();
		foreach ( $customer_ids as $customer_id ) {
			$rows = array_values(
				array_filter(
					$this->engine->stores->schedule->on_date( $customer_id, $date ),
					fn( Day $d ) => null !== $this->engine->stores->daily_orders->find_by_day( $d->id ) && 'cancelled' !== ( $this->engine->stores->daily_orders->find_by_day( $d->id )['status'] ?? '' )
				)
			);
			if ( ! $rows ) {
				throw new RuleViolation( 'not_found', 'That customer has no delivery on this date.' );
			}
			$out[ $customer_id ] = $rows;
		}
		return $out;
	}

	/**
	 * Recount a pack's consumed meals (delivered, unconfirmed and failed rows).
	 *
	 * @param int $pack_id Pack.
	 */
	public function recount( int $pack_id ): void {
		$pack = $this->engine->stores->subscriptions->find( $pack_id );
		if ( ! $pack ) {
			return;
		}
		$consumed = $this->engine->stores->schedule->count_for_pack( $pack_id, DayStatus::CONSUMED );
		if ( $consumed !== $pack->consumed_meals ) {
			$this->engine->stores->subscriptions->update(
				$pack_id,
				array(
					'consumed_meals' => $consumed,
					'updated_at'     => $this->engine->stamp(),
				)
			);
		}
	}

	/**
	 * Change a day's status, its daily order and the pack's count.
	 *
	 * @param int      $day_id  Schedule row.
	 * @param string   $status  New status.
	 * @param string[] $allowed Statuses it may change from.
	 * @param Actor    $actor   Who.
	 * @param string   $reason  Why.
	 * @param bool     $whole_day Also mark the customer's other rows that date (other packs of the order).
	 * @throws RuleViolation When the day is missing or in the wrong status.
	 */
	private function mark( int $day_id, string $status, array $allowed, Actor $actor, string $reason, bool $whole_day = false ): void {
		$day = $this->engine->stores->schedule->find( $day_id );
		if ( ! $day ) {
			throw new RuleViolation( 'not_found', "Day #{$day_id} does not exist." );
		}

		$this->engine->customer_tx(
			$day->customer_id,
			function () use ( $day_id, $status, $allowed, $actor, $reason, $whole_day ) {
				$day = $this->engine->stores->schedule->find( $day_id ); // Fresh, under the lock.
				if ( ! $day instanceof Day || ! in_array( $day->status, $allowed, true ) ) {
					throw new RuleViolation( 'wrong_status', 'Only a locked day can be marked ' . $status . '.' );
				}

				$days = array( $day );
				if ( $whole_day ) {
					$days = array_values(
						array_filter(
							$this->engine->stores->schedule->on_date( $day->customer_id, $day->service_date ),
							static fn( Day $d ) => in_array( $d->status, $allowed, true )
						)
					);
				}

				$now = $this->engine->stamp();
				foreach ( $days as $one ) {
					$this->engine->stores->schedule->update(
						$one->id,
						array(
							'status'     => $status,
							'updated_at' => $now,
						)
					);
					$this->engine->stores->daily_orders->set_status( $one->id, $status, $now );
					// Who said it and when: kept for the kitchen audit trail and the 15-minute undo.
					in_array( $status, array( DayStatus::DELIVERED, DayStatus::FAILED ), true )
						? $this->engine->stores->daily_orders->set_mark( $one->id, $now, $actor->id )
						: $this->engine->stores->daily_orders->set_mark( $one->id, null, 0 );
					$this->engine->log( 'schedule', $one->id, $status, array( 'status' => $one->status ), array( 'status' => $status ), $actor, $reason );
					$this->recount( $one->subscription_id );
				}
			}
		);
	}
}
