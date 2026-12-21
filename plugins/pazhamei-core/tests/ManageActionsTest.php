<?php
/**
 * Tests for the admin portal (/manage): who may open it, the reason every
 * action needs, the alert rules, and each action on a customer's pack.
 *
 * Pack: 6-day Veg from Monday 30 Nov 2026 for customer 7 (ends Sat 5 Dec).
 *
 * @package Pazhamei
 */

namespace Pazhamei\Tests;

use Pazhamei\Access\Portals;
use Pazhamei\Domain\ManageAlerts;
use Pazhamei\Domain\ManageReason;
use Pazhamei\Domain\PackStatus;
use Pazhamei\Domain\RuleViolation;
use Pazhamei\Install\Roles;
use Pazhamei\Services\ManageActions;
use Pazhamei\Tests\Fakes\TestKit;
use PHPUnit\Framework\TestCase;

/**
 * Admin portal rules.
 */
final class ManageActionsTest extends TestCase {

	private TestKit $kit;

	protected function setUp(): void {
		$this->kit = new TestKit( '2026-11-27 10:00:00' );
		$this->kit->buy( 7, 'D6' );
	}

	/** Run one action as the admin. */
	private function run_op( string $op, array $in, int $customer = 7, bool $need_reason = true ): string {
		return ManageActions::run( $this->kit->engine, $op, $customer, $in, $this->kit->admin(), $need_reason );
	}

	/* ---------- Access: visitor, customer, kitchen, pz_admin, administrator ---------- */

	public function test_only_pz_admin_and_administrator_open_the_admin_portal(): void {
		$this->assertFalse( Portals::can_open( Portals::ADMIN, array() ), 'visitor' );
		$this->assertFalse( Portals::can_open( Portals::ADMIN, array( 'customer' ) ) );
		$this->assertFalse( Portals::can_open( Portals::ADMIN, array( 'pz_kitchen' ) ) );
		$this->assertTrue( Portals::can_open( Portals::ADMIN, array( 'pz_admin' ) ) );
		$this->assertTrue( Portals::can_open( Portals::ADMIN, array( 'administrator' ) ) );
	}

	public function test_manage_capabilities_belong_to_admins_only(): void {
		foreach ( array( 'pz_manage_subscriptions', 'pz_manage_customers' ) as $cap ) {
			$this->assertContains( $cap, Roles::all_caps() );
			$this->assertNotContains( $cap, Roles::KITCHEN_CAPS );
			$this->assertNotContains( $cap, Roles::CUSTOMER_CAPS );
		}
	}

	/* ---------- Reason ---------- */

	public function test_a_reason_is_tidied_and_an_empty_one_is_refused(): void {
		$this->assertSame( 'Phone call', ManageReason::need( "  Phone \n call " ) );
		$this->expectException( RuleViolation::class );
		ManageReason::need( '  ' );
	}

	public function test_every_action_needs_a_reason(): void {
		foreach ( array( 'skip', 'undo', 'pause', 'resume', 'credit', 'extend', 'meal_type', 'cancel', 'allow_trial' ) as $op ) {
			try {
				$this->run_op( $op, array( 'date' => '2026-12-01', 'pack_id' => 1, 'days' => 1 ) );
				$this->fail( "{$op} ran without a reason" );
			} catch ( RuleViolation $refused ) {
				$this->assertSame( 'reason_required', $refused->rule(), $op );
			}
		}
		$this->assertSame( PackStatus::ACTIVE, $this->kit->pack( 1 )->status );
	}

	public function test_an_unknown_action_is_refused(): void {
		$this->expectException( RuleViolation::class );
		$this->run_op( 'delete_everything', array( 'reason' => 'because' ) );
	}

	/* ---------- Actions ---------- */

	public function test_skip_and_undo_a_day_log_the_reason(): void {
		$this->run_op( 'skip', array( 'date' => '2026-12-01', 'reason' => 'Customer asked' ) );
		$this->assertArrayNotHasKey( '2026-12-01', array_filter( $this->kit->calendar( 7 ), static fn( $s ) => 'scheduled' === $s ) );
		$this->assertSame( '2026-12-07', $this->kit->pack( 1 )->end_date );

		$this->run_op( 'undo', array( 'date' => '2026-12-01', 'reason' => 'Changed mind' ) );
		$this->assertSame( '2026-12-05', $this->kit->pack( 1 )->end_date );
	}

