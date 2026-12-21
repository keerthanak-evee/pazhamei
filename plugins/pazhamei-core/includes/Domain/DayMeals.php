<?php
/**
 * DayMeals: small rules for how the customer Dashboard shows a day's lunch.
 *
 * Which dish is the "main dish", how many kcal a box has, which sample photo
 * (Veg or Non-Veg) a row uses, the next service days, and the words for the
 * 8 pm cut-off line. Plain PHP, no database, unit-tested.
 *
 * @package Pazhamei
 */

namespace Pazhamei\Domain;

use DateTimeImmutable;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Dashboard wording and picks.
 */
final class DayMeals {

	/**
	 * The next service days (Monday to Saturday, no holidays), starting on or after a date.
	 *
	 * @param Calendar $calendar Kitchen calendar.
	 * @param string   $from     'Y-m-d' (the first day is $from itself when it is a service day).
	 * @param int      $count    How many days.
	 * @return string[]
	 */
	public static function next_service_days( Calendar $calendar, string $from, int $count ): array {
		$days = array();
		$day  = $calendar->first_service_day_from( $from );
		while ( count( $days ) < $count ) {
			$days[] = $day;
			$day    = $calendar->next_service_day_after( $day );
		}
		return $days;
	}

	/**
	 * The main dish of a box: the protein, or the first dish when there is none.
	 *
	 * @param array<int, array<string, mixed>> $dishes A box's dishes in plate order (name, slot, kcal, types).
	 * @return array<string, mixed>|null
	 */
	public static function main_dish( array $dishes ): ?array {
		foreach ( $dishes as $dish ) {
			if ( 'protein' === ( $dish['slot'] ?? '' ) ) {
				return $dish;
			}
		}
		return $dishes ? $dishes[0] : null;
	}

	/**
	 * kcal of a whole box (the sum of its dishes).
	 *
	 * @param array<int, array<string, mixed>> $dishes Dishes.
	 */
	public static function box_kcal( array $dishes ): int {
		return (int) array_sum( array_map( static fn( array $dish ): int => (int) ( $dish['kcal'] ?? 0 ), $dishes ) );
	}

	/**
	 * Which sample picture a row uses: 'veg' or 'nonveg'. Veg and Non-Veg rows
	 * use their own. A Mixed row uses Non-Veg when that day's main dish is
	 * non-veg only (its meal types do not include VEG), otherwise Veg.
	 *
	 * @param string                           $meal_type VEG, NONVEG or MIXED.
	 * @param array<int, array<string, mixed>> $dishes    The box's dishes.
	 */
	public static function image_kind( string $meal_type, array $dishes ): string {
		if ( 'VEG' === $meal_type ) {
			return 'veg';
		}
		if ( 'NONVEG' === $meal_type ) {
			return 'nonveg';
		}
		$main  = self::main_dish( $dishes );
		$types = array_map( 'strval', (array) ( $main['types'] ?? array() ) );
		return $types && ! in_array( 'VEG', $types, true ) && in_array( 'NONVEG', $types, true ) ? 'nonveg' : 'veg';
	}

	/**
	 * Full weekday name, e.g. "Monday".
	 *
	 * @param string $date 'Y-m-d'.
	 */
	public static function long_weekday( string $date ): string {
		return ( new DateTimeImmutable( $date . ' 00:00:00', new \DateTimeZone( 'UTC' ) ) )->format( 'l' );
	}

	/**
	 * "Tomorrow's lunch", or "Monday's lunch" when the day is not tomorrow.
	 *
	 * @param string $date  The lunch date.
	 * @param string $today Today.
	 */
	public static function title( string $date, string $today ): string {
		if ( $date === $today ) {
			return 'Today’s lunch';
		}
		return Dates::add_days( $today, 1 ) === $date ? 'Tomorrow’s lunch' : self::long_weekday( $date ) . '’s lunch';
	}

	/**
	 * A clock time in plain words: "20:00" is "8 pm", "20:30" is "8:30 pm".
	 *
	 * @param string $time 'HH:MM'.
	 */
	public static function clock( string $time ): string {
		$stamp = strtotime( '2000-01-01 ' . $time . ':00 UTC' );
		if ( false === $stamp ) {
			return $time;
		}
		return '00' === gmdate( 'i', $stamp ) ? gmdate( 'g a', $stamp ) : gmdate( 'g:i a', $stamp );
	}

	/**
	 * The cut-off line and its live countdown.
	 *
	 * Before the lunch's cut-off: "Changes close at 8 pm today" (or "Changes
	 * for Monday close at 8 pm on Sunday" when the cut-off is not today).
	 * After it: "Changes for Tuesday are closed. Next changes close
	 * Wednesday at 8 pm".
	 *
	 * @param Cutoff            $cutoff    Cut-off rule.
	 * @param DateTimeImmutable $now       Now (IST).
	 * @param string            $next_day  The next service day (tomorrow, or Monday after a Saturday).
	 * @param string            $after     The next service day that can still be changed (used once $next_day is locked).
	 * @param string            $time      The cut-off time from Settings, e.g. "20:00".
	 * @return array{text: string, closed: bool, secondsLeft: int, hoursLeft: string}
	 */
	public static function cutoff_line( Cutoff $cutoff, DateTimeImmutable $now, string $next_day, string $after, string $time ): array {
		$clock = self::clock( $time );
		$today = $cutoff->today( $now );

		if ( $cutoff->is_locked( $next_day, $now ) ) {
			$locks = $cutoff->locks_at( $after );
			return array(
				'text'        => 'Changes for ' . self::long_weekday( $next_day ) . ' are closed. Next changes close ' . self::relative_day( Dates::date_of( $locks ), $today ) . ' at ' . $clock . '.',
				'closed'      => true,
				'secondsLeft' => 0,
				'hoursLeft'   => '',
			);
		}

		$locks   = $cutoff->locks_at( $next_day );
		$seconds = max( 0, $locks->getTimestamp() - $now->getTimestamp() );
		$when    = Dates::date_of( $locks );
		$text    = $when === $today
			? 'Changes close at ' . $clock . ' today'
			: 'Changes for ' . self::long_weekday( $next_day ) . ' close at ' . $clock . ' on ' . self::long_weekday( $when );

		return array(
			'text'        => $text,
			'closed'      => false,
			'secondsLeft' => $seconds,
			'hoursLeft'   => self::hours_left( $seconds ),
		);
	}

	/**
	 * "6 hours left", "1 hour left", "45 minutes left".
	 *
	 * @param int $seconds Seconds to go.
	 */
	public static function hours_left( int $seconds ): string {
		if ( $seconds >= 3600 ) {
			$hours = (int) floor( $seconds / 3600 );
			return $hours . ( 1 === $hours ? ' hour' : ' hours' ) . ' left';
		}
		$minutes = max( 1, (int) ceil( $seconds / 60 ) );
		return $minutes . ( 1 === $minutes ? ' minute' : ' minutes' ) . ' left';
	}

	/**
	 * "today", "tomorrow", or the weekday name.
	 *
	 * @param string $date  'Y-m-d'.
	 * @param string $today Today.
	 */
	private static function relative_day( string $date, string $today ): string {
		if ( $date === $today ) {
			return 'today';
		}
		return Dates::add_days( $today, 1 ) === $date ? 'tomorrow' : self::long_weekday( $date );
	}
}
