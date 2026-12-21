<?php
/**
 * Tests for the UAT test-data plan (wp pz uat-data): the environment guard and
 * the day arithmetic. Nothing here touches a database.
 *
 * @package Pazhamei
 */

namespace Pazhamei\Tests;

use Pazhamei\Domain\Calendar;
use Pazhamei\Domain\UatPlan;
use Pazhamei\Environment;
use PHPUnit\Framework\TestCase;

/**
 * UAT plan rules.
 */
final class UatPlanTest extends TestCase {

	public function test_the_command_runs_only_on_local_and_staging(): void {
		$this->assertTrue( Environment::allows_uat_data( 'local' ) );
		$this->assertTrue( Environment::allows_uat_data( 'staging' ) );
		$this->assertFalse( Environment::allows_uat_data( 'production' ) );
		$this->assertFalse( Environment::allows_uat_data( 'development' ) );
		$this->assertFalse( Environment::allows_uat_data( '' ) );
	}

	public function test_days_before_and_after_a_tuesday_skip_sundays(): void {
		$d = UatPlan::days( new Calendar(), '2026-12-22' ); // Tuesday.
		$this->assertSame( '2026-12-21', $d['prev'][1] ); // Monday.
		$this->assertSame( '2026-12-19', $d['prev'][2] ); // Saturday (Sunday skipped).
		$this->assertSame( '2026-12-18', $d['prev'][3] );
		$this->assertSame( UatPlan::BACK, count( $d['prev'] ) );
		$this->assertSame( '2026-12-23', $d['next'][1] );
		$this->assertSame( '2026-12-26', $d['next'][4] );
		$this->assertSame( '2026-12-28', $d['next'][5] ); // Saturday, then Monday.
		foreach ( array_merge( $d['prev'], $d['next'] ) as $day ) {
			$this->assertNotSame( 7, (int) gmdate( 'N', strtotime( $day . ' 00:00:00 UTC' ) ), $day . ' is a Sunday' );
		}
	}

	public function test_a_holiday_is_skipped_too(): void {
		$d = UatPlan::days( new Calendar( array( '2026-12-21' ) ), '2026-12-22' );
		$this->assertSame( '2026-12-19', $d['prev'][1] );
	}

	public function test_today_on_a_sunday_still_works(): void {
		$d = UatPlan::days( new Calendar(), '2026-12-27' ); // Sunday.
		$this->assertSame( '2026-12-26', $d['prev'][1] );
		$this->assertSame( '2026-12-28', $d['next'][1] );
	}

	public function test_the_fake_pincodes_and_kept_logins(): void {
		foreach ( UatPlan::AREAS as list( $pin ) ) {
			$this->assertTrue( UatPlan::is_uat_pincode( $pin ), $pin );
		}
		$this->assertFalse( UatPlan::is_uat_pincode( '600116' ) );
		$this->assertFalse( UatPlan::is_uat_pincode( '601000' ) );
		$this->assertTrue( UatPlan::is_kept_login( 'uat_customer' ) );
		$this->assertTrue( UatPlan::is_kept_login( 'uat_kitchen' ) );
		$this->assertTrue( UatPlan::is_kept_login( 'uat_admin' ) );
		$this->assertFalse( UatPlan::is_kept_login( 'uat_meera' ) );
		$this->assertFalse( UatPlan::is_kept_login( 'administrator' ) );
	}
}