	public function test_skipping_a_locked_day_overrides_the_cutoff_with_a_reason(): void {
		$kit = $this->kit->at( '2026-11-29 20:01:00' );
		$kit->engine->lock_job()->run( \Pazhamei\Domain\Actor::system() );
		$message = ManageActions::run( $kit->engine, 'skip', 7, array( 'date' => '2026-11-30', 'reason' => 'Rider cannot reach' ), $kit->admin() );
		$this->assertStringContainsString( 'cutoff override', $message );
	}

	public function test_pause_dated_and_resume(): void {
		$this->run_op( 'pause', array( 'start_date' => '2026-12-01', 'end_date' => '2026-12-02', 'reason' => 'Travelling' ) );
		$this->assertSame( '2026-12-08', $this->kit->pack( 1 )->end_date );
		$this->run_op( 'resume', array( 'reason' => 'Back early' ) );
		$this->assertNotSame( PackStatus::PAUSED, $this->kit->pack( 1 )->status );
	}

	public function test_credit_adds_one_meal(): void {
		$this->run_op( 'credit', array( 'pack_id' => 1, 'reason' => 'Failed delivery handled offline' ) );
		$this->assertSame( 7, $this->kit->pack( 1 )->total_meals );
	}

	public function test_extend_adds_days_and_moves_the_end_date_through_reflow(): void {
		$this->run_op( 'extend', array( 'pack_id' => 1, 'days' => 3, 'reason' => 'Goodwill' ) );
		$pack = $this->kit->pack( 1 );
		$this->assertSame( 9, $pack->total_meals );
		$this->assertSame( '2026-12-09', $pack->end_date ); // Mon 7, Tue 8, Wed 9 after Sat 5 (Sunday off).
		$this->assertCount( 9, $this->kit->meals( 7 ) );
	}

	public function test_extend_refuses_a_bad_number_of_days(): void {
		foreach ( array( 0, 31 ) as $days ) {
			try {
				$this->run_op( 'extend', array( 'pack_id' => 1, 'days' => $days, 'reason' => 'Goodwill' ) );
				$this->fail( 'accepted ' . $days );
			} catch ( RuleViolation $refused ) {
				$this->assertSame( 'bad_extend', $refused->rule() );
			}
		}
		$this->assertSame( 6, $this->kit->pack( 1 )->total_meals );
	}

	public function test_change_meal_type_and_cancel(): void {
		$this->run_op( 'meal_type', array( 'pack_id' => 1, 'meal_type' => 'NONVEG', 'reason' => 'Customer asked' ) );
		$this->assertSame( 'NONVEG', $this->kit->pack( 1 )->meal_type );
		$this->run_op( 'cancel', array( 'pack_id' => 1, 'reason' => 'Customer left' ) );
		$this->assertSame( PackStatus::CANCELLED, $this->kit->pack( 1 )->status );
	}

	public function test_a_pack_of_another_customer_is_never_touched(): void {
		$this->kit->buy( 8, 'D6' );
		foreach ( array( 'credit', 'extend', 'meal_type', 'cancel' ) as $op ) {
			try {
				$this->run_op( $op, array( 'pack_id' => 2, 'days' => 1, 'meal_type' => 'VEG', 'reason' => 'Trying' ), 7 );
				$this->fail( "{$op} touched another customer's pack" );
			} catch ( RuleViolation $refused ) {
				$this->assertSame( 'not_found', $refused->rule(), $op );
			}
		}
		$this->assertSame( 6, $this->kit->pack( 2 )->total_meals );
		$this->assertSame( PackStatus::ACTIVE, $this->kit->pack( 2 )->status );
	}

	public function test_the_old_admin_screen_can_still_run_without_a_reason(): void {
		$this->run_op( 'credit', array( 'pack_id' => 1, 'reason' => '' ), 7, false );
		$this->assertSame( 7, $this->kit->pack( 1 )->total_meals );
	}

	/* ---------- Dashboard alerts ---------- */

	public function test_no_alerts_when_everything_is_fine(): void {
		$this->assertSame( array(), ManageAlerts::build( array() ) );
	}

	public function test_alerts_are_listed_most_serious_first(): void {
		$alerts = ManageAlerts::build(
			array(
				'failed'        => 1,
				'pending_late'  => 2,
				'unconfirmed'   => 3,
				'jobs_failed'   => array( 'Lock (20:00)' ),
				'emails_failed' => 1,
			)
		);
		$this->assertSame( array( 'jobs', 'failed', 'pending', 'unconfirmed', 'emails' ), array_column( $alerts, 'key' ) );
		$this->assertSame( '1 customer not delivered today', $alerts[1]['text'] );
		$this->assertSame( '2 customers still pending after 6 pm', $alerts[2]['text'] );
	}
}
