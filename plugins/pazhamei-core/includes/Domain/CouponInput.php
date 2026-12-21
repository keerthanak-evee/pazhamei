<?php
/**
 * CouponInput: checks a coupon typed in /manage/coupons.
 *
 * A coupon is a percent or a fixed amount off the meals (the delivery charge
 * is never discounted: Domain\OrderRules), with an optional expiry, usage
 * limits and the plans it applies to. Plain PHP so it can be tested without
 * WordPress; Services\ManageCoupons saves the result through WooCommerce.
 *
 * @package Pazhamei
 */

namespace Pazhamei\Domain;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Validation of coupon fields.
 */
final class CouponInput {

	/** The two kinds we offer. */
	public const TYPES = array(
		'percent' => 'Percent off the meals',
		'fixed'   => 'Rupees off the meals',
	);

	/**
	 * Check the fields.
	 *
	 * @param array<string, mixed> $in    code, type, amount, expiry, usage_limit, per_user_limit, plans (list of plan codes).
	 * @param string               $today Y-m-d (an expiry can't be in the past).
	 * @return array{errors: array<string, string>, values: array<string, mixed>}
	 */
	public static function check( array $in, string $today ): array {
		$errors = array();

		$code = strtoupper( trim( (string) ( $in['code'] ?? '' ) ) );
		if ( 1 !== preg_match( '/^[A-Z0-9_-]{3,20}$/', $code ) ) {
			$errors['code'] = 'The code is 3 to 20 letters, numbers, dashes or underscores.';
		}

		$type = (string) ( $in['type'] ?? '' );
		if ( ! isset( self::TYPES[ $type ] ) ) {
			$errors['type'] = 'Choose percent or rupees.';
		}

		$amount_text = trim( (string) ( $in['amount'] ?? '' ) );
		$amount      = 1 === preg_match( '/^\d{1,6}(\.\d{1,2})?$/', $amount_text ) ? (float) $amount_text : 0.0;
		if ( $amount <= 0 || ( 'percent' === $type && $amount > 100 ) ) {
			$errors['amount'] = 'percent' === $type ? 'A percent is more than 0 and at most 100.' : 'The amount must be more than 0.';
		}

		$expiry = trim( (string) ( $in['expiry'] ?? '' ) );
		if ( '' !== $expiry && ( ! Dates::is_valid( $expiry ) || $expiry < $today ) ) {
			$errors['expiry'] = 'The expiry must be today or a later date.';
		}

		$limits = array();
		foreach ( array( 'usage_limit', 'per_user_limit' ) as $key ) {
			$text = trim( (string) ( $in[ $key ] ?? '' ) );
			if ( '' !== $text && 1 !== preg_match( '/^\d{1,6}$/', $text ) ) {
				$errors[ $key ] = 'Use a whole number, or leave it empty for no limit.';
			}
			$limits[ $key ] = '' === $text ? 0 : (int) $text;
		}

		$plans = array_values( array_unique( array_map( 'strval', (array) ( $in['plans'] ?? array() ) ) ) );
		if ( array_diff( $plans, PriceGrid::PLANS ) ) {
			$errors['plans'] = 'Choose from the three plans.';
		}

		return array(
			'errors' => $errors,
			'values' => array(
				'code'           => $code,
				'type'           => $type,
				'amount'         => $amount,
				'expiry'         => $expiry,
				'usage_limit'    => $limits['usage_limit'],
				'per_user_limit' => $limits['per_user_limit'],
				'plans'          => $plans,
			),
		);
	}
}
