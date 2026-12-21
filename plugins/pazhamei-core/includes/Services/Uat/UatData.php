<?php
/**
 * UatData: makes the UAT test data (`wp pz uat-data`), on staging and local only.
 *
 * The story of ten customers is told in time order, the way it would really
 * have happened, by running the real services on an Engine whose clock this
 * class moves (UatClock): buy a plan (a WooCommerce order, then the same
 * pack activation a payment triggers), skip, pause, the nightly 20:00 lock,
 * the kitchen marking deliveries, the 23:30 close. So the packs, schedule,
 * daily orders and change log follow the business rules. Only the orders'
 * created and paid dates, the refunded and cancelled order statuses, and the
 * rows that have no service (enquiries, tickets, notes, coupons, areas) are
 * written directly.
 *
 * Safety: it refuses to run unless Environment::allows_uat_data() (local or
 * staging) and the site address is not pazhamei.com; no email is sent (mail
 * is blocked while it runs and the engine's events are dropped); every record
 * is tagged so UatRemover can delete exactly it.
 *
 * @package Pazhamei
 */

namespace Pazhamei\Services\Uat;

use DateTimeImmutable;
use Pazhamei\Domain\Actor;
use Pazhamei\Domain\Dates;
use Pazhamei\Domain\DeliveryQuote;
use Pazhamei\Domain\MenuRotation;
use Pazhamei\Domain\Plans;
use Pazhamei\Domain\UatPlan;
use Pazhamei\Environment;
use Pazhamei\Repositories\DeliveryNoteRepository;
use Pazhamei\Repositories\EnquiryRepository;
use Pazhamei\Repositories\MenuRepository;
use Pazhamei\Repositories\Stores;
use Pazhamei\Repositories\SupportRepository;
use Pazhamei\Repositories\UatRepository;
use Pazhamei\Services\DeliveryAreaService;
use Pazhamei\Services\Engine;
use Pazhamei\Services\MenuService;
use Pazhamei\Settings;
use Pazhamei\Woo\CheckoutFields;
use Pazhamei\Woo\OrderAddress;
use Pazhamei\Woo\OrderHooks;
use Pazhamei\Woo\PlanCart;
use Pazhamei\Woo\PlanProducts;
use RuntimeException;
use WC_Coupon;
use WC_Order;
use WC_Order_Item_Fee;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Builds the UAT data.
 */
final class UatData {

	/** Option that remembers what was made (and when), so a second run changes nothing. */
	public const MARKER = 'pz_uat_data';

	/** Order and coupon meta tag. */
	public const META = '_pz_uat';

	private UatClock $clock;
	private Engine $engine;

	/** @var array<string, int> Key => user ID. */
	private array $ids = array();

	/** @var array<string, mixed> The named days. */
	private array $days = array();

	/** @var array<int, array{0: DateTimeImmutable, 1: int, 2: callable}> The story, one entry per step. */
	private array $steps = array();

	/** @var string[] What the run did, for the report. */
	private array $report = array();

	/** @var array<string, WC_Order> Orders by story key. */
	private array $orders = array();

	/**
	 * Stop unless this is local or staging, and not the live site.
	 *
	 * @throws RuntimeException When it must not run here.
	 */
	public static function guard(): void {
		$host = (string) wp_parse_url( home_url(), PHP_URL_HOST );
		if ( ! Environment::allows_uat_data( wp_get_environment_type() ) || ( false !== strpos( $host, 'pazhamei.com' ) && false === strpos( $host, 'staging' ) ) ) {
			throw new RuntimeException( 'wp pz uat-data runs only on staging and local, never on production (environment: ' . wp_get_environment_type() . ', site: ' . $host . ').' );
		}
	}

	/**
	 * Make the data (or, with $dry, only check and describe it).
	 *
	 * @param bool $dry          Check and describe; write nothing.
	 * @param bool $allow_others Local only: allow other customers' packs to exist (the jobs run for everyone).
	 * @return string[] Report lines.
	 * @throws RuntimeException When something blocks it.
	 */
	public static function run( bool $dry, bool $allow_others ): array {
		self::guard();
		$data = new self();
		return $data->go( $dry, $allow_others );
	}

