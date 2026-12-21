<?php
/**
 * The kitchen Deliveries list (21 Dec 2026): one row per customer per day,
 * marking all of a customer's lunches, bulk marking, the 15-minute undo,
 * the "unconfirmed" close at 23:30, and what the admin and the customer see.
 *
 * Dates: Mon 30 Nov 2026 is the service day. The lock ran on Sun 29 Nov.
 *
 * @package Pazhamei
 */

namespace Pazhamei\Tests;

use Pazhamei\Domain\Actor;
use Pazhamei\Domain\DayStatus;
use Pazhamei\Domain\DeliveryBoard;
use Pazhamei\Domain\RuleViolation;
use Pazhamei\Emails\Notifications;
use Pazhamei\Install\Roles;
use Pazhamei\Services\DashboardView;
use Pazhamei\Tests\Fakes\FakeMailer;
use Pazhamei\Tests\Fakes\MemorySentLog;
use Pazhamei\Tests\Fakes\TestKit;
use PHPUnit\Framework\TestCase;

/**
 * Deliveries list, marking, undo and follow-up.
 */
final class KitchenDeliveriesTest extends TestCase {

	private const DAY = '2026-11-30';

	/**
	 * Customer 7 orders Veg × 2 + Non-Veg × 1; customers 8 and 9 order one lunch each.
	 * The lock has run; it is Monday noon.
	 */
	private function kit(): TestKit {
		$kit = new TestKit( '2026-11-27 10:00:00' );
		$kit->buy_order( 7, 'D6', array( 'VEG' => 2, 'NONVEG' => 1 ) );
		$kit->buy( 8, 'D6', 'VEG', self::DAY );
		$kit->buy( 9, 'D6', 'MIXED', self::DAY );
		$kit->at( '2026-11-29 20:01:00' )->engine->lock_job()->run( Actor::system() );
		return $kit->at( '2026-11-30 12:00:00' );
	}

	private function kitchen(): Actor {
		return new Actor( 55, 'kitchen', '127.0.0.1' );
	}

	/** Status of each of a customer's rows that day. */
	private function statuses( TestKit $kit, int $customer ): array {
		return array_map( static fn( $d ) => $d->status, $kit->stores->schedule->on_date( $customer, self::DAY ) );
	}

	/* ---------- The list ---------- */

	public function test_one_row_per_customer_with_the_whole_mix(): void {
		$kit   = $this->kit();
		$board = $kit->engine->kitchen()->deliveries( self::DAY );

		$this->assertCount( 3, $board['rows'], 'Customer 7 has two packs but one row' );
		$seven = array_values( array_filter( $board['rows'], static fn( $r ) => 7 === $r['customerId'] ) )[0];
		$this->assertSame( '2 × Veg, 1 × Non-Veg', $seven['mealLabel'] );
		$this->assertSame( 3, $seven['meals'] );
		$this->assertSame( DeliveryBoard::PENDING, $seven['status'] );
		$this->assertSame( array( 'total' => 3, 'done' => 0, 'remaining' => 3, 'failed' => 0, 'unconfirmed' => 0 ), $board['counts'] );
	}

	public function test_filters_by_area_and_status_and_select_all_follows_the_filter(): void {
		$orders = array(
			array( 'customer_id' => 1, 'meal_type' => 'VEG', 'quantity' => 1, 'status' => 'confirmed', 'name' => 'A', 'area' => 'Adyar, 600020', 'allergy' => false ),
			array( 'customer_id' => 2, 'meal_type' => 'VEG', 'quantity' => 1, 'status' => 'confirmed', 'name' => 'B', 'area' => 'Porur, 600116', 'allergy' => true ),
			array( 'customer_id' => 3, 'meal_type' => 'VEG', 'quantity' => 1, 'status' => 'delivered', 'name' => 'C', 'area' => 'Porur, 600116', 'allergy' => false, 'marked_at' => '2026-11-30 12:00:00', 'marked_by' => 5 ),
		);
		$board = DeliveryBoard::build( $orders, array( 5 => 'Kala' ), '2026-11-30 12:05:00' );

		$porur_pending = DeliveryBoard::filter( $board['rows'], 'Porur, 600116', 'pending' );
		$this->assertSame( array( 2 ), array_column( $porur_pending, 'customerId' ), 'Select all would tick only these' );
		$this->assertTrue( $porur_pending[0]['allergy'] );
		$this->assertSame( array( 'Adyar, 600020', 'Porur, 600116' ), $board['areas'] );
		$done = DeliveryBoard::filter( $board['rows'], '', 'delivered' )[0];
		$this->assertSame( 'Kala', $done['markedBy'] );
		$this->assertSame( '12:00 PM', $done['markedAt'] );
	}

	/* ---------- Marking ---------- */

