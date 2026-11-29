<?php
/**
 * Datasets: the columns and rows of each CSV export, from plain arrays.
 *
 * The WordPress side (Admin\ExportsPage) gathers the data; this class only
 * shapes it, so the columns are unit-tested.
 *
 * @package Pazhamei
 */

namespace Pazhamei\Export;

use Pazhamei\Domain\Plans;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Export shapes.
 */
final class Datasets {

	/**
	 * Daily orders for one date: what the kitchen or the delivery person needs.
	 *
	 * @return array<int, array{0: string, 1: string, 2: string}>
	 */
	public static function daily_order_columns(): array {
		return array(
			array( 'date', 'Date', CsvWriter::TEXT ),
			array( 'order_id', 'Order ID', CsvWriter::NUMBER ),
			array( 'customer_id', 'Customer ID', CsvWriter::NUMBER ),
			array( 'customer', 'Customer', CsvWriter::TEXT ),
			array( 'mobile', 'Mobile', CsvWriter::TEXT ),
			array( 'meal_type', 'Meal type', CsvWriter::TEXT ),
			array( 'quantity', 'Quantity', CsvWriter::NUMBER ),
			array( 'status', 'Status', CsvWriter::TEXT ),
			array( 'address', 'Delivery address', CsvWriter::TEXT ),
			array( 'pincode', 'Pincode', CsvWriter::TEXT ),
			array( 'allergens', 'Allergens', CsvWriter::TEXT ),
			array( 'instructions', 'Instructions', CsvWriter::TEXT ),
		);
	}

	/**
	 * Rows for the daily orders export.
	 *
	 * @param array<int, array<string, mixed>>                $orders Rows of wp_pz_daily_orders.
	 * @param array<int, array{name: string, mobile: string}> $people Customer ID => name and mobile.
	 * @return array<int, array<string, mixed>>
	 */
	public static function daily_orders( array $orders, array $people ): array {
		$rows = array();
		foreach ( $orders as $order ) {
			if ( 'cancelled' === ( $order['status'] ?? '' ) ) {
				continue; // Cancelled by a holiday or an admin skip: the kitchen must not cook it, so it is not in the kitchen's file.
			}
			$address   = json_decode( (string) ( $order['address_json'] ?? '' ), true );
			$address   = is_array( $address ) ? $address : array();
			$allergens = json_decode( (string) ( $order['allergens_json'] ?? '' ), true );
			$allergens = is_array( $allergens ) ? $allergens : array();
			$names     = array();
			foreach ( $allergens as $item ) {
				$names[] = is_array( $item ) ? (string) ( $item['name'] ?? '' ) . ( isset( $item['severity'] ) ? ' (' . $item['severity'] . ')' : '' ) : (string) $item;
			}
			$line = array_filter(
				array_map( 'trim', array( (string) ( $address['line1'] ?? $address['address_1'] ?? '' ), (string) ( $address['line2'] ?? $address['address_2'] ?? '' ), (string) ( $address['city'] ?? '' ) ) ),
				static fn( string $part ): bool => '' !== $part
			);

			$customer_id = (int) ( $order['customer_id'] ?? 0 );
			$rows[]      = array(
				'date'         => (string) ( $order['service_date'] ?? '' ),
				'order_id'     => (int) ( $order['id'] ?? 0 ),
				'customer_id'  => $customer_id,
				'customer'     => (string) ( $people[ $customer_id ]['name'] ?? '' ),
				'mobile'       => (string) ( $people[ $customer_id ]['mobile'] ?? '' ),
				'meal_type'    => Plans::MEAL_TYPES[ $order['meal_type'] ?? '' ] ?? (string) ( $order['meal_type'] ?? '' ),
				'quantity'     => (int) ( $order['quantity'] ?? 1 ),
				'status'       => (string) ( $order['status'] ?? '' ),
				'address'      => implode( ', ', $line ),
				'pincode'      => (string) ( $address['postcode'] ?? $address['pincode'] ?? '' ),
				'allergens'    => implode( '; ', array_filter( $names ) ),
				'instructions' => (string) ( $order['instructions'] ?? '' ),
			);
		}
		return $rows;
	}

	/**
	 * Subscriptions (the list on Pazhamei → Subscriptions).
	 *
	 * @return array<int, array{0: string, 1: string, 2: string}>
	 */
	public static function subscription_columns(): array {
		return array(
			array( 'id', 'Pack ID', CsvWriter::NUMBER ),
			array( 'customer_id', 'Customer ID', CsvWriter::NUMBER ),
			array( 'customer', 'Customer', CsvWriter::TEXT ),
			array( 'order_id', 'Order ID', CsvWriter::NUMBER ),
			array( 'plan', 'Plan', CsvWriter::TEXT ),
			array( 'meal_type', 'Meal type', CsvWriter::TEXT ),
			array( 'start', 'Start', CsvWriter::TEXT ),
			array( 'end', 'End', CsvWriter::TEXT ),
			array( 'used', 'Meals used', CsvWriter::NUMBER ),
			array( 'total', 'Meals in pack', CsvWriter::NUMBER ),
			array( 'status', 'Status', CsvWriter::TEXT ),
		);
	}

	/**
	 * Customers.
	 *
	 * @return array<int, array{0: string, 1: string, 2: string}>
	 */
	public static function customer_columns(): array {
		return array(
			array( 'id', 'Customer ID', CsvWriter::NUMBER ),
			array( 'name', 'Name', CsvWriter::TEXT ),
			array( 'email', 'Email', CsvWriter::TEXT ),
			array( 'mobile', 'Mobile', CsvWriter::TEXT ),
			array( 'address', 'Address', CsvWriter::TEXT ),
			array( 'pincode', 'Pincode', CsvWriter::TEXT ),
			array( 'registered', 'Registered', CsvWriter::TEXT ),
			array( 'packs', 'Packs bought', CsvWriter::NUMBER ),
			array( 'current_plan', 'Current plan', CsvWriter::TEXT ),
			array( 'current_status', 'Current status', CsvWriter::TEXT ),
			array( 'current_end', 'Current pack ends', CsvWriter::TEXT ),
		);
	}

	/**
	 * Enquiries.
	 *
	 * @return array<int, array{0: string, 1: string, 2: string}>
	 */
	public static function enquiry_columns(): array {
		return array(
			array( 'id', 'ID', CsvWriter::NUMBER ),
			array( 'created_at', 'Received', CsvWriter::TEXT ),
			array( 'name', 'Name', CsvWriter::TEXT ),
			array( 'mobile', 'Mobile', CsvWriter::TEXT ),
			array( 'email', 'Email', CsvWriter::TEXT ),
			array( 'area', 'Area', CsvWriter::TEXT ),
			array( 'pincode', 'Pincode', CsvWriter::TEXT ),
			array( 'plan_interest', 'Plan', CsvWriter::TEXT ),
			array( 'meal_type', 'Meal type', CsvWriter::TEXT ),
			array( 'preferred_start', 'Preferred start', CsvWriter::TEXT ),
			array( 'message', 'Message', CsvWriter::TEXT ),
			array( 'status', 'Status', CsvWriter::TEXT ),
			array( 'notes', 'Notes', CsvWriter::TEXT ),
		);
	}
}
