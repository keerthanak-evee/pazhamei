<?php
/**
 * Tests for the sent-email log: the UNIQUE key that stops duplicate emails.
 *
 * @package Pazhamei
 */

namespace Pazhamei\Tests;

use Pazhamei\Tests\Fakes\MemoryDb;
use Pazhamei\Tests\Fakes\MemorySentLog;
use PHPUnit\Framework\TestCase;

/**
 * Claim once per event, customer and reference.
 */
final class SentLogTest extends TestCase {

	public function test_the_second_claim_for_the_same_thing_is_refused(): void {
		$log = new MemorySentLog( new MemoryDb() );

		$this->assertTrue( $log->claim( 'pack_activated', 7, '12', '2026-11-27 10:00:00' ) );
		$this->assertFalse( $log->claim( 'pack_activated', 7, '12', '2026-11-27 10:00:05' ) );
		$this->assertSame( 1, $log->count() );
	}

	public function test_a_different_event_customer_or_reference_is_a_different_email(): void {
		$log = new MemorySentLog( new MemoryDb() );

		$this->assertTrue( $log->claim( 'reminder_6pm', 7, '2026-11-30', 'now' ) );
		$this->assertTrue( $log->claim( 'reminder_6pm', 7, '2026-12-01', 'now' ) );
		$this->assertTrue( $log->claim( 'reminder_6pm', 8, '2026-11-30', 'now' ) );
		$this->assertTrue( $log->claim( 'holiday', 7, '2026-11-30', 'now' ) );
		$this->assertSame( 4, $log->count() );
	}

	public function test_a_released_claim_can_be_taken_again(): void {
		$log = new MemorySentLog( new MemoryDb() );
		$log->claim( 'pack_completed', 7, '3', 'now' );
		$log->release( 'pack_completed', 7, '3' );

		$this->assertTrue( $log->claim( 'pack_completed', 7, '3', 'now' ) );
	}
}
