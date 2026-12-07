<?php
/**
 * Tests for the kitchen dashboard counts (Domain\KitchenCounts through
 * Services\KitchenService on the in-memory stores): provisional before the
 * lock, confirmed after it, skipped and paused days excluded.
 *
 * @package Pazhamei
 */

namespace Pazhamei\Tests;

use Pazhamei\Domain\Actor;
use Pazhamei\Domain\KitchenCounts;
use Pazhamei\Tests\Fakes\TestKit;
use PHPUnit\Framework\TestCase;

/**
 * Kitchen counts.
 */
final class KitchenCountsTest extends TestCase {

	/**
	 * Five customers starting Monday 30 Nov: 1 Veg, 2 Non-Veg, 3 Mixed,
	 * 4 Veg who skips Monday, 5 Non-Veg who pauses Monday and Tuesday.
	 */
	private function kit(): TestKit {
		$kit = new TestKit( '2026-11-27 10:00:00' );
		$kit->buy( 1, 'D6', 'VEG' );
		$kit->buy( 2, 'D6', 'NONVEG' );
		$kit->buy( 3, 'D6', 'MIXED' );
		$kit->buy( 4, 'D6', 'VEG' );
		$kit->buy( 5, 'D6', 'NONVEG' );
		$kit->engine->skips()->skip( 4, '2026-11-30', $kit->customer( 4 ) );
		$kit->engine->pauses()->pause( 5, '2026-11-30', '2026-12-01', $kit->customer( 5 ) );
		return $kit;
	}

	public function test_tomorrow_before_the_lock_is_provisional_from_the_schedule(): void {
		$counts = $this->kit()->at( '2026-11-29 19:00:00' )->engine->kitchen()->counts( '2026-11-30' );

		$this->assertFalse( $counts['confirmed'] );
		$this->assertSame( array( 'VEG' => 1, 'NONVEG' => 1, 'MIXED' => 1 ), $counts['types'] );
		$this->assertSame( 3, $counts['total'] );
		$this->assertSame( 1, $counts['skipped'] );
		$this->assertSame( 1, $counts['paused'] );
	}

	public function test_after_the_cutoff_but_before_the_job_it_stays_provisional(): void {
		$counts = $this->kit()->at( '2026-11-29 20:01:00' )->engine->kitchen()->counts( '2026-11-30' );

		$this->assertFalse( $counts['confirmed'], 'Rows are still "scheduled" until the lock job runs' );
		$this->assertSame( 3, $counts['total'] );
	}

	public function test_after_the_lock_job_it_is_confirmed_from_the_daily_orders(): void {
		$kit = $this->kit()->at( '2026-11-29 20:01:00' );
		$kit->engine->lock_job()->run( Actor::system() );
		$counts = $kit->engine->kitchen()->counts( '2026-11-30' );

		$this->assertTrue( $counts['confirmed'] );
		$this->assertSame( array( 'VEG' => 1, 'NONVEG' => 1, 'MIXED' => 1 ), $counts['types'] );
		$this->assertSame( 1, $counts['skipped'] );
		$this->assertSame( 1, $counts['paused'] );
	}

	public function test_today_is_confirmed_and_tomorrow_provisional(): void {
		$kit = $this->kit()->at( '2026-11-29 20:01:00' );
		$kit->engine->lock_job()->run( Actor::system() );
		$kit->at( '2026-11-30 10:00:00' );

		$today    = $kit->engine->kitchen()->counts( '2026-11-30' );
		$tomorrow = $kit->engine->kitchen()->counts( '2026-12-01' );

		$this->assertTrue( $today['confirmed'] );
		$this->assertSame( 3, $today['total'] );
		$this->assertFalse( $tomorrow['confirmed'] );
		// Tuesday: 1, 2, 3 and 4 (the skip moved to the end), 5 is still paused.
		$this->assertSame( array( 'VEG' => 2, 'NONVEG' => 1, 'MIXED' => 1 ), $tomorrow['types'] );
		$this->assertSame( 0, $tomorrow['skipped'] );
		$this->assertSame( 1, $tomorrow['paused'] );
	}

	public function test_a_cancelled_order_is_not_counted(): void {
		$counts = KitchenCounts::for_date(
			true,
			array( array( 'status' => 'locked', 'meal_type' => 'VEG' ), array( 'status' => 'holiday_cancelled', 'meal_type' => 'VEG' ) ),
			array( array( 'status' => 'confirmed', 'meal_type' => 'VEG' ), array( 'status' => 'cancelled', 'meal_type' => 'VEG' ) )
		);
		$this->assertTrue( $counts['confirmed'] );
		$this->assertSame( 1, $counts['total'] );
	}

	public function test_an_empty_day_shows_zeroes(): void {
		$counts = $this->kit()->engine->kitchen()->counts( '2026-12-06' ); // Sunday.
		$this->assertSame( 0, $counts['total'] );
		$this->assertSame( array( 'VEG' => 0, 'NONVEG' => 0, 'MIXED' => 0 ), $counts['types'] );
	}
}
