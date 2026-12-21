<?php
/**
 * The order builder's link to the WooCommerce cart.
 *
 * @package Pazhamei
 */

namespace Pazhamei\Woo;

use Pazhamei\Domain\BuilderRequest;
use Pazhamei\Domain\LunchMix;
use Pazhamei\Domain\Money;
use Pazhamei\Domain\OrderRules;
use Pazhamei\Domain\Plans;
use Pazhamei\Services\Engine;
use Pazhamei\Services\PriceBook;
use Pazhamei\Settings;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The order builder (/account/order/, block pz/order-builder) keeps the cart
 * equal to what the customer has chosen: one plan length, lunches a day per
 * meal type, and a coupon. Every change is sent to the server, which rebuilds
 * the cart and answers with WooCommerce's own totals, so the page never works
 * out a price the server has not confirmed. Checkout checks it all again.
 */
final class OrderBuilder {

	/** Page path of the builder. */
	public const PATH = '/account/order/';

	/**
	 * The builder's address, with the plan chosen.
	 *
	 * @param string $slug Plan value ('trial', '6-day', '26-day'), or '' for none.
	 */
	public static function url( string $slug = '' ): string {
		$url = home_url( self::PATH );
		return '' !== $slug ? add_query_arg( 'plan', $slug, $url ) : $url;
	}

	/**
	 * Make sure the cart is loaded (REST requests don't load it on their own).
	 */
	public static function load_cart(): bool {
		if ( ! function_exists( 'WC' ) ) {
			return false;
		}
		if ( null === WC()->cart && function_exists( 'wc_load_cart' ) ) {
			wc_load_cart();
		}
		if ( null === WC()->cart ) {
			return false;
		}
		WC()->cart->get_cart(); // Reads the cart and its coupons from the session (a late cart isn't read on its own).
		return true;
	}

	/**
	 * Why this customer can't buy the trial now, or null.
	 *
	 * @param int $customer_id Customer.
	 */
	public static function trial_refusal( int $customer_id ): ?string {
		if ( ! (bool) Settings::get( 'trial_enabled' ) ) {
			return OrderRules::TRIAL_OFF;
		}
		return BuyLink::trial_refusal( $customer_id );
	}

	/**
	 * Everything the page needs to draw itself: plans with prices, the limit
	 * and the starting choice (the cart if it holds a plan, else ?plan=).
	 *
	 * @param int    $customer_id Customer.
	 * @param string $requested   Plan value from ?plan=.
	 * @return array<string, mixed>
	 */
	public static function page_state( int $customer_id, string $requested ): array {
		$book  = new PriceBook( new WooPriceStore() );
		$trial = self::trial_refusal( $customer_id );
		$plans = array();

		foreach ( Plans::all() as $slug => $plan ) {
			$prices = array();
			foreach ( $book->card_prices( $plan['code'] ) as $type => $price ) {
				$prices[ $type ] = array(
					'amount'   => (float) $price['amount'],
					'display'  => $price['display'],
					'perLunch' => Money::rupees( OrderRules::per_lunch( (float) $price['amount'], $plan['meals'] ) ),
				);
			}
			$plans[ $slug ] = array(
				'slug'    => $slug,
				'code'    => $plan['code'],
				'days'    => $plan['meals'],
				'prices'  => $prices,
				'refusal' => 'TRIAL' === $plan['code'] ? (string) $trial : '',
			);
		}

		$start = self::from_cart();
		if ( null === $start ) {
			$slug  = isset( $plans[ $requested ] ) && '' === $plans[ $requested ]['refusal'] ? $requested : '';
			$start = array(
				'plan'   => $slug,
				'mix'    => '' !== $slug ? array( self::preferred_type( $customer_id ) => 1 ) : array(),
				'coupon' => '',
			);
		}

		return array(
			'plans' => $plans,
			'max'   => Settings::max_lunches(),
			'start' => $start,
		);
	}

	/**
	 * The current cart as a builder choice, or null if it holds no plan.
	 *
	 * @return array{plan: string, mix: array<string, int>, coupon: string}|null
	 */
	private static function from_cart(): ?array {
		$lines = PlanCart::cart_lines();
		if ( ! $lines ) {
			return null;
		}
		$coupons = WC()->cart->get_applied_coupons();
		return array(
			'plan'   => Plans::slug_for_code( (string) $lines[0]['plan_code'] ),
			'mix'    => OrderRules::mix( $lines ),
			'coupon' => $coupons ? strtoupper( (string) $coupons[0] ) : '',
		);
	}

	/**
	 * The meal type to start with: dietary preference, else the latest pack's type, else Veg.
	 *
	 * @param int $customer_id Customer.
	 */
	private static function preferred_type( int $customer_id ): string {
		$engine  = Engine::live();
		$profile = $engine->stores->profiles->get( $customer_id );
		$pref    = (string) ( $profile['dietary_preference'] ?? '' );
		if ( Plans::is_meal_type( $pref ) ) {
			return $pref;
		}
		$packs = $engine->stores->subscriptions->for_customer( $customer_id );
		return $packs ? (string) end( $packs )->meal_type : 'VEG';
	}

