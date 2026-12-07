<?php
/**
 * MenuBoard: what customers may see of the dated menus.
 *
 * Customers see published menus only. A draft (just generated, or taken
 * back with "Unpublish") never shows; the day says "Menu coming soon"
 * instead. Items are shown in plate order (MealSlots).
 *
 * Plain PHP, unit-tested. The repository returns every menu row with its
 * status, and the customer blocks pass them through visible().
 *
 * @package Pazhamei
 */

namespace Pazhamei\Domain;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Customer visibility of menus.
 */
final class MenuBoard {

	public const DRAFT     = 'draft';
	public const PUBLISHED = 'published';

	/**
	 * Published menus as date => meal type => slot => meal ID (plate order).
	 *
	 * @param array<int, array<string, mixed>> $rows Rows: menu_date, meal_type, status, slot, meal_id.
	 * @return array<string, array<string, array<string, int>>>
	 */
	public static function visible( array $rows ): array {
		$out = array();
		foreach ( $rows as $row ) {
			if ( self::PUBLISHED !== ( $row['status'] ?? '' ) ) {
				continue;
			}
			$slot = (string) ( $row['slot'] ?? '' );
			$key  = MealSlots::is_slot( $slot ) ? $slot : 'other-' . (int) $row['meal_id']; // Old rows without a slot still show.
			$out[ (string) $row['menu_date'] ][ (string) $row['meal_type'] ][ $key ] = (int) $row['meal_id'];
		}
		foreach ( $out as $date => $types ) {
			foreach ( $types as $type => $items ) {
				$out[ $date ][ $type ] = self::in_plate_order( $items );
			}
		}
		return $out;
	}

	/**
	 * Sort slot => meal by plate order; unknown keys go last.
	 *
	 * @param array<string, int> $items Slot => meal ID.
	 * @return array<string, int>
	 */
	public static function in_plate_order( array $items ): array {
		$order = array_flip( array_keys( MealSlots::ALL ) );
		uksort(
			$items,
			static fn( $a, $b ) => ( $order[ $a ] ?? 99 ) <=> ( $order[ $b ] ?? 99 ) ?: strcmp( (string) $a, (string) $b )
		);
		return $items;
	}
}
