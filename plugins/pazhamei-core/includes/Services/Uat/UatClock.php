<?php
/**
 * UatClock: a clock the UAT data command moves by hand.
 *
 * `wp pz uat-data` builds history by running the real services (activate a
 * pack, skip, pause, the nightly lock, delivery marking, the 23:30 close) in
 * time order. Each step runs on an Engine whose clock is this one, set to the
 * moment that step "happened". The site's real clock and the global fake time
 * (local only) are never touched.
 *
 * @package Pazhamei
 */

namespace Pazhamei\Services\Uat;

use DateTimeImmutable;
use Pazhamei\Clock;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A settable clock.
 */
final class UatClock {

	/** The moment the clock shows now (null = the real time). */
	private ?DateTimeImmutable $at = null;

	/**
	 * Show this moment from now on.
	 *
	 * @param DateTimeImmutable $at Moment.
	 */
	public function set( DateTimeImmutable $at ): void {
		$this->at = $at;
	}

	/**
	 * Go back to the real time.
	 */
	public function real(): void {
		$this->at = null;
	}

	/**
	 * What the engine reads.
	 */
	public function now(): DateTimeImmutable {
		return $this->at ?? Clock::now();
	}
}
