<?php
/**
 * KitchenService: the kitchen portal's data for one date, and the same
 * data for the 20:05 kitchen summary email.
 *
 * - counts(): Veg / Non-Veg / Mixed and the total (Domain\KitchenCounts),
 *   "confirmed" from the daily orders after the 20:00 lock, "provisional"
 *   from the schedule before it, plus skipped and paused days.
 * - allergies(): the lunches whose customer has allergies or special
 *   instructions (Domain\AllergyList). After the lock this uses the
 *   snapshot frozen in each daily order; before it, the customer's current
 *   profile and the pack's delivery address.
 *
 * Reads only; it changes nothing.
 *
 * @package Pazhamei
 */

namespace Pazhamei\Services;

use Pazhamei\Domain\AllergyList;
use Pazhamei\Domain\Dates;
use Pazhamei\Domain\DayStatus;
use Pazhamei\Domain\DeliveryBoard;
use Pazhamei\Domain\KitchenCounts;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Kitchen figures.
 */
final class KitchenService {

	/** From this IST time, lunches still pending are flagged to the admin (owner, 21 Dec 2026). */
	public const PENDING_FROM = '18:00';

	/** Every schedule status, so the counts see skipped and paused days too. */
	private const ALL_STATUSES = array(
		DayStatus::SCHEDULED,
		DayStatus::SKIPPED,
		DayStatus::PAUSED,
		DayStatus::LOCKED,
		DayStatus::DELIVERED,
		DayStatus::UNCONFIRMED,
		DayStatus::FAILED,
		DayStatus::HOLIDAY_CANCELLED,
	);

	private Engine $engine;

	/**
	 * Constructor.
	 *
	 * @param Engine $engine Engine (stores, clock, cutoff).
	 */
	public function __construct( Engine $engine ) {
		$this->engine = $engine;
	}

	/**
	 * Counts for a date (see Domain\KitchenCounts).
	 *
	 * @param string $date 'Y-m-d'.
	 * @return array{date: string, confirmed: bool, types: array<string, int>, total: int, skipped: int, paused: int}
	 */
	public function counts( string $date ): array {
		$packs = array();
		$days  = array();
		foreach ( $this->engine->stores->schedule->in_range( $date, $date, self::ALL_STATUSES ) as $day ) {
			$packs[ $day->subscription_id ] ??= $this->engine->stores->subscriptions->find( $day->subscription_id );
			$days[] = array(
				'status'    => $day->status,
				'meal_type' => $day->meal_type,
				'quantity'  => $packs[ $day->subscription_id ] ? $packs[ $day->subscription_id ]->quantity : 1,
			);
		}

		return array( 'date' => $date ) + KitchenCounts::for_date(
			$this->engine->is_locked( $date ),
			$days,
			$this->engine->stores->daily_orders->for_date( $date )
		);
	}

	/**
	 * Allergy list for a date (see Domain\AllergyList).
	 *
	 * @param string $date 'Y-m-d'.
	 * @return array<int, array<string, mixed>>
	 */
	public function allergies( string $date ): array {
		$counts = $this->counts( $date );
		$rows   = $counts['confirmed'] ? $this->from_orders( $date ) : $this->from_schedule( $date );
		return AllergyList::build( $rows );
	}

	/**
	 * Rows from the frozen daily orders (after the lock).
	 *
	 * @param string $date 'Y-m-d'.
	 * @return array<int, array<string, mixed>>
	 */
	private function from_orders( string $date ): array {
		$rows = array();
		foreach ( $this->engine->stores->daily_orders->for_date( $date ) as $order ) {
			if ( 'cancelled' === ( $order['status'] ?? '' ) ) {
				continue;
			}
			$address   = json_decode( (string) ( $order['address_json'] ?? '' ), true );
			$allergens = json_decode( (string) ( $order['allergens_json'] ?? '' ), true );
			$rows[]    = self::row(
				(int) $order['customer_id'],
				(string) $order['meal_type'],
				is_array( $address ) ? $address : array(),
				is_array( $allergens ) ? $allergens : array(),
				(string) ( $order['instructions'] ?? '' ),
				(int) ( $order['quantity'] ?? 1 )
			);
		}
		return $rows;
	}

	/**
	 * Rows from the schedule and current profiles (before the lock).
	 *
	 * @param string $date 'Y-m-d'.
	 * @return array<int, array<string, mixed>>
	 */
	private function from_schedule( string $date ): array {
		$stores = $this->engine->stores;
		$rows   = array();
		foreach ( $stores->schedule->in_range( $date, $date, array( DayStatus::SCHEDULED, DayStatus::LOCKED ) ) as $day ) {
			$pack    = $stores->subscriptions->find( $day->subscription_id );
			$profile = $stores->profiles->get( $day->customer_id ) ?? array();
			$rows[]  = self::row(
				$day->customer_id,
				$day->meal_type,
				$pack ? $this->engine->customers->delivery_address( $pack ) : array(),
				$stores->profiles->allergens( $day->customer_id ),
				(string) ( $profile['instructions'] ?? '' ),
				$pack ? $pack->quantity : 1
			);
		}
		return $rows;
	}

