<?php
/**
 * LunchMenu: the rotation menu as the signed-in Meals page shows it.
 *
 * The page shows the weekly menu TEMPLATE (rotation weeks 1 to N), never the
 * dated menus, and never a date. "Week 1 of 4" is the rotation week. For each
 * week, meal type and weekday Monday to Saturday it gives the five tray
 * compartments (Carbs, Protein, Gravy, Vegetables, Fruit / probiotic) with the
 * dish name and calories, the day's total, the main dish and the lunch photo.
 *
 * Plain PHP, unit-tested. The caller (Services\LunchMenuView) passes the
 * template cells, the meal details and the photos.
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
	private const DAYS = array( 1 => 'Monday', 2 => 'Tuesday', 3 => 'Wednesday', 4 => 'Thursday', 5 => 'Friday', 6 => 'Saturday' );

	/**
	 * The rotation weeks that have at least one dish, in order.
	 *
	 * @param array<int, array<string, mixed>> $cells Template cells: rotation_week, weekday, meal_type, slot, meal_id.
	 * @return int[]
	 */
	public static function rotation_weeks( array $cells ): array {
		$weeks = array();
		foreach ( $cells as $cell ) {
			if ( (int) ( $cell['meal_id'] ?? 0 ) > 0 && (int) $cell['weekday'] >= 1 && (int) $cell['weekday'] <= 6 ) {
				$weeks[ (int) $cell['rotation_week'] ] = true;
			}
		}
		$weeks = array_keys( $weeks );
		sort( $weeks );
		return $weeks;
	}

	/**
	 * Every rotation week, with its three meal types and six weekdays.
	 *
	 * @param array<int, array<string, mixed>>        $cells  Template cells: rotation_week, weekday, meal_type, slot, meal_id.
	 * @param array<int, array<string, mixed>>        $meals  Meal details by ID (name, kcal, contains).
	 * @param array<int, array<int, array<string,int>>> $photos Template photos: rotation week => weekday => meal type => attachment ID.
	 * @return array<int, array<string, mixed>> Each: label ("Week 1 of 4"), title ("Week 1"), types (meal type => six days).
	 */
	public static function weeks( array $cells, array $meals, array $photos = array() ): array {
		$grid = array();
		foreach ( $cells as $cell ) {
			$grid[ (int) $cell['rotation_week'] ][ (int) $cell['weekday'] ][ (string) $cell['meal_type'] ][ (string) $cell['slot'] ] = (int) $cell['meal_id'];
		}
		$numbers = self::rotation_weeks( $cells );
		$count   = count( $numbers );
		$out     = array();
		foreach ( $numbers as $index => $number ) {
			$types = array();
			foreach ( array_keys( Plans::MEAL_TYPES ) as $type ) {
				$days = array();
				for ( $weekday = 1; $weekday <= 6; $weekday++ ) {
					$days[] = self::day( $weekday, $grid[ $number ][ $weekday ][ $type ] ?? array(), $meals, (int) ( $photos[ $number ][ $weekday ][ $type ] ?? 0 ) );
				}
				$types[ $type ] = $days;
			}
			$out[] = array(
				/* translators: 1: this rotation week's number, 2: how many rotation weeks there are. */
				'label' => sprintf( 'Week %1$d of %2$d', $index + 1, $count ),
				'title' => sprintf( 'Week %d', $index + 1 ),
				'types' => $types,
			);
		}
		return $out;
	}

	/**
	 * One weekday's lunch for one meal type.
	 *
	 * @param int                              $weekday 1 (Monday) to 6.
	 * @param array<string, int>               $items   Slot => meal ID (empty if none).
	 * @param array<int, array<string, mixed>> $meals   Meal details by ID.
	 * @param int                              $photo   Lunch photo attachment ID (0 = none).
	 * @return array<string, mixed>
	 */
	public static function day( int $weekday, array $items, array $meals, int $photo ): array {
		$rows     = array();
		$total    = 0;
		$contains = array();
		$found    = false;
		$number   = 0;
		foreach ( self::COMPARTMENTS as $slot => $label ) {
			++$number;
			$meal = isset( $items[ $slot ], $meals[ $items[ $slot ] ] ) ? $meals[ $items[ $slot ] ] : null;
			$kcal = $meal ? max( 0, (int) ( $meal['kcal'] ?? 0 ) ) : 0;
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
			'weekday'  => self::DAYS[ $weekday ] ?? '',
			'empty'    => ! $found,
			'rows'     => $rows,
			'total'    => $total,
			'main'     => $main,
			'photoId'  => $photo,
			'contains' => array_keys( $contains ),
		);
	}
}
