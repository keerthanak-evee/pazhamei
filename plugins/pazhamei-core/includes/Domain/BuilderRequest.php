<?php
/**
 * What the order builder sends, made safe.
 *
 * @package Pazhamei
 */

namespace Pazhamei\Domain;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Turns the order builder's request (plan value, lunches per meal type) into
 * a plan code and clean counts, and lists what stops the order going ahead.
 * Pure: no WordPress or WooCommerce, so the rules can be tested on their own.
 * The cart is built from the result (Woo\OrderBuilder), and checkout checks
 * the same rules again (Services\CheckoutCheck).
 */
final class BuilderRequest {

	/** Message when the plan value is unknown. */
	public const NO_PLAN = 'Choose a plan length to continue.';

	/**
	 * Read the request.
	 *
	 * @param string $plan          Plan value from the page: 'trial', '6-day' or '26-day'.
	 * @param mixed  $mix           Meal type => lunches a day, as sent (anything else is ignored).
	 * @param int    $max_lunches   Setting max_lunches_per_order.
	 * @param ?string $trial_refusal Why this customer can't have the trial now (null: they can).
	 * @return array{plan_code: string, slug: string, days: int, mix: array<string, int>, lunches: int, errors: string[]}
	 */
	public static function read( string $plan, $mix, int $max_lunches, ?string $trial_refusal ): array {
		$plans = Plans::all();
		$code  = isset( $plans[ $plan ] ) ? $plans[ $plan ]['code'] : '';

		$clean = array();
		foreach ( array_keys( LunchMix::SHORT ) as $type ) {
			$value          = is_array( $mix ) && isset( $mix[ $type ] ) && is_numeric( $mix[ $type ] ) ? (int) $mix[ $type ] : 0;
			$clean[ $type ] = max( 0, $value );
		}

		$lines = array();
		foreach ( $clean as $type => $count ) {
			if ( $count > 0 ) {
				$lines[] = array(
					'plan_code' => '' !== $code ? $code : 'NONE',
					'meal_type' => $type,
					'quantity'  => $count,
				);
			}
		}

		$errors = array();
		if ( '' === $code ) {
			$errors[] = self::NO_PLAN;
		} elseif ( 'TRIAL' === $code && null !== $trial_refusal ) {
			$errors[] = $trial_refusal;
		} else {
			$errors = OrderRules::errors( $lines, $max_lunches, true );
			if ( ! $lines ) {
				$errors[] = OrderRules::NO_LUNCH;
			}
		}

		return array(
			'plan_code' => $code,
			'slug'      => '' !== $code ? $plan : '',
			'days'      => '' !== $code ? Plans::meals_for_code( $code ) : 0,
			'mix'       => LunchMix::sorted( $clean ),
			'lunches'   => (int) array_sum( $clean ),
			'errors'    => array_values( array_unique( $errors ) ),
		);
	}
}
