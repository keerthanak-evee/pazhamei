<?php
/**
 * DeliveryQuote: the delivery line of one order, worked out on the server
 * from the delivery pincode and the plan length (never from the browser).
 *
 * Charged once per day per order: charge per day × plan days, whatever the
 * number of lunches. Fixed at purchase: the order keeps its own copy
 * (order meta _pz_delivery), so skips, pauses and later address changes
 * never change it.
 *
 * @package Pazhamei
 */

namespace Pazhamei\Domain;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The delivery line for an order.
 */
final class DeliveryQuote {

	/**
	 * Quote for a pincode and plan.
	 *
	 * @param string                                                     $pincode   Delivery pincode as typed.
	 * @param array{pincode: string, area: string, charge_per_day: int}|null $area  The active area for it, or null if not served.
	 * @param int                                                        $plan_days 1, 6 or 26.
	 * @return array{served: bool, pincode: string, area: string, per_day: int, days: int, total: int, label: string, message: string}
	 */
	public static function for_pincode( string $pincode, ?array $area, int $plan_days ): array {
		$pincode = trim( $pincode );
		if ( null === $area ) {
			return array(
				'served'  => false,
				'pincode' => $pincode,
				'area'    => '',
				'per_day' => 0,
				'days'    => $plan_days,
				'total'   => 0,
				'label'   => '',
				'message' => self::not_served( $pincode ),
			);
		}
		$total = DeliveryAreas::charge( (int) $area['charge_per_day'], $plan_days );
		return array(
			'served'  => true,
			'pincode' => $pincode,
			'area'    => (string) $area['area'],
			'per_day' => (int) $area['charge_per_day'],
			'days'    => $plan_days,
			'total'   => $total,
			'label'   => self::label( (string) $area['area'], $plan_days, (int) $area['charge_per_day'] ),
			'message' => '',
		);
	}

	/**
	 * "Delivery to Porur · 26 days × ₹20" (the amount is shown beside it).
	 *
	 * @param string $area      Area name.
	 * @param int    $plan_days Days.
	 * @param int    $per_day   ₹ per day.
	 */
	public static function label( string $area, int $plan_days, int $per_day ): string {
		if ( 0 === $per_day ) {
			return 'Delivery to ' . $area . ' · free';
		}
		return 'Delivery to ' . $area . ' · ' . $plan_days . ' ' . ( 1 === $plan_days ? 'day' : 'days' ) . ' × ' . Money::rupees( $per_day );
	}

	/**
	 * The message for an unserved pincode.
	 *
	 * @param string $pincode As typed.
	 */
	public static function not_served( string $pincode ): string {
		if ( ! Registration::is_pincode( trim( $pincode ) ) ) {
			return 'Please enter a valid 6-digit delivery pincode.';
		}
		return 'We don’t deliver to ' . trim( $pincode ) . ' yet. Please use another delivery address, or talk to the kitchen.';
	}

	/**
	 * Was the order charged what the server works out? A difference means the
	 * cart was tampered with (or the address changed after the charge was
	 * worked out), so payment is refused.
	 *
	 * @param float $charged  Delivery fee on the order.
	 * @param int   $expected The quote's total.
	 */
	public static function matches( float $charged, int $expected ): bool {
		return abs( $charged - $expected ) < 0.01;
	}
}
