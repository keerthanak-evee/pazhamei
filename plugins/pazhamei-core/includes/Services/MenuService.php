<?php
/**
 * MenuService: every change to menus, each one written to the change log
 * (entity "menu" or "menu_template").
 *
 * - generate_drafts(): template → drafts for the next weeks (Domain\MenuDrafts).
 *   Used by the "Generate drafts" button and the Saturday 10:00 job.
 * - save_template_week() / copy_template_week(): the weekly template grid.
 * - save_day(): edit one date's menu for a meal type (creates it if missing).
 * - publish() / unpublish(): what customers see (Domain\MenuBoard).
 * - swap(): replace an unavailable meal on chosen future menus (Domain\MealSwap).
 *
 * @package Pazhamei
 */

namespace Pazhamei\Services;

use Pazhamei\Domain\Actor;
use Pazhamei\Domain\Dates;
use Pazhamei\Domain\MealSlots;
use Pazhamei\Domain\MealSwap;
use Pazhamei\Domain\MenuBoard;
use Pazhamei\Domain\MenuDrafts;
use Pazhamei\Domain\MenuRotation;
use Pazhamei\Domain\Plans;
use Pazhamei\Domain\RuleViolation;
use Pazhamei\Repositories\MenuRepository;
use Pazhamei\Settings;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Menu actions.
 */
final class MenuService {

	/** How many weeks ahead "Generate drafts" and the Saturday job cover. */
	public const WEEKS_AHEAD = 2;

	private Engine $engine;

	/**
	 * Constructor.
	 *
	 * @param Engine $engine Engine (clock, calendar, change log).
	 */
	public function __construct( Engine $engine ) {
		$this->engine = $engine;
	}

	/** Rotation weeks setting (1 to 4). */
	public static function rotation_weeks(): int {
		return MenuRotation::clamp_weeks( Settings::get( 'menu_rotation_weeks' ) );
	}

	/** Rotation anchor setting. */
	public static function rotation_anchor(): string {
		return (string) Settings::get( 'menu_rotation_anchor' );
	}

	/**
	 * The Monday of next week and the weeks after it: drafts cover these weeks.
	 *
	 * @return string[] Service dates (holidays and Sundays left out).
	 */
	public function draft_dates(): array {
		$monday   = Dates::add_days( MenuRotation::monday( $this->engine->today() ), 7 );
		$calendar = $this->engine->calendar();
		$dates    = array();
		for ( $i = 0; $i < 7 * self::WEEKS_AHEAD; $i++ ) {
			$date = Dates::add_days( $monday, $i );
			if ( $calendar->is_service_day( $date ) ) {
				$dates[] = $date;
			}
		}
		return $dates;
	}

	/**
	 * Create drafts from the template for the next weeks. Existing menus are
	 * never touched, so it is safe to run again.
	 *
	 * @param Actor $actor Who (or the system job).
	 * @return int Menus created.
	 */
	public function generate_drafts( Actor $actor ): int {
		$dates = $this->draft_dates();
		if ( ! $dates ) {
			return 0;
		}
		$existing = array();
		foreach ( MenuRepository::menus_between( $dates[0], end( $dates ) ) as $menu ) {
			$existing[ $menu['menu_date'] ][ $menu['meal_type'] ] = true;
		}
		$plan = MenuDrafts::plan( $dates, MenuRepository::template_cells(), $existing, self::rotation_anchor(), self::rotation_weeks(), MealCatalog::unavailable_ids(), MenuRepository::template_photos() );

		$created = 0;
		foreach ( $plan as $menu ) {
			$id = MenuRepository::create( $menu['date'], $menu['meal_type'], MenuBoard::DRAFT, $menu['items'], $this->engine->stamp(), $actor->id, (int) $menu['photo_id'] );
			if ( $id > 0 ) {
				++$created;
				$this->engine->log( 'menu', $id, 'menu_drafted', null, $menu, $actor, 'From the weekly template' );
			}
		}
		return $created;
	}

