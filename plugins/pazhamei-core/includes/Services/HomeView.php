<?php
/**
 * HomeView: everything the customer Dashboard page shows, worked out on the server.
 *
 * It builds on DashboardView (packs, pause, cut-off, calendar days) and adds
 * what the redesigned Dashboard needs: tomorrow's lunch card with the real
 * dated menu, the plan card numbers, the cut-off line and the next three
 * service days. Skip, undo, pause and resume are not done here: the buttons
 * call the existing REST routes (SkipService, PauseService).
 *
 * The Dashboard is the only place that shows dated menus. A date whose menu
 * is not published shows "Menu coming soon".
 *
 * Plain PHP: the menus and meals are passed in, so it is unit-tested.
 *
 * @package Pazhamei
 */

namespace Pazhamei\Services;

use Pazhamei\Domain\DayMeals;
use Pazhamei\Domain\DayStatus;
use Pazhamei\Domain\Dates;
use Pazhamei\Domain\LunchMix;
use Pazhamei\Domain\MealSlots;
use Pazhamei\Domain\MenuRotation;
use Pazhamei\Domain\PackStatus;
use Pazhamei\Repositories\DeliveryAreaRepository;
use Pazhamei\Repositories\MenuRepository;
use Pazhamei\Repositories\ProfileRepository;
use Pazhamei\Domain\MenuBoard;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The Dashboard page's data.
 */
final class HomeView {

	/** How many service days "Upcoming lunches" shows. */
	public const UPCOMING = 3;

	/** Words for the status chip on an upcoming day. */
	private const CHIPS = array(
		DayStatus::SCHEDULED   => 'Scheduled',
		DayStatus::SKIPPED     => 'Skipped',
		DayStatus::PAUSED      => 'Paused',
		DayStatus::LOCKED      => 'Locked',
		DayStatus::DELIVERED   => 'Delivered',
		DayStatus::UNCONFIRMED => 'Locked',
		DayStatus::FAILED      => 'Not delivered',
	);

	/**
	 * Build it for the live site: loads the published menus and meals for the days shown.
	 *
	 * @param Engine $engine      Engine.
	 * @param int    $customer_id Customer.
	 * @param string $window      Delivery window text, e.g. "by 11:30 AM".
	 * @return array<string, mixed>
	 */
	public static function live( Engine $engine, int $customer_id, string $window ): array {
		$days  = self::dates( $engine );
		$menus = MenuBoard::visible( MenuRepository::item_rows( $engine->today(), $days[ count( $days ) - 1 ] ) ); // From today: today's lunch can be the card.
		$ids   = array();
		foreach ( $menus as $types ) {
			foreach ( $types as $items ) {
				$ids = array_merge( $ids, array_values( $items ) );
			}
		}
		$view = self::build( $engine, $customer_id, $menus, $ids ? MealCatalog::get( $ids ) : array(), $window );
		$weeks = MenuService::rotation_weeks();
		if ( $weeks > 1 ) {
			$view['menuWeek'] = 'Menu week ' . MenuRotation::week_for( $days[0], MenuService::rotation_anchor(), $weeks ) . ' of ' . $weeks;
		}
		return $view;
	}

	/**
	 * The dates shown: the next service day from tomorrow, and the two after it.
	 *
	 * @param Engine $engine Engine.
	 * @return string[]
	 */
	public static function dates( Engine $engine ): array {
		return DayMeals::next_service_days( $engine->calendar(), Dates::add_days( $engine->today(), 1 ), self::UPCOMING );
	}

