<?php
/**
 * LunchMix: how many lunches of each meal type arrive on one day, and the
 * text for it, e.g. "2 × Veg, 1 × Non-Veg" (rule 5: one order can hold
 * several lunches of different types, delivered together).
 *
 * A mix is an array meal type => count, in the order Veg, Non-Veg, Mixed.
 *
 * @package Pazhamei
 */

namespace Pazhamei\Domain;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Lunches per day, by meal type.
 */
final class LunchMix {

	/** Short names, as on the order builder and the kitchen screens. */
	public const SHORT = array(
		'VEG'    => 'Veg',
		'NONVEG' => 'Non-Veg',
		'MIXED'  => 'Mixed',
	);

	/**
	 * Add up one day's rows: each row brings its pack's quantity.
	 *
	 * @param Day[]           $rows     Rows of one customer on one date.
	 * @param array<int, int> $quantity Pack ID => lunches a day (missing = 1).
	 * @return array<string, int> Meal type => lunches.
	 */
	public static function from_rows( array $rows, array $quantity ): array {
		$mix = array();
		foreach ( $rows as $row ) {
			$mix[ $row->meal_type ] = ( $mix[ $row->meal_type ] ?? 0 ) + max( 1, (int) ( $quantity[ $row->subscription_id ] ?? 1 ) );
		}
		return self::sorted( $mix );
	}

	/**
	 * Veg, Non-Veg, Mixed first, then anything else; empty counts dropped.
	 *
	 * @param array<string, int> $mix Meal type => lunches.
	 * @return array<string, int>
	 */
	public static function sorted( array $mix ): array {
		$out = array();
		foreach ( array_keys( self::SHORT ) as $type ) {
			if ( ( $mix[ $type ] ?? 0 ) > 0 ) {
				$out[ $type ] = (int) $mix[ $type ];
			}
		}
		foreach ( $mix as $type => $count ) {
			if ( ! isset( $out[ $type ] ) && $count > 0 ) {
				$out[ $type ] = (int) $count;
			}
		}
		return $out;
	}

	/**
	 * Total lunches in a mix.
	 *
	 * @param array<string, int> $mix Meal type => lunches.
	 */
	public static function total( array $mix ): int {
		return (int) array_sum( $mix );
	}

	/**
	 * "2 × Veg, 1 × Non-Veg". A single lunch keeps the long name ("Vegetarian"),
	 * as before several lunches a day were possible.
	 *
	 * @param array<string, int> $mix Meal type => lunches.
	 */
	public static function label( array $mix ): string {
		$mix = self::sorted( $mix );
		if ( 1 === self::total( $mix ) ) {
			$type = (string) array_key_first( $mix );
			return Plans::MEAL_TYPES[ $type ] ?? $type;
		}
		$parts = array();
		foreach ( $mix as $type => $count ) {
			$parts[] = $count . ' × ' . ( self::SHORT[ $type ] ?? $type );
		}
		return implode( ', ', $parts );
	}
}
