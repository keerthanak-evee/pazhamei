<?php
/**
 * Tests for the admin's cutoff override and what it does to a locked day's kitchen order.
 *
 * @package Pazhamei
 */

namespace Pazhamei\Tests;

use Pazhamei\Domain\AdminAction;
use Pazhamei\Domain\DayStatus;
use Pazhamei\Domain\RuleViolation;
use Pazhamei\Services\DashboardView;
use Pazhamei\Tests\Fakes\TestKit;
use PHPUnit\Framework\TestCase;

/**
 * Override with a reason, logged; the locked day's daily order is cancelled and stays cancelled.
 */
final class AdminOverrideTest extends TestCase {

	/**
	 * A 6-day pack from Mon 30 Nov, locked at Sunday 20:00 (so Monday has a daily order).
	 */
	private function locked_monday(): TestKit {
		$kit = new TestKit( '2026-11-27 10:00:00' );
		$kit->buy( 7, 'D6', 'VEG', '2026-11-30' );
		$kit->at( '2026-11-29 20:01:00' );
		$kit->engine->lock_job()->run( $kit->admin() );
		return $kit;
	}

	private function log_for( TestKit $kit, int $entity_id, string $action ): array {
		return array_values( array_filter( $kit->engine->stores->change_log->for_entity( 'schedule', $entity_id ), static fn( $e ) => $e['action'] === $action ) );
	}

	public function test_customer_cannot_skip_a_locked_day(): void {
		$kit = $this->locked_monday();
		$this->expectException( RuleViolation::class );
		$kit->engine->skips()->skip( 7, '2026-11-30', $kit->customer( 7 ) );
	}

	public function test_a_customer_cannot_use_the_admin_override(): void {
		$kit = $this->locked_monday();
		try {
			$kit->engine->skips()->skip( 7, '2026-11-30', $kit->customer( 7 ), AdminAction::override_cutoff( 'Sneaky' ) );
			$this->fail( 'A customer must not be able to override the cutoff' );
		} catch ( RuleViolation $e ) {
			$this->assertSame( 'not_allowed', $e->rule() );
		}
	}

	public function test_override_without_a_reason_is_refused(): void {
		try {
			AdminAction::override_cutoff( '   ' );
			$this->fail( 'An override needs a reason' );
		} catch ( RuleViolation $e ) {
			$this->assertSame( 'reason_required', $e->rule() );
		}
	}

	public function test_override_skips_the_locked_day_logs_the_admin_and_reason_and_cancels_the_kitchen_order(): void {
		$kit   = $this->locked_monday();
		$admin = $kit->admin();
		$day   = $kit->engine->stores->schedule->find_by_date( 7, '2026-11-30' );
		$this->assertSame( DayStatus::LOCKED, $day->status );
		$this->assertNotNull( $kit->engine->stores->daily_orders->find_by_day( $day->id ) );

		$kit->engine->skips()->skip( 7, '2026-11-30', $admin, AdminAction::override_cutoff( 'Customer phoned at 9 pm' ) );

		$this->assertSame( DayStatus::SKIPPED, $kit->engine->stores->schedule->find( $day->id )->status );
		$this->assertSame( 'cancelled', $kit->engine->stores->daily_orders->find_by_day( $day->id )['status'] );

		$skipped = $this->log_for( $kit, $day->id, 'skipped' )[0];
		$this->assertSame( $admin->id, (int) $skipped['actor_id'] );
		$this->assertSame( 'admin', $skipped['actor_role'] );
		$this->assertStringContainsString( 'Customer phoned at 9 pm', $skipped['reason'] );
		$this->assertStringContainsString( 'cutoff override', $skipped['reason'] );

		$cancelled = $this->log_for( $kit, $day->id, 'daily_order_cancelled' );
		$this->assertCount( 1, $cancelled, 'The kitchen order cancellation is logged' );
		$this->assertSame( $admin->id, (int) $cancelled[0]['actor_id'] );
	}

