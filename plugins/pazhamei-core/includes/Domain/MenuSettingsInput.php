<?php
/**
 * MenuSettingsInput: checks the menu settings typed in /manage (Menus, Rotation):
 * how many weeks the menu rotates over, which date starts week 1, and the
 * Serving sizes text. (The Menu PDF is checked where the file is known.)
 *
 * Plain PHP so it can be tested without WordPress.
 *
 * @package Pazhamei
 */

namespace Pazhamei\Domain;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Validation of the menu settings.
 */
final class MenuSettingsInput {

	/** Longest Serving sizes text. */
	public const SERVING_MAX = 600;

	/**
	 * Check the fields.
	 *
	 * @param array<string, mixed> $in weeks, anchor, serving_sizes.
	 * @return array{errors: array<string, string>, weeks: int, anchor: string, serving_sizes: string}
	 */
	public static function check( array $in ): array {
		$errors = array();
		$weeks  = (string) ( $in['weeks'] ?? '' );
		if ( 1 !== preg_match( '/^\d$/', $weeks ) || (int) $weeks < MenuRotation::MIN_WEEKS || (int) $weeks > MenuRotation::MAX_WEEKS ) {
			$errors['weeks'] = 'The menu rotates over ' . MenuRotation::MIN_WEEKS . ' to ' . MenuRotation::MAX_WEEKS . ' weeks.';
		}
		$anchor = trim( (string) ( $in['anchor'] ?? '' ) );
		if ( ! Dates::is_valid( $anchor ) ) {
			$errors['anchor'] = 'Choose the date that starts week 1.';
		}
		$serving = trim( (string) preg_replace( '/[ \t]+/', ' ', strip_tags( (string) ( $in['serving_sizes'] ?? '' ) ) ) );
		if ( mb_strlen( $serving ) > self::SERVING_MAX ) {
			$errors['serving_sizes'] = 'Keep the serving sizes text under ' . self::SERVING_MAX . ' characters.';
		}
		return array(
			'errors'        => $errors,
			'weeks'         => MenuRotation::clamp_weeks( $weeks ),
			'anchor'        => $anchor,
			'serving_sizes' => $serving,
		);
	}
}
