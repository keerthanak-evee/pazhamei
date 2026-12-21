<?php
/**
 * Notifications: decides which email goes to whom, and when. Never twice.
 *
 * Event emails (pack activated, change confirmed, holiday declared, pack
 * completed, paused a while, support reply, enquiry thank-you) and the
 * scheduled ones (18:00 tomorrow's lunch, 09:00 renewal, 20:05 kitchen
 * summary). Before anything is sent, the email is "claimed" in the sent log
 * (UNIQUE per event, customer and reference). A rerun job or a repeated event
 * finds the claim and sends nothing. If sending fails the claim is released,
 * so a later run can try again.
 *
 * The 18:00 reminder is opt-in and the renewal reminder is opt-out (the
 * customer's profile); the other customer emails are always sent.
 *
 * Plain PHP on top of the Engine, the sent log and a Mailer, so every rule is
 * unit-tested. WordPress wiring lives in Emails\Boot.
 *
 * @package Pazhamei
 */

namespace Pazhamei\Emails;

use Pazhamei\Domain\AllergyList;
use Pazhamei\Domain\Dates;
use Pazhamei\Domain\DayStatus;
use Pazhamei\Domain\LunchMix;
use Pazhamei\Domain\PackStatus;
use Pazhamei\Domain\Plans;
use Pazhamei\Domain\Reminders;
use Pazhamei\Repositories\Contracts\SentLogStore;
use Pazhamei\Services\DashboardView;
use Pazhamei\Services\Engine;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Who gets which email, once.
 */
final class Notifications {

	private Engine $engine;
	private SentLogStore $log;
	private Mailer $mailer;

	/** @var callable fn( int $customer_id ): array{name: string, email: string} */
	private $people;

	/** @var array<string, mixed> */
	private array $config;

	/**
	 * @param Engine               $engine Engine.
	 * @param SentLogStore         $log    Sent-email log.
	 * @param Mailer               $mailer Mailer.
	 * @param callable             $people Looks up a customer's name and email address.
	 * @param array<string, mixed> $config renewal_reminder_meals, paused_first_days, paused_repeat_days, admin_email and the page URLs (dashboard_url, plans_url, support_url, orders_url, site_url).
	 */
	public function __construct( Engine $engine, SentLogStore $log, Mailer $mailer, callable $people, array $config = array() ) {
		$this->engine = $engine;
		$this->log    = $log;
		$this->mailer = $mailer;
		$this->people = $people;
		$this->config = $config + array(
			'renewal_reminder_meals' => 2,
			'paused_first_days'      => 14,
			'paused_repeat_days'     => 30,
			'admin_email'            => '',
			'dashboard_url'          => '',
			'plans_url'              => '',
			'support_url'            => '',
			'orders_url'             => '',
			'site_url'               => '',
		);
	}

	/* ---------- Event emails (always sent) ---------- */

	/**
	 * A pack was activated: send the dates.
	 *
	 * @param int $pack_id Pack.
	 */
	public function pack_activated( int $pack_id ): bool {
		$pack = $this->engine->stores->subscriptions->find( $pack_id );
		if ( ! $pack ) {
			return false;
		}
		// One email for the whole order: every pack (meal type) bought with this one.
		$packs = array( $pack->id => $pack );
		if ( $pack->order_id > 0 ) {
			foreach ( $this->engine->stores->subscriptions->for_order( $pack->order_id ) as $sibling ) {
				if ( $sibling->customer_id === $pack->customer_id && $sibling->plan_code === $pack->plan_code ) {
					$packs[ $sibling->id ] = $sibling;
				}
			}
		}
		$mix = array();
		foreach ( $packs as $one ) {
			$mix[ $one->meal_type ] = ( $mix[ $one->meal_type ] ?? 0 ) + max( 1, $one->quantity );
		}

		$days = array();
		foreach ( $this->engine->stores->schedule->for_customer( $pack->customer_id ) as $day ) {
			if ( isset( $packs[ $day->subscription_id ] ) && DayStatus::uses_meal( $day->status ) ) {
				$days[ $day->service_date ] = true; // One delivery a day, whatever the number of lunches.
			}
		}
		ksort( $days );
		$dates = array();
		foreach ( array_keys( $days ) as $date ) {
			$dates[] = Dates::weekday_name( $date ) . ' ' . Dates::display( $date );
		}
		$view  = DashboardView::pack( $pack );
		$money = is_callable( $this->config['order_money'] ?? null ) && $pack->order_id > 0 ? (array) ( $this->config['order_money'] )( $pack->order_id ) : array();

		return $this->deliver(
			'pack_activated',
			$pack->customer_id,
			(string) $pack_id,
			array(
				'plan'       => $view['name'] . ' (' . $view['label'] . ')',
				'plan_label' => $view['label'],
				'meal_type' => LunchMix::label( $mix ),
				'lunches'   => LunchMix::total( $mix ),
				'money'     => array_values( array_map( 'strval', $money ) ),
				'start'     => null === $pack->start_date ? 'the day after your current pack ends' : $view['start'],
				'end'       => null === $pack->end_date ? 'to be confirmed' : $view['end'],
				'dates'     => $dates,
			)
		);
	}

