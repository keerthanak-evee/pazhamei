<?php
/**
 * Reflow: lays a customer's paid meals onto the calendar (business rules 6–9, 12).
 *
 * This is the only code that decides dates. Skip, pause, resume, holidays,
 * renewals, cancellations and admin changes record what changed and then
 * call reflow for that customer (see Services\ReflowService, which runs it
 * inside a transaction and saves the result).
 *
 * The walk, for one customer, from the first unlocked date S:
 *  1. Rows with status scheduled or paused on or after S may be rewritten.
 *     Every other row (locked, delivered, failed, skipped, holiday_cancelled,
 *     or anything before S) is kept and never touched.
 *  2. Orders in turn: current (active/paused) first, then queued, each by
 *     purchase time. An order is the packs bought together (same WooCommerce
 *     order, one pack per meal type, rule 5); they share every day. Remaining
 *     days per pack = pack size − kept rows that use a meal.
 *  3. Walk forward day by day from S (or the order's chosen start, if later).
 *     Sunday, holiday or any kept row of the customer → next day (skips and
 *     locks are for the whole day). Inside a dated pause → a `paused` row for
 *     each of the order's packs with days left. Otherwise a `scheduled` row
 *     for each of them. The walk ends when no pack of the order has days left.
 *  4. An open-ended pause stops the walk. The packs it stops are `paused`;
 *     queued orders behind it stay `queued` with no rows and no dates.
 *  5. Each pack's start and end date = its first and last meal (rule 8).
 *
 * Rows are matched by date and pack, so a row never moves to another pack.
 *
 * Plain PHP with no database: it returns a ReflowPlan saying which rows to
 * delete, insert and update. That makes every rule testable in PHPUnit.
 *
 * @package Pazhamei
 */

namespace Pazhamei\Domain;

use RuntimeException;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The reflow algorithm.
 */
final class Reflow {

	/** Safety limit for one walk (about three years), so bad data can never loop forever. */
	public const MAX_DAYS = 1100;

	/**
	 * Work out the new schedule for one customer.
	 *
	 * @param int      $customer_id Customer (WordPress user ID).
	 * @param string   $from        First unlocked date S ('Y-m-d').
	 * @param Calendar $calendar    Service days and holidays.
	 * @param Pack[]   $packs       The customer's open packs (active, paused, queued).
	 * @param Day[]    $days        All of the customer's schedule rows.
	 * @param Pause[]  $pauses      The customer's pauses.
	 * @param string   $source      Source written on new rows: initial, reflow or admin.
	 * @throws RuntimeException If a walk runs past MAX_DAYS.
	 */
	public static function plan( int $customer_id, string $from, Calendar $calendar, array $packs, array $days, array $pauses, string $source = 'reflow' ): ReflowPlan {
		$plan = new ReflowPlan();

		// Step 1: sort existing rows into "may be rewritten" and "kept".
		$rewritable = array(); // "date|pack id" => Day.
		$occupied   = array(); // date => true, for kept rows on or after S.
		$used       = array(); // pack id => meals used by kept rows.
		$meal_dates = array(); // pack id => dates of kept rows that use a meal.

		foreach ( $days as $day ) {
			if ( $day->service_date >= $from && in_array( $day->status, DayStatus::REPLACEABLE, true ) ) {
				$rewritable[ $day->service_date . '|' . $day->subscription_id ] = $day;
				continue;
			}
			if ( $day->service_date >= $from ) {
				$occupied[ $day->service_date ] = true;
			}
			if ( DayStatus::uses_meal( $day->status ) ) {
				$used[ $day->subscription_id ]         = ( $used[ $day->subscription_id ] ?? 0 ) + 1;
				$meal_dates[ $day->subscription_id ][] = $day->service_date;
			}
		}

		$open_ended_from = self::open_ended_start( $pauses );
		$dated_pauses    = array_filter( $pauses, static fn( Pause $p ) => null !== $p->end_date && Pause::CANCELLED !== $p->status );

		// Steps 2–4: walk the orders in turn.
		$wanted     = array(); // "date|pack id" => array{pack: Pack, status: string}.
		$cursor     = $from;
		$stopped_at = null;

		foreach ( self::orders( self::in_walk_order( $packs ) ) as $order ) {
			$remaining = array(); // pack id => days left.
			foreach ( $order as $pack ) {
				$remaining[ $pack->id ] = max( 0, $pack->total_meals - ( $used[ $pack->id ] ?? 0 ) );
			}

			if ( null === $stopped_at && array_sum( $remaining ) > 0 ) {
				$start = self::requested_start( $order );
				$date  = null !== $start ? Dates::max( $cursor, $start ) : $cursor;
				$steps = 0;

				while ( array_sum( $remaining ) > 0 ) {
					if ( ++$steps > self::MAX_DAYS ) {
						throw new RuntimeException( "Reflow for customer {$customer_id} walked more than " . self::MAX_DAYS . ' days.' );
					}
					if ( null !== $open_ended_from && $date >= $open_ended_from ) {
						$stopped_at = $date; // Step 4: an open-ended pause stops the walk.
						break;
					}
					if ( ! $calendar->is_service_day( $date ) || isset( $occupied[ $date ] ) ) {
						$date = Dates::add_days( $date, 1 );
						continue;
					}
					$paused = self::in_dated_pause( $dated_pauses, $date );
					foreach ( $order as $pack ) {
						if ( $remaining[ $pack->id ] <= 0 ) {
							continue;
						}
						$wanted[ $date . '|' . $pack->id ] = array(
							'pack'   => $pack,
							'status' => $paused ? DayStatus::PAUSED : DayStatus::SCHEDULED,
						);
						if ( ! $paused ) {
							$meal_dates[ $pack->id ][] = $date;
							--$remaining[ $pack->id ];
						}
					}
					$date = Dates::add_days( $date, 1 );
				}
				$cursor = $date;
			}

			// Step 5: dates and status for each pack of the order.
			foreach ( $order as $pack ) {
				$dates  = $meal_dates[ $pack->id ] ?? array();
				$status = $pack->status;
				if ( PackStatus::is_current( $pack->status ) ) {
					$status = ( null !== $stopped_at && $remaining[ $pack->id ] > 0 ) ? PackStatus::PAUSED : PackStatus::ACTIVE;
				}

				$plan->packs[ $pack->id ] = array(
					'start_date' => $dates ? min( $dates ) : null,
					'end_date'   => $dates ? max( $dates ) : null,
					'status'     => $status,
				);
			}
		}

		$plan->stopped_at = $stopped_at;
		self::diff( $plan, $customer_id, $rewritable, $wanted, $source );

		return $plan;
	}

