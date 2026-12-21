<?php
/**
 * Tests for Notifications: each email fires once per event, reminders respect
 * IST, opt-outs and locked days, and reruns never send duplicates.
 *
 * @package Pazhamei
 */

namespace Pazhamei\Tests;

use Pazhamei\Domain\AdminAction;
use Pazhamei\Emails\Notifications;
use Pazhamei\Tests\Fakes\FakeMailer;
use Pazhamei\Tests\Fakes\MemorySentLog;
use Pazhamei\Tests\Fakes\TestKit;
use PHPUnit\Framework\TestCase;

/**
 * Who gets which email, once.
 */
final class NotificationsTest extends TestCase {

	private TestKit $kit;
	private FakeMailer $mailer;
	private MemorySentLog $log;
	private Notifications $notify;

	protected function setUp(): void {
		$this->kit    = new TestKit( '2026-11-27 10:00:00' );
		$this->mailer = new FakeMailer();
		$this->log    = new MemorySentLog( $this->kit->db );
		$this->notify = new Notifications(
			$this->kit->engine,
			$this->log,
			$this->mailer,
			static fn( int $id ): array => array( 'name' => 'Customer ' . $id, 'email' => 'c' . $id . '@example.test' ),
			array( 'admin_email' => 'owner@example.test', 'renewal_reminder_meals' => 2 )
		);
	}

	/**
	 * A customer's profile row with the opt-ins set.
	 *
	 * @param int  $customer  Customer.
	 * @param bool $evening   Remind me at 6 PM.
	 * @param bool $renewal   Remind me when the plan is about to end.
	 */
	private function opt( int $customer, bool $evening, bool $renewal ): void {
		$this->kit->engine->stores->profiles->ensure( $customer, '2026-11-27 10:00:00' );
		$this->kit->engine->stores->profiles->update( $customer, array( 'remind_tomorrow' => $evening ? 1 : 0, 'remind_renewal' => $renewal ? 1 : 0 ) );
	}

	/* ---------- Pack activated ---------- */

	public function test_pack_activated_sends_all_the_dates_once(): void {
		$pack = $this->kit->buy( 7, 'D6', 'VEG', '2026-11-30' );

		$this->assertTrue( $this->notify->pack_activated( $pack->id ) );
		$this->assertFalse( $this->notify->pack_activated( $pack->id ), 'A repeated event sends nothing new' );

		$this->assertSame( 1, $this->mailer->count( 'pack_activated' ) );
		$mail = $this->mailer->sent[0];
		$this->assertSame( 'c7@example.test', $mail['to'] );
		$this->assertCount( 6, $mail['data']['dates'] );
		$this->assertSame( 'Mon 30 Nov 2026', $mail['data']['dates'][0] );
		$this->assertSame( 'Sat 5 Dec 2026', $mail['data']['dates'][5] );
	}

	public function test_one_email_for_an_order_with_several_lunches(): void {
		$packs  = $this->kit->buy_order( 7, 'D6', array( 'VEG' => 2, 'NONVEG' => 1 ) );
		$notify = new Notifications(
			$this->kit->engine,
			$this->log,
			$this->mailer,
			static fn( int $id ): array => array( 'name' => 'Customer ' . $id, 'email' => 'c' . $id . '@example.test' ),
			array( 'order_money' => static fn( int $order_id ): array => array( 'Meals ₹2,880', 'Total ₹3,000' ) )
		);

		$this->assertTrue( $notify->pack_activated( $packs[0]->id ) );
		$mail = $this->mailer->sent[0];
		$this->assertSame( '2 × Veg, 1 × Non-Veg', $mail['data']['meal_type'] );
		$this->assertSame( 3, $mail['data']['lunches'] );
		$this->assertCount( 6, $mail['data']['dates'], 'One line per delivery day, not per lunch' );
		$this->assertSame( array( 'Meals ₹2,880', 'Total ₹3,000' ), $mail['data']['money'] );
	}

	public function test_a_manual_pack_gets_the_same_email(): void {
		// A pack recorded by the owner is activated like any other: the same event, the same email.
		$pack = $this->kit->buy( 7, 'D6', 'VEG', '2026-11-30', 9001 );
		$this->notify->pack_activated( $pack->id );

		$this->assertSame( 1, $this->mailer->count( 'pack_activated' ) );
	}

	/* ---------- Change confirmed ---------- */

