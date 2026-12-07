<?php
/**
 * Tests for Scheduler::first_run(): daily jobs at an IST clock time,
 * stored as UTC timestamps.
 *
 * @package Pazhamei
 */

namespace Pazhamei\Tests;

use DateTimeImmutable;
use DateTimeZone;
use InvalidArgumentException;
use Pazhamei\Cron\Scheduler;
use PHPUnit\Framework\TestCase;

/**
 * Job first-run times.
 */
final class SchedulerTest extends TestCase {

	private DateTimeZone $ist;

	protected function setUp(): void {
		$this->ist = new DateTimeZone( 'Asia/Kolkata' );
	}

	private function utc( int $timestamp ): string {
		return ( new DateTimeImmutable( '@' . $timestamp ) )->setTimezone( new DateTimeZone( 'UTC' ) )->format( 'Y-m-d H:i' );
	}

	public function test_2000_ist_is_1430_utc(): void {
		$now = new DateTimeImmutable( '2026-11-27 10:00:00', $this->ist );
		$this->assertSame( '2026-11-27 14:30', $this->utc( Scheduler::first_run( '20:00', $now, $this->ist ) ) );
	}

	public function test_already_past_today_rolls_to_tomorrow(): void {
		$now = new DateTimeImmutable( '2026-11-27 20:00:00', $this->ist );
		$this->assertSame( '2026-11-28 14:30', $this->utc( Scheduler::first_run( '20:00', $now, $this->ist ) ) );
	}

	public function test_other_jobs(): void {
		$now = new DateTimeImmutable( '2026-11-27 10:00:00', $this->ist );
		$this->assertSame( '2026-11-27 18:00', $this->utc( Scheduler::first_run( '23:30', $now, $this->ist ) ) );
		$this->assertSame( '2026-11-27 18:40', $this->utc( Scheduler::first_run( '00:10', $now, $this->ist ) ), '00:10 IST on 28 Nov is 18:40 UTC on 27 Nov' );
	}

	public function test_a_utc_now_is_read_in_ist(): void {
		// 15:00 UTC is 20:30 IST: today's 20:00 has passed.
		$now = new DateTimeImmutable( '2026-11-27 15:00:00', new DateTimeZone( 'UTC' ) );
		$this->assertSame( '2026-11-28 14:30', $this->utc( Scheduler::first_run( '20:00', $now, $this->ist ) ) );
	}

	public function test_cron_lines_for_every_job_are_utc(): void {
		$now      = new DateTimeImmutable( '2026-12-08 10:00:00', $this->ist );
		$expected = array(
			'20:00' => '30 14 * * *', // Lock.
			'20:05' => '35 14 * * *', // Kitchen summary.
			'23:30' => '0 18 * * *',  // Close day.
			'00:10' => '40 18 * * *', // Pack status: 18:40 UTC the evening before.
			'18:00' => '30 12 * * *', // Evening reminders.
			'09:00' => '30 3 * * *',  // Morning reminders.
		);
		foreach ( $expected as $ist => $cron ) {
			$this->assertSame( $cron, Scheduler::cron_expression( $ist, $now, $this->ist ), "IST {$ist}" );
		}
	}

	public function test_cron_line_does_not_depend_on_when_it_is_built(): void {
		$line = Scheduler::cron_expression( '20:00', new DateTimeImmutable( '2026-12-08 10:00:00', $this->ist ), $this->ist );
		$this->assertSame( $line, Scheduler::cron_expression( '20:00', new DateTimeImmutable( '2026-12-08 22:00:00', $this->ist ), $this->ist ) );
	}

	/**
	 * The Phase 2 drift bug: a run 25 minutes late must not move tomorrow's run.
	 * Uses Action Scheduler's own cron parser (bundled with WooCommerce), the
	 * same call its CronSchedule makes after each run.
	 */
	public function test_a_late_run_does_not_drift(): void {
		$lib = dirname( __DIR__, 2 ) . '/woocommerce/packages/action-scheduler/lib/cron-expression/';
		if ( ! is_dir( $lib ) ) {
			$this->markTestSkipped( 'WooCommerce (Action Scheduler) is not installed next to this plugin.' );
		}
		foreach ( array( 'FieldInterface', 'AbstractField', 'DayOfMonthField', 'DayOfWeekField', 'HoursField', 'MinutesField', 'MonthField', 'YearField', 'FieldFactory' ) as $part ) {
			require_once $lib . 'CronExpression_' . $part . '.php';
		}
		require_once $lib . 'CronExpression.php';

		$line = Scheduler::cron_expression( '20:00', new DateTimeImmutable( '2026-12-08 10:00:00', $this->ist ), $this->ist );
		$cron = \CronExpression::factory( $line );

		// The 8 Dec lock ran late, at 20:25 IST (14:55 UTC). Action Scheduler asks for the next run after "now".
		$late_run = new \DateTime( '2026-12-08 14:55:31', new DateTimeZone( 'UTC' ) );
		$next     = $cron->getNextRunDate( $late_run, 0, false );

		$this->assertSame( '2026-12-09 20:00', $next->setTimezone( $this->ist )->format( 'Y-m-d H:i' ) );
	}

	public function test_saturday_drafts_job_is_saturday_0430_utc(): void {
		$tuesday = new DateTimeImmutable( '2026-12-08 10:00:00', $this->ist );
		$this->assertSame( '2026-12-12 04:30', $this->utc( Scheduler::first_weekly_run( 6, '10:00', $tuesday, $this->ist ) ) );
		$this->assertSame( '30 4 * * 6', Scheduler::weekly_cron_expression( 6, '10:00', $tuesday, $this->ist ) );
	}

	public function test_weekly_job_already_past_this_week_moves_a_week_on(): void {
		$saturday_noon = new DateTimeImmutable( '2026-12-12 12:00:00', $this->ist );
		$this->assertSame( '2026-12-19 04:30', $this->utc( Scheduler::first_weekly_run( 6, '10:00', $saturday_noon, $this->ist ) ) );
		$saturday_early = new DateTimeImmutable( '2026-12-12 09:00:00', $this->ist );
		$this->assertSame( '2026-12-12 04:30', $this->utc( Scheduler::first_weekly_run( 6, '10:00', $saturday_early, $this->ist ) ), 'Later the same day' );
	}

	public function test_weekly_cron_weekday_follows_utc(): void {
		// Monday 02:00 IST is Sunday 20:30 UTC: the cron weekday must be Sunday (0).
		$now = new DateTimeImmutable( '2026-12-08 10:00:00', $this->ist );
		$this->assertSame( '30 20 * * 0', Scheduler::weekly_cron_expression( 1, '02:00', $now, $this->ist ) );
	}

	public function test_bad_time_is_refused(): void {
		$this->expectException( InvalidArgumentException::class );
		Scheduler::first_run( '8 pm', new DateTimeImmutable( 'now', $this->ist ), $this->ist );
	}
}