	public function test_marking_one_customer_marks_all_their_lunches_and_records_who_and_when(): void {
		$kit = $this->kit();

		$changed = $kit->engine->deliveries()->mark_customers( self::DAY, array( 7 ), 'delivered', $this->kitchen() );

		$this->assertSame( 1, $changed );
		$this->assertSame( array( 'delivered', 'delivered' ), $this->statuses( $kit, 7 ) );
		$this->assertSame( array( 'locked' ), $this->statuses( $kit, 8 ), 'Other customers are untouched' );
		$order = $kit->stores->daily_orders->find_by_day( $kit->stores->schedule->on_date( 7, self::DAY )[0]->id );
		$this->assertSame( '2026-11-30 12:00:00', $order['marked_at'] );
		$this->assertSame( 55, $order['marked_by'] );
		$entries = array_filter( $kit->stores->change_log->for_entity( 'schedule', (int) $order['schedule_id'] ), static fn( $e ) => 'delivered' === $e['action'] );
		$this->assertSame( 55, (int) array_values( $entries )[0]['actor_id'], 'The change log names the kitchen user' );
	}

	public function test_bulk_marking_and_not_delivered(): void {
		$kit = $this->kit();

		$this->assertSame( 2, $kit->engine->deliveries()->mark_customers( self::DAY, array( 7, 8 ), 'delivered', $this->kitchen() ) );
		$this->assertSame( 1, $kit->engine->deliveries()->mark_customers( self::DAY, array( 9 ), 'failed', $this->kitchen() ) );

		$board = $kit->engine->kitchen()->deliveries( self::DAY );
		$this->assertSame( array( 'total' => 3, 'done' => 2, 'remaining' => 0, 'failed' => 1, 'unconfirmed' => 0 ), $board['counts'] );
		$this->assertSame( 0, $kit->engine->deliveries()->mark_customers( self::DAY, array( 7, 8 ), 'delivered', $this->kitchen() ), 'Already delivered: nothing changes' );
	}

	public function test_only_today_and_only_customers_with_an_order_that_day(): void {
		$kit = $this->kit();

		$this->expectException( RuleViolation::class );
		try {
			$kit->engine->deliveries()->mark_customers( '2026-12-01', array( 7 ), 'delivered', $this->kitchen() );
		} finally {
			$this->assertSame( array( 'locked', 'locked' ), $this->statuses( $kit, 7 ) );
		}
	}

	public function test_a_made_up_customer_changes_nothing(): void {
		$kit = $this->kit();

		try {
			$kit->engine->deliveries()->mark_customers( self::DAY, array( 7, 999 ), 'delivered', $this->kitchen() );
			$this->fail( 'Expected a refusal' );
		} catch ( RuleViolation $refused ) {
			$this->assertSame( 'not_found', $refused->rule() );
		}
		$this->assertSame( array( 'locked', 'locked' ), $this->statuses( $kit, 7 ), 'Nothing was marked before the refusal' );
	}

	public function test_only_delivered_or_failed_can_be_chosen(): void {
		$kit = $this->kit();
		$this->expectException( RuleViolation::class );
		$kit->engine->deliveries()->mark_customers( self::DAY, array( 7 ), 'locked', $this->kitchen() );
	}

	/* ---------- Undo ---------- */

	public function test_undo_within_15_minutes_puts_the_day_back_to_pending(): void {
		$kit = $this->kit();
		$kit->engine->deliveries()->mark_customers( self::DAY, array( 7, 8 ), 'delivered', $this->kitchen() );

		$kit->at( '2026-11-30 12:14:59' );
		$this->assertSame( 2, $kit->engine->deliveries()->undo( self::DAY, array( 7, 8 ), $this->kitchen() ) );

		$this->assertSame( array( 'locked', 'locked' ), $this->statuses( $kit, 7 ) );
		$order = $kit->stores->daily_orders->find_by_day( $kit->stores->schedule->on_date( 7, self::DAY )[0]->id );
		$this->assertSame( 'confirmed', $order['status'] );
		$this->assertEmpty( $order['marked_at'] );
		$this->assertSame( 0, $kit->pack( 1 )->consumed_meals );
	}

	public function test_undo_after_15_minutes_is_refused(): void {
		$kit = $this->kit();
		$kit->engine->deliveries()->mark_customers( self::DAY, array( 9 ), 'failed', $this->kitchen() );

		$kit->at( '2026-11-30 12:15:01' );
		try {
			$kit->engine->deliveries()->undo( self::DAY, array( 9 ), $this->kitchen() );
			$this->fail( 'Expected a refusal' );
		} catch ( RuleViolation $refused ) {
			$this->assertSame( 'undo_expired', $refused->rule() );
		}
		$this->assertSame( array( 'failed' ), $this->statuses( $kit, 9 ) );
		$board = $kit->engine->kitchen()->deliveries( self::DAY );
		$this->assertFalse( array_values( array_filter( $board['rows'], static fn( $r ) => 9 === $r['customerId'] ) )[0]['canUndo'], 'The Undo button is gone too' );
	}

	/* ---------- The 23:30 close: unconfirmed ---------- */

