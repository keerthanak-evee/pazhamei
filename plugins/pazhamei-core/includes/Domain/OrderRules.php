<?php
/**
 * OrderRules: what one order may contain (owner, 21 Dec 2026), and its
 * money sums. Checked in the order builder, in the cart and again at
 * payment, so nothing from the browser is trusted.
 *
 *  - One plan length per order (Trial, 6-day or 26-day).
 *  - 1 to `max_lunches_per_order` lunches a day in total (default 5), any
 *    mix of Veg, Non-Veg and Mixed. All start together.
 *  - Trial: only while the trial switch is on, exactly 1 lunch, on its own
 *    (the once-per-household check is TrialEligibility).
 *  - A coupon reduces the meals only, never the delivery charge.
 *
 * A line is array{plan_code: string, meal_type: string, quantity: int}.
 *
 * @package Pazhamei
 */

namespace Pazhamei\Domain;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Order contents and totals.
 */
final class OrderRules {

	/** Default for the setting max_lunches_per_order. */
	public const DEFAULT_MAX_LUNCHES = 5;

	public const ONE_PLAN_LENGTH = 'Please choose one plan length for the whole order.';
	public const NO_LUNCH        = 'Choose at least one meal to continue.';
	public const TRIAL_OFF       = 'The 1-day trial is not available right now.';
	public const TRIAL_ALONE     = 'The 1-day trial is one lunch, bought on its own.';

	/**
	 * Why these lines can't be bought together, or an empty list.
	 *
	 * @param array<int, array{plan_code: string, meal_type: string, quantity: int}> $lines         Plan lines (non-plan lines left out).
	 * @param int                                                                    $max_lunches   Setting max_lunches_per_order.
	 * @param bool                                                                   $trial_enabled Setting trial_enabled.
	 * @return string[]
	 */
	public static function errors( array $lines, int $max_lunches, bool $trial_enabled ): array {
		if ( ! $lines ) {
			return array();
		}

		$errors = array();
		$codes  = array_unique( array_map( static fn( $l ) => (string) $l['plan_code'], $lines ) );
		if ( count( $codes ) > 1 ) {
			$errors[] = self::ONE_PLAN_LENGTH;
		}
		foreach ( $lines as $line ) {
			if ( Plans::meals_for_code( (string) $line['plan_code'] ) <= 0 ) {
				$errors[] = 'Please choose a plan below.';
				break;
			}
			if ( ! Plans::is_meal_type( (string) $line['meal_type'] ) ) {
				$errors[] = 'Please choose Veg, Non-Veg or Mixed.';
				break;
			}
		}

		$total = self::lunches( $lines );
		if ( $total < 1 ) {
			$errors[] = self::NO_LUNCH;
		} elseif ( $total > $max_lunches ) {
			$errors[] = self::limit_message( $max_lunches );
		}

		if ( in_array( 'TRIAL', $codes, true ) ) {
			if ( ! $trial_enabled ) {
				$errors[] = self::TRIAL_OFF;
			} elseif ( 1 !== $total || count( $lines ) > 1 ) {
				$errors[] = self::TRIAL_ALONE;
			}
		}
		return array_values( array_unique( $errors ) );
	}

	/**
	 * Lunches a day in the order.
	 *
	 * @param array<int, array{quantity: int}> $lines Lines.
	 */
	public static function lunches( array $lines ): int {
		return (int) array_sum( array_map( static fn( $l ) => max( 0, (int) $l['quantity'] ), $lines ) );
	}

	/**
	 * Lunches per meal type, e.g. [ 'VEG' => 2, 'NONVEG' => 1 ].
	 *
	 * @param array<int, array{meal_type: string, quantity: int}> $lines Lines.
	 * @return array<string, int>
	 */
	public static function mix( array $lines ): array {
		$mix = array();
		foreach ( $lines as $line ) {
			$mix[ (string) $line['meal_type'] ] = ( $mix[ (string) $line['meal_type'] ] ?? 0 ) + max( 0, (int) $line['quantity'] );
		}
		return LunchMix::sorted( $mix );
	}

	/**
	 * The limit message: "You’ve reached the limit of 5 meals per order."
	 *
	 * @param int $max Setting.
	 */
	public static function limit_message( int $max ): string {
		return 'You’ve reached the limit of ' . $max . ' ' . ( 1 === $max ? 'meal' : 'meals' ) . ' per order.';
	}

	/**
	 * Clamp the requested lunches to what the plan allows: Trial caps the
	 * total at 1, others at the setting. Used when the customer changes the
	 * plan length in the builder (counts are kept where allowed).
	 *
	 * @param array<string, int> $mix         Meal type => lunches.
	 * @param string             $plan_code   Plan.
	 * @param int                $max_lunches Setting.
	 * @return array<string, int>
	 */
	public static function clamp( array $mix, string $plan_code, int $max_lunches ): array {
		$room = 'TRIAL' === $plan_code ? 1 : $max_lunches;
		$out  = array();
		foreach ( array_keys( LunchMix::SHORT ) as $type ) {
			$want         = max( 0, (int) ( $mix[ $type ] ?? 0 ) );
			$out[ $type ] = min( $want, $room );
			$room        -= $out[ $type ];
		}
		return $out;
	}

	/**
	 * Price of one lunch, for display only: plan price ÷ days, rounded to the rupee.
	 *
	 * @param float $plan_price Plan price for the length (₹).
	 * @param int   $days       1, 6 or 26.
	 */
	public static function per_lunch( float $plan_price, int $days ): int {
		return $days > 0 ? (int) round( $plan_price / $days, 0, PHP_ROUND_HALF_UP ) : 0;
	}

	/**
	 * Order total = meals − coupon + delivery. The coupon can never be more
	 * than the meals, and never touches the delivery charge.
	 *
	 * @param float $meals    Meals subtotal.
	 * @param float $discount Coupon discount on the meals.
	 * @param float $delivery Delivery charge.
	 * @return array{meals: float, discount: float, meal_total: float, delivery: float, total: float}
	 */
	public static function totals( float $meals, float $discount, float $delivery ): array {
		$discount   = min( max( 0.0, $discount ), max( 0.0, $meals ) );
		$meal_total = max( 0.0, $meals - $discount );
		return array(
			'meals'      => $meals,
			'discount'   => $discount,
			'meal_total' => $meal_total,
			'delivery'   => max( 0.0, $delivery ),
			'total'      => $meal_total + max( 0.0, $delivery ),
		);
	}
}
