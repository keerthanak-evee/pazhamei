<?php
/**
 * MenuWeek: "this week's menu" for the customer Meals page.
 *
 * The week is Monday to Saturday of the current week; on a Sunday it is the
 * coming week. For each day and each meal type (Veg, Non-Veg, Mixed) it
 * lists the published meals, or marks the day "Menu coming soon" when no
 * menu is published yet (menus are created in Phase 8).
 *
 * Plain PHP, unit-tested. The caller passes the published menus and the
 * meal details it found.
 *
 * @package Pazhamei
 */

namespace Pazhamei\Domain;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The week of menus.
 */
final class MenuWeek {

	/** Nutrition keys summed per day: kcal, then grams. */
	public const NUTRITION = array( 'kcal', 'protein', 'carbs', 'fat', 'fibre' );

	/**
	 * The six service weekdays to show.
	 *
	 * @param string $today       'Y-m-d' (IST).
	 * @param int    $weeks_ahead 0 = the week shown now, 1 = the week after it.
	 * @return string[] Monday to Saturday.
	 */
	public static function dates( string $today, int $weeks_ahead = 0 ): array {
		$weekday = (int) gmdate( 'N', (int) strtotime( $today . ' 00:00:00 UTC' ) ); // 1 = Monday … 7 = Sunday.
		$monday  = 7 === $weekday ? Dates::add_days( $today, 1 ) : Dates::add_days( $today, 1 - $weekday );
		$monday  = Dates::add_days( $monday, 7 * max( 0, $weeks_ahead ) );

		$dates = array();
		for ( $i = 0; $i < 6; $i++ ) {
			$dates[] = Dates::add_days( $monday, $i );
		}
		return $dates;
	}

	/**
	 * Build the week.
	 *
	 * @param string                              $today Today 'Y-m-d'.
	 * @param array<string, array<string, int[]>> $menus Published menus: date => meal type => meal IDs.
	 * @param array<int, array<string, mixed>>    $meals Meal details by ID (name, description, kcal, protein, allergens, image).
	 * @param string                              $mine  The customer's meal type ('' if none).
	 * @param int                                 $weeks_ahead 0 = the week shown now, 1 = the week after it.
	 * @return array<int, array<string, mixed>>
	 */
	public static function build( string $today, array $menus, array $meals, string $mine, int $weeks_ahead = 0 ): array {
		$days = array();
		foreach ( self::dates( $today, $weeks_ahead ) as $date ) {
			$types = array();
			foreach ( Plans::MEAL_TYPES as $code => $label ) {
				$items = array();
				foreach ( $menus[ $date ][ $code ] ?? array() as $slot => $meal_id ) {
					if ( isset( $meals[ $meal_id ] ) ) {
						$items[] = array(
							'id'   => $meal_id,
							'slot' => MealSlots::is_slot( (string) $slot ) ? (string) $slot : '',
						) + $meals[ $meal_id ];
					}
				}
				$types[] = array(
					'code'       => $code,
					'label'      => $label,
					'isMine'     => $code === $mine,
					'meals'      => $items,
					'comingSoon' => ! $items,
				);
			}
			$days[] = array(
				'date'    => $date,
				'weekday' => Dates::weekday_name( $date ),
				'display' => Dates::weekday_name( $date ) . ' ' . Dates::display( $date ),
				'isToday' => $date === $today,
				'types'   => $types,
			);
		}
		return $days;
	}

	/**
	 * One meal type's table for a built week: a row per day with the five
	 * plate slots (Grain, Protein, Gravy, Vegetables, Finish), the day's
	 * nutrition (the sum of the meals that give a value) and its "contains"
	 * tags. The nutrition and contains columns are left out when no meal
	 * has that data, never filled with made-up values.
	 *
	 * @param array<int, array<string, mixed>> $days Output of build().
	 * @param string                           $code Meal type code (VEG, NONVEG, MIXED).
	 * @return array{empty: bool, columns: array<string, bool>, rows: array<int, array<string, mixed>>}
	 */
	public static function table( array $days, string $code ): array {
		$columns = array(
			'nutrition' => false,
			'contains'  => false,
		);
		$rows    = array();
		$empty   = true;

		foreach ( $days as $day ) {
			$meals = array();
			foreach ( $day['types'] as $type ) {
				if ( $type['code'] === $code ) {
					$meals = $type['meals'];
				}
			}
			$slots     = array_fill_keys( array_keys( MealSlots::ALL ), null );
			$nutrition = array_fill_keys( self::NUTRITION, 0 );
			$contains  = array();
			foreach ( $meals as $meal ) {
				$empty = false;
				$slot  = (string) ( $meal['slot'] ?? '' );
				if ( array_key_exists( $slot, $slots ) && null === $slots[ $slot ] ) {
					$slots[ $slot ] = $meal;
				}
				foreach ( self::NUTRITION as $key ) {
					$nutrition[ $key ] += max( 0, (int) ( $meal[ $key ] ?? 0 ) );
				}
				foreach ( (array) ( $meal['contains'] ?? array() ) as $tag ) {
					$contains[ (string) $tag ] = true;
				}
			}
			$columns['nutrition'] = $columns['nutrition'] || array_sum( $nutrition ) > 0;
			$columns['contains']  = $columns['contains'] || (bool) $contains;
			$rows[] = array(
				'date'      => $day['date'],
				'weekday'   => $day['weekday'],
				'display'   => $day['display'],
				'isToday'   => $day['isToday'],
				'meals'     => $meals,
				'slots'     => $slots,
				'nutrition' => $nutrition,
				'contains'  => array_keys( $contains ),
			);
		}

		return array(
			'empty'   => $empty,
			'columns' => $columns,
			'rows'    => $rows,
		);
	}
}
