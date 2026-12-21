<?php
/**
 * MenuDrafts: turn the weekly template into draft menus for real dates.
 *
 * For each service date and meal type, the template cells of that date's
 * rotation week and weekday become a draft menu: one meal per plate slot.
 * Rules:
 * - a date that already has a menu for that meal type is left alone
 *   (draft or published, it may have been edited by hand);
 * - Sundays and dates that aren't service days are skipped (the caller
 *   passes only service dates, and Sundays are refused here as well);
 * - meals marked Unavailable are left out of the draft;
 * - a date and meal type with no template meals gets no menu.
 *
 * Plain PHP, unit-tested. MenuService saves the result.
 *
 * @package Pazhamei
 */

namespace Pazhamei\Domain;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Template → draft menus.
 */
final class MenuDrafts {

	/**
	 * Draft menus to create.
	 *
	 * @param string[]                         $dates       Service dates 'Y-m-d'.
	 * @param array<int, array<string, mixed>> $cells       Template cells: rotation_week, weekday (1–6), meal_type, slot, meal_id.
	 * @param array<string, array<string, bool>> $existing  Menus that exist already: date => meal type => true.
	 * @param string                           $anchor      Rotation anchor date.
	 * @param int                              $weeks       Rotation weeks (1 to 4).
	 * @param int[]                            $unavailable Meal IDs marked Unavailable.
	 * @param array<int, array<int, array<string, int>>> $photos Template lunch photos: rotation week => weekday => meal type => attachment ID.
	 * @return array<int, array{date: string, meal_type: string, items: array<string, int>, photo_id: int}> items: slot => meal ID, in plate order; photo_id is copied from the template (0 = none).
	 */
	public static function plan( array $dates, array $cells, array $existing, string $anchor, int $weeks, array $unavailable = array(), array $photos = array() ): array {
		// Index the template: week => weekday => meal type => slot => meal.
		$grid = array();
		foreach ( $cells as $cell ) {
			$slot = (string) ( $cell['slot'] ?? '' );
			$meal = (int) ( $cell['meal_id'] ?? 0 );
			if ( ! MealSlots::is_slot( $slot ) || $meal <= 0 || in_array( $meal, $unavailable, true ) ) {
				continue;
			}
			$grid[ (int) $cell['rotation_week'] ][ (int) $cell['weekday'] ][ (string) $cell['meal_type'] ][ $slot ] = $meal;
		}

		$out = array();
		foreach ( array_unique( $dates ) as $date ) {
			$weekday = Dates::weekday( $date );
			if ( 7 === $weekday ) {
				continue; // Sunday is always off (rule 1).
			}
			$week = MenuRotation::week_for( $date, $anchor, $weeks );
			foreach ( array_keys( Plans::MEAL_TYPES ) as $type ) {
				if ( ! empty( $existing[ $date ][ $type ] ) ) {
					continue;
				}
				$slots = $grid[ $week ][ $weekday ][ $type ] ?? array();
				$items = array();
				foreach ( array_keys( MealSlots::ALL ) as $slot ) { // Plate order.
					if ( isset( $slots[ $slot ] ) ) {
						$items[ $slot ] = $slots[ $slot ];
					}
				}
				if ( $items ) {
					$out[] = array(
						'date'      => $date,
						'meal_type' => $type,
						'items'     => $items,
						'photo_id'  => (int) ( $photos[ $week ][ $weekday ][ $type ] ?? 0 ),
					);
				}
			}
		}
		return $out;
	}
}
