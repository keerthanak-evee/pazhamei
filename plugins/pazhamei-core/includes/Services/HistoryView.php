<?php
/**
 * HistoryView: every pack the customer has bought, newest first, with the
 * days that were delivered, not delivered (failed), skipped or cancelled by
 * a holiday. Shown on /account/history (pz/order-history), next to the
 * payments, which come from WooCommerce.
 *
 * Plain PHP on top of the Engine, so it is unit-tested.
 *
 * @package Pazhamei
 */

namespace Pazhamei\Services;

use Pazhamei\Domain\Dates;
use Pazhamei\Domain\DayStatus;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The customer's pack history.
 */
final class HistoryView {

	/**
	 * Build the view.
	 *
	 * @param Engine $engine      Engine.
	 * @param int    $customer_id Customer.
	 * @return array<int, array<string, mixed>> Packs, newest first.
	 */
	public static function packs( Engine $engine, int $customer_id ): array {
		$by_pack = array();
		foreach ( $engine->stores->schedule->for_customer( $customer_id ) as $day ) {
			$by_pack[ $day->subscription_id ][] = $day;
		}

		$log = $engine->stores->change_log->for_entity( 'customer', $customer_id );

		$out = array();
		foreach ( array_reverse( $engine->stores->subscriptions->for_customer( $customer_id ) ) as $pack ) {
			$days      = $by_pack[ $pack->id ] ?? array();
			$delivered = array();
			$failed    = array();
			$skipped   = 0;
			$unmarked  = 0; // Closed at 23:30 without a kitchen mark: counted as a lunch, never listed as "Delivered".
			foreach ( $days as $day ) {
				$label = Dates::weekday_name( $day->service_date ) . ' ' . Dates::display( $day->service_date );
				if ( DayStatus::DELIVERED === $day->status ) {
					$delivered[] = $label;
				} elseif ( DayStatus::FAILED === $day->status ) {
					$failed[] = $label;
				} elseif ( DayStatus::UNCONFIRMED === $day->status ) {
					++$unmarked;
				} elseif ( DayStatus::SKIPPED === $day->status ) {
					++$skipped;
				}
			}

			$view         = DashboardView::pack( $pack );
			$original_end = self::original_end( $log, $pack->id );
			$revised      = null !== $original_end && null !== $pack->end_date && $original_end !== $pack->end_date;

			$out[] = $view + array(
				'orderId'        => $pack->order_id,
				'delivered'      => $delivered,
				'failed'         => $failed,
				'skipped'        => $skipped,
				'deliveredCount' => count( $delivered ) + $unmarked,
				'originalEnd'    => null === $original_end ? $view['end'] : Dates::weekday_name( $original_end ) . ' ' . Dates::display( $original_end ),
				'endRevised'     => $revised,
			);
		}
		return $out;
	}

	/**
	 * The end date the pack first got: the first reflow entry in the change
	 * log that gave this pack an end date. Later changes (skips, pauses,
	 * holidays, credits) move the end date; this one never moves.
	 *
	 * @param array<int, array<string, mixed>> $log     The customer's change log entries, oldest first.
	 * @param int                              $pack_id Pack ID.
	 * @return string|null Y-m-d, or null when the log has no such entry.
	 */
	public static function original_end( array $log, int $pack_id ): ?string {
		foreach ( $log as $entry ) {
			if ( 'reflow' !== ( $entry['action'] ?? '' ) ) {
				continue;
			}
			$new = json_decode( (string) ( $entry['new_json'] ?? '' ), true );
			$end = is_array( $new ) ? ( $new['packs'][ $pack_id ]['end_date'] ?? null ) : null;
			if ( is_string( $end ) && '' !== $end ) {
				return $end;
			}
		}
		return null;
	}
}
