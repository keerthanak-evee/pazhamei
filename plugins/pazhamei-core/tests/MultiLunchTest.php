<?php
/**
 * Several lunches per order (rule 5, 21 Dec 2026): one pack per meal type
 * with a quantity, all of an order's packs on the same days; skip, pause,
 * holidays and failed deliveries for the whole day; kitchen counts add up
 * lunches; a renewal starts after the current order.
 *
 * Dates: 30 Nov 2026 is a Monday; 6 and 13 Dec are Sundays.
 *
 * @package Pazhamei
 */

namespace Pazhamei\Tests;

use Pazhamei\Domain\Actor;
use Pazhamei\Domain\DayStatus;
use Pazhamei\Domain\LunchMix;
use Pazhamei\Domain\PackStatus;
use Pazhamei\Tests\Fakes\TestKit;
use PHPUnit\Framework\TestCase;

/**
 * Orders with several lunches a day.
 */
final class MultiLunchTest extends TestCase {

	private const WEEK = array( '2026-11-30', '2026-12-01', '2026-12-02', '2026-12-03', '2026-12-04', '2026-12-05' );

	/**
	 * A kit with customer 7's 6-day order: Veg × 2 + Non-Veg × 1 from Mon 30 Nov.
	 *
	 * @return array{0: TestKit, 1: \Pazhamei\Domain\Pack, 2: \Pazhamei\Domain\Pack}
	 */
	private function order(): array {
		$kit = new TestKit();
		list( $veg, $nonveg ) = $kit->buy_order( 7, 'D6', array( 'VEG' => 2, 'NONVEG' => 1 ) );
		return array( $kit, $veg, $nonveg );
	}

	public function test_lunches_of_one_order_start_together_on_the_same_days(): void {
		list( $kit, $veg, $nonveg ) = $this->order();

		$this->assertSame( 2, $veg->quantity );
		$this->assertSame( 1, $nonveg->quantity );
		$this->assertSame( PackStatus::ACTIVE, $veg->status );
		$this->assertSame( PackStatus::ACTIVE, $nonveg->status, 'The second line of the same order is not queued behind the first' );
		$this->assertSame( self::WEEK, $kit->meals( 7, $veg->id ) );
		$this->assertSame( self::WEEK, $kit->meals( 7, $nonveg->id ) );
		$this->assertSame( '2026-12-05', $veg->end_date );
		$this->assertSame( '2026-12-05', $nonveg->end_date );
		$this->assertCount( 2, $kit->stores->schedule->on_date( 7, '2026-11-30' ) );
		$this->assertSame( array( 'pack_activated' ), $kit->event_names(), 'One welcome email per order' );
	}

	public function test_a_repeated_webhook_creates_nothing(): void {
		list( $kit ) = $this->order();
		$before      = count( $kit->db->rows( 'subscriptions' ) );

		$requests = array();
		foreach ( $kit->stores->subscriptions->for_customer( 7 ) as $pack ) {
			$request                  = new \Pazhamei\Services\PackRequest();
			$request->customer_id     = 7;
			$request->order_id        = $pack->order_id;
			$request->order_item_id   = $pack->order_item_id;
			$request->plan_code       = 'D6';
			$request->meal_type       = $pack->meal_type;
			$request->quantity        = $pack->quantity;
			$request->requested_start = '2026-11-30';
			$requests[]               = $request;
		}
		$results = $kit->engine->activation()->activate_order( $requests, Actor::system() );

		$this->assertFalse( $results[0]['created'] );
		$this->assertFalse( $results[1]['created'] );
		$this->assertSame( $before, count( $kit->db->rows( 'subscriptions' ) ) );
	}

	public function test_renewal_starts_after_the_current_order_ends(): void {
		list( $kit, $veg, $nonveg ) = $this->order();
		$renewal                    = $kit->buy_order( 7, 'D6', array( 'MIXED' => 1, 'VEG' => 1 ), '2026-11-30' );

		foreach ( $renewal as $pack ) {
			$pack = $kit->pack( $pack->id );
			$this->assertSame( PackStatus::QUEUED, $pack->status );
			$this->assertSame( '2026-12-07', $pack->start_date, 'Monday after the current order ends (Sunday is off)' );
			$this->assertSame( '2026-12-12', $pack->end_date );
		}
		$this->assertSame( self::WEEK, $kit->meals( 7, $veg->id ), 'The current order is untouched' );
		$this->assertSame( self::WEEK, $kit->meals( 7, $nonveg->id ) );
	}

