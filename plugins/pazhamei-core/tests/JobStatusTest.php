<?php
/**
 * Tests for JobStatus: the red warning when the lock job has not run in 24 hours.
 *
 * @package Pazhamei
 */

namespace Pazhamei\Tests;

use DateTimeImmutable;
use DateTimeZone;
use Pazhamei\Cron\JobStatus;
use PHPUnit\Framework\TestCase;

/**
 * Stale-job rule.
 */
final class JobStatusTest extends TestCase {

	private function now( string $time ): DateTimeImmutable {
		return new DateTimeImmutable( $time, new DateTimeZone( 'Asia/Kolkata' ) );
	}

	public function test_a_job_that_never_ran_is_stale(): void {
		$this->assertTrue( JobStatus::is_stale( null, $this->now( '2026-12-01 10:00:00' ) ) );
		$this->assertTrue( JobStatus::is_stale( '', $this->now( '2026-12-01 10:00:00' ) ) );
	}

	public function test_a_job_that_ran_last_night_is_fine(): void {
		// The lock job runs at 20:00; at 19:59 the next evening it last ran 23 h 59 min ago.
		$this->assertFalse( JobStatus::is_stale( '2026-11-30 20:00:05', $this->now( '2026-12-01 19:59:00' ) ) );
	}

	public function test_a_job_that_missed_a_night_is_stale(): void {
		$this->assertTrue( JobStatus::is_stale( '2026-11-30 20:00:05', $this->now( '2026-12-01 21:00:00' ) ), 'More than 24 hours ago' );
		$this->assertTrue( JobStatus::is_stale( '2026-11-29 20:00:05', $this->now( '2026-12-01 10:00:00' ) ) );
	}

	public function test_a_garbled_time_counts_as_stale(): void {
		$this->assertTrue( JobStatus::is_stale( 'yesterday', $this->now( '2026-12-01 10:00:00' ) ) );
	}
}
