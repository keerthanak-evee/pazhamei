<?php
/**
 * ManageDashboard: the numbers on the admin Dashboard (/manage).
 *
 * It only reads. Lunch counts and delivery progress come from the same
 * KitchenService the kitchen portal uses, job status from JobStatus, and the
 * alert rules from Domain\ManageAlerts. The rest are small counts: sign-ups,
 * paid orders today, packs ending soon, queued renewals and new enquiries.
 *
 * @package Pazhamei
 */

namespace Pazhamei\Services;

use Pazhamei\Cron\JobStatus;
use Pazhamei\Cron\Scheduler;
use Pazhamei\Domain\DeliveryBoard;
use Pazhamei\Domain\Dates;
use Pazhamei\Domain\ManageAlerts;
use Pazhamei\Domain\PackStatus;
use Pazhamei\Emails\FailureLog;
use Pazhamei\Repositories\EnquiryRepository;
use Pazhamei\Repositories\SubscriptionRepository;
use Pazhamei\Repositories\SupportRepository;
use WP_User_Query;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Builds the Dashboard data.
 */
final class ManageDashboard {

	/** The jobs the Dashboard watches, with their names. */
	public const JOBS = array(
		Scheduler::LOCK_HOOK    => 'Lock (20:00)',
		Scheduler::SUMMARY_HOOK => 'Kitchen summary (20:05)',
		Scheduler::CLOSE_HOOK   => 'Close the day (23:30)',
		Scheduler::STATUS_HOOK  => 'Pack status (00:10)',
		Scheduler::EVENING_HOOK => 'Evening reminders (18:00)',
		Scheduler::MORNING_HOOK => 'Renewal reminders (09:00)',
	);

	/**
	 * Everything the Dashboard shows.
	 *
	 * @param Engine $engine Engine.
	 * @return array<string, mixed>
	 */
	public static function build( Engine $engine ): array {
		$today = $engine->today();
		$next  = $engine->calendar()->next_service_day_after( $today );
		$kit   = $engine->kitchen();

		$board  = $kit->deliveries( $today );
		$follow = $kit->follow_up( null, 2 );
		$jobs   = self::jobs( $engine );

		$facts = array(
			'failed'        => 0,
			'pending_late'  => 0,
			'unconfirmed'   => 0,
			'jobs_failed'   => $jobs['failed'],
			'emails_failed' => FailureLog::count_recent( 24 ),
		);
		foreach ( $follow as $row ) {
			if ( DeliveryBoard::FAILED === $row['status'] && $row['date'] === $today ) {
				++$facts['failed'];
			} elseif ( DeliveryBoard::PENDING === $row['status'] ) {
				++$facts['pending_late'];
			} elseif ( DeliveryBoard::UNCONFIRMED === $row['status'] && $row['date'] < $today ) {
				++$facts['unconfirmed'];
			}
		}

		return array(
			'today'      => $today,
			'days'       => array(
				self::day( $kit->counts( $today ), 'Today', $today ),
				self::day( $kit->counts( $next ), Dates::add_days( $today, 1 ) === $next ? 'Tomorrow' : Dates::weekday_name( $next ), $next ),
			),
			'deliveries' => $board['counts'],
			'jobs'       => $jobs['rows'],
			'alerts'     => ManageAlerts::build( $facts ),
			'signups'    => self::signups( $today ),
			'orders'     => self::orders_today( $today ),
			'ending'     => self::ending_soon( $today ),
			'queued'     => count( SubscriptionRepository::search( array( 'status' => PackStatus::QUEUED ), 500 ) ),
			'enquiries'  => (int) ( EnquiryRepository::count_by_status()['new'] ?? 0 ),
			'support'    => (int) ( SupportRepository::counts()['open'] ?? 0 ),
		);
	}

	/**
	 * One day's panel.
	 *
	 * @param array<string, mixed> $counts KitchenService::counts().
	 * @param string               $title  "Today", "Tomorrow" or a weekday.
	 * @param string               $date   Y-m-d.
	 * @return array<string, mixed>
	 */
	private static function day( array $counts, string $title, string $date ): array {
		return array(
			'title'     => $title,
			'date'      => Dates::weekday_name( $date ) . ' ' . Dates::display( $date ),
			'confirmed' => (bool) $counts['confirmed'],
			'types'     => $counts['types'],
			'total'     => (int) $counts['total'],
			'skipped'   => (int) $counts['skipped'],
			'paused'    => (int) $counts['paused'],
		);
	}

