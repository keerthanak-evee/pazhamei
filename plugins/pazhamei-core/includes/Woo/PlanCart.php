<?php
/**
 * PlanCart: the plan rules and the delivery charge in the WooCommerce cart.
 *
 *  - Order rules (Domain\OrderRules) on every cart check: one plan length,
 *    1 to N lunches, trial alone. A cart filled any other way (for example
 *    through the Store API) is refused at checkout.
 *  - Delivery charge: a cart fee worked out on the server from the delivery
 *    pincode (Delivery areas) and the plan length: "Delivery to Porur ·
 *    26 days × ₹20". It is recalculated whenever the address changes.
 *    WooCommerce coupons never discount fees, so a coupon only reduces the
 *    meals.
 *  - An unserved pincode shows "We don’t deliver to <pincode> yet" and
 *    blocks payment.
 *  - At payment the order gets its own copy of the delivery line
 *    (_pz_delivery) and of the lunches (_pz_lunches), and the prices,
 *    quantities and charge are checked against the server's figures.
 *
 * @package Pazhamei
 */

namespace Pazhamei\Woo;

use Pazhamei\Domain\DeliveryQuote;
use Pazhamei\Domain\OrderRules;
use Pazhamei\Domain\Plans;
use Pazhamei\Services\DeliveryAreaService;
use Pazhamei\Settings;
use WC_Cart;
use WC_Order;
use WC_Order_Item_Fee;
use WC_Order_Item_Product;
use WC_Product;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Cart rules and the delivery fee.
 */
final class PlanCart {

	/** Order meta: the delivery line, fixed at purchase. */
	public const DELIVERY_META = '_pz_delivery';

	/** Order meta: lunches a day by meal type, e.g. {"VEG":2,"NONVEG":1}. */
	public const LUNCHES_META = '_pz_lunches';

	/** Prefix of the delivery fee's ID (WooCommerce makes the ID from the name). */
	private const FEE_PREFIX = 'delivery-to-';

	/**
	 * Add the hooks.
	 */
	public static function register(): void {
		add_action( 'woocommerce_check_cart_items', array( self::class, 'check' ) );
		add_action( 'woocommerce_cart_calculate_fees', array( self::class, 'add_fee' ) );
	}

	/* ---------- Reading lines ---------- */

	/**
	 * Plan lines in the cart.
	 *
	 * @return array<int, array{plan_code: string, meal_type: string, quantity: int, product_id: int}>
	 */
	public static function cart_lines(): array {
		if ( ! function_exists( 'WC' ) || ! WC()->cart ) {
			return array();
		}
		$lines = array();
		foreach ( WC()->cart->get_cart() as $item ) {
			$product = $item['data'] ?? null;
			if ( $product instanceof WC_Product ) {
				$line = self::line( $product, (int) ( $item['quantity'] ?? 0 ) );
				if ( null !== $line ) {
					$lines[] = $line;
				}
			}
		}
		return $lines;
	}

	/**
	 * Plan lines of an order.
	 *
	 * @param WC_Order $order Order.
	 * @return array<int, array{plan_code: string, meal_type: string, quantity: int, product_id: int}>
	 */
	public static function order_lines( WC_Order $order ): array {
		$lines = array();
		foreach ( $order->get_items() as $item ) {
			$product = $item instanceof WC_Order_Item_Product ? $item->get_product() : null;
			if ( $product instanceof WC_Product ) {
				$line = self::line( $product, (int) $item->get_quantity() );
				if ( null !== $line ) {
					$lines[] = $line;
				}
			}
		}
		return $lines;
	}

	/**
	 * One plan line, or null for any other product.
	 *
	 * @param WC_Product $product  Product or variation.
	 * @param int        $quantity Lunches a day.
	 * @return array{plan_code: string, meal_type: string, quantity: int, product_id: int}|null
	 */
	private static function line( WC_Product $product, int $quantity ): ?array {
		$code = PlanProducts::plan_code( $product );
		if ( '' === $code ) {
			return null;
		}
		return array(
			'plan_code'  => $code,
			'meal_type'  => PlanProducts::meal_type( $product ),
			'quantity'   => $quantity,
			'product_id' => (int) $product->get_id(),
		);
	}

	/**
	 * Plan length in days for these lines (the first line's plan).
	 *
	 * @param array<int, array{plan_code: string}> $lines Lines.
	 */
	public static function plan_days( array $lines ): int {
		return $lines ? Plans::meals_for_code( (string) $lines[0]['plan_code'] ) : 0;
	}

	/* ---------- Cart ---------- */

	/**
	 * The delivery pincode WooCommerce has for the shopper now. Plans are
	 * virtual products, so checkout collects the billing address (shown as
	 * the delivery address); a cart that needs shipping uses that instead.
	 */
	public static function customer_pincode(): string {
		if ( ! function_exists( 'WC' ) || ! WC()->customer ) {
			return '';
		}
		$shipping = WC()->cart && WC()->cart->needs_shipping();
		return trim( (string) ( $shipping ? WC()->customer->get_shipping_postcode() : WC()->customer->get_billing_postcode() ) );
	}

	/**
	 * The delivery line for the cart, or null when the cart has no plan.
	 *
	 * @return array<string, mixed>|null DeliveryQuote::for_pincode() result.
	 */
	public static function cart_quote(): ?array {
		$lines = self::cart_lines();
		if ( ! $lines ) {
			return null;
		}
		$pincode = self::customer_pincode();
		return DeliveryQuote::for_pincode( $pincode, DeliveryAreaService::lookup( $pincode ), self::plan_days( $lines ) );
	}

