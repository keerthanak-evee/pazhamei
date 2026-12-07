<?php
/**
 * PlanCardMode: what the plan cards on /plans (and Home) show to whom.
 *
 * - "enquire": visitors, and anyone who isn't a signed-in customer (staff,
 *   the block editor). An Enquire button and no prices at all.
 * - "buy": signed-in customers. Meal type choice, price and Buy.
 *
 * Plain PHP, unit-tested. The pz/plan-cards block asks this before it
 * loads any price.
 *
 * @package Pazhamei
 */

namespace Pazhamei\Domain;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Plan card mode.
 */
final class PlanCardMode {

	public const ENQUIRE = 'enquire';
	public const BUY     = 'buy';

	/**
	 * The mode for this viewer.
	 *
	 * @param bool $logged_in   Signed in.
	 * @param bool $is_customer Has the pz_customer capability.
	 * @param bool $is_rest     Rendering for the block editor (REST).
	 */
	public static function for_viewer( bool $logged_in, bool $is_customer, bool $is_rest ): string {
		return $logged_in && $is_customer && ! $is_rest ? self::BUY : self::ENQUIRE;
	}

	/**
	 * May this mode show prices?
	 *
	 * @param string $mode Mode.
	 */
	public static function shows_prices( string $mode ): bool {
		return self::BUY === $mode;
	}
}
