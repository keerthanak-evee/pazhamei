<?php
/**
 * ExportLimit: the rate limit shared by every CSV export in /manage.
 *
 * Each admin may export at most 5 times an hour, across all export buttons,
 * so a stolen session cannot pull the data out in a loop.
 *
 * @package Pazhamei
 */

namespace Pazhamei\Services;

use Pazhamei\Clock;
use Pazhamei\Domain\RuleViolation;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Hourly export allowance.
 */
final class ExportLimit {

	/** Exports allowed per admin per hour. */
	public const PER_HOUR = 5;

	/**
	 * Count one export, or refuse when the admin has used the hour's allowance.
	 *
	 * @param int $user_id The admin.
	 * @throws RuleViolation When over the limit.
	 */
	public static function take( int $user_id ): void {
		$limiter = new RateLimiter( new TransientStore(), self::PER_HOUR, 3600 );
		if ( ! $limiter->attempt( 'pz_rl_export_' . $user_id, Clock::now()->getTimestamp() ) ) {
			throw new RuleViolation( 'rate_limited', 'You have exported a lot in the last hour. Please try again later.' );
		}
	}
}
