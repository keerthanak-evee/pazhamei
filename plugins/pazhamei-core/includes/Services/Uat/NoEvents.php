<?php
/**
 * NoEvents: an Events sink that sends nothing.
 *
 * The UAT data command uses it so that building test history never sends an
 * email or fires any other event meant for the real site.
 *
 * @package Pazhamei
 */

namespace Pazhamei\Services\Uat;

use Pazhamei\Services\Events;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Swallows every event.
 */
final class NoEvents implements Events {

	/**
	 * Do nothing.
	 *
	 * @param string               $name Event name.
	 * @param array<string, mixed> $args Event arguments.
	 */
	public function emit( string $name, array $args ): void {
		unset( $name, $args );
	}
}