	public function test_skip_is_for_the_whole_day_and_extends_every_pack(): void {
		list( $kit, $veg, $nonveg ) = $this->order();

		$kit->engine->skips()->skip( 7, '2026-12-01', $kit->customer( 7 ) );

		foreach ( $kit->stores->schedule->on_date( 7, '2026-12-01' ) as $day ) {
			$this->assertSame( DayStatus::SKIPPED, $day->status );
		}
		$this->assertCount( 2, $kit->stores->schedule->on_date( 7, '2026-12-01' ) );
		$this->assertSame( '2026-12-07', $kit->pack( $veg->id )->end_date );
		$this->assertSame( '2026-12-07', $kit->pack( $nonveg->id )->end_date );

		$kit->engine->skips()->undo( 7, '2026-12-01', $kit->customer( 7 ) );

		$this->assertSame( self::WEEK, $kit->meals( 7, $veg->id ) );
		$this->assertSame( self::WEEK, $kit->meals( 7, $nonveg->id ) );
		$this->assertSame( '2026-12-05', $kit->pack( $nonveg->id )->end_date );
	}

	public function test_pause_is_for_the_whole_day(): void {
		list( $kit, $veg, $nonveg ) = $this->order();

		$kit->engine->pauses()->pause( 7, '2026-12-02', '2026-12-03', $kit->customer( 7 ) );

		foreach ( array( '2026-12-02', '2026-12-03' ) as $date ) {
			$rows = $kit->stores->schedule->on_date( 7, $date );
			$this->assertCount( 2, $rows );
			$this->assertSame( array( DayStatus::PAUSED, DayStatus::PAUSED ), array_map( static fn( $d ) => $d->status, $rows ) );
		}
		$this->assertSame( '2026-12-08', $kit->pack( $veg->id )->end_date );
		$this->assertSame( '2026-12-08', $kit->pack( $nonveg->id )->end_date );
	}

	public function test_open_ended_pause_and_resume_move_the_whole_order(): void {
		list( $kit, $veg, $nonveg ) = $this->order();

		$kit->engine->pauses()->pause( 7, '2026-12-02', null, $kit->customer( 7 ) );
		$this->assertSame( PackStatus::PAUSED, $kit->pack( $veg->id )->status );
		$this->assertSame( PackStatus::PAUSED, $kit->pack( $nonveg->id )->status );

		$kit->at( '2026-12-07 10:00:00' )->engine->pauses()->resume( 7, $kit->customer( 7 ) );
		$this->assertSame( PackStatus::ACTIVE, $kit->pack( $veg->id )->status );
		$this->assertSame( $kit->meals( 7, $veg->id ), $kit->meals( 7, $nonveg->id ) );
	}

	public function test_holiday_moves_every_pack_of_the_order(): void {
		list( $kit, $veg, $nonveg ) = $this->order();

		$kit->engine->holidays()->add( '2026-12-02', 'Test holiday', $kit->admin() );

		$this->assertSame( array(), $kit->stores->schedule->on_date( 7, '2026-12-02' ) );
		$this->assertSame( '2026-12-07', $kit->pack( $veg->id )->end_date );
		$this->assertSame( '2026-12-07', $kit->pack( $nonveg->id )->end_date );
	}

	public function test_lock_job_makes_one_kitchen_order_per_pack_with_its_quantity(): void {
		list( $kit, $veg ) = $this->order();
		$kit->buy( 8, 'D6', 'NONVEG' );

		$result = $kit->at( '2026-11-29 20:01:00' )->engine->lock_job()->run( Actor::system() );

		$this->assertSame( 3, $result['locked'] );
		$this->assertSame( 3, $result['orders_created'] );
		$again = $kit->engine->lock_job()->run( Actor::system() );
		$this->assertSame( 0, $again['orders_created'], 'Safe to rerun' );

		$order = $kit->stores->daily_orders->find_by_day( $kit->stores->schedule->on_date( 7, '2026-11-30' )[0]->id );
		$this->assertSame( $veg->id, (int) $order['subscription_id'] );
		$this->assertSame( 2, (int) $order['quantity'] );
	}

