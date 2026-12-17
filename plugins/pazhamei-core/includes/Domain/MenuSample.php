<?php
/**
 * MenuSample: the Plans page's menu table for one meal type.
 *
 * One row per service day of the week (from Domain\MenuWeek), with the day
 * and the dish in each plate slot ('' for an empty slot). Days without a
 * published menu are left out; a week with nothing published gives no rows,
 * and the block says "Menu coming soon".
 *
 * Only dish names: no prices, nutrition or anything about plans.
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
 * Plans page menu rows.
 */
final class MenuSample {

	/**
	 * Column headings: Day, then the plate slots, then Calories (the day's total).
	 *
	 * @return string[]
	 */
	public static function columns(): array {
		return array_merge( array( 'Day' ), array_values( MealSlots::ALL ), array( 'Calories' ) );
	}

	/**
	 * Rows for a meal type.
	 *
	 * @param array<int, array<string, mixed>> $days Output of MenuWeek::build().
	 * @param string                           $code VEG, NONVEG or MIXED.
	 * @return array<int, string[]> Each row: day name, then one dish name per slot.
	 */
	public static function rows( array $days, string $code ): array {
		$rows = array();
		foreach ( MenuWeek::table( $days, $code )['rows'] as $row ) {
			if ( ! $row['meals'] ) {
				continue;
			}
			$cells = array( self::day_name( (string) $row['date'] ) );
			foreach ( $row['slots'] as $meal ) {
				$cells[] = $meal ? (string) $meal['name'] : '';
			}
			$cells[] = self::calories( (int) ( $row['nutrition']['kcal'] ?? 0 ) );
			$rows[]  = $cells;
		}
		return $rows;
	}

	/**
	 * The day's total calories for the Calories column: "520 kcal", or '' (shown as a dash) when none of the day's meals has a calorie value.
	 *
	 * @param int $kcal Sum of the day's meals' kcal (0 = not given).
	 */
	public static function calories( int $kcal ): string {
		return $kcal > 0 ? $kcal . ' kcal' : '';
	}

	/**
	 * Full weekday name, e.g. "Monday".
	 *
	 * @param string $date 'Y-m-d'.
	 */
	private static function day_name( string $date ): string {
		return ( new \DateTimeImmutable( $date . ' 00:00:00', new \DateTimeZone( 'UTC' ) ) )->format( 'l' );
	}
}
