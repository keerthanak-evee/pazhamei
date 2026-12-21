<?php
/**
 * How a paid order reads for the customer.
 *
 * @package Pazhamei
 */

namespace Pazhamei\Woo;

use Pazhamei\Domain\Dates;
use Pazhamei\Domain\LunchMix;
use Pazhamei\Domain\Money;
use Pazhamei\Domain\PlanHeading;
use Pazhamei\Domain\Plans;
use Pazhamei\Services\Engine;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The order received page, My account → orders and WooCommerce's order
 * emails, in the order builder's words and layout:
 * - "Billing address" reads "Delivery address" (the address is where we deliver);
 * - each plan line reads like the summary panel: "Veg", "2 × ₹900" under it,
 *   the line total on the right; no "Meal type:" or "Lunches:" lines.
 * wp-admin keeps WooCommerce's own words and every detail, except in emails.
 */
final class OrderDisplay {

	/** True while WooCommerce is writing an email (emails go to customers even when sent from wp-admin). */
	private static bool $in_email = false;

	/**
	 * Hooks.
	 */
	public static function register(): void {
		add_filter( 'gettext_woocommerce', array( self::class, 'words' ), 10, 2 );
		add_action( 'woocommerce_email_header', array( self::class, 'email_starts' ), 1 );
		add_action( 'woocommerce_email_footer', array( self::class, 'email_ends' ), 99 );
		add_filter( 'woocommerce_order_item_name', array( self::class, 'item_name' ), 20, 2 );
		add_filter( 'woocommerce_order_item_quantity_html', array( self::class, 'item_quantity' ), 20, 2 );
		add_filter( 'woocommerce_email_order_item_quantity', array( self::class, 'item_quantity' ), 20, 2 );
		add_filter( 'woocommerce_order_item_get_formatted_meta_data', array( self::class, 'item_meta' ), 20, 2 );
		add_action( 'woocommerce_order_details_before_order_table', array( self::class, 'heading' ) );
		add_action( 'wp_enqueue_scripts', array( self::class, 'styles' ) );
		add_filter( 'woocommerce_email_order_items_args', array( self::class, 'email_items' ) );
		add_filter( 'woocommerce_get_order_item_totals', array( self::class, 'totals' ), 20, 2 );
		add_action( 'woocommerce_email_before_order_table', array( self::class, 'email_heading' ), 20, 3 );
	}

	/**
	 * The plan, lunches and dates of a paid order; null when it has no plan lines.
	 * Dates come from the order's packs (empty until it is paid, or while it waits for a resume).
	 *
	 * @param \WC_Order $order Order.
	 * @return array{plan: string, count: string, dates: string}|null
	 */
	public static function facts( \WC_Order $order ): ?array {
		$days    = 0;
		$per_day = 0;
		foreach ( $order->get_items() as $item ) {
			if ( null !== self::plan_line( $item ) ) {
				$days     = Plans::meals_for_code( PlanProducts::plan_code( $item->get_product() ) );
				$per_day += max( 1, (int) $item->get_quantity() );
			}
		}
		if ( $days <= 0 ) {
			return null;
		}
		$start = null;
		$end   = null;
		foreach ( Engine::live()->stores->subscriptions->for_order( (int) $order->get_id() ) as $pack ) {
			$start = null === $start || ( null !== $pack->start_date && $pack->start_date < $start ) ? $pack->start_date : $start;
			$end   = null === $end || ( null !== $pack->end_date && $pack->end_date > $end ) ? $pack->end_date : $end;
		}
		$dates = '';
		if ( null !== $start && null !== $end ) {
			$dates = Dates::weekday_name( $start ) . ' ' . Dates::display( $start ) . ' → ' . Dates::weekday_name( $end ) . ' ' . Dates::display( $end );
		} elseif ( $order->is_paid() ) {
			$dates = 'Starts the day after your current plan ends or you resume';
		}
		return array(
			'plan'  => PlanHeading::plan( $days ),
			'count' => PlanHeading::count( $per_day, $days ),
			'dates' => $dates,
		);
	}

	/**
	 * "6-day plan", "3 lunches a day · 18 lunches" and the dates, above the order table.
	 *
	 * @param mixed $order Order.
	 */
	public static function heading( $order ): void {
		if ( ! $order instanceof \WC_Order || is_admin() ) {
			return;
		}
		$facts = self::facts( $order );
		if ( null === $facts ) {
			return;
		}
		echo '<div class="pz-order-plan"><p class="pz-order-plan__name">' . esc_html( $facts['plan'] ) . '</p><p class="pz-order-plan__count">' . esc_html( $facts['count'] ) . '</p>';
		if ( '' !== $facts['dates'] ) {
			echo '<p class="pz-order-plan__dates">' . esc_html( $facts['dates'] ) . '</p>';
		}
		echo '</div>';
	}

	/**
	 * The same heading in emails (inline styles: email clients ignore style sheets).
	 *
	 * @param mixed $order         Order.
	 * @param bool  $sent_to_admin Sent to the shop.
	 * @param bool  $plain_text    Plain text email.
	 */
	public static function email_heading( $order, $sent_to_admin = false, $plain_text = false ): void {
		if ( ! $order instanceof \WC_Order ) {
			return;
		}
		$facts = self::facts( $order );
		if ( null === $facts ) {
			return;
		}
		$lines = array_filter( array( $facts['plan'], $facts['count'], $facts['dates'] ) );
		if ( $plain_text ) {
			echo esc_html( implode( "\n", $lines ) ) . "\n\n";
			return;
		}
		echo '<p style="margin:0 0 16px;line-height:1.5"><strong style="font-size:17px">' . esc_html( $facts['plan'] ) . '</strong><br>' . esc_html( $facts['count'] );
		if ( '' !== $facts['dates'] ) {
			echo '<br>' . esc_html( $facts['dates'] );
		}
		echo '</p>';
	}