	public function test_the_meal_goes_back_to_the_pack_and_the_lock_job_does_not_recreate_the_order(): void {
		$kit = $this->locked_monday();
		$day = $kit->engine->stores->schedule->find_by_date( 7, '2026-11-30' );
		$kit->engine->skips()->skip( 7, '2026-11-30', $kit->admin(), AdminAction::override_cutoff( 'Phone call' ) );

		$this->assertSame( 'Mon 7 Dec 2026', DashboardView::build( $kit->engine, 7 )['current']['end'], 'Sat 5 Dec moves to Mon 7 Dec: one service day (Sunday is off)' );

		// The lock job runs again (same night, and the next night): the cancelled order must stay as it is.
		$kit->engine->lock_job()->run( $kit->admin() );
		$kit->at( '2026-11-30 20:01:00' );
		$kit->engine->lock_job()->run( $kit->admin() );
		$orders = $kit->engine->stores->daily_orders->for_date( '2026-11-30' );
		$this->assertCount( 1, $orders );
		$this->assertSame( 'cancelled', $orders[0]['status'] );
		$this->assertSame( DayStatus::SKIPPED, $kit->engine->stores->schedule->find( $day->id )->status );
	}

	public function test_an_unlocked_day_needs_no_override_and_logs_the_reason(): void {
		$kit = new TestKit( '2026-11-27 10:00:00' );
		$kit->buy( 7, 'D6', 'VEG', '2026-11-30' );
		$day = $kit->engine->stores->schedule->find_by_date( 7, '2026-12-01' );

		$kit->engine->skips()->skip( 7, '2026-12-01', $kit->admin(), AdminAction::on_behalf( 'WhatsApp request' ) );

		$entry = $this->log_for( $kit, $day->id, 'skipped' )[0];
		$this->assertSame( 'admin', $entry['actor_role'] );
		$this->assertStringContainsString( 'WhatsApp request', $entry['reason'] );
		$this->assertStringNotContainsString( 'cutoff override', $entry['reason'] );
		$this->assertSame( array(), $this->log_for( $kit, $day->id, 'daily_order_cancelled' ) );
	}

	public function test_a_locked_skip_cannot_be_undone_even_by_the_admin(): void {
		$kit = $this->locked_monday();
		$kit->engine->skips()->skip( 7, '2026-11-30', $kit->admin(), AdminAction::override_cutoff( 'Phone call' ) );

		$this->expectException( RuleViolation::class );
		$kit->engine->skips()->undo( 7, '2026-11-30', $kit->admin(), AdminAction::override_cutoff( 'Changed mind' ) );
	}

	public function test_holiday_on_a_locked_day_cancels_and_logs_the_kitchen_order_and_it_stays_cancelled(): void {
		$kit = $this->locked_monday();
		$day = $kit->engine->stores->schedule->find_by_date( 7, '2026-11-30' );
		$this->assertNotNull( $kit->engine->stores->daily_orders->find_by_day( $day->id ) );

		$kit->engine->holidays()->add( '2026-11-30', 'Rain', $kit->admin(), true );

		$this->assertSame( DayStatus::HOLIDAY_CANCELLED, $kit->engine->stores->schedule->find( $day->id )->status );
		$this->assertSame( 'cancelled', $kit->engine->stores->daily_orders->find_by_day( $day->id )['status'] );
		$cancelled = $this->log_for( $kit, $day->id, 'daily_order_cancelled' );
		$this->assertCount( 1, $cancelled );
		$this->assertSame( $kit->admin()->id, (int) $cancelled[0]['actor_id'] );

		$kit->engine->lock_job()->run( $kit->admin() );
		$kit->engine->lock_job()->run( $kit->admin() );
		$orders = $kit->engine->stores->daily_orders->for_date( '2026-11-30' );
		$this->assertCount( 1, $orders, 'Re-running the lock job must not create a second order' );
		$this->assertSame( 'cancelled', $orders[0]['status'] );
	}

	public function test_a_holiday_on_a_locked_date_needs_confirmation(): void {
		$kit = $this->locked_monday();

		try {
			$kit->engine->holidays()->add( '2026-11-30', 'Rain', $kit->admin() );
			$this->fail( 'A locked date must be confirmed' );
		} catch ( RuleViolation $e ) {
			$this->assertSame( 'confirm_locked', $e->rule() );
		}
		$this->assertFalse( $kit->engine->calendar()->is_holiday( '2026-11-30' ), 'Nothing was saved' );
		$day = $kit->engine->stores->schedule->find_by_date( 7, '2026-11-30' );
		$this->assertSame( DayStatus::LOCKED, $day->status );
		$this->assertNotSame( 'cancelled', $kit->engine->stores->daily_orders->find_by_day( $day->id )['status'] );
	}
}
