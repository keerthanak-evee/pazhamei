<?php
/**
 * KitchenCounts: how many Veg, Non-Veg and Mixed lunches to make on a date.
 *
 * Two sources (business rule 11):
 * - **Confirmed:** once the 20:00 lock job has run for the date, the counts
 *   come from its daily orders (wp_pz_daily_orders), not counting orders
 *   cancelled afterwards (a holiday, an admin cancel).
 * - **Provisional:** before that, from the schedule rows that still use a
 *   meal (scheduled or locked), since customers can still skip or pause.
 * A date counts as confirmed when its cutoff has passed and no row is
 * still `scheduled` (the lock job turns every one of them into an order).
 *
 * Skipped and paused days never become orders; they are counted on the
 * side, for reference only.
 *
 * Plain PHP, unit-tested.
 *
 * @package Pazhamei
 */

namespace Pazhamei\Domain;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Kitchen counts for one date.
 */
final class KitchenCounts {

	/**
	 * Counts for a date.
	 *
	 * @param bool                             $cutoff_passed The date's 20:00 cutoff has passed.
	 * @param array<int, array<string, mixed>> $days          Schedule rows for the date: status, meal_type, quantity (the pack's lunches a day).
	 * @param array<int, array<string, mixed>> $orders        Daily orders for the date: status, meal_type, quantity.
	 * @return array{confirmed: bool, types: array<string, int>, total: int, skipped: int, paused: int}
	 */
	public static function for_date( bool $cutoff_passed, array $days, array $orders ): array {
		$still_open = false;
		$skipped    = 0;
		$paused     = 0;
		foreach ( $days as $day ) {
			$status      = (string) ( $day['status'] ?? '' );
			$still_open  = $still_open || DayStatus::SCHEDULED === $status;
			$lunches     = max( 1, (int) ( $day['quantity'] ?? 1 ) ); // Lunches a day of the row's pack (rule 5).
			$skipped    += DayStatus::SKIPPED === $status ? $lunches : 0;
			$paused     += DayStatus::PAUSED === $status ? $lunches : 0;
		}
		$confirmed = $cutoff_passed && ! $still_open;

		$types = array_fill_keys( array_keys( Plans::MEAL_TYPES ), 0 );
		if ( $confirmed ) {
			foreach ( $orders as $order ) {
				if ( 'cancelled' === ( $order['status'] ?? '' ) ) {
					continue;
				}
				$type = (string) ( $order['meal_type'] ?? '' );
				if ( isset( $types[ $type ] ) ) {
					$types[ $type ] += max( 1, (int) ( $order['quantity'] ?? 1 ) );
				}
			}
		} else {
			foreach ( $days as $day ) {
				$type = (string) ( $day['meal_type'] ?? '' );
				if ( isset( $types[ $type ] ) && in_array( $day['status'] ?? '', array( DayStatus::SCHEDULED, DayStatus::LOCKED ), true ) ) {
					$types[ $type ] += max( 1, (int) ( $day['quantity'] ?? 1 ) );
				}
			}
		}

		return array(
			'confirmed' => $confirmed,
			'types'     => $types,
			'total'     => array_sum( $types ),
			'skipped'   => $skipped,
			'paused'    => $paused,
		);
	}
}