	/**
	 * Current packs first, then queued; each group by purchase time (then ID).
	 *
	 * @param Pack[] $packs Open packs.
	 * @return Pack[]
	 */
	public static function in_walk_order( array $packs ): array {
		$open = array_values( array_filter( $packs, static fn( Pack $p ) => PackStatus::is_open( $p->status ) ) );

		usort(
			$open,
			static function ( Pack $a, Pack $b ): int {
				$group = (int) ! PackStatus::is_current( $a->status ) <=> (int) ! PackStatus::is_current( $b->status );
				return 0 !== $group ? $group : array( $a->created_at, $a->id ) <=> array( $b->created_at, $b->id );
			}
		);
		return $open;
	}

	/**
	 * Group packs into orders, keeping the walk order (an order sits where its
	 * first pack is). Packs of one WooCommerce order belong together; a pack
	 * without an order (order_id 0) is an order on its own.
	 *
	 * @param Pack[] $packs Packs in walk order.
	 * @return array<int, Pack[]>
	 */
	public static function orders( array $packs ): array {
		$orders = array();
		foreach ( $packs as $pack ) {
			$key              = self::order_key( $pack );
			$orders[ $key ][] = $pack;
		}
		return array_values( $orders );
	}

	/**
	 * Key that groups the packs of one order.
	 *
	 * @param Pack $pack Pack.
	 */
	public static function order_key( Pack $pack ): string {
		return $pack->order_id > 0 ? 'order-' . $pack->order_id : 'pack-' . $pack->id;
	}

	/**
	 * The order's chosen start date (its packs share one; the latest wins if they differ).
	 *
	 * @param Pack[] $order Packs of one order.
	 */
	private static function requested_start( array $order ): ?string {
		$start = null;
		foreach ( $order as $pack ) {
			if ( null !== $pack->requested_start && ( null === $start || $pack->requested_start > $start ) ) {
				$start = $pack->requested_start;
			}
		}
		return $start;
	}

	/**
	 * Start date of the earliest open-ended pause still in force, or null.
	 *
	 * @param Pause[] $pauses Pauses.
	 */
	private static function open_ended_start( array $pauses ): ?string {
		$start = null;
		foreach ( $pauses as $pause ) {
			if ( $pause->is_open_ended() && ( null === $start || $pause->start_date < $start ) ) {
				$start = $pause->start_date;
			}
		}
		return $start;
	}

	/**
	 * Is the date inside any dated pause?
	 *
	 * @param Pause[] $pauses Dated pauses.
	 * @param string  $date   'Y-m-d'.
	 */
	private static function in_dated_pause( array $pauses, string $date ): bool {
		foreach ( $pauses as $pause ) {
			if ( $pause->covers( $date ) ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Compare the wanted rows with the rewritable rows and fill the plan with the
	 * smallest set of changes: unchanged rows stay, changed rows are updated in
	 * place, new dates are inserted and the rest are deleted.
	 *
	 * @param ReflowPlan                                    $plan        Plan to fill.
	 * @param int                                           $customer_id Customer.
	 * @param array<string, Day>                            $rewritable  Existing rows that may change, by "date|pack id".
	 * @param array<string, array{pack: Pack, status: string}> $wanted   New layout, by "date|pack id".
	 * @param string                                        $source      Source for new rows.
	 */
	private static function diff( ReflowPlan $plan, int $customer_id, array $rewritable, array $wanted, string $source ): void {
		ksort( $wanted );

		foreach ( $wanted as $key => $want ) {
			$pack = $want['pack'];
			$date = substr( (string) $key, 0, 10 );

			if ( isset( $rewritable[ $key ] ) ) {
				$row = $rewritable[ $key ];
				unset( $rewritable[ $key ] );

				if ( $row->status !== $want['status'] || $row->meal_type !== $pack->meal_type ) {
					$plan->updates[ $row->id ] = array(
						'subscription_id' => $pack->id,
						'meal_type'       => $pack->meal_type,
						'status'          => $want['status'],
						'source'          => $source,
					);
				}
				continue;
			}

			$day                  = new Day();
			$day->customer_id     = $customer_id;
			$day->service_date    = $date;
			$day->subscription_id = $pack->id;
			$day->meal_type       = $pack->meal_type;
			$day->status          = $want['status'];
			$day->source          = $source;
			$plan->inserts[]      = $day;
		}

		foreach ( $rewritable as $row ) {
			$plan->delete_ids[] = $row->id;
		}
	}
}
