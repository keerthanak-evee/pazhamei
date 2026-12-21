<?php
/**
 * OrderReceived: adds a "Go to my dashboard" button to WooCommerce's thank-you page.
 *
 * We keep WooCommerce's own order-received page (it shows the order summary)
 * and do not redirect automatically. The button is added through the
 * `woocommerce_thankyou_order_received_text` filter, which both the block
 * checkout and the classic checkout use.
 *
 * @package Pazhamei
 */

namespace Pazhamei\Woo;

use Pazhamei\Domain\Dates;
use Pazhamei\Domain\LunchMix;
use Pazhamei\Domain\Money;
use Pazhamei\Domain\Plans;
use Pazhamei\Services\Engine;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Thank-you page button.
 */
final class OrderReceived {

	/**
	 * Add the hooks.
	 */
	public static function register(): void {
		// Priority 99: Razorpay replaces this message at priority 20, so we add the button after it.
		add_filter( 'woocommerce_thankyou_order_received_text', array( self::class, 'add_dashboard_button' ), 99, 2 );
	}

	/**
	 * Append the button to the thank-you message, except for failed orders.
	 *
	 * @param string         $text  Message WooCommerce will show.
	 * @param \WC_Order|null $order The order, when WooCommerce passes it.
	 */
	public static function add_dashboard_button( $text, $order = null ): string {
		if ( $order instanceof \WC_Order && $order->has_status( 'failed' ) ) {
			return (string) $text;
		}

		$summary = $order instanceof \WC_Order ? self::summary( $order ) : '';
		$button  = sprintf(
			' <span class="wp-block-button pz-dashboard-link" style="display:inline-block;margin-top:0.75rem"><a class="wp-block-button__link wp-element-button" href="%s">%s</a></span>',
			esc_url( home_url( '/account/dashboard/' ) ),
			esc_html__( 'Go to my dashboard', 'pazhamei-core' )
		);

		return (string) $text . $summary . $button;
	}

	/**
	 * "6-day plan: 2 × Veg, 1 × Non-Veg a day. Starts Wed 23 Dec 2026, ends Tue 29 Dec 2026."
	 * Empty until the order is paid and its packs exist.
	 *
	 * @param \WC_Order $order Order.
	 */
	public static function summary( \WC_Order $order ): string {
		$packs = Engine::live()->stores->subscriptions->for_order( (int) $order->get_id() );
		if ( ! $packs ) {
			return '';
		}
		$mix   = array();
		$start = null;
		$end   = null;
		foreach ( $packs as $pack ) {
			$mix[ $pack->meal_type ] = ( $mix[ $pack->meal_type ] ?? 0 ) + max( 1, $pack->quantity );
			$start = null === $start || ( null !== $pack->start_date && $pack->start_date < $start ) ? $pack->start_date : $start;
			$end   = null === $end || ( null !== $pack->end_date && $pack->end_date > $end ) ? $pack->end_date : $end;
		}
		$days = Plans::meals_for_code( $packs[0]->plan_code );
		$line = 1 === LunchMix::total( $mix ) ? sprintf( '%d-day plan: 1 lunch a day, %s.', $days, LunchMix::label( $mix ) ) : sprintf( '%d-day plan: %s a day.', $days, LunchMix::label( $mix ) );
		$line .= null !== $start && null !== $end
			? ' Starts ' . Dates::weekday_name( $start ) . ' ' . Dates::display( $start ) . ', ends ' . Dates::weekday_name( $end ) . ' ' . Dates::display( $end ) . '.'
			: ' Starts the day after your current plan ends or you resume.';
		$delivery = PlanCart::order_delivery( $order );
		if ( ! empty( $delivery['label'] ) ) {
			$line .= ' ' . $delivery['label'] . ': ' . Money::rupees( (float) ( $delivery['total'] ?? 0 ) ) . '.';
		}
		return ' <span class="pz-order-summary-line" style="display:block;margin-top:0.5rem">' . esc_html( $line ) . '</span>';
	}
}
