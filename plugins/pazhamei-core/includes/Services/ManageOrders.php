<?php
/**
 * ManageOrders: the Orders screen of /manage (a read view of WooCommerce orders).
 *
 * For each order: the plan, lunches a day by meal type, the start date, the
 * coupon, the delivery charge line, the total, the payment status and (for
 * Razorpay) the payment reference. Filters: date range, status and plan.
 * Nothing is changed here; refunds stay in WooCommerce.
 *
 * @package Pazhamei
 */

namespace Pazhamei\Services;

use Pazhamei\Domain\Dates;
use Pazhamei\Domain\LunchMix;
use Pazhamei\Domain\Plans;
use Pazhamei\Woo\CheckoutFields;
use Pazhamei\Woo\PlanProducts;
use WC_Order;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Order rows for the admin portal.
 */
final class ManageOrders {

	/** Most orders listed. */
	public const LIMIT = 100;

	/**
	 * Orders matching the filters, newest first.
	 *
	 * @param array{from?: string, to?: string, status?: string, plan?: string} $filters from and to are Y-m-d, status is a WooCommerce status without "wc-", plan is TRIAL, D6 or D26.
	 * @return array<int, array<string, mixed>>
	 */
	public static function list( array $filters ): array {
		if ( ! function_exists( 'wc_get_orders' ) ) {
			return array();
		}
		$args = array(
			'limit'   => 300,
			'orderby' => 'date',
			'order'   => 'DESC',
			'return'  => 'objects',
			'status'  => '' !== ( $filters['status'] ?? '' ) ? array( $filters['status'] ) : array_keys( wc_get_order_statuses() ),
		);
		$from = Dates::is_valid( (string) ( $filters['from'] ?? '' ) ) ? $filters['from'] : '';
		$to   = Dates::is_valid( (string) ( $filters['to'] ?? '' ) ) ? $filters['to'] : '';
		if ( '' !== $from || '' !== $to ) {
			$args['date_created'] = ( '' !== $from ? $from : '2020-01-01' ) . '...' . ( '' !== $to ? $to : '2100-01-01' );
		}
		$rows = array();
		foreach ( wc_get_orders( $args ) as $order ) {
			if ( ! $order instanceof WC_Order || $order instanceof \WC_Order_Refund ) {
				continue;
			}
			$row = self::row( $order );
			if ( '' !== ( $filters['plan'] ?? '' ) && $row['planCode'] !== $filters['plan'] ) {
				continue;
			}
			$rows[] = $row;
			if ( count( $rows ) >= self::LIMIT ) {
				break;
			}
		}
		return $rows;
	}

	/**
	 * One order for the screen.
	 *
	 * @param WC_Order $order Order.
	 * @return array<string, mixed>
	 */
	public static function row( WC_Order $order ): array {
		$plan_code = '';
		foreach ( $order->get_items() as $item ) {
			$product = $item instanceof \WC_Order_Item_Product ? $item->get_product() : null;
			if ( $product ) {
				$plan_code = PlanProducts::plan_code( $product );
				if ( '' !== $plan_code ) {
					break;
				}
			}
		}
		$plan    = '' !== $plan_code ? ( Plans::all()[ Plans::slug_for_code( $plan_code ) ] ?? null ) : null;
		$mix     = $order->get_meta( '_pz_lunches' );
		$mix     = is_string( $mix ) ? json_decode( $mix, true ) : $mix;
		$mix     = is_array( $mix ) ? array_map( 'intval', $mix ) : array();
		if ( ! $mix ) {
			// Orders from before the lunches meta existed: read the lines (quantity = lunches a day).
			foreach ( $order->get_items() as $item ) {
				$product = $item instanceof \WC_Order_Item_Product ? $item->get_product() : null;
				$type    = $product ? PlanProducts::meal_type( $product ) : '';
				if ( '' !== $type ) {
					$mix[ $type ] = ( $mix[ $type ] ?? 0 ) + max( 1, (int) $item->get_quantity() );
				}
			}
		}
		$ship    = $order->get_meta( '_pz_delivery' );
		$ship    = is_array( $ship ) ? $ship : array();
		$start   = (string) $order->get_meta( CheckoutFields::META );
		$start   = '' !== $start ? $start : (string) $order->get_meta( CheckoutFields::BLOCK_META );
		$created = $order->get_date_created();
		$method  = $order->get_payment_method();
		$paid    = $order->is_paid();
		return array(
			'id'         => $order->get_id(),
			'number'     => $order->get_order_number(),
			'date'       => $created ? Dates::display( wp_date( 'Y-m-d', $created->getTimestamp() ) ) : '',
			'customerId' => (int) $order->get_customer_id(),
			'customer'   => trim( $order->get_billing_first_name() . ' ' . $order->get_billing_last_name() ),
			'planCode'   => $plan_code,
			'plan'       => $plan ? $plan['name'] . ' (' . $plan['label'] . ')' : '—',
			'mix'        => $mix ? LunchMix::label( $mix ) : '—',
			'start'      => Dates::is_valid( $start ) ? Dates::display( $start ) : '—',
			'coupon'     => implode( ', ', array_map( 'strtoupper', $order->get_coupon_codes() ) ),
			'discount'   => (float) $order->get_discount_total(),
			'delivery'   => (float) ( $ship['total'] ?? 0 ),
			'deliveryLabel' => (string) ( $ship['label'] ?? '' ),
			'total'      => (float) $order->get_total(),
			'status'     => $order->get_status(),
			'statusName' => wc_get_order_status_name( $order->get_status() ),
			'paid'       => $paid,
			'payment'    => $paid ? 'Paid' : 'Not paid',
			'method'     => $order->get_payment_method_title(),
			// A reference only for Razorpay; never card or other payment details.
			'ref'        => 'razorpay' === $method ? (string) $order->get_transaction_id() : '',
		);
	}

	/**
	 * One order for the receipt, or null when it is not a real order.
	 *
	 * @param int $id Order ID.
	 */
	public static function find( int $id ): ?WC_Order {
		$order = $id > 0 && function_exists( 'wc_get_order' ) ? wc_get_order( $id ) : false;
		return $order instanceof WC_Order && ! $order instanceof \WC_Order_Refund ? $order : null;
	}
}