	/**
	 * Save one rotation week of the template.
	 *
	 * @param int                                              $week  Rotation week (1 to 4).
	 * @param array<int, array<string, array<string, int>>>   $grid  weekday => meal type => slot => meal ID (0 = empty).
	 * @param Actor                                            $actor Who.
	 * @param array<int, array<string, int>>                  $photos weekday => meal type => lunch photo (attachment ID, 0 = none).
	 * @return int Cells saved.
	 * @throws RuleViolation For a meal in the wrong slot or not suitable for the meal type.
	 */
	public function save_template_week( int $week, array $grid, Actor $actor, array $photos = array() ): int {
		$week  = MenuRotation::clamp_weeks( $week );
		$meals = MealCatalog::all();
		$cells = array();
		foreach ( $grid as $weekday => $types ) {
			if ( (int) $weekday < 1 || (int) $weekday > 6 ) {
				continue;
			}
			foreach ( (array) $types as $type => $slots ) {
				if ( ! Plans::is_meal_type( (string) $type ) ) {
					continue;
				}
				foreach ( (array) $slots as $slot => $meal_id ) {
					$meal_id = (int) $meal_id;
					if ( $meal_id <= 0 || ! MealSlots::is_slot( (string) $slot ) ) {
						continue;
					}
					$this->check_meal( $meals[ $meal_id ] ?? null, (string) $slot, (string) $type );
					$cells[] = array(
						'weekday'   => (int) $weekday,
						'meal_type' => (string) $type,
						'slot'      => (string) $slot,
						'meal_id'   => $meal_id,
					);
				}
			}
		}
		$clean_photos = array();
		foreach ( $photos as $weekday => $types ) {
			foreach ( (array) $types as $type => $photo_id ) {
				if ( (int) $weekday >= 1 && (int) $weekday <= 6 && Plans::is_meal_type( (string) $type ) && self::is_photo( (int) $photo_id ) ) {
					$clean_photos[ (int) $weekday ][ (string) $type ] = (int) $photo_id;
				}
			}
		}
		$before = MenuRepository::template_cells( $week );
		MenuRepository::replace_template_week( $week, $cells );
		MenuRepository::replace_template_photos( $week, $clean_photos );
		$this->engine->log( 'menu_template', $week, 'template_saved', array( 'cells' => count( $before ) ), array( 'cells' => count( $cells ) ), $actor );
		return count( $cells );
	}

	/**
	 * Copy one template week over another.
	 *
	 * @param int   $from  Source rotation week.
	 * @param int   $to    Target rotation week.
	 * @param Actor $actor Who.
	 * @return int Cells copied.
	 */
	public function copy_template_week( int $from, int $to, Actor $actor ): int {
		$from = MenuRotation::clamp_weeks( $from );
		$to   = MenuRotation::clamp_weeks( $to );
		if ( $from === $to ) {
			throw new RuleViolation( 'menu', 'Pick two different weeks.' );
		}
		$cells = MenuRepository::template_cells( $from );
		MenuRepository::replace_template_week( $to, $cells );
		MenuRepository::replace_template_photos( $to, MenuRepository::template_photos()[ $from ] ?? array() );
		$this->engine->log( 'menu_template', $to, 'template_copied', null, array( 'from_week' => $from, 'cells' => count( $cells ) ), $actor );
		return count( $cells );
	}