	public function test_kitchen_counts_add_up_lunches_before_and_after_the_cutoff(): void {
		list( $kit ) = $this->order();
		$kit->buy( 8, 'D6', 'NONVEG' );

		$before = $kit->engine->kitchen()->counts( '2026-11-30' );
		$this->assertFalse( $before['confirmed'] );
		$this->assertSame( array( 'VEG' => 2, 'NONVEG' => 2, 'MIXED' => 0 ), $before['types'] );

		$kit->at( '2026-11-29 20:01:00' )->engine->lock_job()->run( Actor::system() );
		$after = $kit->engine->kitchen()->counts( '2026-11-30' );
		$this->assertTrue( $after['confirmed'] );
		$this->assertSame( array( 'VEG' => 2, 'NONVEG' => 2, 'MIXED' => 0 ), $after['types'] );
		$this->assertSame( 4, $after['total'] );
	}

	public function test_skipped_lunches_are_counted_as_lunches(): void {
		list( $kit ) = $this->order();
		$kit->engine->skips()->skip( 7, '2026-12-01', $kit->customer( 7 ) );

		$this->assertSame( 3, $kit->engine->kitchen()->counts( '2026-12-01' )['skipped'] );
	}

	public function test_a_failed_delivery_fails_the_whole_day(): void {
		list( $kit, $veg, $nonveg ) = $this->order();
		$kit->at( '2026-11-29 20:01:00' )->engine->lock_job()->run( Actor::system() );

		$kit->at( '2026-11-30 15:00:00' )->engine->deliveries()->mark_failed( $kit->stores->schedule->on_date( 7, '2026-11-30' )[1]->id, $kit->admin(), 'Rider could not reach' );

		foreach ( $kit->stores->schedule->on_date( 7, '2026-11-30' ) as $day ) {
			$this->assertSame( DayStatus::FAILED, $day->status );
			$this->assertSame( 'failed', $kit->stores->daily_orders->find_by_day( $day->id )['status'] );
		}
		$this->assertSame( 1, $kit->pack( $veg->id )->consumed_meals );
		$this->assertSame( 1, $kit->pack( $nonveg->id )->consumed_meals );
	}

	public function test_marking_delivered_marks_the_whole_day(): void {
		list( $kit, $veg, $nonveg ) = $this->order();
		$kit->at( '2026-11-29 20:01:00' )->engine->lock_job()->run( Actor::system() );

		$kit->at( '2026-11-30 14:00:00' )->engine->deliveries()->mark_delivered( $kit->stores->schedule->on_date( 7, '2026-11-30' )[0]->id, $kit->admin() );

		foreach ( $kit->stores->schedule->on_date( 7, '2026-11-30' ) as $day ) {
			$this->assertSame( DayStatus::DELIVERED, $day->status );
			$this->assertSame( 'delivered', $kit->stores->daily_orders->find_by_day( $day->id )['status'] );
		}
		$this->assertSame( 1, $kit->pack( $veg->id )->consumed_meals );
		$this->assertSame( 1, $kit->pack( $nonveg->id )->consumed_meals );
	}

	public function test_credit_meal_is_per_pack(): void {
		list( $kit, $veg, $nonveg ) = $this->order();

		$kit->engine->packs()->credit_meal( $veg->id, $kit->admin(), 'Failed delivery' );

		$this->assertSame( '2026-12-07', $kit->pack( $veg->id )->end_date, 'One extra day for the Veg pack' );
		$this->assertSame( '2026-12-05', $kit->pack( $nonveg->id )->end_date, 'Non-Veg pack unchanged' );
		$this->assertCount( 1, $kit->stores->schedule->on_date( 7, '2026-12-07' ) );
	}

