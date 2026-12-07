<?php
/**
 * Scheduler: registers the three daily jobs with Action Scheduler.
 *
 *   pz_lock_job         at the cutoff time (20:00 IST)  LockJob
 *   pz_close_day_job    23:30 IST                       CloseDayJob
 *   pz_pack_status_job  00:10 IST                       PackStatusJob
 *
 * Each job is an Action Scheduler *cron* action: "every day at 14:30 UTC"
 * for 20:00 IST. After a run, the next one is the next 14:30 UTC, however
 * late this run was. (Phase 2 found that AS's 24-hour *interval* schedule
 * counts from the moment a job actually ran, so every late tick was added on:
 * the 20:00 lock had drifted to 20:25 in a week.) Action Scheduler reads
 * cron lines in UTC, so the IST time is converted with the site timezone's
 * offset; IST has no daylight saving, so that offset never changes.
 *
 * WordPress.com runs WP-Cron every 2.5 to 10 minutes; an external pinger
 * (cron-job.org) calls wp-cron.php every 5 minutes as well (Phase 2).
 *
 * Scheduling uses the real time, never the PZ_FAKE_NOW test clock; the jobs
 * themselves read Clock::now() when they run.
 *
 * @package Pazhamei
 */

namespace Pazhamei\Cron;

use DateTimeImmutable;
use DateTimeZone;
use InvalidArgumentException;
use Pazhamei\Domain\Actor;
use Pazhamei\Emails\Boot;
use Pazhamei\Services\Engine;
use Pazhamei\Settings;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Daily job registration.
 */
final class Scheduler {

	/** Action Scheduler group for our jobs. */
	public const GROUP = 'pazhamei';

	/** Option remembering what was scheduled, so we only re-check when it changes. */
	public const SIGNATURE_OPTION = 'pz_jobs_scheduled';

	/** Part of the signature: changing it reschedules every job on every site. */
	private const SCHEDULE_KIND = 'cron';

	public const LOCK_HOOK   = 'pz_lock_job';
	public const CLOSE_HOOK  = 'pz_close_day_job';
	public const STATUS_HOOK = 'pz_pack_status_job';

	/** Phase 6: 18:00 tomorrow's lunch reminder, 09:00 renewal reminders, 20:05 kitchen summary. */
	public const EVENING_HOOK = 'pz_reminder_evening_job';
	public const MORNING_HOOK = 'pz_reminder_morning_job';
	public const SUMMARY_HOOK = 'pz_kitchen_summary_job';

	/**
	 * Hook the jobs up. Called from Plugin::boot().
	 */
	public static function register(): void {
		// Each job is run through JobStatus, which records when it last ran (shown in Pazhamei > Settings).
		add_action( self::LOCK_HOOK, static fn() => JobStatus::run( self::LOCK_HOOK, static fn() => Engine::live()->lock_job()->run( Actor::system() ) ) );
		add_action( self::CLOSE_HOOK, static fn() => JobStatus::run( self::CLOSE_HOOK, static fn() => Engine::live()->close_day_job()->run( Actor::system() ) ) );
		add_action( self::STATUS_HOOK, static fn() => JobStatus::run( self::STATUS_HOOK, static fn() => Engine::live()->pack_status_job()->run( Actor::system() ) ) );

		add_action( self::EVENING_HOOK, static fn() => JobStatus::run( self::EVENING_HOOK, static fn() => Boot::notifications()->evening_reminders() ) );
		add_action( self::MORNING_HOOK, static fn() => JobStatus::run( self::MORNING_HOOK, static fn() => Boot::notifications()->renewal_reminders() ) );
		add_action( self::SUMMARY_HOOK, static fn() => JobStatus::run( self::SUMMARY_HOOK, static fn() => Boot::notifications()->kitchen_summary() ) );

		add_action( 'action_scheduler_init', array( self::class, 'maybe_schedule' ) );
		// A new cutoff time moves the lock job.
		add_action( 'update_option_' . Settings::OPTION, array( self::class, 'maybe_schedule' ) );
	}