	/**
	 * A customer's skip, undo, pause or resume was saved: confirm it, with the new end date.
	 *
	 * @param int    $customer_id Customer.
	 * @param string $kind        skip, undo, pause or resume.
	 * @param string $detail      The date (skip, undo), "start|end" (pause) or ''.
	 * @param string $stamp       When it happened, 'Y-m-d H:i:s'.
	 */
	public function change_made( int $customer_id, string $kind, string $detail, string $stamp ): bool {
		$data = array( 'kind' => $kind );
		if ( in_array( $kind, array( 'skip', 'undo' ), true ) ) {
			$data['date'] = Dates::weekday_name( $detail ) . ' ' . Dates::display( $detail );
		} elseif ( 'pause' === $kind ) {
			$end           = explode( '|', $detail )[1] ?? '';
			$data['until'] = '' !== $end ? Dates::weekday_name( $end ) . ' ' . Dates::display( $end ) : '';
		} elseif ( 'resume' === $kind ) {
			$from         = $this->engine->first_unlocked();
			$data['from'] = Dates::weekday_name( $from ) . ' ' . Dates::display( $from );
		}
		$data['end'] = $this->current_end( $customer_id );

		return $this->deliver( 'change_confirmed', $customer_id, $kind . '|' . $detail . '|' . $stamp, $data );
	}

	/**
	 * A holiday was saved: tell the customers who lose a lunch that day.
	 *
	 * @param string   $date     'Y-m-d'.
	 * @param int[]    $affected Customers who lose a lunch.
	 * @param string   $label    Holiday name.
	 * @return int How many emails were sent.
	 */
	public function holiday_added( string $date, array $affected, string $label = '' ): int {
		$sent = 0;
		foreach ( array_unique( array_map( 'intval', $affected ) ) as $customer_id ) {
			$sent += (int) $this->deliver(
				'holiday_declared',
				$customer_id,
				$date,
				array(
					'holiday_date'  => Dates::weekday_name( $date ) . ' ' . Dates::display( $date ),
					'holiday_label' => $label,
					'end'           => $this->current_end( $customer_id ),
				)
			);
		}
		return $sent;
	}

	/**
	 * A pack finished: say thank you and offer a renewal.
	 *
	 * @param int $pack_id Pack.
	 */
	public function pack_completed( int $pack_id ): bool {
		$pack = $this->engine->stores->subscriptions->find( $pack_id );
		if ( ! $pack ) {
			return false;
		}
		$view = DashboardView::pack( $pack );
		return $this->deliver( 'pack_completed', $pack->customer_id, (string) $pack_id, array( 'plan' => $view['name'], 'plan_label' => $view['label'] ) );
	}

	/**
	 * A pause has lasted a while: first after N days, then every M days.
	 *
	 * @param int $pause_id    Pause.
	 * @param int $customer_id Customer.
	 * @param int $days        Days paused so far.
	 */
	public function paused_a_while( int $pause_id, int $customer_id, int $days ): bool {
		if ( ! self::paused_due( $days, (int) $this->config['paused_first_days'], (int) $this->config['paused_repeat_days'] ) ) {
			return false;
		}
		return $this->deliver( 'paused_a_while', $customer_id, $pause_id . ':' . $days, array( 'days' => $days ) );
	}

	/**
	 * Is a "paused a while" reminder due after this many days? Day N, then every M days after it.
	 *
	 * @param int $days   Days paused.
	 * @param int $first  First reminder after this many days.
	 * @param int $repeat Then every this many days.
	 */
	public static function paused_due( int $days, int $first, int $repeat ): bool {
		if ( $first < 1 || $repeat < 1 || $days < $first ) {
			return false;
		}
		return $days === $first || 0 === ( $days - $first ) % $repeat;
	}

