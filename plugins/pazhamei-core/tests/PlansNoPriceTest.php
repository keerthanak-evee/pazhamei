<?php
/**
 * Tests that the Plans page never shows visitors a price: the plan cards
 * stay in "enquire" mode for anyone but a signed-in customer, and the sample
 * menu is plain tables with no dates, prices or real menu data.
 *
 * @package Pazhamei
 */

namespace Pazhamei\Tests;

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

	public function test_the_sample_menu_is_plain_tables_without_dates_or_prices(): void {
		$pattern = (string) file_get_contents( dirname( __DIR__, 3 ) . '/themes/pazhamei-theme/patterns/page-plans-menu.php' );
		$this->assertStringNotContainsString( 'wp:pz/', $pattern, 'No data-driven blocks: the menu is plain, editable blocks' );
		$this->assertStringContainsString( '<!-- wp:table', $pattern );
		$this->assertStringContainsString( 'Sample menu', $pattern );
		$this->assertStringContainsString( "'Day', 'Carbs', 'Protein', 'Gravy', 'Vegetables', 'Fruit / probiotic', 'Calories'", $pattern );
		$this->assertStringContainsString( 'pz-diet-veg', $pattern );
		$this->assertStringContainsString( 'pz-diet-nonveg', $pattern );
		$this->assertStringContainsString( 'pz-diet-mixed', $pattern );
		$this->assertSame( 3, substr_count( $pattern, "\n\t\t'class' =>" ), 'Three tabs: Vegetarian, Non-Vegetarian, Mixed' );
		$this->assertStringNotContainsString( '₹', $pattern );
		$this->assertDoesNotMatchRegularExpression( '/\b20\d\d\b|\b\d{1,2} (Jan|Feb|Mar|Apr|May|Jun|Jul|Aug|Sep|Oct|Nov|Dec)/', $pattern, 'No dates' );
		$this->assertDoesNotMatchRegularExpression( '/this week/i', $pattern );
	}

	public function test_menu_table_cells_get_their_column_heading_for_phones(): void {
		$html = '<figure class="wp-block-table is-style-pz-menu-table pz-diet-veg"><table><thead><tr><th>Day</th><th>Grain</th><th>Calories</th></tr></thead>'
			. '<tbody><tr><td>Monday</td><td>Ponni rice</td><td>760 kcal</td></tr><tr><td>Tuesday</td><td>Lemon &amp; rice</td><td></td></tr></tbody></table>'
			. '<figcaption class="wp-element-caption">Vegetarian sample menu</figcaption></figure>';
		$out = \Pazhamei\Storefront\MenuTable::label_cells( $html );
		$this->assertSame( 2, substr_count( $out, '<td data-label="Grain">' ) );
		$this->assertSame( 2, substr_count( $out, '<td data-label="Calories">' ) );
		$this->assertSame( 2, substr_count( $out, '<td data-label="Day">' ) );
		$this->assertStringContainsString( '<th>Day</th>', $out, 'Headings are left alone' );
		$this->assertSame( $out, \Pazhamei\Storefront\MenuTable::label_cells( $out ), 'Running twice changes nothing' );

		$marked = \Pazhamei\Storefront\MenuTable::add_mark( $out, 'VEG' );
		$this->assertStringContainsString( '<figcaption class="wp-element-caption"><span class="pz-diet-mark pz-diet-mark--veg">', $marked );
		$this->assertSame( $marked, \Pazhamei\Storefront\MenuTable::add_mark( $marked, 'VEG' ), 'One mark only' );
		$this->assertSame( 2, substr_count( \Pazhamei\Storefront\MenuTable::add_mark( $out, 'MIXED' ), '<svg' ), 'Mixed: both marks' );
	}

	public function test_the_meals_rest_route_is_recognised(): void {
		foreach ( array( '/wp/v2/pz_meal', '/wp/v2/pz_meal/12', '/wp/v2/pz_meal/12/autosaves' ) as $route ) {
			$this->assertTrue( \Pazhamei\Admin\MealPostType::is_meal_route( $route ), $route );
		}
		foreach ( array( '/wp/v2/pages', '/wp/v2/pz_meals', '/pz/v1/me/schedule', '/wp/v2/types/pz_meal' ) as $route ) {
			$this->assertFalse( \Pazhamei\Admin\MealPostType::is_meal_route( $route ), $route );
		}
	}

	public function test_plan_card_lines_follow_the_cutoff_setting(): void {
		$this->assertSame( 'Skip or pause by 9:30 PM the day before', \Pazhamei\Domain\Plans::with_cutoff( 'Skip or pause by {cutoff} the day before', '9:30 PM' ) );
		foreach ( array( 'by 8 pm the', 'by 8pm the', 'by 8:00 PM the', 'by 8 p.m. the' ) as $typed ) {
			$this->assertSame( 'by 9:30 PM the', \Pazhamei\Domain\Plans::with_cutoff( $typed, '9:30 PM' ), $typed );
		}
		$this->assertSame( 'Serves 18 people', \Pazhamei\Domain\Plans::with_cutoff( 'Serves 18 people', '9:30 PM' ) );
		$this->assertStringContainsString( '{cutoff}', implode( ' ', \Pazhamei\Domain\Plans::all()['6-day']['includes'] ?? array( '{cutoff}' ) ) );
	}
}
