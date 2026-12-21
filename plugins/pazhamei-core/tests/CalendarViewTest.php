<?php
/**
 * Tests for CalendarView: the month grid of the Lunch calendar.
 *
 * Clock: Wednesday 2 Dec 2026, 10:00 IST. A 6-day Veg pack from Monday 30 Nov.
 *
 * @package Pazhamei
 */

namespace Pazhamei\Tests;

use Pazhamei\Services\CalendarView;
use Pazhamei\Tests\Fakes\TestKit;
use PHPUnit\Framework\TestCase;

/**
 * Cells, states and month limits.
 */
final class CalendarViewTest extends TestCase {

	private TestKit $kit;

	protected function setUp(): void {
		$this->kit = new TestKit( '2026-11-27 10:00:00' );
		$this->kit->buy( 7, 'D6', 'VEG', '2026-11-30' );
		$this->kit->at( '2026-12-02 10:00:00' );
	}

	/**
	 * @return array<string, array<string, mixed>> Cells by date.
	 */
	private function cells( string $month = '2026-12' ): array {
		$view = CalendarView::month( $this->kit->engine, 7, $month );
		$out  = array();
		foreach ( $view['weeks'] as $week ) {
			foreach ( $week as $cell ) {
				if ( $cell ) {
					$out[ $cell['date'] ] = $cell;
				}
			}
		}
		return $out;
	}

	public function test_weeks_start_on_monday_and_have_seven_cells(): void {
		$view = CalendarView::month( $this->kit->engine, 7, '2026-12' );

		$this->assertSame( 'December 2026', $view['label'] );
		foreach ( $view['weeks'] as $week ) {
			$this->assertCount( 7, $week );
		}
		$this->assertNull( $view['weeks'][0][0], '1 Dec 2026 is a Tuesday, so Monday is empty' );
		$this->assertSame( '2026-12-01', $view['weeks'][0][1]['date'] );
	}

	public function test_states_of_the_days(): void {
		$cells = $this->cells();

		$this->assertSame( 'locked', $cells['2026-12-01']['state'], 'Past day the nightly jobs have not closed yet' );
		$this->assertSame( 'scheduled', $cells['2026-12-03']['state'], 'Tomorrow, before the cutoff' );
		$this->assertSame( 'off', $cells['2026-12-06']['state'], 'Sunday' );
		$this->assertTrue( $cells['2026-12-02']['isToday'] );
	}

	public function test_a_skipped_day_and_a_future_day(): void {
		$this->kit->engine->skips()->skip( 7, '2026-12-04', $this->kit->customer( 7 ) );
		$cells = $this->cells();

		$this->assertSame( 'scheduled', $cells['2026-12-03']['state'] );
		$this->assertSame( 'skipped', $cells['2026-12-04']['state'] );
	}

	public function test_a_kitchen_holiday_is_off(): void {
		$this->kit->engine->holidays()->add( '2026-12-08', 'Test', $this->kit->admin(), true );

		$this->assertSame( 'off', $this->cells()['2026-12-08']['state'] );
	}

	public function test_a_locked_day_is_locked_after_the_cutoff(): void {
		$this->kit->at( '2026-12-02 20:01:00' );

		$this->assertSame( 'locked', $this->cells()['2026-12-03']['state'] );
	}

	public function test_month_limits(): void {
		$view = CalendarView::month( $this->kit->engine, 7, '2026-12' );
		$this->assertSame( '2026-11', $view['prev'] );
		$this->assertSame( '2027-01', $view['next'] );

		$far = CalendarView::month( $this->kit->engine, 7, '2030-01' );
		$this->assertSame( '2026-12', $far['month'], 'Out of range falls back to this month' );
		$bad = CalendarView::month( $this->kit->engine, 7, 'nonsense' );
		$this->assertSame( '2026-12', $bad['month'] );

		$last = CalendarView::month( $this->kit->engine, 7, '2027-03' );
		$this->assertSame( '', $last['next'], 'Three months ahead is the limit' );
		$first = CalendarView::month( $this->kit->engine, 7, '2025-12' );
		$this->assertSame( '', $first['prev'], 'A year back is the limit' );
	}

	public function test_other_customers_days_are_not_shown(): void {
		$cells = CalendarView::month( $this->kit->engine, 99, '2026-12' );
		foreach ( $cells['weeks'] as $week ) {
			foreach ( $week as $cell ) {
				if ( $cell ) {
					$this->assertContains( $cell['state'], array( 'none', 'off' ) );
				}
			}
		}
	}
}
