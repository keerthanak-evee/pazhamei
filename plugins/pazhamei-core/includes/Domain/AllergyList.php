<?php
/**
 * AllergyList: the lunches on a date whose customer has allergies or
 * special instructions, for the kitchen.
 *
 * The kitchen handles allergies itself (owner decision, Phase 7); this
 * only shows what the customer entered in their profile: each allergen
 * with its severity (mild, moderate, severe) and the free-text
 * instructions. A row with any severe allergy is flagged.
 *
 * Only customers with at least one allergen or non-empty instructions are
 * listed. Sorted by meal type (Veg, Non-Veg, Mixed), then name.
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
 * Kitchen allergy list.
 */
final class AllergyList {

	/** Severity order, most serious first. */
	private const SEVERITY_RANK = array(
		'severe'   => 0,
		'moderate' => 1,
		'mild'     => 2,
	);

	/**
	 * Build the list.
	 *
	 * @param array<int, array<string, mixed>> $lunches Rows: customer_id, name, area, meal_type,
	 *                                                  allergens (list of {name, severity}), instructions.
	 * @return array<int, array<string, mixed>> Same rows plus meal_type_label, severe (bool), allergens sorted most serious first.
	 */
	public static function build( array $lunches ): array {
		$out = array();
		foreach ( self::per_customer( $lunches ) as $row ) {
			$allergens    = array();
			foreach ( (array) ( $row['allergens'] ?? array() ) as $item ) {
				$name = trim( (string) ( is_array( $item ) ? ( $item['name'] ?? '' ) : $item ) );
				if ( '' !== $name ) {
					$allergens[] = array(
						'name'     => $name,
						'severity' => is_array( $item ) ? (string) ( $item['severity'] ?? '' ) : '',
					);
				}
			}
			$instructions = trim( (string) ( $row['instructions'] ?? '' ) );
			if ( ! $allergens && '' === $instructions ) {
				continue;
			}
			usort(
				$allergens,
				static fn( $a, $b ) => array( self::SEVERITY_RANK[ $a['severity'] ] ?? 3, $a['name'] ) <=> array( self::SEVERITY_RANK[ $b['severity'] ] ?? 3, $b['name'] )
			);

			$type  = (string) ( $row['meal_type'] ?? '' );
			$out[] = array(
				'customer_id'     => (int) ( $row['customer_id'] ?? 0 ),
				'name'            => (string) ( $row['name'] ?? '' ),
				'area'            => (string) ( $row['area'] ?? '' ),
				'meal_type'       => $type,
				'meal_type_label' => LunchMix::label( (array) ( $row['mix'] ?? array( $type => 1 ) ) ),
				'allergens'       => $allergens,
				'instructions'    => $instructions,
				'severe'          => in_array( 'severe', array_column( $allergens, 'severity' ), true ),
			);
		}

		$type_order = array_flip( array_keys( Plans::MEAL_TYPES ) );
		usort(
			$out,
			static fn( $a, $b ) => array( $type_order[ $a['meal_type'] ] ?? 9, strtolower( $a['name'] ) ) <=> array( $type_order[ $b['meal_type'] ] ?? 9, strtolower( $b['name'] ) )
		);
		return $out;
	}

	/**
	 * One row per customer: their lunches of the day are one delivery, e.g.
	 * "2 × Veg, 1 × Non-Veg" (rule 5). Rows may carry 'quantity' (lunches of that type).
	 *
	 * @param array<int, array<string, mixed>> $lunches Rows.
	 * @return array<int, array<string, mixed>> Rows with 'mix'; meal_type is the first type.
	 */
	private static function per_customer( array $lunches ): array {
		$rows = array();
		foreach ( $lunches as $row ) {
			$id   = (int) ( $row['customer_id'] ?? 0 );
			$type = (string) ( $row['meal_type'] ?? '' );
			$qty  = max( 1, (int) ( $row['quantity'] ?? 1 ) );
			if ( ! isset( $rows[ $id ] ) ) {
				$rows[ $id ]        = $row;
				$rows[ $id ]['mix'] = array();
			}
			$rows[ $id ]['mix'][ $type ] = ( $rows[ $id ]['mix'][ $type ] ?? 0 ) + $qty;
		}
		foreach ( $rows as $id => $row ) {
			$rows[ $id ]['mix']       = LunchMix::sorted( $row['mix'] );
			$rows[ $id ]['meal_type'] = (string) array_key_first( $rows[ $id ]['mix'] );
		}
		return array_values( $rows );
	}

	/**
	 * Severity label, e.g. "Severe".
	 *
	 * @param string $severity Severity code.
	 */
	public static function severity_label( string $severity ): string {
		return ProfileInput::SEVERITIES[ $severity ] ?? ucfirst( $severity );
	}
}