	/**
	 * Save one date's menu for a meal type. Creates a draft if there is none.
	 * A published menu stays published (customers see the change).
	 *
	 * @param string             $date      'Y-m-d'.
	 * @param string             $meal_type VEG, NONVEG or MIXED.
	 * @param array<string, int> $items     Slot => meal ID (0 = empty).
	 * @param Actor              $actor     Who.
	 * @param int|null           $photo_id  Lunch photo (attachment ID, 0 = remove it, null = leave it as it is).
	 * @return int Menu ID.
	 * @throws RuleViolation For a bad date, slot or meal.
	 */
	public function save_day( string $date, string $meal_type, array $items, Actor $actor, ?int $photo_id = null ): int {
		if ( ! Dates::is_valid( $date ) || 7 === Dates::weekday( $date ) ) {
			throw new RuleViolation( 'menu', 'Pick a date from Monday to Saturday.' );
		}
		if ( ! Plans::is_meal_type( $meal_type ) ) {
			throw new RuleViolation( 'menu', 'Unknown meal type.' );
		}
		$meals = MealCatalog::all();
		$clean = array();
		foreach ( MealSlots::ALL as $slot => $label ) {
			$meal_id = (int) ( $items[ $slot ] ?? 0 );
			if ( $meal_id > 0 ) {
				$this->check_meal( $meals[ $meal_id ] ?? null, $slot, $meal_type );
				$clean[ $slot ] = $meal_id;
			}
		}

		if ( null !== $photo_id && $photo_id > 0 && ! self::is_photo( $photo_id ) ) {
			throw new RuleViolation( 'menu', 'The lunch photo must be an image from the Media Library.' );
		}

		$menu = MenuRepository::find( $date, $meal_type );
		if ( ! $menu ) {
			$id = MenuRepository::create( $date, $meal_type, MenuBoard::DRAFT, $clean, $this->engine->stamp(), $actor->id, (int) $photo_id );
			$this->engine->log( 'menu', $id, 'menu_created', null, array( 'date' => $date, 'meal_type' => $meal_type, 'items' => $clean ), $actor );
			return $id;
		}
		if ( $menu['items'] !== $clean ) {
			MenuRepository::replace_items( $menu['id'], $clean, $this->engine->stamp() );
			$this->engine->log( 'menu', $menu['id'], 'menu_edited', array( 'items' => $menu['items'] ), array( 'items' => $clean ), $actor, $menu['status'] );
		}
		if ( null !== $photo_id && $photo_id !== $menu['photo_id'] ) {
			MenuRepository::set_photo( $menu['id'], $photo_id, $this->engine->stamp() );
			$this->engine->log( 'menu', $menu['id'], 'menu_photo_changed', array( 'photo_id' => $menu['photo_id'] ), array( 'photo_id' => $photo_id ), $actor, $menu['status'] );
		}
		return $menu['id'];
	}

	/**
	 * Publish menus: customers see them.
	 *
	 * @param int[] $menu_ids Menu IDs.
	 * @param Actor $actor    Who.
	 * @return int Menus published now.
	 */
	public function publish( array $menu_ids, Actor $actor ): int {
		return $this->set_status( $menu_ids, MenuBoard::PUBLISHED, 'menu_published', $actor );
	}

	/**
	 * Unpublish menus: back to draft, hidden from customers.
	 *
	 * @param int[] $menu_ids Menu IDs.
	 * @param Actor $actor    Who.
	 * @return int Menus unpublished now.
	 */
	public function unpublish( array $menu_ids, Actor $actor ): int {
		return $this->set_status( $menu_ids, MenuBoard::DRAFT, 'menu_unpublished', $actor );
	}

