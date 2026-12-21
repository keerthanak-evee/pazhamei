<?php
/**
 * Tests for LunchMenu: the rotation menu on the signed-in Meals page.
 *
 * @package Pazhamei
 */

namespace Pazhamei\Tests;

use Pazhamei\Domain\LunchMenu;
use PHPUnit\Framework\TestCase;

/**
 * Reads the template, never dates; the five compartments, calories, photos.
 */
final class LunchMenuTest extends TestCase {

	/** Meals by ID: a dish with its calories. */
	private static function meals(): array {
		return array(
			1 => array( 'name' => 'Jeera rice', 'kcal' => 270, 'contains' => array() ),
			2 => array( 'name' => 'Chickpea sundal', 'kcal' => 175, 'contains' => array( 'Nuts' ) ),
			3 => array( 'name' => 'Soya curry', 'kcal' => 135, 'contains' => array() ),
			4 => array( 'name' => 'Pumpkin poriyal', 'kcal' => 65, 'contains' => array( 'Nuts' ) ),
			5 => array( 'name' => 'Papaya', 'kcal' => 0, 'contains' => array() ),
		);
	}

	/** Template cells for one rotation week, weekday and meal type: the five dishes. */
	private static function cells( int $week, int $weekday, string $type ): array {
		$out = array();
		foreach ( array( 'grain' => 1, 'protein' => 2, 'gravy' => 3, 'vegetables' => 4, 'finish' => 5 ) as $slot => $meal ) {
			$out[] = array( 'rotation_week' => $week, 'weekday' => $weekday, 'meal_type' => $type, 'slot' => $slot, 'meal_id' => $meal );
		}
		return $out;
	}

	public function test_a_day_lists_the_five_compartments_in_tray_order_with_a_total(): void {
		$day = LunchMenu::day( 1, array( 'finish' => 5, 'grain' => 1, 'gravy' => 3, 'protein' => 2, 'vegetables' => 4 ), self::meals(), 0 );

		$this->assertFalse( $day['empty'] );
		$this->assertSame( array( 1, 2, 3, 4, 5 ), array_column( $day['rows'], 'number' ) );
		$this->assertSame( array( 'Carbs', 'Protein', 'Gravy', 'Vegetables', 'Fruit / probiotic' ), array_column( $day['rows'], 'label' ) );
		$this->assertSame( array( 'Jeera rice', 'Chickpea sundal', 'Soya curry', 'Pumpkin poriyal', 'Papaya' ), array_column( $day['rows'], 'name' ) );
		$this->assertSame( 645, $day['total'], '270 + 175 + 135 + 65 + 0' );
		$this->assertSame( 'Chickpea sundal', $day['main'], 'The protein dish is the main dish' );
		$this->assertSame( array( 'Nuts' ), $day['contains'] );
		$this->assertSame( 'Monday', $day['weekday'] );
	}

	public function test_a_missing_dish_leaves_its_row_blank_and_a_day_with_no_dishes_is_empty(): void {
		$day = LunchMenu::day( 2, array( 'grain' => 1 ), self::meals(), 0 );
		$this->assertSame( '', $day['rows'][1]['name'] );
		$this->assertSame( 'Jeera rice', $day['main'], 'No protein: the first dish named' );

		$none = LunchMenu::day( 2, array(), self::meals(), 0 );
		$this->assertTrue( $none['empty'] );
		$this->assertSame( 0, $none['total'] );
		$this->assertSame( '', $none['main'] );
	}

	public function test_the_weeks_are_the_rotation_weeks_that_have_dishes_numbered_one_of_n(): void {
		$cells = array_merge( self::cells( 1, 1, 'VEG' ), self::cells( 2, 3, 'NONVEG' ), self::cells( 4, 6, 'MIXED' ) );
		$weeks = LunchMenu::weeks( $cells, self::meals() );

		$this->assertSame( array( 1, 2, 4 ), LunchMenu::rotation_weeks( $cells ) );
		$this->assertSame( array( 'Week 1 of 3', 'Week 2 of 3', 'Week 3 of 3' ), array_column( $weeks, 'label' ), 'Numbered in order, counting only weeks that have dishes' );
		$this->assertSame( 'Week 3', $weeks[2]['title'] );
	}

	public function test_it_shows_data_from_the_template_alone_and_never_a_date(): void {
		// No dated menu exists anywhere in this test: only template cells.
		$weeks = LunchMenu::weeks( self::cells( 1, 1, 'VEG' ), self::meals() );
		$this->assertCount( 1, $weeks );
		$this->assertFalse( $weeks[0]['types']['VEG'][0]['empty'], 'The template is enough to show a lunch' );

		$json = (string) json_encode( $weeks );
		$this->assertDoesNotMatchRegularExpression( '/\b20\d\d-\d\d-\d\d\b/', $json, 'No dates in the data' );
		$this->assertStringNotContainsString( 'range', $json );
		$this->assertDoesNotMatchRegularExpression( '/this week/i', $json );
	}

	public function test_the_page_never_reads_dated_menus(): void {
		$view = (string) file_get_contents( dirname( __DIR__ ) . '/includes/Services/LunchMenuView.php' );
		$code = (string) preg_replace( '#/\*.*?\*/#s', '', $view ); // Leave out the comments.
		foreach ( array( 'item_rows', 'menus_between', 'MenuBoard', 'menu_photos', 'Dates::', '->today' ) as $dated ) {
			$this->assertStringNotContainsString( $dated, $code, "The Meals page reads the template, not {$dated}" );
		}
		$this->assertStringContainsString( 'template_cells', $code );
		$this->assertStringContainsString( 'template_photos', $code );

		$block = (string) file_get_contents( dirname( __DIR__ ) . '/blocks/lunch-menu/render.php' ) . (string) file_get_contents( dirname( __DIR__ ) . '/blocks/lunch-menu/view.js' );
		$this->assertDoesNotMatchRegularExpression( '/this week|next week|\.today|\.range/i', $block, 'No "this week" wording or dates on the page' );
	}

	public function test_no_template_gives_no_weeks(): void {
		$this->assertSame( array(), LunchMenu::weeks( array(), self::meals() ) );
	}

	public function test_each_week_has_six_days_for_each_meal_type_with_its_own_photo(): void {
		$cells  = self::cells( 1, 3, 'VEG' );
		$photos = array( 1 => array( 3 => array( 'VEG' => 77 ) ) );
		$weeks  = LunchMenu::weeks( $cells, self::meals(), $photos );

		$this->assertSame( array( 'VEG', 'NONVEG', 'MIXED' ), array_keys( $weeks[0]['types'] ) );
		foreach ( $weeks[0]['types'] as $days ) {
			$this->assertSame( array( 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday' ), array_column( $days, 'weekday' ) );
		}
		$this->assertSame( 77, $weeks[0]['types']['VEG'][2]['photoId'], 'Wednesday Veg' );
		$this->assertSame( 0, $weeks[0]['types']['VEG'][1]['photoId'] );
		$this->assertTrue( $weeks[0]['types']['NONVEG'][2]['empty'], 'A day without dishes says so' );
		$this->assertFalse( $weeks[0]['types']['VEG'][2]['empty'] );
	}
}
