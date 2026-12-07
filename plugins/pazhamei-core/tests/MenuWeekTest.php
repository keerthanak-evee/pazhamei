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

	public function test_table_has_slot_columns_and_leaves_out_empty_extras(): void {
		$menus = array( '2026-11-30' => array( 'VEG' => array( 'gravy' => 12, 'grain' => 11 ) ) );
		$meals = array(
			11 => array( 'name' => 'Red rice', 'kcal' => 0, 'contains' => array() ),
			12 => array( 'name' => 'Sambar', 'kcal' => 0, 'contains' => array() ),
		);
		$week  = MenuWeek::build( '2026-11-29', $menus, $meals, 'VEG' );
		$table = MenuWeek::table( $week, 'VEG' );

		$this->assertFalse( $table['empty'] );
		$this->assertSame( array( 'nutrition' => false, 'contains' => false ), $table['columns'], 'No nutrition or tags given: those columns are left out' );
		$this->assertCount( 6, $table['rows'], 'A row for every service day' );
		$monday = $table['rows'][0]['slots'];
		$this->assertSame( array( 'grain', 'protein', 'gravy', 'vegetables', 'finish' ), array_keys( $monday ) );
		$this->assertSame( 'Red rice', $monday['grain']['name'] );
		$this->assertSame( 'Sambar', $monday['gravy']['name'] );
		$this->assertNull( $monday['protein'] );
		$this->assertSame( array(), $table['rows'][1]['meals'], 'Tuesday has no menu yet' );
	}

	public function test_table_sums_nutrition_and_joins_contains_tags(): void {
		$menus = array( '2026-11-30' => array( 'VEG' => array( 'grain' => 11, 'finish' => 15 ) ) );
		$meals = array(
			11 => array( 'name' => 'Lemon rice', 'kcal' => 300, 'protein' => 6, 'carbs' => 52, 'fat' => 8, 'fibre' => 2, 'contains' => array( 'Peanut', 'Mustard' ) ),
			15 => array( 'name' => 'Curd', 'kcal' => 90, 'protein' => 5, 'carbs' => 0, 'fat' => 5, 'fibre' => 0, 'contains' => array( 'Milk', 'Peanut' ) ),
		);
		$table = MenuWeek::table( MenuWeek::build( '2026-11-29', $menus, $meals, 'VEG' ), 'VEG' );
		$row   = $table['rows'][0];

		$this->assertSame( array( 'nutrition' => true, 'contains' => true ), $table['columns'] );
		$this->assertSame( array( 'kcal' => 390, 'protein' => 11, 'carbs' => 52, 'fat' => 13, 'fibre' => 2 ), $row['nutrition'] );
		$this->assertSame( array( 'Peanut', 'Mustard', 'Milk' ), $row['contains'], 'Each tag once' );
	}

	public function test_table_is_empty_when_nothing_is_published(): void {
		$week  = MenuWeek::build( '2026-11-29', array(), array(), '' );
		$table = MenuWeek::table( $week, 'MIXED' );

		$this->assertTrue( $table['empty'] );
		$this->assertSame( array( false, false ), array_values( $table['columns'] ) );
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
