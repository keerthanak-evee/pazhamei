<?php
/**
 * MealInput: checks a dish typed in /manage (Menus, Dishes).
 *
 * A dish has a name, a plate slot, the meal types it suits, optional
 * nutrition numbers, the allergens it contains, an optional photo and an
 * "unavailable" switch. Plain PHP so it can be tested without WordPress;
 * Services\ManageMenus saves the result as a `pz_meal` post.
 *
 * @package Pazhamei
 */

namespace Pazhamei\Domain;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Validation of dish fields.
 */
final class MealInput {

	/** Longest dish name. */
	public const NAME_MAX = 100;

	/** Longest short description. */
	public const DESCRIPTION_MAX = 200;

	/** Highest value accepted for a nutrition field. */
	public const NUTRITION_MAX = 5000;

	/** Input field => post meta key, for the nutrition numbers. */
	public const NUTRITION = array(
		'kcal'      => '_pz_kcal',
		'protein_g' => '_pz_protein_g',
		'carbs_g'   => '_pz_carbs_g',
		'fat_g'     => '_pz_fat_g',
		'fibre_g'   => '_pz_fibre_g',
	);

	/**
	 * Check the fields.
	 *
	 * @param array<string, mixed> $in        name, description, slot, meal_types (list), kcal…fibre_g, contains (list of allergen IDs), unavailable.
	 * @param int[]                $allergens Allergen IDs that exist.
	 * @return array{errors: array<string, string>, values: array<string, mixed>}
	 */
	public static function check( array $in, array $allergens ): array {
		$errors = array();

		$name = self::clean( (string) ( $in['name'] ?? '' ) );
		if ( '' === $name || mb_strlen( $name ) > self::NAME_MAX ) {
			$errors['name'] = 'The dish name is needed (up to ' . self::NAME_MAX . ' characters).';
		}
		$description = self::clean( (string) ( $in['description'] ?? '' ) );
		if ( mb_strlen( $description ) > self::DESCRIPTION_MAX ) {
			$errors['description'] = 'Keep the short description under ' . self::DESCRIPTION_MAX . ' characters.';
		}

		$slot = (string) ( $in['slot'] ?? '' );
		if ( ! MealSlots::is_slot( $slot ) ) {
			$errors['slot'] = 'Choose the plate slot.';
		}

		$types = array_values( array_intersect( array_keys( Plans::MEAL_TYPES ), array_map( 'strtoupper', array_map( 'strval', (array) ( $in['meal_types'] ?? array() ) ) ) ) );
		if ( ! $types ) {
			$errors['meal_types'] = 'Tick at least one meal type this dish suits.';
		}

		$nutrition = array();
		foreach ( array_keys( self::NUTRITION ) as $field ) {
			$text = trim( (string) ( $in[ $field ] ?? '' ) );
			if ( '' === $text ) {
				$nutrition[ $field ] = null; // Empty = not shown to customers.
				continue;
			}
			if ( 1 !== preg_match( '/^\d{1,4}$/', $text ) || (int) $text > self::NUTRITION_MAX ) {
				$errors[ $field ] = 'Use a whole number up to ' . self::NUTRITION_MAX . ', or leave it empty.';
				continue;
			}
			$nutrition[ $field ] = (int) $text;
		}

		$contains = array_values( array_intersect( array_map( 'intval', $allergens ), array_map( 'intval', (array) ( $in['contains'] ?? array() ) ) ) );

		return array(
			'errors' => $errors,
			'values' => array(
				'name'        => $name,
				'description' => $description,
				'slot'        => $slot,
				'meal_types'  => $types,
				'nutrition'   => $nutrition,
				'contains'    => $contains,
				'unavailable' => ! empty( $in['unavailable'] ),
			),
		);
	}

	/**
	 * Tags removed, spaces collapsed.
	 *
	 * @param string $text Typed text.
	 */
	private static function clean( string $text ): string {
		return trim( (string) preg_replace( '/\s+/u', ' ', strip_tags( $text ) ) );
	}
}