	/**
	 * The whole run.
	 *
	 * @param bool $dry          Dry run.
	 * @param bool $allow_others Local only.
	 * @return string[]
	 * @throws RuntimeException When blocked.
	 */
	private function go( bool $dry, bool $allow_others ): array {
		$this->clock  = new UatClock();
		$this->engine = new Engine( Stores::wpdb(), Settings::engine_config(), array( $this->clock, 'now' ), new OrderAddress(), new NoEvents() );
		$today        = $this->engine->today();
		$this->days   = \Pazhamei\Domain\UatPlan::days( $this->engine->calendar(), $today );

		// Prerequisites.
		foreach ( array( 'TRIAL', 'D6', 'D26' ) as $code ) {
			if ( ! PlanProducts::find( $code ) ) {
				throw new RuntimeException( 'The plan products are missing. Run wp pz install-products first.' );
			}
		}
		if ( ! $this->engine->calendar()->is_service_day( $today ) ) {
			$this->say( 'Note: today is not a service day, so the kitchen lists for today will be empty.' );
		}
		$others = $this->other_packs();
		if ( $others && ! ( $allow_others && Environment::LOCAL === wp_get_environment_type() ) ) {
			throw new RuntimeException( $others . ' pack(s) belong to customers that are not UAT customers. The nightly jobs this command runs would change them too, so it will not run. (On a local site you can add --allow-others.)' );
		}
		if ( get_option( self::MARKER ) && UatPeople::tagged() ) {
			$this->say( 'The UAT data is already here (made ' . ( get_option( self::MARKER )['made'] ?? '?' ) . '). Nothing changed. Run --remove first, or use --refresh.' );
			return $this->report;
		}
		// A run that stopped half way leaves tagged data but no marker: never build on top of it.
		$leftover = array_filter( UatPeople::tagged(), static fn( $u ) => ! UatPlan::is_kept_login( $u->user_login ) );
		if ( $leftover ) {
			throw new RuntimeException( 'Found UAT users from an unfinished run. Run wp pz uat-data --refresh (it removes them first).' );
		}

		$P = $this->days['prev'];
		$N = $this->days['next'];
		$this->say( sprintf( 'Today %s (%s). Story runs from %s to today; tomorrow is %s.', $today, Dates::weekday_name( $today ), $P[ UatPlan::BACK ], $N[1] ) );
		if ( $dry ) {
			$this->say( 'Dry run: would create 4 areas, 2 coupons, 3 logins + 9 customers, about 12 orders with packs, 16 days of history, 8 enquiries, 3 tickets, 2 notes and the menus for the weeks of ' . MenuRotation::monday( $today ) . ' and ' . Dates::add_days( MenuRotation::monday( $today ), 7 ) . '.' );
			return $this->report;
		}

		add_filter( 'pre_wp_mail', '__return_false', 1 ); // No email at all while this runs.
		$hooks = array( 'woocommerce_payment_complete' => 'activate', 'woocommerce_order_status_processing' => 'activate', 'woocommerce_order_status_completed' => 'activate', 'woocommerce_order_status_cancelled' => 'cancelled', 'woocommerce_order_status_refunded' => 'refunded' );
		foreach ( $hooks as $hook => $method ) {
			remove_action( $hook, array( OrderHooks::class, $method ) ); // The story activates packs itself, on its own clock.
		}
		try {
			$this->build( $today );
		} finally {
			foreach ( $hooks as $hook => $method ) {
				add_action( $hook, array( OrderHooks::class, $method ) );
			}
			remove_filter( 'pre_wp_mail', '__return_false', 1 );
			$this->clock->real();
		}
		return $this->report;
	}

	/**
	 * Create everything, in order.
	 *
	 * @param string $today Y-m-d.
	 */
	private function build( string $today ): void {
		$P = $this->days['prev'];

		$this->areas();
		$this->coupons( $today );

		$registered = array();
		foreach ( UatPeople::CUSTOMERS as $key => $c ) {
			$back                = (int) $c['back'];
			$registered[ $key ] = $back > 0 ? ( new DateTimeImmutable( $P[ min( $back, UatPlan::BACK ) ] . ' 09:00:00', wp_timezone() ) )->getTimestamp() : time();
		}
		$this->clear_old_data_of_logins();
		$this->ids = UatPeople::create( $this->engine, $registered );
		$this->say( 'Accounts: uat_customer, uat_kitchen, uat_admin and ' . ( count( UatPeople::CUSTOMERS ) - 1 ) . ' more customers (one unverified).' );

		$this->story();
		$this->run_steps();
		$this->extras( $today );
		$menus = $this->menus( $today );

		update_option(
			self::MARKER,
			array(
				'made'  => $this->engine->stamp(),
				'today' => $today,
				'menus' => $menus,
			),
			false
		);
	}

