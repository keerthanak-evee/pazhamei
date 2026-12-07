<?php
/**
 * MenuRotation: which week of the menu rotation a date falls in.
 *
 * The owner keeps 1 to 4 template weeks (setting `menu_rotation_weeks`,
 * default 1) and an anchor date (`menu_rotation_anchor`): the week that
 * holds the anchor is week 1, the next week is week 2, and so on, then it
 * starts again at week 1. Weeks run Monday to Sunday, so a Sunday belongs
 * to the week before it.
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
 * Rotation week arithmetic.
 */
final class MenuRotation {

	/** The fewest and most template weeks the owner can keep. */
	public const MIN_WEEKS = 1;
	public const MAX_WEEKS = 4;

	/**
	 * Keep a weeks setting between 1 and 4.
	 *
	 * @param mixed $weeks Setting value.
	 */
	public static function clamp_weeks( $weeks ): int {
		return max( self::MIN_WEEKS, min( self::MAX_WEEKS, (int) $weeks ) );
	}

	/**
	 * The Monday of the week that holds $date.
	 *
	 * @param string $date 'Y-m-d'.
	 */
	public static function monday( string $date ): string {
		return Dates::add_days( $date, 1 - Dates::weekday( $date ) );
	}

	/**
	 * Rotation week (1 … $weeks) for a date.
	 *
	 * @param string $date   'Y-m-d'.
	 * @param string $anchor 'Y-m-d': any day of rotation week 1.
	 * @param int    $weeks  Number of template weeks (1 to 4).
	 */
	public static function week_for( string $date, string $anchor, int $weeks ): int {
		$weeks = self::clamp_weeks( $weeks );
		if ( 1 === $weeks || ! Dates::is_valid( $anchor ) ) {
			return 1;
		}
		$offset  = intdiv( Dates::days_between( self::monday( $anchor ), self::monday( $date ) ), 7 );
		$in_turn = ( ( $offset % $weeks ) + $weeks ) % $weeks; // Dates before the anchor count backwards.
		return $in_turn + 1;
	}
}
