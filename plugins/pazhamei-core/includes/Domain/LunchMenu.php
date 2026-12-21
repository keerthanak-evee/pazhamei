<?php
/**
 * LunchMenu: the published weekly menus as the signed-in Meals page shows them.
 *
 * "Week 1 of N" browses the weeks that have a published menu, from this week
 * on (N is how many there are). For each week, each meal type and each day
 * Monday to Saturday it gives the five tray compartments (Carbs, Protein,
 * Gravy, Vegetables, Fruit / probiotic) with the dish name and calories, the
 * day's total, the main dish and the lunch photo.
 *
 * Plain PHP, unit-tested. The caller (Services\LunchMenuView) passes the
 * published menus, the meal details and the photo found for each day.
 *
 * @package Pazhamei
 */

namespace Pazhamei\Domain;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The Meals page menu.
 */
final class LunchMenu {

	/** Plate slot => the tray compartment's name (numbers 1 to 5 follow this order). */
	public const COMPARTMENTS = array(
		'grain'      => 'Carbs',
		'protein'    => 'Protein',
		'gravy'      => 'Gravy',
		'vegetables' => 'Vegetables',
		'finish'     => 'Fruit / probiotic',
	);

	/** Weekday number (1 = Monday) => name. */
	private const DAYS = array( 1 => 'Monday', 2 => 'Tuesday', 3 => 'Wednesday', 4 => 'Thursday', 5 => 'Friday', 6 => 'Saturday', 7 => 'Sunday' );

	/** Most weeks the selector offers. */
	public const MAX_WEEKS = 12;

	/**
	 * The Mondays that have at least one published menu, this week onward.
	 *
	 * @param string                                          $today 'Y-m-d' (IST). A Sunday counts as the week to come.
	 * @param array<string, array<string, array<string,int>>> $menus Published menus: date => meal type => slot => meal ID.
	 * @return string[] Mondays 'Y-m-d', oldest first, at most MAX_WEEKS.
	 */
	public static function mondays( string $today, array $menus ): array {
		$first = MenuWeek::dates( $today, 0 )[0];
		$out   = array();
		foreach ( array_keys( $menus ) as $date ) {
			if ( 7 === Dates::weekday( (string) $date ) ) {
				continue; // Sunday is always off.
			}
			$monday = MenuRotation::monday( (string) $date );
			if ( $monday >= $first ) {
				$out[ $monday ] = true;
			}
		}
		$out = array_keys( $out );
		sort( $out );
		return array_slice( $out, 0, self::MAX_WEEKS );
	}

	/**
	 * Every week, with its three meal types and six days.
	 *
	 * @param string                                          $today  'Y-m-d' (IST).
	 * @param array<string, array<string, array<string,int>>> $menus  Published menus: date => meal type => slot => meal ID.
	 * @param array<int, array<string, mixed>>                $meals  Meal details by ID (name, kcal, contains).
	 * @param array<string, array<string, int>>               $photos Lunch photo found for each day: date => meal type => attachment ID (0 = none).
	 * @return array<int, array<string, mixed>> Each: monday, label, range, types (meal type => six days).
	 */
	public static function weeks( string $today, array $menus, array $meals, array $photos = array() ): array {
		$mondays = self::mondays( $today, $menus );
		$count   = count( $mondays );
		$out     = array();
		foreach ( $mondays as $index => $monday ) {
			$types = array();
			foreach ( array_keys( Plans::MEAL_TYPES ) as $type ) {
				$days = array();
				for ( $i = 0; $i < 6; $i++ ) {
					$date   = Dates::add_days( $monday, $i );
					$days[] = self::day( $date, $type, $menus[ $date ][ $type ] ?? array(), $meals, (int) ( $photos[ $date ][ $type ] ?? 0 ) );
				}
				$types[ $type ] = $days;
			}
			$out[] = array(
				'monday' => $monday,
				/* translators: 1: this week's number, 2: how many weeks have a published menu. */
				'label'  => sprintf( 'Week %1$d of %2$d', $index + 1, $count ),
				'title'  => sprintf( 'Week %d', $index + 1 ),
				'range'  => Dates::display( $monday ) . ' – ' . Dates::display( Dates::add_days( $monday, 5 ) ),
				'types'  => $types,
			);
		}
		return $out;
	}

	/**
	 * One day's lunch for one meal type.
	 *
	 * @param string             $date   'Y-m-d'.
	 * @param string             $type   VEG, NONVEG or MIXED.
	 * @param array<string, int> $items  Slot => meal ID of the published menu (empty if none).
	 * @param array<int, array<string, mixed>> $meals Meal details by ID.
	 * @param int                $photo  Lunch photo attachment ID (0 = none).
	 * @return array<string, mixed>
	 */
	public static function day( string $date, string $type, array $items, array $meals, int $photo ): array {
		$rows     = array();
		$total    = 0;
		$contains = array();
		$found    = false;
		$number   = 0;
		foreach ( self::COMPARTMENTS as $slot => $label ) {
			++$number;
			$meal = isset( $items[ $slot ], $meals[ $items[ $slot ] ] ) ? $meals[ $items[ $slot ] ] : null;
			$kcal = $meal ? max( 0, (int) ( $meal['kcal'] ?? ( $meal['nutrition']['kcal'] ?? 0 ) ) ) : 0;
			if ( $meal ) {
				$found  = true;
				$total += $kcal;
				foreach ( (array) ( $meal['contains'] ?? array() ) as $tag ) {
					$contains[ (string) $tag ] = true;
				}
			}
			$rows[] = array(
				'number' => $number,
				'slot'   => $slot,
				'label'  => $label,
				'name'   => $meal ? (string) $meal['name'] : '',
				'kcal'   => $kcal,
			);
		}
		$main = '';
		foreach ( $rows as $row ) {
			if ( 'protein' === $row['slot'] && '' !== $row['name'] ) {
				$main = $row['name'];
			}
		}
		if ( '' === $main ) {
			foreach ( $rows as $row ) {
				if ( '' !== $row['name'] ) {
					$main = $row['name'];
					break;
				}
			}
		}
		return array(
			'date'     => $date,
			'weekday'  => self::DAYS[ Dates::weekday( $date ) ],
			'short'    => substr( self::DAYS[ Dates::weekday( $date ) ], 0, 3 ),
			'empty'    => ! $found,
			'rows'     => $rows,
			'total'    => $total,
			'main'     => $main,
			'photoId'  => $photo,
			'contains' => array_keys( $contains ),
		);
	}
}
