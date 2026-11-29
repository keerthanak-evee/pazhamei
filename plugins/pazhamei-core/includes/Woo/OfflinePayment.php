<?php
/**
 * OfflinePayment: the rules for the "Offline payment (UPI / cash)" method.
 *
 * The method exists only so the owner can record a payment taken outside the
 * site (UPI to the owner's number, cash) or a trial the owner grants. It must
 * never be offered to a customer:
 *
 * - filter_available() removes it from every list of gateways a checkout can
 *   offer (classic and block checkout both read that list);
 * - may_activate() lets an order paid this way create a pack only when it
 *   carries a valid signature from a user who may manage subscriptions, which
 *   only Woo\ManualOrder (called by such a user) can produce.
 *
 * Plain PHP (no WordPress calls), so it is unit-tested.
 *
 * @package Pazhamei
 */

namespace Pazhamei\Woo;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Offline payment rules.
 */
final class OfflinePayment {

	/** Gateway ID used by WooCommerce. */
	public const ID = 'pz_offline';

	/**
	 * Remove the offline method from a gateway list. Customers' checkouts use
	 * the list this filters, so the method can never be selected or posted.
	 *
	 * @param array<string, mixed> $gateways Gateways keyed by ID.
	 * @return array<string, mixed>
	 */
	public static function filter_available( array $gateways ): array {
		unset( $gateways[ self::ID ] );
		return $gateways;
	}

	/**
	 * The signature ManualOrder puts on an order it created.
	 *
	 * @param int    $order_id Order.
	 * @param int    $admin_id The admin who created it.
	 * @param string $secret   Site secret (wp_salt( 'auth' )).
	 */
	public static function sign( int $order_id, int $admin_id, string $secret ): string {
		return hash_hmac( 'sha256', $order_id . '|' . $admin_id, $secret );
	}

	/**
	 * May an order with this payment method create a pack?
	 *
	 * Any other payment method: yes (the normal rules apply). The offline
	 * method: only with a creator who may manage subscriptions and a valid
	 * signature.
	 *
	 * @param string $payment_method Order's payment method ID.
	 * @param int    $order_id       Order.
	 * @param int    $created_by     Admin ID stored on the order (0 if none).
	 * @param bool   $creator_may    That admin currently has pz_manage_subscriptions.
	 * @param string $signature      Signature stored on the order.
	 * @param string $secret         Site secret.
	 */
	public static function may_activate( string $payment_method, int $order_id, int $created_by, bool $creator_may, string $signature, string $secret ): bool {
		if ( self::ID !== $payment_method ) {
			return true;
		}
		if ( $created_by <= 0 || ! $creator_may || '' === $signature ) {
			return false;
		}
		return hash_equals( self::sign( $order_id, $created_by, $secret ), $signature );
	}
}
