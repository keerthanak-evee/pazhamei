<?php
/**
 * DeliveryBoard: the kitchen's Deliveries list for one date.
 *
 * One row per customer per day, however many lunches they ordered ("2 × Veg,
 * 1 × Non-Veg"). A row's status comes from that customer's daily orders:
 *
 *   pending      the kitchen has not marked it (the order is still "confirmed")
 *   delivered    the kitchen marked it delivered
 *   failed       the kitchen marked it Not delivered
 *   unconfirmed  the 23:30 job closed it because nobody marked it
 *
 * The counts at the top, the area and status filters and the 15-minute undo
 * window are worked out here. Plain PHP, unit-tested; it reads nothing.
 *
 * @package Pazhamei
 */

namespace Pazhamei\Domain;

use DateTimeImmutable;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Deliveries for one date.
 */
final class DeliveryBoard {

	public const PENDING     = 'pending';
	public const DELIVERED   = 'delivered';
	public const FAILED      = 'failed';
	public const UNCONFIRMED = 'unconfirmed';

	/** Words shown for each status. */
	public const LABELS = array(
		self::PENDING     => 'Pending',
		self::DELIVERED   => 'Delivered',
		self::FAILED      => 'Not delivered',
		self::UNCONFIRMED => 'Not confirmed by kitchen',
	);

	/**
	 * Build the board.
	 *
	 * @param array<int, array<string, mixed>> $orders      Daily orders of the date: customer_id, meal_type, quantity,
	 *                                                      status, name, area, allergy (bool), marked_at, marked_by.
	 * @param array<int, string>               $user_names  User ID => display name (who marked).
	 * @param string                           $now         'Y-m-d H:i:s' IST.
	 * @param int                              $undo_seconds How long a mark can be undone.
	 * @return array{rows: array<int, array<string, mixed>>, counts: array<string, int>, areas: string[]}
	 */
	public static function build( array $orders, array $user_names, string $now, int $undo_seconds = 900 ): array {
		$by_customer = array();
		foreach ( $orders as $order ) {
			if ( 'cancelled' === ( $order['status'] ?? '' ) ) {
				continue;
			}
			$by_customer[ (int) $order['customer_id'] ][] = $order;
		}

		$rows = array();
		foreach ( $by_customer as $customer_id => $list ) {
			$mix      = array();
			$statuses = array();
			$marked   = '';
			$by       = 0;
			foreach ( $list as $order ) {
				$type         = (string) $order['meal_type'];
				$mix[ $type ] = ( $mix[ $type ] ?? 0 ) + max( 1, (int) ( $order['quantity'] ?? 1 ) );
				$statuses[]   = self::status_of( (string) ( $order['status'] ?? '' ) );
				if ( '' !== (string) ( $order['marked_at'] ?? '' ) && (string) $order['marked_at'] > $marked ) {
					$marked = (string) $order['marked_at'];
					$by     = (int) ( $order['marked_by'] ?? 0 );
				}
			}
			$mix    = LunchMix::sorted( $mix );
			$status = self::combine( $statuses );
			$first  = $list[0];

			$can_undo = in_array( $status, array( self::DELIVERED, self::FAILED ), true )
				&& '' !== $marked
				&& ( strtotime( $now ) - strtotime( $marked ) ) <= $undo_seconds;

			$rows[] = array(
				'customerId'  => $customer_id,
				'name'        => (string) ( $first['name'] ?? '' ),
				'area'        => (string) ( $first['area'] ?? '' ),
				'landmark'    => (string) ( $first['landmark'] ?? '' ),
				'mealLabel'   => LunchMix::label( $mix ),
				'meals'       => LunchMix::total( $mix ),
				'mealTypes'   => array_keys( $mix ),
				'allergy'     => (bool) array_filter( array_column( $list, 'allergy' ) ),
				'status'      => $status,
				'statusLabel' => self::LABELS[ $status ],
				'markedAt'    => '' !== $marked ? ( new DateTimeImmutable( $marked ) )->format( 'g:i A' ) : '',
				'markedBy'    => $by > 0 ? (string) ( $user_names[ $by ] ?? '' ) : '',
				'canUndo'     => $can_undo,
			);
		}

		usort( $rows, static fn( $a, $b ) => array( strtolower( $a['area'] ), strtolower( $a['name'] ) ) <=> array( strtolower( $b['area'] ), strtolower( $b['name'] ) ) );

		return array(
			'rows'   => $rows,
			'counts' => self::counts( $rows ),
			'areas'  => self::areas( $rows ),
		);
	}

	/**
	 * Counts of customer rows: total, done (delivered), remaining (pending),
	 * not delivered and not confirmed.
	 *
	 * @param array<int, array<string, mixed>> $rows Rows.
	 * @return array<string, int>
	 */
	public static function counts( array $rows ): array {
		$by = array_count_values( array_column( $rows, 'status' ) );
		return array(
			'total'       => count( $rows ),
			'done'        => $by[ self::DELIVERED ] ?? 0,
			'remaining'   => $by[ self::PENDING ] ?? 0,
			'failed'      => $by[ self::FAILED ] ?? 0,
			'unconfirmed' => $by[ self::UNCONFIRMED ] ?? 0,
		);
	}

	/**
	 * Rows matching an area and a status ('' = any). "Select all" uses the same filter.
	 *
	 * @param array<int, array<string, mixed>> $rows   Rows.
	 * @param string                           $area   Area text, or ''.
	 * @param string                           $status pending, delivered, failed, unconfirmed, or ''.
	 * @return array<int, array<string, mixed>>
	 */
	public static function filter( array $rows, string $area = '', string $status = '' ): array {
		return array_values(
			array_filter(
				$rows,
				static fn( $row ) => ( '' === $area || $row['area'] === $area ) && ( '' === $status || $row['status'] === $status )
			)
		);
	}

	/**
	 * Distinct areas, sorted, for the filter.
	 *
	 * @param array<int, array<string, mixed>> $rows Rows.
	 * @return string[]
	 */
	public static function areas( array $rows ): array {
		$areas = array_values( array_unique( array_filter( array_column( $rows, 'area' ), static fn( $a ) => '' !== $a ) ) );
		sort( $areas, SORT_NATURAL | SORT_FLAG_CASE );
		return $areas;
	}

	/**
	 * Board status of one daily order.
	 *
	 * @param string $order_status Daily order status.
	 */
	private static function status_of( string $order_status ): string {
		switch ( $order_status ) {
			case 'delivered':
				return self::DELIVERED;
			case 'failed':
				return self::FAILED;
			case 'unconfirmed':
				return self::UNCONFIRMED;
			default:
				return self::PENDING;
		}
	}

	/**
	 * One status for a customer's day (their orders move together; this only
	 * matters if they ever disagree: anything pending shows as pending).
	 *
	 * @param string[] $statuses Board statuses of each order.
	 */
	private static function combine( array $statuses ): string {
		foreach ( array( self::PENDING, self::FAILED, self::UNCONFIRMED ) as $first ) {
			if ( in_array( $first, $statuses, true ) ) {
				return $first;
			}
		}
		return self::DELIVERED;
	}
}
