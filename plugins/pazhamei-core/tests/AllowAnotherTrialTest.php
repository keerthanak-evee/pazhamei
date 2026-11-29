<?php
/**
 * Tests for "Allow another trial" (admin): the claim is revoked, not deleted.
 *
 * @package Pazhamei
 */

namespace Pazhamei\Tests;

use Pazhamei\Domain\EngineConfig;
use Pazhamei\Domain\RuleViolation;
use Pazhamei\Tests\Fakes\TestKit;
use PHPUnit\Framework\TestCase;

/**
 * Revoke the claim with an audit trail; eligibility ignores revoked claims.
 */
final class AllowAnotherTrialTest extends TestCase {

	private TestKit $kit;

	protected function setUp(): void {
		$config                = EngineConfig::defaults();
		$config->trial_enabled = true;
		$this->kit             = new TestKit( '2026-11-27 10:00:00', $config );
		$this->kit->buy( 7, 'TRIAL', 'VEG', '2026-11-30', null, '+91 98765 43210', '600001', 'Flat No. 4-B, Lotus Apartments' );
	}

	private function refusal( int $customer ): ?string {
		return $this->kit->engine->trials()->refusal( $customer, '9876543210', '600001', 'Flat 4B Lotus Apartments' );
	}

	public function test_before_the_admin_acts_the_trial_is_refused(): void {
		$this->assertSame( 'You have already had a trial.', $this->refusal( 7 ) );
	}

	public function test_allowing_another_trial_revokes_the_claim_and_keeps_it_with_audit_fields(): void {
		$admin = $this->kit->admin();
		$this->assertSame( 1, $this->kit->engine->trial_admin()->allow_another( 7, $admin, 'Rider lost the first lunch' ) );

		$this->assertNull( $this->refusal( 7 ), 'The customer may now buy a trial' );

		$claims = $this->kit->engine->stores->trial_claims;
		$this->assertTrue( $claims->has_revoked_for_customer( 7 ), 'The claim stays, marked revoked' );
		$this->assertFalse( $claims->exists_for_customer( 7 ), 'A revoked claim no longer counts' );
	}

	public function test_revoked_claim_keeps_who_when_and_why(): void {
		$admin = $this->kit->admin();
		$this->kit->engine->trial_admin()->allow_another( 7, $admin, 'Rider lost the first lunch' );

		$rows = $this->kit->engine->stores->change_log->for_entity( 'customer', 7 );
		$entry = array_values( array_filter( $rows, static fn( $e ) => 'trial_allowed_again' === $e['action'] ) )[0];
		$this->assertSame( $admin->id, (int) $entry['actor_id'] );
		$this->assertSame( 'Rider lost the first lunch', $entry['reason'] );
	}

	public function test_it_frees_the_mobile_and_address_for_others_too(): void {
		$this->assertStringContainsString( 'mobile', (string) $this->refusal( 8 ) );
		$this->kit->engine->trial_admin()->allow_another( 7, $this->kit->admin(), 'Goodwill' );
		$this->assertNull( $this->refusal( 8 ) );
	}

	public function test_after_a_second_trial_is_bought_the_customer_is_refused_again(): void {
		$this->kit->engine->trial_admin()->allow_another( 7, $this->kit->admin(), 'Goodwill' );
		$this->kit->buy( 7, 'TRIAL', 'VEG', '2026-12-07', 99, '+91 98765 43210', '600001', 'Flat No. 4-B, Lotus Apartments' );

		$this->assertSame( 'You have already had a trial.', $this->refusal( 7 ) );
	}

	public function test_a_reason_is_required(): void {
		try {
			$this->kit->engine->trial_admin()->allow_another( 7, $this->kit->admin(), '  ' );
			$this->fail( 'A reason is required' );
		} catch ( RuleViolation $e ) {
			$this->assertSame( 'reason_required', $e->rule() );
		}
		$this->assertStringContainsString( 'already', (string) $this->refusal( 7 ) );
	}

	public function test_a_customer_cannot_allow_themselves_another_trial(): void {
		try {
			$this->kit->engine->trial_admin()->allow_another( 7, $this->kit->customer( 7 ), 'Please' );
			$this->fail( 'Only staff may do this' );
		} catch ( RuleViolation $e ) {
			$this->assertSame( 'not_allowed', $e->rule() );
		}
	}

	public function test_a_customer_who_never_had_a_trial_has_nothing_to_revoke(): void {
		try {
			$this->kit->engine->trial_admin()->allow_another( 9, $this->kit->admin(), 'Just in case' );
			$this->fail( 'Nothing to revoke' );
		} catch ( RuleViolation $e ) {
			$this->assertSame( 'no_trial', $e->rule() );
		}
	}
}
