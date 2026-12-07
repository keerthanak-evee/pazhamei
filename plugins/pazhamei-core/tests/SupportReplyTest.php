<?php
/**
 * Tests for SupportService: the owner's reply is saved, sets the status,
 * fires the ticket-reply notification once for that customer only, and is
 * visible only in that customer's own tickets. The email itself is sent
 * once per reply (Notifications, checked here as well).
 *
 * @package Pazhamei
 */

namespace Pazhamei\Tests;

use Pazhamei\Domain\RuleViolation;
use Pazhamei\Emails\Notifications;
use Pazhamei\Services\SupportService;
use Pazhamei\Tests\Fakes\FakeMailer;
use Pazhamei\Tests\Fakes\MemorySentLog;
use Pazhamei\Tests\Fakes\MemorySupport;
use Pazhamei\Tests\Fakes\TestKit;
use PHPUnit\Framework\TestCase;

/**
 * Support ticket replies.
 */
final class SupportReplyTest extends TestCase {

	private MemorySupport $store;

	/** @var array<int, array{0: int, 1: int, 2: string, 3: string}> */
	private array $fired = array();

	private SupportService $support;

	protected function setUp(): void {
		$this->store   = new MemorySupport();
		$this->support = new SupportService(
			$this->store,
			function ( int $customer, int $ticket, string $subject, string $reply ): void {
				$this->fired[] = array( $customer, $ticket, $subject, $reply );
			},
			static fn(): string => '2026-12-08 11:00:00'
		);
	}

	public function test_a_reply_is_saved_and_answers_the_ticket(): void {
		$ticket = $this->store->raise( 7, 'delivery', 'Lunch came late today.' );
		$this->support->reply( $ticket, 1, '  Sorry! We have spoken to the rider.  ' );

		$saved = $this->store->find( $ticket );
		$this->assertSame( 'answered', $saved['status'] );
		$this->assertCount( 2, $saved['messages'] );
		$this->assertSame( 'staff', $saved['messages'][1]['author_role'] );
		$this->assertSame( 'Sorry! We have spoken to the rider.', $saved['messages'][1]['body'], 'Trimmed' );
	}

	public function test_the_notification_fires_once_for_that_customer(): void {
		$ticket = $this->store->raise( 7, 'delivery', 'Lunch came late today.' );
		$this->support->reply( $ticket, 1, 'Sorry! We have spoken to the rider.' );

		$this->assertCount( 1, $this->fired );
		$this->assertSame( array( 7, $ticket, 'Delivery', 'Sorry! We have spoken to the rider.' ), $this->fired[0] );
	}

	public function test_the_reply_email_is_sent_once_even_if_the_event_repeats(): void {
		$kit    = new TestKit( '2026-12-08 11:00:00' );
		$mailer = new FakeMailer();
		$notify = new Notifications(
			$kit->engine,
			new MemorySentLog( $kit->db ),
			$mailer,
			static fn( int $id ): array => array( 'name' => 'Customer ' . $id, 'email' => 'c' . $id . '@example.test' ),
			array( 'admin_email' => 'owner@example.test' )
		);
		$support = new SupportService(
			$this->store,
			static function ( int $customer, int $ticket, string $subject, string $reply ) use ( $notify ): void {
				$notify->ticket_replied( $customer, $ticket, $subject, $reply );
				$notify->ticket_replied( $customer, $ticket, $subject, $reply ); // A second delivery of the same event.
			},
			static fn(): string => '2026-12-08 11:00:00'
		);
		$ticket = $this->store->raise( 7, 'meal', 'Too spicy.' );
		$support->reply( $ticket, 1, 'Noted, we will tone it down.' );

		$this->assertSame( 1, $mailer->count( 'ticket_reply' ) );
		$this->assertSame( 'c7@example.test', $mailer->sent[0]['to'] );
	}

	public function test_the_reply_is_visible_only_to_that_customer(): void {
		$mine  = $this->store->raise( 7, 'delivery', 'Late.' );
		$other = $this->store->raise( 8, 'payment', 'Charged twice?' );
		$this->support->reply( $mine, 1, 'Sorry about that.' );

		$seven = $this->store->for_customer( 7 );
		$eight = $this->store->for_customer( 8 );
		$this->assertSame( array( $mine ), array_column( $seven, 'id' ) );
		$this->assertSame( array( 'Late.', 'Sorry about that.' ), array_column( $seven[0]['messages'], 'body' ) );
		$this->assertSame( array( $other ), array_column( $eight, 'id' ) );
		$this->assertSame( array( 'Charged twice?' ), array_column( $eight[0]['messages'], 'body' ), 'Customer 8 never sees the reply to 7' );
	}

	public function test_reply_and_close(): void {
		$ticket = $this->store->raise( 7, 'other', 'Thanks!' );
		$this->support->reply( $ticket, 1, 'You are welcome.', true );
		$this->assertSame( 'closed', $this->store->find( $ticket )['status'] );
	}

	public function test_an_empty_reply_is_refused_and_nothing_fires(): void {
		$ticket = $this->store->raise( 7, 'other', 'Hello' );
		try {
			$this->support->reply( $ticket, 1, '   ' );
			$this->fail( 'An empty reply must be refused' );
		} catch ( RuleViolation $refused ) {
			$this->assertSame( array(), $this->fired );
			$this->assertSame( 'open', $this->store->find( $ticket )['status'] );
		}
	}

	public function test_status_changes_and_unknown_status_is_refused(): void {
		$ticket = $this->store->raise( 7, 'other', 'Hello' );
		$this->support->set_status( $ticket, 'closed' );
		$this->assertSame( 'closed', $this->store->find( $ticket )['status'] );

		$this->expectException( RuleViolation::class );
		$this->support->set_status( $ticket, 'deleted' );
	}

	public function test_subject_names_the_topic_and_date(): void {
		$this->assertSame( 'Delivery · Tue 8 Dec 2026', SupportService::subject( array( 'topic' => 'delivery', 'about_date' => '2026-12-08' ) ) );
		$this->assertSame( 'Something else', SupportService::subject( array( 'topic' => 'other', 'about_date' => null ) ) );
	}
}