	public function test_a_change_is_confirmed_once_with_the_new_end_date(): void {
		$this->kit->buy( 7, 'D6', 'VEG', '2026-11-30' );
		$this->kit->engine->skips()->skip( 7, '2026-12-02', $this->kit->customer( 7 ) );

		$this->assertTrue( $this->notify->change_made( 7, 'skip', '2026-12-02', '2026-11-27 10:00:00' ) );
		$this->assertFalse( $this->notify->change_made( 7, 'skip', '2026-12-02', '2026-11-27 10:00:00' ), 'The same event again' );

		$this->assertSame( 1, $this->mailer->count( 'change_confirmed' ) );
		$this->assertSame( 'Mon 7 Dec 2026', $this->mailer->sent[0]['data']['end'], 'The skip moved the end date' );
		$this->assertSame( 'Wed 2 Dec 2026', $this->mailer->sent[0]['data']['date'] );
	}

	public function test_an_admin_action_on_the_customers_behalf_is_confirmed_too(): void {
		$this->kit->buy( 7, 'D6', 'VEG', '2026-11-30' );
		$this->kit->engine->skips()->skip( 7, '2026-12-02', $this->kit->admin(), AdminAction::on_behalf( 'WhatsApp request' ) );

		// The service announces the change after it commits; the listener turns it into this call.
		$events = array_filter( $this->kit->events, static fn( array $e ): bool => 'change_made' === $e[0] );
		$this->assertCount( 1, $events, 'The admin skip emits the same change event' );
		[ $customer, $kind, $detail, $stamp ] = array_values( $events )[0][1];
		$this->notify->change_made( $customer, $kind, $detail, $stamp );

		$this->assertSame( array( 'c7@example.test' ), $this->mailer->recipients( 'change_confirmed' ) );
	}

	public function test_skip_undo_and_skip_again_are_three_different_changes(): void {
		$this->kit->buy( 7, 'D6', 'VEG', '2026-11-30' );
		$this->notify->change_made( 7, 'skip', '2026-12-02', '2026-11-27 10:00:00' );
		$this->notify->change_made( 7, 'undo', '2026-12-02', '2026-11-27 10:00:05' );
		$this->notify->change_made( 7, 'skip', '2026-12-02', '2026-11-27 10:00:09' );

		$this->assertSame( 3, $this->mailer->count( 'change_confirmed' ) );
	}

	public function test_pause_and_resume_are_confirmed(): void {
		$this->kit->buy( 7, 'D6', 'VEG', '2026-11-30' );
		$this->notify->change_made( 7, 'pause', '2026-12-03|', '2026-11-27 10:00:00' );
		$this->notify->change_made( 7, 'resume', '', '2026-11-27 11:00:00' );

		$this->assertSame( 2, $this->mailer->count( 'change_confirmed' ) );
		$this->assertSame( 'pause', $this->mailer->sent[0]['data']['kind'] );
		$this->assertSame( '', $this->mailer->sent[0]['data']['until'], 'An open-ended pause has no end date' );
	}

	/* ---------- Holiday ---------- */

	public function test_a_holiday_emails_only_the_affected_customers_once(): void {
		$this->kit->buy( 7, 'D6', 'VEG', '2026-11-30' );
		$this->kit->buy( 8, 'D6', 'VEG', '2026-12-07' ); // Not affected: starts later.
		$this->kit->engine->holidays()->add( '2026-12-02', 'Karthigai Deepam', $this->kit->admin() );

		$event = array_values( array_filter( $this->kit->events, static fn( array $e ): bool => 'holiday_added' === $e[0] ) )[0][1];
		$this->assertSame( array( 7 ), $event[2], 'The event lists who loses a lunch' );

		$this->assertSame( 1, $this->notify->holiday_added( $event[0], $event[2], $event[3] ) );
		$this->assertSame( 0, $this->notify->holiday_added( $event[0], $event[2], $event[3] ), 'Saving again sends nothing new' );
		$this->assertSame( array( 'c7@example.test' ), $this->mailer->recipients( 'holiday_declared' ) );
		$this->assertSame( 'Mon 7 Dec 2026', $this->mailer->sent[0]['data']['end'] );
	}

	/* ---------- Pack completed ---------- */

	public function test_pack_completed_is_sent_once(): void {
		$pack = $this->kit->buy( 7, 'D6', 'VEG', '2026-11-30' );

		$this->assertTrue( $this->notify->pack_completed( $pack->id ) );
		$this->assertFalse( $this->notify->pack_completed( $pack->id ) );
		$this->assertSame( 1, $this->mailer->count( 'pack_completed' ) );
	}