	/**
	 * Styles for the order received page and My account orders.
	 */
	public static function styles(): void {
		if ( function_exists( 'is_checkout' ) && ( is_checkout() || is_account_page() ) ) {
			wp_enqueue_style( 'pz-order-display', PZ_CORE_URL . 'assets/css/order-display.css', array(), PZ_VERSION );
		}
	}

	/**
	 * Totals rows for customers: "Subtotal" kept on the order received page (its block
	 * drops the row named cart_subtotal), the coupon code in the discount label, no payment method
	 * row in between (it is shown above the table).
	 *
	 * @param array<string, array{label: string, value: string}> $rows  Rows.
	 * @param mixed                                              $order Order.
	 * @return array<string, array{label: string, value: string}>
	 */
	public static function totals( $rows, $order ) {
		if ( ! $order instanceof \WC_Order || ! self::for_customer() || null === self::facts_lines( $order ) ) {
			return $rows;
		}
		$out = array();
		foreach ( $rows as $key => $row ) {
			if ( 'cart_subtotal' === $key ) {
				$key = 'pz_subtotal';
			} elseif ( 'discount' === $key && $order->get_coupon_codes() ) {
				$row['label'] = sprintf( 'Discount (%s):', implode( ', ', array_map( 'strtoupper', $order->get_coupon_codes() ) ) );
			}
			$out[ $key ] = $row;
		}
		return $out;
	}

	/**
	 * Does the order have plan lines?
	 *
	 * @param \WC_Order $order Order.
	 */
	private static function facts_lines( \WC_Order $order ): ?bool {
		foreach ( $order->get_items() as $item ) {
			if ( null !== self::plan_line( $item ) ) {
				return true;
			}
		}
		return null;
	}

	/**
	 * No product photos in the email's order table (the rows read "Veg / 2 × ₹900").
	 *
	 * @param array<string, mixed> $args Template arguments.
	 * @return array<string, mixed>
	 */
	public static function email_items( $args ) {
		$args['show_image'] = false;
		return $args;
	}

	/** Email writing starts. */
	public static function email_starts(): void {
		self::$in_email = true;
	}

	/** Email writing ends. */
	public static function email_ends(): void {
		self::$in_email = false;
	}

	/**
	 * Is a customer reading this (front end or an email)?
	 */
	private static function for_customer(): bool {
		return self::$in_email || ! is_admin() || wp_doing_ajax();
	}

	/**
	 * "Billing address" → "Delivery address" for customers.
	 *
	 * @param string $translation Translated text.
	 * @param string $text        Original text.
	 */
	public static function words( $translation, $text ) {
		if ( ( 'Billing address' === $text || 'Billing Address' === $text ) && self::for_customer() ) {
			return __( 'Delivery address', 'pazhamei-core' );
		}
		// Emails: the "2 × ₹900" line under each meal type says the quantity, so its column has no heading.
		if ( 'Quantity' === $text && self::$in_email ) {
			return '';
		}
		return $translation;
	}

	/**
	 * The plan line of an order item, or null for other products.
	 *
	 * @param mixed $item Order item.
	 * @return array{type: string, quantity: int, each: string}|null
	 */
	private static function plan_line( $item ): ?array {
		if ( ! $item instanceof \WC_Order_Item_Product ) {
			return null;
		}
		$product = $item->get_product();
		if ( ! $product instanceof \WC_Product || '' === PlanProducts::plan_code( $product ) ) {
			return null;
		}
		$quantity = max( 1, (int) $item->get_quantity() );
		return array(
			'type'     => LunchMix::SHORT[ PlanProducts::meal_type( $product ) ] ?? PlanProducts::meal_type( $product ),
			'quantity' => $quantity,
			'each'     => Money::rupees( (float) $item->get_subtotal() / $quantity ),
		);
	}

	/**
	 * "Veg" with "2 × ₹900" under it.
	 *
	 * @param string $name Item name HTML.
	 * @param mixed  $item Order item.
	 */
	public static function item_name( $name, $item ) {
		$line = self::for_customer() ? self::plan_line( $item ) : null;
		if ( null === $line ) {
			return $name;
		}
		return '<span class="pz-line__name">' . esc_html( $line['type'] ) . '</span><br><small class="pz-line__each">' . esc_html( $line['quantity'] . ' × ' . $line['each'] ) . '</small>';
	}

	/**
	 * No separate " × 2" after the name: it is in the "2 × ₹900" line.
	 *
	 * @param string $html Quantity HTML.
	 * @param mixed  $item Order item.
	 */
	public static function item_quantity( $html, $item ) {
		return self::for_customer() && null !== self::plan_line( $item ) ? '' : $html;
	}

	/**
	 * No "Meal type:" or "Lunches:" lines under plan items for customers.
	 *
	 * @param array<int|string, object> $meta Formatted meta.
	 * @param mixed                     $item Order item.
	 * @return array<int|string, object>
	 */
	public static function item_meta( $meta, $item ) {
		return self::for_customer() && null !== self::plan_line( $item ) ? array() : $meta;
	}
}
