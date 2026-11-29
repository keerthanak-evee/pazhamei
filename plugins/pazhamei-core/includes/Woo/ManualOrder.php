<?php
/**
 * ManualOrder: the owner records an offline payment (UPI to the owner's
 * number, cash) or grants a trial, from wp-admin.
 *
 * It builds a normal WooCommerce order for the plan with the "Offline payment"
 * method and marks it paid, so the normal activation (Woo\OrderHooks) creates
 * the pack: there is no second activation path. The order carries the admin's
 * ID and a signature (Woo\OfflinePayment) so only orders made here activate.
 * A granted trial is the same path with an amount of 0.
 *
 * HPOS-safe: only WC_Order methods.
 *
 * @package Pazhamei
 */

namespace Pazhamei\Woo;

use Pazhamei\Domain\Dates;
use Pazhamei\Domain\RuleViolation;
use WC_Customer;
use WC_Order;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Creates paid offline orders.
 */
final class ManualOrder {

	/** Order meta: the admin who made it. */
	public const META_BY = '_pz_manual_by';

	/** Order meta: the signature that proves it. */
	public const META_SIG = '_pz_manual_sig';

	/** Order meta: the owner's payment note. */
	public const META_NOTE = '_pz_payment_note';

	/**
	 * Create a paid order for a plan.
	 *
	 * @param int        $admin_id    The admin (must have pz_manage_subscriptions).
	 * @param int        $customer_id The customer.
	 * @param string     $plan_code   TRIAL, D6 or D26.
	 * @param string     $meal_type   VEG, NONVEG or MIXED.
	 * @param string     $start       Start date 'Y-m-d' (activation applies the normal start-date rules), or ''.
	 * @param string     $note        Payment note, e.g. "UPI ref 1234, 27 Nov".
	 * @param float|null $amount      Amount received; null = the plan's price. 0 for a granted trial.
	 * @return WC_Order The paid order.
	 * @throws RuleViolation When not allowed or the plan or customer is not valid.
	 */
	public static function create( int $admin_id, int $customer_id, string $plan_code, string $meal_type, string $start, string $note, ?float $amount = null ): WC_Order {
		if ( $admin_id <= 0 || ! user_can( $admin_id, 'pz_manage_subscriptions' ) ) {
			throw new RuleViolation( 'not_allowed', 'Only the owner can record an offline payment.' );
		}
		$user = get_userdata( $customer_id );
		if ( ! $user ) {
			throw new RuleViolation( 'no_customer', 'Please choose a customer.' );
		}
		if ( '' !== $start && ! Dates::is_valid( $start ) ) {
			throw new RuleViolation( 'bad_date', 'Please choose a valid start date.' );
		}
		$variation_id = PlanProducts::find_variation( $plan_code, $meal_type );
		$variation    = $variation_id > 0 ? wc_get_product( $variation_id ) : null;
		if ( ! $variation ) {
			throw new RuleViolation( 'no_plan', 'That plan and meal type is not available.' );
		}

		$order = wc_create_order( array( 'customer_id' => $customer_id ) );
		if ( is_wp_error( $order ) ) {
			throw new RuleViolation( 'order_failed', $order->get_error_message() );
		}

		// Billing details from the customer's account: the pack reads the mobile and the address from them.
		$customer = new WC_Customer( $customer_id );
		$order->set_address(
			array(
				'first_name' => $customer->get_billing_first_name(),
				'last_name'  => $customer->get_billing_last_name(),
				'email'      => $customer->get_billing_email() ? $customer->get_billing_email() : (string) $user->user_email,
				'phone'      => $customer->get_billing_phone(),
				'address_1'  => $customer->get_billing_address_1(),
				'address_2'  => $customer->get_billing_address_2(),
				'city'       => $customer->get_billing_city(),
				'state'      => $customer->get_billing_state(),
				'postcode'   => $customer->get_billing_postcode(),
				'country'    => $customer->get_billing_country() ? $customer->get_billing_country() : 'IN',
			),
			'billing'
		);

		$order->add_product( $variation, 1 );
		if ( null !== $amount ) {
			foreach ( $order->get_items() as $item ) {
				$item->set_subtotal( $amount );
				$item->set_total( $amount );
				$item->save();
			}
		}
		$order->set_payment_method( OfflinePayment::ID );
		$order->set_payment_method_title( 'Offline payment (UPI / cash)' );
		$order->update_meta_data( CheckoutFields::META, $start );
		$order->update_meta_data( self::META_BY, $admin_id );
		$order->update_meta_data( self::META_NOTE, $note );
		$order->calculate_totals( false );
		$order->save(); // Gives the order its ID, which the signature needs.

		$order->update_meta_data( self::META_SIG, OfflinePayment::sign( (int) $order->get_id(), $admin_id, wp_salt( 'auth' ) ) );
		$order->add_order_note( sprintf( 'Offline payment recorded by %s: %s', (string) get_userdata( $admin_id )->display_name, '' === $note ? '(no note)' : $note ) );
		$order->save();

		$order->payment_complete( 'offline-' . $order->get_id() ); // Normal activation runs from here.
		return $order;
	}

	/**
	 * May this order create a pack? Any order, unless it uses the offline method without having been made by ManualOrder.
	 *
	 * @param WC_Order $order Order.
	 */
	public static function may_activate( WC_Order $order ): bool {
		$by = (int) $order->get_meta( self::META_BY );
		return OfflinePayment::may_activate(
			(string) $order->get_payment_method(),
			(int) $order->get_id(),
			$by,
			$by > 0 && user_can( $by, 'pz_manage_subscriptions' ),
			(string) $order->get_meta( self::META_SIG ),
			wp_salt( 'auth' )
		);
	}

	/**
	 * Hook: take the offline method out of every checkout's gateway list.
	 *
	 * @param mixed $gateways Available gateways.
	 * @return mixed
	 */
	public static function filter_available_gateways( $gateways ) {
		return is_array( $gateways ) ? OfflinePayment::filter_available( $gateways ) : $gateways;
	}

	/**
	 * Register the method (so orders can show its name) and the guard.
	 */
	public static function register(): void {
		add_filter( 'woocommerce_payment_gateways', array( self::class, 'add_gateway' ) );
		add_filter( 'woocommerce_available_payment_gateways', array( self::class, 'filter_available_gateways' ), 999 );
	}

	/**
	 * Tell WooCommerce the gateway class exists.
	 *
	 * @param mixed $gateways Gateway classes.
	 * @return mixed
	 */
	public static function add_gateway( $gateways ) {
		if ( is_array( $gateways ) ) {
			$gateways[] = OfflineGateway::class;
		}
		return $gateways;
	}
}
