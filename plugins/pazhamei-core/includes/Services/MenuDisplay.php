<?php
/**
 * MenuDisplay: the published menus as the customer blocks show them.
 *
 * Used by pz/menu-week (/account/meals, signed-in customers only). Public pages
 * never show the real menus: Plans has a sample menu written as plain tables.
 * Reads published menus only (Domain\MenuBoard), fills in meal details
 * (MealCatalog) and builds "This week" and "Next week" (Domain\MenuWeek),
 * each labelled with its rotation week when the owner keeps more than one
 * template week ("Week 2 of 3").
 *
 * Never reads prices: the menu blocks show food, not plans.
 *
 * @package Pazhamei
 */

namespace Pazhamei\Services;

use Pazhamei\Domain\MenuBoard;
use Pazhamei\Domain\MenuRotation;
use Pazhamei\Domain\MenuWeek;
use Pazhamei\Repositories\MenuRepository;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Customer menu weeks.
 */
final class MenuDisplay {

	/**
	 * This week and next week.
	 *
	 * @param string $today 'Y-m-d' (IST).
	 * @param string $mine  The customer's meal type ('' for a visitor).
	 * @return array<int, array{label: string, rotation: string, days: array<int, array<string, mixed>>}>
	 */
	public static function weeks( string $today, string $mine = '' ): array {
		$dates = array( MenuWeek::dates( $today, 0 ), MenuWeek::dates( $today, 1 ) );
		$menus = MenuBoard::visible( MenuRepository::item_rows( $dates[0][0], end( $dates[1] ) ) );

		$ids = array();
		foreach ( $menus as $by_type ) {
			foreach ( $by_type as $items ) {
				$ids = array_merge( $ids, array_values( $items ) );
			}
		}
		$meals = MealCatalog::get( $ids );

		$weeks  = MenuService::rotation_weeks();
		$anchor = MenuService::rotation_anchor();
		$out    = array();
		foreach ( array( 0 => __( 'This week', 'pazhamei-core' ), 1 => __( 'Next week', 'pazhamei-core' ) ) as $ahead => $label ) {
			$out[] = array(
				'label'    => $label,
				'rotation' => $weeks > 1
					/* translators: 1: rotation week number, 2: number of weeks in the rotation. */
					? sprintf( __( 'Week %1$d of %2$d', 'pazhamei-core' ), MenuRotation::week_for( $dates[ $ahead ][0], $anchor, $weeks ), $weeks )
					: '',
				'days'     => MenuWeek::build( $today, $menus, $meals, $mine, $ahead ),
			);
		}
		return $out;
	}
}
