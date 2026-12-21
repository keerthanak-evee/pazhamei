<?php
/**
 * Tests for LunchMenu: the weekly menus on the signed-in Meals page.
 *
 * @package Pazhamei
 */

namespace Pazhamei\Tests;

use Pazhamei\Domain\LunchMenu;
use PHPUnit\Framework\TestCase;

/**
 * Week selector bounds, the five compartments, calories, photos and empty states.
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

	private static function plate(): array {
		return array( 'grain' => 1, 'protein' => 2, 'gravy' => 3, 'vegetables' => 4, 'finish' => 5 );
	}

	public function test_a_day_lists_the_five_compartments_in_tray_order_with_a_total(): void {
		$day = LunchMenu::day( '2026-12-21', 'VEG', array( 'finish' => 5, 'grain' => 1, 'gravy' => 3, 'protein' => 2, 'vegetables' => 4 ), self::meals(), 0 );

		$this->assertFalse( $day['empty'] );
		$this->assertSame( array( 1, 2, 3, 4, 5 ), array_column( $day['rows'], 'number' ) );
		$this->assertSame( array( 'Carbs', 'Protein', 'Gravy', 'Vegetables', 'Fruit / probiotic' ), array_column( $day['rows'], 'label' ) );
		$this->assertSame( array( 'Jeera rice', 'Chickpea sundal', 'Soya curry', 'Pumpkin poriyal', 'Papaya' ), array_column( $day['rows'], 'name' ) );
		$this->assertSame( 645, $day['total'], '270 + 175 + 135 + 65 + 0' );
		$this->assertSame( 'Chickpea sundal', $day['main'], 'The protein dish is the main dish' );
		$this->assertSame( array( 'Nuts' ), $day['contains'] );
		$this->assertSame( 'Monday', $day['weekday'] );
	}

	public function test_a_missing_dish_leaves_its_row_blank_and_a_day_with_no_meals_is_empty(): void {
		$day = LunchMenu::day( '2026-12-22', 'VEG', array( 'grain' => 1 ), self::meals(), 0 );
		$this->assertSame( '', $day['rows'][1]['name'] );
		$this->assertSame( 'Jeera rice', $day['main'], 'No protein: the first dish named' );

		$none = LunchMenu::day( '2026-12-22', 'VEG', array(), self::meals(), 0 );
		$this->assertTrue( $none['empty'] );
		$this->assertSame( 0, $none['total'] );
		$this->assertSame( '', $none['main'] );
	}

	public function test_weeks_are_the_published_ones_from_this_week_on(): void {
		$menus = array(
			'2026-12-14' => array( 'VEG' => self::plate() ), // Last week: not offered.
			'2026-12-22' => array( 'VEG' => self::plate() ),
			'2026-12-31' => array( 'VEG' => self::plate() ), // The week of 28 Dec.
			'2027-01-12' => array( 'NONVEG' => self::plate() ), // 11 Jan: a week with a gap before it.
		);
		$this->assertSame( array( '2026-12-21', '2026-12-28', '2027-01-11' ), LunchMenu::mondays( '2026-12-23', $menus ) );

		$weeks = LunchMenu::weeks( '2026-12-23', $menus, self::meals() );
		$this->assertSame( array( 'Week 1 of 3', 'Week 2 of 3', 'Week 3 of 3' ), array_column( $weeks, 'label' ), 'The selector counts only weeks that exist' );
		$this->assertSame( 'Week 1', $weeks[0]['title'] );
	}

	public function test_on_a_sunday_the_week_to_come_is_the_first_week(): void {
		$menus = array( '2026-12-22' => array( 'VEG' => self::plate() ) );
		$this->assertSame( array(), LunchMenu::mondays( '2026-12-27', $menus ), 'Sunday 27 Dec: the week of 21 Dec is over' );

		$menus['2026-12-29'] = array( 'VEG' => self::plate() );
		$this->assertSame( array( '2026-12-28' ), LunchMenu::mondays( '2026-12-27', $menus ) );
	}

	public function test_a_published_sunday_is_ignored(): void {
		$this->assertSame( array(), LunchMenu::mondays( '2026-12-21', array( '2026-12-27' => array( 'VEG' => self::plate() ) ) ) );
	}

	public function test_no_published_menu_gives_no_weeks(): void {
		$this->assertSame( array(), LunchMenu::weeks( '2026-12-21', array(), self::meals() ) );
	}

	public function test_the_week_selector_never_offers_more_than_the_limit(): void {
		$menus = array();
		for ( $i = 0; $i < 20; $i++ ) {
			$menus[ gmdate( 'Y-m-d', strtotime( '2026-12-21 +' . ( 7 * $i ) . ' days UTC' ) ) ] = array( 'VEG' => self::plate() );
		}
		$this->assertCount( LunchMenu::MAX_WEEKS, LunchMenu::mondays( '2026-12-21', $menus ) );
	}

	public function test_each_week_has_six_days_for_each_meal_type_with_its_own_photo(): void {
		$menus  = array( '2026-12-23' => array( 'VEG' => self::plate() ) );
		$photos = array( '2026-12-23' => array( 'VEG' => 77 ) );
		$weeks  = LunchMenu::weeks( '2026-12-21', $menus, self::meals(), $photos );

		$this->assertCount( 1, $weeks );
		$this->assertSame( array( 'VEG', 'NONVEG', 'MIXED' ), array_keys( $weeks[0]['types'] ) );
		foreach ( $weeks[0]['types'] as $days ) {
			$this->assertSame( array( 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday' ), array_column( $days, 'weekday' ) );
		}
		$this->assertSame( 77, $weeks[0]['types']['VEG'][2]['photoId'], 'Wednesday Veg' );
		$this->assertSame( 0, $weeks[0]['types']['VEG'][1]['photoId'] );
		$this->assertTrue( $weeks[0]['types']['NONVEG'][2]['empty'], 'Non-Veg has no menu: the friendly empty state' );
		$this->assertFalse( $weeks[0]['types']['VEG'][2]['empty'] );
	}
}
