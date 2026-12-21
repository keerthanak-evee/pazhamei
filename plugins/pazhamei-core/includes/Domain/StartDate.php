<?php
/**
 * StartDate: the start date a customer picks on the Delivery page (rule 4).
 *
 * Allowed: a service day (not Sunday, not a holiday) whose 20:00 cut-off has
 * not passed (Monday's cut-off is Sunday 20:00), at most `start_max_days`
 * days ahead (setting, default 30).
 *
 * Renewals (owner, 21 Dec 2026): a plan bought while the customer has open
 * plans can't overlap them, so its earliest start is the first service day
 * after the current plans end. If the current plan is on an open-ended
 * pause, there is no date to pick: the new plan starts the day after the
 * customer resumes (rule 9), and the date check is skipped.
 *
 * Plain PHP; the server checks again at payment, because the cut-off may
 * pass while the customer is on the page.
 *
 * @package Pazhamei
 */

namespace Pazhamei\Domain;

use DateTimeImmutable;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Start date rules.
 */
final class StartDate {

	/** Default latest start, in days from today (setting `start_max_days`). */
	public const MAX_DAYS_AHEAD = 30;

	/** Text shown instead of the calendar while the current plan is on an open-ended pause. */
	public const AFTER_RESUME = 'Starts the day after you resume your current plan.';

	/**
	 * What the customer's open plans allow.
	 *
	 * @param Pack[]  $open   The customer's open packs (active, paused, queued).
	 * @param Pause[] $pauses The customer's pauses.
	 * @param Calendar $calendar Service days.
	 * @return array{mode: string, not_before: ?string, current_end: ?string}
	 *         mode 'pick' (choose a date, not before not_before if set) or
	 *         'after_resume' (no date: starts after the open-ended pause ends).
	 */
	public static function renewal( array $open, array $pauses, Calendar $calendar ): array {
		foreach ( $pauses as $pause ) {
			if ( $pause->is_open_ended() && $open ) {
				return array(
					'mode'        => 'after_resume',
					'not_before'  => null,
					'current_end' => null,
				);
			}
		}

		$end = null;
		foreach ( $open as $pack ) {
			if ( null === $pack->end_date ) {
				// An open pack with no dates is queued behind an open-ended pause.
				return array(
					'mode'        => 'after_resume',
					'not_before'  => null,
					'current_end' => null,
				);
			}
			$end = null === $end ? $pack->end_date : max( $end, $pack->end_date );
		}

		return array(
			'mode'        => 'pick',
			'not_before'  => null === $end ? null : $calendar->next_service_day_after( $end ),
			'current_end' => $end,
		);
	}

	/**
	 * Why this start date is refused, or null if it is fine.
	 *
	 * @param string            $date       Chosen date.
	 * @param DateTimeImmutable $now        Now (IST).
	 * @param Calendar          $calendar   Service days.
	 * @param Cutoff            $cutoff     20:00 rule.
	 * @param string|null       $not_before Renewals: first allowed date (after the current plans).
	 * @param int               $max_days   Latest start, days from today.
	 */
	public static function error( string $date, DateTimeImmutable $now, Calendar $calendar, Cutoff $cutoff, ?string $not_before = null, int $max_days = self::MAX_DAYS_AHEAD ): ?string {
		if ( ! Dates::is_valid( $date ) ) {
			return 'Please choose a start date.';
		}

		$today    = $cutoff->today( $now );
		$earliest = self::earliest( $now, $calendar, $cutoff, $not_before );

		if ( $cutoff->is_locked( $date, $now ) ) {
			return 'That start date is too late to change. The earliest start is ' . Dates::display( $earliest ) . '.';
		}
		if ( null !== $not_before && $date < $not_before ) {
			return 'Your current plan has lunches until ' . Dates::display( Dates::add_days( $not_before, -1 ) ) . '. The new plan can start from ' . Dates::display( $earliest ) . '.';
		}
		if ( $calendar->is_sunday( $date ) ) {
			return 'We do not deliver on Sundays. Please choose another start date.';
		}
		if ( $calendar->is_holiday( $date ) ) {
			return 'The kitchen is closed on ' . Dates::display( $date ) . '. Please choose another start date.';
		}
		if ( $date > self::latest( $today, $max_days, $earliest ) ) {
			return 'Please choose a start date within the next ' . $max_days . ' days.';
		}

		return null;
	}

