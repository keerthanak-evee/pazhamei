<?php
/**
 * JobStatus: when each scheduled job last ran, for Pazhamei → Settings.
 *
 * Every job is run through run(), which records the time (IST), whether it
 * worked and the error if not. The Settings screen shows these and a red
 * warning if the lock job has not run in the last 24 hours (the kitchen would
 * have no orders), so the owner can press "Run lock now".
 *
 * is_stale() is plain PHP and unit-tested.
 *
 * @package Pazhamei
 */

namespace Pazhamei\Cron;

use DateTimeImmutable;
use DateTimeZone;
use Throwable;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Last-run records.
 */
final class JobStatus {

	/** Option holding hook => array( at, ok, note ). */
	public const OPTION = 'pz_job_runs';

	/** The lock job is stale after this many hours. */
	public const STALE_HOURS = 24;

	/**
	 * Run a job and record how it went. Errors are recorded and thrown again.
	 *
	 * @param string   $hook Job hook name.
	 * @param callable $job  The job.
	 * @throws Throwable When the job fails.
	 */
	public static function run( string $hook, callable $job ): void {
		try {
			$job();
			self::record( $hook, true, '' );
		} catch ( Throwable $error ) {
			self::record( $hook, false, $error->getMessage() );
			throw $error;
		}
	}

	/**
	 * Remember a run.
	 *
	 * @param string $hook Job hook name.
	 * @param bool   $ok   Did it work.
	 * @param string $note Error message, if any.
	 */
	public static function record( string $hook, bool $ok, string $note ): void {
		$all          = self::all();
		$all[ $hook ] = array(
			'at'   => ( new DateTimeImmutable( 'now', wp_timezone() ) )->format( 'Y-m-d H:i:s' ), // Real time, not the test clock.
			'ok'   => $ok,
			'note' => substr( $note, 0, 200 ),
		);
		update_option( self::OPTION, $all, false );
	}

	/**
	 * All recorded runs.
	 *
	 * @return array<string, array{at: string, ok: bool, note: string}>
	 */
	public static function all(): array {
		$saved = get_option( self::OPTION, array() );
		return is_array( $saved ) ? $saved : array();
	}

	/**
	 * Has a job not run for too long?
	 *
	 * @param string|null       $last_run 'Y-m-d H:i:s' (IST) of its last run, or null if it never ran.
	 * @param DateTimeImmutable $now      Now.
	 * @param int               $hours    How many hours count as too long.
	 */
	public static function is_stale( ?string $last_run, DateTimeImmutable $now, int $hours = self::STALE_HOURS ): bool {
		if ( null === $last_run || '' === $last_run ) {
			return true;
		}
		$last = DateTimeImmutable::createFromFormat( 'Y-m-d H:i:s', $last_run, new DateTimeZone( $now->getTimezone()->getName() ) );
		if ( false === $last ) {
			return true;
		}
		return ( $now->getTimestamp() - $last->getTimestamp() ) > $hours * 3600;
	}
}
