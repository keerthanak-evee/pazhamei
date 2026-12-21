<?php
/**
 * The top of an order summary, in the order builder's words.
 *
 * @package Pazhamei
 */

namespace Pazhamei\Domain;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * "6-day plan" and "3 lunches a day · 18 lunches", used by the checkout summary,
 * the order received page, My account orders and the order emails.
 */
final class PlanHeading {

	/**
	 * Plan label: "6-day plan", "1-day plan".
	 *
	 * @param int $days Plan days.
	 */
	public static function plan( int $days ): string {
		return $days . '-day plan';
	}

	/**
	 * "3 lunches a day · 18 lunches"; "1 lunch a day · 6 lunches"; Trial: "1 lunch".
	 *
	 * @param int $per_day Lunches a day.
	 * @param int $days    Plan days.
	 */
	public static function count( int $per_day, int $days ): string {
		$all = $per_day * $days;
		if ( 1 === $days ) {
			return $all . ( 1 === $all ? ' lunch' : ' lunches' );
		}
		return $per_day . ( 1 === $per_day ? ' lunch' : ' lunches' ) . ' a day · ' . $all . ' lunches';
	}
}