	/**
	 * Status of each watched job and the names of those that failed or are overdue.
	 *
	 * @param Engine $engine Engine.
	 * @return array{rows: array<int, array<string, mixed>>, failed: string[]}
	 */
	private static function jobs( Engine $engine ): array {
		$runs   = JobStatus::all();
		$rows   = array();
		$failed = array();
		foreach ( self::JOBS as $hook => $name ) {
			$run = $runs[ $hook ] ?? null;
			if ( ! is_array( $run ) ) {
				$rows[] = array( 'name' => $name, 'state' => 'none', 'text' => 'Not run yet' );
				continue;
			}
			$at    = (string) ( $run['at'] ?? '' );
			$stale = JobStatus::is_stale( $at, $engine->now(), JobStatus::STALE_HOURS + 1 );
			$bad   = empty( $run['ok'] ) || $stale;
			if ( $bad ) {
				$failed[] = $name;
			}
			$rows[] = array(
				'name'  => $name,
				'state' => $bad ? 'bad' : 'ok',
				'text'  => ( empty( $run['ok'] ) ? 'Failed ' : ( $stale ? 'Overdue, last ran ' : 'Ran ' ) ) . self::when( $at ),
			);
		}
		return array( 'rows' => $rows, 'failed' => $failed );
	}

	/**
	 * "21 Dec, 20:00" from a stored IST timestamp.
	 *
	 * @param string $stamp Y-m-d H:i:s.
	 */
	private static function when( string $stamp ): string {
		if ( strlen( $stamp ) < 16 ) {
			return '';
		}
		return Dates::display( substr( $stamp, 0, 10 ) ) . ', ' . substr( $stamp, 11, 5 );
	}

	/**
	 * Customers who signed up in the last 7 days, verified and not.
	 *
	 * @param string $today Y-m-d.
	 * @return array{week: int, verified: int, unverified: int, today: int}
	 */
	private static function signups( string $today ): array {
		$query = new WP_User_Query(
			array(
				'role'       => 'customer',
				'fields'     => array( 'ID', 'user_registered' ),
				'number'     => 500,
				'date_query' => array( array( 'column' => 'user_registered', 'after' => get_gmt_from_date( Dates::add_days( $today, -6 ) . ' 00:00:00' ), 'inclusive' => true ) ),
			)
		);
		$out   = array( 'week' => 0, 'verified' => 0, 'unverified' => 0, 'today' => 0 );
		foreach ( (array) $query->get_results() as $user ) {
			++$out['week'];
			if ( EmailVerificationService::is_verified( (int) $user->ID ) ) {
				++$out['verified'];
			} else {
				++$out['unverified'];
			}
			// user_registered is stored in UTC; compare its IST day with today.
			$when = get_date_from_gmt( (string) $user->user_registered, 'Y-m-d' );
			if ( $when === $today ) {
				++$out['today'];
			}
		}
		return $out;
	}

	/**
	 * Paid WooCommerce orders created today.
	 *
	 * @param string $today Y-m-d.
	 * @return array{count: int, total: float}
	 */
	private static function orders_today( string $today ): array {
		if ( ! function_exists( 'wc_get_orders' ) ) {
			return array( 'count' => 0, 'total' => 0.0 );
		}
		$orders = wc_get_orders(
			array(
				'status'       => wc_get_is_paid_statuses(),
				'date_created' => $today . '...' . $today,
				'limit'        => 200,
				'return'       => 'objects',
			)
		);
		$total = 0.0;
		$count = 0;
		foreach ( $orders as $order ) {
			if ( ! $order instanceof \WC_Order || $order instanceof \WC_Order_Refund ) {
				continue; // A refund record is not an order (its total is negative).
			}
			++$count;
			$total += (float) $order->get_total();
		}
		return array( 'count' => $count, 'total' => $total );
	}

	/**
	 * Packs whose last meal falls in the next 3 days (today included).
	 *
	 * @param string $today Y-m-d.
	 * @return array<int, array{customer_id: int, name: string, end: string, left: int}>
	 */
	private static function ending_soon( string $today ): array {
		$limit = Dates::add_days( $today, 3 );
		$rows  = array();
		foreach ( PackStatus::CURRENT as $status ) {
			foreach ( SubscriptionRepository::search( array( 'status' => $status ), 500 ) as $pack ) {
				if ( null !== $pack->end_date && $pack->end_date >= $today && $pack->end_date <= $limit ) {
					$rows[ $pack->customer_id ][ $pack->id ] = $pack->end_date;
				}
			}
		}
		$out = array();
		foreach ( $rows as $customer_id => $ends ) {
			$end   = max( $ends );
			$user  = get_userdata( (int) $customer_id );
			$out[] = array(
				'customer_id' => (int) $customer_id,
				'name'        => $user ? $user->display_name : 'Customer #' . $customer_id,
				'end'         => Dates::weekday_name( $end ) . ' ' . Dates::display( $end ),
				'sort'        => $end,
			);
		}
		usort( $out, static fn( array $a, array $b ): int => strcmp( $a['sort'], $b['sort'] ) );
		return $out;
	}
}
