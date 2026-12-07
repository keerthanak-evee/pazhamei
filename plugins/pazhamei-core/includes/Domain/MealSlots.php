<?php
/**
 * MealSlots: the five places on a Pazhamei lunch plate.
 *
 * Every meal belongs to one slot (a rice dish is "grain", a kootu is
 * "gravy"…). A day's menu for a meal type has at most one meal per slot,
 * and the customer Meals page shows the slots as columns, in this order.
 *
 * @package Pazhamei
 */

namespace Pazhamei\Domain;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Plate slots.
 */
final class MealSlots {

	/** Slot code => label, in plate order. */
	public const ALL = array(
		'grain'      => 'Grain',
		'protein'    => 'Protein',
		'gravy'      => 'Gravy',
		'vegetables' => 'Vegetables',
		'finish'     => 'Finish',
	);

	/**
	 * Is this a known slot code?
	 *
	 * @param string $slot Slot code.
	 */
	public static function is_slot( string $slot ): bool {
		return isset( self::ALL[ $slot ] );
	}

	/**
	 * Label for a slot code ('' if unknown).
	 *
	 * @param string $slot Slot code.
	 */
	public static function label( string $slot ): string {
		return self::ALL[ $slot ] ?? '';
	}
}