	/**
	 * Build the view.
	 *
	 * @param Engine                                         $engine      Engine.
	 * @param int                                            $customer_id Customer.
	 * @param array<string, array<string, array<string,int>>> $menus       Published menus: date => meal type => slot => meal ID.
	 * @param array<int, array<string, mixed>>               $meals       Meal details by ID (MealCatalog::get).
	 * @param string                                         $window      Delivery window text.
	 * @return array<string, mixed>
	 */
	public static function build( Engine $engine, int $customer_id, array $menus, array $meals, string $window ): array {
		$view    = DashboardView::build( $engine, $customer_id );
		$today   = $engine->today();
		$by_date = array_column( $view['days'], null, 'date' );
		$dates   = self::dates( $engine );
		$rows    = $engine->stores->schedule->for_customer( $customer_id );
		$qty     = array();
		foreach ( $engine->stores->subscriptions->for_customer( $customer_id ) as $pack ) {
			$qty[ $pack->id ] = $pack->quantity;
		}

		$days = array();
		foreach ( $dates as $date ) {
			$days[] = self::day( $engine, $date, $rows, $qty, $by_date[ $date ] ?? null, $menus, $meals, $view['pause'] );
		}

		// Today's lunch is the card until the kitchen marks it Delivered or Not delivered (and "Unconfirmed" at 23:30);
		// then it is the next service day. With no lunch today because it was skipped or paused, the next day
		// is shown with a "Today: skipped" or "Today: paused" line.
		$today_day = self::day( $engine, $today, $rows, $qty, $by_date[ $today ] ?? null, $menus, $meals, $view['pause'] );
		$due       = $view['hasPacks'] && $today_day['rows'] && in_array( $today_day['status'], array( DayStatus::SCHEDULED, DayStatus::LOCKED ), true );
		$note      = '';
		if ( ! $due && $view['hasPacks'] ) {
			$note = DayStatus::SKIPPED === $today_day['status'] ? 'Today: skipped' : ( DayStatus::PAUSED === $today_day['status'] ? 'Today: paused' : '' );
		}

		$hero = self::hero( $engine, $view, $due ? $today_day : $days[0], $today, $window, $note );
		return array(
			'today'     => $today,
			'todayText' => Dates::weekday_name( $today ) . ', ' . Dates::display( $today ),
			'hero'      => $hero,
			'plan'      => self::plan( $engine, $view ),
			'banner'    => self::banner( $engine, $view, $dates[0] ),
			'upcoming'  => $view['hasPacks'] ? $days : array(),
			'extraDays' => $due ? array( $today_day ) : array(), // Today's lunch has its own "View meals" popup.
			'window'    => $window,
			'menuWeek'  => '',
		);
	}

	/**
	 * One date for the Lunch calendar's side panel (same shape as the Dashboard's days).
	 *
	 * @param Engine                                          $engine      Engine.
	 * @param int                                             $customer_id Customer.
	 * @param string                                          $date        'Y-m-d'.
	 * @param array<string, array<string, array<string,int>>> $menus       Published menus.
	 * @param array<int, array<string, mixed>>                $meals       Meals by ID.
	 * @return array<string, mixed>
	 */
	public static function day_detail( Engine $engine, int $customer_id, string $date, array $menus, array $meals ): array {
		$view = DashboardView::build( $engine, $customer_id );
		$qty  = array();
		foreach ( $engine->stores->subscriptions->for_customer( $customer_id ) as $pack ) {
			$qty[ $pack->id ] = $pack->quantity;
		}
		$cal = array_column( $view['days'], null, 'date' )[ $date ] ?? null;
		return self::day( $engine, $date, $engine->stores->schedule->for_customer( $customer_id ), $qty, $cal, $menus, $meals, $view['pause'] );
	}

