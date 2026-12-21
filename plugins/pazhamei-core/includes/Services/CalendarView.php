<?php
/**
 * CalendarView: the month grid of the customer's Lunch calendar page.
 *
 * One cell per date (Monday first) with a state: scheduled, locked, skipped
 * (also paused), delivered, failed, off (Sunday or kitchen holiday) or none.
 * It reads the customer's own schedule rows, so past months show delivered
 * days. The month can move back a year and ahead three months. The side
 * panel for a chosen day comes from HomeView::day_detail().
 *
 * Plain PHP on the Engine, unit-tested.
 *
 * @package Pazhamei
 */

namespace Pazhamei\Services;

use Pazhamei\Domain\Dates;
use Pazhamei\Domain\DayStatus;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Month grid data.
 */
final class CalendarView {

	/** How many months back and ahead the customer can look. */
	private const MONTHS_BACK  = 12;
	private const MONTHS_AHEAD = 3;

	/**
	 * Build a month.
	 *
	 * @param Engine $engine      Engine.
	 * @param int    $customer_id Customer.
	 * @param string $month       'Y-m' (anything else or out of range becomes this month).
	 * @return array{month: string, label: string, prev: string, next: string, weeks: array<int, array<int, array<string, mixed>>>, first: string, last: string}
	 */
	public static function month( Engine $engine, int $customer_id, string $month ): array {
		$today = $engine->today();
		$this_month = substr( $today, 0, 7 );
		$lowest     = self::shift( $this_month, -self::MONTHS_BACK );
		$highest    = self::shift( $this_month, self::MONTHS_AHEAD );
		if ( 1 !== preg_match( '/^\d{4}-(0[1-9]|1[0-2])$/', $month ) || $month < $lowest || $month > $highest ) {
			$month = $this_month;
		}

		$first = $month . '-01';
		$last  = gmdate( 'Y-m-t', (int) strtotime( $first . ' 00:00:00 UTC' ) );
		$rows  = array();
		foreach ( $engine->stores->schedule->for_customer( $customer_id ) as $row ) {
			if ( $row->service_date >= $first && $row->service_date <= $last ) {
				$rows[ $row->service_date ][] = $row;
			}
		}

		// Weeks start on Monday: pad the first week with empty cells.
		$cells  = array_fill( 0, Dates::weekday( $first ) - 1, null );
		$cal    = $engine->calendar();
		for ( $date = $first; $date <= $last; $date = Dates::add_days( $date, 1 ) ) {
			$cells[] = array(
				'date'    => $date,
				'num'     => (int) substr( $date, 8 ),
				'state'   => self::state( $engine, $date, $rows[ $date ] ?? array(), $cal->is_sunday( $date ), $cal->is_holiday( $date ) ),
				'isToday' => $date === $today,
			);
		}
		while ( count( $cells ) % 7 ) {
			$cells[] = null;
		}

		return array(
			'month' => $month,
			'label' => gmdate( 'F Y', (int) strtotime( $first . ' 00:00:00 UTC' ) ),
			'prev'  => $month > $lowest ? self::shift( $month, -1 ) : '',
			'next'  => $month < $highest ? self::shift( $month, 1 ) : '',
			'weeks' => array_chunk( $cells, 7 ),
			'first' => $first,
			'last'  => $last,
		);
	}

	/**
	 * The state of one date.
	 *
	 * @param Engine                  $engine  Engine.
	 * @param string                  $date    'Y-m-d'.
	 * @param \Pazhamei\Domain\Day[]  $rows    The customer's rows for the date.
	 * @param bool                    $sunday  Sunday?
	 * @param bool                    $holiday Kitchen holiday?
	 */
	private static function state( Engine $engine, string $date, array $rows, bool $sunday, bool $holiday ): string {
		if ( $sunday || ( $holiday && ( ! $rows || DayStatus::HOLIDAY_CANCELLED === $rows[0]->status ) ) ) {
			return 'off';
		}
		if ( ! $rows ) {
			return 'none';
		}
		switch ( $rows[0]->status ) {
			case DayStatus::DELIVERED:
			case DayStatus::UNCONFIRMED:
				return $date <= $engine->today() ? 'delivered' : 'locked';
			case DayStatus::FAILED:
				return 'failed';
			case DayStatus::SKIPPED:
			case DayStatus::PAUSED:
				return 'skipped';
			case DayStatus::LOCKED:
				return 'locked';
			case DayStatus::SCHEDULED:
				return $engine->is_locked( $date ) ? 'locked' : 'scheduled';
			default:
				return 'none';
		}
	}

	/**
	 * Move a 'Y-m' by some months.
	 *
	 * @param string $month  'Y-m'.
	 * @param int    $months Months to add (may be negative).
	 */
	private static function shift( string $month, int $months ): string {
		return gmdate( 'Y-m', (int) strtotime( $month . '-01 00:00:00 UTC ' . sprintf( '%+d months', $months ) ) );
	}
}