	/**
	 * Daily jobs: hook => IST time.
	 *
	 * @return array<string, string>
	 */
	public static function jobs(): array {
		return array(
			self::LOCK_HOOK   => (string) Settings::get( 'cutoff_time' ),
			self::CLOSE_HOOK  => CloseDayJob::CLOSE_TIME,
			self::STATUS_HOOK => '00:10',
			self::EVENING_HOOK => '18:00',
			self::MORNING_HOOK => '09:00',
			self::SUMMARY_HOOK => '20:05',
		);
	}

	/**
	 * Schedule the jobs if they aren't, or if their times changed.
	 */
	public static function maybe_schedule(): void {
		if ( ! function_exists( 'as_has_scheduled_action' ) ) {
			return;
		}
		$signature = self::signature();
		if ( get_option( self::SIGNATURE_OPTION ) === $signature && as_has_scheduled_action( self::LOCK_HOOK, array(), self::GROUP ) ) {
			return;
		}
		self::schedule_all( true );
		update_option( self::SIGNATURE_OPTION, $signature, false );
	}

	/**
	 * What is scheduled: plugin version, schedule kind and job times.
	 * When it changes, maybe_schedule() recreates the jobs.
	 */
	public static function signature(): string {
		return PZ_VERSION . '|' . self::SCHEDULE_KIND . '|' . implode( ',', self::jobs() );
	}

	/**
	 * (Re)create every daily job.
	 *
	 * @param bool $replace Remove existing schedules first.
	 */
	public static function schedule_all( bool $replace ): void {
		$now = new DateTimeImmutable( 'now', wp_timezone() ); // Real time, not the test clock.

		foreach ( self::jobs() as $hook => $time ) {
			if ( $replace ) {
				as_unschedule_all_actions( $hook, array(), self::GROUP );
			} elseif ( as_has_scheduled_action( $hook, array(), self::GROUP ) ) {
				continue;
			}
			as_schedule_cron_action(
				self::first_run( $time, $now, wp_timezone() ),
				self::cron_expression( $time, $now, wp_timezone() ),
				$hook,
				array(),
				self::GROUP
			);
		}
	}

	/**
	 * Remove every job (plugin deactivation).
	 */
	public static function unschedule_all(): void {
		if ( ! function_exists( 'as_unschedule_all_actions' ) ) {
			return;
		}
		foreach ( array_keys( self::jobs() ) as $hook ) {
			as_unschedule_all_actions( $hook, array(), self::GROUP );
		}
		delete_option( self::SIGNATURE_OPTION );
	}

	/**
	 * Daily cron line, in UTC, for a clock time in the site timezone.
	 * '20:00' in Asia/Kolkata (UTC+5:30) gives '30 14 * * *'.
	 *
	 * @param string            $time     'HH:MM' in $timezone.
	 * @param DateTimeImmutable $now      Current time (sets which offset applies).
	 * @param DateTimeZone      $timezone Site timezone (Asia/Kolkata).
	 * @throws InvalidArgumentException For a bad time.
	 */
	public static function cron_expression( string $time, DateTimeImmutable $now, DateTimeZone $timezone ): string {
		$utc = ( new DateTimeImmutable( '@' . self::first_run( $time, $now, $timezone ) ) )->setTimezone( new DateTimeZone( 'UTC' ) );
		return (int) $utc->format( 'i' ) . ' ' . (int) $utc->format( 'G' ) . ' * * *';
	}

	/**
	 * UTC timestamp of the next time the clock shows $time in $timezone.
	 * If that time has already passed today, it is tomorrow.
	 *
	 * @param string            $time     'HH:MM'.
	 * @param DateTimeImmutable $now      Current time.
	 * @param DateTimeZone      $timezone Site timezone (Asia/Kolkata).
	 * @throws InvalidArgumentException For a bad time.
	 */
	public static function first_run( string $time, DateTimeImmutable $now, DateTimeZone $timezone ): int {
		if ( ! preg_match( '/^([01]\d|2[0-3]):([0-5]\d)$/', $time, $parts ) ) {
			throw new InvalidArgumentException( "Job time must look like 20:00, got '{$time}'." );
		}
		$local = $now->setTimezone( $timezone );
		$run   = $local->setTime( (int) $parts[1], (int) $parts[2] );
		if ( $run <= $local ) {
			$run = $run->modify( '+1 day' );
		}
		return $run->getTimestamp();
	}
}