	/**
	 * The owner's three logins may hold packs and orders from earlier checks; they would collide with the story
	 * (orders never overlap), so their engine data and WooCommerce orders are deleted first.
	 */
	private function clear_old_data_of_logins(): void {
		$ids    = array();
		$orders = 0;
		foreach ( array( 'uat_customer', 'uat_kitchen', 'uat_admin' ) as $login ) {
			$user = get_user_by( 'login', $login );
			if ( ! $user ) {
				continue;
			}
			$ids[] = (int) $user->ID;
			foreach ( wc_get_orders( array( 'limit' => -1, 'customer_id' => (int) $user->ID, 'status' => array_keys( wc_get_order_statuses() ), 'return' => 'objects' ) ) as $order ) {
				$order->delete( true );
				++$orders;
			}
		}
		UatRepository::delete_customer_data( $ids );
		$this->say( 'Cleared earlier test data of the three logins (' . $orders . ' old order(s)) so the story starts clean.' );
	}
	/* ---------- Static things ---------- */

	/**
	 * The fake delivery areas.
	 */
	private function areas(): void {
		foreach ( UatPlan::AREAS as list( $pin, $name, $charge, $active ) ) {
			$result = DeliveryAreaService::save( array( 'pincode' => $pin, 'area' => $name, 'charge_per_day' => (string) $charge, 'active' => $active ? '1' : '0' ) );
			if ( $result['errors'] ) {
				throw new RuntimeException( 'Area ' . $pin . ': ' . implode( ' ', $result['errors'] ) );
			}
			DeliveryAreaService::set_active( $pin, $active );
		}
		$this->say( 'Delivery areas: ' . count( UatPlan::AREAS ) . ' (UAT Velachery is inactive).' );
	}

	/**
	 * UAT10 (active) and UATOLD (expired yesterday).
	 *
	 * @param string $today Y-m-d.
	 */
	private function coupons( string $today ): void {
		foreach ( array( 'UAT10' => null, 'UATOLD' => Dates::add_days( $today, -1 ) ) as $code => $expires ) {
			$id = (int) wc_get_coupon_id_by_code( $code );
			if ( $id && ! get_post_meta( $id, self::META, true ) ) {
				throw new RuntimeException( 'A coupon named ' . $code . ' already exists and is not a UAT coupon.' );
			}
			$coupon = new WC_Coupon( $id );
			$coupon->set_code( $code );
			$coupon->set_discount_type( 'percent' );
			$coupon->set_amount( '10' );
			$coupon->set_date_expires( null === $expires ? null : ( new DateTimeImmutable( $expires . ' 23:59:59', wp_timezone() ) )->getTimestamp() );
			$coupon->set_description( 'UAT test coupon' );
			$coupon->update_meta_data( self::META, 1 );
			$coupon->save();
		}
		$this->say( 'Coupons: UAT10 (10%, active) and UATOLD (expired).' );
	}

	/* ---------- The story ---------- */

