<?php
/**
 * CheckoutCheck: the business rules a plan order must pass before payment.
 *
 *  - Only signed-in customers with a confirmed email can buy (guest checkout is off).
 *  - The order rules (Domain\OrderRules): one plan length, 1 to N lunches,
 *    trial alone with 1 lunch.
 *  - A valid start date (rule 4), after the customer's current plans
 *    (renewal), or none while the current plan is on an open-ended pause.
 *  - A delivery pincode we serve (an active row in Delivery areas; none while the table is empty).
 *  - Trial: switch on and the customer is eligible (rule 10).
 *
 * Plain PHP on top of the Engine, so it is unit-tested; Woo\CheckoutFields
 * calls it from both the block checkout and the classic checkout.
 *
 * @package Pazhamei
 */

namespace Pazhamei\Services;

use Pazhamei\Domain\OrderRules;
use Pazhamei\Domain\PackStatus;
use Pazhamei\Domain\Pincodes;
use Pazhamei\Domain\StartDate;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Checkout rules.
 */
final class CheckoutCheck {

	/** Shown when the customer's current plan is on an open-ended pause (decision 10, Phase 4 UI). */
	public const PAUSED_NOTICE = 'Your plan is paused. Resume it to start your new pack.';

	/** Shown when the account's email is not confirmed yet (sign up with email verification). */
	public const UNVERIFIED = 'Please confirm your email address first: open the link we emailed you, or ask for a new link on the sign-in page.';

	/**
	 * Every problem with this checkout, as customer-facing messages.
	 *
	 * @param Engine   $engine      Engine.
	 * @param int      $customer_id Signed-in user (0 for guests).
	 * @param array<int, array{plan_code: string, meal_type: string, quantity: int}> $lines Plan lines in the cart or order.
	 * @param string   $start_date  Submitted start date.
	 * @param string   $mobile      Billing phone.
	 * @param string   $pincode     Delivery pincode.
	 * @param string   $address     Delivery address line 1.
	 * @param bool     $verified    The account's email is confirmed (Domain\EmailVerification).
	 * @return string[]
	 */
	public static function errors( Engine $engine, int $customer_id, array $lines, string $start_date, string $mobile, string $pincode, string $address, bool $verified = true ): array {
		if ( ! $lines ) {
			return array(); // Not a plan order.
		}
		if ( $customer_id <= 0 ) {
			return array( 'Please sign in or create an account to buy a plan.' );
		}
		if ( ! $verified ) {
			return array( self::UNVERIFIED );
		}

		$errors = OrderRules::errors( $lines, $engine->config->max_lunches, $engine->config->trial_enabled );

		$window = self::start_window( $engine, $customer_id );
		if ( 'pick' === $window['mode'] ) {
			$start_error = StartDate::error( $start_date, $engine->now(), $engine->calendar(), $engine->cutoff(), $window['not_before'], $engine->config->start_max_days );
			if ( null !== $start_error ) {
				$errors[] = $start_error;
			}
		}

		$pincode_error = Pincodes::refusal( $pincode, $engine->config->delivery_pincodes, true ); // Strict: Delivery areas only.
		if ( null !== $pincode_error ) {
			$errors[] = $pincode_error;
		}

		if ( in_array( 'TRIAL', array_column( $lines, 'plan_code' ), true ) ) {
			$refusal = $engine->trials()->refusal( $customer_id, $mobile, $pincode, $address );
			if ( null !== $refusal ) {
				$errors[] = $refusal;
			}
		}
		return $errors;
	}

	/**
	 * Which start dates this customer may pick (StartDate::renewal on their
	 * open plans): mode 'pick' (not before not_before, if set) or
	 * 'after_resume' (current plan on an open-ended pause: no date).
	 *
	 * @param Engine $engine      Engine.
	 * @param int    $customer_id Customer.
	 * @return array{mode: string, not_before: ?string, current_end: ?string}
	 */
	public static function start_window( Engine $engine, int $customer_id ): array {
		if ( $customer_id <= 0 ) {
			return array(
				'mode'        => 'pick',
				'not_before'  => null,
				'current_end' => null,
			);
		}
		return StartDate::renewal(
			$engine->stores->subscriptions->for_customer( $customer_id, PackStatus::OPEN ),
			$engine->stores->pauses->for_customer( $customer_id ),
			$engine->calendar()
		);
	}

	/**
	 * The "your plan is paused" notice, or null. For the Phase 4 checkout.
	 *
	 * @param Engine $engine      Engine.
	 * @param int    $customer_id Customer.
	 */
	public static function paused_notice( Engine $engine, int $customer_id ): ?string {
		$paused = $engine->stores->subscriptions->for_customer( $customer_id, array( PackStatus::PAUSED ) );
		return $paused ? self::PAUSED_NOTICE : null;
	}
}