	public function test_the_00_10_job_announces_a_finished_pack_once(): void {
		$this->kit->buy( 7, 'D6', 'VEG', '2026-11-30' );
		foreach ( array( '2026-11-30', '2026-12-01', '2026-12-02', '2026-12-03', '2026-12-04', '2026-12-05' ) as $day ) {
			$this->kit->at( \Pazhamei\Domain\Dates::add_days( $day, -1 ) . ' 20:01:00' );
			$this->kit->engine->lock_job()->run( $this->kit->admin() );
			$this->kit->at( $day . ' 23:31:00' );
			$this->kit->engine->close_day_job()->run( $this->kit->admin() );
		}
		$this->kit->at( '2026-12-06 00:10:00' );
		$this->kit->engine->pack_status_job()->run( $this->kit->admin() );
		$this->kit->engine->pack_status_job()->run( $this->kit->admin() ); // A rerun.

		$done = array_filter( $this->kit->events, static fn( array $e ): bool => 'pack_completed' === $e[0] );
		$this->assertCount( 1, $done, 'The job announces the completion once; a rerun finds nothing new' );
	}

	/* ---------- Paused a while ---------- */

	public function test_paused_a_while_follows_first_then_every_n_days(): void {
		$this->assertFalse( Notifications::paused_due( 13, 14, 30 ) );
		$this->assertTrue( Notifications::paused_due( 14, 14, 30 ) );
		$this->assertFalse( Notifications::paused_due( 15, 14, 30 ) );
		$this->assertFalse( Notifications::paused_due( 43, 14, 30 ) );
		$this->assertTrue( Notifications::paused_due( 44, 14, 30 ), '14 + 30' );
		$this->assertTrue( Notifications::paused_due( 74, 14, 30 ), '14 + 60' );
		$this->assertFalse( Notifications::paused_due( 20, 0, 30 ), 'A zero setting switches it off' );
	}

	public function test_paused_a_while_sends_on_the_due_days_only_and_never_twice(): void {
		$this->assertFalse( $this->notify->paused_a_while( 3, 7, 10 ) );
		$this->assertTrue( $this->notify->paused_a_while( 3, 7, 14 ) );
		$this->assertFalse( $this->notify->paused_a_while( 3, 7, 14 ), 'The daily job reruns' );
		$this->assertTrue( $this->notify->paused_a_while( 3, 7, 44 ) );
		$this->assertSame( 2, $this->mailer->count( 'paused_a_while' ) );
	}

	/* ---------- 18:00 tomorrow reminder ---------- */

	public function test_evening_reminder_is_opt_in(): void {
		$this->kit->buy( 7, 'D6', 'VEG', '2026-11-30' );
		$this->kit->buy( 8, 'D6', 'VEG', '2026-11-30' );
		$this->opt( 8, true, true );
		$this->kit->at( '2026-11-29 18:00:00' ); // Sunday 18:00 IST: Monday is tomorrow, locks at 20:00.

		$this->assertSame( 1, $this->notify->evening_reminders() );
		$this->assertSame( array( 'c8@example.test' ), $this->mailer->recipients( 'reminder_tomorrow' ), 'Customer 7 did not ask for it' );
		$this->assertSame( '8:00 PM', $this->mailer->sent[0]['data']['lock_time'] );
		$this->assertSame( 'Mon 30 Nov 2026', $this->mailer->sent[0]['data']['date'] );
	}

	public function test_evening_reminder_is_not_sent_for_a_day_that_is_already_locked(): void {
		$this->kit->buy( 8, 'D6', 'VEG', '2026-11-30' );
		$this->opt( 8, true, true );
		$this->kit->at( '2026-11-29 20:01:00' );
		$this->kit->engine->lock_job()->run( $this->kit->admin() );

		$this->assertSame( 0, $this->notify->evening_reminders() );
		$this->assertSame( 0, $this->mailer->count() );
	}

	public function test_evening_reminder_is_not_sent_when_tomorrow_is_skipped_or_has_no_lunch(): void {
		$this->kit->buy( 8, 'D6', 'VEG', '2026-11-30' );
		$this->opt( 8, true, true );
		$this->kit->engine->skips()->skip( 8, '2026-11-30', $this->kit->customer( 8 ) );
		$this->kit->at( '2026-11-29 18:00:00' );

		$this->assertSame( 0, $this->notify->evening_reminders(), 'Skipped' );
		$this->kit->at( '2026-12-05 18:00:00' ); // Saturday 18:00: tomorrow is Sunday, the kitchen is closed.
		$this->assertSame( 0, $this->notify->evening_reminders(), 'Sunday' );
	}