	/**
	 * woocommerce_check_cart_items: refuse a cart that breaks the order rules,
	 * or whose delivery pincode we don't serve.
	 */
	public static function check(): void {
		$lines = self::cart_lines();
		if ( ! $lines ) {
			return;
		}
		foreach ( OrderRules::errors( $lines, Settings::max_lunches(), (bool) Settings::get( 'trial_enabled' ) ) as $message ) {
			wc_add_notice( $message, 'error' );
		}
		$pincode = self::customer_pincode();
		if ( '' !== $pincode && null === DeliveryAreaService::lookup( $pincode ) ) {
			wc_add_notice( DeliveryQuote::not_served( $pincode ), 'error' );
		}
	}

	/**
	 * woocommerce_cart_calculate_fees: the delivery charge, once per day.
	 *
	 * @param WC_Cart $cart Cart.
	 */
	public static function add_fee( $cart ): void {
		if ( ! $cart instanceof WC_Cart ) {
			return;
		}
		$quote = self::cart_quote();
		if ( null === $quote || ! $quote['served'] ) {
			return; // No plan, or no served pincode yet: no delivery line (payment is blocked for unserved pincodes).
		}
		$cart->fees_api()->add_fee(
			array(
				'id'      => self::FEE_PREFIX . sanitize_title( $quote['area'] ),
				'name'    => $quote['label'],
				'amount'  => (float) $quote['total'],
				'taxable' => false,
			)
		);
	}

	/* ---------- Order ---------- */

	/**
	 * The delivery pincode of an order (the shipping address if it has one).
	 *
	 * @param WC_Order $order Order.
	 */
	public static function order_pincode( WC_Order $order ): string {
		return trim( '' !== $order->get_shipping_address_1() ? $order->get_shipping_postcode() : $order->get_billing_postcode() );
	}

	/**
	 * The order's delivery line: its saved copy, or (before it is saved) the
	 * server's quote for its pincode.
	 *
	 * @param WC_Order $order Order.
	 * @return array<string, mixed>
	 */
	public static function order_delivery( WC_Order $order ): array {
		$saved = $order->get_meta( self::DELIVERY_META );
		if ( is_array( $saved ) && isset( $saved['total'] ) ) {
			return $saved;
		}
		$pincode = self::order_pincode( $order );
		return DeliveryQuote::for_pincode( $pincode, DeliveryAreaService::lookup( $pincode ), self::plan_days( self::order_lines( $order ) ) );
	}

	/**
	 * Delivery fees on the order (our fee lines only).
	 *
	 * @param WC_Order $order Order.
	 */
	public static function charged_delivery( WC_Order $order ): float {
		$total = 0.0;
		foreach ( $order->get_fees() as $fee ) {
			if ( $fee instanceof WC_Order_Item_Fee && 0 === strpos( (string) $fee->get_name(), 'Delivery to ' ) ) {
				$total += (float) $fee->get_total();
			}
		}
		return $total;
	}

	/**
	 * Check an order against the server's figures before payment. Problems:
	 * a line priced differently from its product, or a delivery charge that
	 * is not the quote for its pincode.
	 *
	 * @param WC_Order $order Order being placed.
	 * @return string[]
	 */
	public static function audit( WC_Order $order ): array {
		$problems = array();
		foreach ( $order->get_items() as $item ) {
			$product = $item instanceof WC_Order_Item_Product ? $item->get_product() : null;
			if ( ! $product instanceof WC_Product || '' === PlanProducts::plan_code( $product ) ) {
				continue;
			}
			$expected = (float) $product->get_price() * (int) $item->get_quantity();
			if ( abs( (float) $item->get_subtotal() - $expected ) >= 0.01 ) {
				$problems[] = 'The price of your order has changed. Please go back to your order and try again.';
				break;
			}
		}

		$pincode = self::order_pincode( $order );
		$quote   = DeliveryQuote::for_pincode( $pincode, DeliveryAreaService::lookup( $pincode ), self::plan_days( self::order_lines( $order ) ) );
		if ( $quote['served'] && ! DeliveryQuote::matches( self::charged_delivery( $order ), (int) $quote['total'] ) ) {
			$problems[] = 'The delivery charge for ' . $quote['area'] . ' has changed. Please check the order summary and try again.';
		}
		return $problems;
	}

	/**
	 * Save the order's own copy of its delivery line and lunches (fixed at purchase).
	 *
	 * @param WC_Order $order Order.
	 */
	public static function snapshot( WC_Order $order ): void {
		$lines = self::order_lines( $order );
		if ( ! $lines ) {
			return;
		}
		$pincode = self::order_pincode( $order );
		$quote   = DeliveryQuote::for_pincode( $pincode, DeliveryAreaService::lookup( $pincode ), self::plan_days( $lines ) );
		$order->update_meta_data(
			self::DELIVERY_META,
			array(
				'pincode' => $quote['pincode'],
				'area'    => $quote['area'],
				'per_day' => $quote['per_day'],
				'days'    => $quote['days'],
				'total'   => $quote['total'],
				'label'   => $quote['label'],
			)
		);
		$order->update_meta_data( self::LUNCHES_META, OrderRules::mix( $lines ) );
	}
}
