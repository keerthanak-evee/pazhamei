<?php
/**
 * FakeMailer: records the emails Notifications would send.
 *
 * @package Pazhamei
 */

namespace Pazhamei\Tests\Fakes;

use Pazhamei\Emails\Mailer;

/**
 * Collects emails instead of sending them.
 */
final class FakeMailer implements Mailer {

	/**
	 * Sent emails.
	 *
	 * @var array<int, array{key: string, to: string, data: array<string, mixed>}>
	 */
	public array $sent = array();

	/** When true, every send fails. */
	public bool $fail = false;

	public function send( string $key, string $to, array $data ): bool {
		if ( $this->fail ) {
			return false;
		}
		$this->sent[] = array(
			'key'  => $key,
			'to'   => $to,
			'data' => $data,
		);
		return true;
	}

	/**
	 * How many emails of a kind were sent.
	 *
	 * @param string $key Email key, or '' for all.
	 */
	public function count( string $key = '' ): int {
		return count( array_filter( $this->sent, static fn( array $m ): bool => '' === $key || $m['key'] === $key ) );
	}

	/**
	 * Addresses an email kind went to.
	 *
	 * @param string $key Email key.
	 * @return string[]
	 */
	public function recipients( string $key ): array {
		return array_values( array_map( static fn( array $m ): string => $m['to'], array_filter( $this->sent, static fn( array $m ): bool => $m['key'] === $key ) ) );
	}
}
