<?php
/**
 * BuyLink: old Buy links and the trial check.
 *
 * Until 21 Dec 2026 the plan cards had a Buy button, /checkout/?pz_buy=<variation ID>,
 * that put one plan in the cart. Orders are now built on /account/order/
 * (Woo\OrderBuilder), so an old Buy link that is still around (a bookmark,
 * an email) just opens the order builder with that plan chosen. It never
 * changes the cart.
 *
 * @package Pazhamei
 */

namespace Pazhamei\Woo;

use Pazhamei\Domain\Plans;
use Pazhamei\Services\Engine;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Old Buy links, and why a customer can't have the trial.
 */
final class BuyLink {

	/** Query argument with the variation ID. */
	public const ARG = 'pz_buy';

	/**
	 * Handle old Buy links once WordPress has loaded.
	 */
	public static function register(): void {
		add_action( 'wp_loaded', array( self::class, 'handle' ), 25 );
	}

	/**
	 * Why this customer can't have the trial right now, or null.
	 * Uses the mobile and address we already know for them.
	 *
	 * @param int $customer_id Customer.
	 */
	public static function trial_refusal( int $customer_id ): ?string {
		$customer = new \WC_Customer( $customer_id );
		$profile  = Engine::live()->stores->profiles->get( $customer_id );
		$mobile   = '' !== (string) ( $profile['mobile'] ?? '' ) ? (string) $profile['mobile'] : $customer->get_billing_phone();
		$pincode  = '' !== $customer->get_shipping_postcode() ? $customer->get_shipping_postcode() : $customer->get_billing_postcode();
		$address  = '' !== $customer->get_shipping_address_1() ? $customer->get_shipping_address_1() : $customer->get_billing_address_1();

		return Engine::live()->trials()->refusal( $customer_id, $mobile, '' !== $pincode ? $pincode : (string) ( $profile['pincode'] ?? '' ), $address );
	}

	/**
	 * An old Buy link: open the order builder with the link's plan.
	 */
	public static function handle(): void {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Only redirects; nothing is changed.
		if ( ! isset( $_GET[ self::ARG ] ) || ! function_exists( 'wc_get_product' ) ) {
			return;
		}
		$variation = wc_get_product( absint( $_GET[ self::ARG ] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$slug      = $variation ? Plans::slug_for_code( PlanProducts::plan_code( $variation ) ) : '';
		wp_safe_redirect( OrderBuilder::url( $slug ) ); // Signed-out visitors are sent to sign in first by the portal guard.
		exit;
	}
}
