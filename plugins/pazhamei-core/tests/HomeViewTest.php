<?php
/**
 * Tests for HomeView and DayMeals: what the redesigned Dashboard shows.
 *
 * Clock: Wednesday 2 Dec 2026, 10:00 IST unless a test moves it.
 * Packs start on Monday 30 Nov.
 *
 * @package Pazhamei
 */

namespace Pazhamei\Tests;

use Pazhamei\Domain\DayMeals;
use Pazhamei\Services\HomeView;
use Pazhamei\Tests\Fakes\TestKit;
use PHPUnit\Framework\TestCase;

/**
 * Next three service days, the lunch card states, the cut-off line, menus.
 */
final class HomeViewTest extends TestCase {

	private TestKit $kit;

	protected function setUp(): void {
		// Packs are bought on Friday 27 Nov (so they start on Monday 30 Nov); the clock then moves to Wednesday.
		$this->kit = new TestKit( '2026-11-27 10:00:00' );
	}

	/** Move the clock to the day the Dashboard is opened. */
	private function open_on( string $now = '2026-12-02 10:00:00' ): void {
		$this->kit->at( $now );
	}

	/**
	 * A small published menu: Veg and Non-Veg boxes for Thu 3 Dec.
	 *
	 * @return array{0: array<string, mixed>, 1: array<int, array<string, mixed>>}
	 */
	private function menus(): array {
		$menus = array(
			'2026-12-03' => array(
				'VEG'    => array(
					'grain'   => 1,
					'protein' => 2,
					'gravy'   => 3,
				),
				'NONVEG' => array(
					'grain'   => 1,
					'protein' => 4,
				),
				'MIXED'  => array(
					'grain'   => 1,
					'protein' => 4,
				),
			),
		);
		$meals = array(
			1 => array(
				'name'  => 'Jeera Rice',
				'kcal'  => 270,
				'types' => array( 'VEG', 'NONVEG', 'MIXED' ),
			),
			2 => array(
				'name'  => 'Konda Kadalai Sundal',
				'kcal'  => 175,
				'types' => array( 'VEG', 'MIXED' ),
			),
			3 => array(
				'name'  => 'Soya Curry',
				'kcal'  => 135,
				'types' => array( 'VEG', 'MIXED' ),
			),
			4 => array(
				'name'  => 'Chicken Tikka',
				'kcal'  => 405,
				'types' => array( 'NONVEG', 'MIXED' ),
			),
		);
		return array( $menus, $meals );
	}

	/**
	 * Set the status of a customer's rows for today (what the kitchen's marks and the 23:30 close do).
	 *
	 * @param int    $customer Customer.
	 * @param string $status   delivered, failed or unconfirmed.
	 */
	private function mark_today( int $customer, string $status ): void {
		$today = $this->kit->engine->today();
		foreach ( $this->kit->stores->schedule->for_customer( $customer ) as $day ) {
			if ( $day->service_date === $today && in_array( $day->status, array( 'scheduled', 'locked' ), true ) ) {
				$this->kit->stores->schedule->update( $day->id, array( 'status' => $status ) );
			}
		}
	}

	/**
	 * Build the view. By default today's lunch is already delivered, so the card shows the next service day
	 * (the tests below that are about "tomorrow"); pass $today_done = false to leave today's lunch pending.
	 */
	private function build( int $customer = 7, bool $menus = false, bool $today_done = true ): array {
		if ( $this->kit->now->format( 'Y-m-d' ) === '2026-11-27' ) {
			$this->open_on();
		}
		if ( $today_done ) {
			$this->mark_today( $customer, 'delivered' );
		}
		list( $m, $meals ) = $menus ? $this->menus() : array( array(), array() );
		return HomeView::build( $this->kit->engine, $customer, $m, $meals, 'by 11:30 AM' );
	}

	public function test_shows_only_the_next_three_service_days(): void {
		$this->kit->buy( 7, 'D26', 'VEG', '2026-11-30' );
		$view = $this->build();

		$this->assertSame( array( '2026-12-03', '2026-12-04', '2026-12-05' ), array_column( $view['upcoming'], 'date' ) );
	}

	public function test_sundays_are_skipped_and_the_title_names_the_day(): void {
		$this->kit->buy( 7, 'D26', 'VEG', '2026-11-30' );
		$this->kit->at( '2026-12-05 10:00:00' ); // Saturday: tomorrow is Sunday.
		$view = $this->build();

		$this->assertSame( array( '2026-12-07', '2026-12-08', '2026-12-09' ), array_column( $view['upcoming'], 'date' ) );
		$this->assertSame( 'Monday’s lunch', $view['hero']['title'] );
		$this->assertSame( 'Mon 7 Dec · By 11:30 AM', $view['hero']['when'] );
	}