	public function test_renewal_waits_for_a_credited_extra_day(): void {
		list( $kit, $veg ) = $this->order();
		$kit->engine->packs()->credit_meal( $veg->id, $kit->admin() );

		list( $next ) = $kit->buy_order( 7, 'D6', array( 'NONVEG' => 1 ) );

		$this->assertSame( '2026-12-08', $kit->pack( $next->id )->start_date, 'Orders never share a day' );
	}

	public function test_cancelling_one_pack_keeps_the_others_and_their_pause(): void {
		list( $kit, $veg, $nonveg ) = $this->order();
		$kit->engine->pauses()->pause( 7, '2026-12-02', '2026-12-03', $kit->customer( 7 ) );

		$kit->engine->packs()->cancel( $veg->id, PackStatus::CANCELLED, $kit->admin(), 'Owner' );

		$this->assertSame( array(), $kit->meals( 7, $veg->id ) );
		$this->assertSame( '2026-12-08', $kit->pack( $nonveg->id )->end_date, 'The pause still applies to the Non-Veg pack' );
		$this->assertCount( 1, $kit->stores->schedule->on_date( 7, '2026-12-02' ) );
	}

	public function test_a_queued_order_starts_as_a_whole(): void {
		$kit           = new TestKit();
		list( $first ) = $kit->buy_order( 7, 'D6', array( 'VEG' => 1 ) );
		$next          = $kit->buy_order( 7, 'D6', array( 'VEG' => 1, 'NONVEG' => 1 ) );

		$kit->engine->packs()->cancel( $first->id, PackStatus::CANCELLED, $kit->admin() );

		foreach ( $next as $pack ) {
			$this->assertSame( PackStatus::ACTIVE, $kit->pack( $pack->id )->status );
			$this->assertSame( '2026-11-30', $kit->pack( $pack->id )->start_date );
		}
	}

	public function test_old_single_lunch_packs_work_as_before(): void {
		$kit  = new TestKit();
		$a    = $kit->buy( 7, 'D6' );
		$b    = $kit->buy( 7, 'D6', 'NONVEG' );

		$this->assertSame( self::WEEK, $kit->meals( 7, $a->id ) );
		$this->assertSame( PackStatus::QUEUED, $kit->pack( $b->id )->status );
		$this->assertSame( '2026-12-07', $kit->pack( $b->id )->start_date );
	}

	public function test_lunch_mix_label(): void {
		$this->assertSame( '2 × Veg, 1 × Non-Veg', LunchMix::label( array( 'NONVEG' => 1, 'VEG' => 2 ) ) );
		$this->assertSame( 'Vegetarian', LunchMix::label( array( 'VEG' => 1 ) ) );
		$this->assertSame( '1 × Veg, 1 × Mixed', LunchMix::label( array( 'MIXED' => 1, 'VEG' => 1, 'NONVEG' => 0 ) ) );
		$this->assertSame( 3, LunchMix::total( array( 'VEG' => 2, 'NONVEG' => 1 ) ) );
	}

	public function test_dashboard_shows_all_lunches_of_the_day(): void {
		list( $kit ) = $this->order();
		$view        = \Pazhamei\Services\DashboardView::build( $kit->engine, 7 );

		$monday = array_values( array_filter( $view['days'], static fn( $d ) => '2026-11-30' === $d['date'] ) )[0];
		$this->assertSame( '2 × Veg, 1 × Non-Veg', $monday['mealType'] );
		$this->assertTrue( $monday['canSkip'] );
	}

	public function test_dashboard_shows_one_order_as_one_plan(): void {
		$kit = new TestKit();
		$kit->buy_order( 7, 'D6', array( 'VEG' => 2, 'NONVEG' => 1 ) );
		$kit->buy_order( 7, 'D26', array( 'MIXED' => 1 ) );
		$view = \Pazhamei\Services\DashboardView::build( $kit->engine, 7 );

		$this->assertSame( '2 × Veg, 1 × Non-Veg', $view['current']['mealType'] );
		$this->assertSame( 3, $view['current']['lunches'] );
		$this->assertCount( 1, $view['queued'], 'The renewal is one queued plan' );
		$this->assertSame( 'Mixed', $view['queued'][0]['mealType'] );
	}
}