	/**
	 * Rebuild the cart from the builder's choice and answer with the totals.
	 *
	 * @param int     $customer_id Customer.
	 * @param string  $plan        Plan value.
	 * @param mixed   $mix         Meal type => lunches a day.
	 * @param ?string $coupon      null keeps the coupon, '' removes it, a code applies it.
	 * @return array<string, mixed>
	 */
	public static function sync( int $customer_id, string $plan, $mix, ?string $coupon ): array {
		if ( ! self::load_cart() ) {
			throw new \RuntimeException( 'The cart is not available.' );
		}
		$cart    = WC()->cart;
		$request = BuilderRequest::read( $plan, $mix, Settings::max_lunches(), 'trial' === $plan ? self::trial_refusal( $customer_id ) : null );
		$keep    = null === $coupon ? $cart->get_applied_coupons() : ( '' === $coupon ? array() : array( wc_format_coupon_code( $coupon ) ) );

		$cart->empty_cart();
		wc_clear_notices();

		$problems = array();
		if ( ! $request['errors'] ) {
			foreach ( $request['mix'] as $type => $count ) {
				$variation_id = PlanProducts::find_variation( $request['plan_code'], $type );
				$variation    = $variation_id ? wc_get_product( $variation_id ) : null;
				if ( ! $variation || ! $variation->is_purchasable() ) {
					$problems[] = sprintf( 'Sorry, %s lunches can’t be bought right now.', LunchMix::SHORT[ $type ] ?? $type );
					continue;
				}
				$cart->add_to_cart( $variation->get_parent_id(), $count, $variation_id, $variation->get_variation_attributes() );
			}
		}

		$problems = array_merge( $problems, self::notices( 'error' ) );
		wc_clear_notices();

		$coupon_message = '';
		$coupon_error   = '';
		if ( $request['lunches'] > 0 && ! $request['errors'] ) {
			foreach ( $keep as $code ) {
				if ( $cart->apply_coupon( $code ) ) {
					$coupon_message = null === $coupon ? '' : 'Coupon applied.';
				} else {
					$coupon_error = self::first_error( 'That coupon can’t be used on this order.' );
				}
			}
		}
		wc_clear_notices();
		$cart->calculate_totals();
		// REST replies don't set WooCommerce's session cookie on their own; without it
		// the coupon (kept in the session, not the saved cart) is lost on the next request.
		if ( WC()->session && ! headers_sent() ) {
			WC()->session->set_customer_session_cookie( true );
		}

		return self::answer( $request, $coupon_message, $coupon_error, $problems );
	}

	/**
	 * The reply for the page: lines with server prices, totals, coupon and messages.
	 *
	 * @param array<string, mixed> $request        BuilderRequest::read() result.
	 * @param string               $coupon_message Success text.
	 * @param string               $coupon_error   Coupon error text.
	 * @param string[]             $problems       Other errors from WooCommerce.
	 * @return array<string, mixed>
	 */
	private static function answer( array $request, string $coupon_message, string $coupon_error, array $problems ): array {
		$cart  = WC()->cart;
		$lines = array();
		foreach ( $cart->get_cart() as $item ) {
			$product = $item['data'] ?? null;
			if ( ! $product instanceof \WC_Product || '' === PlanProducts::plan_code( $product ) ) {
				continue;
			}
			$quantity = (int) $item['quantity'];
			$total    = (float) $item['line_subtotal'] + (float) $item['line_subtotal_tax'];
			$lines[]  = array(
				'type'     => PlanProducts::meal_type( $product ),
				'quantity' => $quantity,
				'each'     => Money::rupees( $quantity > 0 ? $total / $quantity : 0 ),
				'total'    => Money::rupees( $total ),
			);
		}

		$meals    = (float) $cart->get_subtotal() + (float) $cart->get_subtotal_tax();
		$discount = (float) $cart->get_discount_total() + (float) $cart->get_discount_tax();
		$totals   = OrderRules::totals( $meals, $discount, 0.0 );
		$coupons  = $cart->get_applied_coupons();
		$errors   = array_values( array_unique( array_merge( $request['errors'], $problems ) ) );

		return array(
			'plan'          => $request['slug'],
			'mix'           => $request['mix'],
			'lines'         => $lines,
			'subtotal'      => Money::rupees( $totals['meals'] ),
			'discount'      => $totals['discount'] > 0 ? '−' . Money::rupees( $totals['discount'] ) : '',
			'mealTotal'     => Money::rupees( $totals['meal_total'] ),
			'coupon'        => $coupons ? strtoupper( (string) $coupons[0] ) : '',
			'couponMessage' => $coupon_message,
			'couponError'   => $coupon_error,
			'errors'        => $errors,
			'ready'         => ! $errors && $request['lunches'] > 0 && count( $lines ) > 0,
			'checkout'      => wc_get_checkout_url(),
		);
	}

	/**
	 * Notices of one type as plain text.
	 *
	 * @param string $type Notice type.
	 * @return string[]
	 */
	private static function notices( string $type ): array {
		$out = array();
		foreach ( wc_get_notices( $type ) as $notice ) {
			$text = trim( wp_strip_all_tags( is_array( $notice ) ? (string) ( $notice['notice'] ?? '' ) : (string) $notice ) );
			if ( '' !== $text ) {
				$out[] = html_entity_decode( $text, ENT_QUOTES, 'UTF-8' );
			}
		}
		return $out;
	}

	/**
	 * The first error notice (and clear errors), or the fallback.
	 *
	 * @param string $fallback Text when WooCommerce gave none.
	 */
	private static function first_error( string $fallback ): string {
		$errors = self::notices( 'error' );
		wc_clear_notices();
		return $errors ? $errors[0] : $fallback;
	}
}
