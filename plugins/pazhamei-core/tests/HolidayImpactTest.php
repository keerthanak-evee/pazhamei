<?php
/**
 * Tests for the holiday preview: "N customers affected".
 *
 * @package Pazhamei
 */

namespace Pazhamei\Tests;

use Pazhamei\Domain\AdminAction;
use Pazhamei\Services\HolidayImpact;
use Pazhamei\Tests\Fakes\TestKit;
use PHPUnit\Framework\TestCase;

/**
 * The count is right, and a preview saves nothing.
 */
final class HolidayImpactTest extends TestCase {

	public function test_counts_the_customers_who_would_lose_a_lunch_that_day(): void {
		$kit = new TestKit( '2026-11-27 10:00:00' );
		$kit->buy( 7, 'D6', 'VEG', '2026-11-30' );
		$kit->buy( 8, 'D26', 'MIXED', '2026-11-30' );
		$kit->buy( 9, 'D6', 'NONVEG', '2026-12-07' ); // Starts later: no lunch on 2 Dec.
		$kit->buy( 10, 'D6', 'VEG', '2026-11-30' );
		$kit->engine->skips()->skip( 10, '2026-12-02', $kit->customer( 10 ) ); // Skipped that day: loses nothing.

		$preview = HolidayImpact::preview( $kit->engine, '2026-12-02' );

		$this->assertTrue( $preview['valid'] );
		$this->assertSame( 2, $preview['count'] );
		$this->assertSame( array( 7, 8 ), $preview['customers'] );
		$this->assertSame( '2 customers affected, end dates move by one service day.', $preview['message'] );
		$this->assertFalse( $preview['locked'] );
		$this->assertFalse( $kit->engine->calendar()->is_holiday( '2026-12-02' ), 'A preview saves nothing' );
	}

	public function test_the_preview_matches_what_saving_really_does(): void {
		$kit = new TestKit( '2026-11-27 10:00:00' );
		$kit->buy( 7, 'D6', 'VEG', '2026-11-30' );
		$kit->buy( 8, 'D26', 'MIXED', '2026-11-30' );
		$before = array( 7 => $kit->pack( 1 )->end_date, 8 => $kit->pack( 2 )->end_date );

		$preview = HolidayImpact::preview( $kit->engine, '2026-12-02' );
		$kit->engine->holidays()->add( '2026-12-02', 'Festival', $kit->admin() );

		$moved = array();
		foreach ( array( 7 => 1, 8 => 2 ) as $customer => $pack_id ) {
			if ( $kit->pack( $pack_id )->end_date !== $before[ $customer ] ) {
				$moved[] = $customer;
			}
		}
		$this->assertSame( $preview['customers'], $moved );
	}

	public function test_singular_wording_and_an_empty_day(): void {
		$kit = new TestKit( '2026-11-27 10:00:00' );
		$kit->buy( 7, 'D6', 'VEG', '2026-11-30' );

		$this->assertSame( '1 customer affected, end dates move by one service day.', HolidayImpact::preview( $kit->engine, '2026-12-01' )['message'] );
		$this->assertSame( 0, HolidayImpact::preview( $kit->engine, '2026-12-20' )['count'] );
	}

	public function test_locked_sunday_holiday_and_bad_dates_are_flagged(): void {
		$kit = new TestKit( '2026-11-29 20:01:00' );
		$kit->buy( 7, 'D6', 'VEG', '2026-12-01' );
		$kit->engine->holidays()->add( '2026-12-10', 'Existing', $kit->admin() );

		$this->assertTrue( HolidayImpact::preview( $kit->engine, '2026-11-30' )['locked'], 'Monday locked at Sunday 20:00' );
		$this->assertTrue( HolidayImpact::preview( $kit->engine, '2026-12-06' )['sunday'] );
		$this->assertTrue( HolidayImpact::preview( $kit->engine, '2026-12-10' )['already_holiday'] );
		$this->assertFalse( HolidayImpact::preview( $kit->engine, '2026-11-20' )['valid'], 'Past' );
		$this->assertFalse( HolidayImpact::preview( $kit->engine, 'soon' )['valid'] );
	}
}