	/**
	 * Put every step of the story on the timeline.
	 */
	private function story(): void {
		$P = $this->days['prev'];
		$N = $this->days['next'];
		$T = $this->days['today'];
		$id = $this->ids;

		// Meera: 26-day Veg x 1, about half way through, with allergies.
		$this->at( $P[14], '10:00', fn() => $this->order( 'meera', 'meera', 'D26', array( 'VEG' => 1 ), $P[12] ) );
		// Ravi: 26-day Non-Veg, paused until resumed from today.
		$this->at( $P[8], '10:00', fn() => $this->order( 'ravi', 'ravi', 'D26', array( 'NONVEG' => 1 ), $P[6] ) );
		$this->at( $P[1], '10:00', fn() => $this->engine->pauses()->pause( $id['ravi'], $T, null, $this->who( 'ravi' ), 'UAT: away' ) );
		// Lakshmi: 26-day Veg, paused until a date a few days ahead.
		$this->at( $P[9], '10:00', fn() => $this->order( 'lakshmi', 'lakshmi', 'D26', array( 'VEG' => 1 ), $P[7] ) );
		$this->at( $P[1], '11:00', fn() => $this->engine->pauses()->pause( $id['lakshmi'], $T, $N[2], $this->who( 'lakshmi' ), 'UAT: festival' ) );
		// Bala: 6-day Veg that ends tomorrow ("ending soon").
		$this->at( $P[5], '10:00', fn() => $this->order( 'bala', 'bala', 'D6', array( 'VEG' => 1 ), $P[4] ) );
		// uat_customer: 6-day, Veg 2 + Non-Veg 1, one skipped day, then a queued 26-day Mixed renewal.
		$this->at( $P[5], '11:00', fn() => $this->order( 'customer', 'customer', 'D6', array( 'VEG' => 2, 'NONVEG' => 1 ), $P[3] ) );
		$this->at( $P[4], '15:00', fn() => $this->engine->skips()->skip( $id['customer'], $P[2], $this->who( 'customer' ) ) );
		$this->at( $P[1], '11:15', fn() => $this->order( 'customer_renewal', 'customer', 'D26', array( 'MIXED' => 1 ), $N[4] ) );
		// Divya: a 1-day trial, delivered yesterday.
		$this->at( $P[3], '10:00', fn() => $this->order( 'divya', 'divya', 'TRIAL', array( 'VEG' => 1 ), $P[1] ) );
		// Anand: coupon UAT10 and a delivery charge; starts today.
		$this->at( $P[1], '15:00', fn() => $this->order( 'anand', 'anand', 'D6', array( 'NONVEG' => 2 ), $T, 'UAT10' ) );
		// Karthik: a plan that starts in the future.
		$this->at( $P[1], '12:00', fn() => $this->order( 'karthik', 'karthik', 'D6', array( 'VEG' => 1 ), $N[3] ) );
		// Sneha: no plan, but a refunded and a cancelled order in her history.
		$this->at( $P[10], '10:00', fn() => $this->order( 'sneha_refunded', 'sneha', 'D6', array( 'VEG' => 1 ), $P[8] ) );
		$this->at( $P[9], '12:00', fn() => $this->end_order( 'sneha_refunded', 'refunded' ) );
		$this->at( $P[7], '10:00', fn() => $this->order( 'sneha_cancelled', 'sneha', 'D6', array( 'NONVEG' => 1 ), $P[5] ) );
		$this->at( $P[7], '14:00', fn() => $this->end_order( 'sneha_cancelled', 'cancelled' ) );

		// The nightly rhythm for every calendar day of the story, Sundays too (a Monday's cut-off is Sunday 20:00):
		// 00:10 pack status, noon deliveries (service days), 20:00 lock, 23:30 close.
		$calendar = $this->engine->calendar();
		for ( $day = $P[ UatPlan::BACK ]; $day < $T; $day = Dates::add_days( $day, 1 ) ) {
			$d = $day;
			$this->at( $d, '00:10', fn() => $this->engine->pack_status_job()->run( Actor::system() ) );
			if ( $calendar->is_service_day( $d ) ) {
				$this->at( $d, '12:00', fn() => $this->deliver( $d, $P[2] === $d ? array( 'meera' ) : array(), $P[1] === $d ? array( 'meera', 'bala' ) : array() ) );
			}
			$this->at( $d, '20:00', fn() => $this->engine->lock_job()->run( Actor::system() ) );
			$this->at( $d, '23:30', fn() => $this->engine->close_day_job()->run( Actor::system() ) );
		}
		$this->at( $T, '00:10', fn() => $this->engine->pack_status_job()->run( Actor::system() ) );
	}

	/**
	 * Add a step at a date and time (IST).
	 *
	 * @param string   $date Y-m-d.
	 * @param string   $time H:i.
	 * @param callable $run  What happens.
	 */
	private function at( string $date, string $time, callable $run ): void {
		$this->steps[] = array( new DateTimeImmutable( $date . ' ' . $time . ':00', wp_timezone() ), count( $this->steps ), $run );
	}

