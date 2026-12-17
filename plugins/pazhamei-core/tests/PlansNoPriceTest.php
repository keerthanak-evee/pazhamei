<?php
/**
 * Tests that the Plans page never shows visitors a price: the plan cards
 * stay in "enquire" mode for anyone but a signed-in customer, and the menu
 * table (pz/menu-sample) holds only days and dish names.
 *
 * @package Pazhamei
 */

namespace Pazhamei\Tests;

use Pazhamei\Domain\MenuSample;
use Pazhamei\Domain\MenuWeek;
use Pazhamei\Domain\PlanCardMode;
use PHPUnit\Framework\TestCase;

/**
 * No prices on the Plans page for visitors.
 */
final class PlansNoPriceTest extends TestCase {

	public function test_visitors_and_staff_get_enquire_mode_without_prices(): void {
		foreach ( array( array( false, false, false ), array( true, false, false ), array( true, true, true ) ) as $case ) {
			$mode = PlanCardMode::for_viewer( ...$case );
			$this->assertSame( PlanCardMode::ENQUIRE, $mode );
			$this->assertFalse( PlanCardMode::shows_prices( $mode ) );
		}
	}

	public function test_only_a_signed_in_customer_sees_prices(): void {
		$mode = PlanCardMode::for_viewer( true, true, false );
		$this->assertSame( PlanCardMode::BUY, $mode );
		$this->assertTrue( PlanCardMode::shows_prices( $mode ) );
	}

	public function test_the_menu_table_has_only_days_and_dish_names(): void {
		$menus = array(
			'2026-12-07' => array( 'VEG' => array( 'grain' => 11, 'gravy' => 12 ) ),
			'2026-12-12' => array( 'VEG' => array( 'grain' => 11 ) ),
		);
		$meals = array(
			11 => array( 'name' => 'Ponni rice', 'kcal' => 260, 'price' => '₹99', 'contains' => array() ),
			12 => array( 'name' => 'Drumstick sambar', 'kcal' => 140, 'contains' => array( 'Milk' ) ),
		);
		$rows = MenuSample::rows( MenuWeek::build( '2026-12-07', $menus, $meals, '' ), 'VEG' );

		$this->assertSame(
			array(
				array( 'Monday', 'Ponni rice', '', 'Drumstick sambar', '', '', '400 kcal' ),
				array( 'Saturday', 'Ponni rice', '', '', '', '', '260 kcal' ),
			),
			$rows,
			'Days without a menu are left out; empty slots are blank; Calories is the day total'
		);
		$this->assertStringNotContainsString( '₹', implode( ' ', array_merge( MenuSample::columns(), ...$rows ) ) );
		$this->assertSame( array( 'Day', 'Grain', 'Protein', 'Gravy', 'Vegetables', 'Finish', 'Calories' ), MenuSample::columns() );
	}

	public function test_calories_show_the_day_total_or_nothing(): void {
		$this->assertSame( '520 kcal', MenuSample::calories( 520 ) );
		$this->assertSame( '', MenuSample::calories( 0 ), 'No value: the table shows a dash' );
	}

	public function test_plan_card_lines_follow_the_cutoff_setting(): void {
		$this->assertSame( 'Skip or pause by 9:30 PM the day before', \Pazhamei\Domain\Plans::with_cutoff( 'Skip or pause by {cutoff} the day before', '9:30 PM' ) );
		foreach ( array( 'by 8 pm the', 'by 8pm the', 'by 8:00 PM the', 'by 8 p.m. the' ) as $typed ) {
			$this->assertSame( 'by 9:30 PM the', \Pazhamei\Domain\Plans::with_cutoff( $typed, '9:30 PM' ), $typed );
		}
		$this->assertSame( 'Serves 18 people', \Pazhamei\Domain\Plans::with_cutoff( 'Serves 18 people', '9:30 PM' ) );
		$this->assertStringContainsString( '{cutoff}', implode( ' ', \Pazhamei\Domain\Plans::all()['6-day']['includes'] ?? array( '{cutoff}' ) ) );
	}

	public function test_nothing_published_gives_no_rows(): void {
		$this->assertSame( array(), MenuSample::rows( MenuWeek::build( '2026-12-07', array(), array(), '' ), 'MIXED' ) );
	}
}
