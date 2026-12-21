<?php
/**
 * Pincodes: may we deliver to this pincode?
 *
 * The served pincodes are the active rows of Delivery areas
 * (Services\DeliveryAreaService, 0.9.0). Owner decision, 21 Dec 2026:
 *  - Checkout is strict: only served pincodes, so an empty list serves none.
 *  - Sign-up and the profile accept any valid pincode while the list is
 *    empty, and check it once it has pincodes.
 *
 * @package Pazhamei
 */

namespace Pazhamei\Domain;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Delivery pincode check.
 */
final class Pincodes {

	/**
	 * Why we can't deliver to this pincode, or null if we can.
	 *
	 * @param string   $pincode Delivery pincode as typed.
	 * @param string[] $served  Served pincodes.
	 * @param bool     $strict  True at checkout: an empty list serves nothing. False for sign-up and the profile: an empty list accepts all.
	 */
	public static function refusal( string $pincode, array $served, bool $strict = false ): ?string {
		$pincode = trim( $pincode );
		if ( ! Registration::is_pincode( $pincode ) ) {
			return 'Please enter a valid 6-digit delivery pincode.';
		}

		$served = self::clean( $served );
		if ( ( $served || $strict ) && ! in_array( $pincode, $served, true ) ) {
			return 'Sorry, we don’t deliver to ' . $pincode . ' yet. Talk to the kitchen and we’ll let you know when we do.';
		}
		return null;
	}

	/** Results of the Lunch plans page checker (pz/pincode-check; its script follows the same rules). */
	public const CHECK_INVALID    = 'invalid';
	public const CHECK_SERVED     = 'served';
	public const CHECK_NOT_SERVED = 'not_served';

	/**
	 * The checker's answer for a typed pincode. Only used while the served list
	 * has pincodes in it: with an empty list the checker is hidden.
	 *
	 * @param string   $pincode As typed.
	 * @param string[] $served  Served pincodes.
	 */
	public static function check( string $pincode, array $served ): string {
		$pincode = trim( $pincode );
		if ( ! Registration::is_pincode( $pincode ) ) {
			return self::CHECK_INVALID;
		}
		return in_array( $pincode, self::clean( $served ), true ) ? self::CHECK_SERVED : self::CHECK_NOT_SERVED;
	}

	/**
	 * Is the Home page checker shown? Only when there is a served list.
	 *
	 * @param string[] $served Served pincodes (the setting).
	 */
	public static function checker_visible( array $served ): bool {
		return array() !== self::clean( $served );
	}

	/**
	 * The served list as clean 6-digit strings (the setting may hold numbers or spaces).
	 *
	 * @param array<int, mixed> $served Setting value.
	 * @return string[]
	 */
	public static function clean( array $served ): array {
		$out = array();
		foreach ( $served as $pincode ) {
			$pincode = trim( (string) $pincode );
			if ( Registration::is_pincode( $pincode ) ) {
				$out[] = $pincode;
			}
		}
		return array_values( array_unique( $out ) );
	}
}