	/**
	 * Run the story in time order.
	 */
	private function run_steps(): void {
		usort(
			$this->steps,
			static fn( array $a, array $b ): int => array( $a[0]->getTimestamp(), $a[1] ) <=> array( $b[0]->getTimestamp(), $b[1] )
		);
		$real = \Pazhamei\Clock::now();
		foreach ( $this->steps as list( $when, , $run ) ) {
			$this->clock->set( $when > $real ? $real : $when ); // Never a step in the future.
			$run();
		}
		$this->say( 'History: ' . count( $this->steps ) . ' steps run on the real services (orders, skips, pauses, nightly locks, deliveries, closes).' );

		// Today, at the real time: the kitchen's morning.
		$this->clock->real();
		$T = $this->days['today'];
		$this->deliver( $T, array( 'bala' ), array( 'meera', 'anand' ), true ); // Bala not delivered; Meera and Anand still pending.
		// If it is already past the cut-off, the 20:00 job would have locked tomorrow: do it so the lists agree.
		if ( $this->engine->is_locked( $this->days['next'][1] ) ) {
			$this->engine->lock_job()->run( Actor::system() );
		}
	}

	/**
	 * Mark a day's deliveries as the kitchen would.
	 *
	 * @param string   $date      Y-m-d (the engine's today at this step).
	 * @param string[] $failed    Keys marked Not delivered.
	 * @param string[] $leave     Keys left unmarked (pending, then Unconfirmed at the 23:30 close).
	 * @param bool     $only_some Today: only mark uat_customer as delivered besides the failed one.
	 */
	private function deliver( string $date, array $failed, array $leave, bool $only_some = false ): void {
		$kitchen = new Actor( $this->ids['kitchen'], 'kitchen', '' );
		$by_id   = array_flip( $this->ids );
		$present = array();
		foreach ( $this->engine->stores->daily_orders->for_date( $date ) as $order ) {
			if ( 'cancelled' !== ( $order['status'] ?? '' ) ) {
				$present[ (int) $order['customer_id'] ] = true;
			}
		}
		$ids  = array_keys( $present );
		$fail = array_values( array_filter( $ids, fn( $i ) => in_array( $by_id[ $i ] ?? '', $failed, true ) ) );
		$good = array_values( array_filter( $ids, fn( $i ) => ! in_array( $i, $fail, true ) && ! in_array( $by_id[ $i ] ?? '', $leave, true ) ) );
		if ( $only_some ) {
			$good = array_values( array_filter( $good, fn( $i ) => 'customer' === ( $by_id[ $i ] ?? '' ) ) );
		}
		if ( $fail ) {
			$this->engine->deliveries()->mark_customers( $date, $fail, 'failed', $kitchen );
		}
		if ( $good ) {
			$this->engine->deliveries()->mark_customers( $date, $good, 'delivered', $kitchen );
		}
	}

	/**
	 * Act as one of the customers.
	 *
	 * @param string $key Customer key.
	 */
	private function who( string $key ): Actor {
		return new Actor( $this->ids[ $key ], 'customer', '' );
	}

	/* ---------- Orders ---------- */

