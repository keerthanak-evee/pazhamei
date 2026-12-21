<?php
/**
 * Boot: connects the email system to WordPress.
 *
 * - the global email guard (MailGuard);
 * - our emails as WooCommerce email classes (editable in WooCommerce →
 *   Settings → Emails);
 * - the engine's events (pack activated, change made, holiday added, pack
 *   completed, paused a while) and the support and enquiry hooks, each of
 *   which calls Notifications;
 * - the scheduled jobs: 18:00 tomorrow's lunch, 09:00 renewal reminders and
 *   20:05 the kitchen summary (registered in Cron\Scheduler).
 *
 * @package Pazhamei
 */

namespace Pazhamei\Emails;

use Pazhamei\Repositories\SentLogRepository;
use Pazhamei\Services\Engine;
use Pazhamei\Domain\Money;
use Pazhamei\Settings;
use Pazhamei\Woo\PlanCart;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Email wiring.
 */
final class Boot {

	/**
	 * Hook everything up.
	 */
	public static function register(): void {
		MailGuard::register();
		Sender::register();
		add_action( 'init', array( self::class, 'load_contact' ) );
		add_filter( 'woocommerce_email_classes', array( self::class, 'add_classes' ) );

		add_action( 'pz_pack_activated', static fn( $pack_id ) => self::notifications()->pack_activated( (int) $pack_id ) );
		add_action( 'pz_change_made', static fn( $customer, $kind, $detail, $stamp ) => self::notifications()->change_made( (int) $customer, (string) $kind, (string) $detail, (string) $stamp ), 10, 4 );
		add_action( 'pz_holiday_added', static fn( $date, $customers, $affected, $label = '' ) => self::notifications()->holiday_added( (string) $date, (array) $affected, (string) $label ), 10, 4 );
		add_action( 'pz_pack_completed', static fn( $pack_id ) => self::notifications()->pack_completed( (int) $pack_id ) );
		add_action( 'pz_pause_ongoing', static fn( $pause_id, $customer, $days ) => self::notifications()->paused_a_while( (int) $pause_id, (int) $customer, (int) $days ), 10, 3 );
		add_action( 'pz_ticket_replied', static fn( $customer, $ticket_id, $subject, $reply ) => self::notifications()->ticket_replied( (int) $customer, (int) $ticket_id, (string) $subject, (string) $reply ), 10, 4 );
		add_action( 'pz_enquiry_saved', static fn( $id, $data ) => self::notifications()->enquiry_received( (int) $id, (string) ( $data['name'] ?? '' ), (string) ( $data['email'] ?? '' ), (string) ( $data['mobile'] ?? '' ) ), 10, 2 );
	}

	/**
	 * Emails show the phone, support email and delivery window from Pazhamei → Settings.
	 */
	public static function load_contact(): void {
		Messages::set_contact( Settings::site( 'phone' ), Settings::site( 'support_email' ), Settings::site( 'delivery_window' ) );
	}

	/**
	 * Add our email classes to WooCommerce's list.
	 *
	 * @param mixed $emails WooCommerce email classes.
	 * @return mixed
	 */
	public static function add_classes( $emails ) {
		if ( ! is_array( $emails ) ) {
			return $emails;
		}
		foreach ( array_keys( Messages::catalogue() ) as $key ) {
			$emails[ PazhameiEmail::PREFIX . $key ] = new PazhameiEmail( $key );
		}
		return $emails;
	}

	/**
	 * The live Notifications: real engine, MySQL sent log, WooCommerce mailer.
	 */
	/**
	 * The money lines of an order for the activation email: meals, coupon,
	 * delivery (as charged at purchase) and the total.
	 *
	 * @param int $order_id WooCommerce order.
	 * @return string[]
	 */
	public static function order_money( int $order_id ): array {
		$order = function_exists( 'wc_get_order' ) ? wc_get_order( $order_id ) : null;
		if ( ! $order instanceof \WC_Order ) {
			return array();
		}
		$lines = array( 'meals ' . Money::rupees( (float) $order->get_subtotal() ) );
		if ( (float) $order->get_discount_total() > 0 ) {
			$codes   = array_map( 'strtoupper', $order->get_coupon_codes() );
			$lines[] = 'coupon ' . ( $codes ? implode( ', ', $codes ) . ' ' : '' ) . '−' . Money::rupees( (float) $order->get_discount_total() );
		}
		$delivery = PlanCart::order_delivery( $order );
		if ( ! empty( $delivery['area'] ) ) {
			$lines[] = 'delivery to ' . $delivery['area'] . ' (' . (int) $delivery['days'] . ' days × ' . Money::rupees( (float) $delivery['per_day'] ) . ') ' . Money::rupees( (float) $delivery['total'] );
		}
		$lines[] = 'total ' . Money::rupees( (float) $order->get_total() );
		return $lines;
	}

	public static function notifications(): Notifications {
		return new Notifications(
			Engine::live(),
			new SentLogRepository(),
			new WcMailer(),
			static function ( int $customer_id ): array {
				$user = get_userdata( $customer_id );
				return $user ? array(
					'name'  => '' !== $user->first_name ? $user->first_name : $user->display_name,
					'email' => $user->user_email,
				) : array();
			},
			array(
				'renewal_reminder_meals' => (int) Settings::get( 'renewal_reminder_meals' ),
				'paused_first_days'      => (int) Settings::get( 'paused_first_days' ),
				'paused_repeat_days'     => (int) Settings::get( 'paused_repeat_days' ),
				'admin_email'            => (string) get_option( 'admin_email' ),
				'dashboard_url'          => home_url( '/account/dashboard/' ),
				'plans_url'              => home_url( '/account/meals/#plans' ),
				'support_url'            => home_url( '/account/support/' ),
				'orders_url'             => home_url( '/kitchen/allergens/?day=next' ), // Phase 7: the kitchen's own list for tomorrow.
				'site_url'               => home_url( '/plans/' ),
				'order_money'            => array( self::class, 'order_money' ),
			)
		);
	}
}