	/**
	 * The owner answered a ticket (Pazhamei → Support, Services\SupportService).
	 *
	 * @param int    $customer_id Customer.
	 * @param int    $ticket_id   Ticket.
	 * @param string $subject     Ticket subject.
	 * @param string $reply       The reply text.
	 */
	public function ticket_replied( int $customer_id, int $ticket_id, string $subject, string $reply ): bool {
		return $this->deliver( 'ticket_reply', $customer_id, $ticket_id . ':' . substr( md5( $reply ), 0, 10 ), array( 'ticket_subject' => $subject, 'reply' => $reply ) );
	}

	/**
	 * A "confirm your email" link for a new account. Each link is its own email
	 * (ref = a fingerprint of the link), so "Resend link" sends again.
	 *
	 * @param int    $customer_id New account.
	 * @param string $ref         Fingerprint of this link.
	 * @param string $url         The link.
	 */
	public function verify_email( int $customer_id, string $ref, string $url ): bool {
		return $this->deliver( 'verify_email', $customer_id, $ref, array( 'verify_url' => $url ) );
	}

	/**
	 * Thank a visitor for an enquiry (only when they gave an email address).
	 *
	 * @param int    $enquiry_id Enquiry.
	 * @param string $name       Visitor's name.
	 * @param string $email      Visitor's email ('' = nothing to send).
	 * @param string $mobile     Visitor's mobile.
	 */
	public function enquiry_received( int $enquiry_id, string $name, string $email, string $mobile ): bool {
		if ( '' === trim( $email ) ) {
			return false;
		}
		return $this->send_once( 'enquiry_thanks', 0, (string) $enquiry_id, $email, array( 'name' => $name, 'mobile' => $mobile ) );
	}

	/* ---------- Scheduled emails ---------- */

	/**
	 * 18:00: tomorrow's lunch and the lock time, for customers who asked for it,
	 * only while tomorrow is scheduled and not yet locked.
	 *
	 * @return int Emails sent.
	 */
	public function evening_reminders(): int {
		$tomorrow = Dates::add_days( $this->engine->today(), 1 );
		if ( $this->engine->is_locked( $tomorrow ) ) {
			return 0; // Already locked: a reminder to change it would be wrong.
		}
		$lock_time = $this->engine->cutoff()->locks_at( $tomorrow )->format( 'g:i A' );
		$sent      = 0;

		foreach ( $this->engine->stores->schedule->in_range( $tomorrow, $tomorrow, array( DayStatus::SCHEDULED ) ) as $day ) {
			if ( ! Reminders::wants_evening( $this->engine->stores->profiles->get( $day->customer_id ) ) ) {
				continue;
			}
			$sent += (int) $this->deliver(
				'reminder_tomorrow',
				$day->customer_id,
				$tomorrow,
				array(
					'date'      => Dates::weekday_name( $tomorrow ) . ' ' . Dates::display( $tomorrow ),
					'meal_type' => Plans::MEAL_TYPES[ $day->meal_type ] ?? $day->meal_type,
					'lock_time' => $lock_time,
				)
			);
		}
		return $sent;
	}

	/**
	 * 09:00: "N meals left" for packs that are nearly finished, once per pack,
	 * unless the customer switched it off or has already bought the next pack.
	 *
	 * @return int Emails sent.
	 */
	public function renewal_reminders(): int {
		$threshold = (int) $this->config['renewal_reminder_meals'];
		$sent      = 0;

		foreach ( $this->engine->stores->subscriptions->customer_ids( PackStatus::OPEN ) as $customer_id ) {
			$packs = $this->engine->stores->subscriptions->for_customer( $customer_id, PackStatus::OPEN );
			$has_next = false;
			foreach ( $packs as $pack ) {
				$has_next = $has_next || PackStatus::QUEUED === $pack->status;
			}
			if ( $has_next || ! Reminders::wants_renewal( $this->engine->stores->profiles->get( $customer_id ) ) ) {
				continue;
			}
			foreach ( $packs as $pack ) {
				$left = $pack->total_meals - $pack->consumed_meals;
				if ( PackStatus::ACTIVE !== $pack->status || $left < 1 || $left > $threshold ) {
					continue;
				}
				$view  = DashboardView::pack( $pack );
				$sent += (int) $this->deliver( 'renewal_reminder', $customer_id, (string) $pack->id, array( 'meals_left' => $left, 'plan' => $view['name'], 'end' => $view['end'] ) );
			}
		}
		return $sent;
	}