	/**
	 * Buy a plan: a paid WooCommerce order (dated now on the story clock), then the pack activation a payment causes.
	 *
	 * @param string               $story_key Key to find the order again.
	 * @param string               $person    Customer key.
	 * @param string               $plan      TRIAL, D6 or D26.
	 * @param array<string, int>   $mix       Meal type => lunches a day.
	 * @param string               $start     Start date Y-m-d.
	 * @param string               $coupon    Coupon code or ''.
	 */
	private function order( string $story_key, string $person, string $plan, array $mix, string $start, string $coupon = '' ): void {
		$user_id = $this->ids[ $person ];
		$when    = $this->engine->now();

		$order = wc_create_order( array( 'customer_id' => $user_id, 'created_via' => 'pz-uat-data' ) );
		if ( is_wp_error( $order ) ) {
			throw new RuntimeException( $order->get_error_message() );
		}
		foreach ( $mix as $type => $quantity ) {
			$variation = wc_get_product( PlanProducts::find_variation( $plan, $type ) );
			if ( ! $variation ) {
				throw new RuntimeException( 'Missing plan product for ' . $plan . ' ' . $type . '.' );
			}
			$order->add_product( $variation, $quantity );
		}
		$meta = get_user_meta( $user_id );
		$get  = static fn( string $k ): string => (string) ( $meta[ $k ][0] ?? '' );
		$order->set_address(
			array(
				'first_name' => $get( 'billing_first_name' ),
				'last_name'  => $get( 'billing_last_name' ),
				'address_1'  => $get( 'billing_address_1' ),
				'address_2'  => $get( 'billing_address_2' ),
				'city'       => $get( 'billing_city' ),
				'state'      => $get( 'billing_state' ),
				'postcode'   => $get( 'billing_postcode' ),
				'country'    => 'IN',
				'email'      => $get( 'billing_email' ),
				'phone'      => $get( 'billing_phone' ),
			),
			'billing'
		);

		// The delivery charge, fixed at purchase (same fee line and meta as checkout).
		$quote = DeliveryQuote::for_pincode( $get( 'billing_postcode' ), DeliveryAreaService::lookup( $get( 'billing_postcode' ) ), Plans::meals_for_code( $plan ) );
		if ( $quote['total'] > 0 ) {
			$fee = new WC_Order_Item_Fee();
			$fee->set_name( $quote['label'] );
			$fee->set_amount( (string) $quote['total'] );
			$fee->set_total( (string) $quote['total'] );
			$fee->set_tax_status( 'none' );
			$order->add_item( $fee );
		}
		$order->update_meta_data( PlanCart::DELIVERY_META, array( 'pincode' => $quote['pincode'], 'area' => $quote['area'], 'per_day' => $quote['per_day'], 'days' => $quote['days'], 'total' => $quote['total'], 'label' => $quote['label'] ) );
		$order->update_meta_data( PlanCart::LUNCHES_META, $mix );
		$order->update_meta_data( CheckoutFields::META, $start );
		$order->update_meta_data( self::META, 1 );
		if ( '' !== $coupon ) {
			$applied = $order->apply_coupon( $coupon );
			if ( is_wp_error( $applied ) ) {
				$this->say( 'Warning: coupon ' . $coupon . ' was not applied: ' . $applied->get_error_message() );
			}
		}
		$order->set_payment_method( 'pz_simulated' );
		$order->set_payment_method_title( 'UAT test order (no payment taken)' );
		$order->set_date_created( $when->getTimestamp() );
		$order->calculate_totals();
		$order->set_status( 'processing' );
		$order->set_date_paid( $when->getTimestamp() );
		$order->save();

		if ( '' !== $coupon ) {
			wc_update_coupon_usage_counts( $order->get_id() ); // So the coupon list shows it was used.
		}
		$this->orders[ $story_key ] = $order;
		$this->engine->activation()->activate_order( OrderHooks::requests( $order ), Actor::system() );
	}

	/**
	 * Refund or cancel an order after the fact: the packs are cancelled by the engine (rule 13), no money moves.
	 *
	 * @param string $story_key Key of the order.
	 * @param string $status    refunded or cancelled.
	 */
	private function end_order( string $story_key, string $status ): void {
		$order = $this->orders[ $story_key ] ?? null;
		if ( ! $order ) {
			return;
		}
		foreach ( $this->engine->stores->subscriptions->for_order( $order->get_id() ) as $pack ) {
			$this->engine->packs()->cancel( $pack->id, 'refunded' === $status ? 'refunded' : 'cancelled', Actor::system(), 'UAT: order ' . $status );
		}
		$order->update_status( $status, 'UAT test data: order ' . $status . ' (no real refund).' );
	}

	/* ---------- Things with no service ---------- */