	public function test_title_is_tomorrow_when_the_day_is_tomorrow(): void {
		$this->kit->buy( 7, 'D26', 'VEG', '2026-11-30' );
		$view = $this->build();

		$this->assertSame( 'Tomorrow’s lunch', $view['hero']['title'] );
		$this->assertSame( 'scheduled', $view['hero']['state'] );
		$this->assertSame( 'Scheduled', $view['upcoming'][0]['chip'] );
		$this->assertTrue( $view['upcoming'][0]['canSkip'] );
	}

	public function test_a_published_menu_gives_the_main_dish_and_kcal(): void {
		$this->kit->buy( 7, 'D26', 'VEG', '2026-11-30' );
		$row = $this->build( 7, true )['hero']['day']['rows'][0];

		$this->assertSame( 'Konda Kadalai Sundal', $row['dish'], 'The protein is the main dish' );
		$this->assertSame( 580, $row['kcal'], '270 + 175 + 135' );
		$this->assertSame( 'veg', $row['image'] );
		$this->assertCount( 3, $row['dishes'] );
		$this->assertSame( 'Protein', $row['dishes'][1]['slotLabel'] );
	}

	public function test_a_day_with_no_published_menu_says_so(): void {
		$this->kit->buy( 7, 'D26', 'VEG', '2026-11-30' );
		$day = $this->build()['hero']['day'];

		$this->assertFalse( $day['menuReady'] );
		$this->assertFalse( $day['rows'][0]['ready'] );
		$this->assertSame( '', $day['rows'][0]['dish'] );
	}

	public function test_one_row_per_meal_type_with_its_count(): void {
		$this->kit->buy_order( 7, 'D6', array( 'VEG' => 2, 'NONVEG' => 1 ), '2026-11-30' );
		$view = $this->build( 7, true );
		$rows = $view['hero']['day']['rows'];

		$this->assertSame( array( 'Veg', 'Non-Veg' ), array_column( $rows, 'label' ) );
		$this->assertSame( array( 2, 1 ), array_column( $rows, 'count' ) );
		$this->assertSame( 'Chicken Tikka', $rows[1]['dish'] );
		$this->assertSame( 'nonveg', $rows[1]['image'] );
		$this->assertSame( '3 lunches per day', substr( $view['plan']['summary'], -17 ) );
	}

	public function test_plan_numbers(): void {
		$this->kit->buy_order( 7, 'D6', array( 'VEG' => 2, 'NONVEG' => 1 ), '2026-11-30' );
		$plan = $this->build()['plan'];

		$this->assertSame( 'Active', $plan['status'] );
		$this->assertSame( 6, $plan['total'] );
		$this->assertSame( 0, $plan['used'], 'Days are counted as used by the nightly jobs' );
		$this->assertSame( $plan['daysLeft'] * 3, $plan['mealsLeft'] );
		$this->assertSame( ( $plan['daysLeft'] * 2 ) . ' Veg + ' . $plan['daysLeft'] . ' Non-Veg', $plan['mealsMix'] );
		$this->assertSame( '5 Dec 2026', $plan['lastDelivery'] );
		$this->assertSame( '', $plan['nextPlan'] );
	}

	public function test_a_queued_renewal_is_mentioned(): void {
		$this->kit->buy( 7, 'D6', 'VEG', '2026-11-30' );
		$this->kit->buy( 7, 'D6', 'NONVEG', '2026-11-30' );
		$plan = $this->build()['plan'];

		$this->assertSame( 'Next plan starts 7 Dec 2026', $plan['nextPlan'] );
	}

	public function test_skip_shows_undo_until_the_cutoff(): void {
		$this->kit->buy( 7, 'D26', 'VEG', '2026-11-30' );
		$this->kit->engine->skips()->skip( 7, '2026-12-03', $this->kit->customer( 7 ) );
		$view = $this->build();

		$this->assertSame( 'skipped', $view['hero']['state'] );
		$this->assertTrue( $view['hero']['day']['canUndo'] );
		$this->assertFalse( $view['hero']['day']['canSkip'] );
		$this->assertSame( 'Skipped', $view['upcoming'][0]['chip'] );
	}

	public function test_after_the_cutoff_the_day_is_locked_and_has_no_buttons(): void {
		$this->kit->buy( 7, 'D26', 'VEG', '2026-11-30' );
		$this->kit->at( '2026-12-02 20:01:00' );
		$view = $this->build();

		$this->assertSame( 'scheduled', $view['hero']['state'] );
		$this->assertTrue( $view['hero']['day']['locked'] );
		$this->assertFalse( $view['hero']['day']['canSkip'] );
		$this->assertSame( 'Locked', $view['upcoming'][0]['chip'] );
		$this->assertTrue( $view['banner']['closed'] );
		$this->assertSame( 'Changes for Thursday are closed. Next changes close tomorrow at 8 pm.', $view['banner']['text'] );
	}