	/**
	 * One service day: status, the rows (one per meal type) and the five-dish detail.
	 *
	 * @param Engine                                         $engine  Engine.
	 * @param string                                         $date    'Y-m-d'.
	 * @param \Pazhamei\Domain\Day[]                          $rows    The customer's schedule rows.
	 * @param array<int, int>                                $qty     Pack ID => lunches a day.
	 * @param array<string, mixed>|null                      $cal     The DashboardView day for this date.
	 * @param array<string, array<string, array<string,int>>> $menus   Published menus.
	 * @param array<int, array<string, mixed>>               $meals   Meals by ID.
	 * @param array<string, mixed>|null                      $pause   The live pause (DashboardView), if any.
	 * @return array<string, mixed>
	 */
	private static function day( Engine $engine, string $date, array $rows, array $qty, ?array $cal, array $menus, array $meals, ?array $pause = null ): array {
		$same = array_values( array_filter( $rows, static fn( $row ): bool => $row->service_date === $date ) );
		$mix  = LunchMix::from_rows( $same, $qty );
		// One delivery a day (rule 5): every pack's row shares the day's status.
		$status = $same ? $same[0]->status : 'none';
		$locked = $engine->is_locked( $date );
		if ( DayStatus::SCHEDULED === $status && $locked ) {
			$status = DayStatus::LOCKED;
		}
		// An open-ended pause leaves no rows to show: the pause itself says the day is paused.
		if ( 'none' === $status && $pause && $pause['startDate'] <= $date && ( null === $pause['endDate'] || $pause['endDate'] >= $date ) ) {
			$status = DayStatus::PAUSED;
		}

		$lines = array();
		$ready = true;
		foreach ( $mix as $type => $count ) {
			$dishes = array();
			foreach ( $menus[ $date ][ $type ] ?? array() as $slot => $meal_id ) {
				if ( isset( $meals[ $meal_id ] ) ) {
					$dishes[] = array(
						'slot'      => MealSlots::is_slot( (string) $slot ) ? (string) $slot : '',
						'slotLabel' => MealSlots::label( (string) $slot ),
						'name'      => (string) $meals[ $meal_id ]['name'],
						'kcal'      => (int) ( $meals[ $meal_id ]['kcal'] ?? 0 ),
						'types'     => (array) ( $meals[ $meal_id ]['types'] ?? array() ),
					);
				}
			}
			$main    = DayMeals::main_dish( $dishes );
			$ready   = $ready && null !== $main;
			$lines[] = array(
				'type'   => $type,
				'label'  => LunchMix::SHORT[ $type ] ?? $type,
				'count'  => $count,
				'ready'  => null !== $main,
				'dish'   => $main ? $main['name'] : '',
				'kcal'   => DayMeals::box_kcal( $dishes ),
				'image'  => DayMeals::image_kind( $type, $dishes ),
				'dishes' => $dishes,
			);
		}

		return array(
			'date'        => $date,
			'weekday'     => Dates::weekday_name( $date ),
			'short'       => Dates::weekday_name( $date ) . ' ' . substr( Dates::display( $date ), 0, -5 ),
			'status'      => $status,
			'chip'        => self::CHIPS[ $status ] ?? 'No delivery',
			'locked'      => $locked,
			'canSkip'     => (bool) ( $cal['canSkip'] ?? false ),
			'canUndo'     => (bool) ( $cal['canUndo'] ?? false ),
			'lunches'     => LunchMix::total( $mix ),
			'rows'        => $lines,
			'menuReady'   => $lines && $ready,
			'display'     => $cal['display'] ?? Dates::weekday_name( $date ) . ' ' . Dates::display( $date ),
		);
	}

	/**
	 * Tomorrow's lunch card: which state it is in, and what it needs.
	 *
	 * States: scheduled, skipped, paused, queued (plan starts later), none (no lunches).
	 *
	 * @param Engine               $engine Engine.
	 * @param array<string, mixed> $view   DashboardView.
	 * @param array<string, mixed> $day    The first upcoming day.
	 * @param string               $today  Today.
	 * @param string               $window Delivery window.
	 * @return array<string, mixed>
	 */
	private static function hero( Engine $engine, array $view, array $day, string $today, string $window, string $today_note = '' ): array {
		unset( $engine );
		$queued = $view['queued'][0] ?? null;
		// A plan that starts after this day: a renewal waiting its turn, or a first plan with a later start date.
		$current = $view['current'];
		$starts  = $current && $current['startDate'] > $day['date'] ? $current : $queued;
		$state  = 'none';
		if ( DayStatus::PAUSED === $day['status'] || ( $view['canResume'] && $day['rows'] === array() ) ) {
			$state = 'paused';
		} elseif ( DayStatus::SKIPPED === $day['status'] ) {
			$state = 'skipped';
		} elseif ( $day['rows'] ) {
			$state = 'scheduled';
		} elseif ( $starts ) {
			$state = 'queued';
		}

		return array(
			'state'      => $state,
			'date'       => $day['date'],
			'display'    => $day['display'],
			'when'       => $day['short'] . ' · ' . ucfirst( $window ),
			'title'      => DayMeals::title( $day['date'], $today ),
			'day'        => $day,
			'todayNote'  => $today_note,
			'pauseText'  => $view['pause']['text'] ?? '',
			'queuedText' => $starts ? ( $starts['startDate'] ? 'Your plan starts ' . Dates::weekday_name( $starts['startDate'] ) . ' ' . Dates::display( $starts['startDate'] ) . '.' : 'Your plan starts after you resume.' ) : '',
		);
	}

