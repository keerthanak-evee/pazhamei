<?php
/**
 * Tests for MenuWeek: this week's menu on the customer Meals page.
 *
 * @package Pazhamei
 */

namespace Pazhamei\Tests;

use Pazhamei\Domain\MenuWeek;
use PHPUnit\Framework\TestCase;

/**
 * Monday to Saturday; "Menu coming soon" when nothing is published.
 */
final class MenuWeekTest extends TestCase {

	public function test_week_is_monday_to_saturday(): void {
		$friday = MenuWeek::dates( '2026-11-27' );
		$this->assertSame( array( '2026-11-23', '2026-11-24', '2026-11-25', '2026-11-26', '2026-11-27', '2026-11-28' ), $friday );
		$this->assertSame( $friday, MenuWeek::dates( '2026-11-23' ), 'Monday' );
	}

	public function test_on_sunday_it_shows_the_coming_week(): void {
		$this->assertSame( '2026-11-30', MenuWeek::dates( '2026-11-29' )[0] );
		$this->assertSame( '2026-12-05', MenuWeek::dates( '2026-11-29' )[5] );
	}

	public function test_next_week_starts_seven_days_later(): void {
		$this->assertSame( '2026-11-30', MenuWeek::dates( '2026-11-27', 1 )[0] );
		$this->assertSame( '2026-12-05', MenuWeek::dates( '2026-11-27', 1 )[5] );
		$this->assertSame( '2026-12-07', MenuWeek::dates( '2026-11-29', 1 )[0], 'On Sunday the shown week is already the coming one' );
	}

	public function test_table_leaves_out_columns_with_no_data(): void {
		$menus = array( '2026-11-30' => array( 'VEG' => array( 11 ) ) );
		$meals = array( 11 => array( 'name' => 'Red rice and sambar', 'description' => '', 'kcal' => 540, 'protein' => 0, 'allergens' => array() ) );
		$week  = MenuWeek::build( '2026-11-29', $menus, $meals, 'VEG' );
		$table = MenuWeek::table( $week, 'VEG' );

		$this->assertFalse( $table['empty'] );
		$this->assertSame( array( 'description' => false, 'kcal' => true, 'protein' => false, 'allergens' => false ), $table['columns'] );
		$this->assertCount( 6, $table['rows'], 'A row for every service day' );
		$this->assertSame( array(), $table['rows'][1]['meals'], 'Tuesday has no menu yet' );
	}

	public function test_table_is_empty_when_nothing_is_published(): void {
		$week  = MenuWeek::build( '2026-11-29', array(), array(), '' );
		$table = MenuWeek::table( $week, 'MIXED' );

		$this->assertTrue( $table['empty'] );
		$this->assertSame( array( false, false, false, false ), array_values( $table['columns'] ) );
	}

	public function test_published_meals_and_coming_soon(): void {
		$menus = array( '2026-11-30' => array( 'VEG' => array( 11, 12 ), 'NONVEG' => array( 99 ) ) );
		$meals = array(
			11 => array( 'name' => 'Red rice and sambar' ),
			12 => array( 'name' => 'Beans poriyal' ),
		);
		$week  = MenuWeek::build( '2026-11-29', $menus, $meals, 'VEG' );
		$types = array_column( $week[0]['types'], null, 'code' );

		$this->assertSame( array( 'Red rice and sambar', 'Beans poriyal' ), array_column( $types['VEG']['meals'], 'name' ) );
		$this->assertTrue( $types['VEG']['isMine'] );
		$this->assertFalse( $types['VEG']['comingSoon'] );
		$this->assertTrue( $types['NONVEG']['comingSoon'], 'A meal that no longer exists is left out' );
		$this->assertTrue( $types['MIXED']['comingSoon'] );
		$this->assertTrue( $week[1]['types'][0]['comingSoon'], 'Tuesday has no menu yet' );
		$this->assertSame( 'Mon 30 Nov 2026', $week[0]['display'] );
	}
}