	/**
	 * 20:05, after the lock: tomorrow's kitchen summary to the admin. It matches
	 * the /kitchen dashboard (Services\KitchenService): Veg / Non-Veg / Mixed
	 * counts and the total, then the allergy list (allergies with severity and
	 * special instructions, severe first marked).
	 */
	public function kitchen_summary(): bool {
		$to       = (string) $this->config['admin_email'];
		$tomorrow = Dates::add_days( $this->engine->today(), 1 );
		if ( '' === $to ) {
			return false;
		}

		$kitchen = $this->engine->kitchen();
		$counts  = $kitchen->counts( $tomorrow );
		$lines   = array();
		foreach ( Plans::MEAL_TYPES as $code => $label ) {
			$lines[] = $label . ': ' . $counts['types'][ $code ];
		}

		$alerts = array();
		foreach ( $kitchen->allergies( $tomorrow ) as $row ) {
			$names = array();
			foreach ( $row['allergens'] as $item ) {
				$names[] = $item['name'] . ( '' !== $item['severity'] ? ' (' . AllergyList::severity_label( $item['severity'] ) . ')' : '' );
			}
			$alert = ( $row['severe'] ? 'SEVERE · ' : '' ) . $row['name'] . ( '' !== $row['area'] ? ', ' . $row['area'] : '' ) . ' · ' . $row['meal_type_label'];
			if ( $names ) {
				$alert .= ' · Allergies: ' . implode( ', ', $names );
			}
			if ( '' !== $row['instructions'] ) {
				$alert .= ' · Instructions: ' . preg_replace( '/\s+/', ' ', $row['instructions'] );
			}
			$alerts[] = $alert;
		}

		// Deliveries to settle offline: today and yesterday (owner, 21 Dec 2026).
		$follow = array();
		foreach ( $kitchen->follow_up( null, 1 ) as $row ) {
			$follow[] = $row['statusLabel'] . ' · ' . $row['dateLabel'] . ' · ' . $row['name'] . ( '' !== $row['area'] ? ', ' . $row['area'] : '' ) . ' · ' . $row['mealLabel'];
		}

		return $this->send_once(
			'kitchen_summary',
			0,
			$tomorrow,
			$to,
			array(
				'name'       => '',
				'date'       => Dates::weekday_name( $tomorrow ) . ' ' . Dates::display( $tomorrow ),
				'total'      => $counts['total'],
				'confirmed'  => $counts['confirmed'],
				'counts'     => $lines,
				'alerts'     => $alerts,
				'follow_up'  => $follow,
				'orders_url' => (string) $this->config['orders_url'],
			)
		);
	}

	/* ---------- Helpers ---------- */

	/**
	 * Send an email to a customer, once.
	 *
	 * @param string               $key         Email key.
	 * @param int                  $customer_id Customer.
	 * @param string               $ref         What it is about.
	 * @param array<string, mixed> $data        Email data.
	 */
	private function deliver( string $key, int $customer_id, string $ref, array $data ): bool {
		$person = $this->person( $customer_id );
		if ( '' === $person['email'] ) {
			return false;
		}
		return $this->send_once( $key, $customer_id, $ref, $person['email'], $data + array( 'name' => $person['name'] ) );
	}

	/**
	 * Claim, then send. A failed send gives the claim back.
	 *
	 * @param string               $key         Email key.
	 * @param int                  $customer_id Customer (0 for the admin or a visitor).
	 * @param string               $ref         What it is about.
	 * @param string               $to          Address.
	 * @param array<string, mixed> $data        Email data.
	 */
	private function send_once( string $key, int $customer_id, string $ref, string $to, array $data ): bool {
		if ( ! $this->log->claim( $key, $customer_id, $ref, $this->engine->stamp() ) ) {
			return false; // Already sent.
		}
		$data += array(
			'dashboard_url' => (string) $this->config['dashboard_url'],
			'plans_url'     => (string) $this->config['plans_url'],
			'support_url'   => (string) $this->config['support_url'],
			'site_url'      => (string) $this->config['site_url'],
		);
		if ( ! $this->mailer->send( $key, $to, $data ) ) {
			$this->log->release( $key, $customer_id, $ref );
			return false;
		}
		return true;
	}

	/**
	 * A customer's name and email.
	 *
	 * @param int $customer_id Customer.
	 * @return array{name: string, email: string}
	 */
	private function person( int $customer_id ): array {
		$found = ( $this->people )( $customer_id );
		return array(
			'name'  => (string) ( $found['name'] ?? '' ),
			'email' => (string) ( $found['email'] ?? '' ),
		);
	}

	/**
	 * The end date of the customer's current (else next) pack, for display.
	 *
	 * @param int $customer_id Customer.
	 */
	private function current_end( int $customer_id ): string {
		$view = DashboardView::build( $this->engine, $customer_id );
		$pack = $view['current'] ?? ( $view['queued'][0] ?? null );
		return $pack ? (string) $pack['end'] : '';
	}
}