	public function test_the_evening_job_can_run_twice_without_a_duplicate(): void {
		$this->kit->buy( 8, 'D6', 'VEG', '2026-11-30' );
		$this->opt( 8, true, true );
		$this->kit->at( '2026-11-29 18:00:00' );

		$this->assertSame( 1, $this->notify->evening_reminders() );
		$this->assertSame( 0, $this->notify->evening_reminders() );
		$this->assertSame( 1, $this->mailer->count( 'reminder_tomorrow' ) );
	}

	public function test_the_evening_reminder_uses_the_ist_clock_not_utc(): void {
		$this->kit->buy( 8, 'D6', 'VEG', '2026-11-30' );
		$this->opt( 8, true, true );
		// 18:30 IST on Sunday 29 Nov is 13:00 UTC the same day; "tomorrow" must still be Monday 30 Nov.
		$this->kit->at( '2026-11-29 18:30:00' );

		$this->notify->evening_reminders();
		$this->assertSame( 'Mon 30 Nov 2026', $this->mailer->sent[0]['data']['date'] );
		// 00:30 IST on Monday is still Sunday evening in UTC. By IST "tomorrow" is Tuesday, whose lunch can
		// still be changed; by UTC it would be the already-locked Monday and nothing would be sent.
		$this->kit->at( '2026-11-30 00:30:00' );
		$this->assertSame( 1, $this->notify->evening_reminders() );
		$this->assertSame( 'Tue 1 Dec 2026', $this->mailer->sent[1]['data']['date'] );
	}

	/* ---------- 09:00 renewal reminder ---------- */

	private function pack_with_two_meals_left(): void {
		$pack = $this->kit->buy( 7, 'D6', 'VEG', '2026-11-30' );
		foreach ( array( '2026-11-30', '2026-12-01', '2026-12-02', '2026-12-03' ) as $day ) {
			$this->kit->at( \Pazhamei\Domain\Dates::add_days( $day, -1 ) . ' 20:01:00' );
			$this->kit->engine->lock_job()->run( $this->kit->admin() );
			$this->kit->at( $day . ' 23:31:00' );
			$this->kit->engine->close_day_job()->run( $this->kit->admin() );
		}
		$this->kit->engine->pack_status_job()->run( $this->kit->admin() ); // Recounts the delivered meals.
		$this->assertSame( 4, $this->kit->pack( $pack->id )->consumed_meals );
		$this->kit->at( '2026-12-04 09:00:00' );
	}

	public function test_renewal_reminder_is_sent_once_when_two_meals_are_left(): void {
		$this->pack_with_two_meals_left();

		$this->assertSame( 1, $this->notify->renewal_reminders() );
		$this->assertSame( 0, $this->notify->renewal_reminders(), 'The 09:00 job reruns' );
		$this->assertSame( 2, $this->mailer->sent[0]['data']['meals_left'] );
	}

	public function test_renewal_reminder_respects_the_opt_out(): void {
		$this->pack_with_two_meals_left();
		$this->opt( 7, false, false );

		$this->assertSame( 0, $this->notify->renewal_reminders() );
	}

	public function test_no_renewal_reminder_before_the_pack_is_nearly_finished_or_after_renewing(): void {
		$this->kit->buy( 7, 'D6', 'VEG', '2026-11-30' );
		$this->assertSame( 0, $this->notify->renewal_reminders(), '6 meals left' );

		$this->pack_with_two_meals_left_for_renewal_check();
	}

	private function pack_with_two_meals_left_for_renewal_check(): void {
		$kit    = new TestKit( '2026-11-27 10:00:00' );
		$mailer = new FakeMailer();
		$notify = new Notifications( $kit->engine, new MemorySentLog( $kit->db ), $mailer, static fn( int $id ): array => array( 'name' => 'C', 'email' => 'c@example.test' ) );
		$kit->buy( 7, 'D6', 'VEG', '2026-11-30' );
		$kit->buy( 7, 'D26', 'VEG', null ); // Renewed: a queued pack exists.
		foreach ( array( '2026-11-30', '2026-12-01', '2026-12-02', '2026-12-03' ) as $day ) {
			$kit->at( \Pazhamei\Domain\Dates::add_days( $day, -1 ) . ' 20:01:00' );
			$kit->engine->lock_job()->run( $kit->admin() );
			$kit->at( $day . ' 23:31:00' );
			$kit->engine->close_day_job()->run( $kit->admin() );
		}
		$kit->engine->pack_status_job()->run( $kit->admin() );
		$this->assertSame( 0, $notify->renewal_reminders(), 'They already bought the next pack' );
		$this->assertSame( 0, $mailer->count() );
	}

	/* ---------- 20:05 kitchen summary ---------- */

