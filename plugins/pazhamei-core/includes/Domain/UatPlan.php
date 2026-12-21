<?php
/**
 * UatPlan: the dates and fixed lists behind the UAT test data (`wp pz uat-data`).
 *
 * Everything in the test data is placed relative to the day it is made, in
 * service days (Monday to Saturday, no holidays): "P3" is the third service
 * day before today, "N1" the first one after. This class only works the dates
 * out, so it can be tested without WordPress.
 *
 * @package Pazhamei
 */

namespace Pazhamei\Domain;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Dates and lists for the UAT data.
 */
final class UatPlan {

	/** Pincodes of the fake delivery areas: from and to (inclusive). */
	public const PIN_FROM = 600900;
	public const PIN_TO   = 600999;

	/** The fake delivery areas: pincode, area, charge per day (rupees), active. */
	public const AREAS = array(
		array( '600901', 'UAT Porur', 20, true ),
		array( '600902', 'UAT Guindy', 30, true ),
		array( '600903', 'UAT Anna Nagar', 0, true ),
		array( '600904', 'UAT Velachery', 20, false ),
	);

	/** How many service days back the story starts. */
	public const BACK = 16;

	/** How many service days ahead are worked out. */
	public const AHEAD = 6;

	/**
	 * The named days for a "today".
	 *
	 * @param Calendar $calendar Service days.
	 * @param string   $today    Y-m-d.
	 * @return array{today: string, prev: array<int, string>, next: array<int, string>}
	 *         prev[k] is the k-th service day before today (1 = the latest), next[k] the k-th after.
	 */
	public static function days( Calendar $calendar, string $today ): array {
		$prev = array();
		$day  = $today;
		for ( $k = 1; $k <= self::BACK; $k++ ) {
			do {
				$day = Dates::add_days( $day, -1 );
			} while ( ! $calendar->is_service_day( $day ) );
			$prev[ $k ] = $day;
		}
		$next = array();
		$day  = $today;
		for ( $k = 1; $k <= self::AHEAD; $k++ ) {
			$day        = $calendar->next_service_day_after( $day );
			$next[ $k ] = $day;
		}
		return array(
			'today' => $today,
			'prev'  => $prev,
			'next'  => $next,
		);
	}

	/**
	 * Is this pincode one of the fake UAT areas?
	 *
	 * @param string $pincode Pincode.
	 */
	public static function is_uat_pincode( string $pincode ): bool {
		return 1 === preg_match( '/^\d{6}$/', $pincode ) && (int) $pincode >= self::PIN_FROM && (int) $pincode <= self::PIN_TO;
	}

	/**
	 * Is this a login the UAT command keeps when it removes its data (the three accounts the owner logs in with)?
	 *
	 * @param string $login User login.
	 */
	public static function is_kept_login( string $login ): bool {
		return in_array( $login, array( 'uat_customer', 'uat_kitchen', 'uat_admin' ), true );
	}
}