	/**
	 * The earliest allowed start date.
	 *
	 * @param DateTimeImmutable $now        Now (IST).
	 * @param Calendar          $calendar   Service days.
	 * @param Cutoff            $cutoff     20:00 rule.
	 * @param string|null       $not_before Renewals: first allowed date.
	 */
	public static function earliest( DateTimeImmutable $now, Calendar $calendar, Cutoff $cutoff, ?string $not_before = null ): string {
		$from = $cutoff->first_unlocked_date( $now );
		if ( null !== $not_before ) {
			$from = Dates::max( $from, $not_before );
		}
		return $calendar->first_service_day_from( $from );
	}

	/**
	 * The latest allowed start date: today + max days. A renewal whose current
	 * plans run past that can only start right after them (its earliest date).
	 *
	 * @param string $today    Today (IST).
	 * @param int    $max_days Setting.
	 * @param string $earliest Earliest start.
	 */
	public static function latest( string $today, int $max_days, string $earliest ): string {
		return Dates::max( Dates::add_days( $today, $max_days ), $earliest );
	}

	/**
	 * The last lunch day of a plan that starts on $start with no skips:
	 * the plan's Nth service day.
	 *
	 * @param string   $start     Start date (a service day).
	 * @param int      $plan_days 1, 6 or 26.
	 * @param Calendar $calendar  Service days.
	 */
	public static function end_date( string $start, int $plan_days, Calendar $calendar ): string {
		$date  = $calendar->first_service_day_from( $start );
		$count = 1;
		while ( $count < max( 1, $plan_days ) ) {
			$date = $calendar->next_service_day_after( $date );
			++$count;
		}
		return $date;
	}

	/**
	 * Every date from today to the latest start, with whether it can be picked.
	 *
	 * @param DateTimeImmutable $now        Now (IST).
	 * @param Calendar          $calendar   Service days.
	 * @param Cutoff            $cutoff     20:00 rule.
	 * @param string|null       $not_before Renewals: first allowed date.
	 * @param int               $max_days   Latest start, days from today.
	 * @param int               $plan_days  Plan length; when set, allowed days carry their end date.
	 * @return array<int, array{date: string, status: string, reason: string, end?: string}>
	 */
	public static function options( DateTimeImmutable $now, Calendar $calendar, Cutoff $cutoff, ?string $not_before = null, int $max_days = self::MAX_DAYS_AHEAD, int $plan_days = 0 ): array {
		$today  = $cutoff->today( $now );
		$latest = self::latest( $today, $max_days, self::earliest( $now, $calendar, $cutoff, $not_before ) );
		$days   = array();

		for ( $date = $today; $date <= $latest; $date = Dates::add_days( $date, 1 ) ) {
			if ( $cutoff->is_locked( $date, $now ) ) {
				$status = 'locked';
				$reason = 'Too late: this day is already locked.';
			} elseif ( $calendar->is_sunday( $date ) ) {
				$status = 'sunday';
				$reason = 'No deliveries on Sundays.';
			} elseif ( $calendar->is_holiday( $date ) ) {
				$status = 'holiday';
				$reason = 'Kitchen holiday.';
			} elseif ( null !== $not_before && $date < $not_before ) {
				$status = 'current_plan';
				$reason = 'Your current plan has lunches until ' . Dates::display( Dates::add_days( $not_before, -1 ) ) . '.';
			} else {
				$status = 'ok';
				$reason = '';
			}
			$day = array(
				'date'   => $date,
				'status' => $status,
				'reason' => $reason,
			);
			if ( 'ok' === $status && $plan_days > 0 ) {
				$day['end'] = self::end_date( $date, $plan_days, $calendar );
			}
			$days[] = $day;
		}
		return $days;
	}
}