	/**
	 * Enquiries, support tickets and delivery follow-up notes.
	 *
	 * @param string $today Y-m-d.
	 */
	private function extras( string $today ): void {
		$P     = $this->days['prev'];
		$stamp = static fn( string $date, string $time ): string => $date . ' ' . $time . ':00';

		$enquiries = array(
			array( 'UAT Aarthi', '9000080001', 'uat.aarthi@example.test', '600901', 'UAT Porur', '6-day', 'VEG', 'Do you deliver to the apartments near the bus stand?', 'new', '', $P[1], '09:40' ),
			array( 'UAT Suresh', '9000080002', '', '600902', 'UAT Guindy', 'trial', 'NONVEG', 'Can I try one lunch first?', 'new', '', $P[2], '18:05' ),
			array( 'UAT Hema', '9000080003', 'uat.hema@example.test', '600903', 'UAT Anna Nagar', '26-day', 'MIXED', 'Interested in the monthly plan for two people.', 'contacted', 'Called on the next day, will decide by Friday.', $P[3], '11:20' ),
			array( 'UAT Vikram', '9000080004', '', '600901', 'UAT Porur', 'not-sure', '', 'What is the difference between Veg and Mixed?', 'contacted', 'Sent the menu on WhatsApp.', $P[5], '15:10' ),
			array( 'UAT Nisha', '9000080005', 'uat.nisha@example.test', '600902', 'UAT Guindy', '6-day', 'VEG', 'Please call after 6 pm.', 'converted', 'Bought a 6-day Veg plan.', $P[6], '19:00' ),
			array( 'UAT Prakash', '9000080006', '', '600903', 'UAT Anna Nagar', '26-day', 'NONVEG', 'Monthly Non-Veg for the office.', 'converted', 'Office order of 3 lunches.', $P[8], '10:30' ),
			array( 'UAT Kavya', '9000080007', 'uat.kavya@example.test', '600904', 'UAT Velachery', '6-day', 'VEG', 'Do you deliver to Velachery?', 'closed', 'Not served yet (UAT Velachery is inactive).', $P[10], '12:15' ),
			array( 'UAT Ramesh', '9000080008', '', '600901', 'UAT Porur', 'trial', 'MIXED', 'Just asking about prices.', 'closed', 'No answer after two calls.', $P[12], '17:45' ),
		);
		foreach ( $enquiries as list( $name, $mobile, $email, $pin, $area, $plan, $meal, $message, $status, $notes, $date, $time ) ) {
			$id = EnquiryRepository::insert(
				array( 'name' => $name, 'mobile' => $mobile, 'email' => $email, 'area' => $area, 'pincode' => $pin, 'plan_interest' => $plan, 'meal_type' => $meal, 'preferred_start' => null, 'message' => $message ),
				UatRepository::SOURCE,
				$stamp( $date, $time )
			);
			if ( $id && ( 'new' !== $status || '' !== $notes ) ) {
				EnquiryRepository::update( $id, $status, $notes );
			}
		}
		$this->say( 'Enquiries: ' . count( $enquiries ) . ' (two each: new, contacted, converted, closed, with notes).' );

		$admin   = $this->ids['admin'];
		$tickets = array(
			array( 'customer', 'delivery', $P[1], 'The lunch came about 40 minutes late yesterday. Can you check?', 'open', '', $P[1], '14:20' ),
			array( 'meera', 'meal', null, 'Does tomorrow\'s menu have any peanuts? I am allergic.', 'answered', 'Thanks for asking. Tomorrow\'s lunch has no peanuts. We keep your allergy on the kitchen list.', $P[2], '09:15' ),
			array( 'divya', 'account', null, 'How do I buy a plan after my trial?', 'closed', 'Open Meals, choose a plan, and pay at checkout. Your trial stays on record. Closing this now; write again if you need help.', $P[3], '16:30' ),
		);
		foreach ( $tickets as list( $who, $topic, $about, $message, $status, $reply, $date, $time ) ) {
			$id = SupportRepository::create( $this->ids[ $who ], $topic, $about, $message, $stamp( $date, $time ) );
			if ( '' !== $reply ) {
				SupportRepository::add_message( $id, $admin, 'staff', $reply, $stamp( $date, '17:00' ) );
				SupportRepository::set_status( $id, $status, $stamp( $date, '17:00' ) );
			}
		}
		$this->say( 'Support tickets: 3 (open, answered, closed), each with a short thread.' );

		$notes = new DeliveryNoteRepository();
		$notes->save( $this->ids['bala'], $today, 'Customer not at home. Called twice; will redeliver tomorrow with the next lunch.', $admin, $this->engine->stamp() );
		$notes->save( $this->ids['meera'], $P[1], 'Kitchen did not confirm. Asked the rider; delivered to the security desk.', $admin, $this->engine->stamp() );
		$this->say( 'Delivery follow-up notes: 2.' );
	}