	public function test_banner_counts_down_to_8_pm_today(): void {
		$this->kit->buy( 7, 'D26', 'VEG', '2026-11-30' );
		$banner = $this->build()['banner'];

		$this->assertFalse( $banner['closed'] );
		$this->assertSame( 'Changes close at 8 pm today', $banner['text'] );
		$this->assertSame( 36000, $banner['secondsLeft'] );
		$this->assertSame( '10 hours left', $banner['hoursLeft'] );
	}

	public function test_on_saturday_the_banner_is_about_monday(): void {
		$this->kit->buy( 7, 'D26', 'VEG', '2026-11-30' );
		$this->kit->at( '2026-12-05 10:00:00' );
		$banner = $this->build()['banner'];

		$this->assertSame( 'Changes for Monday close at 8 pm on Sunday', $banner['text'] );
	}

	public function test_a_paused_plan_offers_resume(): void {
		$this->kit->buy( 7, 'D26', 'VEG', '2026-11-30' );
		$this->kit->engine->pauses()->pause( 7, '2026-12-03', null, $this->kit->customer( 7 ) );
		$view = $this->build();

		$this->assertSame( 'paused', $view['hero']['state'] );
		$this->assertTrue( $view['plan']['canResume'] );
		$this->assertSame( 'Paused', $view['plan']['status'] );
		$this->assertSame( 'Paused', $view['upcoming'][0]['chip'] );
		$this->assertNotSame( '', $view['hero']['pauseText'] );
	}

	public function test_no_plan_shows_the_empty_state(): void {
		$view = $this->build( 99 );

		$this->assertSame( 'none', $view['hero']['state'] );
		$this->assertNull( $view['plan'] );
		$this->assertNull( $view['banner'] );
		$this->assertSame( array(), $view['upcoming'] );
	}

	public function test_a_plan_that_starts_later_says_when(): void {
		$this->kit->buy( 7, 'D6', 'VEG', '2026-12-14' );
		$view = $this->build();

		$this->assertSame( 'queued', $view['hero']['state'] );
		$this->assertSame( 'Your plan starts Mon 14 Dec 2026.', $view['hero']['queuedText'] );
		$this->assertSame( 'Starts 14 Dec 2026', $view['plan']['status'] );
	}

	public function test_a_kitchen_holiday_is_not_one_of_the_three_days(): void {
		$this->kit->buy( 7, 'D26', 'VEG', '2026-11-30' );
		$this->kit->engine->holidays()->add( '2026-12-04', 'Test holiday', $this->kit->admin(), true );
		$view = $this->build();

		$this->assertSame( array( '2026-12-03', '2026-12-05', '2026-12-07' ), array_column( $view['upcoming'], 'date' ) );
	}

	public function test_mixed_uses_the_nonveg_picture_only_when_its_main_dish_is_nonveg(): void {
		$veg    = array( array( 'slot' => 'protein', 'types' => array( 'VEG', 'MIXED' ) ) );
		$nonveg = array( array( 'slot' => 'protein', 'types' => array( 'NONVEG', 'MIXED' ) ) );

		$this->assertSame( 'veg', DayMeals::image_kind( 'MIXED', $veg ) );
		$this->assertSame( 'nonveg', DayMeals::image_kind( 'MIXED', $nonveg ) );
		$this->assertSame( 'veg', DayMeals::image_kind( 'MIXED', array() ), 'No menu yet: the Veg picture' );
		$this->assertSame( 'nonveg', DayMeals::image_kind( 'NONVEG', $veg ) );
		$this->assertSame( 'veg', DayMeals::image_kind( 'VEG', $nonveg ) );
	}

	public function test_clock_words(): void {
		$this->assertSame( '8 pm', DayMeals::clock( '20:00' ) );
		$this->assertSame( '8:30 pm', DayMeals::clock( '20:30' ) );
		$this->assertSame( '1 hour left', DayMeals::hours_left( 3600 ) );
		$this->assertSame( '45 minutes left', DayMeals::hours_left( 2700 ) );
	}
	public function test_plan_card_has_the_subscriptions_numbers(): void {
		$this->kit->buy_order( 7, 'D6', array( 'VEG' => 2, 'NONVEG' => 1 ), '2026-11-30' );
		$plan = $this->build()['plan'];

		$this->assertSame( array( 'VEG' => $plan['daysLeft'] * 2, 'NONVEG' => $plan['daysLeft'] ), $plan['perType'] );
		$this->assertSame( 18, $plan['totalMeals'], '6 days of 3 lunches' );
		$this->assertSame( 'Thu 3 Dec', $plan['nextDelivery'] );
		$this->assertSame( '7 Dec 2026', $plan['nextStart'], 'The service day after Saturday 5 Dec' );
	}

