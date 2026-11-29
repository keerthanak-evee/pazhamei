<?php
/**
 * Reminders: a customer's email opt-ins, read from their profile row.
 *
 * - "Remind me at 6 PM about tomorrow's lunch": off unless they turn it on.
 * - "Remind me when my plan is about to end": on unless they turn it off.
 * A customer with no profile row yet has the defaults. The always-sent emails
 * (activation, change confirmations, holiday, completed) ignore these.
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
 * Email opt-ins.
 */
final class Reminders {

	/**
	 * Does the customer want the 6 PM reminder?
	 *
	 * @param array<string, mixed>|null $profile Profile row, or null.
	 */
	public static function wants_evening( ?array $profile ): bool {
		return ! empty( $profile['remind_tomorrow'] );
	}

	/**
	 * Does the customer want the "plan is about to end" reminder?
	 *
	 * @param array<string, mixed>|null $profile Profile row, or null.
	 */
	public static function wants_renewal( ?array $profile ): bool {
		if ( null === $profile || ! array_key_exists( 'remind_renewal', $profile ) || null === $profile['remind_renewal'] ) {
			return true;
		}
		return (bool) (int) $profile['remind_renewal'];
	}
}