	/**
	 * Replace a meal on chosen menus.
	 *
	 * @param int   $meal_id        The unavailable meal.
	 * @param int   $replacement_id The new meal.
	 * @param int[] $menu_ids       Menus to change (from the candidates list).
	 * @param Actor $actor          Who.
	 * @return int Menus changed.
	 * @throws RuleViolation When the replacement can't be used.
	 */
	public function swap( int $meal_id, int $replacement_id, array $menu_ids, Actor $actor ): int {
		$meals       = MealCatalog::all();
		$meal        = $meals[ $meal_id ] ?? null;
		$replacement = $meals[ $replacement_id ] ?? null;
		if ( ! $meal || ! $replacement ) {
			throw new RuleViolation( 'menu', 'Pick the meal and its replacement.' );
		}

		$chosen = array_map( 'intval', $menu_ids );
		$uses   = array_filter(
			MenuRepository::uses_of_meal( $meal_id, $this->engine->today(), $replacement_id ),
			static fn( $use ) => in_array( $use['menu_id'], $chosen, true ) && ! $use['has_replacement']
		);
		if ( ! $uses ) {
			throw new RuleViolation( 'menu', 'Tick at least one menu to change.' );
		}
		$refusal = MealSwap::refusal( self::swap_view( $meal ), self::swap_view( $replacement ), array_column( $uses, 'meal_type' ) );
		if ( '' !== $refusal ) {
			throw new RuleViolation( 'menu', $refusal );
		}

		$changed = 0;
		foreach ( $uses as $use ) {
			if ( MenuRepository::swap_item( $use['menu_id'], $meal_id, $replacement_id, $this->engine->stamp() ) ) {
				++$changed;
				$this->engine->log( 'menu', $use['menu_id'], 'meal_swapped', array( 'meal_id' => $meal_id ), array( 'meal_id' => $replacement_id, 'date' => $use['menu_date'], 'meal_type' => $use['meal_type'] ), $actor, 'Unavailable meal' );
			}
		}
		return $changed;
	}

	/**
	 * Is this a Media Library image? 0 (no photo) is allowed by the callers, not here.
	 *
	 * @param int $photo_id Attachment ID.
	 */
	private static function is_photo( int $photo_id ): bool {
		return $photo_id > 0 && wp_attachment_is_image( $photo_id );
	}

	/**
	 * A meal in the shape Domain\MealSwap expects.
	 *
	 * @param array<string, mixed> $meal Meal from MealCatalog.
	 * @return array{id: int, slot: string, types: string[], unavailable: bool}
	 */
	public static function swap_view( array $meal ): array {
		return array(
			'id'          => (int) $meal['id'],
			'slot'        => (string) $meal['slot'],
			'types'       => (array) $meal['types'],
			'unavailable' => (bool) $meal['unavailable'],
		);
	}

	/**
	 * Refuse a meal that doesn't belong in a slot or meal type.
	 *
	 * @param array<string, mixed>|null $meal      Meal (null if missing).
	 * @param string                    $slot      Slot.
	 * @param string                    $meal_type Meal type.
	 * @throws RuleViolation When it doesn't fit.
	 */
	private function check_meal( ?array $meal, string $slot, string $meal_type ): void {
		if ( ! $meal ) {
			throw new RuleViolation( 'menu', 'A chosen meal no longer exists.' );
		}
		if ( $meal['slot'] !== $slot ) {
			throw new RuleViolation( 'menu', sprintf( '%s is not a %s dish.', $meal['name'], strtolower( MealSlots::label( $slot ) ) ) );
		}
		if ( ! in_array( $meal_type, $meal['types'], true ) ) {
			throw new RuleViolation( 'menu', sprintf( '%s is not marked suitable for %s.', $meal['name'], Plans::MEAL_TYPES[ $meal_type ] ) );
		}
	}

	/**
	 * Change status and log each menu that changed.
	 *
	 * @param int[]  $menu_ids Menu IDs.
	 * @param string $status   New status.
	 * @param string $action   Log action.
	 * @param Actor  $actor    Who.
	 */
	private function set_status( array $menu_ids, string $status, string $action, Actor $actor ): int {
		$changed = 0;
		foreach ( array_unique( array_map( 'intval', $menu_ids ) ) as $id ) {
			$menu = MenuRepository::find_by_id( $id );
			if ( ! $menu || $menu['status'] === $status ) {
				continue;
			}
			if ( MenuBoard::PUBLISHED === $status && ! $menu['items'] ) {
				continue; // An empty menu would show customers nothing.
			}
			if ( MenuRepository::set_status( array( $id ), $status, $actor->id, $this->engine->stamp() ) > 0 ) {
				++$changed;
				$this->engine->log( 'menu', $id, $action, array( 'status' => $menu['status'] ), array( 'status' => $status, 'date' => $menu['menu_date'], 'meal_type' => $menu['meal_type'] ), $actor );
			}
		}
		return $changed;
	}
}
