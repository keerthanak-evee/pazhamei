<?php
/**
 * OperationsInput: checks the operating settings typed in /manage/settings:
 * the cut-off time (business rule 3), the Store open and Auto-mark delivered
 * switches, and the reminder numbers.
 *
 * Plain PHP so it can be tested without WordPress. Nothing is saved unless
 * every value is valid.
 *
 * @package Pazhamei
 */

namespace Pazhamei\Domain;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Validation of the operating settings.
 */
final class OperationsInput {

	/**
	 * Check the fields.
	 *
	 * @param array<string, mixed> $in cutoff_time, auto_mark_delivered, store_open, renewal_reminder_meals, paused_first_days, paused_repeat_days.
	 * @return array{errors: array<string, string>, values: array<string, mixed>}
	 */
	public static function check( array $in ): array {
		$errors = array();

		$cutoff = trim( (string) ( $in['cutoff_time'] ?? '' ) );
		if ( 1 !== preg_match( '/^([01]\d|2[0-3]):[0-5]\d$/', $cutoff ) ) {
			$errors['cutoff_time'] = 'The cut-off time must look like 20:00.';
		}

		$meals = self::whole( $in['renewal_reminder_meals'] ?? null );
		if ( null === $meals || $meals < 1 || $meals > 10 ) {
			$errors['renewal_reminder_meals'] = 'The renewal reminder goes out when 1 to 10 meals are left.';
		}
		$first = self::whole( $in['paused_first_days'] ?? null );
		if ( null === $first || $first < 1 || $first > 365 ) {
			$errors['paused_first_days'] = 'The first "paused a while" reminder is after 1 to 365 days.';
		}
		$repeat = self::whole( $in['paused_repeat_days'] ?? null );
		if ( null === $repeat || $repeat < 1 || $repeat > 365 ) {
			$errors['paused_repeat_days'] = 'The repeat reminder is every 1 to 365 days.';
		}

		return array(
			'errors' => $errors,
			'values' => array(
				'cutoff_time'            => $cutoff,
				'auto_mark_delivered'    => ! empty( $in['auto_mark_delivered'] ),
				'store_open'             => ! empty( $in['store_open'] ),
				'renewal_reminder_meals' => (int) $meals,
				'paused_first_days'      => (int) $first,
				'paused_repeat_days'     => (int) $repeat,
			),
		);
	}

	/**
	 * A whole number from a form value, or null.
	 *
	 * @param mixed $value Value.
	 */
	private static function whole( $value ): ?int {
		if ( is_int( $value ) ) {
			return $value;
		}
		return is_string( $value ) && 1 === preg_match( '/^\d{1,4}$/', trim( $value ) ) ? (int) trim( $value ) : null;
	}
}