	/**
	 * Publish the dated menus for this week and next, from the rotation.
	 *
	 * @param string $today Y-m-d.
	 * @return array{created: int[], published: int[], weeks: string[]} What was made and published, for removal.
	 */
	private function menus( string $today ): array {
		$menus   = $this->engine->menus();
		$actor   = Actor::system();
		$anchor  = MenuService::rotation_anchor();
		$weeks   = MenuService::rotation_weeks();
		$cells   = array();
		foreach ( MenuRepository::template_cells( 0 ) as $cell ) {
			$cells[ $cell['rotation_week'] ?? 1 ][ $cell['weekday'] ][ $cell['meal_type'] ][ $cell['slot'] ] = $cell['meal_id'];
		}
		$photos  = MenuRepository::template_photos();
		$created = array();
		$publish = array();
		$mondays = array( MenuRotation::monday( $today ), Dates::add_days( MenuRotation::monday( $today ), 7 ) );
		foreach ( $mondays as $monday ) {
			for ( $d = 0; $d < 6; $d++ ) {
				$date = Dates::add_days( $monday, $d );
				$week = MenuRotation::week_for( $date, $anchor, $weeks );
				foreach ( array_keys( Plans::MEAL_TYPES ) as $type ) {
					$menu = MenuRepository::find( $date, $type );
					if ( ! $menu ) {
						$items = $cells[ $week ][ $d + 1 ][ $type ] ?? array();
						if ( ! $items ) {
							continue; // No rotation for this day: nothing to publish.
						}
						$photo   = (int) ( $photos[ $week ][ $d + 1 ][ $type ] ?? 0 );
						$id      = $menus->save_day( $date, $type, $items, $actor, $photo > 0 ? $photo : null );
						$created[] = $id;
						$publish[] = $id;
					} elseif ( 'published' !== $menu['status'] && $menu['items'] ) {
						$publish[] = (int) $menu['id'];
					}
				}
			}
		}
		// Only the menus that were drafts and are published now are remembered, so removal can put them back.
		$changed = array();
		foreach ( array_unique( $publish ) as $id ) {
			$before = MenuRepository::find_by_id( $id );
			if ( $before && 'published' !== $before['status'] ) {
				$changed[] = $id;
			}
		}
		$menus->publish( $changed, $actor );
		$this->say( 'Menus published: weeks of ' . $mondays[0] . ' (rotation week ' . MenuRotation::week_for( $mondays[0], $anchor, $weeks ) . ') and ' . $mondays[1] . ' (rotation week ' . MenuRotation::week_for( $mondays[1], $anchor, $weeks ) . '): ' . count( $changed ) . ' menus (' . count( $created ) . ' made new for this week, the rest were drafts). Review them again on production.' );
		return array( 'created' => $created, 'published' => $changed, 'weeks' => $mondays );
	}

	/* ---------- Helpers ---------- */

	/**
	 * Add a line to the report.
	 *
	 * @param string $line Text.
	 */
	private function say( string $line ): void {
		$this->report[] = $line;
	}

	/**
	 * How many packs belong to customers that are not tagged UAT.
	 */
	private function other_packs(): int {
		$uat   = array_map( static fn( $u ) => (int) $u->ID, UatPeople::tagged() );
		foreach ( array( 'uat_customer', 'uat_kitchen', 'uat_admin' ) as $login ) { // The owner's three logins count as UAT even before they are tagged.
			$user = get_user_by( 'login', $login );
			if ( $user ) {
				$uat[] = (int) $user->ID;
			}
		}
		$count = 0;
		foreach ( $this->engine->stores->subscriptions->customer_ids( array( 'active', 'paused', 'queued', 'completed', 'cancelled', 'refunded' ) ) as $customer_id ) {
			if ( ! in_array( (int) $customer_id, $uat, true ) ) {
				$count += count( $this->engine->stores->subscriptions->for_customer( (int) $customer_id ) );
			}
		}
		return $count;
	}
}
