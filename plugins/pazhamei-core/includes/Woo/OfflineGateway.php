<?php
/**
 * OfflineGateway: "Offline payment (UPI / cash)", a WooCommerce payment method
 * that exists only to label orders the owner records by hand (Woo\ManualOrder).
 *
 * It is never available at checkout: is_available() is always false, and
 * Woo\OfflinePayment::filter_available() also removes it from every gateway
 * list. It is registered so WooCommerce can show its name on the order.
 *
 * @package Pazhamei
 */

namespace Pazhamei\Woo;

use WC_Payment_Gateway;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The offline method, for admin-made orders only.
 */
final class OfflineGateway extends WC_Payment_Gateway {

	/**
	 * Set up the gateway.
	 */
	public function __construct() {
		$this->id                 = OfflinePayment::ID;
		$this->method_title       = 'Offline payment (UPI / cash)';
		$this->method_description = 'Used only when the owner records a payment taken outside the site. Never offered to customers.';
		$this->title              = 'Offline payment (UPI / cash)';
		$this->has_fields         = false;
		$this->supports           = array( 'products' );
		$this->enabled            = 'no';
	}

	/**
	 * Never available to a customer's checkout.
	 */
	public function is_available(): bool {
		return false;
	}

	/**
	 * Refuse to take a payment: orders reach this method only through ManualOrder.
	 *
	 * @param int $order_id Order ID.
	 * @return array<string, string>
	 */
	public function process_payment( $order_id ): array {
		wc_add_notice( 'This payment method is not available.', 'error' );
		return array( 'result' => 'failure' );
	}
}