	public function test_kitchen_summary_counts_tomorrows_orders_without_the_cancelled_ones(): void {
		$this->kit->buy( 7, 'D6', 'VEG', '2026-11-30' );
		$this->kit->buy( 8, 'D6', 'NONVEG', '2026-11-30' );
		$this->kit->buy( 9, 'D6', 'NONVEG', '2026-11-30' );
		$this->kit->at( '2026-11-29 20:01:00' );
		$this->kit->engine->lock_job()->run( $this->kit->admin() );
		$this->kit->engine->skips()->skip( 9, '2026-11-30', $this->kit->admin(), AdminAction::override_cutoff( 'Phone call' ) );
		$this->kit->at( '2026-11-29 20:05:00' );

		$this->assertTrue( $this->notify->kitchen_summary() );
		$this->assertFalse( $this->notify->kitchen_summary(), 'The 20:05 job reruns' );

		$mail = $this->mailer->sent[0];
		$this->assertSame( 'owner@example.test', $mail['to'] );
		$this->assertSame( 2, $mail['data']['total'], 'The admin-skipped order is not counted' );
		$this->assertTrue( $mail['data']['confirmed'] );
		$this->assertSame( array( 'Vegetarian: 1', 'Non-vegetarian: 1', 'Mixed: 0' ), $mail['data']['counts'], 'Same counts as the kitchen dashboard, every meal type' );
	}

	public function test_kitchen_summary_lists_allergen_alerts(): void {
		$this->kit->buy( 7, 'D6', 'VEG', '2026-11-30' );
		$this->kit->at( '2026-11-29 20:01:00' );
		$this->kit->engine->lock_job()->run( $this->kit->admin() );
		$day   = $this->kit->engine->stores->schedule->find_by_date( 7, '2026-11-30' );
		$order = $this->kit->engine->stores->daily_orders->find_by_day( $day->id );
		$this->kit->db->update( 'daily_orders', (int) $order['id'], array( 'allergens_json' => json_encode( array( array( 'name' => 'Peanut', 'severity' => 'severe' ) ) ) ) );

		$this->notify->kitchen_summary();

		$this->assertSame( array( 'SEVERE · Test Customer 7, 600001 · Vegetarian · Allergies: Peanut (Severe)' ), $this->mailer->sent[0]['data']['alerts'] );
	}

	public function test_kitchen_summary_lists_special_instructions_too(): void {
		$this->kit->buy( 7, 'D6', 'MIXED', '2026-11-30' );
		$this->kit->engine->stores->profiles->ensure( 7, '2026-11-27 10:00:00' );
		$this->kit->engine->stores->profiles->update( 7, array( 'instructions' => "No onion,\nless oil" ) );
		$this->kit->at( '2026-11-29 20:01:00' );
		$this->kit->engine->lock_job()->run( $this->kit->admin() );

		$this->notify->kitchen_summary();

		$this->assertSame( array( 'Test Customer 7, 600001 · Mixed · Instructions: No onion, less oil' ), $this->mailer->sent[0]['data']['alerts'] );
	}

	/* ---------- Other ---------- */

	public function test_ticket_reply_and_enquiry_thanks_are_sent_once(): void {
		$this->assertTrue( $this->notify->ticket_replied( 7, 3, 'Late delivery', 'Sorry, we will check.' ) );
		$this->assertFalse( $this->notify->ticket_replied( 7, 3, 'Late delivery', 'Sorry, we will check.' ) );
		$this->assertTrue( $this->notify->enquiry_received( 12, 'Divya', 'divya@example.com', '9876543210' ) );
		$this->assertFalse( $this->notify->enquiry_received( 12, 'Divya', 'divya@example.com', '9876543210' ) );
		$this->assertFalse( $this->notify->enquiry_received( 13, 'No Email', '', '9876543210' ), 'No address, no thank-you' );

		$this->assertSame( 2, $this->mailer->count() );
	}

	public function test_a_failed_send_can_be_tried_again_and_a_customer_without_an_email_gets_nothing(): void {
		$pack = $this->kit->buy( 7, 'D6', 'VEG', '2026-11-30' );

		$this->mailer->fail = true;
		$this->assertFalse( $this->notify->pack_activated( $pack->id ) );
		$this->mailer->fail = false;
		$this->assertTrue( $this->notify->pack_activated( $pack->id ), 'The failed attempt did not use up the email' );

		$none = new Notifications( $this->kit->engine, $this->log, $this->mailer, static fn( int $id ): array => array( 'name' => 'X', 'email' => '' ) );
		$this->assertFalse( $none->pack_completed( $pack->id ) );
	}
}