	/**
	 * The "My plan" card.
	 *
	 * @param Engine               $engine Engine.
	 * @param array<string, mixed> $view   DashboardView.
	 * @return array<string, mixed>|null Null when there is no current or queued plan.
	 */
	private static function plan( Engine $engine, array $view ): ?array {
		$pack   = $view['current'];
		$queued = $view['queued'][0] ?? null;
		if ( ! $pack && ! $queued ) {
			return null;
		}
		$shown = $pack ?? $queued;
		$left  = (int) $shown['left'];
		$mix   = (array) $shown['mix'];
		$parts = array();
		foreach ( $mix as $type => $count ) {
			$parts[] = ( $count * $left ) . ' ' . ( LunchMix::SHORT[ $type ] ?? $type );
		}
		$status = 'Active';
		if ( ! $pack || ( $pack['startDate'] && $pack['startDate'] > $view['today'] ) ) {
			$status = $shown['startDate'] ? 'Starts ' . Dates::display( $shown['startDate'] ) : 'Starts after you resume';
		} elseif ( PackStatus::PAUSED === $pack['status'] || $view['pause'] ) {
			$status = 'Paused';
		}

		return array(
			'status'      => $status,
			'paused'      => 'Paused' === $status,
			'plan'        => $shown['name'],
			'summary'     => $shown['label'] . ( '' !== $shown['label'] ? ' · ' : '' ) . LunchMix::total( $mix ) . ( 1 === LunchMix::total( $mix ) ? ' lunch' : ' lunches' ) . ' per day',
			'daysLeft'    => $left,
			'used'        => (int) $shown['eaten'],
			'total'       => (int) $shown['total'],
			'mealsLeft'   => $left * LunchMix::total( $mix ),
			'mealsMix'    => implode( ' + ', $parts ),
			'lastDelivery' => $shown['endDate'] ? Dates::display( $shown['endDate'] ) : '',
			'perType'    => array_map( static fn( int $count ): int => $count * $left, $mix ),
			'delivered'  => (int) $shown['eaten'] * LunchMix::total( $mix ),
			'totalMeals' => (int) $shown['total'] * LunchMix::total( $mix ),
			'nextDelivery' => self::next_delivery( $view['days'], $view['today'] ),
			'nextStart'  => self::next_start( $engine, $shown ),
			'nextPlan'    => $pack && $queued && $queued['startDate'] ? 'Next plan starts ' . Dates::display( $queued['startDate'] ) : '',
			'canPause'    => (bool) $view['canPause'],
			'canResume'   => (bool) $view['canResume'],
			'pauseStarts' => $view['pauseStarts'],
			'hasCurrent'  => null !== $pack,
		);
	}

	/**
	 * The next day after today that has a lunch coming, e.g. "Mon 28 Dec" ('' when none).
	 *
	 * @param array<int, array<string, mixed>> $days  DashboardView days.
	 * @param string                           $today Today.
	 */
	private static function next_delivery( array $days, string $today ): string {
		foreach ( $days as $day ) {
			if ( $day['date'] > $today && in_array( $day['kind'], array( DayStatus::SCHEDULED, DayStatus::LOCKED ), true ) ) {
				return Dates::weekday_name( $day['date'] ) . ' ' . substr( Dates::display( $day['date'] ), 0, -5 );
			}
		}
		return '';
	}

	/**
	 * When the next plan would start: the queued plan's date, or the service day after this plan ends.
	 *
	 * @param Engine               $engine Engine.
	 * @param array<string, mixed> $pack   The plan shown.
	 */
	private static function next_start( Engine $engine, array $pack ): string {
		if ( ! $pack['endDate'] ) {
			return '';
		}
		return Dates::display( $engine->calendar()->next_service_day_after( $pack['endDate'] ) );
	}

	/**
	 * The cut-off banner. Shown with a current plan only.
	 *
	 * @param Engine               $engine   Engine.
	 * @param array<string, mixed> $view     DashboardView.
	 * @param string               $next_day The next service day from tomorrow.
	 * @return array<string, mixed>|null
	 */
	private static function banner( Engine $engine, array $view, string $next_day ): ?array {
		if ( ! $view['current'] ) {
			return null;
		}
		$after = $engine->calendar()->first_service_day_from( $engine->first_unlocked() );
		$line  = DayMeals::cutoff_line( $engine->cutoff(), $engine->now(), $next_day, $after, $view['cutoff']['timeRaw'] );
		return $line + array( 'paused' => (bool) $view['pause'] );
	}
	/**
	 * Where the customer is delivered, for the greeting: the area of their pincode from
	 * Delivery areas, then the city of their delivery address ("Porur, Chennai").
	 *
	 * @param int $customer_id Customer.
	 */
	public static function area( int $customer_id ): string {
		$profile = ( new ProfileRepository() )->get( $customer_id );
		$pincode = (string) ( $profile['pincode'] ?? '' );
		$area    = '';
		if ( '' !== $pincode ) {
			$row  = ( new DeliveryAreaRepository() )->find_by_pincode( $pincode );
			$area = $row ? (string) $row['area'] : '';
		}
		$city = trim( (string) get_user_meta( $customer_id, 'billing_city', true ) );
		return implode( ', ', array_filter( array( $area, $city ) ) );
	}

}