	public function test_the_area_in_the_kitchen_list_comes_from_delivery_areas_and_the_landmark_is_separate(): void {
		$address = array( 'area' => 'Porur', 'landmark' => 'Opposite Saravana Stores', 'address_2' => 'Opposite Saravana Stores', 'city' => 'Chennai', 'postcode' => '600116' );

		$this->assertSame( 'Porur, 600116', \Pazhamei\Services\KitchenService::area( $address ) );
		$this->assertSame( '600116', \Pazhamei\Services\KitchenService::area( array( 'landmark' => 'Near the park', 'address_2' => 'Near the park', 'postcode' => '600116' ) ), 'A landmark is never the area' );
		$this->assertSame( 'Adyar, 600020', \Pazhamei\Services\KitchenService::area( array( 'address_2' => 'Adyar', 'postcode' => '600020' ) ), 'Older snapshots keep their locality' );
	}


	/* ---------- Today's lunch (owner rule, 22 Dec 2026) ---------- */

	public function test_todays_lunch_is_the_card_until_it_is_marked(): void {
		$this->kit->buy( 7, 'D26', 'VEG', '2026-11-30' );
		$view = $this->build( 7, false, false ); // Wed 2 Dec 10:00, today's lunch still pending.

		$this->assertSame( 'Today’s lunch', $view['hero']['title'] );
		$this->assertSame( 'scheduled', $view['hero']['state'] );
		$this->assertSame( '2026-12-02', $view['hero']['day']['date'] );
		$this->assertSame( 'Locked', $view['hero']['day']['chip'] );
		$this->assertFalse( $view['hero']['day']['canSkip'], 'today is past its cut-off' );
		$this->assertSame( '', $view['hero']['todayNote'] );
		$this->assertSame( array( '2026-12-02' ), array_column( $view['extraDays'], 'date' ), 'today has its own View meals popup' );
		$this->assertSame( array( '2026-12-03', '2026-12-04', '2026-12-05' ), array_column( $view['upcoming'], 'date' ), 'Upcoming starts tomorrow' );
	}

	public function test_after_delivered_or_not_delivered_the_card_moves_to_the_next_service_day(): void {
		foreach ( array( 'delivered', 'failed', 'unconfirmed' ) as $status ) {
			$kit = new TestKit( '2026-11-27 10:00:00' );
			$kit->buy( 7, 'D26', 'VEG', '2026-11-30' );
			$kit->at( '2026-12-02 10:00:00' );
			foreach ( $kit->stores->schedule->for_customer( 7 ) as $day ) {
				if ( '2026-12-02' === $day->service_date ) {
					$kit->stores->schedule->update( $day->id, array( 'status' => $status ) );
				}
			}
			$view = HomeView::build( $kit->engine, 7, array(), array(), 'by 11:30 AM' );

			$this->assertSame( 'Tomorrow’s lunch', $view['hero']['title'], $status );
			$this->assertSame( array(), $view['extraDays'], $status );
		}
	}

	public function test_a_skipped_today_shows_the_next_lunch_with_a_today_note(): void {
		$this->kit->buy( 7, 'D26', 'VEG', '2026-11-30' );
		$this->kit->at( '2026-12-01 10:00:00' );
		$this->kit->engine->skips()->skip( 7, '2026-12-02', $this->kit->customer( 7 ) );
		$this->kit->at( '2026-12-02 10:00:00' );
		$view = HomeView::build( $this->kit->engine, 7, array(), array(), 'by 11:30 AM' );

		$this->assertSame( 'Today: skipped', $view['hero']['todayNote'] );
		$this->assertSame( 'Tomorrow’s lunch', $view['hero']['title'] );
		$this->assertSame( 'scheduled', $view['hero']['state'] );
	}

	public function test_a_paused_today_shows_the_next_lunch_with_a_today_note(): void {
		$this->kit->buy( 7, 'D26', 'VEG', '2026-11-30' );
		$this->kit->at( '2026-12-01 10:00:00' );
		$this->kit->engine->pauses()->pause( 7, '2026-12-02', '2026-12-02', $this->kit->customer( 7 ) ); // Paused for Wednesday only.
		$this->kit->at( '2026-12-02 10:00:00' );
		$view = HomeView::build( $this->kit->engine, 7, array(), array(), 'by 11:30 AM' );

		$this->assertSame( 'Today: paused', $view['hero']['todayNote'] );
		$this->assertSame( 'Tomorrow’s lunch', $view['hero']['title'] );
	}

	public function test_a_customer_with_no_lunch_today_has_no_note(): void {
		$view = $this->build( 99, false, false );

		$this->assertSame( '', $view['hero']['todayNote'] );
		$this->assertSame( 'none', $view['hero']['state'] );
	}
}