	public function test_unmarked_lunches_close_as_unconfirmed_and_still_count_as_served(): void {
		$kit = $this->kit();
		$kit->engine->deliveries()->mark_customers( self::DAY, array( 7 ), 'delivered', $this->kitchen() );
		$end_before = $kit->pack( 3 )->end_date; // Customer 8's pack.

		$result = $kit->at( '2026-11-30 23:31:00' )->engine->close_day_job()->run( Actor::system() );

		$this->assertSame( 2, $result['closed'], 'Customers 8 and 9' );
		$this->assertSame( array( 'delivered', 'delivered' ), $this->statuses( $kit, 7 ), 'A marked day is left alone' );
		$this->assertSame( array( 'unconfirmed' ), $this->statuses( $kit, 8 ) );
		$this->assertSame( 1, $kit->pack( 3 )->consumed_meals, 'It uses up the meal, like a delivery' );
		$this->assertSame( $end_before, $kit->pack( 3 )->end_date, 'End dates do not change' );
		$this->assertSame( 'unconfirmed', $kit->stores->daily_orders->find_by_day( $kit->stores->schedule->on_date( 8, self::DAY )[0]->id )['status'] );

		$board = $kit->engine->kitchen()->deliveries( self::DAY );
		$this->assertSame( 2, $board['counts']['unconfirmed'] );
		$this->assertSame( 'Not confirmed by kitchen', array_values( array_filter( $board['rows'], static fn( $r ) => 8 === $r['customerId'] ) )[0]['statusLabel'] );
	}

	public function test_the_customer_is_never_told_delivered_for_an_unconfirmed_day(): void {
		$kit = $this->kit();
		$kit->engine->deliveries()->mark_customers( self::DAY, array( 7 ), 'delivered', $this->kitchen() );
		$kit->at( '2026-11-30 23:31:00' )->engine->close_day_job()->run( Actor::system() );
		$kit->at( '2026-11-30 23:45:00' );

		$this->assertSame( 'Lunch', DashboardView::build( $kit->engine, 8 )['days'][0]['label'], 'Unconfirmed shows as the day’s meal' );
		$this->assertSame( 'Delivered', DashboardView::build( $kit->engine, 7 )['days'][0]['label'], 'Only a kitchen mark says Delivered' );
	}

	/* ---------- Admin follow-up ---------- */

	public function test_follow_up_lists_not_delivered_not_confirmed_and_late_pending(): void {
		$kit = $this->kit();
		$kit->engine->deliveries()->mark_customers( self::DAY, array( 9 ), 'failed', $this->kitchen() );

		$this->assertSame( array( 'failed' ), array_column( $kit->engine->kitchen()->follow_up(), 'status' ), 'Before 18:00 pending is not flagged' );

		$kit->at( '2026-11-30 18:00:00' );
		$this->assertEqualsCanonicalizing( array( 'failed', 'pending', 'pending' ), array_column( $kit->engine->kitchen()->follow_up(), 'status' ) );

		$kit->at( '2026-11-30 23:31:00' )->engine->close_day_job()->run( Actor::system() );
		$this->assertEqualsCanonicalizing( array( 'failed', 'unconfirmed', 'unconfirmed' ), array_column( $kit->engine->kitchen()->follow_up(), 'status' ) );
	}

	public function test_the_20_05_summary_flags_not_delivered_and_not_confirmed(): void {
		$kit = $this->kit();
		$kit->engine->deliveries()->mark_customers( self::DAY, array( 9 ), 'failed', $this->kitchen() );
		$kit->at( '2026-11-30 23:31:00' )->engine->close_day_job()->run( Actor::system() ); // 7 and 8 unconfirmed.
		$kit->at( '2026-12-01 20:05:00' );

		$mailer = new FakeMailer();
		$notify = new Notifications(
			$kit->engine,
			new MemorySentLog( $kit->db ),
			$mailer,
			static fn( int $id ): array => array( 'name' => 'Customer ' . $id, 'email' => 'c' . $id . '@example.test' ),
			array( 'admin_email' => 'owner@example.test' )
		);
		$notify->kitchen_summary();

		$follow = implode( "\n", $mailer->sent[0]['data']['follow_up'] );
		$this->assertStringContainsString( 'Not delivered · Mon 30 Nov 2026 · Test Customer 9', $follow );
		$this->assertStringContainsString( 'Not confirmed by kitchen · Mon 30 Nov 2026 · Test Customer 8', $follow );
	}

	/* ---------- Access ---------- */

	public function test_only_kitchen_staff_and_admins_carry_the_marking_capability(): void {
		$this->assertContains( 'pz_mark_delivery', Roles::KITCHEN_CAPS );
		$this->assertContains( 'pz_view_kitchen', Roles::KITCHEN_CAPS );
		$this->assertNotContains( 'pz_mark_delivery', Roles::CUSTOMER_CAPS );
		$this->assertNotContains( 'pz_view_kitchen', Roles::CUSTOMER_CAPS );
		$this->assertContains( 'pz_mark_delivery', Roles::all_caps(), 'pz_admin and the administrator get every pz_* capability' );
	}
}
