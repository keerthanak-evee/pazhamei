<?php
/**
 * HolidayImpact: what a holiday would do, before the owner saves it.
 *
 * "N customers affected, end dates move by one service day". A customer is
 * affected when they have a lunch on that date that uses a meal (scheduled,
 * or already locked). A skipped or paused day loses nothing, so it is not
 * counted. Nothing is saved.
 *
 * Plain PHP on top of the Engine, so it is unit-tested.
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
 * Holiday preview.
 */
final class HolidayImpact {

	/**
	 * Preview a holiday date.
	 *
	 * @param Engine $engine Engine.
	 * @param string $date   'Y-m-d'.
	 * @return array{valid: bool, error: string, customers: int[], count: int, locked: bool, already_holiday: bool, sunday: bool, message: string}
	 */
	public static function preview( Engine $engine, string $date ): array {
		$out = array(
			'valid'           => false,
			'error'           => '',
			'customers'       => array(),
			'count'           => 0,
			'locked'          => false,
			'already_holiday' => false,
			'sunday'          => false,
			'message'         => '',
		);

		if ( ! Dates::is_valid( $date ) ) {
			$out['error'] = 'Please choose a valid date.';
			return $out;
		}
		if ( $date < $engine->today() ) {
			$out['error'] = 'Holidays must be today or later.';
			return $out;
		}

		$calendar               = $engine->calendar();
		$out['valid']           = true;
		$out['sunday']          = $calendar->is_sunday( $date );
		$out['already_holiday'] = $calendar->is_holiday( $date );
		$out['locked']          = $engine->is_locked( $date );

		$ids = array();
		foreach ( $engine->stores->schedule->in_range( $date, $date, array( DayStatus::SCHEDULED, DayStatus::LOCKED ) ) as $day ) {
			$ids[ $day->customer_id ] = $day->customer_id;
		}
		$out['customers'] = array_values( $ids );
		$out['count']     = count( $ids );
		$out['message']   = sprintf(
			'%d %s affected, end dates move by one service day.',
			$out['count'],
			1 === $out['count'] ? 'customer' : 'customers'
		);
		return $out;
	}
}
