<?php
/**
 * MealSwap: replace a meal that has become unavailable on future menus.
 *
 * The owner picks the meal and a replacement. The replacement must sit in
 * the same plate slot, suit the meal type of every menu it goes on, be
 * a different meal and not be Unavailable itself. Each future menu that
 * uses the meal is listed with warnings:
 * - "published": customers can already see this menu;
 * - "locked": the day is past its 20:00 cutoff, so the kitchen's orders for
 *   it are fixed. Locked dates are not ticked by default.
 * A menu that already has the replacement is skipped (one meal per slot).
 *
 * Plain PHP, unit-tested. MenuService applies the chosen rows and logs them.
 *
 * @package Pazhamei
 */

namespace Pazhamei\Domain;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Unavailable-meal swap.
 */
final class MealSwap {

	/**
	 * Why a replacement can't be used ('' if it can).
	 *
	 * @param array{id: int, slot: string, types: string[], unavailable: bool} $meal        The meal being replaced.
	 * @param array{id: int, slot: string, types: string[], unavailable: bool} $replacement The new meal.
	 * @param string[]                                                         $meal_types  Meal types of the menus to change.
	 */
	public static function refusal( array $meal, array $replacement, array $meal_types ): string {
		if ( $replacement['id'] === $meal['id'] ) {
			return 'Pick a different meal.';
		}
		if ( $replacement['unavailable'] ) {
			return 'The replacement is marked Unavailable.';
		}
		if ( $replacement['slot'] !== $meal['slot'] ) {
			return 'The replacement must be in the same plate slot (' . MealSlots::label( $meal['slot'] ) . ').';
		}
		foreach ( array_unique( $meal_types ) as $type ) {
			if ( ! in_array( $type, $replacement['types'], true ) ) {
				return 'The replacement is not marked suitable for ' . ( Plans::MEAL_TYPES[ $type ] ?? $type ) . ' menus.';
			}
		}
		return '';
	}

	/**
	 * The future menus that use a meal, with warnings.
	 *
	 * @param array<int, array<string, mixed>> $uses           Rows: menu_id, menu_date, meal_type, status, has_replacement (bool).
	 * @param string                           $today          'Y-m-d'.
	 * @param string                           $first_unlocked First date still open for changes.
	 * @return array<int, array{menu_id: int, date: string, meal_type: string, published: bool, locked: bool, ticked: bool, skip: string}>
	 */
	public static function candidates( array $uses, string $today, string $first_unlocked ): array {
		$out = array();
		foreach ( $uses as $use ) {
			$date = (string) $use['menu_date'];
			if ( $date < $today ) {
				continue; // Past menus are history.
			}
			$locked = $date < $first_unlocked;
			$skip   = ! empty( $use['has_replacement'] ) ? 'This menu already has the replacement.' : '';
			$out[]  = array(
				'menu_id'   => (int) $use['menu_id'],
				'date'      => $date,
				'meal_type' => (string) $use['meal_type'],
				'published' => MenuBoard::PUBLISHED === ( $use['status'] ?? '' ),
				'locked'    => $locked,
				'ticked'    => ! $locked && '' === $skip,
				'skip'      => $skip,
			);
		}
		usort( $out, static fn( $a, $b ) => array( $a['date'], $a['meal_type'] ) <=> array( $b['date'], $b['meal_type'] ) );
		return $out;
	}
}
