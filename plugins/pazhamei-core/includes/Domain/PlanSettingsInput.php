<?php
/**
 * PlanSettingsInput: checks the plan names, short texts and order rules typed
 * in /manage/plans (prices and the "what's included" lines are checked by
 * PriceGrid; this class checks the rest).
 *
 * Plain PHP so it can be tested without WordPress. Nothing is saved unless
 * every part is valid.
 *
 * @package Pazhamei
 */

namespace Pazhamei\Domain;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Validation of the Plans screen fields.
 */
final class PlanSettingsInput {

	/** Longest plan name. */
	public const NAME_MAX = 60;

	/** Longest short text. */
	public const SUMMARY_MAX = 140;

	/** Most days ahead a start date can be set (Settings `start_max_days`). */
	public const START_MAX = 90;

	/**
	 * Check the fields.
	 *
	 * @param array<string, mixed> $in Fields: name[CODE], summary[CODE], max_lunches, start_max_days.
	 * @return array{errors: array<string, string>, texts: array<string, array{name: string, summary: string}>, max_lunches: int, start_max_days: int}
	 */
	public static function check( array $in ): array {
		$errors = array();
		$texts  = array();
		$names  = (array) ( $in['name'] ?? array() );
		$sums   = (array) ( $in['summary'] ?? array() );
		foreach ( PriceGrid::PLANS as $code ) {
			$name    = self::clean( (string) ( $names[ $code ] ?? '' ) );
			$summary = self::clean( (string) ( $sums[ $code ] ?? '' ) );
			if ( '' === $name || mb_strlen( $name ) > self::NAME_MAX ) {
				$errors[ 'name.' . $code ] = 'The plan name is needed (up to ' . self::NAME_MAX . ' characters).';
			}
			if ( '' === $summary || mb_strlen( $summary ) > self::SUMMARY_MAX ) {
				$errors[ 'summary.' . $code ] = 'The short text is needed (up to ' . self::SUMMARY_MAX . ' characters).';
			}
			$texts[ $code ] = array( 'name' => $name, 'summary' => $summary );
		}

		$max = self::whole( $in['max_lunches'] ?? null );
		if ( null === $max || $max < 1 || $max > Plans::MAX_QUANTITY ) {
			$errors['max_lunches'] = 'Lunches per order must be a whole number from 1 to ' . Plans::MAX_QUANTITY . '.';
		}
		$days = self::whole( $in['start_max_days'] ?? null );
		if ( null === $days || $days < 1 || $days > self::START_MAX ) {
			$errors['start_max_days'] = 'The latest start date must be a whole number of days from 1 to ' . self::START_MAX . '.';
		}

		return array(
			'errors'         => $errors,
			'texts'          => $texts,
			'max_lunches'    => (int) $max,
			'start_max_days' => (int) $days,
		);
	}

	/**
	 * Tidy a text: tags removed, spaces collapsed.
	 *
	 * @param string $text Typed text.
	 */
	private static function clean( string $text ): string {
		return trim( (string) preg_replace( '/\s+/u', ' ', strip_tags( $text ) ) );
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
