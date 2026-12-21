<?php
/**
 * ManageReason: the reason an admin must give for every change in /manage.
 *
 * Every action in the admin portal asks "why?", and the answer goes in the
 * audit log (wp_pz_change_log) next to who did it and the old and new values.
 * This class cleans the text up and refuses an empty one.
 *
 * @package Pazhamei
 */

namespace Pazhamei\Domain;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Checks the reason text of an admin action.
 */
final class ManageReason {

	/** Shortest reason accepted. */
	public const MIN = 3;

	/** Longest reason kept (the audit log column is 255 characters). */
	public const MAX = 255;

	/**
	 * Return the reason, tidied, or refuse when it is missing or too short.
	 *
	 * @param string $reason What the admin typed.
	 * @throws RuleViolation When there is no real reason.
	 */
	public static function need( string $reason ): string {
		$clean = trim( (string) preg_replace( '/\s+/u', ' ', $reason ) );
		if ( mb_strlen( $clean ) < self::MIN ) {
			throw new RuleViolation( 'reason_required', 'Please give a short reason (at least 3 characters). It is saved in the change log.' );
		}
		return mb_substr( $clean, 0, self::MAX );
	}
}