	/**
	 * One lunch, in the shape AllergyList expects.
	 *
	 * @param int                   $customer_id  Customer.
	 * @param string                $meal_type    VEG, NONVEG or MIXED.
	 * @param array<string, mixed>  $address      Delivery address (name, address_2, city, postcode).
	 * @param array<int, mixed>     $allergens    {name, severity} items.
	 * @param string                $instructions Special instructions.
	 * @param int                   $quantity     Lunches of this type.
	 * @return array<string, mixed>
	 */
	private static function row( int $customer_id, string $meal_type, array $address, array $allergens, string $instructions, int $quantity = 1 ): array {
		$name = trim( (string) ( $address['name'] ?? '' ) );
		return array(
			'customer_id'  => $customer_id,
			'name'         => '' !== $name ? $name : 'Customer #' . $customer_id,
			'area'         => self::area( $address ),
			'meal_type'    => $meal_type,
			'quantity'     => $quantity,
			'allergens'    => $allergens,
			'instructions' => $instructions,
		);
	}

	/**
	 * A short delivery area: the locality line and the pincode, e.g. "Adyar, 600020".
	 *
	 * @param array<string, mixed> $address Delivery address.
	 */
	public static function area( array $address ): string {
		// The area name from Delivery areas when the order has one (21 Dec 2026). Older snapshots had
		// the locality in address_2 and no 'area' or 'landmark' key.
		$place = trim( (string) ( $address['area'] ?? '' ) );
		if ( '' === $place && ! array_key_exists( 'landmark', $address ) ) {
			$place = trim( (string) ( $address['address_2'] ?? '' ) );
		}
		$post  = trim( (string) ( $address['postcode'] ?? '' ) );
		if ( '' === $place && '' === $post ) {
			$place = trim( (string) ( $address['city'] ?? '' ) );
		}
		return implode( ', ', array_filter( array( $place, $post ) ) );
	}

	/**
	 * The Deliveries list for a date: one row per customer (Domain\DeliveryBoard).
	 *
	 * @param string        $date         'Y-m-d'.
	 * @param callable|null $resolve_name Turns a user ID into a display name (who marked a row).
	 * @return array{date: string, rows: array<int, array<string, mixed>>, counts: array<string, int>, areas: string[]}
	 */
	public function deliveries( string $date, ?callable $resolve_name = null ): array {
		$orders = array();
		$users  = array();
		foreach ( $this->engine->stores->daily_orders->for_date( $date ) as $order ) {
			if ( 'cancelled' === ( $order['status'] ?? '' ) ) {
				continue;
			}
			$address   = json_decode( (string) ( $order['address_json'] ?? '' ), true );
			$allergens = json_decode( (string) ( $order['allergens_json'] ?? '' ), true );
			$address   = is_array( $address ) ? $address : array();
			$name      = trim( (string) ( $address['name'] ?? '' ) );
			$by        = (int) ( $order['marked_by'] ?? 0 );
			if ( $by > 0 && $resolve_name && ! isset( $users[ $by ] ) ) {
				$users[ $by ] = (string) $resolve_name( $by );
			}
			$orders[] = array(
				'customer_id' => (int) $order['customer_id'],
				'meal_type'   => (string) $order['meal_type'],
				'quantity'    => (int) ( $order['quantity'] ?? 1 ),
				'status'      => (string) ( $order['status'] ?? '' ),
				'name'        => '' !== $name ? $name : 'Customer #' . (int) $order['customer_id'],
				'area'        => self::area( $address ),
				'landmark'    => trim( (string) ( $address['landmark'] ?? '' ) ),
				'allergy'     => ( is_array( $allergens ) && $allergens ) || '' !== trim( (string) ( $order['instructions'] ?? '' ) ),
				'marked_at'   => (string) ( $order['marked_at'] ?? '' ),
				'marked_by'   => $by,
			);
		}
		return array( 'date' => $date ) + DeliveryBoard::build( $orders, $users, $this->engine->stamp(), DeliveryService::UNDO_SECONDS );
	}

	/**
	 * What the admin should look at: Not delivered (flagged for offline
	 * handling), Not confirmed by kitchen (closed at 23:30 unmarked), and
	 * Pending (today after 18:00, and any earlier day left pending). Looks
	 * back a week.
	 *
	 * @param callable|null $resolve_name User ID => display name.
	 * @param int           $days_back    Days before today to include.
	 * @return array<int, array<string, mixed>> Rows (as in deliveries()) with 'date' and 'dateLabel', newest day first.
	 */
	public function follow_up( ?callable $resolve_name = null, int $days_back = 7 ): array {
		$today = $this->engine->today();
		$late  = $this->engine->now()->format( 'H:i' ) >= self::PENDING_FROM;
		$out   = array();
		for ( $i = 0; $i <= $days_back; $i++ ) {
			$date = Dates::add_days( $today, -$i );
			foreach ( $this->deliveries( $date, $resolve_name )['rows'] as $row ) {
				$flag = DeliveryBoard::FAILED === $row['status'] || DeliveryBoard::UNCONFIRMED === $row['status']
					|| ( DeliveryBoard::PENDING === $row['status'] && ( $date < $today || $late ) );
				if ( $flag ) {
					$out[] = $row + array(
						'date'      => $date,
						'dateLabel' => Dates::weekday_name( $date ) . ' ' . Dates::display( $date ),
					);
				}
			}
		}
		return $out;
	}
}
